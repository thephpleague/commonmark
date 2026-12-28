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

namespace League\CommonMark\Tests\Functional\Extension\Embed;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Embed\EmbedExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Tests\Unit\Extension\Embed\FakeAdapter;
use League\Config\Exception\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MaxEmbedsTest extends TestCase
{
    /**
     * @dataProvider provideLimits
     *
     * @param array<string, mixed> $config
     */
    #[DataProvider('provideLimits')]
    public function testLimitsEmbedsPerDocument(array $config, int $expected): void
    {
        $converter = $this->createConverter($config, $adapter = new FakeAdapter());
        $markdown  = \str_repeat("https://example.com/video\n\n", 500);

        $html = (string) $converter->convert($markdown);

        $this->assertCount($expected, $adapter->getUpdatedEmbeds());
        $this->assertSame($expected, \substr_count($html, '<iframe'));
        $this->assertSame(500 - $expected, \substr_count($html, '<a href="https://example.com/video">'));

        // The limit applies to each document separately
        $converter->convert($markdown);
        $this->assertCount(2 * $expected, $adapter->getUpdatedEmbeds());
    }

    /**
     * @return iterable<array{array<string, mixed>, int}>
     */
    public static function provideLimits(): iterable
    {
        yield 'default' => [[], 20];
        yield 'default with allowed domains' => [['allowed_domains' => ['example.com']], 20];
        yield 'none' => [['max_embeds' => 0], 0];
        yield 'custom' => [['max_embeds' => 30], 30];
        yield 'unlimited' => [['max_embeds' => null], 500];
    }

    public function testUsesTheRemoveFallbackBeyondTheLimit(): void
    {
        $converter = $this->createConverter(['max_embeds' => 1, 'fallback' => 'remove'], new FakeAdapter());

        $this->assertSame(
            "<iframe class=\"embed\" src=\"https://example.com/1\"></iframe>\n<p>text</p>\n",
            (string) $converter->convert("https://example.com/1\n\ntext\n\nhttps://example.com/2")
        );
    }

    public function testDisallowedDomainsDoNotCountTowardsTheLimit(): void
    {
        $converter = $this->createConverter(['max_embeds' => 1, 'allowed_domains' => ['example.com']], $adapter = new FakeAdapter());

        $converter->convert(\str_repeat("https://other.test/video\n\n", 5) . 'https://example.com/video');

        $this->assertCount(1, $adapter->getUpdatedEmbeds());
        $this->assertSame('https://example.com/video', $adapter->getUpdatedEmbeds()[0]->getUrl());
    }

    public function testNegativeLimitIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->createConverter(['max_embeds' => -1], new FakeAdapter())->convert('test');
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createConverter(array $config, FakeAdapter $adapter): MarkdownConverter
    {
        $environment = new Environment(['embed' => ['adapter' => $adapter] + $config]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new EmbedExtension());

        return new MarkdownConverter($environment);
    }
}
