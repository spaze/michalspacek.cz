<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Homepage;

use MichalSpacekCz\SecurityTxtValidator\Api\RequestError;
use MichalSpacekCz\SecurityTxtValidator\LayoutTemplateParameters;

final class HomepageDefaultTemplateParameters extends LayoutTemplateParameters
{

	/**
	 * @param array<string, string> $fields name => description
	 * @param array<string, string> $results
	 * @param array<string, string> $locationProblems
	 * @param list<string> $issueCodes
	 * @param list<string> $errorCodes
	 * @param list<RequestError> $requestErrors
	 */
	public function __construct(
		public readonly string $fileExample,
		public readonly string $noFileExample,
		public readonly array $fields,
		public readonly array $results,
		public readonly array $locationProblems,
		public readonly array $issueCodes,
		public readonly array $errorCodes,
		public readonly array $requestErrors,
	) {
	}

}
