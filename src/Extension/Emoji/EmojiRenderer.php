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

namespace League\CommonMark\Extension\Emoji;

use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;
use League\CommonMark\Xml\XmlNodeRendererInterface;

final class EmojiRenderer implements NodeRendererInterface, XmlNodeRendererInterface
{
    /**
     * @param Emoji $node
     *
     * {@inheritDoc}
     *
     * @psalm-suppress MoreSpecificImplementedParamType
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer)
    {
        Emoji::assertInstanceOf($node);

        $contents = Xml::escape($node->getLiteral());
        $attrs    = $node->data->get('attributes');

        // An extra element is only needed when there are attributes to put on it
        return $attrs === [] ? $contents : new HtmlElement('span', $attrs, $contents);
    }

    public function getXmlTagName(Node $node): string
    {
        return 'emoji';
    }

    /**
     * @param Emoji $node
     *
     * @return array<string, scalar>
     *
     * @psalm-suppress MoreSpecificImplementedParamType
     */
    public function getXmlAttributes(Node $node): array
    {
        Emoji::assertInstanceOf($node);

        $shortcode = $node->getShortcode();

        return $shortcode === null ? [] : ['shortcode' => $shortcode];
    }
}
