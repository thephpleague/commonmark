<?php

declare(strict_types=1);

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * Original code based on the CommonMark JS reference parser (http://bitly.com/commonmark-js)
 *  - (c) John MacFarlane
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace League\CommonMark\Tests\Functional\Extension\SmartPunct;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\SmartPunct\SmartPunctExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Tests\Functional\AbstractSpecTestCase;
use League\CommonMark\Util\SpecReader;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the parser against the CommonMark spec
 */
final class SmartPunctFunctionalTest extends AbstractSpecTestCase
{
    protected function setUp(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new SmartPunctExtension());

        $this->converter = new MarkdownConverter($environment);
    }

    public static function dataProvider(): \Generator
    {
        yield from SpecReader::readFile(__DIR__ . '/../../../../vendor/commonmark/commonmark.js/test/smart_punct.txt');

        yield 'Existing formatted quotes should be preserved (issue #1030)' => [
            'input'   => 'In the middle to late ’90s, it was chaos. "We couldn\'t get out of that rut."',
            'output'  => "<p>In the middle to late ’90s, it was chaos. “We couldn’t get out of that rut.”</p>\n",
        ];

        yield 'already-formatted quotes are kept as-is' => [
            'input'   => '"Plain quotes", “normal quotes”, and ”backwards quotes“',
            'output'  => "<p>“Plain quotes”, “normal quotes”, and ”backwards quotes“</p>\n",
        ];

        yield 'unpaired double quote that can only close' => [
            'input'   => 'a" b',
            'output'  => "<p>a” b</p>\n",
        ];

        yield 'unpaired double quote after a digit' => [
            'input'   => 'a 12" ruler',
            'output'  => "<p>a 12” ruler</p>\n",
        ];

        yield 'unpaired double quote closing after emphasis' => [
            'input'   => '*a*"',
            'output'  => "<p><em>a</em>”</p>\n",
        ];

        yield 'unpaired double quote that can only open' => [
            'input'   => 'a "b',
            'output'  => "<p>a “b</p>\n",
        ];

        yield 'emphasis removes a quote opener between its delimiters' => [
            'input'   => "*'90s*'",
            'output'  => "<p><em>’90s</em>’</p>\n",
        ];

        yield 'quote pair keeps an emphasis opener between its delimiters' => [
            'input'   => "'I *can't* believe it,' he said.",
            'output'  => "<p>‘I <em>can’t</em> believe it,’ he said.</p>\n",
        ];

        yield 'emphasis crossing a double quote pair' => [
            'input'   => '"*a" b*',
            'output'  => "<p>“<em>a” b</em></p>\n",
        ];

        yield 'quote pair keeps a quote opener of the other kind between its delimiters' => [
            'input'   => "\"'a\" b'",
            'output'  => "<p>“‘a” b’</p>\n",
        ];

        yield 'quote pair at the start of link text' => [
            'input'   => "['a'](u)",
            'output'  => "<p><a href=\"u\">‘a’</a></p>\n",
        ];

        yield 'escaped first hyphen of a dash' => [
            'input'   => '\\---',
            'output'  => "<p>-–</p>\n",
        ];

        yield 'escaped first hyphen of a longer dash' => [
            'input'   => 'a\\-----b',
            'output'  => "<p>a-––b</p>\n",
        ];

        yield 'escaped first period of an ellipsis' => [
            'input'   => '\\....',
            'output'  => "<p>.…</p>\n",
        ];

        yield 'escaped first period of a longer run' => [
            'input'   => '\\......',
            'output'  => "<p>.…..</p>\n",
        ];

        yield 'escaped first period of a run of two ellipses' => [
            'input'   => '\\.......',
            'output'  => "<p>.……</p>\n",
        ];

        yield 'escaped period after an escaped backslash' => [
            'input'   => '\\\\\\....',
            'output'  => "<p>\\.…</p>\n",
        ];

        yield 'unescaped periods after an escaped backslash' => [
            'input'   => '\\\\......',
            'output'  => "<p>\\……</p>\n",
        ];

        yield 'escaped first period of a spaced ellipsis' => [
            'input'   => '\\. . . .',
            'output'  => "<p>. …</p>\n",
        ];

        yield 'escaped dash and ellipsis characters that leave nothing to convert' => [
            'input'   => '\\-- \\... \\. . .',
            'output'  => "<p>-- ... . . .</p>\n",
        ];

        yield 'extra periods and hyphens around unescaped ellipses and dashes' => [
            'input'   => '..... . . . . a----b',
            'output'  => "<p>….… . . a––b</p>\n",
        ];

        yield 'apostrophe right after a link is not an opening quote' => [
            'input'   => "[Foo](/u)'s friends' house",
            'output'  => "<p><a href=\"/u\">Foo</a>’s friends’ house</p>\n",
        ];

        yield 'apostrophe right after a closing bracket is not an opening quote' => [
            'input'   => "[a]'s b'",
            'output'  => "<p>[a]’s b’</p>\n",
        ];

        yield 'apostrophe right after a closing parenthesis is not an opening quote' => [
            'input'   => "The API (REST)'s clients' keys",
            'output'  => "<p>The API (REST)’s clients’ keys</p>\n",
        ];

        yield 'single quote right after a closing parenthesis never opens a quotation' => [
            'input'   => "(a)'b'",
            'output'  => "<p>(a)’b’</p>\n",
        ];

        yield 'double quotes right after a closing parenthesis are still curly' => [
            'input'   => '(a)"b" c',
            'output'  => "<p>(a)“b” c</p>\n",
        ];

        yield 'double quote between an opening parenthesis and emphasis opens a quotation' => [
            'input'   => 'The film ("*Metropolis*")',
            'output'  => "<p>The film (“<em>Metropolis</em>”)</p>\n",
        ];

        yield 'double quote between an opening bracket and other punctuation opens a quotation' => [
            'input'   => 'He agreed ["..."]',
            'output'  => "<p>He agreed [“…”]</p>\n",
        ];

        yield 'single quote between an opening parenthesis and emphasis opens a quotation' => [
            'input'   => "The film ('*Metropolis*')",
            'output'  => "<p>The film (‘<em>Metropolis</em>’)</p>\n",
        ];

        yield 'quote between an opening bracket and a space does not open a quotation' => [
            'input'   => '(" a")',
            'output'  => "<p>(” a”)</p>\n",
        ];
    }

    public function testDoubleQuoteAfterClosingBracketUsesCustomQuoteCharacters(): void
    {
        $environment = new Environment(['smartpunct' => ['double_quote_opener' => '„', 'double_quote_closer' => '“']]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new SmartPunctExtension());

        $html = (new MarkdownConverter($environment))->convert('(a)"b" and [c](/u)"d"')->getContent();

        $this->assertSame("<p>(a)„b“ and <a href=\"/u\">c</a>„d“</p>\n", $html);
    }

    public function testUnpairedDoubleQuotesUseCustomQuoteCharacters(): void
    {
        $environment = new Environment(['smartpunct' => ['double_quote_opener' => '«', 'double_quote_closer' => '»', 'single_quote_opener' => '‹', 'single_quote_closer' => '›']]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new SmartPunctExtension());

        $html = (new MarkdownConverter($environment))->convert("\"It's the first paragraph.\n\n\"And 'the' last.\" *a*\"")->getContent();

        $this->assertSame("<p>«It’s the first paragraph.</p>\n<p>«And ‹the› last.» <em>a</em>»</p>\n", $html);
    }

    /**
     * @dataProvider provideSingleQuotesNextToLetters
     */
    #[DataProvider('provideSingleQuotesNextToLetters')]
    public function testSingleQuotesNextToLettersWithCustomQuoteCharacters(string $markdown, string $expected): void
    {
        $environment = new Environment(['smartpunct' => ['single_quote_opener' => '‹', 'single_quote_closer' => '›']]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new SmartPunctExtension());

        $html = (new MarkdownConverter($environment))->convert($markdown)->getContent();

        $this->assertSame('<p>' . $expected . "</p>\n", $html);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideSingleQuotesNextToLetters(): iterable
    {
        yield 'apostrophe in a quotation' => ["'I can't believe it,' he said.", '‹I can’t believe it,› he said.'];
        yield 'several apostrophes' => ["'We'll use Jane's boat,' Jenna said.", '‹We’ll use Jane’s boat,› Jenna said.'];
        yield 'apostrophe in emphasis' => ["'I *can't* go,' he said.", '‹I <em>can’t</em> go,› he said.'];
        yield 'apostrophe before a non-ASCII letter' => ["'L'été' est beau", '‹L’été› est beau'];
        yield 'apostrophe after a digit' => ["the '60's' music", 'the ‹60’s› music'];
        yield 'apostrophe after a combining mark' => ["'cafe\u{0301}'s taste'", "‹cafe\u{0301}’s taste›"];
        yield 'apostrophes in nested quotations' => ["'I can't say 'it's' now'", '‹I can’t say ‹it’s› now›'];
        yield 'quotation after the apostrophe' => ["'I can't say 'foo' now'", '‹I can’t say ‹foo› now›'];
        yield 'apostrophe in each of two quotations' => ["'don't' 'won't'", '‹don’t› ‹won’t›'];
        yield 'letter after the closing quote' => ["The 'A's and 'B's here", 'The ‹A›s and ‹B›s here'];

        // Known limitation: nothing reliably tells the possessive apart from a closing quote
        yield 'possessive after a quotation followed by a letter' => ["two 'A's in his parents' school", 'two ‹A’s in his parents› school'];

        yield 'closing quote in another paragraph' => ["'I can't\n\nthe dogs' bone", '‹I can›t</p>' . "\n" . '<p>the dogs’ bone'];
        yield 'closing quote before a Korean particle' => ["그는 '사과'를 먹었다.", '그는 ‹사과›를 먹었다.'];
        yield 'closing quote between a Latin and a Korean letter' => ["'I can't'라고", '‹I can’t›라고'];
        yield 'closing quote between Chinese characters' => ["他说，'你好'然后走了", '他说，‹你好›然后走了'];
    }

    public function testStraightQuotesCanBeConfigured(): void
    {
        $environment = new Environment(['smartpunct' => ['double_quote_opener' => '„', 'double_quote_closer' => '"', 'single_quote_opener' => "'", 'single_quote_closer' => "'"]]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new SmartPunctExtension());

        $html = (new MarkdownConverter($environment))->convert("\"It's 'a' *b*\" \"c")->getContent();

        $this->assertSame("<p>„It’s 'a' <em>b</em>&quot; „c</p>\n", $html);
    }
}
