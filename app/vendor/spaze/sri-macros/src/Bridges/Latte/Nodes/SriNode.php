<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity\Bridges\Latte\Nodes;

use Generator;
use Latte\CompileException;
use Latte\Compiler\Nodes\StatementNode;
use Latte\Compiler\Position;
use Latte\Compiler\PrintContext;
use Spaze\SubresourceIntegrity\HtmlElement;
use Spaze\SubresourceIntegrity\Resource\StringResource;
use Spaze\SubresourceIntegrity\SriConfig;

abstract class SriNode extends StatementNode
{

	/**
	 * @param list<string|StringResource> $resources
	 * @param array<string, string|null> $attributes
	 */
	final public function __construct(
		protected SriConfig $sriConfig,
		protected array $resources,
		private array $attributes,
	) {
	}


	/**
	 * @param array<string, string|null> $attributes
	 * @throws CompileException
	 */
	protected function printTag(PrintContext $context, ?Position $position, array $attributes, ?HtmlElement $targetHtmlElement = null): string
	{
		$duplicates = array_intersect_key($attributes, $this->attributes);
		if ($duplicates) {
			throw new CompileException(sprintf("Attributes %s can't be set, the tag sets them itself", implode(', ', array_keys($duplicates))), $position);
		}
		$mask = <<<'XX'
			echo '<' . %escape(%dump) %line;
			$ʟ__sriTagAttrs = %dump;
			if (isset($this->global->uiNonce)) {
				$ʟ__sriTagAttrs['nonce'] = (string)$this->global->uiNonce;
			}
			foreach ($ʟ__sriTagAttrs as $ʟ__sriTagAttrKey => $ʟ__sriTagAttrValue) {
				echo $ʟ__sriTagAttrValue ? ' ' . %escape($ʟ__sriTagAttrKey) . '="' . %escape($ʟ__sriTagAttrValue) . '"' : ' ' . %escape($ʟ__sriTagAttrKey);
			}
			echo '>';
			XX;
		if ($targetHtmlElement?->hasEndTag()) {
			$mask .= <<<'XX'
			echo '</' . %escape(%dump) . '>';
			XX;
		}
		return $context->format(
			$mask,
			$targetHtmlElement?->value,
			$position,
			$attributes + $this->attributes,
			$targetHtmlElement?->value,
		);
	}


	/**
	 * @noinspection PhpInconsistentReturnPointsInspection
	 */
	public function &getIterator(): Generator
	{
		/**
		 * @noinspection PhpBooleanCanBeSimplifiedInspection
		 * @phpstan-ignore generator.valueType, booleanAnd.leftAlwaysFalse
		 */
		false && yield;
	}

}
