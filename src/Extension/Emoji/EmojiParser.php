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

use League\CommonMark\Extension\Emoji\Provider\EmojiProviderInterface;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;
use League\CommonMark\Util\Html5EntityDecoder;
use League\CommonMark\Util\RegexHelper;

final class EmojiParser implements InlineParserInterface
{
    /** @internal */
    public const PARTIAL_SHORTCODE = '[A-Za-z0-9_+-]++';

    /**
     * Chinese and Japanese text can touch a shortcode. Exclude only specific marks so a mark shared
     * with another script, such as a combining dot below, still binds to the word.
     */
    private const WORD_CHARACTER = '(?:(?![\p{Han}\p{Hiragana}\p{Katakana}\x{30FC}\x{FF70}\x{FF9E}\x{FF9F}])[\p{L}\p{N}]'
        . '|(?![\x{20E3}\x{302A}-\x{302D}\x{3099}\x{309A}\x{FE00}-\x{FE0F}\x{E0100}-\x{E01EF}])\p{M})';

    private const REGEX_BLOCKS_SHORTCODE_START = '~(?:' . self::WORD_CHARACTER . '|[_:/)\]])$~Du';
    private const REGEX_BLOCKS_SHORTCODE_END   = '~^' . self::WORD_CHARACTER . '~u';

    /** @psalm-readonly */
    private EmojiProviderInterface $provider;

    public function __construct(EmojiProviderInterface $provider)
    {
        $this->provider = $provider;
    }

    public function getMatchDefinition(): InlineParserMatch
    {
        // The lookbehind skips bracketed expressions like "a[:-1:]" and "a[:100:, 0]".
        // The lookahead allows the closing colon to also start the next shortcode, like in "_Note:_:heart:"
        return InlineParserMatch::regex('(?<![\p{L&}\p{N}_]\[):(?=(' . self::PARTIAL_SHORTCODE . '):((?i:' . RegexHelper::PARTIAL_ENTITY . '))?)')->caseSensitive();
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        $cursor    = $inlineContext->getCursor();
        $container = $inlineContext->getContainer();

        // The shortcode must not directly follow a word, path, or file position, like in "foo.php(12):100:5".
        // This only applies to plain text; it may follow a delimiter or some other inline, like in "_:heart:_".
        $previous = $container->lastChild();
        if ($previous instanceof Text && ! $previous->data->has('delim') && self::blocksShortcodeStart($previous->getLiteral())) {
            return false;
        }

        $matches   = $inlineContext->getSubMatches();
        $shortcode = $matches[0];
        $length    = \strlen($shortcode) + 2;
        $following = isset($matches[1]) ? Html5EntityDecoder::decode($matches[1]) : (string) $cursor->peek($length);
        if (\preg_match(self::REGEX_BLOCKS_SHORTCODE_END, $following) === 1) {
            return false;
        }

        $emoji = $this->provider->getEmoji($shortcode);
        if ($emoji === null) {
            return false;
        }

        // The provider might return the same instance again, but each node can only be in one place
        $emoji = clone $emoji;

        // Slugs would lose the emoji, so have them use what the author typed instead
        $emoji->data->set('heading_permalink/slug_text', ':' . $shortcode . ':');

        $cursor->advanceBy($length);
        $container->appendChild($emoji);

        return true;
    }

    private static function blocksShortcodeStart(string $text): bool
    {
        // The text could be very long, so only look at its last few bytes (without any partial character at the start)
        $end = \ltrim(\substr($text, -4), "\x80..\xBF");

        return \preg_match(self::REGEX_BLOCKS_SHORTCODE_START, $end) === 1;
    }
}
