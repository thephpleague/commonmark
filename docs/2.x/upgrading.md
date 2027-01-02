---
layout: default
title: Upgrading to Newer Versions
description: Guide to upgrading to newer versions of this library
redirect_from:
  - /upgrading/
  - /2.0/upgrading/
  - /2.1/upgrading/
  - /2.2/upgrading/
  - /2.3/upgrading/
  - /2.4/upgrading/
  - /2.5/upgrading/
  - /2.6/upgrading/
  - /2.7/upgrading/
---

# Upgrading to Newer Versions

## Upgrading from 2.12 to 2.13

### New: Emoji Extension

There's a new `EmojiExtension` which converts shortcodes like `:heart:` to emoji.  It isn't enabled by default, not even
with the `GithubFlavoredMarkdownExtension`; see the [Emoji extension](/2.x/extensions/emoji/) for details.

### Attributes in the Markdown Win Over Default Attributes

If you use both the `AttributesExtension` and the `DefaultAttributesExtension`, an attribute written in the Markdown now
always replaces the default one.  Before, the default won if you added the `AttributesExtension` first, or if the
attributes were placed before a block.  Classes are still combined.

**If you use `default_attributes` to enforce something on untrusted input**, such as `rel="nofollow"` or `target`, authors
can now replace it.  See [Enforcing attributes](/2.x/extensions/default-attributes/#enforcing-attributes) for two ways to
prevent that.

A few related details changed as well:

- Attributes that your own code sets before the defaults are applied are now kept too.
- A callback in `default_attributes` can no longer change or remove an attribute the node already has, other than adding
  classes.  Use an event listener for that instead.
- Defaults are now applied at priority `-1` instead of `0`.  This matters if your own extension registers a
  `DocumentParsedEvent` listener that relies on the defaults being there; give it a lower priority, such as `-10`.  Nodes
  that such a listener adds at priority `0` now always get the defaults too.
- The Attributes extension's filters (the `allow` list and the removal of attributes starting with `on`) no longer apply
  to default attributes.  They used to if you added the `DefaultAttributesExtension` first and the element also had
  attributes in the Markdown.
- If you added the `DefaultAttributesExtension` first, the order of attributes and class names in the HTML can change:
  those from the Markdown now come before the default ones.

### Extra Spaces After a Footnote's Colon Are Ignored

With the [Footnote extension](/2.x/extensions/footnotes/), all spaces and tabs after the colon of a definition like
`[^1]:     text` are now ignored, like on GitHub.  Previously, five or more spaces turned the text into a code block.  To
start a note with indented code, put the code on the next line, indented by eight spaces.

This can also change lists and fenced code blocks that start on the same line as the definition, if two or more spaces
follow the colon.  For example, `two` is now nested below `one`, instead of being the next item:

```markdown
[^1]:   - one
      - two
```

To get two items on the same level, indent the second one by four spaces.  Likewise, the code in a fenced block that starts
on that line now keeps any indentation beyond four spaces.

### Footnote Definitions Directly Below Link Definitions

Starting in 2.13.2, the [Footnote extension](/2.x/extensions/footnotes/) also recognizes a definition directly below a
link reference definition, without a blank line in between, like on GitHub:

```markdown
[foo]: https://example.com
[^1]: This is now a footnote
```

This changes the output of some documents where such a line follows a link definition:

- `[text][^1]` with `[^1]: https://example.com` is now a footnote reference and its definition; previously it was a link.
- Text like `[^a]: some words` is left out of the output if nothing references it.  To keep it, escape the opening
  bracket: `\[^a]: some words`.
- Lines that follow the definition can now be part of the footnote.  In particular, a link reference definition directly
  below it no longer defines a link.  To avoid that, add a blank line between them.

### Links That Look Like Footnote References

Starting in 2.13.4, the [Footnote extension](/2.x/extensions/footnotes/) leaves links alone if their text looks like a
footnote reference, like on GitHub.  That fixes links like `[^_^](/url)`, but it also applies if there is a footnote with
that label:

- `[^1](/url)` is now a link; previously it was a footnote reference followed by `(/url)`.  The same goes for a single
  word, as in `[^1](word)`, but not for `[^1](several words)`.
- `[^1][ref]` is now a link if `[ref]` is defined; previously it was a footnote reference followed by a link.
- In `[see [^1](word) here](/url)`, only the inner brackets are a link now, because links can't contain other links.

The footnote is left out of the output if nothing else references it.  To keep it, add a space after the reference, or
escape the character that follows it: `[^1]\(word)`.

## Upgrading from 2.11 to 2.12

There are no breaking API changes when upgrading from 2.11 to 2.12, but the Embed extension behaves differently and some
documents with footnotes, strikethrough text, attributes, URLs in brackets, or smart punctuation are rendered
differently.

### Embeds Are Limited to 20 per Document

The [Embed extension](/2.x/extensions/embed/) now embeds only the first 20 URLs of each document and uses the `fallback`
for the rest.  Set the new `embed/max_embeds` option to a higher number if you need more, or to `null` for no limit.

### Failed Embeds Use the Fallback

`OscaroteroEmbedAdapter` no longer lets the exceptions of the `embed/embed` library through when a URL can't be fetched; the
`fallback` is used instead.  If you were catching those exceptions, pass an `$onError` callback to the adapter.
A custom adapter should also leave an `Embed` without an embed code instead of throwing an exception.

### Footnotes Don't End Inside Code Spans

References like `[^1]` and inline notes like `^[note]` no longer end at a `]` inside a code span, autolink, or HTML tag.
Inline notes also no longer end inside the destination of a link.

### Delimiters Around Strikethrough Text Work Next to Words

Emphasis and other delimiters around strikethrough text now also work when they touch a word, like on GitHub.  For example,
`foo**~~bar~~**baz` is now strong; previously the asterisks were left in the output as text.

Other delimiters next to tildes are affected as well, including `==` from the `Highlight` extension and those of custom
delimiter processors.  This also changes the output of some other documents:

- The tildes don't have to be strikethrough: `3*~5* hotels` now contains emphasis.  To avoid that, escape the asterisks:
  `3\*~5\* hotels`.
- Some input is paired differently and can lose formatting: `*a**~b` is now plain text, and `a**~~a**~~` is now
  strong instead of containing strikethrough.

### Autolinked URLs Can End Before a Closing Bracket

If there is an open `[` earlier in the text, the [Autolink extension](/2.x/extensions/autolinks/) now ends a URL before an
unmatched `]` in its query, so `[see http://x.com/?q=1]` no longer includes the `]` in the link.  Pairs like
`?filter[name]=x` are still part of the URL.

### Single Quotes After a Closing Bracket Don't Open a Quotation

With the [SmartPunct extension](/2.x/extensions/smart-punctuation/), a single quote right after `]` or `)` is now always an
apostrophe or closing quote, so `(a)'b'` becomes `(a)’b’` instead of `(a)‘b’`.  To still get a quotation, add a space
before the quote or write the curly quotes yourself.

### Attributes Below a Block Apply to That Block

With the [Attributes extension](/2.x/extensions/attributes/), attributes directly below a fenced code block, or on several
lines below any block, are now added to that block.  Previously they could be lost, or added to the block quote, list item
or footnote around it.  In a tight list they still apply to the list item, and attributes directly followed by another
block, without a blank line in between, still apply to that next block.

To style a block quote or list instead, put the attributes on the line directly before it.

### Internal Host Regexes Ignore Letter Case

Regexes in the [`external_link/internal_hosts`](/2.x/extensions/external-links/#internal_hosts) option now ignore letter
case, as if they had the `i` flag, because host names are case-insensitive.  To keep a pattern case-sensitive, add `(?-i)`
at its start: `/(?-i)^example\.com$/`.

### New: Transparent Delimiter Processors

If you've written a custom delimiter processor whose delimiters shouldn't stop the ones next to them from opening or
closing, you can implement the new `TransparentDelimiterProcessorInterface`.  This is entirely optional; see
[Transparent Delimiters](/2.x/customization/delimiter-processing/#transparent-delimiters) for details.

Packages which replace the `~` processor with their own keep the old behavior until that processor implements
`TransparentDelimiterProcessorInterface`.

## Upgrading from 2.10 to 2.11

There are no breaking API changes when upgrading from 2.10 to 2.11, but one behavior of the `Footnote` extension changed.

### Footnote Definitions Don't Need a Space After the Colon

Starting in 2.11.3, the `Footnote` extension also recognizes definitions without a space after the colon, such as
`[^1]:text`, like the reference `cmark-gfm` implementation does.  They follow the same
[rules](/2.x/extensions/footnotes/#footnote-definitions) as definitions with a space, which changes the output of some
documents:

- `[text][^1]` with `[^1]:https://example.com` is now a footnote reference and its definition; previously it was a link.
- Text like `[^a-z]:foo` at the start of a paragraph or list item is left out of the output if nothing references it.  To
  keep it, escape the opening bracket: `\[^a-z]:foo`.
- Lines that follow the definition can now be part of the footnote.  In particular, a link reference definition directly
  below it, like `[foo]: /url`, no longer defines a link.  To avoid that, add a blank line between them.

### New: Faster Continuation for Custom Leaf Blocks

Fenced and indented code blocks that aren't inside another block now add their plain lines without creating a cursor
for each one.  If you've written a custom block parser for a leaf block which holds many plain lines, you can opt into
the same fast path by implementing the new `BlockContinueParserWithFastPathInterface`.  This is entirely optional; see
[`tryContinueWithoutCursor()`](/2.x/customization/block-parsing/#trycontinuewithoutcursor) for the contract it must follow.

## Upgrading from 2.9 to 2.10

There are no breaking API changes when upgrading from 2.9 to 2.10, but two constants were deprecated and a few
behaviors changed for integrations which hook into the affected extensions.

### The Table of Contents Is Rendered Once Per Document

In `placeholder` mode the table of contents is now rendered a single time and that one result is shared across every
placeholder, instead of the whole subtree being cloned into each of them.  A custom renderer registered for the
`TableOfContents` node is therefore no longer called once per placeholder, and must return the same markup each time it
is called for a given document.  The first placeholder still receives the `TableOfContents` node itself, so listeners
which locate and reposition that node continue to work.

### Recommended: Bound Table of Contents Placeholders

Every placeholder legitimately renders its own copy of the table of contents, so a document with many headings and many
placeholders can produce output far larger than its input.  If you're parsing untrusted input in `placeholder` mode, we
now recommend setting the new `table_of_contents/max_placeholder_entries` option, which bounds the total number of
entries rendered across all of a document's placeholders; placeholders beyond that budget are left as-is.  It defaults
to `null` (unlimited) for backward compatibility.

### `default_attributes` Accepts a New Configuration Shape

`default_attributes` still accepts the node attribute map on its own, and now also accepts that map paired with a new
`strict_callables` option:

```php
$config = [
    'default_attributes' => [
        'attributes' => [Paragraph::class => ['class' => 'text']],
        'strict_callables' => true,
    ],
];
```

With `strict_callables` enabled only closures and invokable objects are treated as callbacks, so strings and arrays are
always used as literal attribute values.  This keeps a value which happens to share its name with a PHP function - such
as `'class' => 'link'`, `'header'`, `'key'`, `'range'`, or `'current'` - from being invoked instead of used.  A callback
written as a string or array callable can be wrapped with `Closure::fromCallable()`.

Reading the option back has changed shape to match: `$environment->getConfiguration()->get('default_attributes')` now
returns the normalized structure, so read `default_attributes/attributes` to get the node map.  The `strict_callables`
option is itself deprecated, and will be removed in 3.0 when only closures and invokable objects will ever be treated
as callbacks.

### Custom Unique Slug Normalizers Are No Longer Wrapped

A custom `UniqueSlugNormalizerInterface` implementation is now used directly rather than being wrapped by the built-in
`UniqueSlugNormalizer`.  Such implementations now receive the `clearHistory()` calls the interface documents - without
which slug history leaked between documents when `slug_normalizer/unique` was set to `'document'` - and are trusted to
enforce uniqueness themselves, so the extra deduplication the wrapper applied on top of them is no longer performed.

### Deprecated: Anchored `RegexHelper` Constants

`RegexHelper::PARTIAL_LINK_TITLE` and `RegexHelper::REGEX_LINK_DESTINATION_BRACES` are deprecated.  Use the new
unanchored `RegexHelper::PARTIAL_LINK_TITLE_UNANCHORED` and `RegexHelper::PARTIAL_LINK_DESTINATION_BRACES` fragments
with an anchor of your own choosing instead.

### Deprecated: Unused `RegexHelper` Constants

Starting in 2.10.9, the following `RegexHelper` constants are deprecated because the library no longer uses them. They
will be removed in 3.0, and they match the same strings until then:

- `PARTIAL_IN_DOUBLE_QUOTES`, `PARTIAL_IN_SINGLE_QUOTES`, `PARTIAL_IN_PARENS`, `PARTIAL_REG_CHAR` and `PARTIAL_IN_PARENS_NOSP`
- `PARTIAL_BLOCKTAGNAME`, `PARTIAL_OPENBLOCKTAG`, `PARTIAL_CLOSEBLOCKTAG` and `PARTIAL_HTMLBLOCKOPEN`
- `REGEX_THEMATIC_BREAK`
- `PARTIAL_HTMLCOMMENT`, `PARTIAL_PROCESSINGINSTRUCTION`, `PARTIAL_CDATA` and `PARTIAL_HTMLTAG`
- `PARTIAL_DECLARATION`

If you use `PARTIAL_HTMLCOMMENT`, `PARTIAL_PROCESSINGINSTRUCTION`, `PARTIAL_CDATA` or `PARTIAL_HTMLTAG` yourself, note
that matching them against long untrusted text without an anchor can take quadratic time when PCRE's JIT compiler is
disabled.

### Table Header Rows Are Detected Per the GFM Spec

Starting in 2.10.2, the `Table` extension follows the GFM spec and the reference `cmark-gfm` implementation more
closely when deciding whether a paragraph line followed by a delimiter row starts a table:

- The header row no longer needs to contain a `|` character.  A single-cell header such as `Name` followed by `|-|` is
  now a one-column table; previously it remained a paragraph.
- The header row must now have exactly the same number of cells as the delimiter row.  Previously a header with fewer
  cells than the delimiter row was accepted and its missing cells were left empty; such input now remains a paragraph.

## Upgrading from 2.8 to 2.9

There are no breaking API changes when upgrading from 2.8 to 2.9, but several security fixes change the output of
certain inputs.

### Obfuscated Link Schemes Are Now Blocked

When `allow_unsafe_links` is `false`, the unsafe link filter now detects dangerous schemes obfuscated with embedded
tabs, newlines, or leading control characters (such as `java<TAB>script:`).  Links which browsers would have executed
but which previously slipped through the filter are now stripped.  No safe URL is affected by this change.

### Duplicate Footnote Definitions Are Discarded

If the same footnote label is defined more than once, only the first definition is used and the rest are removed from
the document.  Previously every duplicate was rendered in place, and each one claimed the label's full list of
backrefs.  This matches how duplicate link reference definitions are already resolved.

### XML Output Is Indented Up to a Maximum Depth

`XmlRenderer` now stops adding indentation beyond the new `xml/max_indentation_level` option (default: `16`).  Elements
nested more deeply are still rendered in full, so the XML remains well-formed and semantically identical - only the
leading whitespace differs.  Set the option to a large value to restore the old behavior, or to `0` for compact output.

### Footnote Backrefs Moved to a Single Document Data Key

`NumberFootnotesListener` now stores all footnote backrefs under a single `footnote/backrefs` key in the document data
instead of writing one key per footnote destination.  This only matters if you were reading those keys directly; the
rendered output is unchanged.

### Very Long Shortcut Reference Links No Longer Resolve

Shortcut and collapsed reference links (`[label]` and `[label][]`) now apply the spec's 999-character limit on link
labels when resolving the label, matching the limit already enforced when parsing reference definitions and when
resolving the `[text][label]` form.  A label longer than 999 characters which collapsed to a shorter, defined label
once its whitespace was normalized will no longer resolve, and is left as literal text instead.  This matches the
behavior of the reference `cmark` implementation.

### Recommended: Set a Maximum Nesting Level

If you're parsing untrusted input, we now recommend setting `max_nesting_level` to `100`.  See the
[security documentation](/2.x/security/) for details.

## Upgrading from 2.7 to 2.8

There are no breaking changes when upgrading from 2.7 to 2.8.

## Upgrading from 2.6 to 2.7

There are no breaking changes when upgrading from 2.6 to 2.7.

## Upgrading from 2.5 to 2.6

### `max_delimiters_per_line` Configuration Option

The `max_delimiters_per_line` configuration option was added in 2.6 to help protect against malicious input that could
cause excessive memory usage or denial of service attacks.  It defaults to `PHP_INT_MAX` (no limit) for backwards
compatibility, which is safe when parsing trusted input. However, if you're parsing untrusted input from users, you
should probably set this to a reasonable value (somewhere between `100` and `1000`) to protect against malicious inputs.

### Custom Delimiter Processors

If you're implementing a custom delimiter processor, and `getDelimiterUse()` has more logic than just a
simple `return` statement, you should implement `CacheableDelimiterProcessorInterface` instead of
`DelimiterProcessorInterface` to improve performance and avoid possible quadratic performance issues.

`DelimiterProcessorInterface` has a `getDelimiterUse()` method that tells the engine how many characters from the
matching delimiters should be consumed. Simple processors usually always return a hard-coded integer like `1` or `2`.
However, some more advanced processors may need to examine the opening and closing delimiters and perform additional
logic to determine whether they should be fully or partially consumed.  Previously, these results could not be safely
cached, resulting in possible quadratic performance issues.

In 2.6, the `CacheableDelimiterProcessorInterface` was introduced to allow these "dynamic" processors to be safely
cached. It requires a new `getCacheKey()` method that returns a string that uniquely identifies the combination of
factors considered when determining the delimiter use.  This key is then used to cache the results of the search for
a matching delimiter.

## Upgrading from 2.4 to 2.5

These are no significant changes since 2.4.

## Upgrading from 2.3 to 2.4

### Exception Changes

Prior to 2.4.0, this library did a poor job of using appropriate exception types and documenting which exceptions could
be thrown. For example, all of the main interfaces said that only `RuntimeException` could be thrown, but in reality
other exceptions like `LogicException` or `InvalidArgumentException` could be thrown in some cases!

This inconsistent behavior and inaccurate documentation has been fixed in 2.4.0 by:

- Adding a new `CommonMarkException` interface implemented by all exceptions thrown by this library
- Adding several new exception types that implement that interface while also extending from the same base exception
  type as that would have been previously thrown.
- Fixing incorrect docblocks about the exception types being thrown

If you were previously catching exceptions thrown by this library in your code, you should consider changing your
`catch` blocks to either catch `CommonMarkException` (for all exceptions) or one of the exception types under the
`League\CommonMark\Exception` namespace.

## Upgrading from 2.2 to 2.3

### Avoid deprecated interface

`MarkdownRendererInterface` has been deprecated and will be removed in the next major version. Please use `DocumentRendererInterface` instead.

## Upgrading from 2.1 to 2.2

### Deprecation of `MarkdownConverterInterface`

The `MarkdownConverterInterface` and its `convertToHtml()` method were deprecated in 2.2.0 and will be removed in 3.0.0.
You should switch your implementations to use `ConverterInterface` and `convert()` instead which provide the same behavior.

## Upgrading from 2.0 to 2.1

No changes or deprecations were made that require changes to upgrade to the new version.

## Upgrading from 1.6 to 2.0

Version 2.0 contains **lots** of changes throughout the library.  We've split the upgrade guide into three sections to help you better identify the changes that are most relevant to you:

### For Consumers

The [upgrade guide for consumers](/2.x/upgrading/consumers/) is relevant for developers who use this library as-is to perform basic conversion of Markdown to HTML.  You might enable some extensions or tweak the configuration settings, but you don't write your own custom parsers or anything like that.  This condensed upgrade guide therefore only covers the most obvious changes that might impact your usage of this library.

### For Integrators

If you develop open-source software that uses this library, read the [upgrade guide for integrators](/2.x/upgrading/integrators/).  It contains all of the information from the Consumer guide above, but with additional details that may be relevant to you.

### For Developers

The [upgrade guide for developers](/2.x/upgrading/developers/) is aimed at developers who create custom extensions/parsers/renderers and need to know about all of the under-the-hood changes in 2.x.  It is the most comprehensive guide, containing all of the information from the two guides above, and even more details about the under-the-hood changes that likely impact your customizations.
