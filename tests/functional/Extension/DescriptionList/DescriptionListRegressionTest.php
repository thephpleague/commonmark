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
}
