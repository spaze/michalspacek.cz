<?php
declare(strict_types = 1);

namespace MichalSpacekCz\Http;

/**
 * A presenter that sends its own response to a forbidden request, not the page the others forward to.
 */
interface ForbiddenResponder
{

	public function sendForbidden(): never;

}
