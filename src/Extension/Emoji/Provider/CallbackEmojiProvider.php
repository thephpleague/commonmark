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

final class CallbackEmojiProvider implements EmojiProviderInterface
{
    /** @var callable(string): ?Emoji */
    private $callback;

    /** @param callable(string): ?Emoji $callback */
    public function __construct(callable $callback)
    {
        $this->callback = $callback;
    }

    public function getEmoji(string $shortcode): ?Emoji
    {
        return ($this->callback)($shortcode);
    }
}
