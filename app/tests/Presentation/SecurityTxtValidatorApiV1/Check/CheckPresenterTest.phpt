<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Check;

use DateTime;
use DateTimeImmutable;
use MichalSpacekCz\Application\ServerEnv;
use MichalSpacekCz\DateTime\DateTimeFormat;
use MichalSpacekCz\Http\ForbiddenRequests;
use MichalSpacekCz\SecurityTxtValidator\Exceptions\SecurityTxtValidatorException;
use MichalSpacekCz\Test\Application\ApplicationPresenter;
use MichalSpacekCz\Test\Database\Database;
use MichalSpacekCz\Test\DateTime\DateTimeMachineFactoryUtc;
use MichalSpacekCz\Test\Http\Request as HttpRequestMock;
use MichalSpacekCz\Test\Http\Response as HttpResponseMock;
use MichalSpacekCz\Test\NullLogger;
use MichalSpacekCz\Test\SecurityTxtValidator\SecurityTxtValidatorFetchMock;
use MichalSpacekCz\Test\TestCaseRunner;
use Nette\Application\Application;
use Nette\Application\BadRequestException;
use Nette\Application\Request;
use Nette\Application\Responses\JsonResponse;
use Nette\Http\IRequest;
use Nette\Http\IResponse;
use Nette\Utils\Arrays;
use Override;
use RuntimeException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtHostNotFoundException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtOnlyIpv6HostButIpv6DisabledException;
use Spaze\SecurityTxt\Fetcher\SecurityTxtFetchResult;
use Spaze\SecurityTxt\SecurityTxtHost;
use Tester\Assert;
use Tester\TestCase;
use Uri\WhatWg\Url;

require __DIR__ . '/../../../bootstrap.php';

/**
 * The statuses, the codes and the `Retry-After` header are what the API's clients rely on.
 *
 * @testCase
 */
final class CheckPresenterTest extends TestCase
{

	public function __construct(
		private readonly Application $application,
		private readonly ApplicationPresenter $applicationPresenter,
		private readonly HttpRequestMock $httpRequest,
		private readonly HttpResponseMock $httpResponse,
		private readonly SecurityTxtValidatorFetchMock $fetch,
		private readonly DateTimeMachineFactoryUtc $dateTime,
		private readonly Database $database,
		private readonly NullLogger $logger,
		ForbiddenRequests $forbiddenRequests,
	) {
		$forbiddenRequests->install();
	}


	#[Override]
	protected function tearDown(): void
	{
		$this->httpRequest->reset();
		$this->httpResponse->reset();
		$this->fetch->reset();
		$this->dateTime->setDateTime(null);
		$this->database->reset();
		$this->logger->reset();
		ServerEnv::unset('REQUEST_URI');
	}


	public function testCheckedHost(): void
	{
		$url = $this->url();
		$this->fetch->setFetchResult(new SecurityTxtFetchResult($url, $url, [], "Contact: mailto:security@example.com\n", ["Contact: mailto:security@example.com\n"], [], []));
		$this->httpRequest->setHeader('Origin', 'https://www.rizek.test');
		$payload = $this->check('https://example.com/foo');
		Assert::same(IResponse::S200_OK, $this->httpResponse->getCode());
		Assert::same(1, $payload['version']);
		Assert::same('https://example.com', $payload['origin']);
		Assert::same('invalid', $payload['result']);
		Assert::same(1, $this->fetch->getFetches());
		Assert::same('noindex', $this->httpResponse->getHeader('X-Robots-Tag'));
		Assert::null($this->httpResponse->getHeader('Retry-After'));
		Assert::null($this->httpResponse->getHeader('Access-Control-Allow-Origin'));
		Assert::same(['fetched' => 'api-v1', 'invalid' => 'api-v1', 'SecurityTxtNoExpires' => 'api-v1'], array_column($this->database->getParamsArrayForQuery('INSERT INTO statistics')[0], 'source', 'bucket'));
	}


	/**
	 * The host was checked, so what went wrong with it is the result and not an error of the request.
	 */
	public function testHostsFailureIsAResult(): void
	{
		$this->fetch->willThrow(new SecurityTxtHostNotFoundException($this->url(), new SecurityTxtHost($this->url())));
		$payload = $this->check('example.com');
		Assert::same(IResponse::S200_OK, $this->httpResponse->getCode());
		Assert::same('cannot-fetch', $payload['result']);
	}


	/**
	 * @return list<array{0:mixed, 1:string}>
	 */
	public function getInvalidHosts(): array
	{
		$missing = "The host parameter is missing, or it isn't a hostname or a URL that can be checked";
		return [
			[null, $missing],
			[' ', $missing],
			[['example.com'], $missing],
			['foo bar', 'Invalid URL or hostname'],
			['localhost', "There's no security.txt on your machine (◔_◔)"],
		];
	}


	/** @dataProvider getInvalidHosts */
	public function testInvalidHost(mixed $host, string $message): void
	{
		$payload = $this->check($host);
		$this->assertError(IResponse::S400_BadRequest, 'invalid-host', $message, null, $payload);
		Assert::same(0, $this->fetch->getFetches());
	}


	public function testNoEasterEggInsteadOfResult(): void
	{
		ServerEnv::setString('REQUEST_URI', '/check?host=https://example.com/etc/passwd');
		$this->fetch->willThrow(new SecurityTxtHostNotFoundException($this->url(), new SecurityTxtHost($this->url())));
		Assert::same('cannot-fetch', $this->check('https://example.com/etc/passwd')['result']);
	}


	public function testForbidden(): void
	{
		$message = "The API can't be used from other websites in a browser, or your IP address is blocked";
		$this->database->addFetchFieldResult(1); // a forbidden IP address
		$this->assertError(IResponse::S403_Forbidden, 'forbidden', $message, null, $this->check('example.com'));
		$this->database->reset();
		$this->httpRequest->setHeader('Sec-Fetch-Site', 'cross-site');
		$this->httpRequest->setHeader('Sec-Fetch-Mode', 'cors');
		$this->assertError(IResponse::S403_Forbidden, 'forbidden', $message, null, $this->check('example.com'));
		Assert::same(0, $this->fetch->getFetches());
	}


	public function testHostBeingChecked(): void
	{
		$this->database->addFetchResult([]); // no response stored
		$this->database->addFetchResult(['fetchTime' => new DateTime($this->dateTime->getNow()->format(DateTimeFormat::MYSQL))]); // a recent fetch
		$this->database->addFetchFieldResult(null); // not a forbidden IP address
		$this->database->addFetchFieldResult(1); // the fetch is still running
		$payload = $this->check('example.com');
		$this->assertError(IResponse::S503_ServiceUnavailable, 'being-checked', 'The host is being checked right now, try again in a few seconds', '5', $payload);
		Assert::same(0, $this->fetch->getFetches());
	}


	public function testHostCheckedRecently(): void
	{
		$this->dateTime->setDateTime(new DateTimeImmutable('2025-05-01 12:00:00'));
		$this->database->addFetchResult([]); // no response stored
		$this->database->addFetchResult(['fetchTime' => new DateTime($this->dateTime->getNow()->modify('-10 seconds')->format(DateTimeFormat::MYSQL))]); // another port's fetch
		$payload = $this->check('https://example.com:8443');
		$this->assertError(IResponse::S503_ServiceUnavailable, 'checked-recently', 'The host was checked on another port a moment ago, try again later', '20', $payload);
		Assert::same(0, $this->fetch->getFetches());
	}


	public function testIpv6OnlyHost(): void
	{
		$this->fetch->willThrow(new SecurityTxtOnlyIpv6HostButIpv6DisabledException(new SecurityTxtHost($this->url()), '2001:db8::1', $this->url()));
		$payload = $this->check('example.com');
		$this->assertError(IResponse::S501_NotImplemented, 'ipv6-only', "The host has only IPv6 addresses and the validator can't connect to them", null, $payload);
	}


	public function testFetcherFailure(): void
	{
		$this->fetch->willThrow(new SecurityTxtValidatorException('Lambda is having a day'));
		$payload = $this->check('example.com');
		$this->assertError(IResponse::S500_InternalServerError, 'internal-error', 'Something went wrong in the validator, try again later', null, $payload);
		Assert::same(['example.com: Lambda is having a day'], $this->logger->getLogged());
	}


	/**
	 * For the error presenter to log it and send JSON.
	 */
	public function testUnexpectedFailureIsNotCaught(): void
	{
		$this->fetch->willThrow(new RuntimeException('Oops'));
		Assert::exception(function (): void {
			$this->check('example.com');
		}, RuntimeException::class, 'Oops');
	}


	public function testOnlyGetAndHeadAreAllowed(): void
	{
		foreach ([IRequest::Post, IRequest::Options] as $method) {
			$e = Assert::exception(function () use ($method): void {
				$this->check('example.com', $method);
			}, BadRequestException::class);
			assert($e instanceof BadRequestException);
			Assert::same(IResponse::S405_MethodNotAllowed, $e->getHttpCode());
			Assert::same('GET,HEAD', $this->httpResponse->getHeader('Allow'));
		}
		Assert::same(0, $this->fetch->getFetches());
		$this->check('localhost', IRequest::Head);
		Assert::same(IResponse::S400_BadRequest, $this->httpResponse->getCode());
	}


	/**
	 * @return array<array-key, mixed>
	 */
	private function check(mixed $host, string $method = IRequest::Get): array
	{
		$this->httpRequest->setMethod($method);
		$presenter = $this->applicationPresenter->createUiPresenter('SecurityTxtValidatorApiV1:Check', 'Check', 'default');
		Arrays::invoke($this->application->onPresenter, $this->application, $presenter);
		$response = $presenter->run(new Request('SecurityTxtValidatorApiV1:Check', $method, ['action' => 'default', 'host' => $host]));
		assert($response instanceof JsonResponse);
		$payload = $response->getPayload();
		assert(is_array($payload));
		return $payload;
	}


	/**
	 * @param array<array-key, mixed> $payload
	 */
	private function assertError(int $httpCode, string $code, string $message, ?string $retryAfter, array $payload): void
	{
		Assert::same($httpCode, $this->httpResponse->getCode());
		Assert::same(['version' => 1, 'error' => ['code' => $code, 'message' => $message]], $payload);
		Assert::same($retryAfter, $this->httpResponse->getHeader('Retry-After'));
		Assert::same('noindex', $this->httpResponse->getHeader('X-Robots-Tag'));
	}


	private function url(): Url
	{
		return new Url('https://example.com/.well-known/security.txt');
	}

}

TestCaseRunner::run(CheckPresenterTest::class);
