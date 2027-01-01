<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApiV1\Error;

use MichalSpacekCz\Application\AppRequest;
use MichalSpacekCz\SecurityTxtValidator\Api\ErrorResponseFactory;
use MichalSpacekCz\SecurityTxtValidator\Api\RequestError;
use Nette\Application\BadRequestException;
use Nette\Application\IPresenter;
use Nette\Application\Request;
use Nette\Application\Response;
use Nette\Http\IResponse;
use Override;
use Tracy\ILogger;

/**
 * Sends JSON for the unexpected errors too, a client shouldn't have to read an HTML page.
 */
final readonly class ErrorPresenter implements IPresenter
{

	public function __construct(
		private AppRequest $appRequest,
		private ErrorResponseFactory $errorResponseFactory,
		private ILogger $logger,
	) {
	}


	#[Override]
	public function run(Request $request): Response
	{
		$e = $this->appRequest->getException($request);
		if (!$e instanceof BadRequestException) {
			$this->logger->log($e, ILogger::EXCEPTION);
			return $this->errorResponseFactory->create(RequestError::InternalError);
		}
		$this->logger->log("HTTP code {$e->getHttpCode()}: {$e->getMessage()} in {$e->getFile()}:{$e->getLine()}", 'access');
		return $this->errorResponseFactory->create($e->getHttpCode() === IResponse::S405_MethodNotAllowed ? RequestError::MethodNotAllowed : RequestError::UnknownAddress);
	}

}
