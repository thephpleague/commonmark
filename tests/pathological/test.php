#!/usr/bin/env php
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

use Symfony\Component\Process\Exception\ProcessSignaledException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

require_once __DIR__ . '/../../vendor/autoload.php';

// Every case runs with PCRE's JIT both enabled and disabled (some hosts disable it, which turns some
// linear regexes quadratic); `--pcre-jit=0` or `--pcre-jit=1` runs a single mode
$jit = null;
foreach (\array_slice($argv, 1) as $arg) {
    if (\preg_match('/^--pcre-jit=([01])$/', $arg, $m) !== 1) {
        \fwrite(\STDERR, "Unknown argument: $arg\nUsage: test.php [--pcre-jit=0|--pcre-jit=1]\n");
        exit(2);
    }

    $jit = $m[1];
}

if ($jit === null) {
    $status = 0;
    foreach (['1', '0'] as $mode) {
        \passthru(\escapeshellarg(\PHP_BINARY) . ' ' . \escapeshellarg(__FILE__) . ' --pcre-jit=' . $mode, $code);
        $status = $status !== 0 ? $status : $code;
    }

    exit($status);
}

$phpArgs = ['-d', 'pcre.jit=' . $jit];

$cases = [
    'U+0000 in input' => [
        'sizes' => [1],
        'input' => static fn($n) => "abc\u{0000}def\u{0000}\n",
        'expected' => static fn($n) => "<p>abc\u{FFFD}def\u{FFFD}</p>",
    ],
    'Alternate line endings' => [
        'sizes' => [1],
        'input' => static fn($n) => "- a\n- b\r- c\r\n- d",
        'expected' => static fn($n) => "<ul>\n<li>a</li>\n<li>b</li>\n<li>c</li>\n<li>d</li>\n</ul>\n",
    ],
    'Multibyte leading whitespace' => [
        'extension' => 'commonmark',
        'sizes' => [300_000],
        'input' => static fn($n) => \str_repeat(' ', $n) . 'é',
        'expected' => static fn($n) => '<pre><code>' . \str_repeat(' ', $n - 4) . "é\n</code></pre>\n",
    ],
    'Multibyte inline delimiters' => [
        'extension' => 'commonmark',
        'sizes' => [100_000],
        'input' => static fn($n) => 'é' . \str_repeat('a_', $n),
        'expected' => static fn($n) => '<p>é' . \str_repeat('a_', $n) . "</p>\n",
    ],
    'Multibyte text before a long link destination' => [
        'ref' => 'https://github.com/thephpleague/commonmark/issues/1026',
        // The leading 'é' is load-bearing: it puts the cursor on the multibyte path, so every
        // character position within the destination must still translate to a byte offset in
        // constant time.
        'extension' => 'commonmark',
        'sizes' => [50_000, 200_000, 800_000],
        'input' => static fn($n) => 'é.![i](data:image/png;base64,' . \str_repeat('A', $n) . ')',
        'expected' => static fn($n) => '<p>é.<img src="data:image/png;base64,' . \str_repeat('A', $n) . '" alt="i" /></p>',
    ],
    'URL autolink that exceeds PCRE limits, followed by more prefixes' => [
        'extension' => 'autolink',
        'sizes' => [100_000, 200_000, 400_000],
        'input' => static fn($n) => 'http://a.b/' . \str_repeat('(www.a/%2f', $n),
    ],
    'URL autolink host that alternates letters and symbols' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 600_000],
        'input' => static fn($n) => 'www.' . \str_repeat('a+', $n) . '.com www.x.com',
        'expected' => static fn($n) => '<p><a href="http://www.' . \str_repeat('a+', $n) . '.com">www.' . \str_repeat('a+', $n) . ".com</a> <a href=\"http://www.x.com\">www.x.com</a></p>\n",
    ],
    'Repeated autolink prefixes with no dot or tag after them' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => \str_repeat('(http://a+', $n),
    ],
    'URL autolinks with many opening brackets in the query' => [
        // Without the JIT, matching these one at a time would reach PCRE's backtrack limit
        'extension' => 'autolink',
        'sizes' => [3_000, 30_000, 300_000],
        'input' => static fn($n) => 'http://a.b/?' . \str_repeat('a[', $n) . "^ http://c.d\n\n[a http://a.b/?" . \str_repeat('a[', $n) . '^ http://c.d',
        'expected' => static function ($n) {
            $url   = 'http://a.b/?' . \str_repeat('a[', $n - 1) . 'a';
            $links = '<a href="' . $url . '">' . $url . '</a>[^ <a href="http://c.d">http://c.d</a></p>';

            return '<p>' . $links . "\n<p>[a " . $links;
        },
    ],
    'Repeated invalid autolink prefixes on an ASCII line' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => 'a' . \str_repeat(' www.', $n),
    ],
    'Repeated invalid autolink prefixes' => [
        'extension' => 'autolink',
        'sizes' => [160_000],
        'input' => static fn($n) => 'é ' . \str_repeat('www. ', $n),
        'expected' => static fn($n) => '<p>é ' . \str_repeat('www. ', $n - 1) . "www.</p>\n",
    ],
    'Nested strong emphasis' => [
        'sizes' => [50, 500],
        'input' => static fn($n) => \str_repeat('*a **a ', $n) . 'b' . \str_repeat(' a** a*', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('<em>a <strong>a ', $n) . 'b' . \str_repeat(' a</strong> a</em>', $n) . '</p>',
    ],
    'Emphasis closers with no openers' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('a_ ', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('a_ ', $n - 1) . 'a_</p>',
    ],
    'Emphasis openers with no closers' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('_a ', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('_a ', $n - 1) . '_a</p>',
    ],
    'Openers and closers multiple of 3' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'a**b' . \str_repeat('c* ', $n),
        'expected' => static fn($n) => '<p>a**b' . \str_repeat('c* ', $n - 1) . 'c*</p>',
    ],
    'Delimiters that cannot open or close' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/172',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('*_* _ ', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('<em>_</em> _ ', $n - 1) . '<em>_</em> _</p>',
    ],
    'Link closers with no openers' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('a] ', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('a] ', $n - 1) . 'a]</p>',
    ],
    'Link openers with no closers' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[a ', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[a ', $n - 1) . '[a</p>',
    ],
    'Link openers and emphasis closers' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[ a_ ', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[ a_ ', $n - 1) . '[ a_</p>',
    ],
    'Mismatched openers and closers' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('*a_ ', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('*a_ ', $n - 1) . '*a_</p>',
    ],
    'Emphasis closers with varying run lengths' => [
        // A pile of openers that can never close, followed by closer runs of strictly
        // increasing length. Each distinct length must not mint a new openersBottom cache
        // key, otherwise every closer re-scans the entire pile.
        'extension' => 'commonmark',
        'sizes' => [25_000, 800_000],
        'input' => static function ($n) {
            $closers = '';
            for ($i = 1, $d = (int) \sqrt($n / 4.5); $i <= $d; $i++) {
                // Length 3i-1 keeps every closer at 2 (mod 3) so the "multiple of 3" rule
                // rejects every opener in the pile.
                $closers .= 'x' . \str_repeat('*', 3 * $i - 1) . 'y';
            }

            return \str_repeat('*a ', \intdiv($n - \strlen($closers), 3)) . $closers;
        },
    ],
    'Strikethrough closers with varying run lengths' => [
        // As above, but the pile is made of '*' openers which no '~' closer can ever match.
        'sizes' => [25_000, 800_000],
        'input' => static function ($n) {
            $closers = '';
            for ($l = 3, $k = (int) \sqrt(2 * $n / 3); $l < 3 + $k; $l++) {
                $closers .= 'a' . \str_repeat('~', $l) . ' ';
            }

            return \str_repeat(' *a', \intdiv($n - \strlen($closers), 3)) . $closers;
        },
    ],
    'Emphasis next to unmatched tildes' => [
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => \str_repeat('a**~~~b', 2 * $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('a<strong>~~~ba</strong>~~~b', $n) . '</p>',
    ],
    'Transparent delimiters next to each other' => [
        // Each run must stop at its own character instead of looking past all the others
        'extension' => 'transparent-delimiters',
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => \str_repeat('@=^', $n),
    ],
    'Delimiters without an index' => [
        'extension' => 'delimiters-without-index',
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => \str_repeat('{{a ', $n) . '[{{y}}](/u)',
        'expected' => static fn($n) => '<p>' . \str_repeat('{{a ', $n) . '<a href="/u">Y</a></p>',
    ],
    'Highlight closers with varying run lengths' => [
        // As above, but the pile is made of '*' openers which no '=' closer can ever match.
        // getDelimiterUse() returns 0 for every opener once the closer exceeds 2 characters,
        // so the cache key must not distinguish those longer closers from each other.
        'extension' => 'highlight',
        'sizes' => [25_000, 800_000],
        'input' => static function ($n) {
            $closers = '';
            for ($l = 3, $k = (int) \sqrt(2 * $n / 3); $l < 3 + $k; $l++) {
                $closers .= 'a' . \str_repeat('=', $l) . ' ';
            }

            return \str_repeat(' *a', \intdiv($n - \strlen($closers), 3)) . $closers;
        },
    ],
    'Nested smart quotes' => [
        'extension' => 'smartpunct',
        'sizes' => [10_000, 100_000, 500_000],
        'input' => static function ($n) {
            $k = \intdiv($n, 6);

            return \str_repeat("'a ", $k) . \str_repeat("a' ", $k);
        },
    ],
    'Smart quote pairs around emphasis openers' => [
        'extension' => 'smartpunct',
        'sizes' => [10_000, 100_000, 500_000],
        'input' => static function ($n) {
            $k = \intdiv($n, 15);

            return \str_repeat("'a \"a ", $k) . \str_repeat('*a ', $k) . \str_repeat("a' a\" ", $k);
        },
    ],
    'Many emoji shortcodes' => [
        'extension' => 'emoji',
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => \str_repeat(':heart:', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat("\u{2764}\u{FE0F}", $n) . '</p>',
    ],
    'Many unknown emoji shortcodes' => [
        'extension' => 'emoji',
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => ':heart:' . \str_repeat(' :unknown:', $n),
        'expected' => static fn($n) => "<p>\u{2764}\u{FE0F}" . \str_repeat(' :unknown:', $n) . '</p>',
    ],
    'Many colons that could start or end an emoji shortcode' => [
        'extension' => 'emoji',
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => ':heart: ' . \str_repeat(':a', $n),
        'expected' => static fn($n) => "<p>\u{2764}\u{FE0F} " . \str_repeat(':a', $n) . '</p>',
    ],
    'Many array slices with emoji shortcodes' => [
        'extension' => 'emoji',
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => \str_repeat('a[:-1:][0] a[:100:, 0] ', $n) . ':heart:',
        'expected' => static fn($n) => '<p>' . \str_repeat('a[:-1:][0] a[:100:, 0] ', $n) . "\u{2764}\u{FE0F}</p>",
    ],
    'Multibyte text with emoji shortcodes inside of words' => [
        'extension' => 'emoji',
        'sizes' => [1_000, 10_000, 50_000],
        'input' => static fn($n) => ':heart: é' . \str_repeat('a:heart:', $n),
        'expected' => static fn($n) => "<p>\u{2764}\u{FE0F} é" . \str_repeat('a:heart:', $n) . '</p>',
    ],
    'Unclosed emoji shortcode' => [
        'extension' => 'emoji',
        'sizes' => [1_000, 100_000, 1_000_000],
        'input' => static fn($n) => ':heart: :' . \str_repeat('a', $n),
        'expected' => static fn($n) => "<p>\u{2764}\u{FE0F} :" . \str_repeat('a', $n) . '</p>',
    ],
    'Pattern [ (](' => [
        'sizes' => [500, 5_000, 50_000],
        'input' => static fn($n) => \str_repeat('[ (](', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[ (](', $n) . '</p>',
    ],
    'Nested brackets' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[', $n) . 'a' . \str_repeat(']', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[', $n) . 'a' . \str_repeat(']', $n) . '</p>',
    ],
    'Nested brackets with a reference definition' => [
        // A single definition disables the empty-reference-map shortcut in ReferenceMap::get(),
        // so every closing bracket would otherwise normalize the whole span it encloses.
        'extension' => 'commonmark',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => "[x]: y\n\n" . \str_repeat('[', $n) . 'a' . \str_repeat(']', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[', $n) . 'a' . \str_repeat(']', $n) . '</p>',
    ],
    'Full reference links with long multibyte labels' => [
        'extension' => 'commonmark',
        'sizes' => [50, 100, 400],
        'input' => static fn($n) => '[' . \str_repeat('中', 999) . "]: /u\n\n" . \str_repeat('[a][' . \str_repeat('中', 1000) . ']', $n) . \str_repeat('[a][' . \str_repeat('中', 999) . ']', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[a][' . \str_repeat('中', 1000) . ']', $n) . \str_repeat('<a href="/u">a</a>', $n) . '</p>',
    ],
    'Backslash in link' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/157',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => '[' . \str_repeat('\\', $n) . "\n",
        'expected' => static fn($n) => '<p>[' . \str_repeat('\\', $n / 2) . '</p>',
    ],
    'Backslash in unclosed link title' => [
        'sizes' => [10, 100, 1_000],
        'input' => static fn($n) => '[test](\\url "' . \str_repeat('\\', $n) . "\n",
        'expected' => static fn($n) => '<p>[test](\\url &quot;' . \str_repeat('\\', $n / 2) . '</p>',
    ],
    'Unclosed inline links (1)' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/129',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[](', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[](', $n) . '</p>',
    ],
    'Unclosed inline links (2)' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/129',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[a](b', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[a](b', $n) . '</p>',
    ],
    'Unclosed inline links with whitespace after the paren' => [
        // The space is load-bearing: it routes each "(" through the whitespace skip in
        // Cursor::advanceToNextNonSpaceOrNewline() as well as the destination scan in
        // LinkParserHelper. Every other case here puts a non-space directly after the "(", so the
        // destination scan is the only one they cover.
        'sizes' => [10_000, 50_000, 200_000],
        'input' => static fn($n) => \str_repeat('[a]( b', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[a]( b', $n) . '</p>',
    ],
    'Unclosed inline links (3)' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/129',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[a](<b', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('[a](&lt;b', $n) . '</p>',
    ],
    'Unclosed inline links (4)' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/129',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[a](<b', $n) . '>',
        // The final `<b>` is raw inline HTML
        'expected' => static fn($n) => '<p>' . \str_repeat('[a](&lt;b', $n - 1) . '[a](<b></p>',
    ],
    'Nested blockquotes' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/129',
        'sizes' => [100, 1_000],
        'input' => static fn($n) => \str_repeat('> ', $n) . "a\n",
        'expected' => static fn($n) => \str_repeat("<blockquote>\n", $n) . "<p>a</p>\n" . \str_repeat("</blockquote>\n", $n),
    ],
    'Backticks' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/129',
        'sizes' => [500, 1_000, 2_000, 4_000],
        'input' => static fn($n) => \implode('', \array_map(static fn($i) => 'e' . \str_repeat('`', $i), \range(1, $n))),
    ],
    'Unclosable backtick opener followed by many runs' => [
        // The leading two-backtick run can never be closed by any of the one-backtick runs that
        // follow, so locating its closer has to walk every one of them. Unlike 'Backticks' above,
        // whose input size grows much faster than its run count and so cannot be scaled far, this
        // one stays linear in size, which is what makes the per-run cost visible: it times out if
        // the closer scan ever copies the remainder per call instead of matching in place.
        'sizes' => [25_000, 100_000, 400_000],
        'input' => static fn($n) => '`` ' . \str_repeat('`a ', $n),
    ],
    'Escaped backticks splitting backtick runs' => [
        // Each escape leaves a one-backtick opener inside a two-backtick run, so no run of that length
        // is ever seen; the closer scan must remember there is none instead of rescanning every time.
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => \str_repeat('\\``', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('``', $n) . '</p>',
    ],
    'Escaped backticks splitting space-separated backtick runs' => [
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => \str_repeat('\\`` ', $n),
    ],
    'Many backticks' => [
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => 'a ' . \str_repeat('`', $n),
    ],
    'Backtick fence with a backtick in the info string' => [
        'extension' => 'commonmark',
        'sizes' => [10_000, 40_000, 160_000],
        // The trailing backtick is essential: it makes the "no backtick in the info string"
        // check fail, which is what forces the fence-length matching to be retried.
        'input' => static fn($n) => \str_repeat('`', $n / 2) . \str_repeat('a', $n / 2) . "`\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('`', $n / 2) . \str_repeat('a', $n / 2) . '`</p>',
    ],
    'Many ref. definitions' => [
        'ref' => 'https://github.com/commonmark/commonmark.js/issues/129',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat("[a]: u\n", $n),
    ],
    'Huge horizontal rule' => [
        'sizes' => [500, 5_000],
        'input' => static fn($n) => \str_repeat('*', $n) . "\n",
        'expected' => static fn($n) => '<hr />',
    ],
    'CVE-2022-39209' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-cgh3-p57x-9q7q',
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('![l', $n) . "\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('![l', $n) . '</p>',
    ],
    'CVE-2023-22486' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-r572-jvj2-3m8p',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('![[]()', $n) . "\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('![<a href=""></a>', $n) . '</p>',
    ],
    'CVE-2023-22484' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-24f7-9frr-5h2r',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => '</' . \str_repeat('<!--', $n) . "\n",
        'expected' => static fn($n) => '<p>&lt;/' . \str_repeat('&lt;!--', $n) . '</p>',
    ],
    'CVE-2023-22483 test 1' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => "-1" . \str_repeat("<?x", $n) . "y\n",
        'expected' => static fn($n) => '<p>-1' . \str_repeat('&lt;?x', $n) . 'y</p>',
    ],
    'CVE-2023-22483 test 2 (tables)' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat("|-\nt>|-\n", $n) . "y\n",
        'expected' => static fn($n) => '<p>' . \str_repeat("|-\nt&gt;|-\n", $n) . 'y</p>',
    ],
    'CVE-2023-22483 test 3' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'sizes' => [1_000, 10_000, 20_000, 40_000],
        'input' => static fn($n) => \str_repeat('*t ', $n) . \str_repeat('_t*_ ', $n) . "\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('<em>t ', $n) . \str_repeat('_t</em>_ ', $n - 1) . '_t</em>_</p>',
    ],
    'CVE-2023-22483 test 4 (tables)' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => "x\n| - |\n" . \str_repeat("|", $n) . "y\n",
        'expected' => static fn($n) => "<table>\n<thead>\n<tr>\n<th>x</th>\n</tr>\n</thead>\n<tbody>\n<tr>\n<td></td>\n</tr>\n</tbody>\n</table>\n",
    ],
    'CVE-2023-22483 test 5 (autolink)' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('z_www.', $n) . "\n",
    ],
    'CVE-2023-22483 test 6' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'sizes' => [100, 1_000, 10_000, 100_000],
        'input' => static fn($n) => "[f]:u\n\"\n" . \str_repeat("[f]\n", $n) . "[f]:u \"t\n",
    ],
    'CVE-2023-22483 test 7 (autolink)' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => "www." . \str_repeat(")", $n) . "\n",
        'expected' => static fn($n) => '<p>www.' . \str_repeat(')', $n) . '</p>',
    ],
    'CVE-2023-22483 test 8 (tables)' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => ":-\n" . \str_repeat(":\n", $n) . ":-\n",
        'expected' => static fn($n) => "<p>:-\n" . \str_repeat(":\n", $n - 2) . ":</p>\n<table>\n<thead>\n<tr>\n<th align=\"left\">:</th>\n</tr>\n</thead>\n</table>",
    ],
    'CVE-2023-22483 test 9 (autolink)' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat("<http://s", $n) . "\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('&lt;http://s', $n) . '</p>',
    ],
    'CVE-2023-22483 test 10 (strikethrough)' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => '~e' . \str_repeat(',z~~', $n) . "\n",
        'expected' => static fn($n) => '<p>~e' . \str_repeat(',z~~', $n) . '</p>',
    ],
    'CVE-2023-22483 test 11 (deeply-nested blockquotes)' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-29g3-96g3-jg6c',
        'sizes' => [100, 1_000, 2_000, 3_000],
        'input' => static fn($n) => \str_repeat(">", $n) . \str_repeat(".", $n) . "\n",
        'expected' => static fn($n) => \str_repeat("<blockquote>\n", $n) . '<p>' . \str_repeat('.', $n) . "</p>\n" . \str_repeat("</blockquote>\n", $n),
    ],
    'CVE-2023-24824 test 1' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-66g8-4hjf-77xh',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat(">", $n) . \str_repeat("a*", $n) . "\n",
        'configuration' => [
            'max_nesting_level' => 1_000,
        ],
    ],
    'CVE-2023-24824 test 2' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-66g8-4hjf-77xh',
        'sizes' => [500, 5_000, 50_000],
        'input' => static fn($n) => \str_repeat(" -", $n) . 'x' . \str_repeat("\n", $n),
        'configuration' => [
            'max_nesting_level' => 500,
        ],
    ],
    'Nested list markers with trailing blanks (limited nesting)' => [
        'ref' => 'https://github.com/thephpleague/commonmark/issues/243',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('- ', $n) . "x\n" . \str_repeat("\n", $n),
        'configuration' => [
            'max_nesting_level' => 100,
        ],
    ],
    'CVE-2023-26485 test 1' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-r8vr-c48j-fcc5',
        'sizes' => [50, 500, 5_000], // ideally should be 1000, 10_000, 100_000 but recursive rendering makes large sizes fail
        'input' => static fn($n) => \str_repeat('_', $n) . '.' . \str_repeat('_', $n) . "\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('<strong>', $n/2) . '.' . \str_repeat('</strong>', $n/2) . '</p>',
    ],
    'CVE-2023-26485 test 1 (limited delimiters)' => [
        'ref' => 'https://github.com/thephpleague/commonmark/security/advisories/GHSA-h4px-59g8-q37c',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('_', $n) . '.' . \str_repeat('_', $n) . "\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('_', $n) . '.' . \str_repeat('_', $n) . '</p>',
        'configuration' => [
            'max_delimiters_per_line' => 1_000,
        ],
    ],
    'CVE-2023-26485 test 2' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-r8vr-c48j-fcc5',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => "1.\n" . \str_repeat(" 2.\n", $n),
        'expected' => static fn($n) => "<ol>\n<li></li>\n" . \str_repeat("<li></li>\n", $n) . "</ol>\n",
    ],
    'CVE-2023-26485 test 3' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-r8vr-c48j-fcc5',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat(" -\n", $n) . "x\n",
        'expected' => static fn($n) => "<ul>\n" . \str_repeat("<li></li>\n", $n) . "</ul>\n<p>x</p>",
    ],
    'CVE-2023-37463 test 1' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-w4qg-3vf7-m9x5',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => '|' . \str_repeat('x|', $n) . "\n|" . \str_repeat('-|', $n) . "\n",
        'expected' => static fn($n) => "<table>\n<thead>\n<tr>\n" . \str_repeat("<th>x</th>\n", $n) . "</tr>\n</thead>\n</table>\n",
    ],
    'CVE-2023-37463 test 2' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-w4qg-3vf7-m9x5',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => '|' . \str_repeat('x|', $n) . "\n|" . \str_repeat('-|', $n) . "\n" . \str_repeat("a\n", $n),
    ],
    'GHSA-3q6v-r5mr-hxv8 test 1 (table start parser rescanning paragraph)' => [
        'ref' => 'https://github.com/thephpleague/commonmark/security/advisories/GHSA-3q6v-r5mr-hxv8',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat("12345678\n", $n),
        'expected' => static fn($n) => '<p>' . \str_repeat("12345678\n", $n - 1) . '12345678</p>',
    ],
    'GHSA-3q6v-r5mr-hxv8 test 2 (long delimiter row)' => [
        'ref' => 'https://github.com/thephpleague/commonmark/security/advisories/GHSA-3q6v-r5mr-hxv8',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        // The trailing double pipe makes the delimiter row invalid only once the whole line has been scanned
        'input' => static fn($n) => "|\n" . \str_repeat('-|', $n) . "|\n",
        'expected' => static fn($n) => "<p>|\n" . \str_repeat('-|', $n) . '|</p>',
    ],
    'GHSA-3q6v-r5mr-hxv8 test 3 (long delimiter row, multibyte)' => [
        'ref' => 'https://github.com/thephpleague/commonmark/security/advisories/GHSA-3q6v-r5mr-hxv8',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => "|\n" . \str_repeat('-|', $n) . "\u{e9}\n",
        'expected' => static fn($n) => "<p>|\n" . \str_repeat('-|', $n) . "\u{e9}</p>",
    ],
    'GHSA-3q6v-r5mr-hxv8 test 4 (long multibyte header row)' => [
        'ref' => 'https://github.com/thephpleague/commonmark/security/advisories/GHSA-3q6v-r5mr-hxv8',
        'extension' => 'table',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => "\u{e9}" . \str_repeat('a|', $n) . "\n|-|\n",
        'expected' => static fn($n) => "<p>\u{e9}" . \str_repeat('a|', $n) . "\n|-|</p>",
    ],
    'GHSA-3jp3-hwvj-8g9p test 1 (many tables with auto-completed cells)' => [
        'ref' => 'https://github.com/thephpleague/commonmark/security/advisories/GHSA-3jp3-hwvj-8g9p',
        'extension' => 'table',
        'sizes' => [2, 20, 200],
        // Each table is missing exactly 10,000 cells, so the first one uses the whole default limit
        'input' => static fn($n) => \str_repeat(\str_repeat('|a', 101) . "|\n" . \str_repeat('|-', 101) . "|\n" . \str_repeat("a\n", 100) . "\n", $n),
        'expected' => static function ($n) {
            $head  = "<table>\n<thead>\n<tr>\n" . \str_repeat("<th>a</th>\n", 101) . "</tr>\n</thead>\n<tbody>\n";
            $first = $head . \str_repeat("<tr>\n<td>a</td>\n" . \str_repeat("<td></td>\n", 100) . "</tr>\n", 100) . "</tbody>\n</table>\n";
            $other = $head . \str_repeat("<tr>\n<td>a</td>\n</tr>\n", 100) . "</tbody>\n</table>\n";

            return $first . \str_repeat($other, $n - 1);
        },
    ],
    'Many tables inside deeply nested lists' => [
        // Each table looks up its document. Every line must repeat the indentation of the lists it is in (a tab covers
        // two levels here), so the total distance to the document stays proportional to the size of the input.
        'extension' => 'table',
        'sizes' => [50, 100, 200],
        'input' => static fn($n) => \str_repeat('- ', 2 * $n) . "x\n\n" . \str_repeat(\str_repeat("\t", $n) . "a|b\n" . \str_repeat("\t", $n) . "-|-\n\n", $n),
    ],
    'CVE-2023-37463 test 3' => [
        'ref' => 'https://github.com/github/cmark-gfm/security/advisories/GHSA-w4qg-3vf7-m9x5',
        'extension' => 'footnotes',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat("[^1]:\n", $n) . \str_repeat("\n", $n),
        'expected' => static fn($n) => '',
    ],
    'Duplicate footnote definitions' => [
        'extension' => 'footnotes',
        'sizes' => [200, 2_000, 20_000],
        'input' => static fn($n) => \str_repeat('[^a] ', $n) . "\n\n" . \str_repeat("[^a]: x\n\n", $n),
    ],
    'Repeated footnote references with case-variant labels' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static function ($n) {
            $refs = $defs = '';
            for ($i = 0; $i < $n; $i++) {
                $label = '';
                for ($bit = 0; $bit < 16; $bit++) {
                    $label .= ($i >> $bit) & 1 ? 'A' : 'a';
                }

                $refs .= "x[^$label] y[^$label] ";
                $defs .= "[^$label]: z\n\n";
            }

            return $refs . "\n\n" . $defs;
        },
    ],
    'Footnote labels containing key path delimiters' => [
        'extension' => 'footnotes',
        'sizes' => [64, 256, 1_024],
        // Every label below is a distinct spelling of the same "." / "/" separated path, so any
        // implementation storing backrefs under a delimited key path collapses them onto a single
        // shared entry and generates a quadratic number of backrefs.
        'input' => static function ($n) {
            $spell = static function (int $bits) {
                $label = 'a';
                for ($i = 0; $i < 10; $i++) {
                    $label .= ($bits >> $i) & 1 ? '.' : '/';
                    $label .= 'a';
                }

                return $label;
            };

            $refs = $definitions = '';
            for ($i = 0; $i < $n; $i++) {
                $refs        .= '[^' . $spell($i) . '] ';
                $definitions .= '[^' . $spell($i) . "]: x\n\n";
            }

            return $refs . "\n\n" . $definitions;
        },
    ],
    'Duplicate heading permalink slugs' => [
        'extension' => 'heading-permalink',
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static fn($n) => \str_repeat("# a\n\n", $n),
    ],
    'Table of contents placeholders' => [
        'ref' => 'https://github.com/thephpleague/commonmark/pull/1134',
        // The entry cap is load-bearing: every placeholder legitimately renders its own copy of
        // the table of contents, so with headings and placeholders both proportional to n the
        // uncapped output is quadratic no matter how efficiently each copy is produced. The cap
        // bounds the copies, so both time and output must stay linear in the input.
        'extension' => 'table-of-contents',
        'configuration' => [
            'table_of_contents' => [
                'position' => 'placeholder',
                'placeholder' => '[TOC]',
                'max_placeholder_entries' => 50_000,
            ],
        ],
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static fn($n) => \str_repeat("# a\n\n", $n) . \str_repeat("[TOC]\n\n", $n),
    ],
    'GHSA-3jp3-hwvj-8g9p test 2 (long heading repeated by table of contents placeholders)' => [
        'ref' => 'https://github.com/thephpleague/commonmark/security/advisories/GHSA-3jp3-hwvj-8g9p',
        'extension' => 'table-of-contents',
        'configuration' => [
            'table_of_contents' => [
                'position' => 'placeholder',
                'placeholder' => '[TOC]',
                'max_placeholder_entries' => 1_000,
            ],
        ],
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static fn($n) => '# x' . \str_repeat('"', $n) . "\n\n" . \str_repeat("[TOC]\n\n", 1_000),
    ],
    'Duplicate inline footnote labels' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static fn($n) => \str_repeat("^[a]\n\n", $n),
    ],
    'Unpaired smart quotes' => [
        // Every quote is preceded by a letter and followed by a space, making it can-close-only,
        // so none of them ever pair up and all of them survive to ReplaceUnpairedQuotesListener.
        // The long runs of text between them matter: the listener merges each replacement into
        // its left neighbour, so the cost must depend on the bytes added, not on the bytes already
        // accumulated in that neighbour.
        'extension' => 'smartpunct',
        'sizes' => [4_000, 16_000, 64_000],
        'input' => static fn($n) => \str_repeat(\str_repeat('a', 63) . '" ', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat(\str_repeat('a', 63) . "\u{201D} ", $n - 1) . \str_repeat('a', 63) . "\u{201D}</p>",
    ],
    'Many hyphens' => [
        'extension' => 'smartpunct',
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => 'a ' . \str_repeat('-', $n),
    ],
    'Many spaced periods' => [
        'extension' => 'smartpunct',
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => 'a ' . \str_repeat('. ', $n),
    ],
    'Escaped hyphens splitting dash runs' => [
        'extension' => 'smartpunct',
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => \str_repeat('\\---', $n),
    ],
    'Escaped periods splitting ellipses' => [
        'extension' => 'smartpunct',
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => \str_repeat('\\....', $n),
    ],
    'Many attributes in one list' => [
        // Sized to stay within MAX_ATTRIBUTE_LIST_BYTES (8192 bytes, ~2,700 attributes).
        'extension' => 'attributes',
        'sizes' => [500, 1_000, 2_000],
        'input' => static fn($n) => '{' . \str_repeat('#a ', $n) . "}\nx",
        'expected' => static fn($n) => '<p id="a">x</p>',
    ],
    'Oversized attribute list' => [
        // Beyond that bound the list must degrade quickly into a literal paragraph.
        'extension' => 'attributes',
        'sizes' => [20_000, 80_000],
        'input' => static fn($n) => '{' . \str_repeat('#a ', $n) . "}\nx",
        'expected' => static fn($n) => '<p>{' . \str_repeat('#a ', $n - 1) . "#a }\nx</p>",
    ],
    'Unclosed attribute braces' => [
        'extension' => 'attributes',
        'sizes' => [25_000, 100_000, 400_000],
        'input' => static fn($n) => \str_repeat('{', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('{', $n) . '</p>',
    ],
    'Unclosed attribute lists after text' => [
        'extension' => 'attributes',
        'sizes' => [10_000, 40_000, 160_000],
        'input' => static fn($n) => \str_repeat('a{#', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('a{#', $n) . '</p>',
    ],
    'Ambiguous attribute tokens before an unreachable closing brace' => [
        // '#a{#a' can be read as one id or several, so a list regex that backtracks tries
        // exponentially many splits at every '{' before giving up; the ' "' makes the '}' unreachable.
        'extension' => 'attributes',
        'sizes' => [4_000, 16_000, 64_000],
        'input' => static fn($n) => \str_repeat('{#a', $n) . ' "}',
        'expected' => static fn($n) => '<p>' . \str_repeat('{#a', $n) . ' &quot;}</p>',
    ],
    'Ambiguous attribute tokens on consecutive lines' => [
        // As above, but each line is a separate attempt by the block-level attributes parser.
        'extension' => 'attributes',
        'sizes' => [2_000, 8_000, 32_000],
        'input' => static fn($n) => \str_repeat('{' . \str_repeat('#a', 18) . " \"}\n", $n),
        'expected' => static fn($n) => '<p>' . \rtrim(\str_repeat('{' . \str_repeat('#a', 18) . " &quot;}\n", $n)) . '</p>',
    ],
    'Adjacent inline attributes at start of block' => [
        'extension' => 'attributes',
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static fn($n) => \str_repeat('{#a}', $n),
        'expected' => static fn($n) => '<p id="a"></p>',
    ],
    'Adjacent inline attributes separated by text' => [
        'extension' => 'attributes',
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static fn($n) => \str_repeat('x {#a}', $n),
        'expected' => static fn($n) => '<p id="a">' . \str_repeat('x', $n) . '</p>',
    ],
    'Adjacent attribute blocks' => [
        // The link reference definitions are load-bearing: they keep each attributes block at
        // its default TARGET_NEXT while erasing themselves from the AST, welding the blocks
        // into one contiguous sibling chain with nothing in it to stop a forward walk.
        'extension' => 'attributes',
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static fn($n) => \str_repeat("{#a}\n[a]: u\n", $n),
        'expected' => static fn($n) => '',
    ],
    'Adjacent inline attribute classes at start of block' => [
        // Unlike '#id', which overwrites a scalar, '.class' appends to a list which is then
        // written to the target and read back by the next node.
        'extension' => 'attributes',
        'sizes' => [2_000, 8_000, 32_000],
        'input' => static fn($n) => \str_repeat('{.c}', $n),
        'expected' => static fn($n) => '<p class="' . \rtrim(\str_repeat('c ', $n)) . '"></p>',
    ],
    'Adjacent attribute blocks with classes' => [
        'extension' => 'attributes',
        'sizes' => [2_000, 8_000, 32_000],
        'input' => static fn($n) => \str_repeat("{.c}\n\n", $n),
        'expected' => static fn($n) => '',
    ],
    'Attribute block classes on consecutive lines' => [
        // Every line is merged into the same block by AttributesBlockContinueParser.
        'extension' => 'attributes',
        'sizes' => [2_000, 8_000, 32_000],
        'input' => static fn($n) => \str_repeat("{.c}\n", $n),
        'expected' => static fn($n) => '',
    ],
    // The three cases below give every node a name of its own, so the set of attributes the
    // target has collected grows by one on each of them. The '{#a}' and '{.c}' cases above
    // cannot catch a cost that scales with that set: one overwrites a single key and the other
    // only ever touches the class list.
    'Adjacent inline attributes with distinct names' => [
        'extension' => 'attributes',
        'sizes' => [1_000, 4_000, 16_000],
        // Quoted so the case can't depend on how an unquoted value treats a following '}{'.
        'input' => static fn($n) => \implode('', \array_map(static fn($i) => "{a$i=\"v\"}", \range(0, $n - 1))),
        'expected' => static fn($n) => '<p ' . \implode(' ', \array_map(static fn($i) => "a$i=\"v\"", \range(0, $n - 1))) . '></p>',
    ],
    'Attribute block distinct names on consecutive lines' => [
        'extension' => 'attributes',
        'sizes' => [2_000, 8_000, 32_000],
        'input' => static fn($n) => \implode('', \array_map(static fn($i) => "{a$i=v}\n", \range(0, $n - 1))),
        'expected' => static fn($n) => '',
    ],
    'Adjacent attribute blocks with distinct names' => [
        // As above, the link reference definitions keep every block at TARGET_NEXT, so all of
        // them apply to the closing paragraph - which renders them in reverse.
        'extension' => 'attributes',
        'sizes' => [1_000, 4_000, 16_000],
        'input' => static fn($n) => \implode('', \array_map(static fn($i) => "{a$i=v}\n[a]: u\n", \range(0, $n - 1))) . 'para',
        'expected' => static fn($n) => '<p ' . \implode(' ', \array_map(static fn($i) => "a$i=\"v\"", \range($n - 1, 0))) . '>para</p>',
    ],
    'HTML comment opener with a later >' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'x ' . \str_repeat('<!--', $n) . " >\n",
        'expected' => static fn($n) => '<p>x ' . \str_repeat('&lt;!--', $n) . ' &gt;</p>',
    ],
    'Processing instruction opener with a later >' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'x ' . \str_repeat('<?', $n) . " >\n",
        'expected' => static fn($n) => '<p>x ' . \str_repeat('&lt;?', $n) . ' &gt;</p>',
    ],
    'CDATA opener with a later >' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'x ' . \str_repeat('<![CDATA[', $n) . ">\n",
        'expected' => static fn($n) => '<p>x ' . \str_repeat('&lt;![CDATA[', $n) . '&gt;</p>',
    ],
    'Unterminated HTML declaration' => [
        'extension' => 'commonmark',
        'sizes' => [100_000, 500_000, 1_000_000],
        'input' => static fn($n) => 'x <!A' . \str_repeat('a', $n),
        'expected' => static fn($n) => '<p>x &lt;!A' . \str_repeat('a', $n) . "</p>\n",
    ],
    'Many inline tag starts' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'é ' . \str_repeat('<a ', $n) . ">\n",
    ],
    'Declaration opener without >' => [
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'x ' . \str_repeat('<!A', $n) . "\n",
        'expected' => static fn($n) => '<p>x ' . \str_repeat('&lt;!A', $n) . '</p>',
    ],
    'ATX heading with spaces before a non-closing #' => [
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => '# a' . \str_repeat(' ', $n) . "a#b\n",
        'expected' => static fn($n) => '<h1>a' . \str_repeat(' ', $n) . 'a#b</h1>',
    ],
    'Email autolink local part without @' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => \str_repeat('a.', $n) . "\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('a.', $n) . '</p>',
    ],
    'Email autolink followed by many trailing periods' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => 'a@b.com' . \str_repeat('.', $n) . "\n",
        'expected' => static fn($n) => '<p><a href="mailto:a@b.com">a@b.com</a>' . \str_repeat('.', $n) . '</p>',
    ],
    'Email autolink candidate ending in many periods' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => 'a@b.' . \str_repeat('.', $n) . "\n",
        'expected' => static fn($n) => '<p>a@b.' . \str_repeat('.', $n) . '</p>',
    ],
    'Email autolink with many domain labels' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => 'a@b' . \str_repeat('.a', $n) . " contact@example.com\n",
        'expected' => static fn($n) => '<p><a href="mailto:a@b' . \str_repeat('.a', $n) . '">a@b' . \str_repeat('.a', $n) . '</a> <a href="mailto:contact@example.com">contact@example.com</a></p>',
    ],
    'Rejected email autolink with many domain labels' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => 'a@b' . \str_repeat('.a', $n) . ".1 contact@example.com\n",
        'expected' => static fn($n) => '<p>a@b' . \str_repeat('.a', $n) . '.1 <a href="mailto:contact@example.com">contact@example.com</a></p>',
    ],
    'Email autolink candidates without a domain' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => \str_repeat('a@ ', $n) . "contact@example.com\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('a@ ', $n) . '<a href="mailto:contact@example.com">contact@example.com</a></p>',
    ],
    'Email autolink candidates each followed by another @' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => \str_repeat('a.1@', $n) . " contact@example.com\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('a.1@', $n) . ' <a href="mailto:contact@example.com">contact@example.com</a></p>',
    ],
    'Email autolink candidates without a domain dot' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => \str_repeat('a@b+', $n) . " contact@example.com\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('a@b+', $n) . ' <a href="mailto:contact@example.com">contact@example.com</a></p>',
    ],
    'Email autolink with a long xmpp resource' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_500_000],
        'input' => static fn($n) => 'xmpp:a@b.c/' . \str_repeat('a.', $n) . "a\n",
        'expected' => static fn($n) => '<p><a href="xmpp:a@b.c/' . \str_repeat('a.', $n) . 'a">xmpp:a@b.c/' . \str_repeat('a.', $n) . 'a</a></p>',
    ],
    'Rejected email autolinks with an empty xmpp resource' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 500_000],
        'input' => static fn($n) => \str_repeat('xmpp:a@b.c2/... ', $n) . "a\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('xmpp:a@b.c2/... ', $n) . 'a</p>',
    ],
    'Underscores that could start an email address' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000],
        'input' => static fn($n) => \str_repeat('_a', $n),
        'expected' => static fn($n) => '<p>' . \str_repeat('_a', $n) . '</p>',
    ],
    'Email autolinks before underscores that close nothing' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 20_000],
        'input' => static fn($n) => \str_repeat('*a ', $n) . \str_repeat('a@b.c_ ', $n) . "a\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('*a ', $n) . \str_repeat('a@b.c_ ', $n) . 'a</p>',
    ],
    'Email autolinks before underscores that close emphasis' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 20_000],
        'input' => static fn($n) => \str_repeat('_a@b.c_ ', $n) . "a\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('<em><a href="mailto:a@b.c">a@b.c</a></em> ', $n) . 'a</p>',
    ],
    'Repeated email autolink schemes' => [
        'extension' => 'autolink',
        'sizes' => [10_000, 100_000, 1_000_000],
        'input' => static fn($n) => \str_repeat('mailto:xmpp:', $n) . "\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('mailto:xmpp:', $n) . '</p>',
    ],
    'Unterminated footnote references' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[^', $n) . " ]\n",
    ],
    'Footnote references closing inside code spans' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[^`x] ', $n) . "\n",
    ],
    'Footnote references with escaped backticks' => [
        // Looking for a code span in each label must not run past the end of that label
        'extension' => 'footnotes',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('[^\\`x] ', $n) . "\n",
    ],
    'Inline footnotes closing inside a code span' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('^[a ', $n) . "`]`\n",
        'expected' => static fn($n) => '<p>' . \str_repeat('^[a ', $n) . '<code>]</code></p>',
    ],
    'Inline footnotes with unclosed bracket pairs' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 5_000, 20_000],
        'input' => static fn($n) => \str_repeat('^[a [b] ', $n) . "\n",
    ],
    'Inline footnotes with unclosed HTML and link destinations' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 5_000, 20_000],
        'input' => static fn($n) => \str_repeat('^[a <!-- <a title="` [b](c "', $n) . "\n",
    ],
    'Inline footnotes hidden in link destinations' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 5_000, 20_000],
        'input' => static fn($n) => '^[a ' . \str_repeat('[b](^[a) ', $n) . "^[a\n",
    ],
    'Inline footnotes hidden in code spans that start in link destinations' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 5_000, 20_000],
        'input' => static fn($n) => '^[a ' . \str_repeat('[b](`) `^[a` ', $n) . "^[a\n",
    ],
    'Inline footnotes hidden in HTML after link destinations' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 5_000, 20_000],
        'input' => static fn($n) => 'é^[a ' . \str_repeat('[b](`) <!--` ^[a ', $n) . "\t-->\n",
    ],
    'Inline footnotes hidden before unclosed link destinations' => [
        // With few footnotes for the size, most searches happen before the limit on reading text again is reached
        'extension' => 'footnotes',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => '^[a ' . \str_repeat('[b](^[a) ', (int) \sqrt($n)) . \str_repeat('[z](', 31) . '^[' . \str_repeat('x', $n) . "\n",
    ],
    'Inline footnotes hidden before an unclosed HTML tag' => [
        'extension' => 'footnotes',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'é^[a ' . \str_repeat('[b](^[a) ', (int) \sqrt($n)) . '<a b="^["' . \str_repeat(' b', $n) . "\n",
    ],
    'Inline footnotes after comment openers in attributes' => [
        'extension' => 'footnotes-attributes',
        'sizes' => [1_000, 5_000, 20_000],
        'input' => static fn($n) => 'é' . \str_repeat('x{a="<!--"} ^[a ', $n) . "\t-->\n",
    ],
    'Footnote references containing comment openers in attributes' => [
        'extension' => 'footnotes-attributes',
        'sizes' => [1_000, 5_000, 20_000],
        'input' => static fn($n) => 'é' . \str_repeat('[^y{a="<!--x"}] ', $n) . "\t-->\n",
    ],
    'Inline footnotes jumping to unclosed backtick runs in reverse order' => [
        // Each footnote skips to a backtick run just before the one that the previous footnote skipped to
        'extension' => 'footnotes-attributes',
        'sizes' => [200_000],
        'input' => static function ($n) {
            $ticks = \array_map(static fn($i) => \str_repeat('`', $i + 1), \range(1, (int) (1.35 * $n ** (1 / 3))));

            return \implode('', \array_map(static fn($t) => '^[[]{a="' . $t . '"}', $ticks)) . ' ' . \implode(' ', \array_reverse($ticks)) . ' ^[ ' . \str_repeat('` ', $n) . "\n";
        },
    ],
    'URL autolink ending in a semicolon' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'http://a.b/' . \str_repeat('a', $n) . ";\n",
    ],
    'URL autolink with long userinfo followed by more autolinks' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'http://' . \str_repeat('a', $n) . " http://c.d www.e.f\n",
        'expected' => static fn($n) => '<p><a href="http://' . \str_repeat('a', $n) . '">http://' . \str_repeat('a', $n) . '</a> <a href="http://c.d">http://c.d</a> <a href="http://www.e.f">www.e.f</a></p>',
    ],
    'URL autolinks with long paths' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('(http://a.b/', $n) . "\n",
    ],
    'URL autolinks with queries inside open brackets' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 5_000, 25_000],
        'input' => static fn($n) => \str_repeat('[ ', $n) . \str_repeat('](http://a.b/?c', $n) . "\n",
    ],
    'URL autolink with many bracket pairs in the query' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => '[ http://a.b/?' . \str_repeat('[]', $n) . "\n",
    ],
    'Rejected URL autolink hosts followed by long paths' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('(http://a_b/', $n) . "\n",
    ],
    'Rejected www autolink hosts followed by long paths' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('(www.a_b.c/', $n) . "\n",
    ],
    'URL autolink hosts starting with punctuation followed by long paths' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('(http://-a.b/', $n) . "\n",
    ],
    'Non-ASCII URL autolink hosts' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => 'www.' . \str_repeat('é', $n) . "\n",
    ],
    'Overlapping www. autolink prefixes in one long host' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('_www.a', $n) . "\n",
    ],
    'Overlapping www. autolink prefixes with long labels' => [
        'extension' => 'autolink',
        'sizes' => [100, 1_000, 10_000],
        'input' => static fn($n) => \str_repeat('_www.' . \str_repeat('a', 100), $n) . "\n",
    ],
    'Rejected www autolink hosts followed by symbols' => [
        'extension' => 'autolink',
        'sizes' => [1_000, 10_000, 100_000],
        'input' => static fn($n) => \str_repeat('~www.a_a+', $n) . "\n",
    ],
];

print("Running " . \count($cases) . " pathological test cases with pcre.jit=$jit\n\n");

$failures = [];
foreach ($cases as $name => $case) {
    print("\033[1m$name\033[0m");
    if (isset($case['ref'])) {
        print(" (\033[4;34m{$case['ref']}\033[0m)");
    }
    print("\n");

    $lastRunTime = null;
    $lastInputSize = null;
    $lastOutputSize = null;
    foreach ($case['sizes'] as $size) {
        printf('  - %s: ', number_format($size));

        $input     = $case['input']($size);
        $inputSize = \strlen($input);

        if ($lastInputSize === null) {
            $timeout = 5; // 5 seconds
        } else {
            // Ideally, these cases should run in linear time or better,
            // but we'll allow a 50% margin of error locally (or 2x in CI)
            if (isset($_ENV['CI']) || isset($_SERVER['CI'])) {
                $timeout = \ceil($lastRunTime * $inputSize / $lastInputSize * 2);
            } else {
                $timeout = \ceil($lastRunTime * $inputSize / $lastInputSize * 1.5);
            }
            // But regardless of this, we always want to wait at least 5 seconds,
            // and at most 60 seconds.
            $timeout = \max(5, \min(60, $timeout));
        }

        if (isset($_ENV['CI']) || isset($_SERVER['CI'])) {
            $command = ['php', ...$phpArgs, 'convert.php', \json_encode($case['configuration'] ?? [])];
        } else {
            $command = ['php', '-n', ...$phpArgs, 'convert.php', \json_encode($case['configuration'] ?? [])];
        }

        if (isset($case['extension'])) {
            $command[] = $case['extension'];
        }

        $process = new Process($command, __DIR__, null, $input, $timeout);

        $startTime = \microtime(true);
        try {
            $result = $process->run();
            $executionTime = \round(\microtime(true) - $startTime, 3);

            if ($lastRunTime !== null) {
                $relativeDifference = \round($executionTime / $lastRunTime, 1);
                printf("%.3f seconds (%sx slower); ", $executionTime, $relativeDifference);
            } else {
                printf("%.3f seconds; ", $executionTime);
            }

            $lastRunTime = $executionTime;

            $actual = $process->getOutput();
            $actualOutputSize = strlen($actual);

            if ($lastOutputSize !== null && $lastOutputSize !== 0 && $lastInputSize !== null) {
                $relativeDifference = \round($actualOutputSize / $lastOutputSize, 1);
                printf("%.1fkb output (%sx larger)", $actualOutputSize / 1024, $relativeDifference);
                if ($actualOutputSize > ($lastOutputSize * $inputSize / $lastInputSize * 1.5)) {

                    printf(" \033[31;31m%s\033[0m", 'Max allowed size exceeded');
                    $failures[$name] = 'Max allowed size exceeded';
                }
            } else {
                printf("%.1fkb output", $actualOutputSize / 1024);
            }
            echo "\n";

            $lastOutputSize = $actualOutputSize;

            if (isset($case['expected'])) {
                $expected = $case['expected']($size);
                if (\trim($expected) !== \trim($actual)) {
                    printf("    \033[31;31m%s\033[0m\n", 'Unexpected output');
                    $failures[$name] = 'Unexpected output';
                }
            }

            if ($result !== 0) {
                printf("    \033[31;31m%s\033[0m\n", 'Process failed: ' . $process->getErrorOutput());
                $failures[$name] = 'Process failed';
            }
        } catch (ProcessTimedOutException $e) {
            printf("\033[31;31m%s\033[0m\n", 'Max execution time ('.$timeout.'s) exceeded');
            $failures[$name] = 'Max execution time exceeded';
        } catch (ProcessSignaledException $e) {
            printf("\033[31;31m%s\033[0m\n", 'Process signaled: ' . $e->getSignal());
            $failures[$name] = 'Process signaled';
        } finally {
            $lastInputSize = \strlen($input);
        }
    }
    print("\n");
}

print("\n");
print("--------------------\n");
print("\n");
print(\count($failures) . " failure(s) out of " . \count($cases) . " test(s)\n");

if (\count($failures) > 0) {
    exit(1);
}
