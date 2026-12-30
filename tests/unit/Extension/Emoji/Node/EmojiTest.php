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

namespace League\CommonMark\Tests\Unit\Extension\Emoji\Node;

use League\CommonMark\Exception\InvalidArgumentException;
use League\CommonMark\Extension\Emoji\Node\Emoji;
use PHPUnit\Framework\TestCase;

final class EmojiTest extends TestCase
{
    public function testUnicodeEmojiWithAShortcode(): void
    {
        $emoji = new Emoji('heart', '❤️');

        $this->assertSame('heart', $emoji->getShortcode());
        $this->assertSame('❤️', $emoji->getLiteral());
        $this->assertSame('❤️', $emoji->getUnicode());

        $emoji->setLiteral('💜');
        $this->assertSame('💜', $emoji->getUnicode());
    }

    public function testUnicodeEmojiWithoutAShortcode(): void
    {
        $emoji = new Emoji(null, '👍🏽');

        $this->assertNull($emoji->getShortcode());
        $this->assertSame('👍🏽', $emoji->getLiteral());
        $this->assertSame('👍🏽', $emoji->getUnicode());
    }

    public function testCustomEmoji(): void
    {
        $emoji = new Emoji('partyparrot');

        $this->assertSame('partyparrot', $emoji->getShortcode());
        $this->assertSame(':partyparrot:', $emoji->getLiteral());
        $this->assertNull($emoji->getUnicode());
    }

    public function testEmojiRequiresAShortcodeOrUnicode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Emoji(null);
    }
}
