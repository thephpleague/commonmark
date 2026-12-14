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

use League\CommonMark\Extension\CommonMark\Parser\Block\ThematicBreakStartParser;
use League\CommonMark\Parser\Cursor;
use League\CommonMark\Parser\MarkdownParserStateInterface;
use PHPUnit\Framework\TestCase;

final class ThematicBreakStartParserTest extends TestCase
{
    public function testBreakAfterMultibytePrefixAndTab(): void
    {
        $cursor = new Cursor("é\t* *\t* ");
        $cursor->advance();

        $parser = new ThematicBreakStartParser();
        $start  = $parser->tryStart($cursor, $this->createMock(MarkdownParserStateInterface::class));

        $this->assertNotNull($start);
        $this->assertTrue($cursor->isAtEnd());
    }

    public function testMarkersBeforeCursorDoNotCountTowardsBreak(): void
    {
        $cursor = new Cursor('* * *');
        $cursor->advanceBy(2);

        $parser = new ThematicBreakStartParser();
        $this->assertNull($parser->tryStart($cursor, $this->createMock(MarkdownParserStateInterface::class)));
        $this->assertSame(2, $cursor->getPosition());
    }
}
