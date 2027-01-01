<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use MichalSpacekCz\ShouldNotHappenException;
use Spaze\SecurityTxt\Violations\SecurityTxtAcknowledgmentsNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtAcknowledgmentsNotUri;
use Spaze\SecurityTxt\Violations\SecurityTxtBugBountyWrongCase;
use Spaze\SecurityTxt\Violations\SecurityTxtBugBountyWrongValue;
use Spaze\SecurityTxt\Violations\SecurityTxtByteOrderMark;
use Spaze\SecurityTxt\Violations\SecurityTxtCanonicalNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtCanonicalNotUri;
use Spaze\SecurityTxt\Violations\SecurityTxtCanonicalUriMismatch;
use Spaze\SecurityTxt\Violations\SecurityTxtContactNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtContactNotUri;
use Spaze\SecurityTxt\Violations\SecurityTxtContentNotUtf8;
use Spaze\SecurityTxt\Violations\SecurityTxtContentTypeInvalid;
use Spaze\SecurityTxt\Violations\SecurityTxtContentTypeWrongCharset;
use Spaze\SecurityTxt\Violations\SecurityTxtCsafNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtCsafNotUri;
use Spaze\SecurityTxt\Violations\SecurityTxtCsafWrongFile;
use Spaze\SecurityTxt\Violations\SecurityTxtEncryptionNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtEncryptionNotUri;
use Spaze\SecurityTxt\Violations\SecurityTxtExpired;
use Spaze\SecurityTxt\Violations\SecurityTxtExpiresOldFormat;
use Spaze\SecurityTxt\Violations\SecurityTxtExpiresSoon;
use Spaze\SecurityTxt\Violations\SecurityTxtExpiresTooLong;
use Spaze\SecurityTxt\Violations\SecurityTxtExpiresWrongFormat;
use Spaze\SecurityTxt\Violations\SecurityTxtFieldUriInWellKnown;
use Spaze\SecurityTxt\Violations\SecurityTxtFieldWhitespaceBeforeColon;
use Spaze\SecurityTxt\Violations\SecurityTxtFieldWrongSpaceAfterColon;
use Spaze\SecurityTxt\Violations\SecurityTxtFileLocationNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtFileLocationNotUri;
use Spaze\SecurityTxt\Violations\SecurityTxtHiringNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtHiringNotUri;
use Spaze\SecurityTxt\Violations\SecurityTxtLineControlCharacter;
use Spaze\SecurityTxt\Violations\SecurityTxtLineLeadingWhitespace;
use Spaze\SecurityTxt\Violations\SecurityTxtLineNeitherFieldNorComment;
use Spaze\SecurityTxt\Violations\SecurityTxtLineNoEol;
use Spaze\SecurityTxt\Violations\SecurityTxtLineNotUtf8;
use Spaze\SecurityTxt\Violations\SecurityTxtLineNulByte;
use Spaze\SecurityTxt\Violations\SecurityTxtLineWrongEol;
use Spaze\SecurityTxt\Violations\SecurityTxtMultipleBugBounty;
use Spaze\SecurityTxt\Violations\SecurityTxtMultipleExpires;
use Spaze\SecurityTxt\Violations\SecurityTxtMultiplePreferredLanguages;
use Spaze\SecurityTxt\Violations\SecurityTxtNoContact;
use Spaze\SecurityTxt\Violations\SecurityTxtNoExpires;
use Spaze\SecurityTxt\Violations\SecurityTxtPolicyNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtPolicyNotUri;
use Spaze\SecurityTxt\Violations\SecurityTxtPossibelFieldTypo;
use Spaze\SecurityTxt\Violations\SecurityTxtPreferredLanguagesCommonMistake;
use Spaze\SecurityTxt\Violations\SecurityTxtPreferredLanguagesEmpty;
use Spaze\SecurityTxt\Violations\SecurityTxtPreferredLanguagesSeparatorNotComma;
use Spaze\SecurityTxt\Violations\SecurityTxtPreferredLanguagesWrongLanguageTags;
use Spaze\SecurityTxt\Violations\SecurityTxtRedirectNotHttps;
use Spaze\SecurityTxt\Violations\SecurityTxtSignatureCannotVerify;
use Spaze\SecurityTxt\Violations\SecurityTxtSignatureExpired;
use Spaze\SecurityTxt\Violations\SecurityTxtSignatureExtensionNotLoaded;
use Spaze\SecurityTxt\Violations\SecurityTxtSignatureInvalid;
use Spaze\SecurityTxt\Violations\SecurityTxtSignatureKeyExpired;
use Spaze\SecurityTxt\Violations\SecurityTxtSignatureKeyRevoked;
use Spaze\SecurityTxt\Violations\SecurityTxtSignedButNoCanonical;
use Spaze\SecurityTxt\Violations\SecurityTxtSignedFileMalformed;
use Spaze\SecurityTxt\Violations\SecurityTxtSpecViolation;
use Spaze\SecurityTxt\Violations\SecurityTxtTopLevelDiffers;
use Spaze\SecurityTxt\Violations\SecurityTxtTopLevelPathOnly;
use Spaze\SecurityTxt\Violations\SecurityTxtUnknownField;
use Spaze\SecurityTxt\Violations\SecurityTxtWellKnownPathOnly;

/**
 * The codes are part of the public API, don't change them even when a violation class gets renamed.
 */
final readonly class IssueCodes
{

	private const array CODES = [
		SecurityTxtAcknowledgmentsNotHttps::class => 'acknowledgments-not-https',
		SecurityTxtAcknowledgmentsNotUri::class => 'acknowledgments-not-uri',
		SecurityTxtBugBountyWrongCase::class => 'bug-bounty-wrong-case',
		SecurityTxtBugBountyWrongValue::class => 'bug-bounty-wrong-value',
		SecurityTxtByteOrderMark::class => 'byte-order-mark',
		SecurityTxtCanonicalNotHttps::class => 'canonical-not-https',
		SecurityTxtCanonicalNotUri::class => 'canonical-not-uri',
		SecurityTxtCanonicalUriMismatch::class => 'canonical-uri-mismatch',
		SecurityTxtContactNotHttps::class => 'contact-not-https',
		SecurityTxtContactNotUri::class => 'contact-not-uri',
		SecurityTxtContentNotUtf8::class => 'content-not-utf8',
		SecurityTxtContentTypeInvalid::class => 'content-type-invalid',
		SecurityTxtContentTypeWrongCharset::class => 'content-type-wrong-charset',
		SecurityTxtCsafNotHttps::class => 'csaf-not-https',
		SecurityTxtCsafNotUri::class => 'csaf-not-uri',
		SecurityTxtCsafWrongFile::class => 'csaf-wrong-file',
		SecurityTxtEncryptionNotHttps::class => 'encryption-not-https',
		SecurityTxtEncryptionNotUri::class => 'encryption-not-uri',
		SecurityTxtExpired::class => 'expired',
		SecurityTxtExpiresOldFormat::class => 'expires-old-format',
		SecurityTxtExpiresSoon::class => 'expires-soon',
		SecurityTxtExpiresTooLong::class => 'expires-too-long',
		SecurityTxtExpiresWrongFormat::class => 'expires-wrong-format',
		SecurityTxtFieldUriInWellKnown::class => 'field-uri-in-well-known',
		SecurityTxtFieldWhitespaceBeforeColon::class => 'field-whitespace-before-colon',
		SecurityTxtFieldWrongSpaceAfterColon::class => 'field-wrong-space-after-colon',
		SecurityTxtFileLocationNotHttps::class => 'file-location-not-https',
		SecurityTxtFileLocationNotUri::class => 'file-location-not-uri',
		SecurityTxtHiringNotHttps::class => 'hiring-not-https',
		SecurityTxtHiringNotUri::class => 'hiring-not-uri',
		SecurityTxtLineControlCharacter::class => 'line-control-character',
		SecurityTxtLineLeadingWhitespace::class => 'line-leading-whitespace',
		SecurityTxtLineNeitherFieldNorComment::class => 'line-neither-field-nor-comment',
		SecurityTxtLineNoEol::class => 'line-no-eol',
		SecurityTxtLineNotUtf8::class => 'line-not-utf8',
		SecurityTxtLineNulByte::class => 'line-nul-byte',
		SecurityTxtLineWrongEol::class => 'line-wrong-eol',
		SecurityTxtMultipleBugBounty::class => 'multiple-bug-bounty',
		SecurityTxtMultipleExpires::class => 'multiple-expires',
		SecurityTxtMultiplePreferredLanguages::class => 'multiple-preferred-languages',
		SecurityTxtNoContact::class => 'no-contact',
		SecurityTxtNoExpires::class => 'no-expires',
		SecurityTxtPolicyNotHttps::class => 'policy-not-https',
		SecurityTxtPolicyNotUri::class => 'policy-not-uri',
		SecurityTxtPossibelFieldTypo::class => 'possible-field-typo',
		SecurityTxtPreferredLanguagesCommonMistake::class => 'preferred-languages-common-mistake',
		SecurityTxtPreferredLanguagesEmpty::class => 'preferred-languages-empty',
		SecurityTxtPreferredLanguagesSeparatorNotComma::class => 'preferred-languages-separator-not-comma',
		SecurityTxtPreferredLanguagesWrongLanguageTags::class => 'preferred-languages-wrong-language-tags',
		SecurityTxtRedirectNotHttps::class => 'redirect-not-https',
		SecurityTxtSignatureCannotVerify::class => 'signature-cannot-verify',
		SecurityTxtSignatureExpired::class => 'signature-expired',
		SecurityTxtSignatureExtensionNotLoaded::class => 'signature-extension-not-loaded',
		SecurityTxtSignatureInvalid::class => 'signature-invalid',
		SecurityTxtSignatureKeyExpired::class => 'signature-key-expired',
		SecurityTxtSignatureKeyRevoked::class => 'signature-key-revoked',
		SecurityTxtSignedButNoCanonical::class => 'signed-but-no-canonical',
		SecurityTxtSignedFileMalformed::class => 'signed-file-malformed',
		SecurityTxtTopLevelDiffers::class => 'top-level-differs',
		SecurityTxtTopLevelPathOnly::class => 'top-level-path-only',
		SecurityTxtUnknownField::class => 'unknown-field',
		SecurityTxtWellKnownPathOnly::class => 'well-known-path-only',
	];


	/**
	 * @throws ShouldNotHappenException
	 */
	public function getCode(SecurityTxtSpecViolation $violation): string
	{
		$code = self::CODES[$violation::class] ?? null;
		if ($code === null) {
			throw new ShouldNotHappenException(sprintf('%s has no API code', $violation::class));
		}
		return $code;
	}


	/**
	 * @return list<string>
	 */
	public function getCodes(): array
	{
		return array_values(self::CODES);
	}

}
