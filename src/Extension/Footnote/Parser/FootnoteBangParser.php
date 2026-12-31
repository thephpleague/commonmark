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

use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;
use League\CommonMark\Util\LinkParserHelper;

/**
 * Treats the "!" before a footnote reference as text, unless it starts an image
 */
final class FootnoteBangParser implements InlineParserInterface
{
    public function getMatchDefinition(): InlineParserMatch
    {
        // Labels with these other characters could end at a different bracket than the first one
        return InlineParserMatch::regex('!\[(\^[^\s\[\]\\\\`<{]++)\]');
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        if ($this->isImage($inlineContext)) {
            return false;
        }

        $inlineContext->getCursor()->advanceBy(1);
        $inlineContext->getContainer()->appendChild(new Text('!'));

        return true;
    }

    private function isImage(InlineParserContext $inlineContext): bool
    {
        [$label]       = $inlineContext->getSubMatches();
        $cursor        = $inlineContext->getCursor();
        $previousState = $cursor->saveState();
        $cursor->advanceBy($inlineContext->getFullMatchLength());

        $isImage = LinkParserHelper::parseInlineLink($cursor) !== null;
        if (! $isImage) {
            $start  = $cursor->getPosition() + 1;
            $length = LinkParserHelper::parseLinkLabel($cursor) - 2;
            if ($length > 0) {
                $label = $cursor->getSubstring($start, $length);
            }

            $isImage = $inlineContext->getReferenceMap()->contains($label);
        }

        $cursor->restoreState($previousState);

        return $isImage;
    }
}
