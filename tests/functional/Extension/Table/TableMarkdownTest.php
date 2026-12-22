<?php

declare(strict_types=1);

/*
 * This is part of the league/commonmark package.
 *
 * (c) Martin Hasoň <martin.hason@gmail.com>
 * (c) Webuni s.r.o. <info@webuni.cz>
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace League\CommonMark\Tests\Functional\Extension\Table;

use League\CommonMark\ConverterInterface;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Tests\Functional\AbstractLocalDataTestCase;

/**
 * @internal
 */
final class TableMarkdownTest extends AbstractLocalDataTestCase
{
    /**
     * @param array<string, mixed> $config
     */
    protected function createConverter(array $config = []): ConverterInterface
    {
        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());

        return new MarkdownConverter($environment);
    }

    /**
     * {@inheritDoc}
     */
    public static function dataProvider(): iterable
    {
        yield from self::loadTests(__DIR__ . '/md');
    }

    public function testStartEndLinesProperlySet(): void
    {
        $markdown = <<<MD

## Tabelle

| Datum | Programm | Ort |
| --- | --- | --- |
| 22. Mai | Anreise | Eichberg |
| 23. Mai | Programm | Eichberg |
MD;

        $environment = new Environment([]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());

        $parser = new MarkdownParser($environment);
        $doc    = $parser->parse($markdown);

        $table = $doc->lastChild();
        $this->assertInstanceOf(Table::class, $table);
        $this->assertSame(4, $table->getStartLine());
        $this->assertSame(7, $table->getEndLine());
    }

    public function testAutocompletedCellLimitIsSharedByAllTablesInTheDocument(): void
    {
        $converter = $this->createConverter(['table' => ['max_autocompleted_cells' => 3]]);

        // The first table uses two of the three cells, leaving one for the table inside the block quote
        $html = $converter->convert("a|b|c\n-|-|-\n1\n\n> a|b|c\n> -|-|-\n> 2\n> 3|4|5\n\na|b\n-|-\n6\n7|8\n")->getContent();

        $this->assertSame([
            ['1', '', ''],
            ['2', ''],
            ['3', '4', '5'],
            ['6'],
            ['7', '8'],
        ], $this->getBodyRows($html));
    }

    public function testAutocompletedCellLimitStartsOverForEachDocument(): void
    {
        $converter = $this->createConverter(['table' => ['max_autocompleted_cells' => 1]]);
        $markdown  = "a|b\n-|-\n1\n2\n";

        $this->assertSame([['1', ''], ['2']], $this->getBodyRows($converter->convert($markdown)->getContent()));
        $this->assertSame([['1', ''], ['2']], $this->getBodyRows($converter->convert($markdown)->getContent()));
    }

    public function testNoCellsAreAutocompletedWhenTheLimitIsZero(): void
    {
        $converter = $this->createConverter(['table' => ['max_autocompleted_cells' => 0]]);

        $this->assertSame([['1'], ['2', '3']], $this->getBodyRows($converter->convert("a|b\n-|-\n1\n2|3\n")->getContent()));
    }

    /**
     * @return list<list<string>>
     */
    private function getBodyRows(string $html): array
    {
        \preg_match_all('~<tr>\n((?:<td>[^<]*</td>\n)*)</tr>~', $html, $rows);

        return \array_values(\array_map(static function (string $row): array {
            \preg_match_all('~<td>([^<]*)</td>~', $row, $cells);

            return $cells[1];
        }, \array_filter($rows[1])));
    }
}
