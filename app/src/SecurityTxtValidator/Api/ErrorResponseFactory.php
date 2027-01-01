<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use MichalSpacekCz\Http\Robots\Robots;
use MichalSpacekCz\Http\Robots\RobotsRule;
use Nette\Application\Responses\JsonResponse;
use Nette\Http\IResponse;

final readonly class ErrorResponseFactory
{

	public function __construct(
		private IResponse $httpResponse,
		private Robots $robots,
	) {
	}


	/**
	 * @param int|null $retryAfter Seconds, null when trying again won't help or there's no telling when it will
	 */
	public function create(RequestError $error, ?string $message = null, ?int $retryAfter = null): JsonResponse
	{
		$this->httpResponse->setCode($error->getHttpCode());
		if ($retryAfter !== null) {
			$this->httpResponse->setHeader('Retry-After', (string)$retryAfter);
		}
		$this->robots->setHeader([RobotsRule::NoIndex]);
		return new JsonResponse([
			ResponseField::Version->getName() => CheckResponseFactory::VERSION,
			ResponseField::Error->getName() => [
				ResponseField::ErrorCode->getName() => $error->value,
				ResponseField::ErrorMessage->getName() => $message ?? $error->getMessage(),
			],
		]);
	}

}
