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
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\DescriptionList\DescriptionListExtension;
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
     * @dataProvider provideBlocksAfterNestedDescriptionLists
     */
    #[DataProvider('provideBlocksAfterNestedDescriptionLists')]
    public function testBlankLineAfterNestedDescriptionList(string $input, string $expected): void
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
    public static function provideBlocksAfterNestedDescriptionLists(): iterable
    {
        yield 'paragraph in a description' => [
            <<<MD
Term
:   Nested
    :   Text

    After
MD,
            <<<HTML
<dl>
<dt>Term</dt>
<dd><dl>
<dt>Nested</dt>
<dd>Text</dd>
</dl>
<p>After</p></dd>
</dl>

HTML,
        ];

        yield 'paragraph in a list item' => [
            <<<MD
- Nested
  : Text

  After
MD,
            <<<HTML
<ul>
<li>
<dl>
<dt>Nested</dt>
<dd>Text</dd>
</dl>
<p>After</p>
</li>
</ul>

HTML,
        ];

        yield 'next list item' => [
            <<<MD
- Nested
  : Text

- After
MD,
            <<<HTML
<ul>
<li>
<dl>
<dt>Nested</dt>
<dd>Text</dd>
</dl>
</li>
<li>
<p>After</p>
</li>
</ul>

HTML,
        ];

        yield 'next list item, no blank line' => [
            <<<MD
- Nested
  : Text
- After
MD,
            <<<HTML
<ul>
<li>
<dl>
<dt>Nested</dt>
<dd>Text</dd>
</dl>
</li>
<li>After</li>
</ul>

HTML,
        ];

        yield 'next list item, empty description' => [
            <<<MD
- Nested
  : 
- After
MD,
            <<<HTML
<ul>
<li>
<dl>
<dt>Nested</dt>
<dd></dd>
</dl>
</li>
<li>After</li>
</ul>

HTML,
        ];

        yield 'blank line between terms only' => [
            <<<MD
- Nested
  : Text

  Other
  : Text
- After
MD,
            <<<HTML
<ul>
<li>
<dl>
<dt>Nested</dt>
<dd>Text</dd>
<dt>Other</dt>
<dd>Text</dd>
</dl>
</li>
<li>After</li>
</ul>

HTML,
        ];
    }
}
