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

namespace League\CommonMark\Tests\Unit\Extension\CommonMark\Parser\Block;

use League\CommonMark\CommonMarkConverter;
use PHPUnit\Framework\TestCase;

final class FencedCodeParserTest extends TestCase
{
    public function testContainerPrefixesAndPotentialClosers(): void
    {
        $converter = new CommonMarkConverter();
        $markdown  = "> ~~~\n> one\n> ~~~\n\n~~~\na\0b\n~~\n  ~~~\n";
        self::assertSame(
            "<blockquote>\n<pre><code>one\n</code></pre>\n</blockquote>\n<pre><code>a\u{FFFD}b\n~~\n</code></pre>\n",
            (string) $converter->convert($markdown)
        );
    }
}
