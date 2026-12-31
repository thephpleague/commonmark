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
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\Block\AbstractBlockContinueParser;
use League\CommonMark\Parser\Block\BlockContinue;
use League\CommonMark\Parser\Block\BlockContinueParserInterface;
use League\CommonMark\Parser\Block\BlockStart;
use League\CommonMark\Parser\Block\BlockStartParserInterface;
use League\CommonMark\Parser\Cursor;
use League\CommonMark\Parser\MarkdownParserStateInterface;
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
        $this->assertSame(
            "<dl>\n<dt>Term</dt>\n<dd>https://example.com/1</dd>\n<dd><h1>Heading</h1></dd>\n</dl>\n<iframe class=\"embed\" src=\"https://example.com/2\"></iframe>\n",
            $converter->convert("Term\n: https://example.com/1\n: # Heading\nhttps://example.com/2")->getContent()
        );
    }

    public function testDoesNotInterruptTables(): void
    {
        $environment = new Environment(['embed' => ['adapter' => new FakeAdapter()]]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new EmbedExtension());

        $this->assertStringContainsString(
            "<tr>\n<td>https://example.com/video</td>\n</tr>\n</tbody>\n</table>",
            (new MarkdownConverter($environment))->convert("| a |\n|---|\n| b |\nhttps://example.com/video")->getContent()
        );
    }

    public function testDoesNotInterruptParagraphsFromCustomParsers(): void
    {
        $environment = new Environment(['embed' => ['adapter' => new FakeAdapter()]]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new EmbedExtension());
        $environment->addBlockStartParser(new class implements BlockStartParserInterface {
            public function tryStart(Cursor $cursor, MarkdownParserStateInterface $parserState): ?BlockStart
            {
                if ($cursor->match('/^!!/') === null) {
                    return BlockStart::none();
                }

                return BlockStart::of(new class extends AbstractBlockContinueParser {
                    private Paragraph $block;

                    public function __construct()
                    {
                        $this->block = new Paragraph();
                    }

                    public function getBlock(): Paragraph
                    {
                        return $this->block;
                    }

                    public function tryContinue(Cursor $cursor, BlockContinueParserInterface $activeBlockParser): ?BlockContinue
                    {
                        return $cursor->isBlank() ? BlockContinue::none() : BlockContinue::at($cursor);
                    }

                    public function addLine(string $line): void
                    {
                        $this->block->appendChild(new Text($line . '|'));
                    }
                })->at($cursor);
            }
        }, 500);

        $this->assertSame(
            "<p>one|https://example.com/video|two|</p>\n",
            (string) (new MarkdownConverter($environment))->convert("!!one\nhttps://example.com/video\ntwo")
        );
    }
}
