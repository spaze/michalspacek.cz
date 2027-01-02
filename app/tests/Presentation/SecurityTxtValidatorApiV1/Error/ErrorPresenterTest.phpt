<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Error;

use MichalSpacekCz\Test\Http\Response as HttpResponseMock;
use MichalSpacekCz\Test\NullLogger;
use MichalSpacekCz\Test\TestCaseRunner;
use Nette\Application\BadRequestException;
use Nette\Application\IPresenterFactory;
use Nette\Application\Request;
use Nette\Application\Responses\JsonResponse;
use Nette\Http\IResponse;
use Override;
use RuntimeException;
use Tester\Assert;
use Tester\TestCase;
use Throwable;

require __DIR__ . '/../../../bootstrap.php';

/** @testCase */
final class ErrorPresenterTest extends TestCase
{

	public function __construct(
		private readonly IPresenterFactory $presenterFactory,
		private readonly HttpResponseMock $httpResponse,
		private readonly NullLogger $logger,
	) {
	}


	#[Override]
	protected function tearDown(): void
	{
		$this->httpResponse->reset();
		$this->logger->reset();
	}


	/**
	 * @return list<array{0:Throwable, 1:int, 2:string}>
	 */
	public function getErrors(): array
	{
		return [
			[new BadRequestException('No route for HTTP request.'), IResponse::S404_NotFound, 'unknown-address'],
			[new BadRequestException('Method POST is not allowed', IResponse::S405_MethodNotAllowed), IResponse::S405_MethodNotAllowed, 'method-not-allowed'],
			[new RuntimeException('The password is hunter2'), IResponse::S500_InternalServerError, 'internal-error'],
		];
	}


	/** @dataProvider getErrors */
	public function testErrorIsJson(Throwable $e, int $httpCode, string $code): void
	{
		$response = $this->presenterFactory->createPresenter('SecurityTxtValidatorApiV1:Error')->run(new Request('SecurityTxtValidatorApiV1:Error', Request::Forward, ['exception' => $e]));
		assert($response instanceof JsonResponse);
		$payload = $response->getPayload();
		assert(is_array($payload) && is_array($payload['error']) && is_string($payload['error']['message']));
		Assert::same(1, $payload['version']);
		Assert::same($code, $payload['error']['code']);
		Assert::notContains($e->getMessage(), $payload['error']['message']);
		Assert::same($httpCode, $this->httpResponse->getCode());
		Assert::same('noindex', $this->httpResponse->getHeader('X-Robots-Tag'));
		Assert::count(1, $this->logger->getLogged());
	}

}

TestCaseRunner::run(ErrorPresenterTest::class);
