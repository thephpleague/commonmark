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

namespace League\CommonMark\Extension\InlinesOnly;

use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\ContainerNodeRendererInterface;
use League\CommonMark\Renderer\RenderedContainer;

/**
 * Simply renders child elements as-is, adding newlines as needed.
 */
final class ChildRenderer implements ContainerNodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        $out = $childRenderer->renderNodes($node->children());
        if (! $node instanceof Document) {
            $out .= $childRenderer->getBlockSeparator();
        }

        return $out;
    }

    /**
     * {@inheritDoc}
     */
    public function renderContainer(Node $node, ChildNodeRendererInterface $childRenderer): RenderedContainer
    {
        $suffix = $node instanceof Document ? '' : $childRenderer->getBlockSeparator();

        return new RenderedContainer('', $suffix, $node->children());
    }
}
