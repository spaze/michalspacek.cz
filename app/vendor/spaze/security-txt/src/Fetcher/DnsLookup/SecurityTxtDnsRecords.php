<?php
declare(strict_types = 1);

namespace Spaze\SecurityTxt\Fetcher\DnsLookup;

final readonly class SecurityTxtDnsRecords
{

	/**
	 * @param list<string> $otherIpRecords
	 */
	public function __construct(
		private ?string $ipRecord,
		private ?string $ipv6Record,
		private array $otherIpRecords = [],
	) {
	}


	/**
	 * @return list<string>
	 */
	public function getOtherIpRecords(): array
	{
		return $this->otherIpRecords;
	}


	public function getIpRecord(): ?string
	{
		return $this->ipRecord;
	}


	public function getIpv6Record(): ?string
	{
		return $this->ipv6Record;
	}

}
