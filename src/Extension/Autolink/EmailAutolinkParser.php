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

namespace League\CommonMark\Extension\Autolink;

use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;

final class EmailAutolinkParser implements InlineParserInterface
{
    // A local part can only start where a run of local-part characters starts, or where the previous
    // match ended (\G), so each run is scanned once rather than once per character
    private const REGEX = '(?:\G|(?<![A-Za-z0-9.\-_+]))[A-Za-z0-9.\-_+]++@[A-Za-z0-9\-_]++\.[A-Za-z0-9\-_.]++';

    public function getMatchDefinition(): InlineParserMatch
    {
        // Case-sensitive so that [A-Za-z] can't match non-ASCII letters such as the Kelvin sign, which
        // would make the byte length used by parse() differ from the character length
        return InlineParserMatch::regex(self::REGEX)->caseSensitive();
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        $fullMatch = $inlineContext->getFullMatch();
        // Strip any trailing dots; they remain on the cursor to be parsed as text
        $email = \rtrim($fullMatch, '.');

        // Match cmark-gfm: the address must end with an ASCII letter
        $lastChar       = \substr($email, -1);
        $endsWithLetter = ($lastChar >= 'a' && $lastChar <= 'z') || ($lastChar >= 'A' && $lastChar <= 'Z');
        if (! $endsWithLetter) {
            return false;
        }

        // The regex requires a dot in the domain, but trimming trailing dots can remove it (e.g. foo@bar..)
        if ($email !== $fullMatch && \strpos($email, '.', (int) \strpos($email, '@')) === false) {
            return false;
        }

        $inlineContext->getCursor()->advanceBy(\strlen($email));
        $inlineContext->getContainer()->appendChild(new Link('mailto:' . $email, $email));

        return true;
    }
}
