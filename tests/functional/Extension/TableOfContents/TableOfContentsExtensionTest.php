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

namespace League\CommonMark\Tests\Functional\Extension\TableOfContents;

use League\CommonMark\ConverterInterface;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Event\DocumentPreRenderEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\TableOfContents\Node\TableOfContents;
use League\CommonMark\Extension\TableOfContents\TableOfContentsExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Tests\Functional\AbstractLocalDataTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class TableOfContentsExtensionTest extends AbstractLocalDataTestCase
{
    /**
     * @param array<string, mixed> $config
     */
    protected function createConverter(array $config = []): ConverterInterface
    {
        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addExtension(new TableOfContentsExtension());

        return new MarkdownConverter($environment);
    }

    /**
     * {@inheritDoc}
     */
    public static function dataProvider(): iterable
    {
        yield from self::loadTests(__DIR__ . '/md');
    }

    /**
     * @return array<string, mixed>
     */
    private static function placeholderConfig(): array
    {
        return ['table_of_contents' => ['position' => 'placeholder', 'placeholder' => '[TOC]']];
    }

    /**
     * @dataProvider providePlaceholdersWithSurroundingWhitespace
     */
    #[DataProvider('providePlaceholdersWithSurroundingWhitespace')]
    public function testWhitespaceAroundThePlaceholderIsIgnored(string $markdown, string $equivalent): void
    {
        $converter = $this->createConverter(self::placeholderConfig());

        $expected = $converter->convert($equivalent . "\n\n# Alpha\n")->getContent();

        $this->assertStringContainsString('class="table-of-contents"', $expected);
        $this->assertSame($expected, $converter->convert($markdown . "\n\n# Alpha\n")->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function providePlaceholdersWithSurroundingWhitespace(): iterable
    {
        yield 'trailing space' => ['[TOC] ', '[TOC]'];
        yield 'trailing spaces and tab' => ["[TOC]  \t", '[TOC]'];
        yield 'indented by one space' => [' [TOC]', '[TOC]'];
        yield 'indented by three spaces, with trailing space' => ['   [TOC] ', '[TOC]'];
        yield 'in a block quote' => ['>  [TOC] ', '> [TOC]'];
        yield 'in a list item' => ['- [TOC] ', '- [TOC]'];
        yield 'after a paragraph' => ["Intro.\n [TOC] ", "Intro.\n[TOC]"];
    }

    /**
     * @dataProvider provideLinesWhichAreNotPlaceholders
     */
    #[DataProvider('provideLinesWhichAreNotPlaceholders')]
    public function testOtherContentOnTheLineIsNotAPlaceholder(string $markdown): void
    {
        $html = $this->createConverter(self::placeholderConfig())->convert($markdown . "\n\n# Alpha\n")->getContent();

        $this->assertStringNotContainsString('class="table-of-contents"', $html);
        $this->assertStringContainsString('[TOC]', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideLinesWhichAreNotPlaceholders(): iterable
    {
        yield 'indented code block' => ['    [TOC]'];
        yield 'indented code block using a tab' => ["\t[TOC]"];
        yield 'text before' => ['See [TOC] '];
        yield 'text after' => [' [TOC] below'];
    }

    public function testDocumentContainsOneTableOfContentsRegardlessOfPlaceholderCount(): void
    {
        $environment = new Environment(self::placeholderConfig());
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addExtension(new TableOfContentsExtension());

        $found = 0;
        $environment->addEventListener(DocumentParsedEvent::class, static function (DocumentParsedEvent $event) use (&$found): void {
            foreach ($event->getDocument()->iterator() as $node) {
                if ($node instanceof TableOfContents) {
                    $found++;
                }
            }
        }, -200);

        $html = (new MarkdownConverter($environment))->convert("[TOC]\n\n# Alpha\n\n[TOC]\n\n# Bravo\n\n[TOC]\n")->getContent();

        $this->assertSame(1, $found);
        $this->assertSame(3, \substr_count($html, 'class="table-of-contents"'));
    }

    public function testTableOfContentsCanBeRepositionedBeforeRendering(): void
    {
        $environment = new Environment(self::placeholderConfig());
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addExtension(new TableOfContentsExtension());

        $environment->addEventListener(DocumentPreRenderEvent::class, static function (DocumentPreRenderEvent $event): void {
            foreach ($event->getDocument()->iterator() as $node) {
                if ($node instanceof TableOfContents) {
                    $node->detach();
                    $event->getDocument()->prependChild($node);

                    return;
                }
            }
        });

        $html = (new MarkdownConverter($environment))->convert("Intro.\n\n[TOC]\n\n# Alpha\n")->getContent();

        $this->assertLessThan(
            \strpos($html, '<p>Intro.</p>'),
            \strpos($html, 'class="table-of-contents"'),
            'The listener should have moved the table of contents above the intro paragraph',
        );
    }
}
