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

namespace League\CommonMark\Tests\Unit\Extension\Table;

use League\CommonMark\Extension\Table\TableParser;
use PHPUnit\Framework\TestCase;

final class TableParserTest extends TestCase
{
    public function testSplitPreservesEmptyCellsAndOptionalOuterPipes(): void
    {
        self::assertSame([], TableParser::split('|'));
        self::assertSame(['', 'α', '', ''], TableParser::split(' ||α||| '));
        self::assertSame(['one', '', 'two'], TableParser::split('one||two'));
    }

    public function testOnlyTheLastBackslashEscapesThePipe(): void
    {
        self::assertSame(['a|b|c', 'd\\|e', '|'], TableParser::split('|a\|b\|c|d\\\\|e|\|'));
        self::assertSame(['λ|', '中\\'], TableParser::split('λ\||中\\'));
    }
}
