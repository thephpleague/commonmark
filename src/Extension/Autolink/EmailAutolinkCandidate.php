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

use League\CommonMark\Node\Inline\AbstractInline;

/**
 * Temporarily marks where an address starts if it should only be linked when the underscores after it close emphasis
 *
 * @internal
 */
final class EmailAutolinkCandidate extends AbstractInline
{
    /** @psalm-readonly */
    private string $address;

    public function __construct(string $address)
    {
        parent::__construct();

        $this->address = $address;
    }

    public function getAddress(): string
    {
        return $this->address;
    }
}
