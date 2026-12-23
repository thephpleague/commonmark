<?php

declare(strict_types=1);

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * Original code based on the CommonMark JS reference parser (https://bitly.com/commonmark-js)
 *  - (c) John MacFarlane
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace League\CommonMark\Tests\Functional;

use League\CommonMark\CommonMarkConverter;
use PHPUnit\Framework\TestCase;

final class MaximumNestingLevelTest extends TestCase
{
    public function testThatWeCanHitTheLimit(): void
    {
        $converter = new CommonMarkConverter(['max_nesting_level' => 2]);

        $markdown = '> > Foo';
        $expected = '<blockquote>
<blockquote>
<p>Foo</p>
</blockquote>
</blockquote>
';

        $this->assertEquals($expected, $converter->convert($markdown)->getContent());
    }

    public function testThatWeCannotExceedTheLimit(): void
    {
        $converter = new CommonMarkConverter(['max_nesting_level' => 2]);

        $markdown = '> > > > > > Foo';
        $expected = '<blockquote>
<blockquote>
<p>&gt; &gt; &gt; &gt; Foo</p>
</blockquote>
</blockquote>
';

        $this->assertEquals($expected, $converter->convert($markdown)->getContent());
    }

    public function testLimitAppliesToBlocksStartedOnLaterLines(): void
    {
        $converter = new CommonMarkConverter(['max_nesting_level' => 3]);

        $markdown = "> - Foo\n>   > Bar\n> - > Baz\n\n> > > > Qux";
        $expected = '<blockquote>
<ul>
<li>Foo
&gt; Bar</li>
<li>&gt; Baz</li>
</ul>
</blockquote>
<blockquote>
<blockquote>
<blockquote>
<p>&gt; Qux</p>
</blockquote>
</blockquote>
</blockquote>
';

        $this->assertEquals($expected, $converter->convert($markdown)->getContent());
    }
}
