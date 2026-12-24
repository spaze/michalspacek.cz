# sri-macros
Subresource Integrity macros for Latte template engine

[![PHP Tests](https://github.com/spaze/sri-macros/actions/workflows/php.yml/badge.svg)](https://github.com/spaze/sri-macros/actions/workflows/php.yml)

This library adds [Latte](https://latte.nette.org/) tags that print `<script>` and `<link rel="stylesheet">` elements with a [Subresource Integrity](https://developer.mozilla.org/en-US/docs/Web/Security/Subresource_Integrity) `integrity` attribute. You don't have to compute the hashes yourself.

It can also join several JavaScript or CSS files, and pieces of text, into one file named after a hash of its content. Each change to the content gives the file a new URL, so browsers don't keep using an old cached copy.

```latte
{script netteForms + app async, defer}
{stylesheet screen}
```

```html
<script src="/build/_Vtjetjg41cwoP_Vdzar6a1ZfM4GAbn6n6U4WHVa_Zk.js" integrity="sha384-0mGsR3ER…" async defer crossorigin="anonymous"></script>
<link rel="stylesheet" href="/build/JwjXO_McNs36GqRmVR7RAQFygPpUbKukRzz-9ukqk7U.css" integrity="sha384-Tr1o1o0g…" crossorigin="anonymous">
```

The URLs and hashes are computed when Latte compiles a template, not on each request. [Caching](#caching) explains what this means when you deploy changes.

## Installation

```
composer require spaze/sri-macros
```

You need PHP 8.4 or newer and Latte 3.

## Configuration

### Nette

Register the extension and configure it in your NEON config:

```neon
extensions:
	subresourceIntegrity: Spaze\SubresourceIntegrity\Bridges\Nette\Extension

subresourceIntegrity:
	resources:
		app: js/app.js
		netteForms: ../vendor/nette/forms/src/assets/netteForms.js
		screen: css/screen.css
		screen-dark: css/screen-dark.css
		print: css/print.css
	localPrefix:
		url: /
		path: %wwwDir%
		build: build
	localMode: build
```

The extension adds the tags to the Latte engine that Nette creates, so you can use them in all your templates.

| Option              | Description |
|---------------------|-------------|
| `resources`         | Required. Maps aliases to files. You use the aliases in templates. A file path is relative to `localPrefix.path`. |
| `localPrefix.url`   | Required. The URL prefix for local files, for example `/` or `https://static.example.com`. A trailing slash is removed. |
| `localPrefix.path`  | Required. The filesystem path of the directory with your local files, usually your document root. |
| `localPrefix.build` | Required. The directory where build mode saves the files it creates, relative to both `localPrefix.url` and `localPrefix.path`. The directory must exist, and the user that compiles your templates (usually the web server) must be able to write to it. |
| `localMode`         | `direct` (default) or `build`, see [Local modes](#local-modes). |
| `hashingAlgos`      | A list of one or more of `sha256`, `sha384` and `sha512`, used to hash local files. The default is `sha384`. If you set more than one, the attribute includes a hash for each, and browsers check the strongest one they support. |
| `autoRefresh`       | Whether Latte compiles templates again when a resource file changes, see [Caching](#caching). The default is Nette's debug mode. |

### Local modes

In **direct** mode, a tag links to the resource file as it is, at the `localPrefix.url` URL followed by the file path. Each tag can use only one resource, and no text.

In **build** mode, a tag reads the resources, joins their content, and saves it in the `localPrefix.build` directory. The file name is the base64url-encoded SHA-256 hash of the content, with a `.js` extension for `{script}` and `.css` for `{stylesheet}`. The tag links to this file. Each change to the content creates a new file with a new URL. Files with older content stay in the directory; nothing deletes them.

### Remote resources

A resource can also be a file on another server. Instead of a path, give the file's URL and its hash, or a list of hashes:

```neon
subresourceIntegrity:
	resources:
		library:
			url: https://cdn.example.com/library.min.js
			hash: sha384-oqVuAfXRKap7fdgcCY5uykM6+R9GqQ8K/uxy9rx7HNQlGYl1kPzQho1wx4JwY8wC
```

The tags print the URL and the hash as you configured them. A remote resource can't be combined with other resources.

### Without Nette

Create the configuration and add the extension to your Latte engine yourself:

```php
use Spaze\SubresourceIntegrity\Bridges\Latte\LatteExtension;
use Spaze\SubresourceIntegrity\Bridges\Latte\Nodes\SriNodeFactory;
use Spaze\SubresourceIntegrity\FileBuilder;
use Spaze\SubresourceIntegrity\HashingAlgo;
use Spaze\SubresourceIntegrity\LocalMode;
use Spaze\SubresourceIntegrity\SriConfig;

$sriConfig = new SriConfig(new FileBuilder());
$sriConfig->setResources([
	'app' => 'js/app.js',
	'screen' => 'css/screen.css',
]);
$sriConfig->setLocalUrlPrefix('/');
$sriConfig->setLocalPathPrefix(__DIR__ . '/www');
$sriConfig->setLocalBuildPrefix('build');
$sriConfig->setLocalMode(LocalMode::Build);
$sriConfig->setHashingAlgos([HashingAlgo::Sha384]); // optional, sha384 is the default
$sriConfig->setAutoRefresh(true); // in development only, see Caching

$latte = new Latte\Engine();
$latte->addExtension(new LatteExtension(new SriNodeFactory($sriConfig), $sriConfig));
```

## Templates

### `{script}` and `{stylesheet}`

`{script app}` prints a `<script>` element with the `src`, `integrity` and `crossorigin` attributes:

```html
<script src="/build/7091N0GSBV4OghD4ImztBdp83QEbSP5RBNZUirbYTSo.js" integrity="sha384-ee0kjbmy…" crossorigin="anonymous"></script>
```

`{stylesheet screen}` prints a `<link>` element with the `rel`, `href`, `integrity` and `crossorigin` attributes. You can also write it as `{styleSheet screen}`.

```html
<link rel="stylesheet" href="/build/JwjXO_McNs36GqRmVR7RAQFygPpUbKukRzz-9ukqk7U.css" integrity="sha384-Tr1o1o0g…" crossorigin="anonymous">
```

The tags don't support filters (`|filter`).

#### Combining resources

In build mode, you can join several resources with `+`:

```latte
{script netteForms + app}
```

The files are joined in the order you list them, with nothing added between them.

To add text, put it in quotes. This example wraps the dark mode styles in a media query and saves everything to one CSS file:

```latte
{stylesheet screen + '@media (prefers-color-scheme: dark) {' + screen-dark + '}'}
```

A name without quotes must be a configured alias, so a misspelled alias like `{script ap}` stops the template from compiling. A quoted string that matches an alias is used as the alias, not as text. That's how you use an alias with spaces or `+` in its name.

#### More attributes

To add more attributes, list them after the resource and separate them with commas. The names and values must be strings, not variables. Attributes without a value are printed without a value:

```latte
{script app async, defer}
{script app type => module}
{stylesheet print media => print}
```

```html
<script src="…" integrity="…" async defer crossorigin="anonymous"></script>
<script src="…" integrity="…" type="module" crossorigin="anonymous"></script>
<link rel="stylesheet" href="…" integrity="…" media="print" crossorigin="anonymous">
```

You can't set the attributes the tag prints itself, such as `src` or `integrity`. The tags add `crossorigin="anonymous"`, unless you set a different value, for example `{script app crossorigin => use-credentials}`. Browsers check the integrity of a file from another origin only in a CORS request. If `localPrefix.url` points to another domain, that server has to send an `Access-Control-Allow-Origin` header.

#### Nonce

If the Latte `uiNonce` provider is set, the tags also print a `nonce` attribute with its value. Nette sets this provider when your `Content-Security-Policy` or `Content-Security-Policy-Report-Only` header contains a `'nonce-…'` source. [spaze/csp-config](https://github.com/spaze/csp-config) and [spaze/nonce-generator](https://github.com/spaze/nonce-generator) can help you send such a header.

### `{resourceUrl}` and `{resourceHash}`

These tags print only the URL or only the hash of a resource. Use them in elements the other tags don't print, for example in a preload link:

```latte
<link rel="preload" href="{resourceUrl app}" integrity="{resourceHash app}" as="script" crossorigin>
```

You can combine resources with `+` in these tags too. In build mode, the file gets the extension of the last file in the list.

## Caching

The tags compute the URLs and hashes, and in build mode create the files, when Latte compiles a template. Latte stores the result in its cache, and compiles the template again when you change the configuration.

When a resource file changes, Latte compiles the templates again only if `autoRefresh` is on. To notice the change, the library checks the modification time of every local resource file each time it creates a Latte engine, which is about once per request. That's why `autoRefresh` is on in Nette's debug mode only, by default.

So in production, when you deploy a changed JavaScript or CSS file, delete the Latte cache directory as well (in Nette, `temp/cache/latte` by default), or turn `autoRefresh` on there too. If you don't, your pages keep linking to the old content. In direct mode it's worse: the old hash doesn't match the changed file, and browsers refuse to load it.
