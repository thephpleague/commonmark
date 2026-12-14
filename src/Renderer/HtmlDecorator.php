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
use League\CommonMark\Util\HtmlElement;

final class HtmlDecorator implements ContainerNodeRendererInterface
{
    private NodeRendererInterface $inner;
    private string $tag;
    /** @var array<string, string|string[]|bool> */
    private array $attributes;
    private bool $selfClosing;

    /**
     * @param array<string, string|string[]|bool> $attributes
     */
    public function __construct(NodeRendererInterface $inner, string $tag, array $attributes = [], bool $selfClosing = false)
    {
        $this->inner       = $inner;
        $this->tag         = $tag;
        $this->attributes  = $attributes;
        $this->selfClosing = $selfClosing;
    }

    /**
     * {@inheritDoc}
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer)
    {
        return new HtmlElement($this->tag, $this->attributes, $this->inner->render($node, $childRenderer), $this->selfClosing);
    }

    /**
     * {@inheritDoc}
     */
    public function renderContainer(Node $node, ChildNodeRendererInterface $childRenderer)
    {
        if (! $this->inner instanceof ContainerNodeRendererInterface) {
            return $this->render($node, $childRenderer);
        }

        $inner = $this->inner->renderContainer($node, $childRenderer);
        if (! $inner instanceof RenderedContainer) {
            return new HtmlElement($this->tag, $this->attributes, $inner, $this->selfClosing);
        }

        if ($this->selfClosing && $inner->prefix === '' && $inner->emptySuffix === '') {
            return $this->render($node, $childRenderer);
        }

        $openTag  = RenderedContainer::formatOpenTag($this->tag, $this->attributes);
        $closeTag = '</' . $this->tag . '>';

        return new RenderedContainer(
            $openTag . $inner->prefix,
            $inner->suffix . $closeTag,
            $inner->children,
            $inner->emptySuffix . $closeTag
        );
    }
}
