# `security.txt` (RFC 9116) generator, parser, validator

This package is a PHP library that can generate, parse, and validate `security.txt` files. It comes with an executable script that you can use from the command line, in a CI test, or in a pipeline (for example, in GitHub Actions).

The `security.txt` document represents a text file that's both human-readable and machine-parsable to help organizations describe their vulnerability disclosure  practices to make it easier for researchers to report vulnerabilities.
The format was created by EdOverflow and Yakov Shafranovich and is specified in [RFC 9116](https://www.rfc-editor.org/rfc/rfc9116).
You can find more about <code>security.txt</code> at <a href="https://securitytxt.org/">securitytxt.org</a>.

I have also written a blogpost about `security.txt` and how it may be helpful when reporting vulnerabilities:
- [What's `security.txt` and why you should have one](https://www.michalspacek.com/what-is-security.txt-and-why-you-should-have-one) in English
- [K čemu je soubor `security.txt`](https://www.michalspacek.cz/k-cemu-je-soubor-security.txt) in Czech

# Installation

Install the package with Composer:
```
composer require spaze/security-txt
```

# Requirements and supported versions

| Version | Requirements                                                                                                                   | Notes                  |
|---------|--------------------------------------------------------------------------------------------------------------------------------|------------------------|
| 3.x     | PHP 8.5<br/>+ optional curl extension to fetch from remote hosts<br/>+ optional gnupg extension to verify signatures           | Current stable release |
| 2.x     | PHP 8.5<br/>+ optional curl extension to fetch from remote hosts<br/>+ optional gnupg extension to verify signatures           | End of life as of 2.2.2, no further releases |
| 1.x     | PHP 8.3, 8.4, 8.5<br/>+ optional curl extension to fetch from remote hosts<br/>+ optional gnupg extension to verify signatures | End of life as of 1.0.1, no further releases |

Use PHP 8.5.12 or newer. Before 8.5.8, `Uri\WhatWg\Url` can return a URL whose path starts with up to a kilobyte of leftover memory of the PHP process instead of what was written there.
It happens when the path reaches 1023 bytes while being parsed and contains one of `"` `<` `>` `[` `]` `^` `` ` `` `{` `|` `}` or a non-ASCII character.
Before 8.5.12, it copies the two bytes after a `%` that starts no escape into the path as they are, a NUL, an escape sequence or a byte that is not UTF-8 included.
The fetcher follows a redirect to neither, see [Fetching restrictions](#fetching-restrictions), and prints such a URL encoded, but other code parsing URLs on such PHP is still exposed.
PHP fixed both without a CVE, so a distribution that backports only CVE fixes can still ship the bugs under an older version number, as Ubuntu 26.04 does with its PHP 8.5.4.

2.x reached end of life with 2.2.2, which carries every security fix this library had published by then. There will be no further 2.x releases, security or otherwise.
Nothing holds you on 2.x the way 1.x held people on PHP 8.3: 2.x and 3.x want the same PHP and the same extensions, so only the API is between them.

1.x reached end of life with 1.0.1, which carries every security fix this library had published by then. There will be no further 1.x releases, security or otherwise.
1.x existed so that PHP 8.3 and 8.4 could be used, so if you cannot upgrade PHP there is no supported version for you.

# As a validator

## How does the validation work
This package can validate `security.txt` file either by providing
- the file contents as a string by calling `Spaze\SecurityTxt\Parser\SecurityTxtParser::parseString()`
- a fetch result object of class `Spaze\SecurityTxt\Fetcher\SecurityTxtFetchResult` into `Spaze\SecurityTxt\Parser\SecurityTxtParser::parseFetchResult()`
  - the result object would possibly be stored or cached, or sent from a serverless service like AWS Lambda doing the fetch
- a `Uri\WhatWg\Url` object to `Spaze\SecurityTxt\Check\SecurityTxtCheckHost::check()`
  - you can create the object with e.g. `new Uri\WhatWg\Url('https://example.com/')`
  - only the host part (`example.com` in this case) and the port, if specified, will be used, the scheme, path etc. will be ignored
  - `Uri\WhatWg\Url` is from the `Uri` extension, which is always available starting with PHP 8.5

Each of the options above will call preceding method and add more validations which are only possible in that particular case.

There's also a command line script in `bin` which uses `Spaze\SecurityTxt\Check\SecurityTxtCheckHostCli::check()` mostly just to add command line output to `Spaze\SecurityTxt\Check\SecurityTxtCheckHost::check()`, see "Command line usage" below.

## How to use the validator
`Spaze\SecurityTxt\Check\SecurityTxtCheckHost::check()` is probably what you'd want to use as it provides the most comprehensive checks, can pass a URL, not just a hostname, and also supports callbacks. It accepts these parameters:

`Uri\WhatWg\Url $url`

A URL where the file will be looked for, you can pass just `https://example.com`, no need to use the full path to the `security.txt` file as only the hostname and port, if specified, of the URL will be used for further checks

`?int $expiresWarningThreshold = null`

The validator will start throwing warnings if the file expires soon, and you can say what "soon" means by specifying the number of days here

`bool $strictMode = false`

If you enable strict mode, then the file will be considered invalid, meaning `SecurityTxtCheckHostResult::isValid()` will return `false` even when there are only warnings, with strict mode disabled, the file with only warnings would still be valid and `SecurityTxtCheckHostResult::isValid()` would return `true`

`bool $requireTopLevelLocation = false`

When specified, the top-level `/security.txt` location must also exist (or be redirected) in addition to `/.well-known/security.txt`, otherwise a warning will be issued

`bool $noIpv6 = false`

Because some environments do not support IPv6, looking at you GitHub Actions. You don't have to set it there though: when the connection to the IPv6 address of a host can't be made, its IPv4 address is used instead. Set it to use only IPv4 right away

`?int $maxAllowedRedirects = null`

Maximum number of redirects to follow when fetching `security.txt`. Set to `0` to disable redirects, `null` to use the default (`5`).

`Spaze\SecurityTxt\Check\SecurityTxtCheckHost::check()` returns a `Spaze\SecurityTxt\Check\SecurityTxtCheckHostResult` object with some obvious and less obvious properties.
The less obvious ones can be obtained with the following methods. All of them return an array of `SecurityTxtSpecViolation` descendants.

The violation classes are part of the public API, their constructors are not. They are called by the library, and by `SecurityTxtJson` when recreating violations from stored JSON, so their parameters can change in a minor version.

### `getFetchErrors()`
Returns `list<SecurityTxtSpecViolation>` and contains errors encountered when fetching the file from a server. For example but not limited to:
- When the content type or charset is wrong
- When the URL scheme is not HTTPS

### `getFetchWarnings()`
Also returns `list<SecurityTxtSpecViolation>` and has warnings when fetching the file, like for example but not limited to:
- When the files at `/security.txt` and `/.well-known/security.txt` differ
- When `/security.txt` does not redirect to `/.well-known/security.txt`

### `getLineErrors()`
Returns `array<int, list<SecurityTxtSpecViolation>>` where the array `int` key is the line number. Contains errors discovered when parsing and validating the contents of the `security.txt` file. These errors are produced by any class that implements the `FieldProcessor` interface. The errors include but are not limited to:
- When a field uses incorrect separators
- When a field value is not a URI as RFC 3986 describes it, an internationalized one included, or the URI doesn't use the `https://` scheme

### `getLineWarnings()`
Also returns `array<int, list<SecurityTxtSpecViolation>>` where the array `int` key is the line number. Contains warnings generated by any class that implements the `FieldProcessor` interface, when parsing and validating the contents of the `security.txt` file. These warnings include but are not limited to:
- When the `Expires` field's value is too far into the future
- When a value points under the `/.well-known/` path, which RFC 9116 allows only for the names registered with IANA

### `getFileErrors()`
Returns `list<SecurityTxtSpecViolation>`, the list contains file-level errors which cannot be paired with any single line. Most are generated by `FieldValidator` child classes, the rest are about the file rather than its fields, and include:
- When mandatory fields like `Contact` or `Expires` are missing
- When the file was not served over `https://`
- When the file contents are not valid UTF-8

### `getFileWarnings()`
Returns `list<SecurityTxtSpecViolation>`, the list contains file-level warnings that cannot be paired with any single line. These warnings are generated by `FieldValidator` child classes, and include for example:
- When the file is signed, but there's no `Canonical` field

## Callbacks
`SecurityTxtCheckHost::check()` supports callbacks that can be set with `SecurityTxtCheckHost::addOn*()` methods. You can use them to get the parsing information in "real time", and are used for example by the `bin/checksecuritytxt.php` script via the `\Spaze\SecurityTxt\Check\SecurityTxtCheckHostCli` class to print information as soon as it is available.
What a callback is handed is part of the API and each `addOn*()` method documents it: URLs arrive as `Uri\WhatWg\Url`, the host as `Spaze\SecurityTxt\SecurityTxtHost`, and an error or warning callback is handed the `SecurityTxtSpecViolation` itself rather than its message, how to fix and correct value as three separate strings.

## User agent
When fetching the `security.txt` file, the library uses a default `User-Agent` HTTP header. The default value contains a link back to the GitHub repository, but it is recommended you use a custom `User-Agent` header.
You can set it in `SecurityTxtFetcherCurlClient` constructor (the `$userAgent` parameter), and then pass the client object to `SecurityTxtFetcher` constructor as one of its arguments.
The value must not be empty, the constructor throws a `LogicException` if it is, and it must not contain control characters, which would make it possible to inject other headers, `SecurityTxtCannotOpenUrlUserAgentInvalidException` is thrown when it does.

## Maximum file size
The size of the file is limited when fetching the contents from remote hosts. By default, the limit is 10 000 bytes, but you can change it in `SecurityTxtFetcherCurlClient` constructor (the `$maxResponseLength` parameter). Then, when creating `SecurityTxtFetcher`, pass that customized client as its HTTP client argument together with the other constructor arguments required by `SecurityTxtFetcher`.

## Timeouts
Connecting to a host has to finish in 5 seconds and the whole transfer of one URL in 10, by default. Both are `SecurityTxtFetcherCurlClient` constructor parameters, `$connectTimeout` and `$timeout`, in seconds. Both must be greater than 0, and `$connectTimeout` must not be greater than `$timeout`, because `$timeout` covers connecting too, the constructor throws a `LogicException` otherwise. So when setting `$timeout` below 5, set `$connectTimeout` as well.
Redirects are followed by the library and every hop gets its own timeout, so fetching one location takes at most `(1 + $maxAllowedRedirects) * $timeout` seconds, and there are two locations. To limit how long a whole check can take, set `$timeout` here and `$maxAllowedRedirects` in `SecurityTxtFetcher` together, for example `timeout: 5` and `maxAllowedRedirects: 2` gives 15 seconds per location. When the connection to an IPv6 address can't be made and an IPv4 address is used instead, the hop takes up to `$connectTimeout` seconds more, set `$noIpv6` to avoid that. DNS lookups, one per hop, are not included, see [DNS lookups](#dns-lookups).
A hop that times out throws `SecurityTxtCannotOpenUrlException`. A transfer that stalls under 10 bytes per second is given up too, after a window derived from `$timeout`, so lowering the timeout never disables that.

## Fetching restrictions
The file is fetched from hosts you don't control, so the fetcher is restrictive by default:
- Fetching always starts at `https://`, whatever scheme you pass in, and any username, password, query and fragment are removed from the URL first.
- Only `http://` and `https://` are followed, a redirect anywhere else throws `SecurityTxtUrlUnsupportedSchemeException`. A redirect through `http://` on the way to the file is a `SecurityTxtRedirectNotHttps` error, because a redirect sent over plain HTTP can be changed to point anywhere.
- Redirects are followed by the library, not by curl, at most 5 by default. Every target goes through the same checks as the original URL, and a redirect back to a URL already visited stops with `SecurityTxtRedirectLoopException`.
- A redirect to a URL longer than 1000 characters is not followed and throws `SecurityTxtRedirectUrlTooLongException`. No `security.txt` needs one, and before PHP 8.5.8 parsing one could put leftover memory of the PHP process into its path, so the `Location` header is measured before it is parsed, and generously: every character that may be percent-encoded counts as three, and a relative one counts with the path it is resolved against.
- A redirect to a URL that comes back from parsing with anything but printable ASCII in it, which PHP before 8.5.12 can do, is not followed and throws `SecurityTxtCannotParseHostnameException`.
- The host is resolved by the library and each address is validated before connecting: private and reserved ranges are rejected, only publicly routable addresses are used. Which ranges those are is decided by PHP's `filter_var()`, and also by [ip-lib](https://packagist.org/packages/mlocati/ip-lib) when it is installed. Each has a list of its own and ip-lib's has ranges PHP takes as public, like multicast, so when you fetch, install it too with `composer require mlocati/ip-lib`. An IPv6 address has to be from `2000::/3`, the only range IANA assigns global unicast addresses from, any other is rejected. The only exception is the RFC 6052 NAT64 well-known prefix (`64:ff9b::/96`), because that is how an IPv6-only host reaches an IPv4-only site: such an address embeds an IPv4 address, and is rejected when that one is not public. When connecting over IPv6 to a host that has IPv4 addresses too, those have to be public as well, because a DNS64 resolver makes an IPv6 address up from an IPv4 one, and under a NAT64 prefix that a network picks itself, that address can't be told from any other.
- curl then connects to that validated address, and the response is rejected with `SecurityTxtConnectedToWrongIpAddressException` when it turns out to have talked to a different one. When the connection to an IPv6 address can't be made, an IPv4 address of the same host is used instead, one that has been validated too.
- The certificate and the hostname are verified, and the connection times out after 5 seconds, the whole transfer after 10, both configurable, see [Timeouts](#timeouts).

## DNS lookups
DNS resolution is handled by `SecurityTxtPhpDnsProvider`, which uses PHP's built-in `dns_get_record()`. This function has no timeout parameter, the system DNS timeout applies, so the [timeouts](#timeouts) limit the transfers but not the lookups. With its defaults, glibc waits 5 seconds for a resolver that doesn't answer, and asks twice, see `resolv.conf(5)`.
To limit the lookups, set the timeout and the number of attempts, for one process with glibc's `RES_OPTIONS` environment variable, for example `RES_OPTIONS='timeout:1 attempts:2'`, or for the whole system with an `options timeout:1 attempts:2` line in `/etc/resolv.conf`. A lookup the resolver doesn't answer then throws `SecurityTxtHostNotFoundException` after about 2 seconds instead of 10.
If you need explicit DNS timeout control in code, or would like to use for example DNS-over-HTTPS, you can add a custom provider, which implements the `SecurityTxtDnsProvider` interface,
and then pass it to `SecurityTxtFetcher` in the `$dnsLookupProvider` parameter.
A provider reports a host that does not resolve by throwing `SecurityTxtHostNotFoundException` with the URL and host it was given, passing any exception it wraps by name, `previous: $e`; the fetcher adds the redirects that led to the host.

## Signature verification
This library verifies that the signature is a valid OpenPGP cleartext signature, but cannot verify whether the signing key is trustworthy, for example when the key is not in the local keyring, or is there but not trusted. As the [`security.txt` RFC](https://www.rfc-editor.org/rfc/rfc9116#name-digital-signature) puts it:
"it is always the security researcher's responsibility to make sure the key being used is indeed one they trust." Verify the key fingerprint or key id out-of-band, for example by checking it against the company's website or other trusted sources.

The state of the key is read from the keyring too. A signature by a key the keyring says has been revoked is reported as `SecurityTxtSignatureKeyRevoked`, because it may have been made with a stolen key, and one by a key the keyring says has expired as `SecurityTxtSignatureKeyExpired`, although GnuPG calls it good, because the summary GnuPG gives for a key that has expired and been revoked says only that it has expired. No signer is reported for either. The keyring can only tell when it has the key, and only as it has it: the library doesn't fetch or refresh keys, so a key whose expiration date was extended, or which was revoked, since it was imported is reported as it was then, and the state of a key that isn't in the keyring at all, the usual case, isn't known. A signature that has expired, which GnuPG fails, is reported as `SecurityTxtSignatureExpired`, also when its key has been revoked or has expired, as the summary then says only that the signature has expired, and no signer is reported. GnuPG says a signature has expired only when the keyring has the key.

Verifying a signature can, depending on your GnuPG configuration, make an outbound network connection, which may be surprising. When the key that made the signature isn't in the local keyring (the usual case when you're checking someone else's `security.txt`) and GnuPG is configured to fetch missing keys automatically ([`auto-key-retrieve`](https://www.gnupg.org/documentation/manuals/gnupg/GPG-Configuration-Options.html#index-auto_002dkey_002dretrieve), off by default), it will try to retrieve the key over the network. To be certain verification never makes a network connection, make sure `auto-key-retrieve` stays disabled (it is unless you turned it on), or point GnuPG at an isolated home directory that holds no keys and does not enable key retrieval, either through the `GNUPGHOME` environment variable or the `$homeDir` argument of the `SecurityTxtSignatureGnuPgProvider` constructor (see [Signing the file](#signing-the-file)).

A signed file has to be one signed message from its first line to its last, as RFC 9116 defines it: the `-----BEGIN PGP SIGNED MESSAGE-----` header, `Hash:` lines, an empty line, the signed text with any line starting with a dash escaped as `- -`, and the signature, with nothing before the header or after the `-----END PGP SIGNATURE-----` line. Anything else, a field or a comment outside the signed part, a second signed message or a line the signing tool would have escaped for example, is reported with a `SecurityTxtSignedFileMalformed` error at the line where it stops being one, and its signature is not verified at all, so no signer is reported. A signature holding anything other than signature packets is reported as `SecurityTxtSignatureInvalid` without being handed to GnuPG either. The fields are still parsed into the `SecurityTxt` object, the error is what marks the file as not validly signed. Lines between the `-----BEGIN PGP SIGNATURE-----` and `-----END PGP SIGNATURE-----` lines are the signature itself and are not parsed as fields.

## JSON
The `Spaze\SecurityTxt\Check\SecurityTxtCheckHostResult` object can be encoded to JSON with `json_encode()`,
and decoded back with `Spaze\SecurityTxt\Json\SecurityTxtJson::createCheckHostResultFromJsonValues()`.

The primary use case for JSON-encoded objects is a result cache. But JSON can also be used when you want to fetch `security.txt` using serverless services like AWS Lambda,
and then process the fetch result yourself.

If that's the case, then you may want to encode the `Spaze\SecurityTxt\Fetcher\SecurityTxtFetchResult` object created by `Spaze\SecurityTxt\Fetcher\SecurityTxtFetcher::fetch()`.
`Spaze\SecurityTxt\Json\SecurityTxtJson::createFetchResultFromJsonValues()` then decodes it back from JSON.

Fetch exceptions can be recreated with `Spaze\SecurityTxt\Json\SecurityTxtJson::createFetcherExceptionFromJsonValues()`.

This JSON is internal to this library: it exists so a result can be handed between processes, a Lambda and the site that called it, or stored in a cache and read back here.
It is not a published data format, so do not read fields out of it, decode it and use the object.
Not necessarily the same version of it, though: a Lambda and the site that calls it are deployed separately and routinely differ, so reading a result written by another version is a requirement rather than an accident, and `formatVersion` below is how a version says it cannot.
A serialized exception or violation carries the class it is and the arguments it was built from, apart from the `$previous` exception an exception may have been given, and nothing else, because that is what the decoder reads.
A replayed exception is therefore not chained, `getPrevious()` is null on one, and `getFile()`, `getLine()` and the trace describe where the decoder built it rather than where anything was thrown. What comes back is what the constructor makes of its arguments: everything the decoded object answers, the message, the how-to-fix, the format, the values, the correct value, the spec references, its constructor computes from those arguments.
Recomputing is also what you want where a value depends on when it is read: the Expires date a violation suggests is a year from now, so a decoded result suggests a year from when it is decoded rather than a date that may already have passed while it sat in a cache.
The result's own `expired` and `expiryDays` are not like that, they are stored and read back as written, because they describe the file at the time of the check rather than at the time of reading.

A stored result carries a `formatVersion`, and `Spaze\SecurityTxt\Json\SecurityTxtJson::FORMAT_VERSION` is the one this library writes.
Decoding refuses a result written by a newer version, because it cannot know what the fields mean there, and makes a best effort on an older one or on one stored by a 2.x version, which carries no `formatVersion` at all, but compatibility cannot be guaranteed across refactors or format changes.

When the JSON can't be decoded, the `create*FromJsonValues()` methods throw `Spaze\SecurityTxt\Check\Exceptions\SecurityTxtCannotParseJsonException`.
If it's a result you have stored, treat it as a cache miss and check the host again, instead of reporting the error to the user: the stored data was written by a version of this library that no longer agrees with this one, or damaged some other way. A result refused for carrying a newer `formatVersion` is the one case that can become readable later, once this side is upgraded, and treating it as a cache miss is right for that too. So is a result for a file that is not UTF-8 read by a version from before such a file could be stored at all, 3.0.0 say: `json_encode()` refuses the bytes as they are, so they go as Base64 now, under `contentsBase64` and, in a violation that carries them, `paramsBase64`, and an older reader refuses that as `contents is not a string` or `params is missing or not an array` rather than by naming a version.
A result with a violation class added in a newer version is refused as `class ... doesn't exist` rather than read without the violation, because a result missing a violation looks better than the file is. A stored one is a cache miss too, but one sent by a Lambda is refused again however often the host is checked, so upgrade the site that reads the Lambda's results no later than the Lambda.

## The other methods
The `Spaze\SecurityTxt\Parser\SecurityTxtParser::parseString()` method returns a `Spaze\SecurityTxt\Parser\SecurityTxtParseStringResult` object.
`Spaze\SecurityTxt\Parser\SecurityTxtParser::parseFetchResult()` returns a `Spaze\SecurityTxt\Parser\SecurityTxtParseHostResult` object, which also contains a `Spaze\SecurityTxt\Fetcher\SecurityTxtFetchResult` object.
All the result objects have similar methods as what's described above for `SecurityTxtCheckHostResult`.

# As a writer
You can create a `security.txt` file programmatically:
1. Create a `SecurityTxt` object
2. Add what's needed
3. Pass it to `SecurityTxtWriter::write()` it will return the `security.txt` contents as a string

See below if you want to add an OpenPGP signature.

## Value validation
By default, values are validated when set, and an exception is thrown when they're invalid. You can set validation level in the `SecurityTxt` constructor using the `SecurityTxtValidationLevel` enum:
- `NoInvalidValues` (an exception will be thrown, and the value won't be set, this is the default setting)
- `AllowInvalidValues` (an exception will be thrown but the value will still be set)
- `AllowInvalidValuesSilently` (an exception will not be thrown, and the value will be set)

## Content type
You can use the following `SecurityTxtContentType` constants to serve the file with correct HTTP content type:
- `SecurityTxtContentType::MEDIA_TYPE`, the value to be sent as `Content-Type` header value (`text/plain; charset=utf-8`);
- `SecurityTxtContentType::CONTENT_TYPE`, the correct content type `text/plain`
- `SecurityTxtContentType::CHARSET`, the charset `utf-8`
- `SecurityTxtContentType::CHARSET_PARAMETER`, the correct charset parameter name and value as `charset=utf-8`

## Example
```php
$securityTxt = new SecurityTxt();
$securityTxt->addContact(new SecurityTxtContact('https://contact.example'));
$securityTxt->addContact(SecurityTxtContact::phone('123456'));
$securityTxt->addContact(SecurityTxtContact::email('email@com.example'));
$securityTxt->addAcknowledgments(new SecurityTxtAcknowledgments('https://ack1.example'));
$securityTxt->setExpires(new SecurityTxtExpiresFactory()->create(new DateTimeImmutable('+3 months midnight')));
$securityTxt->addAcknowledgments(new SecurityTxtAcknowledgments('ftp://ack2.example'));
$securityTxt->setPreferredLanguages(new SecurityTxtPreferredLanguages(['en', 'cs-CZ']));
header('Content-Type: ' . SecurityTxtContentType::MEDIA_TYPE);
echo new SecurityTxtWriter()->write($securityTxt);
```

## Signing the file
One option to sign the file using an OpenPGP cleartext signature as per the `security.txt` [specification](https://www.rfc-editor.org/rfc/rfc9116#name-digital-signature) is to pre-sign the `security.txt` file using the `gpg` command line utility and store the result as a static file in your repository.
I'd recommend creating the signatures that way as it doesn't expose your private keys to the web server and the web app. Allowing the app and the server to access your private keys brings a handful of new security problems to solve, which some of them are mentioned below.

Creating a new signing key is beyond the scope of this document, but you can refer to sources like [the GitHub Docs](https://docs.github.com/en/authentication/managing-commit-signature-verification/generating-a-new-gpg-key).
Related challenges like key distribution, secure storage, and expiration, while interesting to address properly, are also not covered here.

Having said that, this library also allows you to create the signature programmatically by calling `Spaze\SecurityTxt\Signature\SecurityTxtSignature::sign()` (requires the `gnupg` PHP extension):
```php
$gnuPgProvider = new SecurityTxtSignatureGnuPgProvider();
$signature = new SecurityTxtSignature($gnuPgProvider);
$securityTxt = new SecurityTxt();
// $securityTxt->addContact(...) etc.
$writer = new SecurityTxtWriter();
$contents = $writer->write($securityTxt);
$signingKeyFingerprint = '...'; // Or anything that refers to a unique key (user id, key id, ...)
$keyPassphrase = '...'; // Don't commit the passphrase to Git, please don't
echo $signature->sign($contents, $signingKeyFingerprint, $keyPassphrase);
```

The `SecurityTxtSignature::sign()` method makes use of the keyring of the current user (which may be a web server user).
This keyring is normally located in the `.gnupg` directory in the user's home dir. To specify a custom location,
pass the path to the keyring in the `Spaze\SecurityTxt\Signature\Providers\SecurityTxtSignatureGnuPgProvider` constructor, for example:
```php
$gnuPgProvider = new SecurityTxtSignatureGnuPgProvider('/home/www');
```
If you wish, you can instead store the path to the keyring in the environment variable `GNUPGHOME`.
Make sure the keyring is not publicly accessible, do not store keyring in `public_html` or similar directories. Also don't add the keyring to your Git repository.

If you're going to use a key for this library, I'd strongly recommend you create a key only to sign the file and do not use the key for anything else. You can then sign the key with your main key, if you want.

### Caching the signed file
If you're going to create the signature using this library, I don't recommend doing it on each request. Instead, you can cache the signed contents using for example the [Symfony Cache](https://symfony.com/doc/current/components/cache.html) component:
```php
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Contracts\Cache\ItemInterface;

$cache = new FilesystemAdapter();
$cachedContents = $cache->get('securitytxt_file', function (ItemInterface $item) use ($securityTxt, $signature, $contents, $signingKeyFingerprint, $keyPassphrase): string {
    $item->expiresAt($securityTxt->getExpires()->getDateTime());
    return $signature->sign($contents, $signingKeyFingerprint, $keyPassphrase);
});

echo $cachedContents;
```
The following example uses the [Nette Cache](https://doc.nette.org/en/caching) library, the code is very similar to the example above:
```php
use Nette\Caching\Cache;
use Nette\Caching\Storages\FileStorage;

$storage = new FileStorage('/tmp/cache');
$cache = new Cache($storage);
$cachedContents = $cache->load('securitytxt_file', function () use ($signature, $contents, $signingKeyFingerprint, $keyPassphrase): string {
    return $signature->sign($contents, $signingKeyFingerprint, $keyPassphrase);
}, [Cache::Expire => $securityTxt->getExpires()->getDateTime()]);

echo $cachedContents;
```

# Command line usage
The `checksecuritytxt.php` script, located in the `bin` directory, prints progress and validation errors and warnings. It can be used from the command line or in automated tests.

Usage:
```sh
checksecuritytxt.php <URL or hostname> [days] [--colors] [--strict] [--require-top-level-location] [--no-ipv6]
```

Parameters:
- `URL or hostname`: A URL, a hostname or a domain you want to check. If you provide just a hostname or a domain (e.g. `example.com`) then it cannot contain a port. If you provide a full URL (e.g., `https://example.com:4433/foo`), the script will extract and use only the hostname part and port if specified.
- `days`: If the file expires in less than *`days`* days, the script will print a warning.
- `--colors`: Enables colored output using red, green, and other colors for better readability.
- `--strict`: Upgrades all warnings to errors, enforcing stricter validation.
- `--require-top-level-location`: When specified, the `/security.txt` location must also exist or be redirected, otherwise a warning will be issued.
- `--no-ipv6`: Disables IPv6 usage. When this option is set, the script effectively ignores AAAA DNS records and uses only A records. Without it, an IPv6 address is tried first, and an IPv4 one is used when the connection can't be made, `--verbose` says so.

The script returns the following status codes:
- `0`: The file is valid.
- `1`: Returned if any of the following conditions are true:
  - The file has expired.
  - The file has errors.
  - The file has warnings when using `--strict`.
- `2`: No hostname or URL was passed.
- `3`: The file cannot be loaded.

# CI Pipelines
If you'd like to check your `security.txt` file automatically using a CI (continuous integration) platform, such as GitHub Actions, you can use the command-line script described above.
In general, you’ll need to follow these steps:

1. Install PHP if it is not already installed.
2. Install this package using Composer.
3. Run the `checksecuritytxt.php` script.

GitHub Actions' `ubuntu-24.04` runner (also as `ubuntu-latest` at the time of writing) has PHP 8.3 preinstalled, which no supported version of this library can use: 1.x ran on PHP 8.3 but reached end of life at 1.0.1, so running `checksecuritytxt.php` with nothing else installed means running a version that gets no fixes.
3.x needs PHP 8.5 or newer, as 2.x did, and 8.5.12 or newer is recommended, see [Requirements and supported versions](#requirements-and-supported-versions).
`ubuntu-26.04` comes with PHP 8.5.4, so use [the `setup-php` GitHub action](https://github.com/marketplace/actions/setup-php-action) to install a newer one.

But unfortunately the `gnupg` PHP extension is not available on GitHub runners by default so you won't be able to verify the file signatures with just the GitHub-provided PHP.
If you want to verify signatures you'll need to use [the `setup-php` GitHub action](https://github.com/marketplace/actions/setup-php-action) which can also set up the extension.

You can use my own checks as a template or for inspiration; see [the `securitytxt.yml` file](https://github.com/spaze/michalspacek.cz/blob/main/.github/workflows/securitytxt.yml) in my repository.

# Formatting exceptions and contents
The messages in the exceptions as thrown by this library do not contain any sensitive information and are safe to display to the user using the `getMessage()` method.
The same goes for the messages of the violations in `SecurityTxtCheckHostResult`, whose `getMessage()` and `getHowToFix()` behave the same way.
The server-supplied values quoted in them are encoded down to printable ASCII first, with a tab shown as `→`, so a server can't move a terminal's cursor, colour its own text to read like a result, or reverse what follows it with a bidirectional override.
A value the library knows to be a URL is the exception: it exists only because it parsed, and parsing refuses a host with a control character in it and percent-encodes everything after the host, so it is quoted as it reads, internationalized domains included.
Reading as it is written is the point of that exception, so such a URL keeps whatever script its host is written in: a right-to-left host reorders neutral text around it the way any right-to-left text does, and a host that reads like another one reads like it here too, which no certificate covers for a URL the library never fetches, such as one from a `Canonical` or `Contact` field.
That covers what a checked host sends, and a result rebuilt from serialized JSON too: the message formats exist only in code, selected by the class name and, for the violations that take a reason, by an enum case value, so the JSON can pick a format but cannot supply one, and the values it does supply are encoded the same way.
`checksecuritytxt.php` prints a violation's values through the very same rule, so what it shows and what a violation's `getMessage()` returns agree.
An exception is nearly the same: it carries a host as a `SecurityTxtHost`, which like a URL exists only because it parsed and so is quoted as it reads, and everything else
as a string that `getMessage()` encodes. Its constructor params are the values themselves, a URL as a `Uri\WhatWg\Url` and a host as a `SecurityTxtHost`, spelled only when a result is stored so the script has nothing to parse back.
But please be aware that the messages still contain server-supplied information, so please do not display the messages as HTML and do not feed them into a Markdown parser or similar.
If you'd do that, a malicious server could inject content that would result in Cross-Site Scripting attack for example.

The same applies to other server-supplied values you might display, such as the fetched file contents (`SecurityTxtFetchResult::getContents()`) and the redirect URLs (`getRedirects()`, which hands back a `SecurityTxtRedirects` whose `toStrings()` gives the chain): escape them before displaying and don't render them as HTML.
Those are not encoded, and neither are the values from `getMessageValues()` below, because only the code displaying them knows what it is displaying them into.

## Formatting messages
If you'd like to format some of the values contained in the messages, you can use the exception's `getMessageFormat()` and `getMessageValues()` methods.
The `getMessageFormat()` method will return an error message with `%s` placeholders, while `getMessageValues()` will return the values, including the server-supplied ones,
which are deliberately not escaped. Do not `vsprintf()` the format and the values together and print the result: that rebuilds the unescaped values into one string, which is what the already-rendered `getMessage()` exists to avoid.
Put each value into its own element instead, which you can, **after a proper sanitization and/or escaping**, wrap in `<code>` tags for example, and use them to replace the placeholders one by one.
A violation's and an exception's values are both `string|Uri\WhatWg\Url|Spaze\SecurityTxt\SecurityTxtHost`, the non-string ones being the values
each knows to be a URL or a host. Neither object has a string form of its own, so do not pass one straight to `implode()`, `htmlspecialchars()` or anything else expecting a
string: hand it to `new Spaze\SecurityTxt\SecurityTxtPrintableValue($value)->render()`, which takes all three and is what this library prints with. Prefer that to calling
`toUnicodeString()` or `getUnicode()` yourself, because those spell a host whose punycode does not survive decoding as a different host, which is what `render()` is there to
avoid.

The same goes for formatting `SecurityTxtSpecViolation` object messages: you can use `getMessageFormat()` and `getMessageValues()`, and also `getHowToFixFormat()` and `getHowToFixValues()`.
