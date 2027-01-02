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

namespace League\CommonMark\Tests\Functional\Delimiter;

use League\CommonMark\Delimiter\Delimiter;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;

/**
 * Adds `{{` and `}}` to the delimiter stack, with or without their position
 *
 * For `{{*`, a single match adds two delimiters.
 */
final class DoubleBraceParser implements InlineParserInterface
{
    private bool $withIndex;

    public function __construct(bool $withIndex)
    {
        $this->withIndex = $withIndex;
    }

    public function getMatchDefinition(): InlineParserMatch
    {
        return InlineParserMatch::oneOf('{{*', '{{', '}}');
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        foreach (\str_split($inlineContext->getFullMatch(), 2) as $characters) {
            $cursor = $inlineContext->getCursor();
            $cursor->advanceBy(\strlen($characters));

            $node = new Text($characters, ['delim' => true]);
            $inlineContext->getContainer()->appendChild($node);

            $index = $this->withIndex ? $cursor->getPosition() : null;
            $inlineContext->getDelimiterStack()->push(new Delimiter($characters[0], \strlen($characters), $node, $characters !== '}}', $characters === '}}', $index));
        }

        return true;
    }
}
