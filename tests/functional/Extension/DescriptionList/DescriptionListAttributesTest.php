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
use League\CommonMark\Extension\DescriptionList\DescriptionListExtension;
use League\CommonMark\MarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DescriptionListAttributesTest extends TestCase
{
    /**
     * @dataProvider provideAttributes
     */
    #[DataProvider('provideAttributes')]
    public function testAttributes(string $input, string $expected): void
    {
        $this->assertSame($expected, self::convert($input));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideAttributes(): iterable
    {
        yield 'after the list' => ["T\n: d\n{.x}\n", "<dl class=\"x\">\n<dt>T</dt>\n<dd>d</dd>\n</dl>\n"];
        yield 'on their own line in a description' => ["T\n: d\n  {.z}\n", "<dl>\n<dt>T</dt>\n<dd class=\"z\">d</dd>\n</dl>\n"];
        yield 'several paragraphs in a tight description' => ["T\n: a {.p}\n  # h\n  b {.q}\n", "<dl>\n<dt>T</dt>\n<dd class=\"p q\">a\n<h1>h</h1>\nb</dd>\n</dl>\n"];
        yield 'inline in a tight description' => ["T\n: *d*{.z}\n", "<dl>\n<dt>T</dt>\n<dd><em class=\"z\">d</em></dd>\n</dl>\n"];
        yield 'list item in a tight description' => ["T\n: - a {.z}\n", "<dl>\n<dt>T</dt>\n<dd><ul>\n<li class=\"z\">a</li>\n</ul></dd>\n</dl>\n"];
    }

    /**
     * @dataProvider provideFilteredAttributes
     *
     * @param array<string, mixed> $config
     */
    #[DataProvider('provideFilteredAttributes')]
    public function testAttributesAreFilteredAndEscaped(string $attributes, array $config, string $expected): void
    {
        $this->assertSame(
            \sprintf("<dl%1\$s>\n<dt%1\$s>T</dt>\n<dd%1\$s>d</dd>\n</dl>\n", $expected),
            self::convert(\sprintf("%1\$s\nT %1\$s\n: d %1\$s\n", $attributes), $config)
        );
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function provideFilteredAttributes(): iterable
    {
        yield 'event handlers' => ['{onclick="alert(1)" OnFocus=x title=t}', [], ' title="t"'];
        yield 'unsafe links' => ['{href="javascript:alert(1)" src="data:text/html,x" title=t}', ['allow_unsafe_links' => false], ' title="t"'];
        yield 'safe links' => ['{href="https://example.com"}', ['allow_unsafe_links' => false], ' href="https://example.com"'];
        yield 'allowlist' => ['{.c style="color:red" title=t}', ['attributes' => ['allow' => ['title']]], ' title="t"'];
        yield 'escaping' => ['{title=\'"><script>&\'}', [], ' title="&quot;&gt;&lt;script&gt;&amp;"'];
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function convert(string $input, array $config = []): string
    {
        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());
        $environment->addExtension(new AttributesExtension());

        return (new MarkdownConverter($environment))->convert($input)->getContent();
    }
}
