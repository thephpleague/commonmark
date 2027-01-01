---
layout: default
title: Table of Contents Extension
description: The Table of Contents extension automatically inserts links to the headings in your document.
redirect_from:
  - /extensions/table-of-contents/
  - /2.0/extensions/table-of-contents/
  - /2.1/extensions/table-of-contents/
  - /2.2/extensions/table-of-contents/
  - /2.3/extensions/table-of-contents/
  - /2.4/extensions/table-of-contents/
  - /2.5/extensions/table-of-contents/
  - /2.6/extensions/table-of-contents/
  - /2.7/extensions/table-of-contents/
---

# Table of Contents Extension

The `TableOfContentsExtension` automatically inserts a table of contents into your document with links to the various headings.

The [Heading Permalink](/2.x/extensions/heading-permalinks/) extension must also be included for this to work.

## Installation

This extension is bundled with `league/commonmark`. This library can be installed via Composer:

```bash
composer require league/commonmark
```

See the [installation](/2.x/installation/) section for more details.

## Usage

Configure your `Environment` as usual and simply add the `TableOfContentsExtension` and `HeadingPermalinkExtension` provided by this package:

```php
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\TableOfContents\TableOfContentsExtension;
use League\CommonMark\MarkdownConverter;

// Define your configuration, if needed
// Extension defaults are shown below
// If you're happy with the defaults, feel free to remove them from this array
$config = [
    'table_of_contents' => [
        'html_class' => 'table-of-contents',
        'position' => 'top',
        'style' => 'bullet',
        'min_heading_level' => 1,
        'max_heading_level' => 6,
        'normalize' => 'relative',
        'placeholder' => null,
        'max_placeholder_entries' => null,
    ],
];

// Configure the Environment with all the CommonMark parsers/renderers
$environment = new Environment($config);
$environment->addExtension(new CommonMarkCoreExtension());

// Add the two extensions
$environment->addExtension(new HeadingPermalinkExtension());
$environment->addExtension(new TableOfContentsExtension());

// Instantiate the converter engine and start converting some Markdown!
$converter = new MarkdownConverter($environment);
echo $converter->convert('# Awesome!');
```

## Configuration

This extension can be configured by providing a `table_of_contents` array with several nested configuration options.  The defaults are shown in the code example above.

### `html_class`

The value of this nested configuration option should be a `string` that you want set as the `<ul>` or `<ol>` tag's `class` attribute.  This defaults to `'table-of-contents'`.

### `normalize`

This should be a `string` that defines one of three different strategies to use when generating a (potentially-nested) list from your various headings:

- `'flat'`
- `'as-is'`
- **`'relative'`** (default)

See "[Normalization Strategies](#normalization-strategies)" below for more information.

### `position`

This `string` controls where in the document your table of contents will be placed.  There are two options:

- **`'top'`** (default) - Insert at the very top of the document, before any content
- `'before-headings'` - Insert just before the very first heading - useful if you want to have some descriptive text show above the table of content.
- `'placeholder'` - Location is manually defined by a user-provided placeholder somewhere in the document (see the `placeholder` option below)

If you'd like to customize this further, you can implement a [custom event listener](/2.x/customization/event-dispatcher/#registering-listeners) to locate the `TableOfContents` node and reposition it somewhere else in the document prior to rendering.

In `'placeholder'` mode the document contains a single `TableOfContents` node, which is the one the listener above will find, and the remaining placeholders reuse the result of rendering it.  A [custom renderer](/2.x/customization/rendering/) for that node is therefore not called once per placeholder, and must return the same markup each time it is called for a given document.

### `placeholder`

When combined with `'position' => 'placeholder'`, this setting tells the extension which placeholder content should be replaced with the Table of Contents.  For example, if you set this option to `[TOC]`, then any lines in your document consisting of that `[TOC]` placeholder will be replaced by the Table of Contents. Such a line may be indented by up to three spaces, and spaces and tabs after the placeholder are ignored. Choose text that you won't otherwise put on a line of its own, because it's also replaced in the middle of a paragraph or where it would otherwise be a heading. Note that this option has no default value - you must provide this string yourself.

### `max_placeholder_entries`

When combined with `'position' => 'placeholder'`, this option limits how many table of contents entries a single document may render across all of its placeholders.  This defaults to `null`, meaning no limit is applied.  Setting an `int` is recommended when rendering untrusted input, as a document full of placeholders will otherwise repeat the entire table of contents at every one.

The budget is spent in whole copies: placeholders are filled in document order until the next complete table of contents no longer fits, and the rest are left alone (rendering as an HTML comment, just like a placeholder with [no table of contents to insert](#placeholder)).  Nothing is ever truncated, so a limit smaller than a single table of contents renders none at all.

Entries are counted as list items, which equals the number of linked headings under every [normalization strategy](#normalization-strategies) except `'as-is'` - that one adds empty items for skipped heading levels, and those count too.

Long headings can cost more.  If the text and link URLs in the table of contents average more than 500 bytes per entry, each copy counts as one entry for every 500 bytes (rounded up) instead.  This keeps the limit effective when a very long heading is repeated at many placeholders.

### `style`

This `string` option controls what style of HTML list should be used to render the table of contents:

- **`'bullet'`** (default) - Unordered, bulleted list (`<ul>`)
- `'ordered'` - Ordered list (`<ol>`)

### `min_heading_level` and `max_heading_level`

These two settings control which headings should appear in the list.  By default, all 6 levels (`1`, `2`, `3`, `4`, `5`, and `6`).  You can override this by setting the `min_heading_level` and/or `max_heading_level` to a different number (`int` value).

## Normalization Strategies

Consider this sample Markdown input:

```markdown
## Level 2 Heading

This is a sample document that starts with a level 2 heading

#### Level 4 Heading

Notice how we went from a level 2 heading to a level 4 heading!

### Level 3 Heading

And now we have a level 3 heading here.
```

Here's how the different normalization strategies would handle this input:

### Strategy: `'flat'`

All links in your table of contents will be shown in a flat, single-level list:

```html
<ul class="table-of-contents">
    <li>
        <a href="#content-level-2-heading">Level 2 Heading</a>
    </li>
    <li>
        <a href="#content-level-4-heading">Level 4 Heading</a>
    </li>
    <li>
        <a href="#content-level-3-heading">Level 3 Heading</a>
    </li>
</ul>

<!-- The rest of the content would go here -->
```

### Strategy: `'as-is'`

Level 1 headings (`<h1>`) will appear on the first level of the list, with level 2 headings (`<h2>`) nested under those, and so forth - exactly as they occur within the document.  But this can get weird if your document doesn't start with level 1 headings, or it doesn't properly nest the levels:

```html
<ul class="table-of-contents">
    <li>
        <ul>
            <li>
                <a href="#content-level-2-heading">Level 2 Heading</a>
                <ul>
                    <li>
                        <ul>
                            <li>
                                <a href="#content-level-4-heading">Level 4 Heading</a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a href="#content-level-3-heading">Level 3 Heading</a>
                    </li>
                </ul>
            </li>
        </ul>
    </li>
</ul>

<!-- The rest of the content would go here -->
```

### Strategy: `'relative'`

Applies nesting, but handles edge cases (like incorrect nesting levels) as you'd expect:

```html
<ul class="table-of-contents">
    <li>
        <a href="#content-level-2-heading">Level 2 Heading</a>
        <ul>
            <li>
                <a href="#content-level-4-heading">Level 4 Heading</a>
            </li>
        </ul>
        <ul>
            <li>
                <a href="#content-level-3-heading">Level 3 Heading</a>
            </li>
        </ul>
    </li>
</ul>

<!-- The rest of the content would go here -->
```
