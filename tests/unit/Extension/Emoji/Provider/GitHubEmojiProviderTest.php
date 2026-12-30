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

use League\CommonMark\Extension\Emoji\EmojiParser;
use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Extension\Emoji\Provider\GitHubEmojiProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GitHubEmojiProviderTest extends TestCase
{
    /**
     * @dataProvider dataProviderForKnownShortcodes
     */
    #[DataProvider('dataProviderForKnownShortcodes')]
    public function testGetEmoji(string $shortcode, string $expected): void
    {
        $this->assertEquals(new Emoji($shortcode, $expected), (new GitHubEmojiProvider())->getEmoji($shortcode));
    }

    /**
     * @return iterable<array<string>>
     */
    public static function dataProviderForKnownShortcodes(): iterable
    {
        // Escape sequences are used to ensure that the invisible characters are all there
        yield ['+1', "\u{1F44D}"];
        yield ['-1', "\u{1F44E}"];
        yield ['100', "\u{1F4AF}"];
        yield ['1234', "\u{1F522}"];
        yield ['e-mail', "\u{1F4E7}"];
        yield ['non-potable_water', "\u{1F6B1}"];

        // Ends with a variation selector
        yield ['heart', "\u{2764}\u{FE0F}"];

        // Keycap
        yield ['one', "1\u{FE0F}\u{20E3}"];

        // Regional indicators, which must not be joined
        yield ['mexico', "\u{1F1F2}\u{1F1FD}"];

        // Zero-width joiners
        yield ['rainbow_flag', "\u{1F3F3}\u{FE0F}\u{200D}\u{1F308}"];
        yield ['family_man_woman_girl_boy', "\u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467}\u{200D}\u{1F466}"];
    }

    public function testGetEmojiWithUnknownShortcode(): void
    {
        $provider = new GitHubEmojiProvider();

        $this->assertNull($provider->getEmoji('unknown'));
        $this->assertNull($provider->getEmoji('HEART'));
        $this->assertNull($provider->getEmoji('octocat'));
        $this->assertNull($provider->getEmoji(''));
    }

    public function testAllDataIsUsable(): void
    {
        $data = require __DIR__ . '/../../../../../src/Extension/Emoji/Resources/github.php';

        $this->assertNotEmpty($data);

        foreach ($data as $shortcode => $emoji) {
            $this->assertMatchesRegularExpression('/^' . EmojiParser::PARTIAL_SHORTCODE . '$/D', (string) $shortcode);
            $this->assertMatchesRegularExpression('/^[^\x00-\x1F<>&"]+$/Du', $emoji);
        }
    }
}
