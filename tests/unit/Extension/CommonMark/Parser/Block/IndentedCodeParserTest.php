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
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use PHPUnit\Framework\TestCase;

final class IndentedCodeParserTest extends TestCase
{
    public function testMixedIndentationAndFollowingParagraph(): void
    {
        $result = (new CommonMarkConverter())->convert("    first\n    second\n\n  \tthird\n\nnext");
        $block  = $result->getDocument()->firstChild();
        self::assertInstanceOf(IndentedCode::class, $block);
        self::assertSame(4, $block->getEndLine());
        self::assertSame("<pre><code>first\nsecond\n\nthird\n</code></pre>\n<p>next</p>\n", (string) $result);
    }
}
