---
layout: default
title: Inlines Only Extension
description: The InlinesOnlyExtension only enables parsing of inline elements
redirect_from:
  - /extensions/inlines-only/
  - /2.0/extensions/inlines-only/
  - /2.1/extensions/inlines-only/
  - /2.2/extensions/inlines-only/
  - /2.3/extensions/inlines-only/
  - /2.4/extensions/inlines-only/
  - /2.5/extensions/inlines-only/
  - /2.6/extensions/inlines-only/
  - /2.7/extensions/inlines-only/
---

# Inlines Only Extension

This extension configures the parser to only render inline elements - no paragraph tags, headers, code blocks, etc.  This makes it perfect for commenting systems where you only want users having bold, italics, links, etc.

## Installation

This extension is bundled with `league/commonmark`. This library can be installed via Composer:

```bash
composer require league/commonmark
```

See the [installation](/2.x/installation/) section for more details.

## Usage

Although you normally add extra extensions along with [the default CommonMark Core extension](/2.x/extensions/commonmark/), we're not going to do that here, because this is essentially a slimmed-down version of the core extension:

```php
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\InlinesOnly\InlinesOnlyExtension;
use League\CommonMark\MarkdownConverter;

// Define your configuration, if needed
$config = [];

// Create a new, empty environment
$environment = new Environment($config);

// Add this extension
$environment->addExtension(new InlinesOnlyExtension());

// Instantiate the converter engine and start converting some Markdown!
$converter = new MarkdownConverter($environment);
echo $converter->convert('**Hello World!**');

// <strong>Hello World!</strong>
```
