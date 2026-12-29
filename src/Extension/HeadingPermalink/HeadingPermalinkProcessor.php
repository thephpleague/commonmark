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
use League\CommonMark\Node\StringContainerHelper;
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

        $headings = [];
        foreach ($e->getDocument()->iterator(NodeIterator::FLAG_BLOCKS_ONLY) as $node) {
            if ($node instanceof Heading && $node->getLevel() >= $min && $node->getLevel() <= $max) {
                $headings[] = $node;
            }
        }

        // Ids set explicitly (e.g. via the Attributes extension) are kept as-is, so
        // collect them up front: a generated slug must not reuse one, no matter
        // whether the heading carrying it comes before or after the generated one.
        $customIds = [];
        if ($applyToHeading) {
            foreach ($headings as $heading) {
                $existingId = self::existingId($heading);
                if ($existingId !== null) {
                    $customIds[$existingId] = true;
                }
            }
        }

        foreach ($headings as $heading) {
            $this->addHeadingLink($heading, $slugLength, $idPrefix, $applyToHeading, $headingClass, $customIds);
        }
    }

    private static function existingId(Heading $heading): ?string
    {
        // The id may have been set by other code, so it isn't guaranteed to be a usable string
        $existingId = $heading->data->has('attributes/id') ? $heading->data->get('attributes/id') : null;

        return \is_string($existingId) && $existingId !== '' ? $existingId : null;
    }

    /**
     * @param array<string, true> $customIds
     */
    private function addHeadingLink(Heading $heading, int $slugLength, string $idPrefix, bool $applyToHeading, string $headingClass, array $customIds): void
    {
        $existingId = $applyToHeading ? self::existingId($heading) : null;

        if ($existingId !== null) {
            $slug = $existingId;
        } else {
            $text = StringContainerHelper::getChildText($heading, [RawMarkupContainerInterface::class]);
            $slug = $this->slugNormalizer->normalize($text, [
                'node' => $heading,
                'length' => $slugLength,
            ]);

            // Asking the unique normalizer again hands out the next suffix
            // ("installation-1", "installation-2", ...) until the slug is free.
            while ($this->slugNormalizer instanceof UniqueSlugNormalizerInterface && isset($customIds[$slug])) {
                $slug = $this->slugNormalizer->normalize($text, [
                    'node' => $heading,
                    'length' => $slugLength,
                ]);
            }
        }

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
                return;
            default:
                throw new InvalidConfigurationException("Invalid configuration value for heading_permalink/insert; expected 'before', 'after', or 'none'");
        }
    }
}
