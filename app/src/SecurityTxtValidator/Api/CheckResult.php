<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

enum CheckResult: string
{

	case Valid = 'valid';
	case ValidWithWarnings = 'valid-with-warnings';
	case Invalid = 'invalid';
	case NotFound = 'not-found';
	case CannotFetch = 'cannot-fetch';

}
