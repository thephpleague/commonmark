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

namespace League\CommonMark\Renderer;

use League\CommonMark\Node\Node;

/**
 * @internal
 */
interface ContainerNodeRendererInterface extends NodeRendererInterface
{
    /**
     * Returns rendering instructions for a container node so HtmlRenderer can
     * traverse its children iteratively without growing the PHP call stack.
     *
     * Return null to fall through to the next registered renderer (same as render()).
     *
     * @return RenderedContainer|\Stringable|string|null
     */
    public function renderContainer(Node $node, ChildNodeRendererInterface $childRenderer);
}
