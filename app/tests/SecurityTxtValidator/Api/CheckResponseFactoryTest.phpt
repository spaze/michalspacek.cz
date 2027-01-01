<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use DateInterval;
use DateTimeImmutable;
use MichalSpacekCz\SecurityTxtValidator\HostResponse;
use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidatorHost;
use MichalSpacekCz\ShouldNotHappenException;
use MichalSpacekCz\Test\Database\Database;
use MichalSpacekCz\Test\DateTime\DateTimeMachineFactoryUtc;
use MichalSpacekCz\Test\NullLogger;
use MichalSpacekCz\Test\TestCaseRunner;
use Nette\Utils\Json;
use Override;
use RuntimeException;
use Spaze\SecurityTxt\Check\SecurityTxtCheckHostResult;
use Spaze\SecurityTxt\Check\SecurityTxtCheckHostResultFactory;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtFetcherException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtHostNotFoundException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtNotFoundException;
use Spaze\SecurityTxt\Fetcher\SecurityTxtFetchResult;
use Spaze\SecurityTxt\Fetcher\SecurityTxtIpAddressType;
use Spaze\SecurityTxt\Fetcher\SecurityTxtRedirects;
use Spaze\SecurityTxt\Fields\SecurityTxtBugBounty;
use Spaze\SecurityTxt\Fields\SecurityTxtContact;
use Spaze\SecurityTxt\Fields\SecurityTxtExpiresFactory;
use Spaze\SecurityTxt\Fields\SecurityTxtPreferredLanguages;
use Spaze\SecurityTxt\Parser\SecurityTxtParser;
use Spaze\SecurityTxt\Parser\SecurityTxtSplitLines;
use Spaze\SecurityTxt\SecurityTxt;
use Spaze\SecurityTxt\SecurityTxtHost;
use Spaze\SecurityTxt\Signature\SecurityTxtSignatureVerifyResult;
use Spaze\SecurityTxt\Violations\SecurityTxtContentTypeInvalid;
use Spaze\SecurityTxt\Violations\SecurityTxtTopLevelDiffers;
use Tester\Assert;
use Tester\TestCase;
use Uri\WhatWg\Url;

require __DIR__ . '/../../bootstrap.php';

/** @testCase */
final class CheckResponseFactoryTest extends TestCase
{

	private const string WELL_KNOWN_URL = 'https://example.com/.well-known/security.txt';
	private const string TOP_LEVEL_URL = 'https://example.com/security.txt';
	private const string FETCHED_AT = '2026-12-31T16:34:11+00:00';


	public function __construct(
		private readonly CheckResponseFactory $responseFactory,
		private readonly SecurityTxtValidatorHost $validatorHost,
		private readonly SecurityTxtParser $parser,
		private readonly SecurityTxtSplitLines $splitLines,
		private readonly SecurityTxtCheckHostResultFactory $checkHostResultFactory,
		private readonly SecurityTxtExpiresFactory $expiresFactory,
		private readonly DateTimeMachineFactoryUtc $dateTime,
		private readonly Database $database,
		private readonly NullLogger $logger,
	) {
	}


	#[Override]
	protected function tearDown(): void
	{
		$this->dateTime->setDateTime(null);
		$this->database->reset();
		$this->logger->reset();
	}


	public function testCreateValidFile(): void
	{
		$securityTxt = new SecurityTxt();
		$securityTxt->addContact(new SecurityTxtContact('https://example.com/contact'));
		$securityTxt->addContact(new SecurityTxtContact('mailto:security@example.com'));
		$expires = new DateTimeImmutable('+305 days 1 hour');
		$securityTxt->setExpires($this->expiresFactory->create($expires));
		$securityTxt->setPreferredLanguages(new SecurityTxtPreferredLanguages(['cs', 'en']));
		$securityTxt->setBugBounty(new SecurityTxtBugBounty(false));
		$signature = new SecurityTxtSignatureVerifyResult('4BD4C403AF2F9FCCB151FE61B64BDD6E464AB529', new DateTimeImmutable('2026-11-27T19:42:48+01:00'));
		$wellKnownUrl = new Url(self::WELL_KNOWN_URL);
		$finalUrl = new Url('https://www.example.com/.well-known/security.txt');
		$result = new SecurityTxtCheckHostResult(
			new SecurityTxtHost($wellKnownUrl),
			new SecurityTxtFetchResult($wellKnownUrl, $finalUrl, [self::WELL_KNOWN_URL => new SecurityTxtRedirects('https://www.example.com/.well-known/security.txt')], "# 🔒\n", ["# 🔒\n"], [], []),
			[],
			[],
			[],
			[],
			[],
			[],
			$securityTxt->withSignatureVerifyResult($signature),
			false,
			305,
			true,
			false,
			null,
		);
		$expected = [
			'version' => 1,
			'host' => 'example.com',
			'origin' => 'https://example.com',
			'checkedAt' => '2026-12-31T16:34:11+00:00',
			'cached' => false,
			'stale' => false,
			'nextCheckAt' => '2026-12-31T16:39:11+00:00',
			'result' => 'valid',
			'url' => 'https://www.example.com/.well-known/security.txt',
			'expires' => ['date' => $expires->format(DATE_RFC3339), 'inDays' => 305, 'expired' => false],
			'signature' => ['verified' => false, 'date' => '2026-11-27T18:42:48+00:00', 'keyId' => 'B64BDD6E464AB529', 'fingerprint' => '4BD4C403AF2F9FCCB151FE61B64BDD6E464AB529'],
			'fields' => [
				'contact' => ['https://example.com/contact', 'mailto:security@example.com'],
				'encryption' => [],
				'canonical' => [],
				'preferredLanguages' => ['cs', 'en'],
				'policy' => [],
				'acknowledgments' => [],
				'hiring' => [],
				'csaf' => [],
				'bugBounty' => false,
			],
			'issueCounts' => ['errors' => 0, 'warnings' => 0],
			'issuesTruncated' => false,
			'issues' => [],
			'redirects' => [['from' => self::WELL_KNOWN_URL, 'to' => ['https://www.example.com/.well-known/security.txt']]],
			'contents' => "# 🔒\n",
		];
		Assert::same($expected, $this->create($result));
	}


	public function testCreateFileWithIssues(): void
	{
		$contents = "Contact: foo\nBug-Bounty: maybe\nPreferred-Languages: en; cs\n";
		$url = new Url(self::WELL_KNOWN_URL);
		$errors = [new SecurityTxtContentTypeInvalid($url, 'text/html')];
		$warnings = [new SecurityTxtTopLevelDiffers('foo', 'bar')];
		$response = $this->create($this->check($contents, $errors, $warnings));
		Assert::same('invalid', $response['result']);
		Assert::null($response['expires']);
		Assert::null($response['signature']);
		assert(is_array($response['fields']) && is_array($response['issues']));
		Assert::same(['foo'], $response['fields']['contact']);
		$issues = [];
		foreach ($response['issues'] as $issue) {
			assert(is_array($issue));
			$issues[] = [$issue['level'], $issue['code'], $issue['line'], $issue['specUrl']];
		}
		$expected = [
			['error', 'content-type-invalid', null, 'https://www.rfc-editor.org/rfc/rfc9116#section-3'],
			['error', 'no-expires', null, 'https://www.rfc-editor.org/rfc/rfc9116#section-2.5.5'],
			['error', 'contact-not-uri', 1, 'https://www.rfc-editor.org/rfc/rfc9116#section-2.5.3'],
			['error', 'bug-bounty-wrong-value', 2, 'https://www.iana.org/assignments/security-txt-fields/security-txt-fields.xhtml#security-txt-fields'],
			['error', 'preferred-languages-separator-not-comma', 3, 'https://www.rfc-editor.org/rfc/rfc9116#section-2.5.8'],
			['warning', 'top-level-differs', null, 'https://www.rfc-editor.org/rfc/rfc9116#section-3'],
		];
		Assert::same($expected, $issues);
		Assert::same(['errors' => 5, 'warnings' => 1], $response['issueCounts']);
		$expected = [
			'level' => 'error',
			'code' => 'preferred-languages-separator-not-comma',
			'line' => 3,
			'lineContents' => 'Preferred-Languages: en; cs',
			'message' => 'The Preferred-Languages field uses a wrong separator (#1 ;), separate multiple values with a comma (,)',
			'howToFix' => 'Use a comma (,) to list multiple languages in the Preferred-Languages field',
			'correctValue' => 'en, cs',
			'specSection' => '2.5.8',
			'specUrl' => 'https://www.rfc-editor.org/rfc/rfc9116#section-2.5.8',
		];
		Assert::same($expected, $response['issues'][4]);
	}


	public function testCreateFileWithWarningsOnly(): void
	{
		$contents = "Contact: https://example.com/\nExpires: " . new DateTimeImmutable('+2 years')->format(DATE_RFC3339) . "\n";
		$response = $this->create($this->check($contents));
		Assert::same('valid-with-warnings', $response['result']);
		assert(is_array($response['issues']) && is_array($response['issues'][0]));
		Assert::same('expires-too-long', $response['issues'][0]['code']);
		Assert::same('warning', $response['issues'][0]['level']);
	}


	public function testCreateIssuesErrorsFirstThenByLine(): void
	{
		$expires = new DateTimeImmutable('+2 years')->format(DATE_RFC3339);
		$contents = "Expires: {$expires}\nContact: foo\n X-Foo: bar\n-----BEGIN PGP SIGNED MESSAGE-----\n";
		$response = $this->create($this->check($contents));
		assert(is_array($response['issues']));
		$issues = [];
		foreach ($response['issues'] as $issue) {
			assert(is_array($issue));
			$issues[] = [$issue['level'], $issue['line'], $issue['code']];
		}
		$expected = [
			['error', 1, 'signed-file-malformed'],
			['error', 2, 'contact-not-uri'],
			['error', 3, 'line-leading-whitespace'],
			['warning', 1, 'expires-too-long'],
			['warning', 3, 'unknown-field'],
		];
		Assert::same($expected, $issues);
	}


	public function testCreateWarningAboutTheWholeFile(): void
	{
		$contents = "Contact: https://example.com/\nExpires: " . new DateTimeImmutable('+100 days')->format(DATE_RFC3339) . "\nCanonical: https://example.org/\n";
		$response = $this->create($this->check($contents));
		Assert::same('valid-with-warnings', $response['result']);
		assert(is_array($response['issues']));
		Assert::same([null], array_column($response['issues'], 'line'));
		Assert::same(['canonical-uri-mismatch'], array_column($response['issues'], 'code'));
	}


	public function testCreateTooManyIssues(): void
	{
		$expires = new DateTimeImmutable('+100 days')->format(DATE_RFC3339);
		$contents = "Contact: https://example.com/\nExpires: {$expires}\n" . str_repeat("X-Foo: bar\n", 50) . "foo\n";
		$response = $this->create($this->check($contents));
		assert(is_array($response['issues']));
		Assert::count(42, $response['issues']);
		Assert::same(['errors' => 1, 'warnings' => 50], $response['issueCounts']);
		Assert::true($response['issuesTruncated']);
		Assert::same(['error', 'warning'], array_slice(array_column($response['issues'], 'level'), 0, 2));
		Assert::same([53, 3, 4], array_slice(array_column($response['issues'], 'line'), 0, 3));
	}


	public function testCreateAsManyIssuesAsTheLimit(): void
	{
		$expires = new DateTimeImmutable('+100 days')->format(DATE_RFC3339);
		$response = $this->create($this->check("Contact: https://example.com/\nExpires: {$expires}\n" . str_repeat("X-Foo: bar\n", 42)));
		assert(is_array($response['issues']));
		Assert::count(42, $response['issues']);
		Assert::same(['errors' => 0, 'warnings' => 42], $response['issueCounts']);
		Assert::false($response['issuesTruncated']);
	}


	public function testCreateIssueValuesAsInFile(): void
	{
		$expires = new DateTimeImmutable('+100 days')->format(DATE_RFC3339);
		$contents = "Contact: https://example.com/\nExpires: {$expires}\n # Nahlášení\tchyb\r\nPolicy : https://example.com/zásady\n";
		$response = $this->create($this->check($contents));
		assert(is_array($response['issues']));
		Assert::same([" # Nahlášení\tchyb", 'Policy : https://example.com/zásady'], array_column($response['issues'], 'lineContents'));
		Assert::same(["# Nahlášení\tchyb", 'Policy: https://example.com/zásady'], array_column($response['issues'], 'correctValue'));
	}


	public function testCreateFileNotUtf8(): void
	{
		$contents = "Contact: https://example.com/\xE1\n";
		$response = $this->create($this->check($contents));
		Assert::hasNotKey('contents', $response);
		Assert::same(base64_encode($contents), $response['contentsBase64']);
		assert(is_array($response['fields']) && is_array($response['issues']));
		Assert::same([], $response['fields']['contact']);
		Assert::same([null, 'Contact: https://example.com/%E1'], array_column($response['issues'], 'lineContents'));
		Assert::noError(fn(): string => Json::encode($response));
	}


	public function testCreateTiming(): void
	{
		$responses = [
			'cached' => ['PT60S', null, false],
			'cached, no fetch yet' => ['PT10S', 'PT20S', false],
			'cached, another port fetched later' => ['PT285S', 'PT25S', false],
			'stale' => ['PT30M', 'PT20S', true],
		];
		$timing = [];
		foreach ($responses as $name => [$ago, $allowedIn, $isStale]) {
			$fetchedAgo = new DateInterval($ago);
			$this->dateTime->setDateTime(new DateTimeImmutable(self::FETCHED_AT)->add($fetchedAgo));
			$response = $this->create($this->hostNotFound(), fetchedAgo: $fetchedAgo, fetchAllowedIn: $allowedIn === null ? null : new DateInterval($allowedIn), isStale: $isStale);
			$timing[$name] = [$response['checkedAt'], $response['cached'], $response['stale'], $response['nextCheckAt']];
		}
		$expected = [
			'cached' => ['2026-12-31T16:34:11+00:00', true, false, '2026-12-31T16:39:11+00:00'],
			'cached, no fetch yet' => ['2026-12-31T16:34:11+00:00', true, false, '2026-12-31T16:39:11+00:00'],
			'cached, another port fetched later' => ['2026-12-31T16:34:11+00:00', true, false, '2026-12-31T16:39:21+00:00'],
			'stale' => ['2026-12-31T16:34:11+00:00', true, true, '2026-12-31T17:04:31+00:00'],
		];
		Assert::same($expected, $timing);
	}


	public function testCreateHostAndOrigin(): void
	{
		$hosts = [];
		foreach (['example.com', 'http://example.com/foo', 'http://example.com:8080', 'https://example.com:443', 'https://foó.example:8443'] as $host) {
			$response = $this->create($this->hostNotFound(), $host);
			$hosts[$host] = [$response['host'], $response['origin']];
		}
		$expected = [
			'example.com' => ['example.com', 'https://example.com'],
			'http://example.com/foo' => ['example.com', 'https://example.com'],
			'http://example.com:8080' => ['example.com', 'https://example.com:8080'],
			'https://example.com:443' => ['example.com', 'https://example.com'],
			'https://foó.example:8443' => ['foó.example', 'https://xn--fo-6ja.example:8443'],
		];
		Assert::same($expected, $hosts);
	}


	public function testCreateFetchFailure(): void
	{
		$response = $this->create($this->hostNotFound());
		Assert::same('cannot-fetch', $response['result']);
		Assert::same(['code' => 'host-not-found', 'message' => "Can't open https://example.com/.well-known/security.txt, can't resolve example.com"], $response['error']);
		Assert::same([], $response['locations']);
		Assert::hasNotKey('url', $response);
	}


	public function testCreateLocations(): void
	{
		$this->database->addFetchFieldResult('Cloudflare');
		$response = $this->create($this->notFound([403, false, false, ['https://www.example.com/']], [404, false, false]));
		Assert::same('cannot-fetch', $response['result']);
		$expected = [
			['url' => self::WELL_KNOWN_URL, 'ip' => '192.0.2.1', 'status' => 403, 'problem' => 'http-error', 'provider' => 'Cloudflare', 'redirects' => ['https://www.example.com/']],
			['url' => self::TOP_LEVEL_URL, 'ip' => '192.0.2.1', 'status' => 404, 'problem' => 'not-found', 'provider' => null, 'redirects' => []],
		];
		Assert::same($expected, $response['locations']);
	}


	public function testCreateLocationsIpv6Provider(): void
	{
		$this->database->addFetchFieldResult('Cloudflare');
		$response = $this->create($this->notFound([403, false, false], [404, false, false], '2001:db8::1', SecurityTxtIpAddressType::V6));
		assert(is_array($response['locations']));
		Assert::same(['Cloudflare', null], array_column($response['locations'], 'provider'));
	}


	public function testCreateLocationsNoReason(): void
	{
		Assert::exception(function (): void {
			$this->create($this->notFound([200, false, false], [404, false, false]));
		}, ShouldNotHappenException::class, "No reason why there's no file, the HTTP code is 200");
	}


	public function testCreateLocationsProviderLookupFails(): void
	{
		$this->database->willThrowOnRead(new RuntimeException('No database'));
		$response = $this->create($this->notFound([403, false, false], [404, false, false]));
		assert(is_array($response['locations']) && is_array($response['locations'][0]));
		Assert::null($response['locations'][0]['provider']);
		Assert::same(['example.com: No database'], $this->logger->getLogged());
	}


	public function testGetErrorCodes(): void
	{
		$codes = $this->responseFactory->getErrorCodes();
		Assert::same(['not-found', 'too-long', 'http-error'], array_slice($codes, 0, 3));
		Assert::same(array_values(array_unique($codes)), $codes);
		Assert::contains('host-not-found', $codes);
		Assert::notContains('html-page', $codes);
	}


	public function testCreateNotFoundOrCannotFetch(): void
	{
		$missing = [404, false, false];
		$html = [200, true, false];
		$tooLong = [200, false, true];
		$locations = [
			'missing' => [$missing, $missing],
			'gone' => [[410, false, false], $missing],
			'missing, long error page' => [[404, false, true], $missing],
			'HTML' => [$html, $html],
			'long HTML' => [[200, true, true], $missing],
			'too long' => [$tooLong, $missing],
			'missing, then too long' => [$missing, $tooLong],
			'server error, then too long' => [[500, false, false], $tooLong],
			'bad request' => [[400, false, false], $missing],
			'too long, then server error' => [$tooLong, [500, false, true]],
		];
		$results = [];
		foreach ($locations as $name => [$wellKnown, $topLevel]) {
			$response = $this->create($this->notFound($wellKnown, $topLevel));
			assert(is_array($response['error']) && is_array($response['locations']));
			$results[$name] = [$response['result'], $response['error']['code'], array_column($response['locations'], 'problem')];
		}
		$expected = [
			'missing' => ['not-found', 'not-found', ['not-found', 'not-found']],
			'gone' => ['not-found', 'not-found', ['not-found', 'not-found']],
			'missing, long error page' => ['not-found', 'not-found', ['not-found', 'not-found']],
			'HTML' => ['not-found', 'not-found', ['html-page', 'html-page']],
			'long HTML' => ['not-found', 'not-found', ['html-page', 'not-found']],
			'too long' => ['cannot-fetch', 'too-long', ['too-long', 'not-found']],
			'missing, then too long' => ['cannot-fetch', 'too-long', ['not-found', 'too-long']],
			'server error, then too long' => ['cannot-fetch', 'http-error', ['http-error', 'too-long']],
			'bad request' => ['cannot-fetch', 'http-error', ['http-error', 'not-found']],
			'too long, then server error' => ['cannot-fetch', 'too-long', ['too-long', 'http-error']],
		];
		Assert::same($expected, $results);
	}


	/**
	 * @return array<string, mixed>
	 */
	private function create(
		SecurityTxtCheckHostResult|SecurityTxtFetcherException $result,
		string $host = 'example.com',
		?DateInterval $fetchedAgo = null,
		?DateInterval $fetchAllowedIn = null,
		bool $isStale = false,
	): array {
		$response = new HostResponse($result, new DateTimeImmutable(self::FETCHED_AT), $fetchedAgo, $fetchAllowedIn, $isStale);
		return $this->responseFactory->create($this->validatorHost->getHost($host), $response);
	}


	/**
	 * @param list<SecurityTxtContentTypeInvalid> $errors
	 * @param list<SecurityTxtTopLevelDiffers> $warnings
	 */
	private function check(string $contents, array $errors = [], array $warnings = []): SecurityTxtCheckHostResult
	{
		$url = new Url(self::WELL_KNOWN_URL);
		$fetchResult = new SecurityTxtFetchResult($url, $url, [], $contents, $this->splitLines->splitLines($contents), $errors, $warnings);
		return $this->checkHostResultFactory->create(new SecurityTxtHost($url), $this->parser->parseFetchResult($fetchResult));
	}


	private function hostNotFound(): SecurityTxtHostNotFoundException
	{
		$url = new Url(self::WELL_KNOWN_URL);
		return new SecurityTxtHostNotFoundException($url, new SecurityTxtHost($url));
	}


	/**
	 * @param array{0:int, 1:bool, 2:bool, 3?:list<string>} $wellKnown HTTP code, HTML page, too long, redirects
	 * @param array{0:int, 1:bool, 2:bool, 3?:list<string>} $topLevel
	 */
	private function notFound(array $wellKnown, array $topLevel, string $ip = '192.0.2.1', SecurityTxtIpAddressType $type = SecurityTxtIpAddressType::V4): SecurityTxtNotFoundException
	{
		$urls = [];
		foreach ([self::WELL_KNOWN_URL => $wellKnown, self::TOP_LEVEL_URL => $topLevel] as $url => $location) {
			$urls[$url] = [
				'ip' => $ip,
				'type' => $type->value,
				'code' => $location[0],
				'redirects' => $location[3] ?? [],
				'html' => $location[1],
				'truncated' => $location[2],
			];
		}
		return new SecurityTxtNotFoundException($urls, new Url(self::WELL_KNOWN_URL));
	}

}

TestCaseRunner::run(CheckResponseFactoryTest::class);
