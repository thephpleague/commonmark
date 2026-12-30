---
layout: default
title: Attributes Extension
description: The AttributesExtension allows HTML attributes to be added from within the document.
redirect_from:
  - /extensions/attributes/
  - /2.0/extensions/attributes/
  - /2.1/extensions/attributes/
  - /2.2/extensions/attributes/
  - /2.3/extensions/attributes/
  - /2.4/extensions/attributes/
  - /2.5/extensions/attributes/
  - /2.6/extensions/attributes/
  - /2.7/extensions/attributes/
---

# Attributes

The `AttributesExtension` allows HTML attributes to be added from within the document.

**Security warning:** Allowing untrusted users to inject arbitrary HTML attributes could lead to XSS vulnerabilities, styling issues, or other problems. Consider [disabling unsafe links](/2.x/security/#unsafe-links), [configuring allowed attributes](#configuration), and/or [using additional filtering](/2.x/security/#additional-filtering).

## Attribute Syntax

The basic syntax was inspired by [Kramdown](http://kramdown.gettalong.org/syntax.html#attribute-list-definitions)'s Attribute Lists feature.

You can assign any attribute to a block-level element. Just directly prepend or follow the block with a block inline attribute list.
That consists of a left curly brace, optionally followed by a colon, the attribute definitions and a right curly brace:

```markdown
> A nice blockquote
{: title="Blockquote title"}
```

This results in the following output:

```html
<blockquote title="Blockquote title">
<p>A nice blockquote</p>
</blockquote>
```

A line of attributes can be indented by up to three spaces. With four or more it is an indented code block, unless it directly follows a paragraph line.

CSS-selector-style declarations can be used to set the `id` and `class` attributes:

```markdown
{#id .class}
## Header
```

Output:

```html
<h2 class="class" id="id">Header</h2>
```

As with a block-level element you can assign any attribute to a span-level elements using a span inline attribute list,
that has the same syntax and must immediately follow the span-level element:

```markdown
This is *red*{style="color: red"}.
```

Output:

```html
<p>This is <em style="color: red">red</em>.</p>
```

### Boolean Attributes

An unquoted value of `true` produces an attribute without a value:

```markdown
[Download](report.pdf){download=true}
```

Output:

```html
<p><a download href="report.pdf">Download</a></p>
```

To set the literal string `true` instead, quote it. This matters for attributes like `aria-hidden`, where an empty value doesn't mean the same thing as `"true"`:

```markdown
*Decorative*{aria-hidden="true"}
```

Output:

```html
<p><em aria-hidden="true">Decorative</em></p>
```

`class` and `id` have no boolean form, so `class=true` and `id=true` always set the literal value `true`.

### Quoting Values

Wrap a value in double or single quotes if it contains spaces, quotes, or a `}`:

```markdown
*Hover me*{title="A } brace" data-json='{"a": 1}'}
```

Output:

```html
<p><em title="A } brace" data-json="{&quot;a&quot;: 1}">Hover me</em></p>
```

In an unquoted value, a `}` ends the attribute list unless another `}` follows it in the same value. Attribute lists longer than 8,192 bytes are not parsed and are left as text.

### Attribute Names

Attribute names are case-insensitive in HTML, so they are converted to lowercase: `{TITLE="A" Rel=nofollow}` produces `title="A" rel="nofollow"`. A name repeated in a different case is treated like any other repeated name, with the last value winning (or, for `class`, being added to the list).

Attributes added by your own code or configuration (such as `default_attributes`) are not converted, so give them lowercase names if they need to merge with or be replaced by attributes from the document.

## Installation

This extension is bundled with `league/commonmark`. This library can be installed via Composer:

```bash
composer require league/commonmark
```

See the [installation](/2.x/installation/) section for more details.

## Usage

Configure your `Environment` as usual and simply add the `AttributesExtension`:

```php
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;

// Example custom configuration
$config = [
    'attributes' => [
        'allow' => ['id', 'class', 'align'],
    ],
];

// Configure the Environment with all the CommonMark parsers/renderers
$environment = new Environment($config);
$environment->addExtension(new CommonMarkCoreExtension());

// Add this extension
$environment->addExtension(new AttributesExtension());

// Instantiate the converter engine and start converting some Markdown!
$converter = new MarkdownConverter($environment);
echo $converter->convert('# Hello World! {.article-title}');
```

## Configuration

As of version 2.7.0, this extension can be configured by providing a `attributes` array with nested configuration options.

### `allow`

An array of allowed attributes. An empty array `[]` (default) allows virtually all attributes. Entries are matched case-insensitively, so `'ID'` and `'id'` are equivalent.

**Note:** Attributes starting with `on` (e.g. `onclick` or `onerror`) are capable of executing JavaScript code and are therefore **never allowed by default**. You must explicitly add them to the `allow` list if you want to use them.
