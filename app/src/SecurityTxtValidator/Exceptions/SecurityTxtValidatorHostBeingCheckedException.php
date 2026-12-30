<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Exceptions;

use Exception;

final class SecurityTxtValidatorHostBeingCheckedException extends Exception
{

	public function __construct(string $host)
	{
		parent::__construct("{$host} is being checked right now");
	}

}
