<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity\Exceptions;

use RuntimeException;
use Throwable;

class CannotWriteFileException extends RuntimeException
{

	public function __construct(string $filename, ?Throwable $previous = null)
	{
		parent::__construct("Cannot write to {$filename}", previous: $previous);
	}

}
