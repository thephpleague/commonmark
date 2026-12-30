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
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\DefaultAttributes\DefaultAttributesExtension;
use League\CommonMark\Extension\DescriptionList\DescriptionListExtension;
use League\CommonMark\Extension\Emoji\EmojiExtension;
use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Extension\Emoji\Provider\EmojiProviderInterface;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\InlinesOnly\InlinesOnlyExtension;
use League\CommonMark\Extension\Mention\Mention;
use League\CommonMark\Extension\Mention\MentionExtension;
use League\CommonMark\Extension\SmartPunct\SmartPunctExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Extension\TableOfContents\TableOfContentsExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use PHPUnit\Framework\TestCase;

final class EmojiWithOtherExtensionsTest extends TestCase
{
    public function testAttributes(): void
    {
        $converter = $this->createConverter([new AttributesExtension()]);

        $this->assertSame("<p><span class=\"big\">❤️</span> ❤️</p>\n", $converter->convert(':heart:{.big} :heart:')->getContent());
    }

    public function testDefaultAttributes(): void
    {
        $converter = $this->createConverter([new DefaultAttributesExtension()], [
            'default_attributes' => [
                Emoji::class => ['class' => 'emoji'],
            ],
        ]);

        $this->assertSame("<p><span class=\"emoji\">❤️</span></p>\n", $converter->convert(':heart:')->getContent());
    }

    public function testAutolinks(): void
    {
        $converter = $this->createConverter([new AutolinkExtension()]);

        $this->assertSame(
            "<p><a href=\"https://example.com/:heart:/x\">https://example.com/:heart:/x</a> ❤️</p>\n",
            $converter->convert('https://example.com/:heart:/x :heart:')->getContent()
        );
    }

    public function testDescriptionLists(): void
    {
        $converter = $this->createConverter([new DescriptionListExtension()]);

        $this->assertSame("<dl>\n<dt>Term</dt>\n<dd>❤️ text</dd>\n</dl>\n", $converter->convert("Term\n: :heart: text")->getContent());
    }

    public function testTables(): void
    {
        $converter = $this->createConverter([new TableExtension()]);

        $input = <<<'EOT'
:heart: | b
:-: | :-
:tada: | :-:
EOT;

        $expected = <<<'EOT'
<table>
<thead>
<tr>
<th align="center">❤️</th>
<th align="left">b</th>
</tr>
</thead>
<tbody>
<tr>
<td align="center">🎉</td>
<td align="left">:-:</td>
</tr>
</tbody>
</table>

EOT;

        $this->assertSame($expected, $converter->convert($input)->getContent());
    }

    public function testFootnotes(): void
    {
        $converter = $this->createConverter([new FootnoteExtension()]);

        $output = $converter->convert("a[^1] b^[inline :heart: note]\n\n[^1]: normal :heart: note")->getContent();

        $this->assertStringContainsString('normal ❤️ note', $output);

        // The text of inline footnotes isn't parsed
        $this->assertStringContainsString('inline :heart: note', $output);
    }

    public function testSmartPunctuation(): void
    {
        $converter = $this->createConverter([new SmartPunctExtension()]);

        $this->assertSame("<p>“I ❤️ it” – ❤️…</p>\n", $converter->convert('"I :heart: it" -- :heart:...')->getContent());
    }

    public function testMentions(): void
    {
        $converter = $this->createConverter([new MentionExtension()], [
            'mentions' => [
                'handle' => [
                    'prefix' => '@',
                    'pattern' => '[a-z]+',
                    'generator' => 'https://example.com/%s',
                ],
            ],
        ]);

        $this->assertSame("<p><a href=\"https://example.com/colinodell\">@colinodell</a> ❤️</p>\n", $converter->convert('@colinodell :heart:')->getContent());
    }

    public function testInlinesOnly(): void
    {
        $environment = new Environment();
        $environment->addExtension(new InlinesOnlyExtension());
        $environment->addExtension(new EmojiExtension());

        $this->assertSame("I ❤️ <strong>it</strong>\n", (new MarkdownConverter($environment))->convert('I :heart: **it**')->getContent());
    }

    public function testHeadingPermalinksAndTableOfContentsKeepTheirSlugs(): void
    {
        $extensions = [
            new GithubFlavoredMarkdownExtension(),
            new AttributesExtension(),
            new FootnoteExtension(),
            new SmartPunctExtension(),
            new HeadingPermalinkExtension(),
            new TableOfContentsExtension(),
        ];

        $shortcodes = \array_keys(require __DIR__ . '/../../../../src/Extension/Emoji/Resources/github.php');
        $headings   = \array_map(static fn ($shortcode): string => '# A :' . $shortcode . ': _heading_', $shortcodes);
        $input      = \implode("\n\n", $headings);

        $expectedSlugs = $this->getSlugs($this->createConverter($extensions, [], false)->convert($input)->getContent());
        $actualSlugs   = $this->getSlugs($this->createConverter($extensions)->convert($input)->getContent());

        $this->assertCount(\count($shortcodes) * 2, $expectedSlugs);
        $this->assertSame($expectedSlugs, $actualSlugs);
    }

    public function testHeadingPermalinkUsesTheShortcodeWhichWasTyped(): void
    {
        $provider = new class implements EmojiProviderInterface {
            public function getEmoji(string $shortcode): ?Emoji
            {
                return $shortcode === 'thumbsup' ? new Emoji('+1', '👍') : null;
            }
        };

        $converter = $this->createConverter([new HeadingPermalinkExtension()], ['emoji' => ['provider' => $provider]]);

        $this->assertStringContainsString('id="content-nice-thumbsup"', $converter->convert('# Nice :thumbsup:')->getContent());
    }

    public function testHeadingPermalinkWithShortcodeThatSmartPunctuationWouldChange(): void
    {
        $extensions = [new SmartPunctExtension(), new HeadingPermalinkExtension()];
        $config     = ['emoji' => ['provider' => static fn (string $shortcode): ?Emoji => $shortcode === 'foo--bar' ? new Emoji($shortcode) : null]];

        $this->assertStringContainsString('id="content-foobar"', $this->createConverter($extensions, [], false)->convert('# :foo--bar:')->getContent());
        $this->assertStringContainsString('id="content-foo--bar"', $this->createConverter($extensions, $config)->convert('# :foo--bar:')->getContent());
    }

    public function testHeadingPermalinkWithShortcodeThatIsAlsoAMention(): void
    {
        $extensions = [new MentionExtension(), new HeadingPermalinkExtension()];
        $config     = [
            'mentions' => [
                'symbol' => [
                    'prefix' => ':',
                    'pattern' => '[a-z]+:',
                    'generator' => static function (Mention $mention): Mention {
                        $mention->setUrl('/symbols');

                        return $mention->setLabel('Named symbol');
                    },
                ],
            ],
        ];

        $this->assertStringContainsString('id="content-named-symbol"', $this->createConverter($extensions, $config, false)->convert('# :heart:')->getContent());
        $this->assertStringContainsString('id="content-heart"', $this->createConverter($extensions, $config)->convert('# :heart:')->getContent());
    }

    public function testTableOfContentsDoesNotUseCustomRenderers(): void
    {
        $renderer = new class implements NodeRendererInterface {
            public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
            {
                return '<img src="/partyparrot.gif" />';
            }
        };

        $environment = $this->createEnvironment(
            [new HeadingPermalinkExtension(), new TableOfContentsExtension()],
            ['emoji' => ['provider' => static fn (string $shortcode): ?Emoji => $shortcode === 'partyparrot' ? new Emoji($shortcode) : null]]
        );
        $environment->addRenderer(Emoji::class, $renderer, 10);

        $output = (new MarkdownConverter($environment))->convert('# Hello :partyparrot:')->getContent();

        $this->assertStringContainsString('<a href="#content-hello-partyparrot">Hello :partyparrot:</a>', $output);
        $this->assertStringContainsString('Hello <img src="/partyparrot.gif" /></h1>', $output);
    }

    /**
     * @param ExtensionInterface[] $extensions
     * @param array<string, mixed> $config
     */
    private function createConverter(array $extensions, array $config = [], bool $withEmoji = true): MarkdownConverter
    {
        return new MarkdownConverter($this->createEnvironment($extensions, $config, $withEmoji));
    }

    /**
     * @param ExtensionInterface[] $extensions
     * @param array<string, mixed> $config
     */
    private function createEnvironment(array $extensions, array $config = [], bool $withEmoji = true): Environment
    {
        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());

        foreach ($extensions as $extension) {
            $environment->addExtension($extension);
        }

        if ($withEmoji) {
            $environment->addExtension(new EmojiExtension());
        }

        return $environment;
    }

    /**
     * Returns the heading IDs, followed by the links within the table of contents
     *
     * @return string[]
     */
    private function getSlugs(string $html): array
    {
        \preg_match_all('/ id="content-([^"]*)"/', $html, $ids);
        \preg_match_all('/<li>\s*<a href="#content-([^"]*)"/', $html, $links);

        return \array_merge($ids[1], $links[1]);
    }
}
