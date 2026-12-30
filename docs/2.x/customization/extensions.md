---
layout: default
title: Extensions
description: Creating custom extensions to add new syntax and other custom functionality
redirect_from:
  - /customization/extensions/
  - /2.0/customization/extensions/
  - /2.1/customization/extensions/
  - /2.2/customization/extensions/
  - /2.3/customization/extensions/
  - /2.4/customization/extensions/
  - /2.5/customization/extensions/
  - /2.6/customization/extensions/
  - /2.7/customization/extensions/
---

# Extensions

Extensions provide a way to group related parsers, renderers, etc. together with pre-defined priorities, configuration settings, etc.  They are perfect for distributing your customizations as reusable, open-source packages that others can plug into their own projects!

To create an extension, simply create a new class implementing `ExtensionInterface`.  This has a single method where you're given a `EnvironmentBuilderInterface` to register whatever things you need to. For example:

```php
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Environment\EnvironmentBuilderInterface;

final class HashtagExtension implements ExtensionInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment
            // TODO: Create the HashtagParser, Hashtag, and HashtagRenderer classes
            ->addInlineParser(new HashtagParser(), 20)
            ->addRenderer(Hashtag::class, new HashtagRenderer(), 0)
        ;
    }
}
```

To hook up your new extension to the `Environment`, simply do this:

```php
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;

$environment = new Environment();
$environment->addExtension(new CommonMarkCoreExtension());
$environment->addExtension(new HashtagExtension());

$converter = new MarkdownConverter($environment);
echo $converter->convert('Hello! #markdown');
```
