<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Http\FetchMetadata;

use MichalSpacekCz\Application\ActionMethodAttributes;
use Nette\Application\UI\Presenter;
use Nette\Http\IRequest;
use Nette\Utils\Arrays;
use Tracy\Debugger;

final readonly class ResourceIsolationPolicy
{

	public function __construct(
		private FetchMetadata $fetchMetadata,
		private IRequest $httpRequest,
		private bool $reportOnly = false,
	) {
	}


	/**
	 * Logs a request that isn't allowed, and lets it through when only reporting.
	 */
	public function shouldRefuse(Presenter $presenter): bool
	{
		if ($this->isRequestAllowed($presenter)) {
			return false;
		}
		$this->logRequest($presenter);
		return !$this->reportOnly;
	}


	/**
	 * Inspired by https://web.dev/articles/fetch-metadata#implementing_a_resource_isolation_policy
	 */
	private function isRequestAllowed(Presenter $presenter): bool
	{
		// Allow requests from browsers which don't send Fetch Metadata
		if ($this->fetchMetadata->getHeader(FetchMetadataHeader::Site) === null) {
			return true;
		}
		// Allow same-site and browser-initiated requests
		if (Arrays::contains(['same-origin', 'same-site', 'none'], $this->fetchMetadata->getHeader(FetchMetadataHeader::Site))) {
			return true;
		}
		// Allow simple top-level navigations, which a frame is not: the recipe this follows leaves framing to
		// X-Frame-Options and frame-ancestors, and those decline to paint a response that has already been produced.
		// That is enough for a page whose only cost is being looked at, and not for one that acts on being asked.
		if (
			$this->fetchMetadata->getHeader(FetchMetadataHeader::Mode) === 'navigate'
			&& $this->httpRequest->isMethod(IRequest::Get)
			&& !Arrays::contains(['object', 'embed', 'iframe', 'frame', 'fencedframe'], $this->fetchMetadata->getHeader(FetchMetadataHeader::Dest))
		) {
			return true;
		}

		// [OPTIONAL] Exempt paths/endpoints meant to be served cross-origin
		// In this app, presenter's action or render methods with the ResourceIsolationPolicyCrossSite attribute are allowed to be called cross-site
		if (ActionMethodAttributes::find($presenter, ResourceIsolationPolicyCrossSite::class) !== null) {
			return true;
		}

		// Reject all other requests that are cross-site and not navigational
		return false;
	}


	private function logRequest(Presenter $presenter): void
	{
		$placeholder = '[not sent]';
		$headers = [];
		foreach ($this->fetchMetadata->getAllHeaders() as $header => $value) {
			$headers[] = sprintf('%s: %s', $header, $value ?? $placeholder);
		}
		$message = sprintf(
			'%s %s; action: %s; param names: %s; headers: %s; user agent: %s',
			$this->httpRequest->getMethod(),
			$this->httpRequest->getUrl()->getAbsoluteUrl(),
			$presenter->getAction(true),
			implode(', ', array_keys($presenter->getParameters())),
			implode(', ', $headers),
			$this->httpRequest->getHeader('User-Agent') ?? $placeholder,
		);
		Debugger::log($message, 'cross-site');
	}

}
