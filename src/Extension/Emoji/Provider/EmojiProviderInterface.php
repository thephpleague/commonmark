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

interface EmojiProviderInterface
{
    /**
     * Returns the emoji for the given shortcode, or null if the shortcode isn't known
     *
     * The parser adds a copy to the document, so the same instance may be returned more than once.
     *
     * @param string $shortcode The shortcode, without the surrounding colons
     */
    public function getEmoji(string $shortcode): ?Emoji;
}
