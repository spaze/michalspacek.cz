<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use DateTimeImmutable;
use MichalSpacekCz\SecurityTxtValidator\HostResponse;
use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidatorHost;
use MichalSpacekCz\Test\TestCaseRunner;
use Spaze\SecurityTxt\Check\SecurityTxtCheckHostResult;
use Spaze\SecurityTxt\Fetcher\SecurityTxtFetchResult;
use Spaze\SecurityTxt\SecurityTxt;
use Spaze\SecurityTxt\SecurityTxtHost;
use Spaze\SecurityTxt\Signature\SecurityTxtSignatureVerifyResult;
use Tester\Assert;
use Tester\TestCase;
use Uri\WhatWg\Url;

require __DIR__ . '/../../bootstrap.php';

/** @testCase */
final class ResponseFieldTest extends TestCase
{

	public function __construct(
		private readonly ExampleResponses $exampleResponses,
		private readonly CheckResponseFactory $checkResponseFactory,
		private readonly SecurityTxtValidatorHost $validatorHost,
	) {
	}


	/**
	 * The documentation lists the cases, so a field without one would be missing there, and a case without a field would be made up.
	 */
	public function testCasesAreTheFieldsInResponses(): void
	{
		$names = array_unique([
			...$this->getNames($this->exampleResponses->getFile()),
			...$this->getNames($this->getSignedFileNotUtf8()),
			...$this->getNames($this->exampleResponses->getNoFile()),
		]);
		$cases = array_column(ResponseField::cases(), 'value');
		sort($names);
		sort($cases);
		Assert::same($cases, $names);
	}


	/**
	 * @param array<array-key, mixed> $response
	 * @return list<string>
	 */
	private function getNames(array $response, string $parent = ''): array
	{
		$names = [];
		foreach ($response as $key => $value) {
			$name = is_string($key) ? $parent . $key : rtrim($parent, '.');
			$names[] = $name;
			if (is_array($value) && $name !== ResponseField::Fields->value) {
				$names = [...$names, ...$this->getNames($value, is_string($key) ? "{$name}." : $parent)];
			}
		}
		return $names;
	}


	/**
	 * @return array<string, mixed>
	 */
	private function getSignedFileNotUtf8(): array
	{
		$url = new Url('https://example.com/.well-known/security.txt');
		$securityTxt = new SecurityTxt()->withSignatureVerifyResult(new SecurityTxtSignatureVerifyResult('0123456789ABCDEF0123456789ABCDEF01234567', new DateTimeImmutable()));
		$result = new SecurityTxtCheckHostResult(new SecurityTxtHost($url), new SecurityTxtFetchResult($url, $url, [], "\xff", ["\xff"], [], []), [], [], [], [], [], [], $securityTxt, null, null, false, false, null);
		return $this->checkResponseFactory->create($this->validatorHost->getHost('example.com'), new HostResponse($result, new DateTimeImmutable(), null, null, false));
	}

}

TestCaseRunner::run(ResponseFieldTest::class);
