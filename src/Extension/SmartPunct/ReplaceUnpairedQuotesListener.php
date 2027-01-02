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

namespace League\CommonMark\Extension\SmartPunct;

use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Inline\AdjacentTextMerger;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Query;

/**
 * Converts all Quote nodes into Text nodes, giving the ones that were missing pairs their final characters
 */
final class ReplaceUnpairedQuotesListener
{
    /** @psalm-readonly */
    private string $doubleQuoteOpener;

    /** @psalm-readonly */
    private string $doubleQuoteCloser;

    public function __construct(string $doubleQuoteOpener = Quote::DOUBLE_QUOTE_OPENER, string $doubleQuoteCloser = Quote::DOUBLE_QUOTE_CLOSER)
    {
        $this->doubleQuoteOpener = $doubleQuoteOpener;
        $this->doubleQuoteCloser = $doubleQuoteCloser;
    }

    public function __invoke(DocumentParsedEvent $event): void
    {
        $this->moveClosersOffApostrophes($event->getDocument());

        $query = (new Query())->where(Query::type(Quote::class));
        foreach ($query->findAll($event->getDocument()) as $quote) {
            \assert($quote instanceof Quote);

            // Paired quotes already have the configured characters, which can be straight quotes too
            $literal = $quote->getLiteral();
            $paired  = $quote->data->get('paired', false);
            if (! $paired && $literal === Quote::SINGLE_QUOTE) {
                // Usually an apostrophe, which stays the same whatever the configured quotes are
                $literal = Quote::SINGLE_QUOTE_CLOSER;
            } elseif (! $paired && $literal === Quote::DOUBLE_QUOTE) {
                $literal = $quote->data->get('can_close', false) ? $this->doubleQuoteCloser : $this->doubleQuoteOpener;
            }

            $quote->replaceWith($new = new Text($literal));
            AdjacentTextMerger::mergeWithDirectlyAdjacentNodes($new);
        }
    }

    /**
     * Quotes are paired as in cmark, where the apostrophe in `'I can't go,' he said` closes the quotation.
     * If a later quote that can close is left without a pair, it takes the place of the apostrophe. That's a guess:
     * in `two 'A's in his parents' school`, the later quote is the apostrophe.
     */
    private function moveClosersOffApostrophes(Document $document): void
    {
        $apostrophes = [];
        $query       = (new Query())->where(Query::type(Quote::class))->orWhere(Query::type(AbstractBlock::class));
        foreach ($query->findAll($document) as $node) {
            if (! $node instanceof Quote) {
                // Quotes are never paired across blocks
                $apostrophes = [];
                continue;
            }

            $paired = $node->data->get('paired', false);
            $inWord = $node->data->get('in_word', false);
            if ($paired && $inWord) {
                $apostrophes[] = $node;
            } elseif (! $paired && ! $inWord && $node->getLiteral() === Quote::SINGLE_QUOTE && $node->data->get('can_close', false) && $apostrophes !== []) {
                $apostrophe = \array_pop($apostrophes);
                $node->setLiteral($apostrophe->getLiteral());
                $node->data->set('paired', true);
                $apostrophe->setLiteral(Quote::SINGLE_QUOTE);
                $apostrophe->data->set('paired', false);
            }
        }
    }
}
