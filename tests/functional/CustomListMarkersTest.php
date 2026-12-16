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

namespace League\CommonMark\Tests\Functional;

use League\CommonMark\CommonMarkConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CustomListMarkersTest extends TestCase
{
    /**
     * @dataProvider provideTestCases
     *
     * @param list<string> $markers
     */
    #[DataProvider('provideTestCases')]
    public function testIt(array $markers, string $input, string $expectedOutput): void
    {
        $converter = new CommonMarkConverter(['commonmark' => ['unordered_list_markers' => $markers]]);

        $this->assertSame($expectedOutput, \trim($converter->convert($input)->getContent()));
    }

    /**
     * @return iterable<string, array{list<string>, string, string}>
     */
    public static function provideTestCases(): iterable
    {
        // – (E2 80 93) and € (E2 82 AC) share their lead byte with • (E2 80 A2)
        yield 'same lead byte' => [
            ['-', '•'],
            "• bullet\n\n– en dash\n\n€ euro\n",
            "<ul>\n<li>bullet</li>\n</ul>\n<p>– en dash</p>\n<p>€ euro</p>",
        ];

        yield 'same lead byte interrupting a paragraph' => [
            ['•'],
            "para\n– x\n€ y\n",
            "<p>para\n– x\n€ y</p>",
        ];

        yield 'adjacent items form one list' => [
            ['•'],
            "• one\n• two\n• three\n",
            "<ul>\n<li>one</li>\n<li>two</li>\n<li>three</li>\n</ul>",
        ];

        yield 'nested' => [
            ['•', '◦'],
            "• outer\n  ◦ inner\n    • innermost\n• next\n",
            "<ul>\n<li>outer\n<ul>\n<li>inner\n<ul>\n<li>innermost</li>\n</ul>\n</li>\n</ul>\n</li>\n<li>next</li>\n</ul>",
        ];

        yield 'content indentation after a multibyte marker' => [
            ['•'],
            "•   one\n\n    continued\n\n         code\n",
            "<ul>\n<li>\n<p>one</p>\n<p>continued</p>\n<pre><code> code\n</code></pre>\n</li>\n</ul>",
        ];

        yield 'mixed ascii and multibyte markers start separate lists' => [
            ['-', '•'],
            "- a\n- b\n• c\n• d\n- e\n",
            "<ul>\n<li>a</li>\n<li>b</li>\n</ul>\n<ul>\n<li>c</li>\n<li>d</li>\n</ul>\n<ul>\n<li>e</li>\n</ul>",
        ];

        yield 'multibyte markers sharing a lead byte start separate lists' => [
            ['•', '◦'],
            "• a\n◦ b\n",
            "<ul>\n<li>a</li>\n</ul>\n<ul>\n<li>b</li>\n</ul>",
        ];

        yield 'multiple characters in one entry' => [
            ['-•'],
            "- a\n\n• b\n\n– c\n",
            "<ul>\n<li>a</li>\n</ul>\n<ul>\n<li>b</li>\n</ul>\n<p>– c</p>",
        ];

        yield 'four-byte marker' => [
            ['👉'],
            "👉 a\n👉 b\n👀 c\n",
            "<ul>\n<li>a</li>\n<li>b\n👀 c</li>\n</ul>",
        ];
    }
}
