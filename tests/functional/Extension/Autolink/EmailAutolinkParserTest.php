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

namespace League\CommonMark\Tests\Functional\Extension\Autolink;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailAutolinkParserTest extends TestCase
{
    /**
     * @dataProvider dataProviderForEmailAutolinks
     */
    #[DataProvider('dataProviderForEmailAutolinks')]
    public function testEmailAutolinks(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    public function testUnderscoresPastTheDelimiterLimitDoNotCloseEmphasis(): void
    {
        $environment = new Environment(['max_delimiters_per_line' => 1]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame('<p>_a foo@example.com_</p>', \trim((string) $converter->convert('_a foo@example.com_')));
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function dataProviderForEmailAutolinks(): iterable
    {
        yield ['You can try emailing foo@example.com but that inbox doesn\'t actually exist.', '<p>You can try emailing <a href="mailto:foo@example.com">foo@example.com</a> but that inbox doesn\'t actually exist.</p>'];
        yield ['> This processor can even handle email addresses like foo@example.com inside of blockquotes!', "<blockquote>\n<p>This processor can even handle email addresses like <a href=\"mailto:foo@example.com\">foo@example.com</a> inside of blockquotes!</p>\n</blockquote>"];
        yield ['@invalid', '<p>@invalid</p>'];

        // GFM spec tests
        yield ['foo@bar.baz', '<p><a href="mailto:foo@bar.baz">foo@bar.baz</a></p>'];
        yield ['hello@mail+xyz.example isn\'t valid, but hello+xyz@mail.example is.', '<p>hello@mail+xyz.example isn\'t valid, but <a href="mailto:hello+xyz@mail.example">hello+xyz@mail.example</a> is.</p>'];
        yield ['a.b-c_d@a.b', '<p><a href="mailto:a.b-c_d@a.b">a.b-c_d@a.b</a></p>'];
        yield ['a.b-c_d@a.b.', '<p><a href="mailto:a.b-c_d@a.b">a.b-c_d@a.b</a>.</p>'];
        yield ['a.b-c_d@a.b-', '<p>a.b-c_d@a.b-</p>'];
        yield ['a.b-c_d@a.b_', '<p>a.b-c_d@a.b_</p>'];
        yield ["\u{212A}\u{212A}@a.b cde fgh", "<p>\u{212A}\u{212A}@a.b cde fgh</p>"];
        yield ['a@b.c+d@e.f', '<p><a href="mailto:a@b.c">a@b.c</a><a href="mailto:+d@e.f">+d@e.f</a></p>'];
        yield [\str_repeat('a.', 5000) . ' no at sign', '<p>' . \str_repeat('a.', 5000) . ' no at sign</p>'];

        // cmark-gfm parity: the address must end with a letter
        yield ['Upgrade to react@18.3 first.', '<p>Upgrade to react@18.3 first.</p>'];
        yield ['Prettier@3.9.0', '<p>Prettier@3.9.0</p>'];
        yield ['- @astrojs/vite-plugin-astro@0.1.6', "<ul>\n<li>@astrojs/vite-plugin-astro@0.1.6</li>\n</ul>"];
        yield ['foo@bar.a1', '<p>foo@bar.a1</p>'];
        yield ['user@host.lab2', '<p>user@host.lab2</p>'];
        yield ['user@host.lab2.', '<p>user@host.lab2.</p>'];
        yield ['react@18.3.', '<p>react@18.3.</p>'];
        yield ['foo@bar.com-.', '<p>foo@bar.com-.</p>'];
        yield ['foo@bar.com_.', '<p>foo@bar.com_.</p>'];
        yield ['foo@example.com...', '<p><a href="mailto:foo@example.com">foo@example.com</a>...</p>'];
        yield ['foo@bar..', '<p>foo@bar..</p>'];
        yield ['first.last@bar..', '<p>first.last@bar..</p>'];
        yield ['user@example.xn--11b4c3d', '<p><a href="mailto:user@example.xn--11b4c3d">user@example.xn--11b4c3d</a></p>'];
        yield ['user@example.xn--p1ai', '<p><a href="mailto:user@example.xn--p1ai">user@example.xn--p1ai</a></p>'];
        yield ['a@b.1+d@e.f', '<p>a@b.1<a href="mailto:+d@e.f">+d@e.f</a></p>'];
        yield ['foo@example.COM', '<p><a href="mailto:foo@example.COM">foo@example.COM</a></p>'];
        yield ['foo@1.2.com', '<p><a href="mailto:foo@1.2.com">foo@1.2.com</a></p>'];

        // cmark-gfm parity: a dot is only part of the domain when an alphanumeric follows it
        yield ['a@b..c', '<p>a@b..c</p>'];
        yield ['a@b.-x', '<p>a@b.-x</p>'];
        yield ['a@b.c..d', '<p><a href="mailto:a@b.c">a@b.c</a>..d</p>'];
        yield ['x@y.z...q', '<p><a href="mailto:x@y.z">x@y.z</a>...q</p>'];
        yield ['a@.b.c', '<p><a href="mailto:a@.b.c">a@.b.c</a></p>'];
        yield ['foo@example.com...bar@baz.com', '<p><a href="mailto:foo@example.com">foo@example.com</a><a href="mailto:...bar@baz.com">...bar@baz.com</a></p>'];
        yield ['a@b.c..+d@e.f', '<p><a href="mailto:a@b.c">a@b.c</a><a href="mailto:..+d@e.f">..+d@e.f</a></p>'];
        yield ['x.y.z@a.b.c.d.e', '<p><a href="mailto:x.y.z@a.b.c.d.e">x.y.z@a.b.c.d.e</a></p>'];
        yield ['a@b.c.1', '<p>a@b.c.1</p>'];
        yield ['a@b.c.d..+e@f.g', '<p><a href="mailto:a@b.c.d">a@b.c.d</a><a href="mailto:..+e@f.g">..+e@f.g</a></p>'];
        yield ['a@b.c.d...q@r.s', '<p><a href="mailto:a@b.c.d">a@b.c.d</a><a href="mailto:...q@r.s">...q@r.s</a></p>'];

        // A local part may start with a dot at the start of the line
        yield ['.a@b.c', '<p><a href="mailto:.a@b.c">.a@b.c</a></p>'];
        yield ['.a.b@c.d', '<p><a href="mailto:.a.b@c.d">.a.b@c.d</a></p>'];

        // cmark-gfm parity: the next address can't start inside a rejected candidate, unless an @ follows it
        yield ['a@b..+d@e.f', '<p>a@b<a href="mailto:..+d@e.f">..+d@e.f</a></p>'];
        yield ['user@localhost+tag@example.com', '<p>user@localhost<a href="mailto:+tag@example.com">+tag@example.com</a></p>'];
        yield ['a@b+d@e.f', '<p>a@b<a href="mailto:+d@e.f">+d@e.f</a></p>'];
        yield ['a@b.+d@e.f', '<p>a@b<a href="mailto:.+d@e.f">.+d@e.f</a></p>'];
        yield ['x a@b-c+d@e.f', '<p>x a@b-c<a href="mailto:+d@e.f">+d@e.f</a></p>'];
        yield ['a@b_+d@e.f', '<p>a@b_<a href="mailto:+d@e.f">+d@e.f</a></p>'];
        yield ['a@b.@c.d', '<p>a@b<a href="mailto:.@c.d">.@c.d</a></p>'];
        yield ['a@+d@e.f', '<p>a@<a href="mailto:+d@e.f">+d@e.f</a></p>'];
        yield ['é a@b+d@e.f', '<p>é a@b<a href="mailto:+d@e.f">+d@e.f</a></p>'];
        yield ['a@b+c@d+e@f.g', '<p>a@b+c@d<a href="mailto:+e@f.g">+e@f.g</a></p>'];
        yield ['a@b@c.d', '<p>a@<a href="mailto:b@c.d">b@c.d</a></p>'];
        yield ['a@b-@c.d', '<p>a@<a href="mailto:b-@c.d">b-@c.d</a></p>'];
        yield ['a@b.1@c.d', '<p>a@<a href="mailto:b.1@c.d">b.1@c.d</a></p>'];
        yield ['a@b.c-@d.e', '<p>a@<a href="mailto:b.c-@d.e">b.c-@d.e</a></p>'];
        yield ['a@b@c@d.e', '<p>a@b@<a href="mailto:c@d.e">c@d.e</a></p>'];

        // Unlike cmark-gfm, a valid address is linked even when another @ follows it
        yield ['a@b.c@d.e', '<p><a href="mailto:a@b.c">a@b.c</a>@d.e</p>'];

        $domain = 'b' . \str_repeat('.c', 200);

        // Domains with more labels than a single regex match covers
        yield ['a@' . $domain . '..+d@e.f', '<p><a href="mailto:a@' . $domain . '">a@' . $domain . '</a><a href="mailto:..+d@e.f">..+d@e.f</a></p>'];
        yield ['a@' . $domain . '.1 x@y.z', '<p>a@' . $domain . '.1 <a href="mailto:x@y.z">x@y.z</a></p>'];
        yield ['é a@' . $domain, '<p>é <a href="mailto:a@' . $domain . '">a@' . $domain . '</a></p>'];
        yield ['é a@' . $domain . '.1 x@y.z', '<p>é a@' . $domain . '.1 <a href="mailto:x@y.z">x@y.z</a></p>'];
        yield ['a@b' . \str_repeat('.c', 64), '<p><a href="mailto:a@b' . \str_repeat('.c', 64) . '">a@b' . \str_repeat('.c', 64) . '</a></p>'];
        yield ['a@b' . \str_repeat('.c', 65), '<p><a href="mailto:a@b' . \str_repeat('.c', 65) . '">a@b' . \str_repeat('.c', 65) . '</a></p>'];

        // GFM extended protocol autolinks (spec examples 633-635)
        yield ['mailto:foo@bar.baz', '<p><a href="mailto:foo@bar.baz">mailto:foo@bar.baz</a></p>'];
        yield ['mailto:a.b-c_d@a.b.', '<p><a href="mailto:a.b-c_d@a.b">mailto:a.b-c_d@a.b</a>.</p>'];
        yield ['mailto:a.b-c_d@a.b/', '<p><a href="mailto:a.b-c_d@a.b">mailto:a.b-c_d@a.b</a>/</p>'];
        yield ['mailto:a.b-c_d@a.b-', '<p>mailto:a.b-c_d@a.b-</p>'];
        yield ['mailto:a.b-c_d@a.b_', '<p>mailto:a.b-c_d@a.b_</p>'];
        yield ['xmpp:foo@bar.baz.', '<p><a href="xmpp:foo@bar.baz">xmpp:foo@bar.baz</a>.</p>'];
        yield ['xmpp:foo@bar.baz/txt', '<p><a href="xmpp:foo@bar.baz/txt">xmpp:foo@bar.baz/txt</a></p>'];
        yield ['xmpp:foo@bar.baz/txt@bin', '<p><a href="xmpp:foo@bar.baz/txt@bin">xmpp:foo@bar.baz/txt@bin</a></p>'];
        yield ['xmpp:foo@bar.baz/txt@bin.com', '<p><a href="xmpp:foo@bar.baz/txt@bin.com">xmpp:foo@bar.baz/txt@bin.com</a></p>'];
        yield ['xmpp:foo@bar.baz/txt/bin', '<p><a href="xmpp:foo@bar.baz/txt">xmpp:foo@bar.baz/txt</a>/bin</p>'];
        yield ['xmpp:foo@bar.baz/txt.', '<p><a href="xmpp:foo@bar.baz/txt">xmpp:foo@bar.baz/txt</a>.</p>'];
        yield ['xmpp:foo@bar.baz/', '<p><a href="xmpp:foo@bar.baz">xmpp:foo@bar.baz</a>/</p>'];
        yield ['xmpp:foo@bar.baz/...', '<p><a href="xmpp:foo@bar.baz">xmpp:foo@bar.baz</a>/...</p>'];
        yield ['mailto:foo@bar.baz/txt', '<p><a href="mailto:foo@bar.baz">mailto:foo@bar.baz</a>/txt</p>'];
        yield ['See (mailto:foo@bar.baz)', '<p>See (<a href="mailto:foo@bar.baz">mailto:foo@bar.baz</a>)</p>'];

        // Like cmark-gfm, a scheme preceded by a letter or digit is not part of the link
        yield ['xmailto:foo@bar.baz', '<p>xmailto:<a href="mailto:foo@bar.baz">foo@bar.baz</a></p>'];

        // Like cmark-gfm, only lowercase schemes are recognized
        yield ['MAILTO:foo@bar.baz', '<p>MAILTO:<a href="mailto:foo@bar.baz">foo@bar.baz</a></p>'];
        yield ['XMPP:foo@bar.baz/txt', '<p>XMPP:<a href="mailto:foo@bar.baz">foo@bar.baz</a>/txt</p>'];

        // An xmpp: resource can contain - and _ (as in cmark-gfm) but not end with them
        yield ['xmpp:foo@bar.baz/my-lap_top', '<p><a href="xmpp:foo@bar.baz/my-lap_top">xmpp:foo@bar.baz/my-lap_top</a></p>'];
        yield ['xmpp:foo@bar.baz/txt-_.', '<p><a href="xmpp:foo@bar.baz/txt">xmpp:foo@bar.baz/txt</a>-_.</p>'];
        yield ['_see xmpp:foo@bar.baz/txt_', '<p><em>see <a href="xmpp:foo@bar.baz/txt">xmpp:foo@bar.baz/txt</a></em></p>'];

        // Like cmark-gfm, the domain only has to end with a letter when no resource follows it
        yield ['xmpp:user@host.lab2/txt', '<p><a href="xmpp:user@host.lab2/txt">xmpp:user@host.lab2/txt</a></p>'];
        yield ['xmpp:user@127.0.0.1/txt.', '<p><a href="xmpp:user@127.0.0.1/txt">xmpp:user@127.0.0.1/txt</a>.</p>'];
        yield ['xmpp:user@host.lab-/txt', '<p><a href="xmpp:user@host.lab-/txt">xmpp:user@host.lab-/txt</a></p>'];
        yield ['xmpp:user@host.lab2', '<p>xmpp:user@host.lab2</p>'];
        yield ['xmpp:user@host.lab2/...', '<p>xmpp:user@host.lab2/...</p>'];
        yield ['mailto:user@host.lab2/txt', '<p>mailto:user@host.lab2/txt</p>'];
        yield ['user@host.lab2/txt', '<p>user@host.lab2/txt</p>'];

        // A resource can follow a domain that is too long for a single regex match
        yield ['xmpp:a@' . $domain . '/txt', '<p><a href="xmpp:a@' . $domain . '/txt">xmpp:a@' . $domain . '/txt</a></p>'];

        // As in cmark-gfm, underscores that close emphasis are not part of the address
        yield ['_foo@example.com_', '<p><em><a href="mailto:foo@example.com">foo@example.com</a></em></p>'];
        yield ['__foo@example.com__', '<p><strong><a href="mailto:foo@example.com">foo@example.com</a></strong></p>'];
        yield ['Mail _foo@example.com_, or _call us_.', '<p>Mail <em><a href="mailto:foo@example.com">foo@example.com</a></em>, or <em>call us</em>.</p>'];
        yield ['*_foo@example.com_*', '<p><em><em><a href="mailto:foo@example.com">foo@example.com</a></em></em></p>'];
        yield ['_or *write* to foo@example.com_', '<p><em>or <em>write</em> to <a href="mailto:foo@example.com">foo@example.com</a></em></p>'];
        yield ['_foo@example.com_ and _bar@example.com_', '<p><em><a href="mailto:foo@example.com">foo@example.com</a></em> and <em><a href="mailto:bar@example.com">bar@example.com</a></em></p>'];
        yield ['_mailto:foo@example.com_', '<p><em><a href="mailto:foo@example.com">mailto:foo@example.com</a></em></p>'];
        yield ['_xmpp:foo@example.com_', '<p><em><a href="xmpp:foo@example.com">xmpp:foo@example.com</a></em></p>'];

        yield ['_+foo--bar@example.com_', '<p><em><a href="mailto:+foo--bar@example.com">+foo--bar@example.com</a></em></p>'];

        // That depends on how the delimiters are finally paired, not just on the nearest one
        yield ['_Contact _me_ at foo@example.com_', '<p><em>Contact <em>me</em> at <a href="mailto:foo@example.com">foo@example.com</a></em></p>'];
        yield ['_a _b x@y.co_ z@w.co_', '<p><em>a <em>b <a href="mailto:x@y.co">x@y.co</a></em> <a href="mailto:z@w.co">z@w.co</a></em></p>'];
        yield ['_a (__)foo@example.com_', '<p><em>a (__)<a href="mailto:foo@example.com">foo@example.com</a></em></p>'];
        yield ['*a _b* foo@example.com_', '<p><em>a _b</em> foo@example.com_</p>'];
        yield ['**Ask _Bob** at foo@example.com_', '<p><strong>Ask _Bob</strong> at foo@example.com_</p>'];
        yield ['_[foo@example.com_](x)', '<p>_<a href="x">foo@example.com_</a></p>'];
        yield ['a foo@example.com_ b@c.de_ d', '<p>a foo@example.com_ b@c.de_ d</p>'];

        // Other trailing underscores still are
        yield ['_see_ foo@example.com_', '<p><em>see</em> foo@example.com_</p>'];
        yield ['_foo@example.com', '<p><a href="mailto:_foo@example.com">_foo@example.com</a></p>'];
        yield ['é_foo@example.com_', '<p>é_foo@example.com_</p>'];
        yield ['_ foo@example.com_', '<p>_ foo@example.com_</p>'];
        yield ['_foo@example.com_é', '<p>_foo@example.com_é</p>'];
        yield ['_react@18.3_', '<p><em>react@18.3</em></p>'];

        // The "multiple of 3" rule applies if the opening underscores could also close emphasis
        yield ['(_)foo@example.com_', '<p>(<em>)<a href="mailto:foo@example.com">foo@example.com</a></em></p>'];
        yield ['(___)foo@example.com___', '<p>(<em><strong>)<a href="mailto:foo@example.com">foo@example.com</a></strong></em></p>'];
        yield ['(_)foo@example.com__', '<p>(_)foo@example.com__</p>'];
        yield ['(__)foo@example.com_', '<p>(__)foo@example.com_</p>'];

        // Underscores next to punctuation inside the address can open or close emphasis themselves
        yield ['_foo_@example.com_', '<p><em>foo</em>@example.com_</p>'];
        yield ['_foo@example.com_-x_', '<p><em>foo@example.com</em>-x_</p>'];
        yield ['_-_foo@example.com_', '<p>_-<em>foo@example.com</em></p>'];

        // A dot after the opening underscore isn't mistaken for the next label of a domain
        yield ['_.a@b.co_+c@d.co', '<p><em>.a@b.co</em><a href="mailto:+c@d.co">+c@d.co</a></p>'];

        yield ['_https://example.com/हिन्दी foo@example.com_', '<p><em><a href="https://example.com/हिन्दी">https://example.com/हिन्दी</a> <a href="mailto:foo@example.com">foo@example.com</a></em></p>'];

        // An underscore that doesn't open emphasis might be part of the address, so it isn't linked without it
        yield ['_Mail \_foo@example.com_', '<p><em>Mail _foo@example.com</em></p>'];
        yield ['_Mail &#95;foo@example.com_', '<p><em>Mail _foo@example.com</em></p>'];
        yield ['_josé_maria@example.com_', '<p><em>josé_maria@example.com</em></p>'];

        // Only the end of the whole domain counts, not the end of a regex match
        $longDomain = 'b' . \str_repeat('.c', 64) . '_.d';

        yield ['_a@' . $longDomain, '<p><a href="mailto:_a@' . $longDomain . '">_a@' . $longDomain . '</a></p>'];

        // The opening underscore isn't matched separately if the domain is too long for a single regex match
        yield ['_a _foo@' . $domain . '_', '<p>_a <em>foo@' . $domain . '</em></p>'];

        // Underscores before a resource are part of the domain
        yield ['_xmpp:foo@example.com_/x_', '<p><em><a href="xmpp:foo@example.com_/x">xmpp:foo@example.com_/x</a></em></p>'];

        // Angle-bracket email autolinks use the CommonMark grammar and are not affected
        yield ['<user@host.lab2>', '<p><a href="mailto:user@host.lab2">user@host.lab2</a></p>'];

        // Regression: CommonMark autolinks should not be double-linked
        yield ['<foo@example.com>', '<p><a href="mailto:foo@example.com">foo@example.com</a></p>'];
        yield ['[me@mydomain.com](mailto:me@mydomain.com)', '<p><a href="mailto:me@mydomain.com">me@mydomain.com</a></p>'];
        yield ['[email **me@mydomain.com**](mailto:me@mydomain.com)', '<p><a href="mailto:me@mydomain.com">email <strong>me@mydomain.com</strong></a></p>'];
    }
}
