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

namespace League\CommonMark\Tests\Unit\Extension\Embed;

use League\CommonMark\Extension\Embed\Embed;
use League\CommonMark\Extension\Embed\LimitingAdapter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LimitingAdapterTest extends TestCase
{
    /**
     * @dataProvider provideLimits
     */
    #[DataProvider('provideLimits')]
    public function testOnlyPassesTheFirstEmbeds(int $limit, int $expected): void
    {
        $embeds = [new Embed('https://example.com/1'), new Embed('https://example.com/2'), new Embed('https://example.com/3')];

        (new LimitingAdapter($inner = new FakeAdapter(), $limit))->updateEmbeds($embeds);

        $this->assertSame(\array_slice($embeds, 0, $expected), $inner->getUpdatedEmbeds());
    }

    /**
     * @return iterable<array{int, int}>
     */
    public static function provideLimits(): iterable
    {
        yield 'none allowed' => [0, 0];
        yield 'fewer than given' => [2, 2];
        yield 'same as given' => [3, 3];
        yield 'more than given' => [4, 3];
    }
}
