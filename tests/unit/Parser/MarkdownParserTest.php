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

namespace League\CommonMark\Tests\Unit\Parser;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentPreParsedEvent;
use League\CommonMark\Exception\UnexpectedEncodingException;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\DescriptionList\DescriptionListExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Input\MarkdownInput;
use League\CommonMark\Input\MarkdownInputInterface;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\NodeIterator;
use League\CommonMark\Parser\Block\AbstractBlockContinueParser;
use League\CommonMark\Parser\Block\BlockContinue;
use League\CommonMark\Parser\Block\BlockContinueParserInterface;
use League\CommonMark\Parser\Block\BlockContinueParserWithFastPathInterface;
use League\CommonMark\Parser\Block\BlockStart;
use League\CommonMark\Parser\Block\BlockStartParserInterface;
use League\CommonMark\Parser\Cursor;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Parser\MarkdownParserStateInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MarkdownParserTest extends TestCase
{
    public function testParsingWithInvalidUTF8(): void
    {
        $this->expectException(UnexpectedEncodingException::class);

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $docParser = new MarkdownParser($environment);

        $docParser->parse("\x09\xca\xca");
    }

    /**
     * @dataProvider provideCodeBlocksWithInvalidUTF8
     */
    #[DataProvider('provideCodeBlocksWithInvalidUTF8')]
    public function testInvalidUTF8InCodeBlocksIsRejectedWhenTheInputIsNotValidated(string $markdown): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        // MarkdownInput would reject the whole document up front, so swap in one that doesn't validate
        $environment->addEventListener(DocumentPreParsedEvent::class, static function (DocumentPreParsedEvent $event) use ($markdown): void {
            $event->replaceMarkdown(new class ($markdown) implements MarkdownInputInterface {
                private string $content;

                public function __construct(string $content)
                {
                    $this->content = $content;
                }

                public function getContent(): string
                {
                    return $this->content;
                }

                /**
                 * @return iterable<int, string>
                 */
                public function getLines(): iterable
                {
                    foreach (\explode("\n", $this->content) as $i => $line) {
                        yield $i + 1 => $line;
                    }
                }

                public function getLineCount(): int
                {
                    return \substr_count($this->content, "\n") + 1;
                }
            });
        });

        $this->expectException(UnexpectedEncodingException::class);
        $this->expectExceptionMessage('Unexpected encoding - UTF-8 or ASCII was expected');

        (new MarkdownParser($environment))->parse('');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideCodeBlocksWithInvalidUTF8(): iterable
    {
        yield 'fenced' => ["```\n\xff\n```"];
        yield 'indented' => ["    code\n    \xff"];
        yield 'indented blank line' => ["    code\n\n    \xca\xca"];
    }

    /**
     * @dataProvider provideReplacedMarkdown
     */
    #[DataProvider('provideReplacedMarkdown')]
    public function testReferenceExpansionLimitWithReplacedMarkdown(string $original, MarkdownInputInterface $replacement, int $expectedLinks): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addEventListener(DocumentPreParsedEvent::class, static function (DocumentPreParsedEvent $event) use ($replacement): void {
            $event->replaceMarkdown($replacement);
        });

        $links = 0;
        foreach ((new MarkdownParser($environment))->parse($original)->iterator() as $node) {
            $links += $node instanceof Link ? 1 : 0;
        }

        $this->assertSame($expectedLinks, $links);
    }

    /**
     * @return iterable<string, array{string, MarkdownInputInterface, int}>
     */
    public static function provideReplacedMarkdown(): iterable
    {
        // Each link counts as 1,000 bytes towards the limit, which is the document's size but at least 100,000 bytes
        $document = static fn (int $links, int $size): string => \str_pad('[a]: /' . \str_repeat('u', 999) . "\n\n" . \str_repeat("[a]\n", $links) . "\n", $size - 1, "text\n") . "\n";

        yield 'longer document' => ['x', new MarkdownInput($document(150, 150001)), 150];
        yield 'longer document over the limit' => ['x', new MarkdownInput($document(1000, 150001)), 150];
        yield 'same document without a final newline' => [\substr($document(1000, 150000), 0, -1), new MarkdownInput(\substr($document(1000, 150000), 0, -1)), 149];
        yield 'shorter document' => [\str_repeat("text\n", 30000), new MarkdownInput($document(1000, 50000)), 150];
        yield 'longer document below the minimum limit' => ['x', new MarkdownInput($document(1000, 50000)), 100];

        $generated = new class ($document(1000, 150001)) implements MarkdownInputInterface {
            private string $content;

            public function __construct(string $content)
            {
                $this->content = $content;
            }

            public function getContent(): string
            {
                throw new \LogicException('Only the lines are needed');
            }

            /**
             * @return iterable<int, string>
             */
            public function getLines(): iterable
            {
                foreach (\explode("\n", \rtrim($this->content, "\n")) as $i => $line) {
                    yield $i + 1 => $line;
                }
            }

            public function getLineCount(): int
            {
                return \substr_count($this->content, "\n");
            }
        };

        yield 'custom input that generates its lines' => ['x', $generated, 150];
    }

    /**
     * @dataProvider provideFastPathDispatch
     *
     * @param list<string> $expected
     */
    #[DataProvider('provideFastPathDispatch')]
    public function testFastPathIsOnlyOfferedLinesOfATopLevelBlock(string $markdown, array $expected): void
    {
        $calls = new \ArrayObject();

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addBlockStartParser(new class ($calls) implements BlockStartParserInterface {
            /** @var \ArrayObject<int, string> */
            private \ArrayObject $calls;

            /** @param \ArrayObject<int, string> $calls */
            public function __construct(\ArrayObject $calls)
            {
                $this->calls = $calls;
            }

            public function tryStart(Cursor $cursor, MarkdownParserStateInterface $parserState): ?BlockStart
            {
                if ($cursor->getRemainder() !== '@@@') {
                    return BlockStart::none();
                }

                $cursor->advanceToEnd();

                return BlockStart::of(new class ($this->calls) extends AbstractBlockContinueParser implements BlockContinueParserWithFastPathInterface {
                    private AbstractBlock $block;

                    /** @var \ArrayObject<int, string> */
                    private \ArrayObject $calls;

                    /** @param \ArrayObject<int, string> $calls */
                    public function __construct(\ArrayObject $calls)
                    {
                        $this->block = new class extends AbstractBlock {
                        };
                        $this->calls = $calls;
                    }

                    public function getBlock(): AbstractBlock
                    {
                        return $this->block;
                    }

                    public function tryContinue(Cursor $cursor, BlockContinueParserInterface $activeBlockParser): ?BlockContinue
                    {
                        $this->calls[] = 'cursor: ' . $cursor->getRemainder();

                        return BlockContinue::at($cursor);
                    }

                    public function tryContinueWithoutCursor(string $line): bool
                    {
                        $this->calls[] = $line;

                        return true;
                    }
                })->at($cursor);
            }
        }, 1000);

        (new MarkdownParser($environment))->parse($markdown);

        self::assertSame($expected, $calls->getArrayCopy());
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function provideFastPathDispatch(): iterable
    {
        yield 'top level' => ["@@@\nplain\n  more", ['plain', '  more']];
        yield 'block quote' => ["> @@@\n> plain\n> more", ['cursor: plain', 'cursor: more']];
        yield 'list item' => ["- @@@\n  plain\n  more", ['cursor: plain', 'cursor: more']];
    }

    /**
     * @dataProvider provideBlocksThatTakeOverAParagraph
     *
     * @param list<array{string, int, int}> $expected
     */
    #[DataProvider('provideBlocksThatTakeOverAParagraph')]
    public function testLineRangesOfBlocksThatTakeOverAParagraph(string $markdown, array $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new DescriptionListExtension());

        $actual = [];
        foreach ((new MarkdownParser($environment))->parse($markdown)->iterator(NodeIterator::FLAG_BLOCKS_ONLY) as $block) {
            \assert($block instanceof AbstractBlock);
            if (! $block instanceof Document && $block->getStartLine() !== null) {
                $actual[] = [(new \ReflectionClass($block))->getShortName(), $block->getStartLine(), $block->getEndLine()];
            }
        }

        self::assertSame($expected, $actual);
    }

    /**
     * @return iterable<string, array{string, list<array{string, int, int}>}>
     */
    public static function provideBlocksThatTakeOverAParagraph(): iterable
    {
        yield 'table' => ["| a |\n|---|\n| b |", [['Table', 1, 3]]];
        yield 'table after paragraph text' => ["x\ny\n| a |\n|---|\n| b |\n\nz", [['Paragraph', 1, 2], ['Table', 3, 5], ['Paragraph', 7, 7]]];
        yield 'table after a reference definition and text' => ["[r]: /u\nx\n| a |\n|---|", [['Paragraph', 1, 2], ['Table', 3, 4]]];
        yield 'table after only a reference definition' => ["[r]: /u\n| a |\n|---|", [['Table', 1, 3]]];
        yield 'table in a list item' => ["- x\n  | a |\n  |---|", [['ListBlock', 1, 3], ['ListItem', 1, 3], ['Paragraph', 1, 1], ['Table', 2, 3]]];
        yield 'setext heading' => ["x\ny\n===", [['Heading', 1, 3]]];
        yield 'one term' => ["x\n: d", [['DescriptionList', 1, 2], ['DescriptionTerm', 1, 1], ['Description', 2, 2], ['Paragraph', 2, 2]]];
        yield 'several terms' => ["x\ny\n: d", [['DescriptionList', 1, 3], ['DescriptionTerm', 1, 1], ['DescriptionTerm', 2, 2], ['Description', 3, 3], ['Paragraph', 3, 3]]];
        yield 'term after a reference definition' => ["[r]: /u\nx\n: d", [['DescriptionList', 1, 3], ['DescriptionTerm', 2, 2], ['Description', 3, 3], ['Paragraph', 3, 3]]];
        yield 'merged description lists' => [
            "x\n: # d\ny\n: e",
            [['DescriptionList', 1, 4], ['DescriptionTerm', 1, 1], ['Description', 2, 2], ['Heading', 2, 2], ['DescriptionTerm', 3, 3], ['Description', 4, 4], ['Paragraph', 4, 4]],
        ];

        yield 'blank lines after descriptions' => [
            "x\n: d\n\ny\n: e\n\n\nz",
            [['DescriptionList', 1, 5], ['DescriptionTerm', 1, 1], ['Description', 2, 2], ['Paragraph', 2, 2], ['DescriptionTerm', 4, 4], ['Description', 5, 5], ['Paragraph', 5, 5], ['Paragraph', 8, 8]],
        ];

        yield 'empty description' => ["x\n: \n\ny", [['DescriptionList', 1, 2], ['DescriptionTerm', 1, 1], ['Description', 2, 2], ['Paragraph', 4, 4]]];
        yield 'description list after a blank line' => ["x\n\n: d\n: e", [['DescriptionList', 1, 4], ['Description', 3, 3], ['Paragraph', 3, 3], ['Description', 4, 4], ['Paragraph', 4, 4]]];
        yield 'loose description with several lines' => ["x\n\n: d\n  more", [['DescriptionList', 1, 4], ['Description', 3, 4], ['Paragraph', 3, 4]]];
    }
}
