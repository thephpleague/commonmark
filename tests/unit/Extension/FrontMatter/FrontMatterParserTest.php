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

namespace League\CommonMark\Tests\Unit\Extension\FrontMatter;

use League\CommonMark\Extension\FrontMatter\Data\FrontMatterDataParserInterface;
use League\CommonMark\Extension\FrontMatter\Data\SymfonyYamlFrontMatterParser;
use League\CommonMark\Extension\FrontMatter\FrontMatterParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FrontMatterParserTest extends TestCase
{
    public function testWithFrontMatter(): void
    {
        $markdown = <<<EOT
---
title: Hello World!
published: true
---
Yay
---
EOT;

        $parser = new FrontMatterParser(new SymfonyYamlFrontMatterParser());

        $parsedData = $parser->parse($markdown);

        $this->assertSame(['title' => 'Hello World!', 'published' => true], $parsedData->getFrontMatter());
        $this->assertSame("Yay\n---", $parsedData->getContent());
    }

    public function testWithFrontMatterThatsJustAString(): void
    {
        $markdown = <<<EOT
---
Hello World!
---
Yay
---
EOT;

        $parser = new FrontMatterParser(new SymfonyYamlFrontMatterParser());

        $parsedData = $parser->parse($markdown);

        $this->assertSame('Hello World!', $parsedData->getFrontMatter());
        $this->assertSame("Yay\n---", $parsedData->getContent());
    }

    public function testWithFrontMatterOnlyAndNoTrailingNewline(): void
    {
        $parser = new FrontMatterParser(new SymfonyYamlFrontMatterParser());

        $parsedData = $parser->parse("---\ntitle: Hello World!\nlayout: home\n---");

        $this->assertSame(['title' => 'Hello World!', 'layout' => 'home'], $parsedData->getFrontMatter());
        $this->assertSame('', $parsedData->getContent());
    }

    public function testWithNoFrontMatter(): void
    {
        $markdown = <<<EOT
# Hello World!

---
This is not front matter
---
EOT;

        $parser = new FrontMatterParser(new SymfonyYamlFrontMatterParser());

        $parsedData = $parser->parse($markdown);

        $this->assertNull($parsedData->getFrontMatter());
        $this->assertSame($markdown, $parsedData->getContent());
    }

    public function testWithInvalidFrontMatterDelimiters(): void
    {
        $markdown = <<<EOT
---
This is a heading
-----------------
EOT;

        $parser = new FrontMatterParser(new SymfonyYamlFrontMatterParser());

        $parsedData = $parser->parse($markdown);

        $this->assertNull($parsedData->getFrontMatter());
        $this->assertSame($markdown, $parsedData->getContent());
    }

    public function testWithVeryLargeFrontMatter(): void
    {
        $value    = \str_repeat('a', 1100000);
        $markdown = "---\ntitle: \"" . $value . "\"\n---\n\nbody";

        $parsedData = (new FrontMatterParser(new SymfonyYamlFrontMatterParser()))->parse($markdown);

        $this->assertSame(['title' => $value], $parsedData->getFrontMatter());
        $this->assertSame('body', $parsedData->getContent());
    }

    /**
     * @dataProvider provideDocumentsStartingWithByteOrderMark
     *
     * @param array<string, string>|null $expectedFrontMatter
     */
    #[DataProvider('provideDocumentsStartingWithByteOrderMark')]
    public function testLeadingByteOrderMarkIsIgnored(string $markdown, ?array $expectedFrontMatter, string $expectedContent): void
    {
        $parsedData = (new FrontMatterParser(new SymfonyYamlFrontMatterParser()))->parse("\xEF\xBB\xBF" . $markdown);

        $this->assertSame($expectedFrontMatter, $parsedData->getFrontMatter());
        $this->assertSame($expectedContent, $parsedData->getContent());
    }

    /**
     * @return iterable<string, array{string, array<string, string>|null, string}>
     */
    public static function provideDocumentsStartingWithByteOrderMark(): iterable
    {
        yield 'front matter' => ["---\ntitle: Hello\n---\n\n# H", ['title' => 'Hello'], '# H'];
        yield 'front matter with Windows line endings' => ["---\r\ntitle: Hello\r\n---\r\n\r\n# H", ['title' => 'Hello'], '# H'];
        yield 'no front matter' => ['# H', null, '# H'];
        yield 'nothing else' => ['', null, ''];
    }

    /**
     * @dataProvider provideDelimitersFollowedByWhitespace
     */
    #[DataProvider('provideDelimitersFollowedByWhitespace')]
    public function testWhitespaceMayFollowTheDelimiters(string $markdown): void
    {
        $parsedData = (new FrontMatterParser(new SymfonyYamlFrontMatterParser()))->parse($markdown);

        $this->assertSame(['title' => 'Hello'], $parsedData->getFrontMatter());
        $this->assertSame([5 => '# H'], \iterator_to_array($parsedData->getLines()));
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideDelimitersFollowedByWhitespace(): iterable
    {
        yield 'spaces after the opening delimiter' => ["---  \ntitle: Hello\n---\n\n# H"];
        yield 'spaces after the closing delimiter' => ["---\ntitle: Hello\n---  \n\n# H"];
        yield 'tabs after both delimiters' => ["---\t\ntitle: Hello\n---\t\n\n# H"];
        yield 'Windows line endings' => ["--- \r\ntitle: Hello\r\n--- \r\n\r\n# H"];
    }

    public function testWhitespaceMayFollowTheClosingDelimiterAtTheEndOfTheDocument(): void
    {
        $parsedData = (new FrontMatterParser(new SymfonyYamlFrontMatterParser()))->parse("---\ntitle: Hello\n--- \t");

        $this->assertSame(['title' => 'Hello'], $parsedData->getFrontMatter());
        $this->assertSame('', $parsedData->getContent());
    }

    /**
     * @dataProvider provideDocumentsWithEmptyFrontMatter
     *
     * @param array<int, string> $expectedLines
     */
    #[DataProvider('provideDocumentsWithEmptyFrontMatter')]
    public function testFrontMatterMayBeEmpty(string $markdown, array $expectedLines): void
    {
        $parsedData = (new FrontMatterParser(new SymfonyYamlFrontMatterParser()))->parse($markdown);

        $this->assertNull($parsedData->getFrontMatter());
        $this->assertSame($expectedLines, \iterator_to_array($parsedData->getLines()));
    }

    /**
     * @return iterable<string, array{string, array<int, string>}>
     */
    public static function provideDocumentsWithEmptyFrontMatter(): iterable
    {
        yield 'followed by content' => ["---\n---\n\n# H", [4 => '# H']];
        yield 'followed by a thematic break' => ["---\n---\n\n# H\n\n---\n\nbody", [4 => '# H', 5 => '', 6 => '---', 7 => '', 8 => 'body']];
        yield 'Windows line endings' => ["---\r\n---\r\n\r\n# H", [4 => '# H']];
        yield 'spaces and tabs after the delimiters' => ["--- \n---\t\n\n# H", [4 => '# H']];
        yield 'nothing else' => ["---\n---\n", []];
        yield 'no newline at the end' => ["---\n---", []];
    }

    /**
     * The scanner must find the delimiters exactly where /\A---[ \t]*\R(?:.*?\R)??---[ \t]*(?:\R|\z)/s would if \R excluded \x85
     *
     * @dataProvider provideDelimiterEdgeCases
     */
    #[DataProvider('provideDelimiterEdgeCases')]
    public function testDelimitersAreFoundWhereTheEquivalentRegexFindsThem(string $markdown): void
    {
        $expectedFrontMatter = null;
        $expectedContent     = $markdown;
        if (\preg_match('/\A---[ \t]*(?!\x85)\R(?:.*?(?!\x85)\R)??---[ \t]*(?:(?!\x85)\R|\z)/s', $markdown, $matches) === 1) {
            $expectedFrontMatter = \preg_replace('/---[ \t]*\R?$/', '', $matches[0]);
            $expectedContent     = \preg_replace('/\A\R+/', '', \substr($markdown, \strlen($matches[0])));
        }

        $dataParser = new class () implements FrontMatterDataParserInterface {
            public function parse(string $frontMatter): string
            {
                return $frontMatter;
            }
        };

        $parsedData = (new FrontMatterParser($dataParser))->parse($markdown);

        $this->assertSame($expectedFrontMatter, $parsedData->getFrontMatter());
        $this->assertSame($expectedContent, $parsedData->getContent());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideDelimiterEdgeCases(): iterable
    {
        $newlines = ["\n", "\r\n", "\r", "\x0b", "\x0c"];
        foreach ($newlines as $a) {
            foreach ($newlines as $b) {
                yield [\sprintf('---%sa%s---%sbody', $a, $b, $a)];
                yield [\sprintf('---%s%s---%sbody', $a, $b, $b)];
                yield [\sprintf('---%sa%s---', $a, $b)];
            }

            yield ['---' . $a];
        }

        yield ["---\n---\nbody"];
        yield ["---\n\n---\nbody"];
        yield ["---\r\n---\r\nbody"];
        yield ["---\n---"];
        yield ["---\n---\nb\n---\nbody"];
        yield ["---\n----\nbody"];
        yield ["---\na\n----\nb\n---\n\n\nbody"];
        yield ["---\na---\nb\n---\nbody"];
        yield ["---\na\n---b\n---\nbody"];
        yield ["--\na\n---\nbody"];
        yield ["---a\nb\n---\nbody"];
        yield [" ---\na\n---\nbody"];
        yield ["---\na\n---"];
        yield ['---'];
        yield [''];
        yield ["---\nÅ---\nbody"];
        yield ["---\nÅ---\nb\n---\nbody"];
        yield ["---\nÅ\n---\n\nÅ"];
        yield ["---\na\u{85}---\nbody"];
        yield ["--- \na\n---\t\nbody"];
        yield ["--- \t\r\na\r\n--- \t\r\nbody"];
        yield ["---\na\n--- "];
        yield ["--- \n---\nbody"];
        yield ["---\n--- \nbody"];
        yield ["---\na\n--- b\n---\nbody"];
        yield ["--- a\nb\n---\nbody"];
        yield ["--- ---\na\n---\nbody"];
        yield ["---\u{A0}\na\n---\nbody"];
        yield ['--- '];
    }

    /**
     * @dataProvider provideDelimitersAfterMultibyteCharacters
     */
    #[DataProvider('provideDelimitersAfterMultibyteCharacters')]
    public function testDelimiterInTheMiddleOfALineDoesNotCloseFrontMatter(string $markdown): void
    {
        $parsedData = (new FrontMatterParser(new SymfonyYamlFrontMatterParser()))->parse($markdown);

        $this->assertNull($parsedData->getFrontMatter());
        $this->assertSame($markdown, $parsedData->getContent());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideDelimitersAfterMultibyteCharacters(): iterable
    {
        // The last byte of these letters is \x85
        yield ["---\na: х---\n"];
        yield ["---\na: х---"];
        yield ["---\na: Å---\nbody"];
    }

    public function testMultibyteCharactersAreNotCountedAsNewlines(): void
    {
        $parsedData = (new FrontMatterParser(new SymfonyYamlFrontMatterParser()))->parse("---\ntitle: хх\nname: Å\nsize: ⅓\n---\n\n# H");

        $this->assertSame(['title' => 'хх', 'name' => 'Å', 'size' => '⅓'], $parsedData->getFrontMatter());
        $this->assertSame([7 => '# H'], \iterator_to_array($parsedData->getLines()));
    }
}
