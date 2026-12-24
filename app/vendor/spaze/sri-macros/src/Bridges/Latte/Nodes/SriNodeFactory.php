<?php
declare(strict_types = 1);

namespace Spaze\SubresourceIntegrity\Bridges\Latte\Nodes;

use Latte\CompileException;
use Latte\Compiler\Node;
use Latte\Compiler\Nodes\Php\Expression\BinaryOpNode;
use Latte\Compiler\Nodes\Php\Scalar\StringNode;
use Latte\Compiler\Tag;
use Latte\Compiler\Token;
use Latte\Compiler\TokenStream;
use Spaze\SubresourceIntegrity\Exceptions\UnsupportedNodeException;
use Spaze\SubresourceIntegrity\Exceptions\UnsupportedOperatorException;
use Spaze\SubresourceIntegrity\Resource\StringResource;
use Spaze\SubresourceIntegrity\SriConfig;

readonly class SriNodeFactory
{

	public function __construct(
		private SriConfig $sriConfig,
	) {
	}


	/**
	 * @param class-string<SriNode> $sriNode
	 * @throws CompileException
	 */
	public function create(Tag $tag, string $sriNode): SriNode
	{
		$tag->expectArguments();

		$start = $tag->parser->stream->getIndex();
		$resource = $tag->parser->parseUnquotedStringOrExpression();
		$quotedStringOffsets = $this->getQuotedStringOffsets($tag->parser->stream, $start);
		$attributeNodes = $tag->parser->parseArguments();
		if ($tag->parser->parseModifier()->filters) {
			throw new CompileException("Filters are not allowed in {{$tag->name}}", $tag->position);
		}

		/** @var array<string, string|null> $attributes */
		$attributes = [];
		foreach ($attributeNodes->items as $attributeNode) {
			if (!$attributeNode->value instanceof StringNode || ($attributeNode->key && !$attributeNode->key instanceof StringNode)) {
				throw new CompileException("Attribute names and values in {{$tag->name}} must be strings", $attributeNode->position);
			}
			if ($attributeNode->key instanceof StringNode) {
				$attributes[$attributeNode->key->value] = $attributeNode->value->value;
			} else {
				$attributes[$attributeNode->value->value] = null;
			}
		}
		$attributes['crossorigin'] ??= 'anonymous';

		return new $sriNode(
			$this->sriConfig,
			$this->getResources($resource, $quotedStringOffsets, $tag->name),
			$attributes,
		);
	}


	/**
	 * Latte doesn't keep the quotes in string nodes, this finds positions of quoted strings in the tokens parsed since $start.
	 *
	 * @return array<int, true>
	 */
	private function getQuotedStringOffsets(TokenStream $stream, int $start): array
	{
		$offsets = [];
		$end = $stream->getIndex();
		$stream->seek($start);
		while ($stream->getIndex() < $end) {
			$token = $stream->consume();
			if ($token->isEnd()) {
				break;
			}
			if ($token->is(Token::Php_ConstantEncapsedString) && $token->position !== null) {
				$offsets[$token->position->offset] = true;
			}
		}
		return $offsets;
	}


	/**
	 * Unquoted strings are aliases, quoted strings are aliases if configured, text otherwise.
	 *
	 * @param array<int, true> $quotedStringOffsets
	 * @return list<string|StringResource>
	 * @throws CompileException
	 * @throws UnsupportedNodeException
	 * @throws UnsupportedOperatorException
	 */
	protected function getResources(Node $node, array $quotedStringOffsets, string $tagName): array
	{
		$resources = [];
		if ($node instanceof StringNode) {
			$quoted = $node->position !== null && isset($quotedStringOffsets[$node->position->offset]);
			if ($this->sriConfig->hasResource($node->value)) {
				$resources[] = $node->value;
			} elseif ($quoted) {
				$resources[] = new StringResource($node->value);
			} else {
				throw new CompileException("Unknown resource alias '{$node->value}' in {{$tagName}}, to add it as text, put it in quotes", $node->position);
			}
		} elseif ($node instanceof BinaryOpNode) {
			if ($node->operator !== SriConfig::BUILD_SEPARATOR) {
				throw new UnsupportedOperatorException($node->operator, SriConfig::BUILD_SEPARATOR);
			}
			foreach ($node as $item) {
				$resources = array_merge($resources, $this->getResources($item, $quotedStringOffsets, $tagName));
			}
		} else {
			throw new UnsupportedNodeException($node::class);
		}
		return $resources;
	}

}
