<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Issue;

enum SecurityTxtIssueLevel: string
{

	case Error = 'error';
	case Warning = 'warning';

}
