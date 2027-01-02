<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\Http;

use MichalSpacekCz\Http\FetchMetadata\FetchMetadataHeader;
use MichalSpacekCz\Presentation\Api\ErrorGeneric\ErrorGenericPresenter as ApiErrorGenericPresenter;
use MichalSpacekCz\Presentation\Pulse\ErrorGeneric\ErrorGenericPresenter as PulseErrorGenericPresenter;
use MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Error\ErrorPresenter as SecurityTxtValidatorApiV1ErrorPresenter;
use MichalSpacekCz\Presentation\Www\ErrorGeneric\ErrorGenericPresenter as WwwErrorGenericPresenter;
use MichalSpacekCz\Presentation\Www\Forbidden\ForbiddenPresenter;
use MichalSpacekCz\Test\Database\Database;
use MichalSpacekCz\Test\Http\Request as HttpRequest;
use MichalSpacekCz\Test\Http\Response as HttpResponse;
use MichalSpacekCz\Test\NullLogger;
use MichalSpacekCz\Test\TestCaseRunner;
use Nette\Application\Application;
use Nette\Application\BadRequestException;
use Nette\Application\IPresenter;
use Nette\Application\Request;
use Nette\Application\Responses\ForwardResponse;
use Nette\Application\UI\Presenter;
use Nette\DI\Container;
use Nette\Http\IRequest;
use Nette\Http\IResponse;
use Nette\Utils\Arrays;
use Override;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';

/** @testCase */
final class ForbiddenRequestsTest extends TestCase
{

	public function __construct(
		private readonly Application $application,
		private readonly Container $container,
		private readonly Database $database,
		private readonly HttpRequest $httpRequest,
		private readonly HttpResponse $httpResponse,
		private readonly NullLogger $logger,
		ForbiddenRequests $forbiddenRequests,
	) {
		$forbiddenRequests->install();
	}


	#[Override]
	protected function setUp(): void
	{
		$this->httpRequest->setMethod(IRequest::Get);
	}


	#[Override]
	protected function tearDown(): void
	{
		$this->database->reset();
		$this->httpRequest->reset();
		$this->httpResponse->reset();
		$this->logger->reset();
	}


	public function testBlockedAddress(): void
	{
		$this->database->setFetchFieldDefaultResult(1);
		$this->assertRefused('messages.forbidden.spam');
	}


	public function testCrossSiteRequest(): void
	{
		$this->httpRequest->setHeader(FetchMetadataHeader::Site->value, 'cross-site');
		$this->assertRefused('messages.forbidden.crossSite');
	}


	public function testForbiddenPage(): void
	{
		$this->database->setFetchFieldDefaultResult(1);
		$this->application->processRequest(new Request('Www:Homepage', IRequest::Get, ['action' => 'default']));
		Assert::type(ForbiddenPresenter::class, $this->application->getPresenter());
		Assert::same(IResponse::S403_Forbidden, $this->httpResponse->getCode());
	}


	/**
	 * Only the presenters which send an error page when everything else has failed aren't checked.
	 */
	private function assertRefused(string $message): void
	{
		$notRefused = [];
		foreach ($this->container->findByType(IPresenter::class) as $name) {
			$presenter = $this->container->getService($name);
			assert($presenter instanceof IPresenter);
			if (!$presenter instanceof Presenter || !$this->isRefused($presenter, $message)) {
				$notRefused[] = $presenter::class;
			}
		}
		sort($notRefused);
		Assert::same([
			ApiErrorGenericPresenter::class,
			PulseErrorGenericPresenter::class,
			SecurityTxtValidatorApiV1ErrorPresenter::class,
			WwwErrorGenericPresenter::class,
		], $notRefused);
	}


	private function isRefused(Presenter $presenter, string $message): bool
	{
		Arrays::invoke($this->application->onPresenter, $this->application, $presenter);
		try {
			$response = $presenter->run(new Request('Foo', IRequest::Get, ['action' => 'bar']));
		} catch (BadRequestException) {
			return false;
		}
		if ($presenter instanceof ForbiddenResponder) {
			return $this->httpResponse->getCode() === IResponse::S403_Forbidden;
		}
		return $response instanceof ForwardResponse
			&& $response->getRequest()->getPresenterName() === 'Www:Forbidden'
			&& $response->getRequest()->getParameter('message') === $message;
	}

}

TestCaseRunner::run(ForbiddenRequestsTest::class);
