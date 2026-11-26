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
use League\CommonMark\Exception\UnexpectedEncodingException;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\CommonMark\Parser\Inline\CloseBracketParser;
use League\CommonMark\Extension\CommonMark\Parser\Inline\OpenBracketParser;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;
use League\CommonMark\Parser\InlineParserEngine;
use League\CommonMark\Reference\ReferenceMap;
use League\CommonMark\Tests\Unit\Parser\Inline\FakeInlineParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess as SeparateProcess;
use PHPUnit\Framework\TestCase;

final class InlineParserEngineTest extends TestCase
{
    public function testParseWithDefaultPriorityOrder(): void
    {
        $colorParser      = new FakeInlineParser(InlineParserMatch::string('brown'));
        $adjectiveParser  = new FakeInlineParser(InlineParserMatch::oneOf('quick', 'brown', 'lazy'));
        $fiveLetterParser = new FakeInlineParser(InlineParserMatch::regex('\b\w{5}\b'));

        $environment = new Environment();
        $environment->addInlineParser($colorParser);
        $environment->addInlineParser($adjectiveParser);
        $environment->addInlineParser($fiveLetterParser);

        $engine    = new InlineParserEngine($environment, new ReferenceMap());
        $paragraph = new Paragraph();
        $engine->parse('The quick brown fox jumps over the lazy dog', $paragraph);

        $this->assertSame(['brown'], $colorParser->getMatches());
        $this->assertSame(['quick', 'lazy'], $adjectiveParser->getMatches());
        $this->assertSame(['jumps'], $fiveLetterParser->getMatches());
    }

    public function testParseWithDifferentPriorityOrder(): void
    {
        $colorParser      = new FakeInlineParser(InlineParserMatch::string('brown'));
        $adjectiveParser  = new FakeInlineParser(InlineParserMatch::oneOf('quick', 'brown', 'lazy'));
        $fiveLetterParser = new FakeInlineParser(InlineParserMatch::regex('\b\w{5}\b'));

        $environment = new Environment();
        $environment->addInlineParser($colorParser, 100);
        $environment->addInlineParser($adjectiveParser, -100);
        $environment->addInlineParser($fiveLetterParser);

        $engine    = new InlineParserEngine($environment, new ReferenceMap());
        $paragraph = new Paragraph();
        $engine->parse('The quick brown fox jumps over the lazy dog', $paragraph);

        $this->assertSame(['brown'], $colorParser->getMatches());
        $this->assertSame(['lazy'], $adjectiveParser->getMatches());
        $this->assertSame(['quick', 'jumps'], $fiveLetterParser->getMatches());
    }

    public function testParseWithNoInlineParsers(): void
    {
        $environment = new Environment();
        $engine      = new InlineParserEngine($environment, new ReferenceMap());
        $paragraph   = new Paragraph();
        $engine->parse('The quick brown fox jumps over the lazy dog', $paragraph);

        $this->assertCount(1, $paragraph->children());
        $child = $paragraph->firstChild();
        $this->assertInstanceOf(Text::class, $child);
        $this->assertSame('The quick brown fox jumps over the lazy dog', $child->getLiteral());
    }

    public function testNoMatchesWithAnEmptyOrPlainCell(): void
    {
        $environment = new Environment();
        $environment->addInlineParser(new FakeInlineParser(InlineParserMatch::string('!')));
        $engine    = new InlineParserEngine($environment, new ReferenceMap());
        $paragraph = new Paragraph();

        $engine->parse(" \t ", $paragraph);
        $this->assertFalse($paragraph->hasChildren());

        $engine->parse('  café 中文  ', $paragraph);
        $this->assertCount(1, $paragraph->children());
        $this->assertSame('café 中文', $paragraph->firstChild()->getLiteral());
    }

    public function testNoMatchesStillMergesExistingText(): void
    {
        $paragraph = new Paragraph();
        $paragraph->appendChild(new Text('a'));
        $paragraph->appendChild(new Text('b'));

        (new InlineParserEngine(new Environment(), new ReferenceMap()))->parse('c', $paragraph);

        $this->assertCount(1, $paragraph->children());
        $this->assertSame('abc', $paragraph->firstChild()->getLiteral());
    }

    public function testNoMatchesStillRejectsInvalidUtf8(): void
    {
        $engine = new InlineParserEngine(new Environment(), new ReferenceMap());

        $this->expectException(UnexpectedEncodingException::class);
        $engine->parse("\xff", new Paragraph());
    }

    /**
     * @dataProvider provideInvalidUtf8
     */
    #[DataProvider('provideInvalidUtf8')]
    public function testParseRejectsInvalidUtf8(string $contents, bool $hasChildren): void
    {
        $environment = new Environment();
        $environment->addInlineParser(new FakeInlineParser(InlineParserMatch::string('*')));
        $paragraph = new Paragraph();
        if ($hasChildren) {
            $paragraph->appendChild(new Text('a'));
        }

        $this->expectException(UnexpectedEncodingException::class);
        (new InlineParserEngine($environment, new ReferenceMap()))->parse($contents, $paragraph);
    }

    /**
     * @return iterable<array{string, bool}>
     */
    public static function provideInvalidUtf8(): iterable
    {
        foreach (["\xff", "caf\xc3", "*em*\xff"] as $contents) {
            yield [$contents, false];
            yield [$contents, true];
        }
    }

    public function testBuiltInParsersFlagUnmatchedTextDelimiters(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $engine = new InlineParserEngine($environment, new ReferenceMap());

        foreach (['*literal', '[literal', '![literal'] as $markdown) {
            $paragraph = new Paragraph();
            $engine->parse($markdown, $paragraph);

            $text = $paragraph->firstChild();
            $this->assertInstanceOf(Text::class, $text);
            $this->assertSame($markdown, $text->getLiteral());
            $this->assertTrue($text->isDelimiter);
            $this->assertFalse($text->data->has('delim'));
        }
    }

    public function testParseWithMultipleMatchesAtMultibyteOffsets(): void
    {
        $parser = new FakeInlineParser(InlineParserMatch::oneOf('!', '?'));

        $environment = new Environment();
        $environment->addInlineParser($parser);

        $engine    = new InlineParserEngine($environment, new ReferenceMap());
        $paragraph = new Paragraph();
        $engine->parse('é!中?😀!', $paragraph);

        $this->assertSame(['!', '?', '!'], $parser->getMatches());
        $this->assertSame('é!中?😀!', $paragraph->firstChild()->getLiteral());
    }

    public function testRegexThatMatchesBeforeThePreviousMatchEnds(): void
    {
        // \K inside a lookbehind lets a match start before the previous one ended
        if (@\preg_match('/(?<=\Kx)y/', '') === false) {
            $this->markTestSkipped('This PCRE version does not allow \K in lookarounds');
        }

        [$calls, $text] = self::parseWithRecordingParser('(?<=\Kx)y|(?=x)|x', 'éxy');

        $this->assertSame([[1, ''], [1, 'x'], [1, 'xy']], $calls);
        $this->assertSame('éxy', $text);
    }

    public function testRegexThatMatchesTwiceAtOnePosition(): void
    {
        [$calls, $text] = self::parseWithRecordingParser('(?=x)|x', 'éx');

        $this->assertSame([[1, ''], [1, 'x']], $calls);
        $this->assertSame('éx', $text);
    }

    public function testRegexThatFailsPartWayThroughTheLineIsIgnored(): void
    {
        $limit = \ini_get('pcre.backtrack_limit');
        \ini_set('pcre.backtrack_limit', '100');

        try {
            // "a" matches before the regex hits the backtracking limit, but a regex that fails is ignored for the whole line
            [$calls, $text] = self::parseWithRecordingParser('a|(?:x+x+)+y', 'a ' . \str_repeat('x', 30));
        } finally {
            \ini_set('pcre.backtrack_limit', (string) $limit);
        }

        $this->assertSame([], $calls);
        $this->assertSame('a ' . \str_repeat('x', 30), $text);
    }

    /**
     * Parses a line with one inline parser that records each call and never parses anything
     *
     * @return array{list<array{int, string}>, string} the [position, full match] of each call, and the resulting text
     */
    private static function parseWithRecordingParser(string $regex, string $line): array
    {
        $parser = new class ($regex) implements InlineParserInterface {
            /** @var list<array{int, string}> */
            public array $calls = [];

            private string $regex;

            public function __construct(string $regex)
            {
                $this->regex = $regex;
            }

            public function getMatchDefinition(): InlineParserMatch
            {
                return InlineParserMatch::regex($this->regex);
            }

            public function parse(InlineParserContext $inlineContext): bool
            {
                $this->calls[] = [$inlineContext->getCursor()->getPosition(), $inlineContext->getFullMatch()];

                return false;
            }
        };

        $environment = new Environment();
        $environment->addInlineParser($parser);

        $paragraph = new Paragraph();
        (new InlineParserEngine($environment, new ReferenceMap()))->parse($line, $paragraph);

        $text = $paragraph->firstChild();
        \assert($text instanceof Text);

        return [$parser->calls, $text->getLiteral()];
    }

    /**
     * @see https://github.com/thephpleague/commonmark/issues/951
     *
     * @runInSeparateProcess to avoid polluting the global environment
     */
    #[SeparateProcess]
    public function testMultibyteDetectionRegressionFromIssue951(): void
    {
        \mb_internal_encoding('iso-8859-1'); // @phpstan-ignore-line

        $environment = new Environment();
        $environment->addInlineParser(new CloseBracketParser(), 30);
        $environment->addInlineParser(new OpenBracketParser(), 20);

        $engine    = new InlineParserEngine($environment, new ReferenceMap());
        $paragraph = new Paragraph();
        $engine->parse('AAA ÀÀ [label](https://url)', $paragraph);

        $this->assertCount(2, $paragraph->children());

        $text = $paragraph->firstChild();
        $this->assertInstanceOf(Text::class, $text);
        $this->assertSame('AAA ÀÀ ', $text->getLiteral());

        $link = $paragraph->lastChild();
        $this->assertInstanceOf(Link::class, $link);
        $this->assertSame('label', $link->firstChild()->getLiteral());
        $this->assertSame('https://url', $link->getUrl());
    }
}
