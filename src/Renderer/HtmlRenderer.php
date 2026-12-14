<?php

declare(strict_types=1);

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * Original code based on the CommonMark JS reference parser (https://bitly.com/commonmark-js)
 *  - (c) John MacFarlane
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace League\CommonMark\Renderer;

use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Event\DocumentPreRenderEvent;
use League\CommonMark\Event\DocumentRenderedEvent;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Node;
use League\CommonMark\Output\RenderedContent;
use League\CommonMark\Output\RenderedContentInterface;

final class HtmlRenderer implements DocumentRendererInterface, ChildNodeRendererInterface
{
    /** @psalm-readonly */
    private EnvironmentInterface $environment;

    public function __construct(EnvironmentInterface $environment)
    {
        $this->environment = $environment;
    }

    public function renderDocument(Document $document): RenderedContentInterface
    {
        $this->environment->dispatch(new DocumentPreRenderEvent($document, 'html'));

        $output = new RenderedContent($document, $this->renderNodes([$document]));

        $event = new DocumentRenderedEvent($output);
        $this->environment->dispatch($event);

        return $event->getOutput();
    }

    /**
     * {@inheritDoc}
     */
    public function renderNodes(iterable $nodes): string
    {
        $list = self::toNodeList($nodes);
        if ($list === []) {
            return '';
        }

        $output = '';

        /** @var array<int, array{0: array<int, Node>, 1: int, 2: int, 3: ?RenderedContainer, 4: int}> $stack */
        $stack = [
            [$list, 0, \count($list), null, 0],
        ];
        $top   = 0;

        while ($top >= 0) {
            $index = $stack[$top][1];
            if ($index >= $stack[$top][2]) {
                $container = $stack[$top][3];
                if ($container !== null) {
                    $output .= \strlen($output) > $stack[$top][4]
                        ? $container->suffix
                        : $container->emptySuffix;
                }

                unset($stack[$top]);
                $top--;
                continue;
            }

            $node           = $stack[$top][0][$index];
            $stack[$top][1] = $index + 1;

            if ($index > 0 && $node instanceof AbstractBlock) {
                $output .= $this->getBlockSeparator();
            }

            $result = $this->renderNode($node);
            if ($result instanceof RenderedContainer) {
                $output .= $result->prefix;

                $children = self::toNodeList($result->children);
                if ($children === []) {
                    $output .= $result->emptySuffix;
                    continue;
                }

                $top++;
                $stack[$top] = [$children, 0, \count($children), $result, \strlen($output)];
                continue;
            }

            $output .= $result;
        }

        return $output;
    }

    /**
     * @param iterable<Node> $nodes
     *
     * @return array<int, Node>
     */
    private static function toNodeList(iterable $nodes): array
    {
        if (\is_array($nodes)) {
            return \array_values($nodes);
        }

        return \iterator_to_array($nodes, false);
    }

    /**
     * @return RenderedContainer|\Stringable|string
     *
     * @throws NoMatchingRendererException
     */
    private function renderNode(Node $node)
    {
        $renderers = $this->environment->getRenderersForClass(\get_class($node));

        foreach ($renderers as $renderer) {
            \assert($renderer instanceof NodeRendererInterface);
            $result = $renderer instanceof ContainerNodeRendererInterface
                ? $renderer->renderContainer($node, $this)
                : $renderer->render($node, $this);
            if ($result !== null) {
                return $result;
            }
        }

        throw new NoMatchingRendererException('Unable to find corresponding renderer for node type ' . \get_class($node));
    }

    public function getBlockSeparator(): string
    {
        return $this->environment->getConfiguration()->get('renderer/block_separator');
    }

    public function getInnerSeparator(): string
    {
        return $this->environment->getConfiguration()->get('renderer/inner_separator');
    }
}
