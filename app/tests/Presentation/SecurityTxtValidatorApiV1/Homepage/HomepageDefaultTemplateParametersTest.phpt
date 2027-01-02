<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Homepage;

use MichalSpacekCz\SecurityTxtValidator\Api\RequestError;
use MichalSpacekCz\Test\TestCaseRunner;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../../bootstrap.php';

/** @testCase */
final class HomepageDefaultTemplateParametersTest extends TestCase
{

	public function testStoresProperties(): void
	{
		$params = new HomepageDefaultTemplateParameters(
			'{"file": true}',
			'{"file": false}',
			['field' => 'Field'],
			['result' => 'Result'],
			['problem' => 'Problem'],
			['issue-code'],
			['error-code'],
			[RequestError::InvalidHost],
		);
		Assert::same('{"file": true}', $params->fileExample);
		Assert::same('{"file": false}', $params->noFileExample);
		Assert::same(['field' => 'Field'], $params->fields);
		Assert::same(['result' => 'Result'], $params->results);
		Assert::same(['problem' => 'Problem'], $params->locationProblems);
		Assert::same(['issue-code'], $params->issueCodes);
		Assert::same(['error-code'], $params->errorCodes);
		Assert::same([RequestError::InvalidHost], $params->requestErrors);
	}

}

TestCaseRunner::run(HomepageDefaultTemplateParametersTest::class);
