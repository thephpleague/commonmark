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

namespace League\CommonMark\Tests\Functional\Extension\CommonMark;

use League\CommonMark\CommonMarkConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CommonMarkCoreExtensionTest extends TestCase
{
    /**
     * @dataProvider getTestData
     *
     * @param array<string, mixed> $config
     */
    #[DataProvider('getTestData')]
    public function testConfiguration(string $markdown, array $config, string $expected): void
    {
        $converter = new CommonMarkConverter($config);

        $this->assertSame($expected, (string) $converter->convert($markdown));
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function getTestData(): iterable
    {
        yield ['*Emphasis*', [], "<p><em>Emphasis</em></p>\n"];
        yield ['**Strong**', [], "<p><strong>Strong</strong></p>\n"];
        yield ['_Emphasis_', [], "<p><em>Emphasis</em></p>\n"];
        yield ['__Strong__', [], "<p><strong>Strong</strong></p>\n"];

        yield ['*Emphasis*', ['commonmark' => ['enable_em' => true]], "<p><em>Emphasis</em></p>\n"];
        yield ['**Strong**', ['commonmark' => ['enable_strong' => true]], "<p><strong>Strong</strong></p>\n"];
        yield ['_Emphasis_', ['commonmark' => ['use_underscore' => true]], "<p><em>Emphasis</em></p>\n"];
        yield ['__Strong__', ['commonmark' => ['use_underscore' => true]], "<p><strong>Strong</strong></p>\n"];

        yield ['*Emphasis*', ['commonmark' => ['enable_em' => false]], "<p>*Emphasis*</p>\n"];
        yield ['**Strong**', ['commonmark' => ['enable_strong' => false]], "<p>**Strong**</p>\n"];
        yield ['_Emphasis_', ['commonmark' => ['use_underscore' => false]], "<p>_Emphasis_</p>\n"];
        yield ['__Strong__', ['commonmark' => ['use_underscore' => false]], "<p>__Strong__</p>\n"];
    }

    /**
     * @dataProvider provideCharactersNextToUnderscore
     */
    #[DataProvider('provideCharactersNextToUnderscore')]
    public function testOnlyUnicodeWhitespaceFromTheSpecAllowsUnderscoreToOpenEmphasis(string $character, bool $isWhitespace): void
    {
        $converter = new CommonMarkConverter();

        $this->assertSame(
            \sprintf($isWhitespace ? "<p>x%s<em>a</em></p>\n" : "<p>x%s_a_</p>\n", $character),
            (string) $converter->convert(\sprintf('x%s_a_', $character))
        );
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function provideCharactersNextToUnderscore(): iterable
    {
        yield 'space' => [' ', true];
        yield 'tab' => ["\t", true];
        yield 'form feed' => ["\f", true];
        yield 'no-break space' => ["\u{A0}", true];
        yield 'ideographic space' => ["\u{3000}", true];
        yield 'vertical tab' => ["\v", false];
        yield 'next line' => ["\u{85}", false];
        yield 'line separator' => ["\u{2028}", false];
        yield 'paragraph separator' => ["\u{2029}", false];
    }

    /**
     * @dataProvider provideFormFeeds
     */
    #[DataProvider('provideFormFeeds')]
    public function testTrailingFormFeedsAreTrimmed(string $markdown, string $expected): void
    {
        $this->assertSame($expected, (string) (new CommonMarkConverter())->convert($markdown));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFormFeeds(): iterable
    {
        yield 'end of paragraph' => ["a \f", "<p>a</p>\n"];
        yield 'last line of paragraph' => ["a\n\f", "<p>a</p>\n"];
        yield 'after a hard line break' => ["a  \n\f", "<p>a</p>\n"];
        yield 'mixed with other whitespace' => ["a\f \f\t", "<p>a</p>\n"];
        yield 'heading' => ["# a \f", "<h1>a</h1>\n"];
        yield 'start and middle are kept, as in cmark' => ["\fa\fb", "<p>\fa\fb</p>\n"];
    }

    /**
     * @dataProvider provideMultibyteReferenceLabels
     */
    #[DataProvider('provideMultibyteReferenceLabels')]
    public function testMultibyteFullReferenceLinkLabels(string $label, bool $shouldLink): void
    {
        $converter = new CommonMarkConverter();

        $linkMarkdown = \sprintf("[%s]: /url\n\n[text][%s]", $label, $label);
        $expectedLink = $shouldLink
            ? "<p><a href=\"/url\">text</a></p>\n"
            : \sprintf("<p>[%s]: /url</p>\n<p>[text][%s]</p>\n", $label, $label);

        $this->assertSame($expectedLink, (string) $converter->convert($linkMarkdown));

        $imageMarkdown = \sprintf("[%s]: /img.png\n\n![alt][%s]", $label, $label);
        $expectedImage = $shouldLink
            ? "<p><img src=\"/img.png\" alt=\"alt\" /></p>\n"
            : \sprintf("<p>[%s]: /img.png</p>\n<p>![alt][%s]</p>\n", $label, $label);

        $this->assertSame($expectedImage, (string) $converter->convert($imageMarkdown));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function provideMultibyteReferenceLabels(): iterable
    {
        yield '334 three-byte characters (1002 bytes)' => [\str_repeat('中', 334), true];
        yield '501 two-byte characters (1002 bytes)' => [\str_repeat('é', 501), true];
        yield '251 four-byte characters (1004 bytes)' => [\str_repeat('😀', 251), true];
        yield '999 three-byte characters (max length)' => [\str_repeat('中', 999), true];
        yield '1000 three-byte characters (over max length)' => [\str_repeat('中', 1000), false];
    }
}
