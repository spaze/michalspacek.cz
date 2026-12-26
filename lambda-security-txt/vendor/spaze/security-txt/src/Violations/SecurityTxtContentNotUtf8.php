<?php
declare(strict_types = 1);

namespace Spaze\SecurityTxt\Violations;

use Spaze\SecurityTxt\SecurityTxtContentType;

final class SecurityTxtContentNotUtf8 extends SecurityTxtSpecViolation
{

	/**
	 * @param string|null $encoding The encoding the file is in, when it's known
	 */
	public function __construct(?string $encoding = null)
	{
		$utf8 = strtoupper(SecurityTxtContentType::CHARSET);
		if ($encoding !== null) {
			$format = 'The file content is encoded in %s, not in %s';
			$values = [$encoding, $utf8];
			$howToFix = 'Save the file as %s without a byte order mark (BOM)';
			$howToFixValues = [$utf8];
		} else {
			$format = 'The file content is not encoded in %s';
			$values = [$utf8];
			$howToFix = "Replace each byte the lines say isn't %s with the character it was meant to be, encoded in %s";
			$howToFixValues = [$utf8, $utf8];
		}
		parent::__construct(
			func_get_args(),
			$format,
			$values,
			'draft-foudil-securitytxt-00',
			null,
			$howToFix,
			$howToFixValues,
			'4',
		);
	}

}
