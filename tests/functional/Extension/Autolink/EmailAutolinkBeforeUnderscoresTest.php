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

namespace League\CommonMark\Tests\Functional\Extension\Autolink;

use League\CommonMark\Delimiter\DelimiterInterface;
use League\CommonMark\Delimiter\Processor\DelimiterProcessorInterface;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\Autolink\EmailAutolinkCandidate;
use League\CommonMark\Extension\Autolink\EmailAutolinkParser;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Extension\DefaultAttributes\DefaultAttributesExtension;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Highlight\HighlightExtension;
use League\CommonMark\Extension\Mention\MentionExtension;
use League\CommonMark\Extension\SmartPunct\SmartPunctExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\AbstractStringContainer;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\MarkdownParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Whether the underscores after an address close emphasis is only known once the delimiters are processed
 */
final class EmailAutolinkBeforeUnderscoresTest extends TestCase
{
    private const LINK = '<a href="mailto:foo@example.com">foo@example.com</a>';

    /**
     * @dataProvider provideConfigurations
     *
     * @param array<string, mixed> $config
     */
    #[DataProvider('provideConfigurations')]
    public function testDisabledEmphasisDoesNotAffectAddresses(array $config, string $input, string $expected): void
    {
        $this->assertSame($expected, $this->convert($input, [], $config));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function provideConfigurations(): iterable
    {
        yield 'no emphasis' => [['commonmark' => ['enable_em' => false]], '_foo@example.com_', '<p>_foo@example.com_</p>'];
        yield 'no strong emphasis' => [['commonmark' => ['enable_strong' => false]], '__foo@example.com__', '<p>__foo@example.com__</p>'];
        yield 'strong emphasis only' => [['commonmark' => ['enable_em' => false]], '__foo@example.com__', '<p><strong>' . self::LINK . '</strong></p>'];
        yield 'no underscores' => [['commonmark' => ['use_underscore' => false]], '_foo@example.com_', '<p>_foo@example.com_</p>'];
    }

    /**
     * @dataProvider provideExtensions
     *
     * @param list<ExtensionInterface> $extensions
     * @param array<string, mixed>     $config
     */
    #[DataProvider('provideExtensions')]
    public function testWithOtherExtensions(array $extensions, string $input, string $expected, array $config = []): void
    {
        $this->assertSame($expected, $this->convert($input, $extensions, $config));
    }

    /**
     * @return iterable<string, array<mixed>>
     */
    public static function provideExtensions(): iterable
    {
        yield 'opener removed by strikethrough' => [[new StrikethroughExtension()], '~~_a~~ foo@example.com_', '<p><del>_a</del> foo@example.com_</p>'];
        yield 'opener removed by highlight' => [[new HighlightExtension()], '==_a== foo@example.com_', '<p><mark>_a</mark> foo@example.com_</p>'];
        yield 'inside strikethrough' => [[new StrikethroughExtension()], '~~_foo@example.com_~~', '<p><del><em>' . self::LINK . '</em></del></p>'];
        yield 'smart quotes' => [[new SmartPunctExtension()], '"_foo@example.com_" "foo@example.com_"', '<p>“<em>' . self::LINK . '</em>” “foo@example.com_”</p>'];
        yield 'smart punctuation in an address' => [[new SmartPunctExtension()], 'a--b@example.com_', '<p>a–b@example.com_</p>'];
        yield 'table cells' => [[new TableExtension()], "|_foo@example.com_|foo@example.com_|\n|-|-|", "<table>\n<thead>\n<tr>\n<th><em>" . self::LINK . "</em></th>\n<th>foo@example.com_</th>\n</tr>\n</thead>\n</table>"];
        yield 'smart punctuation in an address in emphasis' => [[new SmartPunctExtension()], '_a--b@example.com_', '<p><em>a–b@example.com</em></p>'];
        yield 'www link in an address' => [[], 'www.example.com-a@example.com_', '<p><a href="http://www.example.com-a">www.example.com-a</a>@example.com_</p>'];
        yield 'address in a link' => [[], '[_foo@example.com_](/a) ![_foo@example.com_](/b)', '<p><a href="/a"><em>foo@example.com</em></a> <img src="/b" alt="foo@example.com" /></p>'];
        yield 'address after an empty link' => [[], '[](/a) _foo@example.com_', '<p><a href="/a"></a> <em>' . self::LINK . '</em></p>'];
        yield 'address after a link' => [[], '[_a_](/a) _foo@example.com_', '<p><a href="/a"><em>a</em></a> <em>' . self::LINK . '</em></p>'];
        yield 'mention in an address' => [
            [new MentionExtension()],
            'See .@bob.com_',
            '<p>See .<a href="/bob">@bob</a>.com_</p>',
            ['mentions' => ['x' => ['prefix' => '@', 'pattern' => '[a-z]+', 'generator' => '/%s']]],
        ];

        yield 'attributes after emphasis' => [[new AttributesExtension()], '_foo@example.com_{.a}', '<p><em class="a">' . self::LINK . '</em></p>'];
        yield 'attributes for the paragraph' => [[new AttributesExtension()], "{.a}\nfoo@example.com_", '<p class="a">foo@example.com_</p>'];

        yield 'heading permalinks' => [
            [new HeadingPermalinkExtension()],
            '# a foo@example.com_ b',
            '<h1><a id="content-a-fooexamplecom-b" href="#content-a-fooexamplecom-b" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">¶</a>a foo@example.com_ b</h1>',
        ];
    }

    public function testListenersOfExtensionsAddedEarlierSeeTheLinks(): void
    {
        $environment = new Environment(['default_attributes' => [Link::class => ['class' => 'a']]]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new DefaultAttributesExtension());
        $environment->addExtension(new AutolinkExtension());

        $html = (string) (new MarkdownConverter($environment))->convert('_foo@example.com_');

        $this->assertSame('<p><em><a class="a" href="mailto:foo@example.com">foo@example.com</a></em></p>', \trim($html));
    }

    public function testInFootnotes(): void
    {
        $html = $this->convert("a[^1] b[^2]\n\n[^1]: _foo@example.com_\n\n[^2]: foo@example.com_", [new FootnoteExtension()]);

        $this->assertStringContainsString('<p><em>' . self::LINK . '</em>&nbsp;', $html);
        $this->assertStringContainsString('<p>foo@example.com_&nbsp;', $html);
    }

    public function testWithCustomDelimiterProcessor(): void
    {
        $processor = new class () implements DelimiterProcessorInterface {
            public function getOpeningCharacter(): string
            {
                return '_';
            }

            public function getClosingCharacter(): string
            {
                return '_';
            }

            public function getMinLength(): int
            {
                return 2;
            }

            public function getDelimiterUse(DelimiterInterface $opener, DelimiterInterface $closer): int
            {
                return 2;
            }

            public function process(AbstractStringContainer $opener, AbstractStringContainer $closer, int $delimiterUse): void
            {
                $strong = new Strong('__');
                while (($next = $opener->next()) !== null && $next !== $closer) {
                    $strong->appendChild($next);
                }

                $opener->insertAfter($strong);
            }
        };

        $environment = new Environment(['commonmark' => ['use_underscore' => false]]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addDelimiterProcessor($processor);
        $converter = new MarkdownConverter($environment);

        $this->assertSame('<p><strong>' . self::LINK . '</strong></p>', \trim((string) $converter->convert('__foo@example.com__')));
        $this->assertSame('<p>__a foo@example.com_</p>', \trim((string) $converter->convert('__a foo@example.com_')));
    }

    public function testParserWithoutTheListenerDoesNotLinkAddressesBeforeUnderscores(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addInlineParser(new EmailAutolinkParser());
        $converter = new MarkdownConverter($environment);

        $this->assertSame('<p>' . self::LINK . '</p>', \trim((string) $converter->convert('foo@example.com')));
        $this->assertSame('<p>foo@example.com_</p>', \trim((string) $converter->convert('foo@example.com_')));
        $this->assertSame('<p><em>foo@example.com</em></p>', \trim((string) $converter->convert('_foo@example.com_')));
    }

    public function testAddressesStayTextIfTheListenerIsSkipped(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->setEventDispatcher(new class () implements EventDispatcherInterface {
            public function dispatch(object $event): object
            {
                return $event;
            }
        });

        $html = (string) (new MarkdownConverter($environment))->convert('foo@example.com_ _foo@example.com_');

        $this->assertSame('<p>foo@example.com_ <em>foo@example.com</em></p>', \trim($html));
    }

    public function testNothingIsLeftBehindInTheDocument(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());

        $document = (new MarkdownParser($environment))->parse("a foo@example.com_ b\n\n_foo@example.com_");

        $paragraph = $document->firstChild();
        $this->assertNotNull($paragraph);
        $this->assertCount(1, $paragraph->children());
        $text = $paragraph->firstChild();
        $this->assertInstanceOf(Text::class, $text);
        $this->assertSame('a foo@example.com_ b', $text->getLiteral());

        foreach ($document->iterator() as $node) {
            $this->assertNotInstanceOf(EmailAutolinkCandidate::class, $node);
        }
    }

    /**
     * @param list<ExtensionInterface> $extensions
     * @param array<string, mixed>     $config
     */
    private function convert(string $input, array $extensions = [], array $config = []): string
    {
        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        foreach ($extensions as $extension) {
            $environment->addExtension($extension);
        }

        return \trim((string) (new MarkdownConverter($environment))->convert($input));
    }
}
