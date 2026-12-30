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

namespace League\CommonMark\Tests\Unit\Extension\Emoji\Provider;

use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Extension\Emoji\Provider\CallbackEmojiProvider;
use PHPUnit\Framework\TestCase;

final class CallbackEmojiProviderTest extends TestCase
{
    public function testGetEmoji(): void
    {
        $emoji    = new Emoji('partyparrot');
        $provider = new CallbackEmojiProvider(static fn (string $shortcode): ?Emoji => $shortcode === 'partyparrot' ? $emoji : null);

        $this->assertSame($emoji, $provider->getEmoji('partyparrot'));
        $this->assertNull($provider->getEmoji('unknown'));
    }
}
