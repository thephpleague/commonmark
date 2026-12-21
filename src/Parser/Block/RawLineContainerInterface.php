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

namespace League\CommonMark\Parser\Block;

/**
 * @internal
 */
interface RawLineContainerInterface extends BlockContinueParserInterface
{
    /**
     * Return the byte offset after this container's prefix, or null to retry the whole line with a cursor.
     * Implementations must not change parser state.
     */
    public function getContentOffset(string $line, int $offset): ?int;
}
