<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Presentation\SecurityTxtValidatorApi\Homepage;

use MichalSpacekCz\Presentation\SecurityTxtValidator\BasePresenter;

final class HomepagePresenter extends BasePresenter
{

	public function actionDefault(): void
	{
		$this->template->setParameters(new HomepageDefaultTemplateParameters());
	}

}
