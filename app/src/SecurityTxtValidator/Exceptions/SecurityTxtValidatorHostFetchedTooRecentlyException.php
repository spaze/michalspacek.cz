<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Exceptions;

use DateInterval;
use Exception;

final class SecurityTxtValidatorHostFetchedTooRecentlyException extends Exception
{

	public function __construct(
		string $host,
		private readonly DateInterval $fetchAllowedIn,
	) {
		parent::__construct("{$host} was fetched a moment ago and there's no stored response");
	}


	public function getFetchAllowedIn(): DateInterval
	{
		return $this->fetchAllowedIn;
	}

}
