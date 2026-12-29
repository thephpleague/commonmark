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

use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\AbstractWebResource;
use League\CommonMark\Node\Inline\AdjacentTextMerger;
use League\CommonMark\Node\Inline\Text;

/**
 * Links the marked addresses whose underscores closed emphasis, and removes the markers
 *
 * @internal
 */
final class EmailAutolinkCandidateListener
{
    public function __invoke(DocumentParsedEvent $event): void
    {
        /** @var list<array{EmailAutolinkCandidate, bool}> $candidates */
        $candidates = [];
        $depth      = 0;
        $walker     = $event->getDocument()->walker();
        while ($step = $walker->next()) {
            $node = $step->getNode();
            // The walker doesn't leave nodes without children
            if ($node instanceof AbstractWebResource && $node->hasChildren()) {
                $depth += $step->isEntering() ? 1 : -1;
            } elseif ($node instanceof EmailAutolinkCandidate) {
                $candidates[] = [$node, $depth === 0];
            }
        }

        foreach ($candidates as [$candidate, $canLink]) {
            $address  = $candidate->getAddress();
            $text     = $candidate->next();
            $previous = $candidate->previous();

            // The address starts earlier if an underscore before it didn't open emphasis, as in "_a \_foo@example.com_"
            $isPartial = $previous instanceof Text && \substr($previous->getLiteral(), -1) === '_';

            // Unless they closed emphasis, the underscores are still at the end of the text. It can also differ if
            // something else in the address was parsed, such as a mention.
            if ($canLink && ! $isPartial && $text instanceof Text && $text->getLiteral() === $address) {
                $text->detach();
                $candidate->replaceWith(EmailAutolinkParser::createLink($address));
                continue;
            }

            $candidate->detach();
            if ($previous instanceof Text) {
                AdjacentTextMerger::mergeWithDirectlyAdjacentNodes($previous);
            }
        }
    }
}
