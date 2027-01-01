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

namespace League\CommonMark\Tests\Functional\Delimiter;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DelimiterWithoutIndexTest extends TestCase
{
    /**
     * @dataProvider provideInputs
     */
    #[DataProvider('provideInputs')]
    public function testOutputIsTheSameWithAndWithoutIndex(string $input, string $expected): void
    {
        foreach ([true, false] as $withIndex) {
            $environment = new Environment();
            $environment->addExtension(new CommonMarkCoreExtension());
            $environment->addInlineParser(new DoubleBraceParser($withIndex));
            $environment->addInlineParser(new DoubleParenthesisParser());
            $environment->addDelimiterProcessor(new UppercaseDelimiterProcessor());
            $environment->addRenderer(UppercaseText::class, new UppercaseTextRenderer());

            $output = (new MarkdownConverter($environment))->convert($input)->getContent();

            $this->assertSame($expected, $output, $withIndex ? 'With an index' : 'Without an index');
        }
    }

    /**
     * @return iterable<array<string>>
     */
    public static function provideInputs(): iterable
    {
        yield ['[{{y}}](/u)', "<p><a href=\"/u\">Y</a></p>\n"];
        yield ['[x {{y}}](/u)', "<p><a href=\"/u\">x Y</a></p>\n"];
        yield ['![{{y}}](/u)', "<p><img src=\"/u\" alt=\"y\" /></p>\n"];
        yield ["[{{y}}]\n\n[{{y}}]: /u", "<p><a href=\"/u\">Y</a></p>\n"];
        yield ['*a [{{y}}](/u) b*', "<p><em>a <a href=\"/u\">Y</a> b</em></p>\n"];
        yield ['[*a* {{y}}](/u)', "<p><a href=\"/u\"><em>a</em> Y</a></p>\n"];
        yield ['[{{y}} [b {{z}}](/u)', "<p>[Y <a href=\"/u\">b Z</a></p>\n"];
        yield ['{{a [b}} c](/u)', "<p>{{a <a href=\"/u\">b}} c</a></p>\n"];
        yield ['{{a [b](/u) c}}', "<p>A <a href=\"/u\">b</a> C</p>\n"];
        yield ['{{a *b}} c*', "<p>A *B c*</p>\n"];
        yield ['{{*a}} b*', "<p>*A b*</p>\n"];
        yield ['[{{*a*}}](/u)', "<p><a href=\"/u\"><em>a</em></a></p>\n"];
        yield ['(({{*a*}}))', "<p>((<em>a</em>))</p>\n"];
        yield ['(({{a [b}}))', "<p>((A [B))</p>\n"];
        yield ['{{a ((b}} c))', "<p>{{a ((b}} c))</p>\n"];
    }
}
