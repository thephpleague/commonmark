<?php

declare(strict_types=1);

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * Original code based on the CommonMark JS reference parser (https://bitly.com/commonmark-js)
 *  - (c) John MacFarlane
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace League\CommonMark\Tests\Unit\Reference;

use League\CommonMark\Exception\UnexpectedEncodingException;
use League\CommonMark\Reference\ReferenceInterface;
use League\CommonMark\Reference\ReferenceParser;
use PHPUnit\Framework\TestCase;

final class ReferenceParserTest extends TestCase
{
    public function testDefinitionAfterParagraphTextRemainsLiteral(): void
    {
        $parser = new ReferenceParser();
        $parser->parse('Привет');
        $parser->parse('[foo]: /url');

        $this->assertSame([], $this->getReferences($parser));
        $this->assertSame("Привет\n[foo]: /url", $parser->getParagraphContent());
    }

    public function testEmptyLineBeforeIndentedMultilineDefinition(): void
    {
        $parser = new ReferenceParser();
        $parser->parse('');
        $parser->parse(" \t[foo]:");
        $parser->parse('/url');
        $parser->parse('"title"');

        $references = $this->getReferences($parser);
        $this->assertCount(1, $references);
        $this->assertSame('/url', $references[0]->getDestination());
        $this->assertSame('title', $references[0]->getTitle());
        $this->assertSame('', $parser->getParagraphContent());
    }

    public function testInvalidEncodingInParagraphStillThrows(): void
    {
        $parser = new ReferenceParser();
        $parser->parse('text');

        $this->expectException(UnexpectedEncodingException::class);
        $parser->parse("\xff");
    }

    public function testUnclosedTitleIsNotUsed(): void
    {
        $parser = new ReferenceParser();
        $parser->parse('[foo]: /url');
        $parser->parse('"unclosed');

        $references = $this->getReferences($parser);

        $this->assertCount(1, $references);
        $this->assertSame('foo', $references[0]->getLabel());
        $this->assertSame('/url', $references[0]->getDestination());
        $this->assertSame('', $references[0]->getTitle());
        $this->assertSame('"unclosed', $parser->getParagraphContent());
    }

    public function testTitleFollowedByOtherTextIsNotUsed(): void
    {
        $parser = new ReferenceParser();
        $parser->parse('[foo]: /url');
        $parser->parse('"title" ok');

        $references = $this->getReferences($parser);

        $this->assertCount(1, $references);
        $this->assertSame('', $references[0]->getTitle());
        $this->assertSame('"title" ok', $parser->getParagraphContent());
    }

    public function testParenthesizedTitleCannotContainUnescapedOpeningParen(): void
    {
        $parser = new ReferenceParser();
        $parser->parse('[foo]: /url');
        $parser->parse('(foo(bar)');

        $references = $this->getReferences($parser);

        $this->assertCount(1, $references);
        $this->assertSame('', $references[0]->getTitle());
        $this->assertSame('(foo(bar)', $parser->getParagraphContent());
    }

    public function testGettingReferencesKeepsATitleThatIsStillOpen(): void
    {
        $parser = new ReferenceParser();
        $parser->parse('[first]: /one "good"');
        $parser->parse('[second]: /two "multi');

        $this->assertCount(1, $this->getReferences($parser));

        $parser->parse('line"');

        $references = $this->getReferences($parser);

        $this->assertCount(2, $references);
        $this->assertSame('second', $references[1]->getLabel());
        $this->assertSame("multi\nline", $references[1]->getTitle());
        $this->assertSame('', $parser->getParagraphContent());
    }

    public function testTextAfterDestinationOnSameLineIsNotADefinition(): void
    {
        $parser = new ReferenceParser();
        $parser->parse('[foo]: /url [bar]: /other');

        $this->assertCount(0, $this->getReferences($parser));
        $this->assertSame('[foo]: /url [bar]: /other', $parser->getParagraphContent());
    }

    /**
     * @return ReferenceInterface[]
     */
    private function getReferences(ReferenceParser $parser): array
    {
        $references = [];
        foreach ($parser->getReferences() as $reference) {
            $references[] = $reference;
        }

        return $references;
    }
}
