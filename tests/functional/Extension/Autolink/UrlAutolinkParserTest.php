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
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\MarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UrlAutolinkParserTest extends TestCase
{
    /**
     * @dataProvider dataProviderForAutolinkTests
     */
    #[DataProvider('dataProviderForAutolinkTests')]
    public function testUrlAutolinks(string $input, string $expected): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame($expected, \trim((string) $converter->convert($input)));
    }

    /**
     * @return iterable<array<mixed>>
     */
    public static function dataProviderForAutolinkTests(): iterable
    {
        // Basic examples
        yield ['You can search on http://google.com for stuff.', '<p>You can search on <a href="http://google.com">http://google.com</a> for stuff.</p>'];
        yield ['https://google.com', '<p><a href="https://google.com">https://google.com</a></p>'];
        yield ['https://sub_domain.example.com', '<p><a href="https://sub_domain.example.com">https://sub_domain.example.com</a></p>'];
        yield ['ftp://example.com', '<p><a href="ftp://example.com">ftp://example.com</a></p>'];
        yield ['www.google.com', '<p><a href="http://www.google.com">www.google.com</a></p>'];
        yield [' http://leadingwhitespace.example.com', '<p><a href="http://leadingwhitespace.example.com">http://leadingwhitespace.example.com</a></p>'];
        yield ['http://trailingwhitespace.example.com ', '<p><a href="http://trailingwhitespace.example.com">http://trailingwhitespace.example.com</a></p>'];
        yield ['- https://example.com/list-item', "<ul>\n<li><a href=\"https://example.com/list-item\">https://example.com/list-item</a></li>\n</ul>"];

        // Tests of "incomplete" URLs
        yield ['google.com is missing www and/or a protocol', '<p>google.com is missing www and/or a protocol</p>'];
        yield ['http:/google.com is missing a slash', '<p>http:/google.com is missing a slash</p>'];
        yield ['javascript:alert(0); doesn\'t match the supported protocols', '<p>javascript:alert(0); doesn\'t match the supported protocols</p>'];
        yield ['www.___ end', '<p>www.___ end</p>'];
        yield ['http://___ end', '<p>http://___ end</p>'];
        yield ['http://_. end', '<p>http://_. end</p>'];
        yield ['ftp://___ end', '<p>ftp://___ end</p>'];
        yield ['see http://', '<p>see http://</p>'];

        // Only a lowercase "www." starts an autolink, but schemes are case-insensitive
        yield ['WWW.x.y end', '<p>WWW.x.y end</p>'];
        yield ['Www.x.y end', '<p>Www.x.y end</p>'];
        yield ['HTTP://x.y end', '<p><a href="HTTP://x.y">HTTP://x.y</a> end</p>'];

        // Like GFM, hosts with an underscore in either of their last two labels are not linked
        yield ['www.x_y.z end', '<p>www.x_y.z end</p>'];
        yield ['www.a.b_c end', '<p>www.a.b_c end</p>'];
        yield ['http://a.b_c/p end', '<p>http://a.b_c/p end</p>'];
        yield ['http://a.b_c:80/x end', '<p>http://a.b_c:80/x end</p>'];
        yield ['http://www.___ end', '<p><a href="http://www">http://www</a>.___ end</p>'];
        yield ['http://-_. end', '<p>http://-_. end</p>'];
        yield ['www.a\\_b.c end', '<p>www.a_b.c end</p>'];
        yield ['www._a.b.c end', '<p><a href="http://www._a.b.c">www._a.b.c</a> end</p>'];
        yield ['http://a_b.c.d end', '<p><a href="http://a_b.c.d">http://a_b.c.d</a> end</p>'];
        yield ['www.x.y/_a_ end', '<p><a href="http://www.x.y/_a">www.x.y/_a</a>_ end</p>'];
        yield ['www.' . \str_repeat('a_.', 12) . 'com end', '<p><a href="http://www.' . \str_repeat('a_.', 12) . 'com">www.' . \str_repeat('a_.', 12) . 'com</a> end</p>'];
        yield ['www.' . \str_repeat('a_.', 9) . 'com end', '<p>www.' . \str_repeat('a_.', 9) . 'com end</p>'];
        yield ['www.' . \str_repeat('a_.', 10) . 'com end', '<p><a href="http://www.' . \str_repeat('a_.', 10) . 'com">www.' . \str_repeat('a_.', 10) . 'com</a> end</p>'];
        yield ['http://é_a.b end', '<p>http://é_a.b end</p>'];
        yield ['www.é_a.b end', '<p>www.é_a.b end</p>'];
        yield ['http://a.é_b/ end', '<p>http://a.é_b/ end</p>'];
        yield ['http://e_a.b/ end', '<p>http://e_a.b/ end</p>'];
        yield ['http://a.b\\_c.d.e end', '<p><a href="http://a.b">http://a.b</a>_c.d.e end</p>'];
        yield ['www.a_b.c.', '<p>www.a_b.c.</p>'];
        yield ['www.a_.b_ end', '<p>www.a_.b_ end</p>'];

        // Underscores at the end of a host are trailing punctuation, so emphasized URLs still link
        yield ['www.a.b_', '<p><a href="http://www.a.b">www.a.b</a>_</p>'];
        yield ['www.a.b_ end', '<p><a href="http://www.a.b">www.a.b</a>_ end</p>'];
        yield ['see _www.example.com_ here', '<p>see <em><a href="http://www.example.com">www.example.com</a></em> here</p>'];
        yield ['see _http://example.com_ here', '<p>see <em><a href="http://example.com">http://example.com</a></em> here</p>'];
        yield ['_www.example.com_: x', '<p><em><a href="http://www.example.com">www.example.com</a></em>: x</p>'];
        yield ['_www.example.com_. end', '<p><em><a href="http://www.example.com">www.example.com</a></em>. end</p>'];
        yield ['__www.example.com__.', '<p><strong><a href="http://www.example.com">www.example.com</a></strong>.</p>'];
        yield ['_http://example.com_foo end', '<p>_http://example.com_foo end</p>'];
        yield ['http://a.b_/c end', '<p>http://a.b_/c end</p>'];
        yield ['www.example.com_/ end', '<p>www.example.com_/ end</p>'];
        yield ['http://a.b_:80 end', '<p>http://a.b_:80 end</p>'];
        yield ['www.a.b_#x end', '<p>www.a.b_#x end</p>'];
        yield ['http://a.b_@c.d end', '<p>http://<a href="mailto:a.b_@c.d">a.b_@c.d</a> end</p>'];
        yield ['www.a-b_c.d end', '<p>www.a-b_c.d end</p>'];

        // Whitespace ends a host before any later underscores
        yield ["www.a.b\tc_d end", "<p><a href=\"http://www.a.b\">www.a.b</a>\tc_d end</p>"];
        yield ["www.a.b\nc_d", "<p><a href=\"http://www.a.b\">www.a.b</a>\nc_d</p>"];
        yield ["www.a.b\u{a0}c_d end", "<p><a href=\"http://www.a.b\">www.a.b</a>\u{a0}c_d end</p>"];

        // A backslash at the very end of the line doesn't escape anything
        yield ['www.a.b\\', '<p><a href="http://www.a.b">www.a.b</a>\\</p>'];

        // Like cmark-gfm, the domain check starts after "://" and stops at the "@" of any userinfo
        yield ['http://user_name@example.com/ end', '<p>http://<a href="mailto:user_name@example.com">user_name@example.com</a>/ end</p>'];
        yield ['http://_u@a.b/ end', '<p>http://<a href="mailto:_u@a.b">_u@a.b</a>/ end</p>'];
        yield ['ftp://my_user:pw@ftp.example.com/ end', '<p>ftp://my_user:<a href="mailto:pw@ftp.example.com">pw@ftp.example.com</a>/ end</p>'];
        yield ['http://user@my_host.com/ end', '<p><a href="http://user@my_host.com/">http://user@my_host.com/</a> end</p>'];
        yield ['http://user@_a.b/ end', '<p><a href="http://user@_a.b/">http://user@_a.b/</a> end</p>'];
        yield ['http://user@___ end', '<p><a href="http://user@">http://user@</a>___ end</p>'];
        yield ['http://my_host/ end', '<p>http://my_host/ end</p>'];

        // IPv6 literals are linked
        yield ['http://[::1]/x end', '<p><a href="http://[::1]/x">http://[::1]/x</a> end</p>'];
        yield ['http://[::1]:8080/x end', '<p><a href="http://[::1]:8080/x">http://[::1]:8080/x</a> end</p>'];
        yield ['http://[::1]x end', '<p>http://[::1]x end</p>'];

        // Characters after a port aren't checked
        yield ['http://a.b:80x end', '<p><a href="http://a.b:80">http://a.b:80</a>x end</p>'];
        yield ['http://a.b:80_x end', '<p><a href="http://a.b:80">http://a.b:80</a>_x end</p>'];
        yield ['http://a.b:80é中 end', '<p><a href="http://a.b:80">http://a.b:80</a>é中 end</p>'];
        yield ['http://a.b:x end', '<p><a href="http://a.b">http://a.b</a>:x end</p>'];

        // A host the regex only partly matches is not linked
        yield ['http://a.b-/c end', '<p>http://a.b-/c end</p>'];
        yield ['http://a.b-:80/x end', '<p>http://a.b-:80/x end</p>'];
        yield ['http://a.b_/c?d#e end', '<p>http://a.b_/c?d#e end</p>'];
        yield ['www.a.b.c.d.e.f.g.h.i.j_k end', '<p>www.a.b.c.d.e.f.g.h.i.j_k end</p>'];
        yield ['http://[::1]é中 end', '<p>http://[::1]é中 end</p>'];

        // Any query counts as following the host, so its underscores are checked
        yield ['http://foo_?é end', '<p>http://foo_?é end</p>'];
        yield ['http://foo_?=1 end', '<p>http://foo_?=1 end</p>'];
        yield ['http://a.b_?. end', '<p>http://a.b_?. end</p>'];
        yield ['http://foo_?&amp; end', '<p>http://foo_?&amp; end</p>'];
        yield ['_www.example.com_? end', '<p><em>www.example.com</em>? end</p>'];

        // Like cmark-gfm, hosts with more than 10 dots aren't checked
        yield ['www.a.b.c.d.e.f.g.h.i.j.k_l end', '<p><a href="http://www.a.b.c.d.e.f.g.h.i.j.k">www.a.b.c.d.e.f.g.h.i.j.k</a>_l end</p>'];

        // Non-ASCII letters are allowed in single-label hosts
        yield ['http://münchen/ end', '<p><a href="http://münchen/">http://münchen/</a> end</p>'];

        // Hyphens may appear anywhere inside a host label, and are left out when trailing
        yield ['http://a.b-c/d end', '<p><a href="http://a.b-c/d">http://a.b-c/d</a> end</p>'];
        yield ['www.a-b.c-d end', '<p><a href="http://www.a-b.c-d">www.a-b.c-d</a> end</p>'];
        yield ['http://a.b--c end', '<p><a href="http://a.b--c">http://a.b--c</a> end</p>'];
        yield ['http://example.com- the site', '<p><a href="http://example.com">http://example.com</a>- the site</p>'];

        // Punctuation after a host doesn't stop it from being linked
        yield ['http://example.com*x* end', '<p><a href="http://example.com">http://example.com</a><em>x</em> end</p>'];
        yield ['访问www.example.com。', '<p>访问www.example.com。</p>'];
        yield ['访问 www.example.com。次', '<p>访问 <a href="http://www.example.com">www.example.com</a>。次</p>'];
        yield ['www.a.b。x_y end', '<p><a href="http://www.a.b">www.a.b</a>。x_y end</p>'];

        // The host must start with a character that isn't punctuation
        yield ['http://_a.b end', '<p>http://_a.b end</p>'];
        yield ['http://-a.b end', '<p>http://-a.b end</p>'];
        yield ['http://é.b end', '<p><a href="http://é.b">http://é.b</a> end</p>'];
        yield ['https://x.y/a www.___ http://___ www.x.y', '<p><a href="https://x.y/a">https://x.y/a</a> www.___ http://___ <a href="http://www.x.y">www.x.y</a></p>'];

        // Like on GitHub, URLs with a scheme can follow any non-ASCII character
        yield ["Google Meet:\u{a0}https://x.y/a", "<p>Google Meet:\u{a0}<a href=\"https://x.y/a\">https://x.y/a</a></p>"];
        yield ['请看https://x.y/a 谢谢', '<p>请看<a href="https://x.y/a">https://x.y/a</a> 谢谢</p>'];
        yield ['官网：https://x.y/a', '<p>官网：<a href="https://x.y/a">https://x.y/a</a></p>'];
        yield ['「https://x.y/a」', '<p>「<a href="https://x.y/a">https://x.y/a</a>」</p>'];
        yield ['👉https://x.y/a', '<p>👉<a href="https://x.y/a">https://x.y/a</a></p>'];
        yield ['[官网：https://x.y/a](/url)', '<p><a href="/url">官网：https://x.y/a</a></p>'];
        yield ["Google Meet:\u{a0}www.x.y", "<p>Google Meet:\u{a0}www.x.y</p>"];
        yield ['{% embed url="https://x.y/a" %}', '<p>{% embed url=&quot;https://x.y/a&quot; %}</p>'];
        yield ['sftp://x.y/a', '<p>sftp://x.y/a</p>'];

        // The host ends at "<", so a tag after it isn't part of the link
        yield ['www.a.com<br>www.b.com', '<p><a href="http://www.a.com">www.a.com</a><br>www.b.com</p>'];
        yield ['http://www.a.com<br>b.com', '<p><a href="http://www.a.com">http://www.a.com</a><br>b.com</p>'];
        yield ['www.a.com<b>www.b.com</b>', '<p><a href="http://www.a.com">www.a.com</a><b>www.b.com</b></p>'];
        yield ['http://localhost<br>b.com', '<p><a href="http://localhost">http://localhost</a><br>b.com</p>'];
        yield ['http://a.com:80<br>b.com', '<p><a href="http://a.com:80">http://a.com:80</a><br>b.com</p>'];
        yield ['http://☎.a<br>b.com', '<p><a href="http://☎.a">http://☎.a</a><br>b.com</p>'];
        yield ['http://a<b.com', '<p><a href="http://a">http://a</a>&lt;b.com</p>'];
        yield ['www.<br>b.com', '<p>www.<br>b.com</p>'];

        // Like on GitHub, other symbols are allowed in the host
        yield ['http://☎.com www.a💩b.com', '<p><a href="http://☎.com">http://☎.com</a> <a href="http://www.a💩b.com">www.a💩b.com</a></p>'];
        yield ['www.a$b+c=d>e^f`g|h~i.com', '<p><a href="http://www.a$b+c=d&gt;e^f`g|h~i.com">www.a$b+c=d&gt;e^f`g|h~i.com</a></p>'];

        // Tests involving trailing characters
        yield ['Maybe you\'re interested in https://www.google.com/search?q=php+commonmark!', '<p>Maybe you\'re interested in <a href="https://www.google.com/search?q=php+commonmark">https://www.google.com/search?q=php+commonmark</a>!</p>'];
        yield ['Or perhaps you\'re looking for my personal website https://www.colinodell.com...?', '<p>Or perhaps you\'re looking for my personal website <a href="https://www.colinodell.com">https://www.colinodell.com</a>...?</p>'];
        yield ['Check https://www.stackoverflow.com: they have all the answers', '<p>Check <a href="https://www.stackoverflow.com">https://www.stackoverflow.com</a>: they have all the answers</p>'];
        yield ['- https://example.com/list-item-with-trailing-colon:', "<ul>\n<li><a href=\"https://example.com/list-item-with-trailing-colon\">https://example.com/list-item-with-trailing-colon</a>:</li>\n</ul>"];
        yield ['Visit www.commonmark.org.', '<p>Visit <a href="http://www.commonmark.org">www.commonmark.org</a>.</p>'];
        yield ['Visit www.commonmark.org/a.b.', '<p>Visit <a href="http://www.commonmark.org/a.b">www.commonmark.org/a.b</a>.</p>'];

        // Tests involving parentheses
        yield ['www.google.com/search?q=Markup+(business)', '<p><a href="http://www.google.com/search?q=Markup+(business)">www.google.com/search?q=Markup+(business)</a></p>'];
        yield ['www.google.com/search?q=Markup+(business)))', '<p><a href="http://www.google.com/search?q=Markup+(business)">www.google.com/search?q=Markup+(business)</a>))</p>'];
        yield ['(www.google.com/search?q=Markup+(business))', '<p>(<a href="http://www.google.com/search?q=Markup+(business)">www.google.com/search?q=Markup+(business)</a>)</p>'];
        yield ['(www.google.com/search?q=Markup+(business)', '<p>(<a href="http://www.google.com/search?q=Markup+(business)">www.google.com/search?q=Markup+(business)</a></p>'];
        yield ['www.google.com/search?q=(business))+ok', '<p><a href="http://www.google.com/search?q=(business))+ok">www.google.com/search?q=(business))+ok</a></p>'];
        yield ['(https://www.example.com/test).', '<p>(<a href="https://www.example.com/test">https://www.example.com/test</a>).</p>'];
        yield ['https://x.y/)a) end', '<p><a href="https://x.y/)a">https://x.y/)a</a>) end</p>'];
        yield ['https://x.y/)é) end', '<p><a href="https://x.y/)é">https://x.y/)é</a>) end</p>'];
        yield ['www.x.y/)a) end', '<p><a href="http://www.x.y/)a">www.x.y/)a</a>) end</p>'];
        yield ['https://x.y/(a))) end', '<p><a href="https://x.y/(a)">https://x.y/(a)</a>)) end</p>'];
        yield ['https://x.y/a.).) end', '<p><a href="https://x.y/a">https://x.y/a</a>.).) end</p>'];
        yield ['https://x.y/a)_) end', '<p><a href="https://x.y/a">https://x.y/a</a>)_) end</p>'];
        yield ['https://x.y/(a).) end', '<p><a href="https://x.y/(a)">https://x.y/(a)</a>.) end</p>'];
        yield ['https://x.y/a)&amp;) end', '<p><a href="https://x.y/a">https://x.y/a</a>)&amp;) end</p>'];
        yield ['WWW text followed by a [link](https://example.com/foo-bar-test)', '<p>WWW text followed by a <a href="https://example.com/foo-bar-test">link</a></p>'];

        // Tests involving semi-colon endings
        yield ['www.google.com/search?q=commonmark&hl=en', '<p><a href="http://www.google.com/search?q=commonmark&amp;hl=en">www.google.com/search?q=commonmark&amp;hl=en</a></p>'];
        yield ['www.google.com/search?q=commonmark&hl;', '<p><a href="http://www.google.com/search?q=commonmark">www.google.com/search?q=commonmark</a>&amp;hl;</p>'];
        yield ['https://x.y/a; end', '<p><a href="https://x.y/a">https://x.y/a</a>; end</p>'];
        yield ['https://x.y/a&b1; end', '<p><a href="https://x.y/a">https://x.y/a</a>&amp;b1; end</p>'];
        yield ['www.x.y/a&frac12; end', '<p><a href="http://www.x.y/a">www.x.y/a</a>½ end</p>'];
        yield ['https://x.y/a&B; end', '<p><a href="https://x.y/a">https://x.y/a</a>&amp;B; end</p>'];
        yield ['https://x.y/a&; end', '<p><a href="https://x.y/a&amp;">https://x.y/a&amp;</a>; end</p>'];
        yield ['https://x.y/a&amp;) end', '<p><a href="https://x.y/a">https://x.y/a</a>&amp;) end</p>'];
        yield ['https://x.y/a&amp;&lt; end', '<p><a href="https://x.y/a">https://x.y/a</a>&amp;&lt; end</p>'];
        yield ['https://x.y/a&amp;.&lt;) end', '<p><a href="https://x.y/a">https://x.y/a</a>&amp;.&lt;) end</p>'];
        yield ['https://x.y/a&é; end', '<p><a href="https://x.y/a&amp;é">https://x.y/a&amp;é</a>; end</p>'];

        // Apostrophes are trailing punctuation too
        yield ['https://x.y/a\' end', '<p><a href="https://x.y/a">https://x.y/a</a>\' end</p>'];
        yield ['https://x.y/a)\' end', '<p><a href="https://x.y/a">https://x.y/a</a>)\' end</p>'];
        yield ['https://x.y/a\'b end', '<p><a href="https://x.y/a\'b">https://x.y/a\'b</a> end</p>'];

        // Test that < immediately terminates an autolink
        yield ['www.commonmark.org/he<lp', '<p><a href="http://www.commonmark.org/he">www.commonmark.org/he</a>&lt;lp</p>'];

        // Combining marks, such as Hindi vowel signs and decomposed accents, are part of the path, query and fragment
        yield ['https://hi.wikipedia.org/wiki/हिन्दी end', '<p><a href="https://hi.wikipedia.org/wiki/हिन्दी">https://hi.wikipedia.org/wiki/हिन्दी</a> end</p>'];
        yield ['https://x.y/?q=हिन्दी#हिन्दी end', '<p><a href="https://x.y/?q=हिन्दी#हिन्दी">https://x.y/?q=हिन्दी#हिन्दी</a> end</p>'];
        yield ["www.x.y/cafe\u{301}/a. end", "<p><a href=\"http://www.x.y/cafe\u{301}/a\">www.x.y/cafe\u{301}/a</a>. end</p>"];
        yield ['[see https://x.y/?q=हिन्दी] end', '<p>[see <a href="https://x.y/?q=हिन्दी">https://x.y/?q=हिन्दी</a>] end</p>'];

        // Zero-width (non-)joiners are part of the spelling of some words in Persian, Malayalam and other languages
        yield ["https://x.y/می\u{200C}خواهم end", "<p><a href=\"https://x.y/می\u{200C}خواهم\">https://x.y/می\u{200C}خواهم</a> end</p>"];
        yield ["https://x.y/?q=ക്\u{200D}ഷ#ക്\u{200D}ഷ end", "<p><a href=\"https://x.y/?q=ക്\u{200D}ഷ#ക്\u{200D}ഷ\">https://x.y/?q=ക്\u{200D}ഷ#ക്\u{200D}ഷ</a> end</p>"];
        yield ["[see https://x.y/?q=می\u{200C}خواهم] end", "<p>[see <a href=\"https://x.y/?q=می\u{200C}خواهم\">https://x.y/?q=می\u{200C}خواهم</a>] end</p>"];

        // Regression: two links with one underscore each
        yield ["https://eventum.example.net/history.php?iss_id=107092\nhttps://gitlab.example.net/group/project/merge_requests/39#note_150630", "<p><a href=\"https://eventum.example.net/history.php?iss_id=107092\">https://eventum.example.net/history.php?iss_id=107092</a>\n<a href=\"https://gitlab.example.net/group/project/merge_requests/39#note_150630\">https://gitlab.example.net/group/project/merge_requests/39#note_150630</a></p>"];

        // Regression: CommonMark autolinks should not be double-linked
        yield ['<https://www.google.com>', '<p><a href="https://www.google.com">https://www.google.com</a></p>'];
        yield ['[www.google.com](https://www.google.com)', '<p><a href="https://www.google.com">www.google.com</a></p>'];
        yield ['[search on **www.google.com**](https://www.google.com)', '<p><a href="https://www.google.com">search on <strong>www.google.com</strong></a></p>'];

        // An unmatched ] can close the link text even when the query contains brackets
        yield ['[see http://x.com/?a=1](https://y.com)', '<p><a href="https://y.com">see http://x.com/?a=1</a></p>'];
        yield ["[see http://x.com/?q=1]\n\n[see http://x.com/?q=1]: /url", '<p><a href="/url">see http://x.com/?q=1</a></p>'];
        yield ["[see http://x.com/?filter[name]=x][id]\n\n[id]: /url", '<p><a href="/url">see http://x.com/?filter[name]=x</a></p>'];
        yield ['![see http://x.com/?a=1](/img)', '<p><img src="/img" alt="see http://x.com/?a=1" /></p>'];
        yield ['[see www.x.com/?a[]=1](https://y.com)', '<p><a href="https://y.com">see www.x.com/?a[]=1</a></p>'];
        yield ['[see http://x.com/?a=é[ü]=日本](https://y.com)', '<p><a href="https://y.com">see http://x.com/?a=é[ü]=日本</a></p>'];
        yield ['[see http://x.com/?filter[name]=x#frag](https://y.com)', '<p><a href="https://y.com">see http://x.com/?filter[name]=x#frag</a></p>'];
        yield ['[see http://x.com] or http://y.com', '<p>[see <a href="http://x.com">http://x.com</a>] or <a href="http://y.com">http://y.com</a></p>'];
        yield ['[see http://x.com/?filter[name]=x]', '<p>[see <a href="http://x.com/?filter[name]=x">http://x.com/?filter[name]=x</a>]</p>'];
        yield ['[see http://x.com/?a[b][c]=1', '<p>[see <a href="http://x.com/?a[b][c]=1">http://x.com/?a[b][c]=1</a></p>'];
        yield ['http://x.com/?a=]x', '<p><a href="http://x.com/?a=]x">http://x.com/?a=]x</a></p>'];
        yield ['http://x.com/?a[]=1&b[x]=2', '<p><a href="http://x.com/?a[]=1&amp;b[x]=2">http://x.com/?a[]=1&amp;b[x]=2</a></p>'];
        yield ['[http://x.com/?a[x]=1](/u)', '<p><a href="/u">http://x.com/?a[x]=1</a></p>'];
        yield ['http://x.com/?a[ b', '<p><a href="http://x.com/?a[">http://x.com/?a[</a> b</p>'];

        // A query doesn't include half of "[^1]"
        yield ['http://x.com/?a=1[^1] b', '<p><a href="http://x.com/?a=1">http://x.com/?a=1</a>[^1] b</p>'];
        yield ['http://x.com/?a=1.[^1] b', '<p><a href="http://x.com/?a=1">http://x.com/?a=1</a>.[^1] b</p>'];
        yield ['请看http://x.com/?a=1[^1]', '<p>请看<a href="http://x.com/?a=1">http://x.com/?a=1</a>[^1]</p>'];
        yield ['http://x.com/?a[x]=1[^1]', '<p><a href="http://x.com/?a[x]=1">http://x.com/?a[x]=1</a>[^1]</p>'];
        yield ['[see http://x.com/?a[x]=1[^1]](/u)', '<p><a href="/u">see http://x.com/?a[x]=1[^1]</a></p>'];

        // Issue 492: underscores in URLs (see https://github.com/thephpleague/commonmark/issues/492)
        yield ['http://wiki/Puncutation_in_links:_why_its_bad_(and_should_be_avoided)', '<p><a href="http://wiki/Puncutation_in_links:_why_its_bad_(and_should_be_avoided)">http://wiki/Puncutation_in_links:_why_its_bad_(and_should_be_avoided)</a></p>'];

        // Regression: www. (with space) followed by a valid URL should not incorrectly link
        yield ['test text www. test https://commonmark.thephpleague.com/2.7/extensions/autolinks/ more text', '<p>test text www. test <a href="https://commonmark.thephpleague.com/2.7/extensions/autolinks/">https://commonmark.thephpleague.com/2.7/extensions/autolinks/</a> more text</p>'];
        yield ['www. example.com', '<p>www. example.com</p>'];
        yield ['www.  https://example.com', '<p>www.  <a href="https://example.com">https://example.com</a></p>'];
        yield ['é www.  https://example.com/中', '<p>é www.  <a href="https://example.com/中">https://example.com/中</a></p>'];

        // A trailing entity reference is left out of the URL
        yield ['http://example.com/a&amp;', '<p><a href="http://example.com/a">http://example.com/a</a>&amp;</p>'];
        yield ['http://example.com/a&amp;b', '<p><a href="http://example.com/a&amp;amp;b">http://example.com/a&amp;amp;b</a></p>'];

        // A long userinfo-like run must not stop later URLs on the line from being linked
        $host = \str_repeat('a', 20000);

        yield ['http://' . $host . ' http://c.d www.e.f', '<p><a href="http://' . $host . '">http://' . $host . '</a> <a href="http://c.d">http://c.d</a> <a href="http://www.e.f">www.e.f</a></p>'];

        // Trailing punctuation must still be stripped from long URLs full of punctuation
        $path = 'a' . \str_repeat('.', 2000) . 'b';

        yield ['https://example.com/' . $path . '.', '<p><a href="https://example.com/' . $path . '">https://example.com/' . $path . '</a>.</p>'];

        // Alternating unbalanced parens and punctuation are trimmed in a single pass
        $tail = \str_repeat(').', 2000);

        yield ['https://example.com/a' . $tail, '<p><a href="https://example.com/a">https://example.com/a</a>' . $tail . '</p>'];

        $entities = \str_repeat('&amp;', 2000);

        yield ['https://example.com/a' . $entities, '<p><a href="https://example.com/a">https://example.com/a</a>' . $entities . '</p>'];
    }

    public function testUrlAutolinksWithStrikethrough(): void
    {
        $markdown = '~~Prefix i link: https://aws.amazon.com/emr/features/hadoop/~~';

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new StrikethroughExtension());

        $converter = new MarkdownConverter($environment);
        $html      = $converter->convert($markdown)->getContent();

        $this->assertSame(
            '<p><del>Prefix i link: <a href="https://aws.amazon.com/emr/features/hadoop/">https://aws.amazon.com/emr/features/hadoop/</a></del></p>' . "\n",
            $html
        );
    }

    public function testDisallowedProtocols(): void
    {
        $environment = new Environment([
            'autolink' => [
                'allowed_protocols' => ['https'],
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());

        $converter = new MarkdownConverter($environment);
        $html      = $converter->convert('http://insecure.example.com')->getContent();

        $this->assertSame("<p>http://insecure.example.com</p>\n", $html);
    }

    public function testAllowedProtocolsWithRegexCharacters(): void
    {
        $environment = new Environment([
            'autolink' => [
                'allowed_protocols' => ['https', 'git+ssh', 'iris.beep'],
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());

        $converter = new MarkdownConverter($environment);

        $this->assertSame(
            '<p>Clone <a href="git+ssh://git@example.com/repo.git">git+ssh://git@example.com/repo.git</a></p>' . "\n",
            $converter->convert('Clone git+ssh://git@example.com/repo.git')->getContent()
        );

        $this->assertSame(
            '<p><a href="iris.beep://example.com">iris.beep://example.com</a></p>' . "\n",
            $converter->convert('iris.beep://example.com')->getContent()
        );
    }

    /**
     * @dataProvider dataProviderForSchemes
     */
    #[DataProvider('dataProviderForSchemes')]
    public function testUrlAutolinksWithConfigurableSchemes(string $scheme): void
    {
        $markdown = 'www.example.com';

        $environment = new Environment([
            'autolink' => [
                'default_protocol' => $scheme,
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());

        $converter = new MarkdownConverter($environment);
        $html      = $converter->convert($markdown)->getContent();

        $this->assertSame(
            '<p><a href="' . $scheme . '://www.example.com">www.example.com</a></p>' . "\n",
            $html
        );
    }

    /**
     * @return iterable<array<string>>
     */
    public static function dataProviderForSchemes(): iterable
    {
        yield ['http'];
        yield ['https'];
        yield ['ftp'];
    }
}
