<?php
declare(strict_types = 1);

namespace Spaze\SecurityTxt\Fetcher\Exceptions;

use Exception;

/**
 * An HTTP client passes this as the previous exception of a `SecurityTxtCannotOpenUrlException` when the connection couldn't be made, so that another IP address can be tried
 */
final class SecurityTxtCannotConnectException extends Exception
{
}
