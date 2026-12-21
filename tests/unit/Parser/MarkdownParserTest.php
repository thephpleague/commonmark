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

namespace League\CommonMark\Tests\Unit\Parser;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Exception\UnexpectedEncodingException;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Parser\Block\BlockStart;
use League\CommonMark\Parser\Block\BlockStartParserInterface;
use League\CommonMark\Parser\Block\RawLineParserInterface;
use League\CommonMark\Parser\Cursor;
use League\CommonMark\Parser\MarkdownParser;
use PHPUnit\Framework\TestCase;

final class MarkdownParserTest extends TestCase
{
    public function testParsingWithInvalidUTF8(): void
    {
        $this->expectException(UnexpectedEncodingException::class);

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $docParser = new MarkdownParser($environment);

        $docParser->parse("\x09\xca\xca");
    }

    public function testTopLevelParserCanConsumeALineBeforeCursorProcessing(): void
    {
        $block = $this->createMock(RawLineParserInterface::class);
        $block->method('getBlock')->willReturn(new FencedCode(3, '~', 0));
        $block->expects(self::once())->method('tryAddLine')->with("a\u{FFFD}b")->willReturn(true);
        $block->expects(self::never())->method('tryContinue');

        $start = $this->createMock(BlockStartParserInterface::class);
        $start->method('tryStart')->willReturn(BlockStart::of($block));
        $environment = new Environment();
        $environment->addBlockStartParser($start);

        (new MarkdownParser($environment))->parse("~~~\na\0b");
    }

    public function testNestedParserReceivesTheLineAfterAllContainerPrefixes(): void
    {
        $block = $this->createMock(RawLineParserInterface::class);
        $block->method('getBlock')->willReturn(new FencedCode(3, '~', 0));
        $block->expects(self::once())->method('tryAddLine')->with('  code')->willReturn(true);
        $block->expects(self::never())->method('tryContinue');

        $start = $this->createMock(BlockStartParserInterface::class);
        $start->method('tryStart')->willReturnCallback(static function (Cursor $cursor) use ($block): ?BlockStart {
            return $cursor->getNextNonSpaceCharacter() === '@' ? BlockStart::of($block) : null;
        });

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addBlockStartParser($start, 1000);

        (new MarkdownParser($environment))->parse("> - @\n>     code");
    }
}
