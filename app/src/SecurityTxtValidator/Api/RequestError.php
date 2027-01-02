<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use Nette\Http\IResponse;

/**
 * Why a request got no check, because of the request or the validator and not because of the host.
 *
 * The codes are part of the public API, don't change them.
 */
enum RequestError: string
{

	case InvalidHost = 'invalid-host';
	case Forbidden = 'forbidden';
	case UnknownAddress = 'unknown-address';
	case MethodNotAllowed = 'method-not-allowed'; // Sent by nginx too
	case TooManyRequests = 'too-many-requests'; // Sent only by nginx
	case InternalError = 'internal-error'; // Sent by nginx too
	case Ipv6Only = 'ipv6-only';
	case BeingChecked = 'being-checked';
	case CheckedRecently = 'checked-recently';


	public function getHttpCode(): int
	{
		return match ($this) {
			self::InvalidHost => IResponse::S400_BadRequest,
			self::Forbidden => IResponse::S403_Forbidden,
			self::UnknownAddress => IResponse::S404_NotFound,
			self::MethodNotAllowed => IResponse::S405_MethodNotAllowed,
			self::TooManyRequests => IResponse::S429_TooManyRequests,
			self::InternalError => IResponse::S500_InternalServerError,
			self::Ipv6Only => IResponse::S501_NotImplemented,
			self::BeingChecked, self::CheckedRecently => IResponse::S503_ServiceUnavailable,
		};
	}


	public function getMessage(): string
	{
		return match ($this) {
			self::InvalidHost => "The host parameter is missing, or it isn't a hostname or a URL that can be checked",
			self::Forbidden => "The API can't be used from other websites in a browser, or your IP address is blocked",
			self::UnknownAddress => "There's nothing at this address",
			self::MethodNotAllowed => 'Only GET requests are supported',
			self::TooManyRequests => 'Too many requests from your IP address, try again later',
			self::InternalError => 'Something went wrong in the validator, try again later',
			self::Ipv6Only => "The host has only IPv6 addresses and the validator can't connect to them",
			self::BeingChecked => 'The host is being checked right now, try again in a few seconds',
			self::CheckedRecently => 'The host was checked on another port a moment ago, try again later',
		};
	}

}
