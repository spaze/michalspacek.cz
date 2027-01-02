<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use MichalSpacekCz\ShouldNotHappenException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtCannotOpenUrlContentEncodingException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtCannotOpenUrlException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtCannotParseHostnameException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtConnectedToWrongIpAddressException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtFetcherException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtHostIpAddressInvalidException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtHostIpAddressNotFoundException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtHostIpAddressNotPublicException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtHostNotFoundException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtNoHttpCodeException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtNoLocationHeaderException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtRedirectLoopException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtRedirectUrlTooLongException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtTooManyRedirectsException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtUrlNotFoundException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtUrlUnsupportedSchemeException;

/**
 * The codes are part of the public API, don't change them even when an exception class gets renamed.
 */
final readonly class FetchErrorCodes
{

	private const array CODES = [
		SecurityTxtCannotOpenUrlContentEncodingException::class => 'unsupported-content-encoding',
		SecurityTxtCannotOpenUrlException::class => 'cannot-open-url',
		SecurityTxtCannotParseHostnameException::class => 'cannot-parse-hostname',
		SecurityTxtConnectedToWrongIpAddressException::class => 'connected-to-wrong-ip-address',
		SecurityTxtHostIpAddressInvalidException::class => 'ip-address-invalid',
		SecurityTxtHostIpAddressNotFoundException::class => 'ip-address-not-found',
		SecurityTxtHostIpAddressNotPublicException::class => 'ip-address-not-public',
		SecurityTxtHostNotFoundException::class => 'host-not-found',
		SecurityTxtNoHttpCodeException::class => 'no-http-code',
		SecurityTxtNoLocationHeaderException::class => 'no-location-header',
		SecurityTxtRedirectLoopException::class => 'redirect-loop',
		SecurityTxtRedirectUrlTooLongException::class => 'redirect-url-too-long',
		SecurityTxtTooManyRedirectsException::class => 'too-many-redirects',
		SecurityTxtUrlNotFoundException::class => 'http-error',
		SecurityTxtUrlUnsupportedSchemeException::class => 'unsupported-scheme',
	];


	/**
	 * @throws ShouldNotHappenException
	 */
	public function getCode(SecurityTxtFetcherException $e): string
	{
		$code = self::CODES[$e::class] ?? null;
		if ($code === null) {
			throw new ShouldNotHappenException(sprintf('%s has no API code', $e::class));
		}
		return $code;
	}


	/**
	 * @return list<string>
	 */
	public function getCodes(): array
	{
		return array_values(self::CODES);
	}

}
