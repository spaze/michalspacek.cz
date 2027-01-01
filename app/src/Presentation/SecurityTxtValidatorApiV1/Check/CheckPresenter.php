<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Check;

use DateInterval;
use DateTimeImmutable;
use MichalSpacekCz\Http\ForbiddenResponder;
use MichalSpacekCz\Http\Robots\Robots;
use MichalSpacekCz\Http\Robots\RobotsRule;
use MichalSpacekCz\SecurityTxtValidator\Api\CheckResponseFactory;
use MichalSpacekCz\SecurityTxtValidator\Api\ErrorResponseFactory;
use MichalSpacekCz\SecurityTxtValidator\Api\RequestError;
use MichalSpacekCz\SecurityTxtValidator\Exceptions\SecurityTxtValidatorException;
use MichalSpacekCz\SecurityTxtValidator\Exceptions\SecurityTxtValidatorHostBeingCheckedException;
use MichalSpacekCz\SecurityTxtValidator\Exceptions\SecurityTxtValidatorHostException;
use MichalSpacekCz\SecurityTxtValidator\Exceptions\SecurityTxtValidatorHostFetchedTooRecentlyException;
use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidator;
use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidatorHost;
use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidatorLogger;
use MichalSpacekCz\SecurityTxtValidator\Statistics\StatisticsSource;
use Nette\Application\Attributes\Requires;
use Nette\Application\UI\Presenter;
use Override;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtOnlyIpv6HostButIpv6DisabledException;

/**
 * Anything not caught here goes to the error presenter, which logs it and sends JSON too.
 *
 * Doesn't extend the other modules' base presenters because they send HTML pages, or allow cross-origin requests.
 */
#[Requires(methods: ['GET', 'HEAD'])]
final class CheckPresenter extends Presenter implements ForbiddenResponder
{

	private const int BEING_CHECKED_RETRY_AFTER = 5;


	public function __construct(
		private readonly SecurityTxtValidatorHost $validatorHost,
		private readonly SecurityTxtValidator $securityTxtValidator,
		private readonly CheckResponseFactory $checkResponseFactory,
		private readonly ErrorResponseFactory $errorResponseFactory,
		private readonly SecurityTxtValidatorLogger $logger,
		private readonly Robots $robots,
	) {
		parent::__construct();
	}


	#[Override]
	public function sendForbidden(): never
	{
		$this->sendError(RequestError::Forbidden);
	}


	/**
	 * @param mixed $host Not a string when the request has `host[]`, which should be the same error as a wrong hostname
	 */
	public function actionDefault(mixed $host = null): never
	{
		if (!is_string($host) || trim($host) === '') {
			$this->sendError(RequestError::InvalidHost);
		}
		try {
			$url = $this->validatorHost->getHost($host);
		} catch (SecurityTxtValidatorHostException $e) {
			$this->sendError(RequestError::InvalidHost, $e->getMessage());
		}
		try {
			$response = $this->checkResponseFactory->create($url, $this->securityTxtValidator->checkHost($url, StatisticsSource::ApiV1));
		} catch (SecurityTxtValidatorHostBeingCheckedException) {
			$this->sendError(RequestError::BeingChecked, retryAfter: self::BEING_CHECKED_RETRY_AFTER);
		} catch (SecurityTxtValidatorHostFetchedTooRecentlyException $e) {
			$this->sendError(RequestError::CheckedRecently, retryAfter: $this->getSeconds($e->getFetchAllowedIn()));
		} catch (SecurityTxtOnlyIpv6HostButIpv6DisabledException) {
			$this->sendError(RequestError::Ipv6Only);
		} catch (SecurityTxtValidatorException $e) {
			$this->logger->logException($url->getHost(), $e);
			$this->sendError(RequestError::InternalError);
		}
		$this->robots->setHeader([RobotsRule::NoIndex]);
		$this->sendJson($response);
	}


	private function sendError(RequestError $error, ?string $message = null, ?int $retryAfter = null): never
	{
		$this->sendResponse($this->errorResponseFactory->create($error, $message, $retryAfter));
	}


	private function getSeconds(DateInterval $interval): int
	{
		return new DateTimeImmutable('@0')->add($interval)->getTimestamp();
	}

}
