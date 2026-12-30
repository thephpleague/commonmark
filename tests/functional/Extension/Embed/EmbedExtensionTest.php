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

use League\CommonMark\ConverterInterface;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\DescriptionList\DescriptionListExtension;
use League\CommonMark\Extension\Embed\EmbedExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Tests\Functional\AbstractLocalDataTestCase;
use League\CommonMark\Tests\Unit\Extension\Embed\FakeAdapter;

final class EmbedExtensionTest extends AbstractLocalDataTestCase
{
    /**
     * {@inheritDoc}
     */
    protected function createConverter(array $config = []): ConverterInterface
    {
        $config['embed']['adapter'] = new FakeAdapter();

        $enableAutolinkExtension = $config['enable_autolinks'] ?? false;
        unset($config['enable_autolinks']);

        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new EmbedExtension());

        if ($enableAutolinkExtension) {
            $environment->addExtension(new AutolinkExtension());
        }

        return new MarkdownConverter($environment);
    }

    /**
     * {@inheritDoc}
     */
    public static function dataProvider(): iterable
    {
        yield from self::loadTests(__DIR__ . '/data');
    }

    public function testWithDescriptionLists(): void
    {
        $environment = new Environment(['embed' => ['adapter' => new FakeAdapter()]]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DescriptionListExtension());
        $environment->addExtension(new EmbedExtension());
        $converter = new MarkdownConverter($environment);

        $embed = "<iframe class=\"embed\" src=\"https://example.com/video\"></iframe>\n";
        $list  = "<dl>\n<dt>Term</dt>\n<dd><h1>Heading</h1>";

        $this->assertSame(
            $list . "</dd>\n</dl>\n" . $embed,
            $converter->convert("Term\n: # Heading\nhttps://example.com/video")->getContent()
        );
        $this->assertSame(
            $list . "\nhttps://example.com/video</dd>\n</dl>\n",
            $converter->convert("Term\n: # Heading\n  https://example.com/video")->getContent()
        );
        // The embed takes precedence over a description term
        $this->assertSame(
            "<h1>Heading</h1>\n" . $embed . "<p>: Not a description</p>\n",
            $converter->convert("# Heading\nhttps://example.com/video\n: Not a description")->getContent()
        );
    }
}
