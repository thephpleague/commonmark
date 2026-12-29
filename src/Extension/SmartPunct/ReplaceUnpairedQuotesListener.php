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
}
