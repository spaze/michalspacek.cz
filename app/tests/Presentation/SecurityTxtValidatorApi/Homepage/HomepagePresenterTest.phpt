<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApi\Homepage;

use MichalSpacekCz\Test\Application\ApplicationPresenter;
use MichalSpacekCz\Test\Http\Request as HttpRequestMock;
use MichalSpacekCz\Test\TestCaseRunner;
use Nette\Application\Request;
use Nette\Application\Responses\TextResponse;
use Nette\Http\IRequest;
use Stringable;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../../bootstrap.php';

/** @testCase */
final class HomepagePresenterTest extends TestCase
{

	public function __construct(
		private readonly ApplicationPresenter $applicationPresenter,
		HttpRequestMock $httpRequest,
	) {
		$httpRequest->setMethod(IRequest::Get);
	}


	public function testLinksToTheDocs(): void
	{
		$presenter = $this->applicationPresenter->createUiPresenter('SecurityTxtValidatorApi:Homepage', 'Homepage', 'default');
		$presenter->autoCanonicalize = false;
		$response = $presenter->run(new Request('SecurityTxtValidatorApi:Homepage', IRequest::Get, ['action' => 'default']));
		assert($response instanceof TextResponse);
		$source = $response->getSource();
		assert($source instanceof Stringable);
		Assert::contains('<a href="https://v1.api.validator.test/">read the docs</a>', (string)$source);
	}

}

TestCaseRunner::run(HomepagePresenterTest::class);
