<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use MichalSpacekCz\SecurityTxtValidator\Issue\SecurityTxtIssueLevel;

/**
 * All fields of the responses except those inside `fields`, with their descriptions for the documentation.
 *
 * The names are part of the public API, don't change them.
 */
enum ResponseField: string
{

	case Version = 'version';
	case Host = 'host';
	case Origin = 'origin';
	case CheckedAt = 'checkedAt';
	case Cached = 'cached';
	case Stale = 'stale';
	case NextCheckAt = 'nextCheckAt';
	case Result = 'result';
	case Url = 'url';
	case Expires = 'expires';
	case ExpiresDate = 'expires.date';
	case ExpiresInDays = 'expires.inDays';
	case ExpiresExpired = 'expires.expired';
	case Signature = 'signature';
	case SignatureVerified = 'signature.verified';
	case SignatureDate = 'signature.date';
	case SignatureKeyId = 'signature.keyId';
	case SignatureFingerprint = 'signature.fingerprint';
	case Fields = 'fields';
	case IssueCounts = 'issueCounts';
	case IssueCountsErrors = 'issueCounts.errors';
	case IssueCountsWarnings = 'issueCounts.warnings';
	case IssuesTruncated = 'issuesTruncated';
	case Issues = 'issues';
	case IssuesLevel = 'issues.level';
	case IssuesCode = 'issues.code';
	case IssuesLine = 'issues.line';
	case IssuesLineContents = 'issues.lineContents';
	case IssuesMessage = 'issues.message';
	case IssuesHowToFix = 'issues.howToFix';
	case IssuesCorrectValue = 'issues.correctValue';
	case IssuesSpecSection = 'issues.specSection';
	case IssuesSpecUrl = 'issues.specUrl';
	case Redirects = 'redirects';
	case RedirectsFrom = 'redirects.from';
	case RedirectsTo = 'redirects.to';
	case Contents = 'contents';
	case ContentsBase64 = 'contentsBase64';
	case Error = 'error';
	case ErrorCode = 'error.code';
	case ErrorMessage = 'error.message';
	case Locations = 'locations';
	case LocationsUrl = 'locations.url';
	case LocationsIp = 'locations.ip';
	case LocationsStatus = 'locations.status';
	case LocationsProblem = 'locations.problem';
	case LocationsProvider = 'locations.provider';
	case LocationsRedirects = 'locations.redirects';


	public function getName(): string
	{
		$dot = strrpos($this->value, '.');
		return $dot === false ? $this->value : substr($this->value, $dot + 1);
	}


	public function getDescription(): string
	{
		return match ($this) {
			self::Version => 'The version of the API.',
			self::Host => 'The checked hostname.',
			self::Origin => "Where the requests were sent: the scheme, the hostname, and the port if it's not the default one.",
			self::CheckedAt => 'When the host was checked. The result is as of that time, and so is the number of days until the file expires.',
			self::Cached => "Whether the result comes from an earlier check, maybe somebody else's.",
			self::Stale => "Whether the result is an old one, used because the host can't be checked again yet.",
			self::NextCheckAt => "Don't ask about the same host again before this time, you'd most likely get the same result.",
			self::Result => 'What the check found, see the results below.',
			self::Url => 'Where the file was found, after all the redirects.',
			self::Expires => "When the file expires, null when there's no date that can be read.",
			self::ExpiresDate => 'The date from the file.',
			self::ExpiresInDays => sprintf('The number of whole days until then, negative after the file has expired. It can be 0 both before and after, %s says which. A file that expires tomorrow is still valid, so check this if you want to know in advance.', self::ExpiresExpired->value),
			self::ExpiresExpired => 'Whether the file has already expired.',
			self::Signature => "Who signed the file, null when it isn't signed, and also when the signature is wrong, there's an issue for that then.",
			self::SignatureVerified => "Always false, because the validator doesn't have the keys. Verify the signature yourself, with a key you trust.",
			self::SignatureDate => 'When the file was signed.',
			self::SignatureKeyId => 'The ID of the key.',
			self::SignatureFingerprint => 'The fingerprint of the key.',
			self::Fields => 'The values as they are in the file, the wrong ones too.',
			self::IssueCounts => "The number of all the issues, also those that aren't listed.",
			self::IssueCountsErrors => 'The number of errors.',
			self::IssueCountsWarnings => 'The number of warnings.',
			self::IssuesTruncated => 'Whether there are too many issues to list them all. Errors are listed first.',
			self::Issues => "What's wrong with the file.",
			self::IssuesLevel => sprintf('Either %s or %s. A file with an error is invalid.', SecurityTxtIssueLevel::Error->value, SecurityTxtIssueLevel::Warning->value),
			self::IssuesCode => 'What your program should use to tell the issues apart, see the codes below.',
			self::IssuesLine => "The number of the line with the issue, null when it's about the whole file or how it's served.",
			self::IssuesLineContents => "The line with the issue, null when there's no line number.",
			self::IssuesMessage => 'For people to read, the wording can change. Any characters from the file other than printable ASCII are percent-encoded.',
			self::IssuesHowToFix => 'Also for people to read, encoded the same way.',
			self::IssuesCorrectValue => "What to write to the file instead, null when the validator can't tell.",
			self::IssuesSpecSection => 'The section of RFC 9116 about it, null for an issue with something defined elsewhere.',
			self::IssuesSpecUrl => 'Where to read more.',
			self::Redirects => 'The redirects on the way to the file.',
			self::RedirectsFrom => 'The URL the redirects started from.',
			self::RedirectsTo => 'All the URLs they led to, the last one is where they ended.',
			self::Contents => "The checked file, if it's in UTF-8.",
			self::ContentsBase64 => "The checked file, if it isn't in UTF-8.",
			self::Error => "Why there's no file, or no result.",
			self::ErrorCode => 'What your program should use to tell the errors apart, see the codes below.',
			self::ErrorMessage => 'For people to read, the wording can change.',
			self::Locations => "The places where the file should be. The list can be empty, for example when the host doesn't exist.",
			self::LocationsUrl => 'The address of the file.',
			self::LocationsIp => 'The IP address of the host.',
			self::LocationsStatus => 'The HTTP status.',
			self::LocationsProblem => "Why there's no file to check, see the problems below.",
			self::LocationsProvider => 'The company the IP address belongs to, if the validator knows it and the status is 403, because the request was probably refused there. Otherwise null.',
			self::LocationsRedirects => 'All the URLs the request was redirected to.',
		};
	}

}
