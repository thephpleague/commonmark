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

namespace League\CommonMark\Tests\Unit\Extension\CommonMark\Parser\Block;

use League\CommonMark\Extension\CommonMark\Parser\Block\FencedCodeParser;
use League\CommonMark\Extension\CommonMark\Parser\Block\IndentedCodeParser;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Parser\Block\BlockContinueParserWithFastPathInterface;
use League\CommonMark\Parser\Cursor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The fast path restates rules that tryContinue() owns, so every line it accepts
 * must produce exactly what the cursor path would have produced.
 */
final class CodeBlockFastPathTest extends TestCase
{
    /**
     * @dataProvider provideParsersAndLines
     *
     * @param callable(): BlockContinueParserWithFastPathInterface $factory
     */
    #[DataProvider('provideParsersAndLines')]
    public function testAcceptedLinesMatchTheCursorPath(callable $factory, string $line): void
    {
        $fast = $factory();
        $slow = $factory();

        if (! $fast->tryContinueWithoutCursor($line)) {
            $fast->closeBlock();
            $slow->closeBlock();
            self::assertSame(self::literal($slow), self::literal($fast), 'A rejected line must leave the block untouched');

            return;
        }

        $cursor   = new Cursor($line);
        $continue = $slow->tryContinue(clone $cursor, $slow);
        self::assertNotNull($continue, 'The cursor path does not continue the block on this line');
        self::assertFalse($continue->isFinalize(), 'The cursor path closes the block on this line');
        $state = $continue->getCursorState();
        self::assertNotNull($state);
        $cursor->restoreState($state);
        $slow->addLine($cursor->getRemainder());

        // A sentinel keeps trailing-blank-line trimming from hiding differences
        $fast->addLine('end');
        $slow->addLine('end');
        $fast->closeBlock();
        $slow->closeBlock();

        self::assertSame(self::literal($slow), self::literal($fast));
    }

    /**
     * @return iterable<string, array{callable(): BlockContinueParserWithFastPathInterface, string}>
     */
    public static function provideParsersAndLines(): iterable
    {
        $factories = [
            'indented' => static function (): BlockContinueParserWithFastPathInterface {
                $parser = new IndentedCodeParser();
                $parser->getBlock()->setStartLine(1);
                $parser->addLine('first');

                return $parser;
            },
        ];

        foreach (['`', '~'] as $char) {
            foreach ([0, 2] as $offset) {
                $factories[\sprintf('fence %s offset %d', $char, $offset)] = static function () use ($char, $offset): BlockContinueParserWithFastPathInterface {
                    $parser = new FencedCodeParser(3, $char, $offset);
                    $parser->addLine('info');

                    return $parser;
                };
            }
        }

        $indents  = ['', ' ', '  ', '   ', '    ', '     ', '        ', "\t", " \t", "  \t", "   \t", "    \t", "\t\t", " \t \t", "\r", "    \r", "\u{a0}", "    \u{a0}", "\u{3000}"];
        $contents = ['', 'code', 'é', '```', '~~~', '````  ', '~~~~ x', '`', '~', 'a`b', "x\t", ' ', "\t", "\r", "a\rb", "\u{FFFD}", '日本語 ', '> q', '- li', '<div>'];

        foreach ($factories as $name => $factory) {
            $seen = [];
            foreach ($indents as $indent) {
                foreach ($contents as $content) {
                    $line = $indent . $content;
                    if (isset($seen[$line])) {
                        continue;
                    }

                    $seen[$line] = true;

                    yield $name . ': ' . \json_encode($line) => [$factory, $line];
                }
            }
        }
    }

    private static function literal(BlockContinueParserWithFastPathInterface $parser): string
    {
        $block = $parser->getBlock();
        \assert($block instanceof StringContainerInterface);

        return $block->getLiteral();
    }
}
