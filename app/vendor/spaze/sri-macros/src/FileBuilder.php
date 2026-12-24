<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity;

use Spaze\SubresourceIntegrity\Resource\ResourceInterface;

class FileBuilder
{

	/**
	 * Get build file mode data.
	 *
	 * @param ResourceInterface[] $resources
	 * @param string $pathPrefix No trailing slash, empty means the current working directory
	 * @param string $buildPrefix Both leading and trailing slashes removed
	 * @param HtmlElement|null $targetHtmlElement
	 * @return LocalFile
	 */
	public function build(array $resources, string $pathPrefix, string $buildPrefix, ?HtmlElement $targetHtmlElement = null): LocalFile
	{
		$content = '';
		$fileExtension = null;
		foreach ($resources as $resource) {
			$content .= $resource->getContent();
			$fileExtension = $resource->getExtension() ?: $fileExtension;
		}
		$extension = $targetHtmlElement?->getCommonFileExtension() ?? $fileExtension;
		if ($extension === null) {
			throw new Exceptions\UnknownExtensionException();
		}
		$name = sprintf(
			'%s.%s',
			rtrim(strtr(base64_encode(hash('sha256', $content, true)), '+/', '-_'), '='), // Encoded to base64url, see https://tools.ietf.org/html/rfc4648#section-5
			$extension,
		);
		$build = $buildPrefix === '' ? $name : "{$buildPrefix}/{$name}";
		$buildFilename = $pathPrefix === '' ? $build : "{$pathPrefix}/{$build}";

		if (!is_writable(dirname($buildFilename))) {
			throw new Exceptions\DirectoryNotWritableException('Directory ' . dirname($buildFilename) . " doesn't exist or isn't writable");
		}
		if (file_put_contents($buildFilename, $content) === false) {
			throw new Exceptions\CannotWriteFileException($buildFilename);
		}
		return new LocalFile($build, $buildFilename);
	}

}
