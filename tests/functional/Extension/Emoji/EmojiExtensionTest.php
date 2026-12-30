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

namespace League\CommonMark\Tests\Functional\Extension\Emoji;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Emoji\EmojiExtension;
use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Extension\Emoji\Provider\CallbackEmojiProvider;
use League\CommonMark\Extension\Emoji\Provider\EmojiProviderInterface;
use League\CommonMark\Extension\Emoji\Provider\GitHubEmojiProvider;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Xml\MarkdownToXmlConverter;
use League\Config\Exception\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmojiExtensionTest extends TestCase
{
    /**
     * @dataProvider dataProviderForTestEmoji
     */
    #[DataProvider('dataProviderForTestEmoji')]
    public function testEmoji(string $input, string $expected): void
    {
        $converter = new MarkdownConverter($this->createEnvironment());

        $this->assertSame('<p>' . $expected . "</p>\n", $converter->convert($input)->getContent());
    }

    /**
     * @return iterable<array<string>>
     */
    public static function dataProviderForTestEmoji(): iterable
    {
        yield [':+1:', '👍'];
        yield [':100:', '💯'];
        yield [':non-potable_water:', '🚱'];
        yield ['I :heart: Markdown', 'I ❤️ Markdown'];
        yield [':heart::tada:', '❤️🎉'];
        yield ['(:heart:)', '(❤️)'];
        yield [':heart: main.c:100:5', '❤️ main.c:100:5'];
        yield [":heart:\n:tada:", "❤️\n🎉"];
        yield ['你好:heart:世界', '你好❤️世界'];
        yield ['二〇:heart:年', '二〇❤️年'];
        yield ['年份:heart:〇', '年份❤️〇'];
        yield ['ありがとう:heart:またね', 'ありがとう❤️またね'];
        yield ["が:heart:か\u{3099}", "が❤️か\u{3099}"];
        yield ["か\u{3099}:heart:が", "か\u{3099}❤️が"];
        yield ['ﾊﾟ:heart:ﾗｰﾒﾝ', 'ﾊﾟ❤️ﾗｰﾒﾝ'];

        // Next to other inlines
        yield ['**:heart:**', '<strong>❤️</strong>'];
        yield ['_:heart:_', '<em>❤️</em>'];
        yield ['**x**:heart:', '<strong>x</strong>❤️'];
        yield ['_x_:heart:', '<em>x</em>❤️'];
        yield ['_Note:_:heart:', '<em>Note:</em>❤️'];
        yield ['`x`:heart:', '<code>x</code>❤️'];
        yield ['[x](/url):heart:', '<a href="/url">x</a>❤️'];
        yield ['[:heart:](/url)', '<a href="/url">❤️</a>'];
        yield ['See [:heart:](/docs)', 'See <a href="/docs">❤️</a>'];
        yield ['[x](/url)[:heart:](/docs)', '<a href="/url">x</a><a href="/docs">❤️</a>'];
        yield ['![:heart:](/url)', '<img src="/url" alt="❤️" />'];
        yield ['a[0][:-1:]', 'a[0][👎]'];
        yield ['getItems()[:-1:]', 'getItems()[👎]'];

        // Next to entities which aren't part of a word
        yield ['&amp;:heart:', '&amp;❤️'];
        yield ['&nbsp;:heart:', "\u{A0}❤️"];

        // Next to emoji which aren't shortcodes
        yield ['👍:heart:', '👍❤️'];
        yield ['x👍:heart:', 'x👍❤️'];
        yield ["\u{2764}\u{FE0F}:heart:", "\u{2764}\u{FE0F}❤️"];
        yield ["\u{2764}\u{FE0E}:heart:", "\u{2764}\u{FE0E}❤️"];
        yield ["1\u{FE0F}\u{20E3}:heart:", "1\u{FE0F}\u{20E3}❤️"];
    }

    /**
     * @dataProvider dataProviderForTestNotEmoji
     */
    #[DataProvider('dataProviderForTestNotEmoji')]
    public function testNotEmoji(string $input, ?string $expected = null): void
    {
        $converter = new MarkdownConverter($this->createEnvironment());

        $this->assertSame('<p>' . ($expected ?? $input) . "</p>\n", $converter->convert($input)->getContent());
    }

    /**
     * @return iterable<array<string>>
     */
    public static function dataProviderForTestNotEmoji(): iterable
    {
        // Not a known shortcode
        yield [':unknown:'];
        yield [':HEART:'];
        yield [':octocat:'];
        yield [':heart'];
        yield ['heart:'];
        yield ['::'];
        yield [':heart :'];

        // Unknown shortcodes can still contain other Markdown
        yield [':_x_:', ':<em>x</em>:'];

        // Within words, etc.
        yield ['x:heart:y'];
        yield ['x:heart:'];
        yield ['main.c:100:5'];
        yield ['urn:id:x'];
        yield ['10:30:45'];
        yield ['2001:100:200::1'];
        yield ['fe80::1234:5678'];
        yield [':unknown:heart:'];
        yield ['foo.php(12):100:5'];
        yield ['/users/:id:/posts'];
        yield ['a[:-1:]'];
        yield ['a[:100:, 0]'];
        yield ['a[:-1:][0]'];
        yield ['a[:-1:](/unfinished'];
        yield ['See[:heart:](/docs)', 'See<a href="/docs">:heart:</a>'];
        yield ['a[:-1:](/docs)', 'a<a href="/docs">:-1:</a>'];
        yield [':heart:text'];
        yield [':heart:42'];
        yield ['مرحبا:heart:العالم'];
        yield ['नमस्ते:heart:'];
        yield ['٣:heart:'];
        yield ["\u{E9}:heart:"];
        yield ["e\u{301}:heart:"];
        yield ['ẹ:heart:'];
        yield ["e\u{0323}:heart:"];
        yield [":heart:\u{E9}"];
        yield [":heart:e\u{301}"];
        yield ['x\_:heart:', 'x_:heart:'];

        // Within words, etc. that contain entities
        yield ['&#120;:heart:', 'x:heart:'];
        yield ['&eacute;:heart:', "\u{E9}:heart:"];
        yield [':heart:&#120;', ':heart:x'];
        yield ['2001&#58;:100:200:1', '2001::100:200:1'];

        // Escaped
        yield ['\:heart:', ':heart:'];
        yield ['&#58;heart:', ':heart:'];
        yield ['log\_:100:5', 'log_:100:5'];

        // Within other syntax
        yield ['`:heart:`', '<code>:heart:</code>'];
        yield ['<b title=":heart:">x</b>'];
        yield ['[x](/:heart:)', '<a href="/:heart:">x</a>'];
        yield ['<https://example.com/:heart:>', '<a href="https://example.com/:heart:">https://example.com/:heart:</a>'];
    }

    public function testFilePositionAfterUnmatchedUnderscoreStaysLiteral(): void
    {
        $converter = new MarkdownConverter($this->createEnvironment());

        $this->assertSame("<p>log_:100:5</p>\n", $converter->convert('log_:100:5')->getContent());
    }

    public function testCodeBlocksAreNotAffected(): void
    {
        $converter = new MarkdownConverter($this->createEnvironment());

        $this->assertSame("<pre><code>:heart:\n</code></pre>\n", $converter->convert("```\n:heart:\n```")->getContent());
        $this->assertSame("<pre><code>:heart:\n</code></pre>\n", $converter->convert('    :heart:')->getContent());
    }

    public function testHtmlBlocksAreNotAffected(): void
    {
        $converter = new MarkdownConverter($this->createEnvironment());

        $this->assertSame("<div>\n:heart:\n</div>\n", $converter->convert("<div>\n:heart:\n</div>")->getContent());
    }

    public function testShortcodesInReferenceLinkLabels(): void
    {
        $converter = new MarkdownConverter($this->createEnvironment());
        $input     = "See[:heart:] or [:heart:], then [:-1:][] or [:-1:][docs].\n\n[:heart:]: /heart\n[:-1:]: /down\n[docs]: /docs";

        $this->assertSame(
            "<p>See<a href=\"/heart\">:heart:</a> or <a href=\"/heart\">❤️</a>, then <a href=\"/down\">👎</a> or <a href=\"/docs\">👎</a>.</p>\n",
            $converter->convert($input)->getContent()
        );
    }

    public function testProviderCallableCanCustomizeAndFallBackToGitHub(): void
    {
        $github    = new GitHubEmojiProvider();
        $emoji     = ['Love' => new Emoji('Love', '❤️'), 'lt' => new Emoji('lt', '<3'), 'partyparrot' => new Emoji('partyparrot')];
        $provider  = static fn (string $shortcode): ?Emoji => $emoji[$shortcode] ?? $github->getEmoji($shortcode);
        $converter = new MarkdownConverter($this->createEnvironment($provider));

        $this->assertSame("<p>❤️ :love: ❤️ &lt;3 :partyparrot:</p>\n", $converter->convert(':Love: :love: :heart: :lt: :partyparrot:')->getContent());
    }

    public function testNullProvider(): void
    {
        $environment = new Environment(['emoji' => ['provider' => null]]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new EmojiExtension());

        $this->assertSame("<p>❤️</p>\n", (new MarkdownConverter($environment))->convert(':heart:')->getContent());
    }

    public function testInvalidProvider(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $environment = new Environment(['emoji' => ['provider' => 'github']]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new EmojiExtension());

        (new MarkdownConverter($environment))->convert(':heart:');
    }

    public function testProviderReturningTheSameInstance(): void
    {
        $emoji     = new Emoji('party', '🎉');
        $provider  = new CallbackEmojiProvider(static fn (string $shortcode): ?Emoji => $shortcode === 'party' ? $emoji : null);
        $converter = new MarkdownConverter($this->createEnvironment($provider));

        $this->assertSame("<p>🎉 and 🎉</p>\n", $converter->convert(':party: and :party:')->getContent());
        $this->assertSame("<p>🎉</p>\n", $converter->convert(':party:')->getContent());

        $this->assertNull($emoji->parent());
    }

    public function testOneRendererCanHandleUnicodeAndCustomEmoji(): void
    {
        $github   = new GitHubEmojiProvider();
        $provider = static fn (string $shortcode): ?Emoji => \in_array($shortcode, ['partyparrot', 'shipit'], true)
            ? new Emoji($shortcode)
            : $github->getEmoji($shortcode);

        $environment = $this->createEnvironment($provider);
        $environment->addRenderer(Emoji::class, $this->createImageRenderer('partyparrot', 'tada'), 10);

        $input = ':heart: :partyparrot: :tada: :shipit:';

        $this->assertSame(
            "<p>❤️ <img src=\"/emoji/partyparrot.gif\" alt=\":partyparrot:\" /> <img src=\"/emoji/tada.gif\" alt=\"🎉\" /> :shipit:</p>\n",
            (new MarkdownConverter($environment))->convert($input)->getContent()
        );

        // Renderers which only support HTML must not affect the XML
        $xml = (new MarkdownToXmlConverter($environment))->convert($input)->getContent();
        $this->assertStringContainsString('<emoji shortcode="tada">🎉</emoji>', $xml);
        $this->assertStringContainsString('<emoji shortcode="partyparrot">:partyparrot:</emoji>', $xml);
    }

    public function testProviderCanReturnUnicodeEmojiWithoutAShortcode(): void
    {
        $environment = $this->createEnvironment(static fn (string $shortcode): ?Emoji => $shortcode === 'wave' ? new Emoji(null, '👋') : null);

        $this->assertSame("<p>👋</p>\n", (new MarkdownConverter($environment))->convert(':wave:')->getContent());
        $this->assertStringContainsString(
            '<emoji>👋</emoji>',
            (new MarkdownToXmlConverter($environment))->convert(':wave:')->getContent()
        );
    }

    /** @param (callable(string): ?Emoji)|EmojiProviderInterface|null $provider */
    private function createEnvironment($provider = null): Environment
    {
        $environment = new Environment($provider === null ? [] : ['emoji' => ['provider' => $provider]]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new EmojiExtension());

        return $environment;
    }

    private function createImageRenderer(string ...$shortcodes): NodeRendererInterface
    {
        return new class ($shortcodes) implements NodeRendererInterface {
            /** @var string[] */
            private array $shortcodes;

            /** @param string[] $shortcodes */
            public function __construct(array $shortcodes)
            {
                $this->shortcodes = $shortcodes;
            }

            public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?HtmlElement
            {
                Emoji::assertInstanceOf($node);

                $shortcode = $node->getShortcode();
                if (! \in_array($shortcode, $this->shortcodes, true)) {
                    return null;
                }

                return new HtmlElement('img', ['src' => '/emoji/' . $shortcode . '.gif', 'alt' => $node->getLiteral()], '', true);
            }
        };
    }
}
