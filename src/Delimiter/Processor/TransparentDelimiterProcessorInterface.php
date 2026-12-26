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

namespace League\CommonMark\Delimiter\Processor;

/**
 * Marker for delimiter processors whose delimiters shouldn't stop the ones next to them from opening or closing
 *
 * Delimiters are usually punctuation, so in "a**~~b~~**c" the tildes would keep the asterisks from being emphasis,
 * even though "a**b**c" is. If the processor for the tildes implements this interface, the asterisks can also open or
 * close as if the tildes weren't there. This never keeps a delimiter from opening or closing when it otherwise could.
 */
interface TransparentDelimiterProcessorInterface extends DelimiterProcessorInterface
{
}
