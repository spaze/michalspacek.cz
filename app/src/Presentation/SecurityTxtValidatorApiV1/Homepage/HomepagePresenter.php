<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Homepage;

use MichalSpacekCz\Presentation\SecurityTxtValidator\BasePresenter;
use MichalSpacekCz\SecurityTxtValidator\Api\CheckResponseFactory;
use MichalSpacekCz\SecurityTxtValidator\Api\CheckResult;
use MichalSpacekCz\SecurityTxtValidator\Api\ExampleResponses;
use MichalSpacekCz\SecurityTxtValidator\Api\IssueCodes;
use MichalSpacekCz\SecurityTxtValidator\Api\LocationProblem;
use MichalSpacekCz\SecurityTxtValidator\Api\RequestError;
use MichalSpacekCz\SecurityTxtValidator\Api\ResponseField;
use Nette\Utils\Json;

final class HomepagePresenter extends BasePresenter
{

	public function __construct(
		private readonly ExampleResponses $exampleResponses,
		private readonly IssueCodes $issueCodes,
		private readonly CheckResponseFactory $checkResponseFactory,
	) {
		parent::__construct();
	}


	public function actionDefault(): void
	{
		$this->template->setParameters(new HomepageDefaultTemplateParameters(
			Json::encode($this->exampleResponses->getFile(), pretty: true),
			Json::encode($this->exampleResponses->getNoFile(), pretty: true),
			$this->getDescriptions(ResponseField::cases()),
			$this->getDescriptions(CheckResult::cases()),
			$this->getDescriptions(LocationProblem::cases()),
			$this->issueCodes->getCodes(),
			$this->checkResponseFactory->getErrorCodes(),
			RequestError::cases(),
		));
	}


	/**
	 * @param list<ResponseField|CheckResult|LocationProblem> $cases
	 * @return array<string, string>
	 */
	private function getDescriptions(array $cases): array
	{
		$descriptions = [];
		foreach ($cases as $case) {
			$descriptions[$case->value] = $case->getDescription();
		}
		return $descriptions;
	}

}
