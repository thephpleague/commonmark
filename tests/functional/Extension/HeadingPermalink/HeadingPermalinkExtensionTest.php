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

namespace League\CommonMark\Tests\Functional\Extension\HeadingPermalink;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkProcessor;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkRenderer;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Normalizer\TextNormalizerInterface;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Xml\XmlRenderer;
use League\Config\Exception\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HeadingPermalinkExtensionTest extends TestCase
{
    /**
     * @dataProvider dataProviderForTestHeadingPermalinksWithDefaultOptions
     */
    #[DataProvider('dataProviderForTestHeadingPermalinksWithDefaultOptions')]
    public function testHeadingPermalinksWithDefaultOptions(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public static function dataProviderForTestHeadingPermalinksWithDefaultOptions(): \Generator
    {
        yield ['# Hello World!', \sprintf('<h1><a id="content-hello-world" href="#content-hello-world" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">%s</a>Hello World!</h1>', HeadingPermalinkRenderer::DEFAULT_SYMBOL)];
        yield ['# Hello *World*', \sprintf('<h1><a id="content-hello-world" href="#content-hello-world" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">%s</a>Hello <em>World</em></h1>', HeadingPermalinkRenderer::DEFAULT_SYMBOL)];
        yield ['# Hello `World`', \sprintf('<h1><a id="content-hello-world" href="#content-hello-world" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">%s</a>Hello <code>World</code></h1>', HeadingPermalinkRenderer::DEFAULT_SYMBOL)];
        yield ["Test\n----", \sprintf('<h2><a id="content-test" href="#content-test" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">%s</a>Test</h2>', HeadingPermalinkRenderer::DEFAULT_SYMBOL)];
        yield 'lines are joined without a dash, as on GitHub' => ["Hello\nWorld!\n----", \sprintf("<h2><a id=\"content-helloworld\" href=\"#content-helloworld\" class=\"heading-permalink\" aria-hidden=\"true\" tabindex=\"-1\" title=\"Permalink\">%s</a>Hello\nWorld!</h2>", HeadingPermalinkRenderer::DEFAULT_SYMBOL)];
        yield ["# Hello World!\n\n# Hello World!", \sprintf("<h1><a id=\"content-hello-world\" href=\"#content-hello-world\" class=\"heading-permalink\" aria-hidden=\"true\" tabindex=\"-1\" title=\"Permalink\">%s</a>Hello World!</h1>\n<h1><a id=\"content-hello-world-1\" href=\"#content-hello-world-1\" class=\"heading-permalink\" aria-hidden=\"true\" tabindex=\"-1\" title=\"Permalink\">%s</a>Hello World!</h1>", HeadingPermalinkRenderer::DEFAULT_SYMBOL, HeadingPermalinkRenderer::DEFAULT_SYMBOL)];
    }

    public function testHeadingPermalinksWithReservedSlugs(): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'symbol' => '',
                'id_prefix' => '',
                'fragment_prefix' => '',
            ],
            'slug_normalizer' => [
                'reserved' => ['comments', 'site-logo'],
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $input = "## Comments\n\n## Site Logo\n\n## Comments\n\n## Something Else";

        $expected = <<<'HTML'
<h2><a id="comments-1" href="#comments-1" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink"></a>Comments</h2>
<h2><a id="site-logo-1" href="#site-logo-1" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink"></a>Site Logo</h2>
<h2><a id="comments-2" href="#comments-2" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink"></a>Comments</h2>
<h2><a id="something-else" href="#something-else" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink"></a>Something Else</h2>
HTML;

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public function testHeadingPermalinksWithReservedSlugsAndDefaultIdPrefix(): void
    {
        $environment = new Environment([
            'slug_normalizer' => [
                'reserved' => ['comments'],
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        // Reserved slugs are matched before the 'content' id_prefix is applied, so the
        // suffix appears even though the prefixed ID never collided with 'comments' itself.
        $expected = \sprintf('<h2><a id="content-comments-1" href="#content-comments-1" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">%s</a>Comments</h2>', HeadingPermalinkRenderer::DEFAULT_SYMBOL);

        $this->assertSame($expected, \trim((string) $converter->convert('## Comments')));
    }

    /**
     * @dataProvider dataProviderForTestHeadingPermalinksWithCustomOptions
     */
    #[DataProvider('dataProviderForTestHeadingPermalinksWithCustomOptions')]
    public function testHeadingPermalinksWithCustomOptions(string $input, string $expected): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'html_class'      => 'custom-class',
                'id_prefix'       => 'custom-id-prefix',
                'fragment_prefix' => 'custom-fragment-prefix',
                // Ensure multiple characters are allowed (including multibyte) and special HTML characters are escaped.
                'symbol'          => '¶ 🦄️ <3 You',
                'insert'          => HeadingPermalinkProcessor::INSERT_AFTER,
                'title'           => 'Link',
                'aria_hidden'     => false,
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public static function dataProviderForTestHeadingPermalinksWithCustomOptions(): \Generator
    {
        yield ['# Hello World!', '<h1>Hello World!<a id="custom-id-prefix-hello-world" href="#custom-fragment-prefix-hello-world" class="custom-class" title="Link">¶ 🦄️ &lt;3 You</a></h1>'];
        yield ['# Hello *World*', '<h1>Hello <em>World</em><a id="custom-id-prefix-hello-world" href="#custom-fragment-prefix-hello-world" class="custom-class" title="Link">¶ 🦄️ &lt;3 You</a></h1>'];
        yield ["Test\n----", '<h2>Test<a id="custom-id-prefix-test" href="#custom-fragment-prefix-test" class="custom-class" title="Link">¶ 🦄️ &lt;3 You</a></h2>'];
    }

    public function testHeadingPermalinksWithEmptyPrefixes(): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'id_prefix' => '',
                'fragment_prefix' => '',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $input    = '# Hello World!';
        $expected = \sprintf('<h1><a id="hello-world" href="#hello-world" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">%s</a>Hello World!</h1>', HeadingPermalinkRenderer::DEFAULT_SYMBOL);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    /**
     * @dataProvider dataProviderForTestAriaHiddenPermalinksAreNotFocusable
     */
    #[DataProvider('dataProviderForTestAriaHiddenPermalinksAreNotFocusable')]
    public function testAriaHiddenPermalinksAreNotFocusable(bool $ariaHidden, string $expectedAttributes): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'aria_hidden'     => $ariaHidden,
                'id_prefix'       => '',
                'fragment_prefix' => '',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $expected = \sprintf('<h1><a id="hello-world" href="#hello-world" class="heading-permalink" %stitle="Permalink">%s</a>Hello World!</h1>', $expectedAttributes, HeadingPermalinkRenderer::DEFAULT_SYMBOL);

        $this->assertSame($expected, \trim((string) $converter->convert('# Hello World!')));
    }

    /**
     * @return \Generator<array{bool, string}>
     */
    public static function dataProviderForTestAriaHiddenPermalinksAreNotFocusable(): \Generator
    {
        yield 'hidden from the accessibility tree, so also removed from the tab order' => [true, 'aria-hidden="true" tabindex="-1" '];
        yield 'exposed to the accessibility tree, so left focusable' => [false, ''];
    }

    public function testHeadingPermalinksWithEmptySymbol(): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'symbol' => '',
                'id_prefix' => '',
                'fragment_prefix' => '',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $input    = '# Hello World!';
        $expected = '<h1><a id="hello-world" href="#hello-world" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink"></a>Hello World!</h1>';

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public function testHeadingPermalinksWithInvalidInsertConfigurationValue(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $environment = new Environment([
            'heading_permalink' => [
                'insert' => 'invalid value here',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);
        $converter->convert('# This will fail');
    }

    public function testWithCustomLevels(): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'min_heading_level' => 2,
                'max_heading_level' => 3,
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $input    = <<<EOT
# 1
## 2
### 3
#### 4
EOT;
        $expected = <<<EOT
<h1>1</h1>
<h2><a id="content-2" href="#content-2" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">¶</a>2</h2>
<h3><a id="content-3" href="#content-3" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">¶</a>3</h3>
<h4>4</h4>
EOT;

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public function testHeadingPermalinksWithApplyIdToHeading(): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'apply_id_to_heading' => true,
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $input    = '# Hello World!';
        $expected = \sprintf('<h1 id="content-hello-world"><a href="#content-hello-world" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">%s</a>Hello World!</h1>', HeadingPermalinkRenderer::DEFAULT_SYMBOL);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public function testHeadingPermalinksWithApplyIdToHeadingAndClass(): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'apply_id_to_heading' => true,
                'heading_class' => 'heading-anchor',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $input    = '# Hello World!';
        $expected = \sprintf('<h1 id="content-hello-world" class="heading-anchor"><a href="#content-hello-world" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">%s</a>Hello World!</h1>', HeadingPermalinkRenderer::DEFAULT_SYMBOL);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public function testHeadingPermalinksWithApplyIdToHeadingWithoutLink(): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'insert' => HeadingPermalinkProcessor::INSERT_NONE,
                'apply_id_to_heading' => true,
                'heading_class' => 'heading-anchor',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $input    = '# Hello World!';
        $expected = '<h1 id="content-hello-world" class="heading-anchor">Hello World!</h1>';

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public function testXml(): void
    {
        $md = '# Hello *World*';

        $expectedXml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<document xmlns="http://commonmark.org/xml/1.0">
    <heading level="1">
        <heading_permalink slug="hello-world" />
        <text>Hello </text>
        <emph>
            <text>World</text>
        </emph>
    </heading>
</document>
XML;

        $environment = new Environment([
            'heading_permalink' => [
                'id_prefix' => '',
                'fragment_prefix' => '',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $document = (new MarkdownParser($environment))->parse($md);

        $this->assertSame($expectedXml, \rtrim((new XmlRenderer($environment))->renderDocument($document)->getContent()));
    }

    /**
     * @dataProvider dataProviderFortestHeadingPermalinksWithAttributesExtension
     */
    #[DataProvider('dataProviderFortestHeadingPermalinksWithAttributesExtension')]
    public function testHeadingPermalinksWithAttributesExtension(string $prefix, string $input, string $expected): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'id_prefix' => $prefix,
                'fragment_prefix' => $prefix,
                'apply_id_to_heading' => true,
            ],
            'attributes' => [
                'allow' => ['id'],
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AttributesExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public static function dataProviderFortestHeadingPermalinksWithAttributesExtension(): \Generator
    {
        yield ['', '## Test {#custom-id}', '<h2 id="custom-id"><a href="#custom-id" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">¶</a>Test</h2>'];
        yield ['custom-prefix', '## Test {#custom-id}', '<h2 id="custom-prefix-custom-id"><a href="#custom-prefix-custom-id" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">¶</a>Test</h2>'];
        yield ['', '## Test {id=true}', '<h2 id="true"><a href="#true" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">¶</a>Test</h2>'];
        yield ['', '## Test {id=""}', '<h2 id="test"><a href="#test" class="heading-permalink" aria-hidden="true" tabindex="-1" title="Permalink">¶</a>Test</h2>'];
    }

    /**
     * @dataProvider provideCustomIdsMatchingGeneratedSlugs
     *
     * @param list<string>         $expectedIds
     * @param array<string, mixed> $slugConfig
     */
    #[DataProvider('provideCustomIdsMatchingGeneratedSlugs')]
    public function testCustomIdsMatchingGeneratedSlugs(string $input, array $expectedIds, string $prefix = '', array $slugConfig = []): void
    {
        $environment = new Environment([
            'heading_permalink' => [
                'id_prefix' => $prefix,
                'fragment_prefix' => $prefix,
                'apply_id_to_heading' => true,
            ],
            'slug_normalizer' => $slugConfig,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AttributesExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $html = (string) (new MarkdownConverter($environment))->convert($input);

        \preg_match_all('/<h\d id="([^"]*)"><a href="#([^"]*)"/', $html, $matches);

        $this->assertSame($expectedIds, $matches[1]);
        $this->assertSame($expectedIds, $matches[2]);
    }

    public static function provideCustomIdsMatchingGeneratedSlugs(): \Generator
    {
        yield 'custom ID first' => ["# Foo {#bar}\n\n# Bar", ['bar', 'bar-1']];
        yield 'custom ID last' => ["# Bar\n\n# Foo {#bar}", ['bar-1', 'bar']];
        yield 'with a prefix' => ["# Foo {#bar}\n\n# Bar", ['content-bar', 'content-bar-1'], 'content'];
        yield 'numeric custom ID' => ["# Foo {#123}\n\n# 123", ['123', '123-1']];
        yield 'slugs that do not collide are unchanged' => ["# Foo {#bar}\n\n# Bar\n\n# Bar", ['bar', 'bar-2', 'bar-1']];
        yield 'custom ID matching a suffixed slug' => ["# Foo {#bar-1}\n\n# Bar\n\n# Bar\n\n# Bar", ['bar-1', 'bar', 'bar-1-1', 'bar-2']];
        yield 'next suffix is also a custom ID' => ["# A {#bar}\n\n# B {#bar-1}\n\n# Bar", ['bar', 'bar-1', 'bar-2']];
        yield 'custom ID matching its own slug' => ["# Bar {#bar}\n\n# Bar", ['bar', 'bar-1']];
        yield 'text of a heading with a custom ID still counts' => ["# Bar {#foo}\n\n# Bar", ['foo', 'bar-1']];
        yield 'identical custom IDs are kept' => ["# A {#bar}\n\n# B {#bar}\n\n# Bar", ['bar', 'bar', 'bar-1']];
        yield 'unique slugs disabled' => ["# Foo {#bar}\n\n# Bar\n\n# Bar", ['bar', 'bar', 'bar'], '', ['unique' => false]];

        $normalizer = new class implements TextNormalizerInterface {
            /**
             * {@inheritDoc}
             */
            public function normalize(string $text, array $context = []): string
            {
                return 'section-' . \strtolower($text);
            }
        };

        yield 'unique slugs disabled with a custom normalizer' => ["# Foo {#section-bar}\n\n# Bar", ['section-bar', 'section-bar'], '', ['unique' => false, 'instance' => $normalizer]];

        $nestedNormalizer = new class implements TextNormalizerInterface {
            /**
             * {@inheritDoc}
             */
            public function normalize(string $text, array $context = []): string
            {
                $slug = \strtolower($text);
                $node = $context['node'] ?? null;

                for ($previous = $node instanceof Heading ? $node->previous() : null; $previous !== null; $previous = $previous->previous()) {
                    if ($previous instanceof Heading && $previous->getLevel() < $node->getLevel()) {
                        return $previous->data->get('attributes/id', 'missing') . '-' . $slug;
                    }
                }

                return $slug;
            }
        };

        yield 'custom normalizer using the IDs of earlier headings' => ["# A\n\n## B\n\n# C {#d}\n\n## B", ['a', 'a-b', 'd', 'd-b'], '', ['instance' => $nestedNormalizer]];
    }
}
