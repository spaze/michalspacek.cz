<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity;

use Spaze\SubresourceIntegrity\Exceptions\CannotGetFilePathForRemoteResourceException;
use Spaze\SubresourceIntegrity\Exceptions\HashFileException;
use Spaze\SubresourceIntegrity\Exceptions\InvalidResourceAliasException;
use Spaze\SubresourceIntegrity\Exceptions\NoHashingAlgoException;
use Spaze\SubresourceIntegrity\Exceptions\UnknownResourceAliasException;
use Spaze\SubresourceIntegrity\Resource\FileResource;
use Spaze\SubresourceIntegrity\Resource\ResourceInterface;
use Spaze\SubresourceIntegrity\Resource\StringResource;

class SriConfig
{

	/** @internal separator between multiple resources */
	public const string BUILD_SEPARATOR = '+';

	/** @var array<string, string|array{url: string, hash: string|array<int, string>}> */
	private array $resources = [];

	/**
	 * URL prefix for local files, will be used in templates, trailing slash removed
	 */
	private string $localUrlPrefix = '';

	/**
	 * Filesystem path prefix where the local files are located, trailing slash removed
	 */
	private string $localPathPrefix = '';

	/**
	 * Path prefix where files will be created, relative to the other prefixes, both leading and trailing slashes removed
	 */
	private string $localBuildPrefix = '';

	private LocalMode $localMode = LocalMode::Direct;

	/** @var non-empty-list<HashingAlgo> */
	private array $hashingAlgos = [HashingAlgo::Sha384];

	/**
	 * Whether the cache key includes modification times of local resource files
	 */
	private bool $autoRefresh = false;

	/** @var array<string, LocalFile> */
	private array $localFiles = [];


	public function __construct(
		private FileBuilder $fileBuilder,
	) {
	}


	/**
	 * @param array<string, string|array{url: string, hash: string|array<int, string>}> $resources
	 */
	public function setResources(array $resources): void
	{
		$this->resources = $resources;
	}


	public function hasResource(string $alias): bool
	{
		return isset($this->resources[$alias]);
	}


	public function setLocalUrlPrefix(string $prefix): void
	{
		$this->localUrlPrefix = rtrim($prefix, '/');
	}


	public function getLocalUrlPrefix(): string
	{
		return $this->localUrlPrefix;
	}


	public function setLocalPathPrefix(string $prefix): void
	{
		$this->localPathPrefix = rtrim($prefix, '/');
	}


	public function getLocalPathPrefix(): string
	{
		return $this->localPathPrefix;
	}


	public function setLocalBuildPrefix(string $prefix): void
	{
		$this->localBuildPrefix = trim($prefix, '/');
	}


	public function getLocalBuildPrefix(): string
	{
		return $this->localBuildPrefix;
	}


	public function setLocalMode(LocalMode|string $localMode): void
	{
		$this->localMode = is_string($localMode) ? LocalMode::from($localMode) : $localMode;
	}


	/**
	 * Set one or more hashing algorithms.
	 *
	 * @param array<int, HashingAlgo|string> $algos
	 * @throws NoHashingAlgoException
	 */
	public function setHashingAlgos(array $algos): void
	{
		$hashingAlgos = array_values(array_map(
			fn(HashingAlgo|string $algo) => is_string($algo) ? HashingAlgo::from($algo) : $algo,
			$algos,
		));
		if ($hashingAlgos === []) {
			throw new NoHashingAlgoException();
		}
		$this->hashingAlgos = $hashingAlgos;
	}


	/**
	 * Include modification times of local resource files in the cache key, so that Latte recompiles templates when the files change.
	 */
	public function setAutoRefresh(bool $autoRefresh): void
	{
		$this->autoRefresh = $autoRefresh;
	}


	/**
	 * Everything that the compiled templates depend on.
	 *
	 * @return array<string, mixed>
	 */
	public function getCacheKey(): array
	{
		$key = [
			'localUrlPrefix' => $this->localUrlPrefix,
			'localPathPrefix' => $this->localPathPrefix,
			'localBuildPrefix' => $this->localBuildPrefix,
			'localMode' => $this->localMode->value,
			'hashingAlgos' => array_map(fn(HashingAlgo $algo): string => $algo->value, $this->hashingAlgos),
			'resources' => $this->resources,
		];
		if ($this->autoRefresh) {
			$key['modificationTimes'] = [];
			foreach ($this->resources as $alias => $resource) {
				if (is_string($resource)) {
					$filename = $this->getFileResource($alias)->getFilename();
					$key['modificationTimes'][$alias] = is_file($filename) ? filemtime($filename) : null;
				}
			}
		}
		return $key;
	}


	/**
	 * @param string|array<int, string|StringResource> $resource An alias, or a list of aliases and texts
	 * @throws InvalidResourceAliasException
	 */
	public function getUrl(string|array $resource, ?HtmlElement $targetHtmlElement = null): string
	{
		$resources = $this->getResources($resource);
		$remoteResource = $this->getRemoteResource($resources);
		if ($remoteResource !== null) {
			return $remoteResource['url'];
		}
		return sprintf('%s/%s', $this->localUrlPrefix, $this->getLocalFile($resources, $targetHtmlElement)->getUrl());
	}


	/**
	 * @param string|array<int, string|StringResource> $resource An alias, or a list of aliases and texts
	 * @throws InvalidResourceAliasException
	 * @throws HashFileException
	 */
	public function getHash(string|array $resource, ?HtmlElement $targetHtmlElement = null): string
	{
		$resources = $this->getResources($resource);
		$remoteResource = $this->getRemoteResource($resources);
		if ($remoteResource !== null) {
			return is_array($remoteResource['hash']) ? implode(' ', $remoteResource['hash']) : $remoteResource['hash'];
		}
		$filename = $this->getLocalFile($resources, $targetHtmlElement)->getFilename();
		$fileHashes = [];
		foreach ($this->hashingAlgos as $algo) {
			$hash = hash_file($algo->value, $filename, true);
			if ($hash === false) {
				throw new HashFileException($algo, $filename);
			}
			$fileHashes[] = $algo->value . '-' . base64_encode($hash);
		}
		return implode(' ', $fileHashes);
	}


	/**
	 * The tags always pass a list, even for a single resource.
	 *
	 * @param string|array<int, string|StringResource> $resources
	 * @return non-empty-list<string|StringResource>
	 * @throws InvalidResourceAliasException
	 */
	private function getResources(string|array $resources): array
	{
		$resources = is_string($resources) ? [$resources] : array_values($resources);
		if ($resources === []) {
			throw new InvalidResourceAliasException('No resources given');
		}
		foreach ($resources as $resource) {
			if (is_string($resource) && !$this->hasResource($resource)) {
				throw new UnknownResourceAliasException($resource);
			}
		}
		return $resources;
	}


	/**
	 * @param non-empty-list<string|StringResource> $resources
	 * @return array{url: string, hash: string|array<int, string>}|null
	 * @throws InvalidResourceAliasException
	 */
	private function getRemoteResource(array $resources): ?array
	{
		foreach ($resources as $resource) {
			if (is_string($resource) && is_array($this->resources[$resource])) {
				if (count($resources) > 1) {
					throw new InvalidResourceAliasException("Remote resource '{$resource}' can't be combined with other resources");
				}
				return $this->resources[$resource];
			}
		}
		return null;
	}


	/**
	 * @param non-empty-list<string|StringResource> $resources
	 * @throws InvalidResourceAliasException
	 */
	private function getLocalFile(array $resources, ?HtmlElement $targetHtmlElement): LocalFile
	{
		$key = serialize([$this->localMode, $targetHtmlElement, $resources]);
		if (!isset($this->localFiles[$key])) {
			$this->localFiles[$key] = match ($this->localMode) {
				LocalMode::Direct => $this->getDirectLocalFile($resources),
				LocalMode::Build => $this->fileBuilder->build(
					array_map(
						fn(string|StringResource $resource): ResourceInterface => is_string($resource) ? $this->getFileResource($resource) : $resource,
						$resources,
					),
					$this->localPathPrefix,
					$this->localBuildPrefix,
					$targetHtmlElement,
				),
			};
		}
		return $this->localFiles[$key];
	}


	/**
	 * @param non-empty-list<string|StringResource> $resources
	 * @throws InvalidResourceAliasException
	 */
	private function getDirectLocalFile(array $resources): LocalFile
	{
		if (count($resources) > 1) {
			throw new InvalidResourceAliasException('Resources can be combined only in build mode');
		}
		$resource = $resources[0];
		if (!is_string($resource)) {
			throw new InvalidResourceAliasException('Text can be used only in build mode');
		}
		return new LocalFile($this->getFilePath($resource), $this->getFileResource($resource)->getFilename());
	}


	/**
	 * @throws UnknownResourceAliasException
	 * @throws CannotGetFilePathForRemoteResourceException
	 */
	private function getFilePath(string $resource): string
	{
		if (!isset($this->resources[$resource])) {
			throw new UnknownResourceAliasException($resource);
		}
		if (is_array($this->resources[$resource])) {
			throw new CannotGetFilePathForRemoteResourceException($resource);
		}
		return ltrim($this->resources[$resource], '/');
	}


	/**
	 * @throws UnknownResourceAliasException
	 * @throws CannotGetFilePathForRemoteResourceException
	 */
	public function getFileResource(string $resource): FileResource
	{
		$path = $this->getFilePath($resource);
		return new FileResource($this->localPathPrefix === '' ? $path : "{$this->localPathPrefix}/{$path}");
	}

}
