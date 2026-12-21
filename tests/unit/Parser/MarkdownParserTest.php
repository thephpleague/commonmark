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
use League\CommonMark\Input\MarkdownInputInterface;
use League\CommonMark\Parser\MarkdownParser;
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
}
