<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use DateTimeImmutable;
use MichalSpacekCz\DateTime\DateTimeFactoryUtc;
use MichalSpacekCz\SecurityTxtValidator\HostResponse;
use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidatorUrl;
use Spaze\SecurityTxt\Check\SecurityTxtCheckHostResult;
use Spaze\SecurityTxt\Check\SecurityTxtCheckHostResultFactory;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtFetcherException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtNotFoundException;
use Spaze\SecurityTxt\Fetcher\SecurityTxtFetchResult;
use Spaze\SecurityTxt\Fetcher\SecurityTxtIpAddressType;
use Spaze\SecurityTxt\Fetcher\SecurityTxtRedirects;
use Spaze\SecurityTxt\Parser\SecurityTxtParser;
use Spaze\SecurityTxt\Parser\SecurityTxtSplitLines;
use Spaze\SecurityTxt\SecurityTxtHost;
use Uri\WhatWg\Url;

/**
 * What the API would really say about a made-up host, for the documentation.
 */
final readonly class ExampleResponses
{

	private const string WELL_KNOWN_URL = 'https://example.com/.well-known/security.txt';
	private const string TOP_LEVEL_URL = 'https://example.com/security.txt';
	private const string FINAL_URL = 'https://www.example.com/.well-known/security.txt';


	public function __construct(
		private CheckResponseFactory $checkResponseFactory,
		private SecurityTxtParser $securityTxtParser,
		private SecurityTxtSplitLines $splitLines,
		private SecurityTxtCheckHostResultFactory $checkHostResultFactory,
		private DateTimeFactoryUtc $dateTimeFactory,
	) {
	}


	/**
	 * @return array<string, mixed>
	 */
	public function getFile(): array
	{
		$now = $this->dateTimeFactory->getNow();
		$contents = "Contact: mailto:security@example.com\nExpires: {$now->modify('+9 months midnight')->format(DATE_RFC3339)}\nPreferred-Languages: en, cz\n";
		$url = new Url(self::WELL_KNOWN_URL);
		$redirects = [self::WELL_KNOWN_URL => new SecurityTxtRedirects(self::FINAL_URL)];
		$fetchResult = new SecurityTxtFetchResult($url, new Url(self::FINAL_URL), $redirects, $contents, $this->splitLines->splitLines($contents), [], []);
		return $this->create($this->checkHostResultFactory->create(new SecurityTxtHost($url), $this->securityTxtParser->parseFetchResult($fetchResult)), $now);
	}


	/**
	 * @return array<string, mixed>
	 */
	public function getNoFile(): array
	{
		$location = ['ip' => '192.0.2.1', 'type' => SecurityTxtIpAddressType::V4->value, 'redirects' => [], 'html' => false, 'truncated' => false];
		$locations = [self::WELL_KNOWN_URL => ['code' => 503] + $location, self::TOP_LEVEL_URL => ['code' => 404] + $location];
		return $this->create(new SecurityTxtNotFoundException($locations, new Url(self::WELL_KNOWN_URL)), $this->dateTimeFactory->getNow());
	}


	/**
	 * @return array<string, mixed>
	 */
	private function create(SecurityTxtCheckHostResult|SecurityTxtFetcherException $result, DateTimeImmutable $now): array
	{
		return $this->checkResponseFactory->create(new SecurityTxtValidatorUrl(new Url(self::WELL_KNOWN_URL)), new HostResponse($result, $now, null, null, false));
	}

}
