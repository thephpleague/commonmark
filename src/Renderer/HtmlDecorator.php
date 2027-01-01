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

use League\CommonMark\Environment\EnvironmentAwareInterface;
use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Node\Node;
use League\CommonMark\Util\HtmlElement;
use League\Config\ConfigurationAwareInterface;
use League\Config\ConfigurationInterface;

final class HtmlDecorator implements NodeRendererInterface, ConfigurationAwareInterface, EnvironmentAwareInterface
{
    private NodeRendererInterface $inner;
    private string $tag;
    /** @var array<string, string|string[]|bool> */
    private array $attributes;
    private bool $selfClosing;

    /**
     * @param array<string, string|string[]|bool> $attributes
     */
    public function __construct(NodeRendererInterface $inner, string $tag, array $attributes = [], bool $selfClosing = false)
    {
        $this->inner       = $inner;
        $this->tag         = $tag;
        $this->attributes  = $attributes;
        $this->selfClosing = $selfClosing;
    }

    /**
     * {@inheritDoc}
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer)
    {
        $result = $this->inner->render($node, $childRenderer);
        if ($result === null) {
            return null;
        }

        return new HtmlElement($this->tag, $this->attributes, $result, $this->selfClosing);
    }

    public function setConfiguration(ConfigurationInterface $configuration): void
    {
        if ($this->inner instanceof ConfigurationAwareInterface) {
            $this->inner->setConfiguration($configuration);
        }
    }

    public function setEnvironment(EnvironmentInterface $environment): void
    {
        if ($this->inner instanceof EnvironmentAwareInterface) {
            $this->inner->setEnvironment($environment);
        }
    }
}
