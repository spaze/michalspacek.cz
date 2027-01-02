<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Http;

use MichalSpacekCz\Http\FetchMetadata\ResourceIsolationPolicy;
use MichalSpacekCz\User\Manager;
use Nette\Application\Application;
use Nette\Application\IPresenter;
use Nette\Application\Request;
use Nette\Application\UI\Presenter;

/**
 * Checks requests to all presenters, no matter what base presenter they extend.
 */
final readonly class ForbiddenRequests
{

	public function __construct(
		private Application $application,
		private ResourceIsolationPolicy $resourceIsolationPolicy,
		private Manager $authenticator,
	) {
	}


	public function install(): void
	{
		$this->application->onPresenter[] = function (Application $application, IPresenter $presenter): void {
			if ($presenter instanceof Presenter) {
				$presenter->onStartup[] = function () use ($presenter): void {
					$this->check($presenter);
				};
			}
		};
	}


	private function check(Presenter $presenter): void
	{
		if ($presenter->getRequest()->getMethod() === Request::Forward) {
			return;
		}
		if ($this->resourceIsolationPolicy->shouldRefuse($presenter)) {
			$this->refuse($presenter, 'messages.forbidden.crossSite');
		}
		if ($this->authenticator->isForbidden()) {
			$this->refuse($presenter, 'messages.forbidden.spam');
		}
	}


	private function refuse(Presenter $presenter, string $message): never
	{
		if ($presenter instanceof ForbiddenResponder) {
			$presenter->sendForbidden();
		}
		$presenter->forward(':Www:Forbidden:', ['message' => $message]);
	}

}
