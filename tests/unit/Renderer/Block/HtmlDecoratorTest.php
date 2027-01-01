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

namespace League\CommonMark\Tests\Unit\Renderer\Block;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Environment\EnvironmentAwareInterface;
use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\CommonMark\Renderer\Block\HtmlBlockRenderer;
use League\CommonMark\Extension\CommonMark\Renderer\Inline\ImageRenderer;
use League\CommonMark\Extension\CommonMark\Renderer\Inline\LinkRenderer;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\HtmlDecorator;
use League\CommonMark\Renderer\NodeRendererInterface;
use PHPUnit\Framework\TestCase;

final class HtmlDecoratorTest extends TestCase
{
    public function testRender(): void
    {
        $inner = $this->createStub(NodeRendererInterface::class);
        $inner->method('render')->willReturn('INNER CONTENTS');

        $decorator = new HtmlDecorator($inner, 'div', ['class' => 'foo', 'id' => 'bar'], true);

        $this->assertSame('<div class="foo" id="bar">INNER CONTENTS</div>', (string) $decorator->render(
            $this->createStub(Node::class),
            $this->createStub(ChildNodeRendererInterface::class)
        ));
    }

    public function testConfigurationIsPassedToTheWrappedRenderer(): void
    {
        $environment = new Environment(['allow_unsafe_links' => false]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addRenderer(Link::class, new HtmlDecorator(new LinkRenderer(), 'span'), 10);
        $environment->addRenderer(Image::class, new HtmlDecorator(new HtmlDecorator(new ImageRenderer(), 'span'), 'div'), 10);

        $converter = new MarkdownConverter($environment);

        $this->assertSame(
            "<p><span><a>a</a></span> <div><span><img src=\"/b.png\" alt=\"b\" /></span></div></p>\n",
            $converter->convert('[a](javascript:void) ![b](/b.png)')->getContent()
        );
    }

    public function testEnvironmentIsPassedToTheWrappedRenderer(): void
    {
        $inner = new class implements NodeRendererInterface, EnvironmentAwareInterface {
            public ?EnvironmentInterface $environment = null;

            public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
            {
                return '';
            }

            public function setEnvironment(EnvironmentInterface $environment): void
            {
                $this->environment = $environment;
            }
        };

        $environment = new Environment();
        $environment->addRenderer(Text::class, new HtmlDecorator(new HtmlDecorator($inner, 'span'), 'div'));

        $this->assertSame($environment, $inner->environment);
    }

    public function testWrappedRendererUsesTheLastConfigurationItWasGiven(): void
    {
        $strict      = (new Environment(['html_input' => 'escape']))->addExtension(new CommonMarkCoreExtension())->getConfiguration();
        $environment = new Environment(['html_input' => 'allow']);
        $environment->addExtension(new CommonMarkCoreExtension());

        $inner = new HtmlBlockRenderer();
        $inner->setConfiguration($strict);
        $environment->addRenderer(HtmlBlock::class, new HtmlDecorator($inner, 'div'), 10);
        $converter = new MarkdownConverter($environment);

        $this->assertSame("<div><hr></div>\n", $converter->convert('<hr>')->getContent());

        $inner->setConfiguration($strict);

        $this->assertSame("<div>&lt;hr&gt;</div>\n", $converter->convert('<hr>')->getContent());
    }

    public function testRenderDistinguishesNullFromAnEmptyString(): void
    {
        $inner = $this->createStub(NodeRendererInterface::class);
        $inner->method('render')->willReturn(null, '');

        $decorator     = new HtmlDecorator($inner, 'div');
        $node          = $this->createStub(Node::class);
        $childRenderer = $this->createStub(ChildNodeRendererInterface::class);

        $this->assertNull($decorator->render($node, $childRenderer));
        $this->assertSame('<div></div>', (string) $decorator->render($node, $childRenderer));
    }
}
