<?php

declare(strict_types=1);

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com> and uAfrica.com (http://uafrica.com)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace League\CommonMark\Tests\Functional\Extension\Footnote;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\DescriptionList\DescriptionListExtension;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\Footnote\Node\Footnote;
use League\CommonMark\Extension\SmartPunct\SmartPunctExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Query;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;
use League\CommonMark\Parser\MarkdownParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FootnoteExtensionTest extends TestCase
{
    /**
     * @dataProvider dataForIntegrationTest
     *
     * @param array<string, mixed> $config
     */
    #[DataProvider('dataForIntegrationTest')]
    public function testFootnote(string $string, string $expected, array $config = []): void
    {
        $environment = new Environment(['footnote' => $config]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());

        $converter = new MarkdownConverter($environment);

        $html = \trim((string) $converter->convert($string));

        $this->assertSame($expected, $html);
    }

    /**
     * @return array<array<string>>
     */
    public static function dataForIntegrationTest(): array
    {
        return [
            [
                "Here[^note1]\n\n[^note1]: There",
                '<p>Here<sup id="fnref:note1"><a class="footnote-ref" href="#fn:note1" role="doc-noteref">1</a></sup></p>
<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="footnote" id="fn:note1"><p>There&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:note1" role="doc-backlink">↩</a></p></li></ol></div>',
            ],
            [
                "Here[^note1]\n\n[^note1]: There",
                '<p>Here<sup id="customfnref:note1"><a class="footnote-ref" href="#customfn:note1" role="doc-noteref">1</a></sup></p>
<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="footnote" id="customfn:note1"><p>There&nbsp;<a class="footnote-backref" rev="footnote" href="#customfnref:note1" role="doc-backlink">↩</a></p></li></ol></div>',
                ['ref_id_prefix' => 'customfnref:', 'footnote_id_prefix' => 'customfn:'],
            ],
            [
                // The configured prefixes are emitted verbatim in the ids, so the links must use them verbatim too
                "Here[^note1]\n\n[^note1]: There",
                '<p>Here<sup id="Fnref:note1"><a class="footnote-ref" href="#Fn:note1" role="doc-noteref">1</a></sup></p>
<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="footnote" id="Fn:note1"><p>There&nbsp;<a class="footnote-backref" rev="footnote" href="#Fnref:note1" role="doc-backlink">↩</a></p></li></ol></div>',
                ['ref_id_prefix' => 'Fnref:', 'footnote_id_prefix' => 'Fn:'],
            ],
            [
                // Labels are still lowercased on both halves of each link
                "Here[^Note1]\n\n[^Note1]: There",
                '<p>Here<sup id="fnref:note1"><a class="footnote-ref" href="#fn:note1" role="doc-noteref">1</a></sup></p>
<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="footnote" id="fn:note1"><p>There&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:note1" role="doc-backlink">↩</a></p></li></ol></div>',
            ],
            [
                // Only the first definition of a label is used, and the others are removed
                "Here[^note1]\n\n[^note1]: First\n\n[^note1]: Second",
                '<p>Here<sup id="fnref:note1"><a class="footnote-ref" href="#fn:note1" role="doc-noteref">1</a></sup></p>
<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="footnote" id="fn:note1"><p>First&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:note1" role="doc-backlink">↩</a></p></li></ol></div>',
            ],
            [
                // Labels are not key paths, so one label being a prefix of another is harmless
                "[^a] and [^a.b]\n\n[^a]: note a\n\n[^a.b]: note ab",
                '<p><sup id="fnref:a"><a class="footnote-ref" href="#fn:a" role="doc-noteref">1</a></sup> and <sup id="fnref:a.b"><a class="footnote-ref" href="#fn:a.b" role="doc-noteref">2</a></sup></p>
<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="footnote" id="fn:a"><p>note a&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:a" role="doc-backlink">↩</a></p></li>
<li class="footnote" id="fn:a.b"><p>note ab&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:a.b" role="doc-backlink">↩</a></p></li></ol></div>',
            ],
            [
                // "." and "/" are interchangeable key path delimiters, so these must stay distinct
                "[^a.b] and [^a/b]\n\n[^a.b]: dot\n\n[^a/b]: slash",
                '<p><sup id="fnref:a.b"><a class="footnote-ref" href="#fn:a.b" role="doc-noteref">1</a></sup> and <sup id="fnref:a/b"><a class="footnote-ref" href="#fn:a/b" role="doc-noteref">2</a></sup></p>
<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="footnote" id="fn:a.b"><p>dot&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:a.b" role="doc-backlink">↩</a></p></li>
<li class="footnote" id="fn:a/b"><p>slash&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:a/b" role="doc-backlink">↩</a></p></li></ol></div>',
            ],
        ];
    }

    /**
     * @dataProvider dataForTestCodeSpansBindMoreTightlyThanFootnotes
     */
    #[DataProvider('dataForTestCodeSpansBindMoreTightlyThanFootnotes')]
    public function testCodeSpansBindMoreTightlyThanFootnotes(string $input, string $expectedParagraph, ?string $expectedNote = null): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());

        $html = (string) (new MarkdownConverter($environment))->convert($input);
        $html = (string) \preg_replace('/<sup.*?<\/sup>/', '(ref)', $html);

        $this->assertSame($expectedParagraph, \strtok($html, "\n"));
        if ($expectedNote === null) {
            $this->assertStringNotContainsString('class="footnotes"', $html);
        } else {
            $this->assertStringContainsString('<p>' . $expectedNote . '&nbsp;<a class="footnote-backref"', $html);
        }
    }

    public function testTransparentDelimitersAroundCodeSpansAndFootnotes(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());
        $environment->addExtension(new StrikethroughExtension());

        $html = (string) (new MarkdownConverter($environment))->convert('a**~~b^[c `~~]**` d] `~~**` e~~**f');
        $html = (string) \preg_replace('/<sup.*?<\/sup>/', '(ref)', $html);

        $this->assertStringStartsWith("<p>a<strong><del>b(ref) <code>~~**</code> e</del></strong>f</p>\n", $html);
    }

    public function testAutolinkedUrlAfterFootnoteInLinkText(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new FootnoteExtension());

        $html = (string) (new MarkdownConverter($environment))->convert('[a^[b `]` c] http://example.com/?d=e](/f)');
        $html = (string) \preg_replace('/<sup.*?<\/sup>/', '(ref)', $html);

        $this->assertStringStartsWith("<p><a href=\"/f\">a(ref) http://example.com/?d=e</a></p>\n", $html);
    }

    /**
     * @dataProvider dataForTestFootnoteAfterAutolinkedUrl
     */
    #[DataProvider('dataForTestFootnoteAfterAutolinkedUrl')]
    public function testFootnoteAfterAutolinkedUrl(string $string, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new FootnoteExtension());

        $html = (string) (new MarkdownConverter($environment))->convert($string . "\n\n[^1]: first\n\n[^2]: second");
        $html = (string) \preg_replace('/<sup.*?<\/sup>/', '(ref)', $html);

        $this->assertStringStartsWith($expected . "\n<div class=\"footnotes\"", $html);
        $this->assertStringContainsString('first', $html);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function dataForTestFootnoteAfterAutolinkedUrl(): iterable
    {
        yield 'path' => ['See http://a.b/c[^1]', '<p>See <a href="http://a.b/c">http://a.b/c</a>(ref)</p>'];
        yield 'query' => ['See http://a.b/?c=1[^1].', '<p>See <a href="http://a.b/?c=1">http://a.b/?c=1</a>(ref).</p>'];
        yield 'query with brackets' => ['See http://a.b/?c[]=1&d[e]=2[^1]', '<p>See <a href="http://a.b/?c[]=1&amp;d[e]=2">http://a.b/?c[]=1&amp;d[e]=2</a>(ref)</p>'];
        yield 'www' => ['www.a.b/?c=1[^1]', '<p><a href="http://www.a.b/?c=1">www.a.b/?c=1</a>(ref)</p>'];
        yield 'after non-ASCII text' => ['请看http://a.b/?c=1[^1]', '<p>请看<a href="http://a.b/?c=1">http://a.b/?c=1</a>(ref)</p>'];
        yield 'two footnotes' => ['http://a.b/?c=1[^1][^2]', '<p><a href="http://a.b/?c=1">http://a.b/?c=1</a>(ref)(ref)</p>'];
        yield 'two URLs' => ['http://a.b/?c=1[^1] http://a.b/?c=2[^2]', '<p><a href="http://a.b/?c=1">http://a.b/?c=1</a>(ref) <a href="http://a.b/?c=2">http://a.b/?c=2</a>(ref)</p>'];
        yield 'link text' => ['[see http://a.b/?c=1[^1]](/u)', '<p><a href="/u">see http://a.b/?c=1(ref)</a></p>'];
        yield 'link text, query with brackets' => ['[see http://a.b/?c[d]=1[^1]](/u)', '<p><a href="/u">see http://a.b/?c[d]=1(ref)</a></p>'];
        yield 'unmatched bracket' => ['[see http://a.b/?c=1[^1]', '<p>[see <a href="http://a.b/?c=1">http://a.b/?c=1</a>(ref)</p>'];
    }

    public function testApostropheAfterFootnote(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());
        $environment->addExtension(new SmartPunctExtension());

        $html = (string) (new MarkdownConverter($environment))->convert("a^[b `]` c]'s d' e");
        $html = (string) \preg_replace('/<sup.*?<\/sup>/', '(ref)', $html);

        $this->assertStringStartsWith("<p>a(ref)’s d’ e</p>\n", $html);
    }

    public function testScannedBracketsAreNotReusedInLaterParagraphs(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());

        $html = (string) (new MarkdownConverter($environment))->convert("^[a <b title=\"]\">x] y\n\n^[a <b> `c] d` e] f");
        $html = (string) \preg_replace('/<sup.*?<\/sup>/', '(ref)', $html);

        $this->assertStringStartsWith("<p>(ref) y</p>\n<p>(ref) f</p>\n", $html);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2?: string}>
     */
    public static function dataForTestCodeSpansBindMoreTightlyThanFootnotes(): iterable
    {
        yield 'reference closes inside code' => ["[^`x] <b> `\n\n[^`x]: note", '<p>[^<code>x] &lt;b&gt; </code></p>'];
        yield 'multibyte reference closes inside code' => ["é[^é`é] <b> `\n\n[^é`é]: note", '<p>é[^é<code>é] &lt;b&gt; </code></p>'];
        yield 'later code span in reference holds the bracket' => ["[^`a`b``c] <b> ``\n\n[^`a`b``c]: note", '<p>[^<code>a</code>b<code>c] &lt;b&gt; </code></p>'];
        yield 'reference containing a whole code span' => ["a[^`b`] c\n\n[^`b`]: note", '<p>a(ref) c</p>', 'note'];
        yield 'code span in a reference in a different letter case' => ["a[^`B`] c\n\n[^`b`]: note", '<p>a(ref) c</p>', 'note'];
        yield 'reference closes inside code with a later bracket' => ["[^`x] <b> ` ]\n\n[^`x]: note", '<p>[^<code>x] &lt;b&gt; </code> ]</p>'];
        yield 'reference in a different letter case closes inside code' => ["[^`X] <b> `\n\n[^`x]: note", '<p>[^<code>X] &lt;b&gt; </code></p>'];
        yield 'reference with an unclosed backtick' => ["a[^`b] c\n\n[^`b]: note", '<p>a(ref) c</p>', 'note'];
        yield 'reference with an escaped backtick' => ["a[^\\`b] c`\n\n[^\\`b]: note", '<p>a(ref) c`</p>', 'note'];

        yield 'inline note closes inside code' => ['a^[b `c] <b> `', '<p>a^[b <code>c] &lt;b&gt; </code></p>'];
        yield 'inline note continues after code' => ['a^[b `c] <b> ` d] e', '<p>a(ref) e</p>', 'b `c] &lt;b&gt; ` d'];
        yield 'multibyte inline note continues after code' => ['é^[é `é] <b> ` é] é', '<p>é(ref) é</p>', 'é `é] &lt;b&gt; ` é'];
        yield 'opening bracket in code is not part of a pair' => ['a^[b `[` [c] d] e', '<p>a(ref) e</p>', 'b `[` [c] d'];
        yield 'unpaired bracket followed by code' => ['a^[b [c `d] <b>` e] f', '<p>a(ref) f</p>', 'b [c `d] &lt;b&gt;` e'];
        yield 'inline note with an unclosed backtick' => ['a^[b `c] d', '<p>a(ref) d</p>', 'b `c'];
        yield 'inline note with an escaped backtick' => ['a^[b \\`c] d`', '<p>a(ref) d`</p>', 'b \\`c'];
        yield 'backtick in an autolink' => ['a^[b <http://c/`d>] `e`', '<p>a(ref) <code>e</code></p>', 'b &lt;http://c/`d&gt;'];
        yield 'backtick in an email autolink' => ['a^[b <c`d@e.f>] `g`', '<p>a(ref) <code>g</code></p>', 'b &lt;c`d@e.f&gt;'];
        yield 'backtick in an HTML tag' => ['a^[b <i title="`">c</i>] `d`', '<p>a(ref) <code>d</code></p>', 'b &lt;i title=&quot;`&quot;&gt;c&lt;/i&gt;'];
        yield 'backtick in a link destination' => ['a^[b [c](/d`e) f] `g`', '<p>a(ref) <code>g</code></p>', 'b [c](/d`e) f'];
        yield 'backtick in a link title' => ['a^[b [c](/d "`") f] `g`', '<p>a(ref) <code>g</code></p>', 'b [c](/d &quot;`&quot;) f'];
        yield 'backtick in an autolink in a reference' => ["a[^<http://b/`c>] `d`\n\n[^<http://b/`c>]: note", '<p>a(ref) <code>d</code></p>', 'note'];
        yield 'closing bracket in an autolink in a reference' => ["a[^<http://b]c>] d\n\n[^<http://b]: note", '<p>a[^<a href="http://b%5Dc">http://b]c</a>] d</p>'];
        yield 'closing bracket in an autolink' => ['a^[b <http://c/]d> e] f', '<p>a(ref) f</p>', 'b &lt;http://c/]d&gt; e'];
        yield 'closing bracket in an HTML tag' => ['a^[b <i title="]">c</i>] d', '<p>a(ref) d</p>', 'b &lt;i title=&quot;]&quot;&gt;c&lt;/i&gt;'];
        yield 'code span after a backtick in an HTML tag' => ['a^[b <i title="`"> `] <b>` c', '<p>a^[b <i title="`"> <code>] &lt;b&gt;</code> c</p>'];
        yield 'backtick in an HTML tag before a later note' => ['^[ <i title="`"> [a], ^[b] `c`', '<p>(ref), (ref) <code>c</code></p>', 'b'];
        yield 'code span that an earlier note was scanned past' => ['^[[] [a](/b``)^[c ``[d] <b>`` e', '<p>(ref) <a href="/b%60%60">a</a>^[c <code>[d] &lt;b&gt;</code> e</p>', '['];

        yield 'bracket pair in a note that an earlier note was scanned past' => ['a^[b [c](`d) e `^[f [g] h] i` j', '<p>a(ref)(<code>d) e </code>(ref) i` j</p>', 'f [g] h'];
        yield 'inline note after an escaped one' => ['\\^[a ^[b] c', '<p>^[a (ref) c</p>', 'b'];
        yield 'inline note after one inside code' => ['`^[a` ^[b] c', '<p><code>^[a</code> (ref) c</p>', 'b'];
    }

    public function testCodeSpanAfterVeryLongReferenceLabel(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());

        $limit = \ini_set('pcre.backtrack_limit', '10000');
        try {
            $html = (string) (new MarkdownConverter($environment))->convert('[^' . \str_repeat('\\a', 20000) . '`x] <b> `');
        } finally {
            \ini_set('pcre.backtrack_limit', (string) $limit);
        }

        $this->assertStringNotContainsString('<b>', $html);
    }

    /**
     * @dataProvider dataProviderForTestFootnotesWithCustomOptions
     */
    #[DataProvider('dataProviderForTestFootnotesWithCustomOptions')]
    public function testFootnotesWithCustomOptions(string $input, string $expected): void
    {
        $environment = new Environment([
            'footnote' => [
                'backref_class'           => 'custom-backref',
                // Ensure multiple characters are allowed (including multibyte) and special HTML characters are escaped.
                'backref_symbol'          => '↩ 🦄️ <3 You',
                'container_add_hr'        => false,
                'container_class'         => 'custom-notes',
                'enable_inline_footnotes' => false,
                'ref_class'               => 'custom-ref',
                'ref_id_prefix'           => 'fnref:',
                'footnote_class'          => 'custom-footnote',
                'footnote_id_prefix'      => 'fn:',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public static function dataProviderForTestFootnotesWithCustomOptions(): \Generator
    {
        yield ["Here[^note1]\n\n[^note1]: There", '<p>Here<sup id="fnref:note1"><a class="custom-ref" href="#fn:note1" role="doc-noteref">1</a></sup></p>' . "\n" . '<div class="custom-notes" role="doc-endnotes"><ol><li class="custom-footnote" id="fn:note1"><p>There&nbsp;<a class="custom-backref" rev="footnote" href="#fnref:note1" role="doc-backlink">↩ 🦄️ &lt;3 You</a></p></li></ol></div>'];
        yield ["_Here_[^note1]\n\n[^note1]: **There**", '<p><em>Here</em><sup id="fnref:note1"><a class="custom-ref" href="#fn:note1" role="doc-noteref">1</a></sup></p>' . "\n" . '<div class="custom-notes" role="doc-endnotes"><ol><li class="custom-footnote" id="fn:note1"><p><strong>There</strong>&nbsp;<a class="custom-backref" rev="footnote" href="#fnref:note1" role="doc-backlink">↩ 🦄️ &lt;3 You</a></p></li></ol></div>'];
        yield ['Disabled inline notes^[note1]', '<p>Disabled inline notes^[note1]</p>'];
    }

    public function testFootnotesWithEmptySymbol(): void
    {
        $environment = new Environment([
            'footnote' => [
                'backref_symbol' => '',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());

        $converter = new MarkdownConverter($environment);

        $input    = "Here[^note1]\n\n[^note1]: There";
        $expected = '<p>Here<sup id="fnref:note1"><a class="footnote-ref" href="#fn:note1" role="doc-noteref">1</a></sup></p>' . "\n" . '<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="footnote" id="fn:note1"><p>There&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:note1" role="doc-backlink"></a></p></li></ol></div>';

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public function testRepeatedCaseVariantReferencesGetDistinctSuffixes(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());

        $converter = new MarkdownConverter($environment);

        $html = (string) $converter->convert("A[^A] B[^A] C[^a] D[^a]\n\n[^A]: Upper\n\n[^a]: Lower");

        $this->assertSame(1, \substr_count($html, 'id="fnref:a__2"'));
        $this->assertSame(1, \substr_count($html, 'id="fnref:a__3"'));
    }

    /**
     * @dataProvider provideListsWithFootnotes
     */
    #[DataProvider('provideListsWithFootnotes')]
    public function testBlankLineAfterFootnoteMakesListLoose(string $input, string $expectedList): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());
        $environment->addExtension(new FootnoteExtension());

        $this->assertSame($expectedList, (string) (new MarkdownConverter($environment))->convert($input));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideListsWithFootnotes(): iterable
    {
        yield 'blank line before the next item' => ["- a\n- [^1]: n\n\n- b\n", "<ul>\n<li>\n<p>a</p>\n</li>\n<li></li>\n<li>\n<p>b</p>\n</li>\n</ul>\n"];
        yield 'blank line before the next block of the item' => ["- [^1]: n\n\n  b\n", "<ul>\n<li>\n<p>b</p>\n</li>\n</ul>\n"];
        yield 'blank line after an empty footnote' => ["- [^1]:\n\n- b\n", "<ul>\n<li></li>\n<li>\n<p>b</p>\n</li>\n</ul>\n"];
        yield 'blank line after a footnote ending with a list' => ["- [^1]: n\n\n      - x\n\n- b\n", "<ul>\n<li></li>\n<li>\n<p>b</p>\n</li>\n</ul>\n"];
        yield 'blank line after a footnote in a footnote' => ["- [^1]: [^2]: m\n\n- b\n", "<ul>\n<li></li>\n<li>\n<p>b</p>\n</li>\n</ul>\n"];
        yield 'blank line after a footnote in a nested list' => ["- a\n  - [^1]: n\n\n- c\n", "<ul>\n<li>\n<p>a</p>\n<ul>\n<li></li>\n</ul>\n</li>\n<li>\n<p>c</p>\n</li>\n</ul>\n"];
        yield 'blank line before the next block of a description' => ["T\n: [^1]: n\n\n  b\n", "<dl>\n<dt>T</dt>\n<dd><p>b</p></dd>\n</dl>\n"];
        yield 'no blank line' => ["- a\n- [^1]: n\n- b\n", "<ul>\n<li>a</li>\n<li></li>\n<li>b</li>\n</ul>\n"];
        yield 'no blank line after a lazy continuation line' => ["- [^1]: n\nlazy\n- b\n", "<ul>\n<li></li>\n<li>b</li>\n</ul>\n"];
        yield 'blank line inside the footnote only' => ["- [^1]: n\n\n      m\n- b\n", "<ul>\n<li></li>\n<li>b</li>\n</ul>\n"];
        yield 'blank line after the last item' => ["- a\n- [^1]: n\n\n", "<ul>\n<li>a</li>\n<li></li>\n</ul>\n"];
    }

    /**
     * @dataProvider provideFootnoteLineRanges
     */
    #[DataProvider('provideFootnoteLineRanges')]
    public function testFootnoteLineRange(string $definition, int $expectedEndLine): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());

        $document = (new MarkdownParser($environment))->parse("Here[^1]\n\n" . $definition);
        $footnote = (new Query())->where(Query::type(Footnote::class))->findOne($document);

        $this->assertInstanceOf(Footnote::class, $footnote);
        $this->assertSame(3, $footnote->getStartLine());
        $this->assertSame($expectedEndLine, $footnote->getEndLine());
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function provideFootnoteLineRanges(): iterable
    {
        yield 'one line' => ['[^1]: a', 3];
        yield 'trailing blank lines' => ["[^1]: a\n\n\n", 3];
        yield 'followed by another block' => ["[^1]: a\n\n# b\n", 3];
        yield 'several paragraphs' => ["[^1]: a\n\n    b\n    c\n\n", 6];
        yield 'nested blocks' => ["[^1]: a\n\n    > - b\n    > - c\n\nd\n", 6];
        yield 'empty' => ["[^1]:\n\nb\n", 3];
    }

    public function testImageWithBracketInAttributesIsNotTakenForFootnote(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AttributesExtension());
        $environment->addExtension(new FootnoteExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame('<p><img src="/img.png" alt="^" /></p>', \trim((string) $converter->convert('![^{title="]"}](/img.png)')));
    }

    public function testOtherParsersCanHandleImagesFirst(): void
    {
        $parser = new class implements InlineParserInterface {
            public function getMatchDefinition(): InlineParserMatch
            {
                return InlineParserMatch::regex('!\[([^\]]*)\]\((\S+) =\d+x\d+\)');
            }

            public function parse(InlineParserContext $inlineContext): bool
            {
                [$alt, $url] = $inlineContext->getSubMatches();
                $inlineContext->getCursor()->advanceBy($inlineContext->getFullMatchLength());
                $inlineContext->getContainer()->appendChild(new Image($url, $alt));

                return true;
            }
        };

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FootnoteExtension());
        $environment->addInlineParser($parser, 20);

        $converter = new MarkdownConverter($environment);

        $this->assertSame('<p><img src="/img.png" alt="^_^" /></p>', \trim((string) $converter->convert('![^_^](/img.png =10x20)')));
    }

    /**
     * @dataProvider provideAttributesNextToFootnoteDefinitions
     */
    #[DataProvider('provideAttributesNextToFootnoteDefinitions')]
    public function testAttributesNextToFootnoteDefinitionsAreNotAppliedToOtherBlocks(string $markdown, string $expected): void
    {
        foreach ([[new AttributesExtension(), new FootnoteExtension()], [new FootnoteExtension(), new AttributesExtension()]] as $extensions) {
            $environment = new Environment();
            $environment->addExtension(new CommonMarkCoreExtension());
            foreach ($extensions as $extension) {
                $environment->addExtension($extension);
            }

            $this->assertSame($expected, (string) (new MarkdownConverter($environment))->convert($markdown));
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideAttributesNextToFootnoteDefinitions(): iterable
    {
        $body = "<p>Text<sup id=\"fnref:1\"><a class=\"footnote-ref\" href=\"#fn:1\" role=\"doc-noteref\">1</a></sup></p>\n";
        $note = '<div class="footnotes" role="doc-endnotes"><hr /><ol><li class="%sfootnote" id="fn:1"><p%s>Note&nbsp;<a class="footnote-backref" rev="footnote" href="#fnref:1" role="doc-backlink">↩</a></p></li></ol></div>' . "\n";

        yield 'below the definition' => ["Text[^1]\n\n[^1]: Note\n{.x}\n", $body . \sprintf($note, 'x ', '')];
        yield 'below the definition, at the start of the document' => ["[^1]: Note\n{.x}\n\nText[^1]\n", $body . \sprintf($note, 'x ', '')];
        yield 'above the definition' => ["Text[^1]\n\n{.x}\n[^1]: Note\n", $body . \sprintf($note, 'x ', '')];
        yield 'on the line of the definition' => ["Text[^1]\n\n[^1]: Note {.x}\n", $body . \sprintf($note, '', ' class="x"')];
        yield 'inside the note' => ["Text[^1]\n\n[^1]: Note\n    {.x}\n", $body . \sprintf($note, '', ' class="x"')];
        yield 'below an unused definition' => ["Text\n\n[^1]: Note\n{.x}\n", "<p>Text</p>\n"];
        yield 'above an unused definition' => ["{.x}\n[^1]: Note\n\nText\n", "<p>Text</p>\n"];
    }

    public function testAttributesOfRepeatedReferencesAndInlineFootnotesAreKept(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AttributesExtension());
        $environment->addExtension(new FootnoteExtension());

        $converter = new MarkdownConverter($environment);
        $html      = (string) $converter->convert("a[^1]{.x} b[^1]{.y} c^[inline]{.z}\n\n[^1]: Note");

        $this->assertStringContainsString('<sup id="fnref:1"><a class="x footnote-ref"', $html);
        $this->assertStringContainsString('<sup id="fnref:1__2"><a class="y footnote-ref"', $html);
        $this->assertStringContainsString('<sup id="fnref:inline"><a class="z footnote-ref"', $html);
    }
}
