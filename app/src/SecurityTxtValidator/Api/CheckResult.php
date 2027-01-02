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


	public function getDescription(): string
	{
		return match ($this) {
			self::Valid => 'The file has no errors and no warnings.',
			self::ValidWithWarnings => 'The file has no errors, but it has some warnings.',
			self::Invalid => 'The file has some errors.',
			self::NotFound => "The host doesn't have the file.",
			self::CannotFetch => "The host may have the file, but it couldn't be read.",
		};
	}

}
