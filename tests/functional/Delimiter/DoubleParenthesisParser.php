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

use League\CommonMark\Environment\EnvironmentAwareInterface;
use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;

/**
 * Processes the delimiters between `((` and `))` separately, using the position of the `((`
 */
final class DoubleParenthesisParser implements InlineParserInterface, EnvironmentAwareInterface
{
    private EnvironmentInterface $environment;

    private int $openerPosition = 0;

    public function getMatchDefinition(): InlineParserMatch
    {
        return InlineParserMatch::oneOf('((', '))');
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        $inlineContext->getCursor()->advanceBy(2);
        $inlineContext->getContainer()->appendChild(new Text($inlineContext->getFullMatch(), ['delim' => true]));

        if ($inlineContext->getFullMatch() === '((') {
            $this->openerPosition = $inlineContext->getCursor()->getPosition();
        } else {
            $inlineContext->getDelimiterStack()->processDelimiters($this->openerPosition, $this->environment->getDelimiterProcessors());
        }

        return true;
    }

    public function setEnvironment(EnvironmentInterface $environment): void
    {
        $this->environment = $environment;
    }
}
