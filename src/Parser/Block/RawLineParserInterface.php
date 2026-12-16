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
interface RawLineParserInterface extends BlockContinueParserInterface
{
    /**
     * Consume the line after any container prefixes or return false without changing parser state.
     */
    public function tryAddLine(string $line): bool;
}
