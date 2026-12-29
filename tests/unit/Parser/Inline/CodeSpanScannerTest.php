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

namespace League\CommonMark\Tests\Unit\Parser\Inline;

use League\CommonMark\Parser\Cursor;
use League\CommonMark\Parser\Inline\CodeSpanScanner;
use PHPUnit\Framework\TestCase;

final class CodeSpanScannerTest extends TestCase
{
    public function testMovingBackBeforeAFailedScan(): void
    {
        $scanner = new CodeSpanScanner();
        $cursor  = new Cursor('`` a `` b');
        $start   = $cursor->saveState();

        $cursor->advanceBy(7);
        $this->assertFalse($scanner->advancePastCloser(2, $cursor));
        $this->assertSame(7, $cursor->getPosition());

        $cursor->restoreState($start);
        $cursor->advanceBy(2);
        $this->assertTrue($scanner->advancePastCloser(2, $cursor));
        $this->assertSame(7, $cursor->getPosition());
    }

    public function testReuseWithAnotherCursor(): void
    {
        $scanner = new CodeSpanScanner();

        $this->assertFalse($scanner->advancePastCloser(1, new Cursor('a')));
        $this->assertTrue($scanner->advancePastCloser(1, new Cursor('a`')));
    }

    public function testLongestAllowedCloser(): void
    {
        $scanner = new CodeSpanScanner();

        $this->assertTrue($scanner->advancePastCloser(1000, new Cursor('a' . \str_repeat('`', 1000))));
        $this->assertFalse($scanner->advancePastCloser(1001, new Cursor('a' . \str_repeat('`', 1001))));
    }
}
