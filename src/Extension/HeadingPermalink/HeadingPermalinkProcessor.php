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

namespace League\CommonMark\Extension\HeadingPermalink;

use League\CommonMark\Environment\EnvironmentAwareInterface;
use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\NodeIterator;
use League\CommonMark\Node\RawMarkupContainerInterface;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Normalizer\TextNormalizerInterface;
use League\CommonMark\Normalizer\UniqueSlugNormalizerInterface;
use League\Config\ConfigurationInterface;
use League\Config\Exception\InvalidConfigurationException;

/**
 * Searches the Document for Heading elements and adds HeadingPermalinks to each one
 */
final class HeadingPermalinkProcessor implements EnvironmentAwareInterface
{
    public const INSERT_BEFORE = 'before';
    public const INSERT_AFTER  = 'after';
    public const INSERT_NONE   = 'none';

    /** @psalm-readonly-allow-private-mutation */
    private TextNormalizerInterface $slugNormalizer;

    /** @psalm-readonly-allow-private-mutation */
    private ConfigurationInterface $config;

    public function setEnvironment(EnvironmentInterface $environment): void
    {
        $this->config         = $environment->getConfiguration();
        $this->slugNormalizer = $environment->getSlugNormalizer();
    }

    public function __invoke(DocumentParsedEvent $e): void
    {
        $min            = (int) $this->config->get('heading_permalink/min_heading_level');
        $max            = (int) $this->config->get('heading_permalink/max_heading_level');
        $applyToHeading = (bool) $this->config->get('heading_permalink/apply_id_to_heading');
        $idPrefix       = (string) $this->config->get('heading_permalink/id_prefix');
        $slugLength     = (int) $this->config->get('slug_normalizer/max_length');
        $headingClass   = (string) $this->config->get('heading_permalink/heading_class');

        if ($idPrefix !== '') {
            $idPrefix .= '-';
        }

        $headings  = [];
        $customIds = [];

        foreach ($e->getDocument()->iterator(NodeIterator::FLAG_BLOCKS_ONLY) as $node) {
            if (! ($node instanceof Heading && $node->getLevel() >= $min && $node->getLevel() <= $max)) {
                continue;
            }

            $customId   = $applyToHeading ? self::getCustomId($node) : null;
            $headings[] = [$node, $customId];

            if ($customId !== null && $this->slugNormalizer instanceof UniqueSlugNormalizerInterface) {
                $customIds[$customId] = true;
            }
        }

        $colliding = [];

        // Each heading is finished before the next one is normalized, as custom normalizers may look at the IDs of earlier headings
        foreach ($headings as [$heading, $customId]) {
            $slug = $this->generateSlug($heading, self::getSlugText($heading), $slugLength);

            if ($customId === null && isset($customIds[$slug])) {
                $colliding[] = [$heading, $slug];
                continue;
            }

            $this->addHeadingLink($heading, $customId ?? $slug, $idPrefix, $applyToHeading, $headingClass);
        }

        // These go last so that the other headings keep the slugs they would have had anyway
        foreach ($colliding as [$heading, $baseSlug]) {
            $slug = $baseSlug;

            // Retrying with the slug instead of the heading's text, which can be much longer, keeps this linear
            while (isset($customIds[$slug])) {
                // Each ID can only collide once, which also ends the loop if a custom normalizer keeps returning it
                unset($customIds[$slug]);
                $slug = $this->generateSlug($heading, $baseSlug, $slugLength);
            }

            $this->addHeadingLink($heading, $slug, $idPrefix, $applyToHeading, $headingClass);
        }
    }

    private function generateSlug(Heading $heading, string $text, int $slugLength): string
    {
        return $this->slugNormalizer->normalize($text, [
            'node' => $heading,
            'length' => $slugLength,
        ]);
    }

    private static function getCustomId(Heading $heading): ?string
    {
        // The id may have been set by other code, so it isn't guaranteed to be a usable string
        $id = $heading->data->has('attributes/id') ? $heading->data->get('attributes/id') : null;

        return \is_string($id) && $id !== '' ? $id : null;
    }

    private function addHeadingLink(Heading $heading, string $slug, string $idPrefix, bool $applyToHeading, string $headingClass): void
    {
        if ($applyToHeading) {
            $heading->data->set('attributes/id', $idPrefix . $slug);
        }

        if ($headingClass !== '') {
            $heading->data->append('attributes/class', $headingClass);
        }

        $headingLinkAnchor = new HeadingPermalink($slug);

        switch ($this->config->get('heading_permalink/insert')) {
            case self::INSERT_BEFORE:
                $heading->prependChild($headingLinkAnchor);

                return;
            case self::INSERT_AFTER:
                $heading->appendChild($headingLinkAnchor);

                return;
            case self::INSERT_NONE:
                // Without an anchor node, this is how the Table of Contents knows that the heading has an ID
                if ($applyToHeading) {
                    $heading->data->set('heading_permalink/slug', $slug);
                }

                return;
            default:
                throw new InvalidConfigurationException("Invalid configuration value for heading_permalink/insert; expected 'before', 'after', or 'none'");
        }
    }

    /**
     * Returns the heading's text, except that nodes can provide different text to be used for the slug
     *
     * The "heading_permalink/slug_text" data is only meant to be used by this library's own extensions.
     */
    private static function getSlugText(Heading $heading): string
    {
        $text = '';

        foreach ($heading->iterator() as $child) {
            if (! $child instanceof StringContainerInterface || $child instanceof RawMarkupContainerInterface) {
                continue;
            }

            $slugText = $child->data->get('heading_permalink/slug_text', null);
            $text    .= \is_string($slugText) ? $slugText : $child->getLiteral();
        }

        return $text;
    }
}
