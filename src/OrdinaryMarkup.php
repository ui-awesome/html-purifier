<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use function preg_match;
use function strlen;

/**
 * Recognizes markup that {@see ParserLoad} is sure to accept, so that it does not have to be measured.
 *
 * Measuring takes longer than parsing, and most markup has a form that is known to be harmless:
 *
 * - Every tag is well formed and has no more attributes than an element can have.
 * - Formatting elements and links are closed around text and other inline elements, so the parser never opens one of
 *   them again. Only a formatting element without attributes can hold links, which open it again.
 * - Tables hold nothing between their cells, and the cells are closed around text and inline elements, so no text
 *   moves.
 * - Elements that change how the parser reads what follows, or that it can ignore, do not occur.
 *
 * What is left for {@see TagBalance} to count is the nesting of the other elements and the text around end tags. Both
 * grow with the square of the length and stay within their limits up to {@see MAX_BYTES}. Any other markup can be
 * harmless as well, but it has to be measured.
 */
final class OrdinaryMarkup
{
    /**
     * Largest recognized markup, in bytes.
     *
     * {@see ParserLoad} estimates no more than 160 MB for any recognized markup of this length, and accepts 200 MB.
     */
    public const int MAX_BYTES = 49_152;

    /**
     * Cell or caption of a table.
     */
    private const string CELL = '<(caption|t[dh])' . MarkupOutline::END . '(?&rest)(?:' . self::TEXT . '|' . self::VOID
        . '|(?&phrase))*+</\g{-1}[ \t\n\f\r]*+>';
    /**
     * Comment that every tokenizer ends at the same place.
     */
    private const string COMMENT = '<!--(?!-?>)(?:[^-]++|-(?!-))*+-->';
    /**
     * Elements that the parser opens again in the next block when they were left open.
     */
    private const string FORMATTING = 'b|big|code|em|font|i|s|small|strike|strong|tt|u';
    /**
     * Parts of the pattern that it uses more than once: an attribute, the rest of a tag after its name, inline elements
     * by the number of levels that they can hold, inline content without links, a link, and any inline element with its
     * links.
     *
     * No part calls itself, because the time that PCRE needs without its compiler grows with the square of the depth.
     * {@see MarkupOutline} can add an attribute to a tag, so a tag has one less than the maximum.
     */
    private const string GROUPS = '(?(DEFINE)'
        . '(?<attribute>' . MarkupOutline::ATTRIBUTE . ')'
        . '(?<rest>(?&attribute){0,' . (ParserLoad::MAX_ATTRIBUTES - 1) . '}+[ \t\n\f\r/]*+>)'
        . '(?<inner>' . self::INLINE_START . self::INLINE_END . ')'
        . '(?<middle>' . self::INLINE_START . '|(?&inner)' . self::INLINE_END . ')'
        . '(?<outer>' . self::INLINE_START . '|(?&middle)' . self::INLINE_END . ')'
        . '(?<words>(?:' . self::TEXT . '|' . self::VOID . '|(?&outer))*+)'
        . '(?<link><a' . MarkupOutline::END . '(?&rest)(?&words)</a[ \t\n\f\r]*+>)'
        . '(?<phrase>(?&outer)|(?&link)'
        . '|<(' . self::FORMATTING . ')>(?&words)(?:(?&link)(?&words))*+</\g{-1}[ \t\n\f\r]*+>)'
        . ')';
    /**
     * Elements that do not interrupt the formatting elements around them, besides the ones without an end tag.
     */
    private const string INLINE = 'abbr|bdi|bdo|cite|data|del|dfn|ins|kbd|label|mark|q|samp|span|sub|sup|time|var';
    /**
     * Rest of an inline element after the things that it can hold.
     */
    private const string INLINE_END = ')*+</\g{-1}[ \t\n\f\r]*+>';
    /**
     * Start of an inline element, up to the first things that it can hold.
     */
    private const string INLINE_START = '<(' . self::FORMATTING . '|' . self::INLINE . ')' . MarkupOutline::END
        . '(?&rest)(?:' . self::TEXT . '|' . self::VOID;
    /**
     * The whole markup. An element that is not special needs no end tag, and its end tag needs no start tag.
     */
    private const string MARKUP = '~' . self::GROUPS . '\A(?:' . self::TEXT . '|</?+(?!(?:' . self::SPECIAL . ')'
        . MarkupOutline::END . ')' . MarkupOutline::NAME . '(?&rest)|(?&phrase)|' . self::TABLE . '|' . self::RAW_TEXT
        . '|' . self::COMMENT . ')*+\z~i';
    /**
     * Element whose content is text, without a sign that could start a tag.
     */
    private const string RAW_TEXT = '<(iframe|script|style)' . MarkupOutline::END
        . '(?&rest)[^<]*+</\g{-1}[ \t\n\f\r]*+>';
    /**
     * Elements that the pattern accepts in some places only, or not at all.
     */
    private const string SPECIAL = 'a|' . self::FORMATTING . '|base|basefont|bgsound|body|caption|col|colgroup|form|frame'
        . '|frameset|head|html|iframe|image|link|math|meta|nobr|noembed|noframes|noscript|plaintext|script|select|style'
        . '|svg|table|tbody|td|template|textarea|tfoot|th|thead|title|tr|xmp';
    /**
     * Table whose cells are closed.
     */
    private const string TABLE = '<table' . MarkupOutline::END . '(?&rest)(?:[ \t\n\f\r]++'
        . '|</?+(?:col|colgroup|tbody|tfoot|thead|tr)' . MarkupOutline::END . '(?&rest)|' . self::CELL
        . ')*+</table[ \t\n\f\r]*+>';
    /**
     * Text, with the signs that start no tag.
     */
    private const string TEXT = '[^<]++|<(?![a-z/!?])';
    /**
     * Inline element without an end tag.
     */
    private const string VOID = '<(?:br|img|input|wbr)' . MarkupOutline::END . '(?&rest)';

    /**
     * Returns whether markup has an ordinary form and length.
     *
     * @param string $html Untrusted markup.
     *
     * @return bool `true` if the parser can read the markup without being measured, `false` if that is not known.
     */
    public static function matches(string $html): bool
    {
        // PCRE can give up, which proves nothing about the markup.
        return strlen($html) <= self::MAX_BYTES && preg_match(self::MARKUP, $html) === 1;
    }
}
