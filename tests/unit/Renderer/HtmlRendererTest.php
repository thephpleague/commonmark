<?php

declare(strict_types=1);

namespace League\CommonMark\Tests\Unit\Renderer;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Renderer\HtmlDecorator;
use League\CommonMark\Renderer\HtmlRenderer;
use League\CommonMark\Renderer\NoMatchingRendererException;
use League\CommonMark\Renderer\NodeRendererInterface;
use PHPUnit\Framework\TestCase;

final class HtmlRendererTest extends TestCase
{
    public function testRenderDocumentCallsDocumentRenderer(): void
    {
        $document = new Document();

        $documentRenderer = $this->createStub(NodeRendererInterface::class);
        $documentRenderer->method('render')->willReturn('::document::');

        $environment = new Environment();
        $environment->addRenderer(Document::class, $documentRenderer);
        $htmlRenderer = new HtmlRenderer($environment);

        $this->assertSame('::document::', (string) $htmlRenderer->renderDocument($document));
    }

    public function testRenderNodesWithBlocks(): void
    {
        $blockRenderer = $this->createStub(NodeRendererInterface::class);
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
        $inlineRenderer = $this->createStub(NodeRendererInterface::class);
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

    public function testDecoratedRendererFallsBackToTheCoreRenderer(): void
    {
        $inner = $this->createStub(NodeRendererInterface::class);
        $inner->method('render')->willReturnCallback(static fn (FencedCode $node) => $node->getInfo() === 'php' ? 'highlighted' : null);

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addRenderer(FencedCode::class, new HtmlDecorator($inner, 'div'), 10);

        $converter = new MarkdownConverter($environment);
        $this->assertSame(
            "<pre><code class=\"language-text\">hello\n</code></pre>\n<div>highlighted</div>\n",
            $converter->convert("~~~text\nhello\n~~~\n\n~~~php\nhello\n~~~")->getContent()
        );
    }

    public function testRenderNodesFallsBackAfterRenderingNestedNodesOfTheSameClass(): void
    {
        $renderer1 = $this->createStub(NodeRendererInterface::class);
        $renderer1->method('render')->willReturnCallback(static function (Paragraph $node, HtmlRenderer $childRenderer) {
            $childRenderer->renderNodes($node->children());

            return null;
        });

        $renderer2 = $this->createStub(NodeRendererInterface::class);
        $renderer2->method('render')->willReturn('::result::');

        $environment = new Environment();
        $environment->addRenderer(Paragraph::class, $renderer1, 10);
        $environment->addRenderer(Paragraph::class, $renderer2, 0);

        $outer = new Paragraph();
        $outer->appendChild(new Paragraph());

        $renderer = new HtmlRenderer($environment);

        $this->assertSame('::result::', $renderer->renderNodes([$outer]));
    }

    public function testRenderNodesWithMissingRenderer(): void
    {
        $this->expectException(NoMatchingRendererException::class);

        $environment = $this->createStub(EnvironmentInterface::class);
        $environment->method('getRenderersForClass')->willReturn([]);

        $renderer = new HtmlRenderer($environment);
        $renderer->renderNodes([new Paragraph()]);
    }
}
