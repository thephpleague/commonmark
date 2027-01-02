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

namespace League\CommonMark\Extension\Footnote\Parser;

use League\CommonMark\Parser\InlineParserContext;
use League\CommonMark\Util\LinkParserHelper;

/**
 * Checks whether brackets that look like a footnote reference are really the text of a link or image, which take precedence
 *
 * @internal
 */
final class LinkTargetDetector
{
    /**
     * @param string $label The text between the brackets, including the "^"
     */
    public static function isLinkOrImage(InlineParserContext $inlineContext, string $label): bool
    {
        $cursor        = $inlineContext->getCursor();
        $previousState = $cursor->saveState();
        $cursor->advanceBy($inlineContext->getFullMatchLength());

        $hasTarget = LinkParserHelper::parseInlineLink($cursor) !== null;
        if (! $hasTarget) {
            $start  = $cursor->getPosition() + 1;
            $length = LinkParserHelper::parseLinkLabel($cursor) - 2;
            if ($length > 0) {
                $label = $cursor->getSubstring($start, $length);
            }

            $hasTarget = $inlineContext->getReferenceMap()->contains($label);
        }

        $cursor->restoreState($previousState);

        return $hasTarget;
    }
}
