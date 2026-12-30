<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator;

use DateInterval;
use DateTimeImmutable;
use Spaze\SecurityTxt\Check\SecurityTxtCheckHostResult;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtFetcherException;

/**
 * What a host said: its checked file, or why there was no file to check.
 */
final readonly class HostResponse
{

	/**
	 * @param DateInterval|null $fetchedAgo Null when fetched just now
	 * @param DateInterval|null $fetchAllowedIn Null when fetched just now, or when it can be fetched again
	 */
	public function __construct(
		private SecurityTxtCheckHostResult|SecurityTxtFetcherException $result,
		private DateTimeImmutable $fetchedAt,
		private ?DateInterval $fetchedAgo,
		private ?DateInterval $fetchAllowedIn,
		private bool $isStale,
	) {
	}


	public function getResult(): SecurityTxtCheckHostResult|SecurityTxtFetcherException
	{
		return $this->result;
	}


	public function getFetchedAt(): DateTimeImmutable
	{
		return $this->fetchedAt;
	}


	public function getFetchedAgo(): ?DateInterval
	{
		return $this->fetchedAgo;
	}


	public function getFetchAllowedIn(): ?DateInterval
	{
		return $this->fetchAllowedIn;
	}


	/**
	 * Too old to be used normally, but the host can't be fetched again yet.
	 */
	public function isStale(): bool
	{
		return $this->isStale;
	}

}
