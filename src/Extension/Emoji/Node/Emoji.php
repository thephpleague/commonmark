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

namespace League\CommonMark\Extension\Emoji\Node;

use League\CommonMark\Exception\InvalidArgumentException;
use League\CommonMark\Node\Inline\AbstractStringContainer;

final class Emoji extends AbstractStringContainer
{
    /** @psalm-readonly */
    private ?string $shortcode;

    /** @psalm-readonly */
    private bool $hasUnicode;

    public function __construct(?string $shortcode, ?string $unicode = null)
    {
        if ($shortcode === null && $unicode === null) {
            throw new InvalidArgumentException('An emoji must have a shortcode or Unicode characters');
        }

        parent::__construct($unicode ?? ':' . $shortcode . ':');

        $this->shortcode  = $shortcode;
        $this->hasUnicode = $unicode !== null;
    }

    /**
     * The provider's shortcode without surrounding colons, or null if none is known
     */
    public function getShortcode(): ?string
    {
        return $this->shortcode;
    }

    /**
     * The Unicode characters, or null for a custom emoji
     */
    public function getUnicode(): ?string
    {
        return $this->hasUnicode ? $this->getLiteral() : null;
    }
}
