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

namespace League\CommonMark\Extension\Emoji;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\ConfigurableExtensionInterface;
use League\CommonMark\Extension\Emoji\Node\Emoji;
use League\CommonMark\Extension\Emoji\Provider\CallbackEmojiProvider;
use League\CommonMark\Extension\Emoji\Provider\EmojiProviderInterface;
use League\CommonMark\Extension\Emoji\Provider\GitHubEmojiProvider;
use League\Config\ConfigurationBuilderInterface;
use Nette\Schema\Expect;

final class EmojiExtension implements ConfigurableExtensionInterface
{
    public function configureSchema(ConfigurationBuilderInterface $builder): void
    {
        $builder->addSchema('emoji', Expect::structure([
            'provider' => Expect::anyOf(
                Expect::type(EmojiProviderInterface::class),
                Expect::type('callable')->assert(static fn ($provider): bool => \is_callable($provider), 'The provider must be callable'),
                null
            ),
        ]));
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $provider = $environment->getConfiguration()->get('emoji/provider');
        if (! $provider instanceof EmojiProviderInterface) {
            $provider = \is_callable($provider) ? new CallbackEmojiProvider($provider) : new GitHubEmojiProvider();
        }

        $environment
            ->addInlineParser(new EmojiParser($provider), 45)
            ->addRenderer(Emoji::class, new EmojiRenderer());
    }
}
