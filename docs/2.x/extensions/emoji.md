---
layout: default
title: Emoji Extension
description: 'The EmojiExtension converts shortcodes like :heart: to emoji'
---

# Emoji Extension

This extension adds support for emoji shortcodes, like the ones used by GitHub. For example, the Markdown:

```markdown
I :heart: Markdown!
```

Would be rendered to HTML as:

```html
<p>I ❤️ Markdown!</p>
```

## Installation

This extension is bundled with `league/commonmark` starting in 2.13.0. Use Composer to install the library.

```bash
composer require league/commonmark
```

See the [installation](/2.x/installation/) section for more details.

## Usage

This extension can be added to any new `Environment`. Note that it is not part of the [GitHub-Flavored Markdown extension](/2.x/extensions/github-flavored-markdown/), as emoji are not included in that specification.

```php
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Emoji\EmojiExtension;
use League\CommonMark\MarkdownConverter;

// Define your configuration, if needed
$config = [];

// Configure the Environment with all the CommonMark parsers/renderers
$environment = new Environment($config);
$environment->addExtension(new CommonMarkCoreExtension());

// Add this extension
$environment->addExtension(new EmojiExtension());

// Instantiate the converter engine and start converting some Markdown!
$converter = new MarkdownConverter($environment);
echo $converter->convert('I :heart: Markdown!');
```

## Syntax

By default, all of [GitHub's shortcodes](https://github.com/github/gemoji/blob/v4.1.0/db/emoji.json) for Unicode emoji are supported. Shortcodes are case-sensitive. Unknown ones are not converted, but any other Markdown in them still works as usual: `:_x_:` becomes `:<em>x</em>:`.

Shortcodes are not converted:

- Within code, HTML blocks and tags, link destinations, and [autolinks](/2.x/extensions/autolinks/). Without the Autolink extension, bare URLs follow the ordinary shortcode rules
- Within [inline footnotes](/2.x/extensions/footnotes/#inline-footnotes), whose text isn't parsed
- When escaped, like `\:heart:`
- Directly beside letters, digits, or combining marks that are part of a word. For example, `:heart:text` stays as text. Chinese and Japanese writing can touch a shortcode, as in `你好:heart:世界`. A shortcode can also follow an existing emoji, as in `❤️:heart:`
- Directly after `:`, `/`, `)`, `]`, or an escaped `\_` in plain text, which preserves file positions like `foo.php(12):100:5` and route patterns like `/users/:id:/posts`
- Directly after a `[` preceded by a cased letter, number, or underscore, as in `a[:-1:]` and `a[:100:, 0]`. This also applies to a link label in `See[:heart:](/docs)`. Add a space before the bracket to convert it, as in `See [:heart:](/docs)`

A preceding code span, link, or emphasis delimiter still lets an emoji start there, as in `**hello**:heart:`. An unescaped underscore is also allowed before a shortcode, as in `_:heart:_`, even if it doesn't end up creating emphasis.

### Differences from GitHub

Some things work differently than they do on GitHub:

- The extension converts `(:heart:)` to `(❤️)`. GitHub leaves `(:heart:)` literal
- The extension leaves `:heart:text` literal. GitHub converts it, even though a word directly follows the shortcode
- The extension leaves the attached shortcode literal in `:unknown:heart:` and `:heart: main.c:100:5`. GitHub converts it in both examples
- Escaping the first colon prevents the conversion
- Image descriptions, like `![:heart:](heart.png)`, are converted
- GitHub's own custom emoji, like `:octocat:`, are not included as those are images hosted by GitHub

## Configuration

This extension can be configured by providing an `emoji` array with one option:

### `provider`

An object implementing `EmojiProviderInterface` or a callable that receives a shortcode and returns an `Emoji` or `null`. The extension wraps callables in `CallbackEmojiProvider`. The default is `GitHubEmojiProvider`.

## Types of Emoji

The [AST](/2.x/customization/abstract-syntax-tree/) uses a single `Emoji` node for Unicode and custom emoji. Its literal is the Unicode text when available. For custom emoji, the literal is the provider's shortcode wrapped in colons. `getUnicode()` returns `null` for custom emoji, and `getShortcode()` can return `null` for Unicode emoji without a known shortcode.

The XML renderer uses `<emoji>` for both Unicode and custom emoji. It includes a `shortcode` attribute when one is known.

The [provider](#provider) decides which shortcodes create nodes. An unknown shortcode is parsed as ordinary Markdown.

## Custom Emoji

Shortcodes may contain ASCII letters, digits, `_`, `+` and `-`, and must be given without the surrounding colons.

Use a callback to add shortcodes or override GitHub's defaults. Return an `Emoji` with Unicode text for `love` and omit the Unicode text for a custom emoji such as `partyparrot`. Use the GitHub provider as a fallback:

```php
use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Extension\Emoji\Provider\GitHubEmojiProvider;

$github = new GitHubEmojiProvider();
$custom = [
    'love' => new Emoji('love', '❤️'),
    'partyparrot' => new Emoji('partyparrot'),
];

$config = [
    'emoji' => [
        'provider' => static fn (string $shortcode): ?Emoji => $custom[$shortcode] ?? $github->getEmoji($shortcode),
    ],
];
```

### Creating Your Own Provider

To use a provider object, implement `EmojiProviderInterface`. Its `getEmoji()` method receives the shortcode and returns an `Emoji` or `null` for an unknown shortcode.

With PHP 8.2 or higher and `ext-intl`, you can use [`symfony/emoji`](https://symfony.com/doc/current/emoji.html) to support Slack's or GitLab's shortcodes:

```php
use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Extension\Emoji\Provider\EmojiProviderInterface;
use Symfony\Component\Emoji\EmojiTransliterator;

final class SymfonyEmojiProvider implements EmojiProviderInterface
{
    private EmojiTransliterator $transliterator;

    /**
     * @param string $id Either "slack-emoji" or "gitlab-emoji"
     */
    public function __construct(string $id)
    {
        $this->transliterator = EmojiTransliterator::create($id);
    }

    public function getEmoji(string $shortcode): ?Emoji
    {
        $syntax = ':' . $shortcode . ':';
        $emoji  = $this->transliterator->transliterate($syntax);

        return $emoji === false || $emoji === $syntax ? null : new Emoji($shortcode, $emoji);
    }
}
```

Note that this library only has one shortcode for each of GitLab's emoji, so `:thumbsup:` would work but `:+1:` would not.

## Rendering Images

Before the first conversion, register a [custom renderer](/2.x/customization/rendering/) for `Emoji` to handle Unicode emoji, custom emoji, or both. This example renders custom emoji as images:

```php
use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

final class CustomEmojiRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer)
    {
        Emoji::assertInstanceOf($node);

        $shortcode = $node->getShortcode();
        if ($node->getUnicode() !== null || $shortcode === null) {
            return null;
        }

        return new HtmlElement('img', [
            'class' => 'emoji',
            'src' => '/images/emoji/' . rawurlencode($shortcode) . '.png',
            'alt' => $node->getLiteral(),
        ], '', true);
    }
}

// Use a priority higher than 0 so that this is used instead of the default renderer
$environment->addRenderer(Emoji::class, new CustomEmojiRenderer(), 10);
```

Your renderer can return `null` to have the default renderer handle that emoji instead.

## Heading Permalinks and Table of Contents

The [Heading Permalink extension](/2.x/extensions/heading-permalinks/) uses the shortcode that was typed. Shortcodes that would otherwise be plain text keep the same slug, so `# Hello :tada:` has the slug `hello-tada` either way. A slug can still change if another extension would have handled or changed the shortcode, for example when using the [Mention extension](/2.x/extensions/mentions/) with `:` as a prefix, or when a custom shortcode contains `--` and the [Smart Punctuation extension](/2.x/extensions/smart-punctuation/) is used.

The [Table of Contents extension](/2.x/extensions/table-of-contents/) only shows the text of each heading, so custom renderers aren't used there. Custom emoji will appear as `:shortcode:`.
