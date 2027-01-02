<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use DateMalformedStringException;
use DateTimeImmutable;
use MichalSpacekCz\DateTime\DateTimeFactoryUtc;
use MichalSpacekCz\DateTime\Exceptions\CannotCreateDateTimeObjectException;
use MichalSpacekCz\Net\IpAddressType;
use MichalSpacekCz\Net\IpRanges;
use MichalSpacekCz\SecurityTxtValidator\HostResponse;
use MichalSpacekCz\SecurityTxtValidator\Issue\SecurityTxtIssueLevel;
use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidatorLogger;
use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidatorUrl;
use MichalSpacekCz\ShouldNotHappenException;
use Nette\Http\IResponse;
use Spaze\SecurityTxt\Check\SecurityTxtCheckHostResult;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtFetcherException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtNotFoundException;
use Spaze\SecurityTxt\Fetcher\SecurityTxtIpAddressType;
use Spaze\SecurityTxt\Fields\SecurityTxtUriField;
use Spaze\SecurityTxt\Json\SecurityTxtJsonValueFactory;
use Spaze\SecurityTxt\SecurityTxt;
use Spaze\SecurityTxt\SecurityTxtPrintableValue;
use Spaze\SecurityTxt\Violations\SecurityTxtSpecViolation;
use Throwable;
use Uri\WhatWg\Url;

final readonly class CheckResponseFactory
{

	public const int VERSION = 1;

	private const int MAX_ISSUES = 42; // A badly broken file has fewer, one made to flood the client has thousands
	private const string RFC_SECTION_URL = 'https://www.rfc-editor.org/rfc/rfc9116#section-';


	public function __construct(
		private DateTimeFactoryUtc $dateTimeFactory,
		private SecurityTxtJsonValueFactory $jsonValueFactory,
		private IssueCodes $issueCodes,
		private FetchErrorCodes $fetchErrorCodes,
		private IpRanges $ipRanges,
		private SecurityTxtValidatorLogger $logger,
		private string $responseTtl,
	) {
	}


	/**
	 * @return array<string, mixed>
	 * @throws CannotCreateDateTimeObjectException
	 * @throws DateMalformedStringException
	 * @throws ShouldNotHappenException
	 */
	public function create(SecurityTxtValidatorUrl $url, HostResponse $response): array
	{
		$result = $response->getResult();
		return [
			ResponseField::Version->getName() => self::VERSION,
			ResponseField::Host->getName() => $url->getHost(),
			ResponseField::Origin->getName() => $this->getOrigin($url),
			ResponseField::CheckedAt->getName() => $response->getFetchedAt()->format(DATE_RFC3339),
			ResponseField::Cached->getName() => $response->getFetchedAgo() !== null,
			ResponseField::Stale->getName() => $response->isStale(),
			ResponseField::NextCheckAt->getName() => $this->getNextCheckAt($response)->format(DATE_RFC3339),
			...($result instanceof SecurityTxtFetcherException ? $this->getFailure($url->getHost(), $result) : $this->getFile($result)),
		];
	}


	/**
	 * @throws ShouldNotHappenException
	 */
	private function getOrigin(SecurityTxtValidatorUrl $url): string
	{
		$origin = "{$url->getScheme()}://{$url->getAsciiHost()}";
		return $url->isDefaultPort() ? $origin : "{$origin}:{$url->getPort()}";
	}


	/**
	 * @throws CannotCreateDateTimeObjectException
	 * @throws DateMalformedStringException
	 */
	private function getNextCheckAt(HostResponse $response): DateTimeImmutable
	{
		$nextCheckAt = $response->getFetchedAt()->modify("+{$this->responseTtl}");
		$fetchAllowedIn = $response->getFetchAllowedIn();
		return $fetchAllowedIn === null ? $nextCheckAt : max($nextCheckAt, $this->dateTimeFactory->getNow()->add($fetchAllowedIn));
	}


	/**
	 * @return array<string, mixed>
	 * @throws ShouldNotHappenException
	 */
	private function getFile(SecurityTxtCheckHostResult $result): array
	{
		$securityTxt = $result->getSecurityTxt();
		$expires = $securityTxt->getExpires();
		$signature = $securityTxt->getSignatureVerifyResult();
		$redirects = [];
		foreach ($result->getRedirects() as $from => $to) {
			$redirects[] = [ResponseField::RedirectsFrom->getName() => $from, ResponseField::RedirectsTo->getName() => $to->toStrings()];
		}
		$contents = $result->getContents();
		return [
			ResponseField::Result->getName() => $this->getCheckResult($result)->value,
			ResponseField::Url->getName() => new SecurityTxtPrintableValue($result->getFinalUrl())->render(),
			ResponseField::Expires->getName() => $expires === null ? null : [
				ResponseField::ExpiresDate->getName() => $expires->getValue(),
				ResponseField::ExpiresInDays->getName() => $expires->inDays(),
				ResponseField::ExpiresExpired->getName() => $expires->isExpired(),
			],
			ResponseField::Signature->getName() => $signature === null ? null : [
				ResponseField::SignatureVerified->getName() => false, // The library accepts a signature without having its key too, and doesn't say so
				ResponseField::SignatureDate->getName() => gmdate(DATE_RFC3339, $signature->getDate()->getTimestamp()),
				ResponseField::SignatureKeyId->getName() => $signature->getKeyId(),
				ResponseField::SignatureFingerprint->getName() => $signature->getKeyFingerprint(),
			],
			ResponseField::Fields->getName() => $this->getFields($securityTxt),
			...$this->getIssues($result),
			ResponseField::Redirects->getName() => $redirects,
			...($this->jsonValueFactory->isUtf8($contents) ? [ResponseField::Contents->getName() => $contents] : [ResponseField::ContentsBase64->getName() => base64_encode($contents)]),
		];
	}


	private function getCheckResult(SecurityTxtCheckHostResult $result): CheckResult
	{
		if (!$result->isValid()) {
			return CheckResult::Invalid;
		}
		$hasWarnings = $result->getFetchWarnings() !== [] || $result->getLineWarnings() !== [] || $result->getFileWarnings() !== [];
		return $hasWarnings ? CheckResult::ValidWithWarnings : CheckResult::Valid;
	}


	/**
	 * @return array<string, list<string>|bool|null>
	 */
	private function getFields(SecurityTxt $securityTxt): array
	{
		return [
			'contact' => $this->getUris($securityTxt->getContact()),
			'encryption' => $this->getUris($securityTxt->getEncryption()),
			'canonical' => $this->getUris($securityTxt->getCanonical()),
			'preferredLanguages' => $securityTxt->getPreferredLanguages()?->getLanguages() ?? [],
			'policy' => $this->getUris($securityTxt->getPolicy()),
			'acknowledgments' => $this->getUris($securityTxt->getAcknowledgments()),
			'hiring' => $this->getUris($securityTxt->getHiring()),
			'csaf' => $this->getUris($securityTxt->getCsaf()),
			'bugBounty' => $securityTxt->getBugBounty()?->rewards(),
		];
	}


	/**
	 * @param list<SecurityTxtUriField> $fields
	 * @return list<string>
	 */
	private function getUris(array $fields): array
	{
		return array_map(fn(SecurityTxtUriField $field): string => $field->getUri(), $fields);
	}


	/**
	 * Errors first, so the limit can't hide why the file is invalid.
	 *
	 * @return array<string, mixed>
	 * @throws ShouldNotHappenException
	 */
	private function getIssues(SecurityTxtCheckHostResult $result): array
	{
		$errors = $this->getLevelIssues(SecurityTxtIssueLevel::Error, $result, [...$result->getFetchErrors(), ...$result->getFileErrors()], $result->getLineErrors());
		$warnings = $this->getLevelIssues(SecurityTxtIssueLevel::Warning, $result, [...$result->getFetchWarnings(), ...$result->getFileWarnings()], $result->getLineWarnings());
		$issues = [...$errors, ...$warnings];
		return [
			ResponseField::IssueCounts->getName() => [ResponseField::IssueCountsErrors->getName() => count($errors), ResponseField::IssueCountsWarnings->getName() => count($warnings)],
			ResponseField::IssuesTruncated->getName() => count($issues) > self::MAX_ISSUES,
			ResponseField::Issues->getName() => array_slice($issues, 0, self::MAX_ISSUES),
		];
	}


	/**
	 * @param list<SecurityTxtSpecViolation> $fileViolations
	 * @param array<int<1, max>, list<SecurityTxtSpecViolation>> $lineViolations
	 * @return list<array<string, string|int|null>>
	 * @throws ShouldNotHappenException
	 */
	private function getLevelIssues(SecurityTxtIssueLevel $level, SecurityTxtCheckHostResult $result, array $fileViolations, array $lineViolations): array
	{
		$issues = [];
		foreach ($fileViolations as $violation) {
			$issues[] = $this->getIssue($level, $violation);
		}
		foreach ($lineViolations as $line => $violations) {
			foreach ($violations as $violation) {
				$issues[] = $this->getIssue($level, $violation, $line, $result->getFetchResult()->getLine($line));
			}
		}
		return $issues;
	}


	/**
	 * @return array<string, string|int|null>
	 * @throws ShouldNotHappenException
	 */
	private function getIssue(SecurityTxtIssueLevel $level, SecurityTxtSpecViolation $violation, ?int $line = null, ?string $lineContents = null): array
	{
		$correctValue = $violation->getCorrectValue();
		$specSection = $violation->getSpecSection();
		return [
			ResponseField::IssuesLevel->getName() => $level->value,
			ResponseField::IssuesCode->getName() => $this->issueCodes->getCode($violation),
			ResponseField::IssuesLine->getName() => $line,
			ResponseField::IssuesLineContents->getName() => $lineContents === null ? null : $this->getText(rtrim($lineContents, "\r\n")),
			ResponseField::IssuesMessage->getName() => $violation->getMessage(),
			ResponseField::IssuesHowToFix->getName() => $violation->getHowToFix(),
			ResponseField::IssuesCorrectValue->getName() => $correctValue === null ? null : $this->getText($correctValue),
			ResponseField::IssuesSpecSection->getName() => $specSection,
			ResponseField::IssuesSpecUrl->getName() => $violation->getSpecUrl() ?? ($specSection === null ? null : self::RFC_SECTION_URL . $specSection),
		];
	}


	/**
	 * A string as it is in the file, encoded only when it can't be in JSON.
	 */
	private function getText(string|Url $value): string
	{
		return is_string($value) && $this->jsonValueFactory->isUtf8($value) ? $value : new SecurityTxtPrintableValue($value)->render();
	}


	/**
	 * @return array<string, mixed>
	 * @throws ShouldNotHappenException
	 */
	private function getFailure(string $host, SecurityTxtFetcherException $e): array
	{
		$result = CheckResult::CannotFetch;
		$locations = [];
		if ($e instanceof SecurityTxtNotFoundException) {
			$problem = LocationProblem::NotFound;
			foreach ($e->getSecurityTxtUrls() as $url => $location) {
				$locationProblem = LocationProblem::fromResponse($location['code'], $location['html'], $location['truncated']);
				if ($problem->isFileMissing() && !$locationProblem->isFileMissing()) {
					$problem = $locationProblem;
				}
				$locations[] = [
					ResponseField::LocationsUrl->getName() => $url,
					ResponseField::LocationsIp->getName() => $location['ip'],
					ResponseField::LocationsStatus->getName() => $location['code'],
					ResponseField::LocationsProblem->getName() => $locationProblem->value,
					ResponseField::LocationsProvider->getName() => $location['code'] === IResponse::S403_Forbidden ? $this->getProvider($host, $location['ip'], $location['type']) : null,
					ResponseField::LocationsRedirects->getName() => $location['redirects'],
				];
			}
			if ($problem->isFileMissing()) {
				$result = CheckResult::NotFound;
			}
			$code = $problem->value;
		} else {
			$code = $this->fetchErrorCodes->getCode($e);
		}
		return [
			ResponseField::Result->getName() => $result->value,
			ResponseField::Error->getName() => [ResponseField::ErrorCode->getName() => $code, ResponseField::ErrorMessage->getName() => $e->getMessage()],
			ResponseField::Locations->getName() => $locations,
		];
	}


	/**
	 * @return list<string>
	 */
	public function getErrorCodes(): array
	{
		$problems = array_filter(LocationProblem::cases(), fn(LocationProblem $problem): bool => $problem === LocationProblem::NotFound || !$problem->isFileMissing());
		return array_values(array_unique([...array_column($problems, 'value'), ...$this->fetchErrorCodes->getCodes()]));
	}


	private function getProvider(string $host, string $ip, SecurityTxtIpAddressType $type): ?string
	{
		try {
			return $this->ipRanges->getRangeName($ip, $type === SecurityTxtIpAddressType::V6 ? IpAddressType::V6 : IpAddressType::V4);
		} catch (Throwable $e) {
			$this->logger->logException($host, $e);
			return null;
		}
	}

}
