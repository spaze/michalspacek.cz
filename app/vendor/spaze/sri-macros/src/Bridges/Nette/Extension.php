<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity\Bridges\Nette;

use Nette\Bridges\ApplicationLatte\LatteFactory;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\FactoryDefinition;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Spaze\SubresourceIntegrity\Bridges\Latte\LatteExtension;
use Spaze\SubresourceIntegrity\Bridges\Latte\Nodes\SriNodeFactory;
use Spaze\SubresourceIntegrity\FileBuilder;
use Spaze\SubresourceIntegrity\HashingAlgo;
use Spaze\SubresourceIntegrity\LocalMode;
use Spaze\SubresourceIntegrity\SriConfig;

class Extension extends CompilerExtension
{

	/** @var object{resources: array<string, string|array{url: string, hash: string|list<string>}>, localPrefix: object{url: string, path: string, build: string}, localMode: string, hashingAlgos: non-empty-list<string>|null, autoRefresh: bool|null} */
	protected $config;


	public function getConfigSchema(): Schema
	{
		return Expect::structure([
			'resources' => Expect::arrayOf(
				Expect::anyOf(
					Expect::string(),
					Expect::structure([
						'url' => Expect::string()->required(),
						'hash' => Expect::anyOf(
							Expect::string(),
							Expect::listOf(Expect::string())->min(1),
						)->required(),
					])->castTo('array'),
				),
				Expect::string(),
			)->required(),
			'localPrefix' => Expect::structure([
				'url' => Expect::string()->required(),
				'path' => Expect::string()->required(),
				'build' => Expect::string()->required(),
			])->required(),
			'localMode' => Expect::anyOf(...LocalMode::allModes())->default(LocalMode::Direct->value),
			'hashingAlgos' => Expect::listOf(Expect::anyOf(...HashingAlgo::allAlgos()))->min(1)->nullable()->default(null),
			'autoRefresh' => Expect::bool()->nullable(),
		]);
	}


	public function loadConfiguration(): void
	{
		$builder = $this->getContainerBuilder();
		$config = $builder->addDefinition($this->prefix('config'))
			->setType(SriConfig::class)
			->addSetup('setResources', [$this->config->resources])
			->addSetup('setLocalUrlPrefix', [$this->config->localPrefix->url])
			->addSetup('setLocalPathPrefix', [$this->config->localPrefix->path])
			->addSetup('setLocalBuildPrefix', [$this->config->localPrefix->build])
			->addSetup('setLocalMode', [$this->config->localMode])
			->addSetup('setAutoRefresh', [$this->config->autoRefresh ?? (bool)($builder->parameters['debugMode'] ?? false)]);
		if ($this->config->hashingAlgos !== null) {
			$config->addSetup('setHashingAlgos', [$this->config->hashingAlgos]);
		}
		$builder->addDefinition($this->prefix('fileBuilder'))
			->setType(FileBuilder::class);
		$builder->addDefinition($this->prefix('nodeFactory'))
			->setType(SriNodeFactory::class);
	}


	public function beforeCompile(): void
	{
		$builder = $this->getContainerBuilder();
		$latteFactoryService = $builder->getByType(LatteFactory::class) ?: 'nette.latteFactory';
		/** @var FactoryDefinition $service */
		$service = $builder->getDefinition($latteFactoryService);
		$extension = $builder->addDefinition($this->prefix('latte.extension'))->setFactory(LatteExtension::class);
		$service->getResultDefinition()->addSetup('addExtension', [$extension]);
	}

}
