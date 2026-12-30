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

namespace League\CommonMark\Tests\Unit\Extension\Emoji;

use League\CommonMark\Exception\InvalidArgumentException;
use League\CommonMark\Extension\Emoji\EmojiRenderer;
use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Node\Inline\AbstractInline;
use League\CommonMark\Tests\Unit\Renderer\FakeChildNodeRenderer;
use League\CommonMark\Util\HtmlElement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmojiRendererTest extends TestCase
{
    private EmojiRenderer $renderer;

    protected function setUp(): void
    {
        $this->renderer = new EmojiRenderer();
    }

    /**
     * @dataProvider dataProviderForTestRender
     */
    #[DataProvider('dataProviderForTestRender')]
    public function testRender(Emoji $emoji, string $expected): void
    {
        $this->assertSame($expected, $this->renderer->render($emoji, new FakeChildNodeRenderer()));
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function dataProviderForTestRender(): iterable
    {
        yield [new Emoji('heart', '❤️'), '❤️'];
        yield [new Emoji(null, '❤️'), '❤️'];
        yield [new Emoji('heart', '<3'), '&lt;3'];
        yield [new Emoji('partyparrot'), ':partyparrot:'];
        yield [new Emoji('<b>'), ':&lt;b&gt;:'];
    }

    public function testRenderWithAttributes(): void
    {
        $emoji = new Emoji('heart', '<3');
        $emoji->data->set('attributes/class', 'big');

        $result = $this->renderer->render($emoji, new FakeChildNodeRenderer());

        $this->assertTrue($result instanceof HtmlElement);
        $this->assertSame('<span class="big">&lt;3</span>', (string) $result);
    }

    public function testRenderWithInvalidType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $inline       = $this->createStub(AbstractInline::class);
        $fakeRenderer = new FakeChildNodeRenderer();

        $this->renderer->render($inline, $fakeRenderer);
    }

    public function testXml(): void
    {
        $emoji = new Emoji('heart', '❤️');
        $this->assertSame('emoji', $this->renderer->getXmlTagName($emoji));
        $this->assertSame(['shortcode' => 'heart'], $this->renderer->getXmlAttributes($emoji));

        $emoji = new Emoji(null, '❤️');
        $this->assertSame('emoji', $this->renderer->getXmlTagName($emoji));
        $this->assertSame([], $this->renderer->getXmlAttributes($emoji));

        $emoji = new Emoji('partyparrot');
        $this->assertSame('emoji', $this->renderer->getXmlTagName($emoji));
        $this->assertSame(['shortcode' => 'partyparrot'], $this->renderer->getXmlAttributes($emoji));
    }
}
