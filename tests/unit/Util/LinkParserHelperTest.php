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

namespace League\CommonMark\Tests\Unit\Util;

use League\CommonMark\Parser\Cursor;
use League\CommonMark\Util\LinkParserHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LinkParserHelperTest extends TestCase
{
    /**
     * @dataProvider dataProviderForTestParseLinkDestination
     */
    #[DataProvider('dataProviderForTestParseLinkDestination')]
    public function testParseLinkDestination(string $input, string $expected): void
    {
        $cursor = new Cursor($input);
        $this->assertSame($expected, LinkParserHelper::parseLinkDestination($cursor));
    }

    /**
     * @return iterable<array<string>>
     */
    public static function dataProviderForTestParseLinkDestination(): iterable
    {
        yield ['www.google.com', 'www.google.com'];
        yield ['<www.google.com>', 'www.google.com'];
        yield ['<www.google.com> is great', 'www.google.com'];
        yield ['\\b\\', '%5Cb%5C']; // Regression test for https://github.com/thephpleague/commonmark/issues/403
    }

    /**
     * @dataProvider dataProviderForTestParseLinkLabel
     */
    #[DataProvider('dataProviderForTestParseLinkLabel')]
    public function testParseLinkLabel(string $input, int $expected): void
    {
        $cursor = new Cursor($input);
        $this->assertSame($expected, LinkParserHelper::parseLinkLabel($cursor));
        $this->assertSame($expected, $cursor->getPosition());
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function dataProviderForTestParseLinkLabel(): iterable
    {
        yield ['[link](http://example.com)', 6];
        yield ['[]', 2];
        yield ['foo', 0];
        yield ['[\\]: test', 0];
        yield ['[foo\\]', 0];
        yield ['[foo\\\\]', 7];
        yield ['[foo\\]]', 7];
        yield ['[foo\\\\\\]]', 9];
        yield ["[foo\\\nbar]", 10];
        yield ["[foo\\\n]", 7];
        yield ["[foo\\\\\nbar]", 11];
        yield ["[foo\\\n[bar]]", 0];
        yield ["[foo\\\n\\[bar\\]]", 14];
        yield ['[foo\\ébar]', 10];
        yield ['[' . \str_repeat('a', 999) . ']', 1001];
        yield ['[' . \str_repeat('a', 1000) . ']', 0];
        yield ['[' . \str_repeat('\\\\', 499) . 'a]', 1001];
        yield ['[' . \str_repeat('\\\\', 500) . ']', 0];
        yield ['[' . \str_repeat('é', 501) . ']', 503];
        yield ['[' . \str_repeat('中', 334) . ']', 336];
        yield ['[' . \str_repeat('中', 999) . ']', 1001];
        yield ['[' . \str_repeat('中', 1000) . ']', 0];
    }

    /**
     * @dataProvider dataProviderForTestParseLinkLabelInMiddleOfLine
     */
    #[DataProvider('dataProviderForTestParseLinkLabelInMiddleOfLine')]
    public function testParseLinkLabelInMiddleOfLine(string $before, string $input, int $expected): void
    {
        $cursor = new Cursor($before . $input);
        $start  = \mb_strlen($before, 'UTF-8');
        $cursor->advanceBy($start);

        $this->assertSame($expected, LinkParserHelper::parseLinkLabel($cursor));
        $this->assertSame($start + $expected, $cursor->getPosition());
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function dataProviderForTestParseLinkLabelInMiddleOfLine(): iterable
    {
        yield ['foo', '[bar] baz', 5];
        yield ['foo', 'bar [baz]', 0];
        yield ['foo', '[bar', 0];
        yield ['é中😀', '[bar] baz', 5];
        yield ['é中😀', "[é\\中\\\n😀] baz", 8];
        yield ['é中😀', '中[bar]', 0];
        yield ['é中😀', '[' . \str_repeat('中', 999) . '] baz', 1001];
        yield ['é中😀', '[' . \str_repeat('中', 1000) . '] baz', 0];
    }
}
