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

namespace League\CommonMark\Extension\Emoji\Provider;

use League\CommonMark\Extension\Emoji\Node\Emoji;

/**
 * Provides all of the Unicode emoji that GitHub has shortcodes for
 *
 * GitHub's own custom emoji, like ":octocat:", are not included as those are images hosted by GitHub.
 */
final class GitHubEmojiProvider implements EmojiProviderInterface
{
    /**
     * @var array<array-key, string>|null
     *
     * @psalm-readonly-allow-private-mutation
     */
    private ?array $emoji = null;

    public function getEmoji(string $shortcode): ?Emoji
    {
        // Only load the data once it's actually needed
        $this->emoji ??= self::loadEmoji();

        return isset($this->emoji[$shortcode]) ? new Emoji($shortcode, $this->emoji[$shortcode]) : null;
    }

    /**
     * @return array<array-key, string>
     */
    private static function loadEmoji(): array
    {
        return require __DIR__ . '/../Resources/github.php';
    }
}
