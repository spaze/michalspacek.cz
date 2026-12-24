<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity\Exceptions;

use Throwable;

class UnknownResourceAliasException extends InvalidResourceAliasException
{

	public function __construct(string $alias, ?Throwable $previous = null)
	{
		parent::__construct("Unknown resource alias '{$alias}', to add it as text, put it in quotes", $previous);
	}

}
