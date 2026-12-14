<?php

declare(strict_types=1);

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace League\CommonMark\Renderer;

use League\CommonMark\Node\Node;
use League\CommonMark\Util\Xml;

/**
 * @internal
 */
final class RenderedContainer
{
    /** @psalm-readonly */
    public string $prefix;

    /** @psalm-readonly */
    public string $suffix;

    /** @psalm-readonly */
    public string $emptySuffix;

    /**
     * @var iterable<Node>
     * @psalm-readonly
     */
    public iterable $children;

    /**
     * @param iterable<Node> $children
     */
    public function __construct(string $prefix, string $suffix, iterable $children, ?string $emptySuffix = null)
    {
        $this->prefix      = $prefix;
        $this->suffix      = $suffix;
        $this->children    = $children;
        $this->emptySuffix = $emptySuffix ?? $suffix;
    }

    /**
     * @param array<string, string|string[]|bool> $attributes
     * @param iterable<Node>                      $children
     */
    public static function element(
        string $tagName,
        array $attributes,
        iterable $children,
        string $innerPrefix = '',
        string $innerSuffix = '',
        ?string $emptyInnerSuffix = null
    ): self {
        $openTag  = self::formatOpenTag($tagName, $attributes);
        $closeTag = '</' . $tagName . '>';

        return new self(
            $openTag . $innerPrefix,
            $innerSuffix . $closeTag,
            $children,
            ($emptyInnerSuffix ?? $innerSuffix) . $closeTag
        );
    }

    /**
     * Formats an HTML opening tag identically to HtmlElement::__toString().
     *
     * @param array<string, string|string[]|bool> $attributes
     */
    public static function formatOpenTag(string $tagName, array $attributes = []): string
    {
        if ($attributes === []) {
            return '<' . $tagName . '>';
        }

        $result = '<' . $tagName;

        foreach ($attributes as $key => $value) {
            if (\is_array($value)) {
                $value = \implode(' ', \array_unique($value));
            }

            if ($value === true) {
                $result .= ' ' . $key;
            } elseif ($value === false) {
                continue;
            } else {
                $result .= ' ' . $key . '="' . Xml::escape($value) . '"';
            }
        }

        return $result . '>';
    }
}
