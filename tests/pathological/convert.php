#!/usr/bin/env php
<?php

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

ini_set('memory_limit', '1024M');

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Emoji\EmojiExtension;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Highlight\HighlightExtension;
use League\CommonMark\Extension\SmartPunct\SmartPunctExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Extension\TableOfContents\TableOfContentsExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Tests\Functional\Delimiter\DoubleBraceParser;
use League\CommonMark\Tests\Functional\Delimiter\TransparentTestDelimiterProcessor;
use League\CommonMark\Tests\Functional\Delimiter\UppercaseDelimiterProcessor;
use League\CommonMark\Tests\Functional\Delimiter\UppercaseText;
use League\CommonMark\Tests\Functional\Delimiter\UppercaseTextRenderer;

require_once __DIR__ . '/../../vendor/autoload.php';

ini_set('display_errors', 'stderr');
ini_set('xdebug.max_nesting_level', '999999');

$stdin = fopen('php://stdin', 'r');
if (stream_set_blocking($stdin, true)) {
    $markdown = stream_get_contents($stdin);
}
fclose($stdin);

if (empty($markdown)) {
    fwrite(STDERR, "No input provided\n");
    exit(1);
}

$config = json_decode($argv[1] ?? '[]', true) ?? [];

$environment = new Environment($config);
$environment->addExtension(new CommonMarkCoreExtension());

// Enable additional extensions if requested
switch ($argv[2] ?? null) {
    case 'commonmark':
        break;
    case 'autolink':
        $environment->addExtension(new AutolinkExtension());
        break;
    case 'table':
        $environment->addExtension(new TableExtension());
        break;
    case 'footnotes':
        $environment->addExtension(new FootnoteExtension());
        break;
    case 'footnotes-attributes':
        $environment->addExtension(new FootnoteExtension());
        $environment->addExtension(new AttributesExtension());
        break;
    case 'heading-permalink':
        $environment->addExtension(new HeadingPermalinkExtension());
        break;
    case 'attributes':
        $environment->addExtension(new AttributesExtension());
        break;
    case 'highlight':
        $environment->addExtension(new HighlightExtension());
        break;
    case 'emoji':
        $environment->addExtension(new EmojiExtension());
        break;
    case 'smartpunct':
        $environment->addExtension(new SmartPunctExtension());
        break;
    case 'table-of-contents':
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addExtension(new TableOfContentsExtension());
        break;
    case 'transparent-delimiters':
        foreach (['@', '=', '^'] as $character) {
            $environment->addDelimiterProcessor(new TransparentTestDelimiterProcessor($character, 1));
        }
        break;
    case 'delimiters-without-index':
        $environment->addInlineParser(new DoubleBraceParser(false));
        $environment->addDelimiterProcessor(new UppercaseDelimiterProcessor());
        $environment->addRenderer(UppercaseText::class, new UppercaseTextRenderer());
        break;
    case 'gfm':
    default:
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        break;
}

$converter = new MarkdownConverter($environment);

echo $converter->convert($markdown)->getContent();
