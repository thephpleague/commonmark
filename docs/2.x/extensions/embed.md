---
layout: default
title: Embed Extension
description: The EmbedExtension supports embedding rich content from other websites.
redirect_from:
  - /extensions/embed/
  - /2.5/extensions/embed/
  - /2.6/extensions/embed/
  - /2.7/extensions/embed/
---

# Embed Extension

This extension can embed rich content (like videos, tweets, etc.) from other websites.

The syntax is very simple - simply place any `https://` URL on its own line like this:

```md
Check out this video!

https://www.youtube.com/watch?v=dQw4w9WgXcQ
```

The URL can't be inside another block, such as a list item or block quote. It also needs a blank line before it if it
comes right after the text of a paragraph, a table, a link reference definition, or an HTML block such as `<div>`. A URL
that isn't embedded for these reasons is parsed as if this extension wasn't there, so in normal text it's only turned
into a link if you also use the [Autolink extension](/2.x/extensions/autolinks/).

If the link points to embeddable content, it will be replaced with the rich HTML needed to embed it:

```html
<p>Check out this video:</p>
<iframe width="200" height="113" src="https://www.youtube.com/embed/dQw4w9WgXcQ?feature=oembed" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
```

## Installation

This extension is bundled with `league/commonmark`. This library can be installed via Composer:

```bash
composer require league/commonmark
```

You'll also need to install a third-party [OEmbed](https://www.oembed.com/) library - see the [**Adapter**](#adapter) section below.

## Usage

Configure your `Environment` as usual and add the `EmbedExtension` provided by this package:

```php
use Embed\Embed;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Embed\Bridge\OscaroteroEmbedAdapter;
use League\CommonMark\Extension\Embed\EmbedExtension;
use League\CommonMark\MarkdownConverter;

// Define your configuration
$config = [
    'embed' => [
        'adapter' => new OscaroteroEmbedAdapter(), // See the "Adapter" documentation below
        'allowed_domains' => ['youtube.com', 'twitter.com', 'github.com'],
        'fallback' => 'link',
        'max_embeds' => 20,
    ],
];

// Configure the Environment with all whatever other extensions you want
$environment = new Environment($config);
$environment->addExtension(new CommonMarkCoreExtension());

// Add this extension
$environment->addExtension(new EmbedExtension());

// Instantiate the converter engine and start converting some Markdown!
$converter = new MarkdownConverter($environment);
echo $converter->convert('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
```

## Configuration

This extension supports the following configuration options under the `embed` configuration:

### `adapter` option

Any instance of `EmbedAdapterInterface` - see the "**[Adapter](#adapter)**" section below.

### `allowed_domains` option

This option defines a list of hosts that you wish to allow embedding content from. For example, setting this to
`['youtube.com']` would only allow videos from YouTube to be embedded.
It's extremely important that you only include websites you trust since they'll be providing HTML that is directly embedded in your website.

Any subdomains of these domains will also be allowed. For example, `['youtube.com']` would allow embedding from `youtube.com` or `www.youtube.com`.

This check is applied **only to the URL that appears in the Markdown**. It does not constrain the HTTP requests
the `adapter` makes while fetching the embed. In particular, the `embed/embed` library will follow HTTP redirects and
will fetch oEmbed endpoints advertised by the pages it loads, and those may live on other hosts. Listing a domain here
therefore means trusting wherever that domain redirects to and whichever oEmbed endpoints it points at. If your
application can reach internal services, see [Restricting outbound requests](#restricting-outbound-requests) below.

As an additional safety measure, we recommend that you also use a [Content Security Policy (CSP)](https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP)
to prevent unexpected content from being embedded.

By default, this option is an empty array (`[]`), which means that all domains are allowed.

### `fallback` option

This option defines the behavior when a URL cannot be embedded, either because it's not in the list of `allowed_domains`,
because the document has more than [`max_embeds`](#max_embeds-option) of them, or because the `adapter` could not fetch the
URL or find embeddable content for it.

There are two possible values for this option:

- `'link'` - the URL will be kept in the document as a link (**default**)
- `'remove'` - the URL will be completely removed from the document

### `max_embeds` option

This option limits how many URLs from a single document are passed to the `adapter`, since fetching each one takes time,
memory, and at least one network request.  The first ones in the document are embedded and any others use the `fallback`.
URLs that aren't in the list of `allowed_domains` don't count towards the limit.

The default is `20`.  You can raise it for trusted documents, or set it to `null` for no limit.

## Adapter

`league/commonmark` doesn't know how to obtain the embeddable HTML for a given URL - this must be done by an external library.

### `embed/embed` Adapter

We do provide an adapter for the popular [`embed/embed`](https://github.com/oscarotero/Embed) library. if you'd like to use that.  We like this library
because it supports fetching multiple URLs in parallel, which is ideal for performance, and it supports a wide range
of embeddable content.

To use that library, you'll need to `composer require embed/embed` and then pass `new OscaroteroEmbedAdapter()` as the `adapter`
configuration option, as shown in the [**Usage**](#usage) section above.

Note: `embed/embed` *requires* a PSR-17 implementation to be installed.  If you do not have one installed, the library will not work.  By default these libraries are detected automatically:

- [laminas/laminas-diactoros](https://github.com/laminas/laminas-diactoros)
- [guzzle/psr7](https://github.com/guzzle/psr7)
- [nyholm/psr7](https://github.com/Nyholm/psr7)
- [sunrise/http-message](https://github.com/sunrise-php/http-message)

The URLs in a document that are in `allowed_domains` and within the `max_embeds` limit are fetched together. If any one of
them fails (for example, because the host can't be reached), they are fetched again one by one, so that the others can still
be embedded. No more of them are started once 5 seconds have passed since the first attempt began, so after a slow failure,
such as a request timing out, the [`fallback`](#fallback-option) may be used for all of them. You can change that limit with
the `$retrySeconds` argument of the adapter, or set it to `0` to never fetch them one by one.

Failures don't cause an exception. To log them, or to avoid caching the output, pass an `$onError` callback, which
receives the error and a list of the `Embed` nodes that will use the `fallback` because of it. The callback isn't called
when a page was fetched but has no embeddable content, which includes most HTTP error pages. An exception thrown by the
callback is not caught, so you can also use it to stop the conversion:

```php
use League\CommonMark\Extension\Embed\Bridge\OscaroteroEmbedAdapter;
use League\CommonMark\Extension\Embed\Embed;

$adapter = new OscaroteroEmbedAdapter(null, function (\Throwable $error, array $embeds): void {
    $urls = array_map(fn (Embed $embed) => $embed->getUrl(), $embeds);
    error_log(sprintf('Could not embed %s: %s', implode(', ', $urls), $error->getMessage()));
});
```

Need to customize the maximum width/height of the embedded content? You can do that by instantiating the service provided by
`embed/embed`, [configuring it as needed](https://github.com/oscarotero/Embed#settings), and passing that customized instance into the adapter:

```php
use Embed\Embed;
use League\CommonMark\Extension\Embed\Bridge\OscaroteroEmbedAdapter;

// Configure the Embed library itself
$embedLibrary = new Embed();
$embedLibrary->setSettings([
    'oembed:query_parameters' => [
        'maxwidth' => 800,
        'maxheight' => 600,
    ],
    'twitch:parent' => 'example.com',
    'facebook:token' => '1234|5678',
    'instagram:token' => '1234|5678',
    'twitter:token' => 'asdf',
]);

// Inject it into our adapter
$config = [
    'adapter' => new OscaroteroEmbedAdapter($embedLibrary),
];

// Instantiate your CommonMark environment and converter like usual
// ...
```

#### Restricting outbound requests

The `allowed_domains` option only checks the URL in the Markdown. Once a URL passes that check, `embed/embed` fetches it
with its own HTTP client, which follows redirects by default and then requests any oEmbed endpoint discovered in the
response. Both of those requests may target hosts that are not in `allowed_domains`.

You can disable redirects by configuring the library's `CurlClient` and injecting it through a `Crawler`. Note that
these settings must be applied to the `CurlClient` - passing them to `Embed::setSettings()` has no effect on the HTTP layer:

```php
use Embed\Embed;
use Embed\Http\Crawler;
use Embed\Http\CurlClient;
use League\CommonMark\Extension\Embed\Bridge\OscaroteroEmbedAdapter;

$client = new CurlClient();
$client->setSettings([
    'follow_location' => false, // or keep redirects but cap them with 'max_redirs' => 1
    'ignored_errors' => [],     // don't swallow HTTP errors
]);

$embedLibrary = new Embed(new Crawler($client));

$config = [
    'adapter' => new OscaroteroEmbedAdapter($embedLibrary),
];
```

Disabling redirects does **not** stop the separate oEmbed endpoint requests. To validate every outbound request
(for example, to block private IP ranges or enforce your own allowlist on each hop), pass a
[PSR-18](https://www.php-fig.org/psr/psr-18/) client that performs those checks to the `Crawler` instead of `CurlClient`.
Network egress restrictions on the server remain the most robust defense regardless of library configuration.

### Custom Adapter

If you prefer to use a different library, you'll need to implement our `EmbedAdapterInterface` yourself with
[whatever OEmbed library](https://packagist.org/?tags=oembed) you choose. If a URL can't be fetched, leave that `Embed`
without an embed code instead of throwing an exception, so that the [`fallback`](#fallback-option) is used for it.

## Tips

If you need to wrap the HTML in a container tag, consider using the [`HtmlDecorator` renderer](/2.x/customization/rendering/#wrapping-elements-with-htmldecorator):

```php
$environment->addRenderer(Embed::class, new HtmlDecorator(new EmbedRenderer(), 'div', ['class' => 'embeded-content']));
```
