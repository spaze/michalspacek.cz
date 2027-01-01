<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Homepage;

use MichalSpacekCz\SecurityTxtValidator\Api\CheckResponseFactory;
use MichalSpacekCz\SecurityTxtValidator\Api\CheckResult;
use MichalSpacekCz\SecurityTxtValidator\Api\IssueCodes;
use MichalSpacekCz\SecurityTxtValidator\Api\LocationProblem;
use MichalSpacekCz\SecurityTxtValidator\Api\RequestError;
use MichalSpacekCz\SecurityTxtValidator\Api\ResponseField;
use MichalSpacekCz\Test\Application\ApplicationPresenter;
use MichalSpacekCz\Test\Http\Request as HttpRequestMock;
use MichalSpacekCz\Test\Http\Response as HttpResponseMock;
use MichalSpacekCz\Test\TestCaseRunner;
use Nette\Application\Request;
use Nette\Application\Responses\TextResponse;
use Nette\Http\IRequest;
use Override;
use Stringable;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../../bootstrap.php';

/** @testCase */
final class HomepagePresenterTest extends TestCase
{

	public function __construct(
		private readonly ApplicationPresenter $applicationPresenter,
		private readonly CheckResponseFactory $checkResponseFactory,
		private readonly IssueCodes $issueCodes,
		private readonly HttpRequestMock $httpRequest,
		private readonly HttpResponseMock $httpResponse,
	) {
	}


	#[Override]
	protected function tearDown(): void
	{
		$this->httpRequest->reset();
		$this->httpResponse->reset();
	}


	public function testEverythingIsDocumented(): void
	{
		$html = $this->render();
		$names = [
			...array_column(ResponseField::cases(), 'value'),
			...array_column(CheckResult::cases(), 'value'),
			...array_column(LocationProblem::cases(), 'value'),
			...array_column(RequestError::cases(), 'value'),
			...$this->issueCodes->getCodes(),
			...$this->checkResponseFactory->getErrorCodes(),
		];
		$missing = [];
		foreach ($names as $name) {
			if (!str_contains($html, "<code>{$name}</code>")) {
				$missing[] = $name;
			}
		}
		Assert::same([], $missing);
		Assert::contains('"result": "invalid"', $html);
		Assert::contains('"result": "cannot-fetch"', $html);
	}


	public function testLinks(): void
	{
		$html = $this->render();
		Assert::contains('GET https://v1.api.validator.test/check?host=example.com', $html);
		Assert::same(2, substr_count($html, 'href="https://validator.test/"'), 'The link in the text and the one in the menu');
		Assert::same(1, substr_count($html, 'href="https://v1.api.validator.test/"'), 'The link in the menu');
	}


	public function testPageCanBeIndexed(): void
	{
		$this->render();
		Assert::null($this->httpResponse->getHeader('X-Robots-Tag'));
	}


	private function render(): string
	{
		$this->httpRequest->setMethod(IRequest::Get);
		$presenter = $this->applicationPresenter->createUiPresenter('SecurityTxtValidatorApiV1:Homepage', 'Homepage', 'default');
		$presenter->autoCanonicalize = false;
		$response = $presenter->run(new Request('SecurityTxtValidatorApiV1:Homepage', IRequest::Get, ['action' => 'default']));
		assert($response instanceof TextResponse);
		$source = $response->getSource();
		assert($source instanceof Stringable);
		return (string)$source;
	}

}

TestCaseRunner::run(HomepagePresenterTest::class);
