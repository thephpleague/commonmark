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
use League\CommonMark\Extension\CommonMark\Parser\Block\IndentedCodeParser;
use PHPUnit\Framework\TestCase;

final class IndentedCodeParserTest extends TestCase
{
    public function testRawLinesStripExactlyFourSpacesAndPreserveInternalBlankLines(): void
    {
        $parser = new IndentedCodeParser();
        $parser->getBlock()->setStartLine(1);
        $parser->addLine('first');
        self::assertTrue($parser->tryAddLine(''));
        self::assertTrue($parser->tryAddLine("      λ\t"));
        self::assertTrue($parser->tryAddLine("    \tlast"));
        self::assertTrue($parser->tryAddLine('    '));
        self::assertTrue($parser->tryAddLine(''));
        $parser->closeBlock();

        self::assertSame("first\n\n  λ\t\n\tlast\n", $parser->getBlock()->getLiteral());
        self::assertSame(4, $parser->getBlock()->getEndLine());
    }

    public function testFallbackLeavesTheBlockUnchanged(): void
    {
        $parser = new IndentedCodeParser();
        $parser->getBlock()->setStartLine(1);
        $parser->addLine('first');
        self::assertFalse($parser->tryAddLine('   text'));
        self::assertFalse($parser->tryAddLine("  \ttext"));
        self::assertFalse($parser->tryAddLine("    \xff"));
        $parser->closeBlock();

        self::assertSame("first\n", $parser->getBlock()->getLiteral());
    }

    public function testMixedIndentationAndFollowingParagraph(): void
    {
        $result = (new CommonMarkConverter())->convert("    first\n    second\n\n  \tthird\n\nnext");
        $block  = $result->getDocument()->firstChild();
        self::assertInstanceOf(IndentedCode::class, $block);
        self::assertSame(4, $block->getEndLine());
        self::assertSame("<pre><code>first\nsecond\n\nthird\n</code></pre>\n<p>next</p>\n", (string) $result);
    }

    public function testIndentedCodeInsideAQuoteWithABlankLine(): void
    {
        $markdown = ">     first\n>     second\n>\n>     third\n";
        self::assertSame(
            "<blockquote>\n<pre><code>first\nsecond\n\nthird\n</code></pre>\n</blockquote>\n",
            (string) (new CommonMarkConverter())->convert($markdown)
        );
    }
}
