<?php

declare(strict_types=1);

namespace League\CommonMark\Tests\Unit\Xml;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Output\RenderedContentInterface;
use League\CommonMark\Xml\MarkdownToXmlConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MarkdownToXmlConverterTest extends TestCase
{
    public function testConvert(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $converter = new MarkdownToXmlConverter($environment);

        $actual = $converter->convert('# Hello World');

        $expected = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<document xmlns="http://commonmark.org/xml/1.0">
    <heading level="1">
        <text>Hello World</text>
    </heading>
</document>

XML;

        $this->assertInstanceOf(RenderedContentInterface::class, $actual);
        $this->assertSame($expected, $actual->getContent());
    }

    public function testInvokeReturnsSameOutputAsConvert(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $converter = new MarkdownToXmlConverter($environment);

        $inputMarkdown = '# Hello World';

        $this->assertEquals($converter->convert($inputMarkdown), $converter($inputMarkdown));
    }

    public function testDeeplyNestedDocumentDoesNotExplodeOutputSize(): void
    {
        // Set an explicit limit so this test keeps its teeth if the default ever drops below the depth used here
        $environment = new Environment(['max_nesting_level' => 100_000]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $converter = new MarkdownToXmlConverter($environment);

        $depth = 500;
        $xml   = $converter->convert(\str_repeat('> ', $depth) . "x\n")->getContent();

        // Without the indentation cap this document renders as ~1,000 KiB of mostly-whitespace XML
        $this->assertLessThan(128 * 1024, \strlen($xml));

        // Capping the indentation must not drop or unbalance any tags
        $this->assertSame($depth, \substr_count($xml, '<block_quote>'));
        $this->assertSame($depth, \substr_count($xml, '</block_quote>'));

        // LIBXML_PARSEHUGE is needed because libxml refuses to parse beyond 256 levels of nesting
        $this->assertTrue((new \DOMDocument())->loadXML($xml, \LIBXML_PARSEHUGE));
    }

    public function testMaxIndentationLevelIsConfigurable(): void
    {
        $markdown = "> > > > x\n";

        $this->assertStringContainsString("\n<text>x</text>", $this->convertWithMaxIndentationLevel($markdown, 0));
        $this->assertStringContainsString("\n    <text>x</text>", $this->convertWithMaxIndentationLevel($markdown, 1));
        $this->assertStringContainsString("\n                        <text>x</text>", $this->convertWithMaxIndentationLevel($markdown, 100));
    }

    /**
     * @dataProvider dataProviderForTestCharactersNotAllowedInXmlAreReplaced
     */
    #[DataProvider('dataProviderForTestCharactersNotAllowedInXmlAreReplaced')]
    public function testCharactersNotAllowedInXmlAreReplaced(string $markdown, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $xml = (new MarkdownToXmlConverter($environment))->convert($markdown)->getContent();

        $this->assertStringContainsString($expected, $xml);
        $this->assertTrue((new \DOMDocument())->loadXML($xml));
    }

    /**
     * @return iterable<string, array<string>>
     */
    public static function dataProviderForTestCharactersNotAllowedInXmlAreReplaced(): iterable
    {
        foreach (\array_diff(\range(0x01, 0x1F), [0x09, 0x0A, 0x0D]) as $byte) {
            yield \sprintf('U+%04X', $byte) => ['a' . \chr($byte) . 'b', "<text>a\u{FFFD}b</text>"];
        }

        yield 'U+FFFE' => ["a\u{FFFE}b", "<text>a\u{FFFD}b</text>"];
        yield 'U+FFFF' => ["a\u{FFFF}b", "<text>a\u{FFFD}b</text>"];
        yield 'numeric character reference' => ['a&#x1B;b', "<text>a\u{FFFD}b</text>"];
        yield 'several in a row' => ["a\x01\x02\u{FFFF}b", "<text>a\u{FFFD}\u{FFFD}\u{FFFD}b</text>"];
        yield 'code block and its info string' => ["```a\x01\nb\x02\n```", "<code_block info=\"a\u{FFFD}\">b\u{FFFD}\n</code_block>"];
        yield 'link title' => ["[a](/url \"b\x01\")", "title=\"b\u{FFFD}\""];
        yield 'allowed characters' => ["a\tb\x7F\u{85}\u{E000}\u{FFFD}\u{1F600}\u{1FFFE}", "<text>a\tb\x7F\u{85}\u{E000}\u{FFFD}\u{1F600}\u{1FFFE}</text>"];
    }

    private function convertWithMaxIndentationLevel(string $markdown, int $maxIndentationLevel): string
    {
        $environment = new Environment(['xml' => ['max_indentation_level' => $maxIndentationLevel]]);
        $environment->addExtension(new CommonMarkCoreExtension());

        return (new MarkdownToXmlConverter($environment))->convert($markdown)->getContent();
    }
}
