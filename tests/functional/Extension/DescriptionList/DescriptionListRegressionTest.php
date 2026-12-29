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

namespace League\CommonMark\Tests\Functional\Extension\DescriptionList;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\DefaultAttributes\DefaultAttributesExtension;
use League\CommonMark\Extension\DescriptionList\DescriptionListExtension;
use League\CommonMark\Extension\DescriptionList\Node\Description;
use League\CommonMark\Extension\DescriptionList\Node\DescriptionList;
use League\CommonMark\Extension\DescriptionList\Node\DescriptionTerm;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\MarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DescriptionListRegressionTest extends TestCase
{
    /**
     * @see https://github.com/thephpleague/commonmark/issues/692
     */
    public function testIssue692Regression(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());

        $converter = new MarkdownConverter($environment);

        $input = <<<MD
[Lorem ipsum dolor sit amet][foo], consectetur adipiscing elit. Cras vitae
fringilla nulla. Etiam ac lectus scelerisque justo laoreet cursus. Mauris ut
dictum urna. Integer sit amet nibh aliquam, aliquet orci ut, condimentum diam.
Vestibulum varius purus at pulvinar feugiat. Donec facilisis mauris non sapien
ullamcorper semper. Nunc quis sapien eu metus tempor elementum a at mi. Fusce
at nisi et lectus lobortis rutrum.

[foo]: https://example.com
MD;

        $expected = <<<HTML
<p><a href="https://example.com">Lorem ipsum dolor sit amet</a>, consectetur adipiscing elit. Cras vitae
fringilla nulla. Etiam ac lectus scelerisque justo laoreet cursus. Mauris ut
dictum urna. Integer sit amet nibh aliquam, aliquet orci ut, condimentum diam.
Vestibulum varius purus at pulvinar feugiat. Donec facilisis mauris non sapien
ullamcorper semper. Nunc quis sapien eu metus tempor elementum a at mi. Fusce
at nisi et lectus lobortis rutrum.</p>

HTML;

        $this->assertSame($expected, $converter->convert($input)->getContent());
    }

    public function testDescriptionWithBlankLineBetweenBlocksIsLoose(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());

        $converter = new MarkdownConverter($environment);

        $input = <<<MD
Term
:   First paragraph.

    Second paragraph.
:   Another description.
MD;

        $expected = <<<HTML
<dl>
<dt>Term</dt>
<dd><p>First paragraph.</p>
<p>Second paragraph.</p></dd>
<dd>Another description.</dd>
</dl>

HTML;

        $this->assertSame($expected, $converter->convert($input)->getContent());
    }

    /**
     * @dataProvider provideNestedDescriptions
     */
    #[DataProvider('provideNestedDescriptions')]
    public function testNestedDescriptionContainsIndentedBlocks(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, $converter->convert($input)->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideNestedDescriptions(): iterable
    {
        yield 'block quote' => [
            <<<MD
> Term
> :   First paragraph.
>
>     Second paragraph.
>
>     - list item
MD,
            <<<HTML
<blockquote>
<dl>
<dt>Term</dt>
<dd><p>First paragraph.</p>
<p>Second paragraph.</p>
<ul>
<li>list item</li>
</ul></dd>
</dl>
</blockquote>

HTML,
        ];

        yield 'list item' => [
            <<<MD
1.  Term
    :   First paragraph.

        Second paragraph.
    :   Another description.

        Its second paragraph.
MD,
            <<<HTML
<ol>
<li>
<dl>
<dt>Term</dt>
<dd><p>First paragraph.</p>
<p>Second paragraph.</p></dd>
<dd><p>Another description.</p>
<p>Its second paragraph.</p></dd>
</dl>
</li>
</ol>

HTML,
        ];

        yield 'list item, blank line before the description' => [
            <<<MD
1.  Term

    :   First paragraph.

        Second paragraph.
MD,
            <<<HTML
<ol>
<li>
<dl>
<dt>Term</dt>
<dd><p>First paragraph.</p>
<p>Second paragraph.</p></dd>
</dl>
</li>
</ol>

HTML,
        ];

        yield 'another description' => [
            <<<MD
Term
:   Nested term
    :   First paragraph.

        Second paragraph.
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><dl>
<dt>Nested term</dt>
<dd><p>First paragraph.</p>
<p>Second paragraph.</p></dd>
</dl></dd>
</dl>

HTML,
        ];
    }

    /**
     * @dataProvider provideNestedDescriptionLists
     */
    #[DataProvider('provideNestedDescriptionLists')]
    public function testOnlyABlankLineOutsideANestedDescriptionListMakesItsContainerLoose(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());

        $this->assertSame($expected, (new MarkdownConverter($environment))->convert($input)->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideNestedDescriptionLists(): iterable
    {
        $nested = "<dl>\n<dt>U</dt>\n<dd>d</dd>\n</dl>\n";

        yield 'blank line between list items' => ["- U\n  : d\n\n- b\n", \sprintf("<ul>\n<li>\n%s</li>\n<li>\n<p>b</p>\n</li>\n</ul>\n", $nested)];
        yield 'no blank line between list items' => ["- U\n  : d\n- b\n", \sprintf("<ul>\n<li>\n%s</li>\n<li>b</li>\n</ul>\n", $nested)];
        yield 'blank line after the last list item' => ["- b\n- U\n  : d\n\n", \sprintf("<ul>\n<li>b</li>\n<li>\n%s</li>\n</ul>\n", $nested)];
        yield 'blank line between blocks of a list item' => ["- U\n  : d\n\n  p\n", \sprintf("<ul>\n<li>\n%s<p>p</p>\n</li>\n</ul>\n", $nested)];
        yield 'blank line between blocks of a description' => ["T\n: U\n  : d\n\n  p\n", \sprintf("<dl>\n<dt>T</dt>\n<dd>%s<p>p</p></dd>\n</dl>\n", $nested)];
        yield 'no blank line between blocks of a description' => ["T\n: U\n  : d\n  # h\n", \sprintf("<dl>\n<dt>T</dt>\n<dd>%s<h1>h</h1></dd>\n</dl>\n", $nested)];
        yield 'list ending in a description list' => ["T\n: - U\n    : d\n\n  p\n", \sprintf("<dl>\n<dt>T</dt>\n<dd><ul>\n<li>\n%s</li>\n</ul>\n<p>p</p></dd>\n</dl>\n", $nested)];

        $merged = "<dl>\n<dt>U</dt>\n<dd>d</dd>\n<dt>V</dt>\n<dd>e</dd>\n</dl>\n";

        yield 'blank line inside a description list in a list item' => ["- a\n- U\n  : d\n\n  V\n  : e\n", \sprintf("<ul>\n<li>a</li>\n<li>\n%s</li>\n</ul>\n", $merged)];
        yield 'blank lines inside and after a description list in a list item' => ["- U\n  : d\n\n  V\n  : e\n\n- b\n", \sprintf("<ul>\n<li>\n%s</li>\n<li>\n<p>b</p>\n</li>\n</ul>\n", $merged)];
        yield 'blank line inside a description list in a description' => ["T\n: p\n  # h\n  U\n  : d\n\n  V\n  : e\n", \sprintf("<dl>\n<dt>T</dt>\n<dd>p\n<h1>h</h1>\n%s</dd>\n</dl>\n", \rtrim($merged))];

        $list = "<ul>\n<li>a</li>\n<li>\n<ul>\n<li>\n" . $nested . "</li>\n</ul>\n<dl>\n<dd>e</dd>\n%s</dl>\n</li>\n</ul>\n";

        yield 'blank line between descriptions without a term in a list item' => ["- a\n- - U\n    : d\n  : e\n\n  : f\n", \sprintf($list, "<dd><p>f</p></dd>\n")];
        yield 'blank line between a description without a term and a term in a list item' => ["- a\n- - U\n    : d\n  : e\n\n  V\n  : f\n", \sprintf($list, "<dt>V</dt>\n<dd>f</dd>\n")];
        yield 'blank line between descriptions without a term in a description' => ["T\n: # h\n  p\n  - U\n    : d\n  : e\n\n  : f\n", \sprintf("<dl>\n<dt>T</dt>\n<dd><h1>h</h1>\np\n<ul>\n<li>\n%s</li>\n</ul>\n<dl>\n<dd>e</dd>\n<dd><p>f</p></dd>\n</dl></dd>\n</dl>\n", $nested)];
        yield 'blank line after a description without a term' => ["- a\n- - U\n    : d\n  : e\n\n  p\n", \sprintf("<ul>\n<li>\n<p>a</p>\n</li>\n<li>\n<ul>\n<li>\n%s</li>\n</ul>\n<dl>\n<dd>e</dd>\n</dl>\n<p>p</p>\n</li>\n</ul>\n", $nested)];
        yield 'blank line between a term and its description in a list item' => ["- a\n- V\n\n  : e\n", "<ul>\n<li>\n<p>a</p>\n</li>\n<li>\n<dl>\n<dt>V</dt>\n<dd><p>e</p></dd>\n</dl>\n</li>\n</ul>\n"];
        yield 'blank line between a term and its description in a description' => ["T\n: p\n  # h\n  V\n\n  : e\n", "<dl>\n<dt>T</dt>\n<dd><p>p</p>\n<h1>h</h1>\n<dl>\n<dt>V</dt>\n<dd><p>e</p></dd>\n</dl></dd>\n</dl>\n"];
    }

    /**
     * @dataProvider provideAdditionalDescriptions
     */
    #[DataProvider('provideAdditionalDescriptions')]
    public function testAdditionalDescriptionAfterOtherBlocks(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, $converter->convert($input)->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideAdditionalDescriptions(): iterable
    {
        yield 'list' => [
            <<<MD
Term
:   First

    - item
:   Second
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><p>First</p>
<ul>
<li>item</li>
</ul></dd>
<dd>Second</dd>
</dl>

HTML,
        ];

        yield 'list, blank line before the first description' => [
            <<<MD
Term

:   First

    - item
:   Second
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><p>First</p>
<ul>
<li>item</li>
</ul></dd>
<dd>Second</dd>
</dl>

HTML,
        ];

        yield 'block quote' => [
            <<<MD
Term
:   First

    > quote
:   Second
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><p>First</p>
<blockquote>
<p>quote</p>
</blockquote></dd>
<dd>Second</dd>
</dl>

HTML,
        ];

        yield 'heading' => [
            <<<MD
Term
:   # Heading
:   Second
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><h1>Heading</h1></dd>
<dd>Second</dd>
</dl>

HTML,
        ];

        yield 'fenced code' => [
            <<<MD
Term
:   ```
    code
    ```
:   Second
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><pre><code>code
</code></pre></dd>
<dd>Second</dd>
</dl>

HTML,
        ];

        yield 'fenced code, then a blank line' => [
            <<<MD
Term
:   ```
    code
    ```

:   Second
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><pre><code>code
</code></pre></dd>
<dd><p>Second</p></dd>
</dl>

HTML,
        ];

        yield 'nothing' => [
            <<<MD
Term
: 
:   Second
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd></dd>
<dd>Second</dd>
</dl>

HTML,
        ];

        yield 'nested description list' => [
            <<<MD
Term
:   Nested
    :   - item
    :   Second nested
:   Second
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><dl>
<dt>Nested</dt>
<dd><ul>
<li>item</li>
</ul></dd>
<dd>Second nested</dd>
</dl></dd>
<dd>Second</dd>
</dl>

HTML,
        ];
    }

    /**
     * @dataProvider provideBlockQuotesInDescriptions
     */
    #[DataProvider('provideBlockQuotesInDescriptions')]
    public function testBlockQuoteInTightDescriptionKeepsItsParagraphs(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());

        $this->assertSame($expected, (new MarkdownConverter($environment))->convert($input)->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideBlockQuotesInDescriptions(): iterable
    {
        yield 'one paragraph' => [
            "Term\n:   > quote\n",
            "<dl>\n<dt>Term</dt>\n<dd><blockquote>\n<p>quote</p>\n</blockquote></dd>\n</dl>\n",
        ];

        yield 'two paragraphs' => [
            "Term\n:   > one\n    >\n    > two\n",
            "<dl>\n<dt>Term</dt>\n<dd><blockquote>\n<p>one</p>\n<p>two</p>\n</blockquote></dd>\n</dl>\n",
        ];

        yield 'after the text of the description' => [
            "Term\n:   text\n    > quote\n",
            "<dl>\n<dt>Term</dt>\n<dd>text\n<blockquote>\n<p>quote</p>\n</blockquote></dd>\n</dl>\n",
        ];

        yield 'description inside a tight list' => [
            "- Term\n  :   > quote\n",
            "<ul>\n<li>\n<dl>\n<dt>Term</dt>\n<dd><blockquote>\n<p>quote</p>\n</blockquote></dd>\n</dl>\n</li>\n</ul>\n",
        ];
    }

    /**
     * @dataProvider provideAttributes
     */
    #[DataProvider('provideAttributes')]
    public function testAttributesAreRendered(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());
        $environment->addExtension(new AttributesExtension());

        $this->assertSame($expected, (new MarkdownConverter($environment))->convert($input)->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideAttributes(): iterable
    {
        yield 'tight' => [
            "{.x}\nTerm {.y}\n: desc {.z}\n",
            "<dl class=\"x\">\n<dt class=\"y\">Term</dt>\n<dd class=\"z\">desc</dd>\n</dl>\n",
        ];

        yield 'loose' => [
            "{.x}\nTerm {.y}\n\n: desc {.z}\n",
            "<dl class=\"x\">\n<dt class=\"y\">Term</dt>\n<dd><p class=\"z\">desc</p></dd>\n</dl>\n",
        ];

        yield 'several terms and descriptions' => [
            "A {.a}\nB {.b}\n: one {.c}\n: two {.d}\n",
            "<dl>\n<dt class=\"a\">A</dt>\n<dt class=\"b\">B</dt>\n<dd class=\"c\">one</dd>\n<dd class=\"d\">two</dd>\n</dl>\n",
        ];

        yield 'heading in a tight description' => [
            "Term\n: # Heading {.h}\n",
            "<dl>\n<dt>Term</dt>\n<dd><h1 class=\"h\">Heading</h1></dd>\n</dl>\n",
        ];

        yield 'block quote in a tight description' => [
            "Term\n: > quote {.q}\n",
            "<dl>\n<dt>Term</dt>\n<dd><blockquote>\n<p class=\"q\">quote</p>\n</blockquote></dd>\n</dl>\n",
        ];
    }

    /**
     * @dataProvider provideTabsAfterColon
     */
    #[DataProvider('provideTabsAfterColon')]
    public function testTabAfterColonIsTheSameAsSpaces(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, $converter->convert($input)->getContent());
        $this->assertSame($expected, $converter->convert(\str_replace([":\t", "\t"], [':   ', '    '], $input))->getContent());
    }

    /**
     * @return iterable<string, array<string>>
     */
    public static function provideTabsAfterColon(): iterable
    {
        yield 'list' => [
            "Term\n:\t- a\n\t- b\n",
            "<dl>\n<dt>Term</dt>\n<dd><ul>\n<li>a</li>\n<li>b</li>\n</ul></dd>\n</dl>\n",
        ];

        yield 'indented code' => [
            "Term\n:\ta\n\n\t\tcode\n",
            "<dl>\n<dt>Term</dt>\n<dd><p>a</p>\n<pre><code>code\n</code></pre></dd>\n</dl>\n",
        ];

        yield 'fenced code' => [
            "Term\n:\t```\n\tcode\n\t```\n",
            "<dl>\n<dt>Term</dt>\n<dd><pre><code>code\n</code></pre></dd>\n</dl>\n",
        ];
    }

    public function testDefaultAttributesAreRendered(): void
    {
        $environment = new Environment([
            'default_attributes' => [
                DescriptionList::class => ['class' => 'list'],
                DescriptionTerm::class => ['class' => 'term'],
                Description::class     => ['class' => 'description'],
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());
        $environment->addExtension(new DefaultAttributesExtension());

        $this->assertSame(
            "<dl class=\"list\">\n<dt class=\"term\">Term</dt>\n<dd class=\"description\">desc</dd>\n</dl>\n",
            (new MarkdownConverter($environment))->convert("Term\n: desc\n")->getContent()
        );
    }

    public function testBlankLineAfterFootnoteMakesNextDescriptionLoose(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());
        $environment->addExtension(new FootnoteExtension());

        $html = (new MarkdownConverter($environment))->convert("x[^1]\n\nT\n: a\n\n  [^1]: n\n\n: c\n")->getContent();

        $this->assertStringContainsString("<dd><p>a</p></dd>\n<dd><p>c</p></dd>", $html);
    }
}
