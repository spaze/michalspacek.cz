<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity\Exceptions;

use RuntimeException;
use Throwable;

class InvalidResourceAliasException extends RuntimeException
{

	public function __construct(string $message, ?Throwable $previous = null)
	{
		parent::__construct($message, previous: $previous);
	}

}
