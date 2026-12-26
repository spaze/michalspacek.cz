<?php
declare(strict_types = 1);

namespace Spaze\SecurityTxt\Fetcher;

use IPLib\Factory;
use IPLib\Range\Type;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtHostIpAddressInvalidException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtHostIpAddressNotPublicException;
use Spaze\SecurityTxt\SecurityTxtHost;
use Uri\WhatWg\Url;

final class SecurityTxtIpAddressValidator
{

	/**
	 * RFC 6052 NAT64 well-known prefix 64:ff9b::/96 in hex, the embedded IPv4 address is the last 32 bits.
	 */
	private const string NAT64_WELL_KNOWN_PREFIX = '0064ff9b0000000000000000';


	/**
	 * @throws SecurityTxtHostIpAddressInvalidException
	 * @throws SecurityTxtHostIpAddressNotPublicException
	 */
	public function validate(string $ipAddress, SecurityTxtIpAddressType $type, SecurityTxtHost $host, Url $url, ?SecurityTxtRedirects $redirects = null): void
	{
		if (filter_var($ipAddress, FILTER_VALIDATE_IP, $this->getFilterFlag($type)) === false) {
			throw new SecurityTxtHostIpAddressInvalidException($host, $ipAddress, $type, $url, $redirects);
		}
		if (!$this->isPublic($ipAddress)) {
			throw new SecurityTxtHostIpAddressNotPublicException($host, $ipAddress, $url, $redirects);
		}
	}


	/**
	 * Public for PHP, and for ip-lib too when it is installed, each has a list of its own and ip-lib's has ranges that PHP takes as public, like multicast. An IPv6 address
	 * outside 2000::/3, the only range IANA assigns global unicast addresses from, is refused with no list having to know its range. The NAT64 well-known prefix is the
	 * exception, because that is how an IPv6-only host with DNS64/NAT64 reaches an IPv4-only site, so such an address is as public as the IPv4 address in it.
	 *
	 * The address is checked as `inet_ntop()` writes it, because PHP refuses any IPv6 address written with an IPv4 address at the end as if it was IPv4-mapped.
	 */
	private function isPublic(string $ipAddress): bool
	{
		$binary = inet_pton($ipAddress);
		if ($binary === false) {
			return false;
		}
		$hex = bin2hex($binary);
		if (str_starts_with($hex, self::NAT64_WELL_KNOWN_PREFIX)) {
			$embedded = inet_ntop(substr($binary, 12));
			return $embedded !== false && $this->isPublic($embedded);
		}
		$canonical = inet_ntop($binary);
		return (strlen($binary) === 4 || in_array($hex[0], ['2', '3'], true))
			&& $canonical !== false
			&& filter_var($canonical, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false
			&& (!class_exists(Factory::class) || Factory::parseAddressString($canonical)?->getRangeType() === Type::T_PUBLIC);
	}


	private function getFilterFlag(SecurityTxtIpAddressType $type): int
	{
		return match ($type) {
			SecurityTxtIpAddressType::V4 => FILTER_FLAG_IPV4,
			SecurityTxtIpAddressType::V6 => FILTER_FLAG_IPV6,
		};
	}

}
