<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity\Exceptions;

use LogicException;
use Throwable;

class NoHashingAlgoException extends LogicException
{

	public function __construct(?Throwable $previous = null)
	{
		parent::__construct('At least one hashing algorithm is needed', previous: $previous);
	}

}
