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

    /**
     * @dataProvider providePlaceholdersStartingWithLetters
     */
    #[DataProvider('providePlaceholdersStartingWithLetters')]
    public function testPlaceholderCanStartWithALetter(string $placeholder, string $markdown): void
    {
        $convert = fn (string $placeholder, string $markdown): string => $this->createConverter([
            'table_of_contents' => ['position' => 'placeholder', 'placeholder' => $placeholder],
        ])->convert($markdown . "\n\n# Alpha\n")->getContent();

        $expected = $convert('[TOC]', \str_replace($placeholder, '[TOC]', $markdown));

        $this->assertStringContainsString('class="table-of-contents"', $expected);
        $this->assertSame($expected, $convert($placeholder, $markdown));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function providePlaceholdersStartingWithLetters(): iterable
    {
        yield 'single word' => ['TOC', 'TOC'];
        yield 'several words' => ['Table of contents', 'Table of contents'];
        yield 'non-ASCII letters' => ['目次', '目次'];
        yield 'with surrounding whitespace' => ['TOC', '   TOC '];
        yield 'in a list item' => ['TOC', '- TOC'];
        yield 'after a paragraph' => ['TOC', "Intro.\nTOC"];
        yield 'above a setext heading underline' => ['TOC', "TOC\n---"];
    }

    public function testLineOnlyStartingWithThePlaceholderIsNotReplaced(): void
    {
        $html = $this->createConverter([
            'table_of_contents' => ['position' => 'placeholder', 'placeholder' => 'TOC'],
        ])->convert("TOC below\n\n# Alpha\n")->getContent();

        $this->assertStringNotContainsString('class="table-of-contents"', $html);
        $this->assertStringContainsString('<p>TOC below</p>', $html);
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

    /**
     * @dataProvider providePositionsWithoutPermalinkAnchors
     */
    #[DataProvider('providePositionsWithoutPermalinkAnchors')]
    public function testHeadingsWithAnIdButNoPermalinkAnchorAreListed(string $position, string $markdown, string $expected): void
    {
        $converter = $this->createConverter([
            'heading_permalink' => ['insert' => 'none', 'apply_id_to_heading' => true],
            'table_of_contents' => ['position' => $position, 'placeholder' => '[TOC]'],
        ]);

        $this->assertSame($expected, $converter->convert($markdown)->getContent());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function providePositionsWithoutPermalinkAnchors(): iterable
    {
        $toc      = "<ul class=\"table-of-contents\">\n<li><a href=\"#content-alpha\">Alpha</a>\n<ul>\n<li><a href=\"#content-bravo\">Bravo</a></li>\n</ul>\n</li>\n</ul>\n";
        $intro    = "<p>Intro.</p>\n";
        $headings = "<h1 id=\"content-alpha\">Alpha</h1>\n<h2 id=\"content-bravo\">Bravo</h2>\n";

        yield 'top' => ['top', "Intro.\n\n# Alpha\n\n## Bravo\n", $toc . $intro . $headings];
        yield 'before headings' => ['before-headings', "Intro.\n\n# Alpha\n\n## Bravo\n", $intro . $toc . $headings];
        yield 'placeholder' => ['placeholder', "Intro.\n\n[TOC]\n\n# Alpha\n\n## Bravo\n", $intro . $toc . $headings];
    }

    public function testRelativeNormalizationKeepsSiblingsInOneOrderedList(): void
    {
        $converter = $this->createConverter([
            'table_of_contents' => ['position' => 'top', 'normalize' => 'relative', 'style' => 'ordered'],
        ]);

        $html = $converter->convert("## Alpha\n\n#### Bravo\n\n### Charlie\n")->getContent();

        // Bravo and Charlie are both children of Alpha, so they must share a
        // single list - splitting them would restart the numbering at 1
        $this->assertStringContainsString(
            "<ol>\n<li><a href=\"#content-bravo\">Bravo</a></li>\n<li><a href=\"#content-charlie\">Charlie</a></li>\n</ol>",
            $html
        );
    }

    public function testHeadingsWithNothingToLinkToAreNotListed(): void
    {
        $converter = $this->createConverter(['heading_permalink' => ['insert' => 'none']]);

        $this->assertSame("<h1>Alpha</h1>\n", $converter->convert('# Alpha')->getContent());
    }
}
