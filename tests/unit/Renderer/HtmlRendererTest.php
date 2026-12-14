<?php

declare(strict_types=1);

namespace League\CommonMark\Tests\Unit\Renderer;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Renderer\Block\BlockQuoteRenderer;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\HtmlDecorator;
use League\CommonMark\Renderer\HtmlRenderer;
use League\CommonMark\Renderer\NoMatchingRendererException;
use League\CommonMark\Renderer\NodeRendererInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HtmlRendererTest extends TestCase
{
    public function testRenderDocumentCallsDocumentRenderer(): void
    {
        $document = new Document();

        $documentRenderer = $this->createMock(NodeRendererInterface::class);
        $documentRenderer->method('render')->willReturn('::document::');

        $environment = new Environment();
        $environment->addRenderer(Document::class, $documentRenderer);
        $htmlRenderer = new HtmlRenderer($environment);

        $this->assertSame('::document::', (string) $htmlRenderer->renderDocument($document));
    }

    public function testRenderNodesWithBlocks(): void
    {
        $blockRenderer = $this->createMock(NodeRendererInterface::class);
        $blockRenderer->method('render')->willReturn('::block::');

        $environment = new Environment();
        $environment->addRenderer(Paragraph::class, $blockRenderer);

        $ast = new Document();
        $ast->appendChild(new Paragraph());
        $ast->appendChild(new Paragraph());

        $renderer = new HtmlRenderer($environment);
        $output   = $renderer->renderNodes($ast->children());

        $this->assertSame("::block::\n::block::", $output);
    }

    public function testRenderNodesWithInlines(): void
    {
        $inlineRenderer = $this->createMock(NodeRendererInterface::class);
        $inlineRenderer->method('render')->willReturn('::inline::');

        $environment = new Environment();
        $environment->addRenderer(Text::class, $inlineRenderer);

        $ast = new Paragraph();
        $ast->appendChild(new Text());
        $ast->appendChild(new Text());

        $renderer = new HtmlRenderer($environment);
        $output   = $renderer->renderNodes($ast->children());

        $this->assertSame('::inline::::inline::', $output);
    }

    public function testRenderNodesFallsBackWhenFirstRendererReturnsNull(): void
    {
        $renderer1 = $this->createMock(NodeRendererInterface::class);
        $renderer1->expects($this->once())->method('render')->willReturn(null);

        $renderer2 = $this->createMock(NodeRendererInterface::class);
        $renderer2->expects($this->once())->method('render')->willReturn('::result::');

        $environment = new Environment();
        $environment->addRenderer(Text::class, $renderer1);
        $environment->addRenderer(Text::class, $renderer2);

        $renderer = new HtmlRenderer($environment);
        $output   = $renderer->renderNodes([new Text()]);

        $this->assertSame('::result::', $output);
    }

    public function testRenderNodesWithMissingRenderer(): void
    {
        $this->expectException(NoMatchingRendererException::class);

        $environment = $this->createMock(EnvironmentInterface::class);
        $environment->method('getRenderersForClass')->willReturn([]);

        $renderer = new HtmlRenderer($environment);
        $renderer->renderNodes([new Paragraph()]);
    }

    public function testRenderNodesAcceptsTraversable(): void
    {
        $inlineRenderer = $this->createMock(NodeRendererInterface::class);
        $inlineRenderer->method('render')->willReturn('::inline::');

        $environment = new Environment();
        $environment->addRenderer(Text::class, $inlineRenderer);

        $nodes = (static function (): \Generator {
            yield 'first' => new Text();
            yield 'second' => new Text();
        })();

        $renderer = new HtmlRenderer($environment);

        $this->assertSame('::inline::::inline::', $renderer->renderNodes($nodes));
    }

    public function testRenderDocumentAllowsCustomRendererOverrideAndFallbackOverContainerRenderer(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());

        // Higher-priority renderer returns null, so it must fall through to built-in ContainerNodeRendererInterface
        $fallbackProbe = new class () implements NodeRendererInterface {
            public int $calls = 0;

            public function render(Node $node, ChildNodeRendererInterface $childRenderer)
            {
                $this->calls++;

                return null;
            }
        };

        $environment->addRenderer(BlockQuote::class, $fallbackProbe, 10);

        $converter = new MarkdownConverter($environment);
        $html      = $converter->convert("> hello\n")->getContent();

        $this->assertSame("<blockquote>\n<p>hello</p>\n</blockquote>\n", $html);
        $this->assertSame(1, $fallbackProbe->calls);
    }

    public function testRenderDocumentPreservesTopDownChildMutationInCustomRenderer(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());

        // Mutates child Text nodes before delegating to renderNodes()
        $environment->addRenderer(BlockQuote::class, new class () implements NodeRendererInterface {
            public function render(Node $node, ChildNodeRendererInterface $childRenderer)
            {
                foreach ($node->iterator() as $descendant) {
                    if ($descendant instanceof Text) {
                        $descendant->setLiteral(\strtoupper($descendant->getLiteral()));
                    }
                }

                return '<blockquote>' . $childRenderer->renderNodes($node->children()) . '</blockquote>';
            }
        }, 10);

        $converter = new MarkdownConverter($environment);

        $this->assertSame("<blockquote><p>HELLO</p></blockquote>\n", $converter->convert("> hello\n")->getContent());
    }

    /**
     * @dataProvider provideDeepNestingCases
     */
    #[DataProvider('provideDeepNestingCases')]
    public function testDeepNestingRendersIterativelyWithBoundedStackDepth(string $markdown, string $expectedHtml): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());

        $probe = new class () implements NodeRendererInterface {
            public int $maxStackDepth = 0;

            public function render(Node $node, ChildNodeRendererInterface $childRenderer)
            {
                $depth = \count(\debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS));
                if ($depth > $this->maxStackDepth) {
                    $this->maxStackDepth = $depth;
                }

                return null;
            }
        };

        $environment->addRenderer(Text::class, $probe, 100);

        $converter = new MarkdownConverter($environment);
        $actual    = $converter->convert($markdown)->getContent();

        $this->assertSame($expectedHtml, $actual);
        $this->assertGreaterThan(0, $probe->maxStackDepth);
        $this->assertLessThan(50, $probe->maxStackDepth);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideDeepNestingCases(): iterable
    {
        $listDepth = 10000;
        yield 'deeply nested lists' => [
            \str_repeat('- ', $listDepth) . 'x',
            \str_repeat("<ul>\n<li>\n", $listDepth - 1) . "<ul>\n<li>x</li>\n</ul>" . \str_repeat("\n</li>\n</ul>", $listDepth - 1) . "\n",
        ];

        $quoteDepth = 35000;
        yield 'deeply nested blockquotes' => [
            \str_repeat('> ', $quoteDepth) . 'x',
            \str_repeat("<blockquote>\n", $quoteDepth) . "<p>x</p>\n" . \str_repeat("</blockquote>\n", $quoteDepth),
        ];

        $mixedDepth = 8000;
        yield 'deeply nested alternating blockquotes and lists' => [
            \str_repeat('> - > - ', $mixedDepth) . 'x',
            \str_repeat("<blockquote>\n<ul>\n<li>\n<blockquote>\n<ul>\n<li>\n", $mixedDepth - 1)
                . "<blockquote>\n<ul>\n<li>\n<blockquote>\n<ul>\n<li>x</li>\n</ul>\n</blockquote>\n</li>\n</ul>\n</blockquote>"
                . \str_repeat("\n</li>\n</ul>\n</blockquote>\n</li>\n</ul>\n</blockquote>", $mixedDepth - 1) . "\n",
        ];

        $strongPairs = 5000;
        yield 'deeply nested strong emphasis' => [
            \str_repeat('__', $strongPairs) . 'x' . \str_repeat('__', $strongPairs),
            '<p>' . \str_repeat('<strong>', $strongPairs) . 'x' . \str_repeat('</strong>', $strongPairs) . "</p>\n",
        ];
    }

    public function testDeepNestingWithHtmlDecoratorRendersIteratively(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addRenderer(BlockQuote::class, new HtmlDecorator(new BlockQuoteRenderer(), 'div', ['class' => 'wrap']), 10);

        $probe = new class () implements NodeRendererInterface {
            public int $maxStackDepth = 0;

            public function render(Node $node, ChildNodeRendererInterface $childRenderer)
            {
                $depth = \count(\debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS));
                if ($depth > $this->maxStackDepth) {
                    $this->maxStackDepth = $depth;
                }

                return null;
            }
        };

        $environment->addRenderer(Text::class, $probe, 100);

        $depth     = 10000;
        $converter = new MarkdownConverter($environment);
        $actual    = $converter->convert(\str_repeat('> ', $depth) . 'x')->getContent();
        $expected  = \str_repeat("<div class=\"wrap\"><blockquote>\n", $depth)
            . "<p>x</p>\n"
            . \str_repeat("</blockquote></div>\n", $depth);

        $this->assertSame($expected, $actual);
        $this->assertGreaterThan(0, $probe->maxStackDepth);
        $this->assertLessThan(50, $probe->maxStackDepth);
    }
}
