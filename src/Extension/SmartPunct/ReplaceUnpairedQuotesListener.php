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
use League\CommonMark\Node\Inline\AdjacentTextMerger;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Query;

/**
 * Identifies any lingering Quote nodes that were missing pairs and converts them into Text nodes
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
        $query = (new Query())->where(Query::type(Quote::class));
        foreach ($query->findAll($event->getDocument()) as $quote) {
            \assert($quote instanceof Quote);

            $literal = $quote->getLiteral();
            if ($literal === Quote::SINGLE_QUOTE) {
                // Usually an apostrophe, which stays the same whatever the configured quotes are
                $literal = Quote::SINGLE_QUOTE_CLOSER;
            } elseif ($literal === Quote::DOUBLE_QUOTE) {
                $literal = $quote->data->get('can_close', false) ? $this->doubleQuoteCloser : $this->doubleQuoteOpener;
            }

            $quote->replaceWith($new = new Text($literal));
            AdjacentTextMerger::mergeWithDirectlyAdjacentNodes($new);
        }
    }
}
