<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use RuntimeException;

use function array_flip;
use function count;
use function strlen;

/**
 * Estimates the work that untrusted markup gives an HTML parser, so that a small input cannot exhaust the server.
 *
 * The parsing algorithm of the HTML standard is not linear: it opens unclosed formatting elements again in each
 * following block, walks the open elements for each tag, and joins text across the tags that it ignores. The parser of
 * PHP also searches the names it has seen, and the attributes of an element, one by one. {@see TagBalance} measures the
 * first three.
 *
 * The bytes per item were measured with PHP 8.4 and 8.6 for the parsed markup and its safe form together, as the peak
 * of the process, and rounded up.
 */
final class ParserLoad
{
    /**
     * Maximum number of attributes in a tag, and in all `html` and `body` tags together, whose attributes the parser
     * collects in one element.
     */
    public const int MAX_ATTRIBUTES = 255;
    /**
     * Attribute, from the whitespace before its name to its value.
     */
    private const string ATTRIBUTE = '[ \t\n\f\r/]*+' . self::NAME . self::VALUE;
    /**
     * Memory of an attribute, in bytes.
     */
    private const int ATTRIBUTE_BYTES = 250;
    /**
     * Memory of a comment and the text after it, in bytes.
     */
    private const int COMMENT_BYTES = 1_150;
    /**
     * Memory of an element and the text after its start tag, in bytes.
     */
    private const int ELEMENT_BYTES = 1_400;
    /**
     * Memory of the text after an end tag, in bytes.
     */
    private const int END_TAG_BYTES = 600;
    /**
     * Maximum memory for the parsed markup, in bytes.
     */
    private const int MAX_BYTES = 200_000_000;
    /**
     * Maximum number of different names of elements and attributes.
     */
    private const int MAX_NAMES = 50_000;
    /**
     * Name of an attribute. It ends where another tag could start, so that no tag stays hidden.
     */
    private const string NAME = '(?:[^ \t\n\f\r/><]|<(?![a-z]))(?:[^ \t\n\f\r/>=<]++|<(?![a-z]))*+';
    /**
     * Additional memory of an end tag that creates an element when nothing is open, in bytes.
     */
    private const int NEW_ELEMENT_BYTES = 900;
    /**
     * Value of an attribute, if it has one.
     */
    private const string VALUE = '(?:[ \t\n\f\r]*+=[ \t\n\f\r]*+(?:"(?:[^"<]++|<(?![a-z]))*+"|\'(?:[^\'<]++|<(?![a-z]))*+\''
        . '|(?:[^ \t\n\f\r>"\'<]|<(?![a-z]))(?:[^ \t\n\f\r><]++|<(?![a-z]))*+)?+)?+';

    /**
     * Returns whether parsing the markup could take far more time or memory than its length suggests.
     *
     * @param string $html Untrusted markup.
     *
     * @return bool `true` if the markup must not be parsed, `false` otherwise.
     */
    public static function isExcessive(string $html): bool
    {
        return !OrdinaryMarkup::matches($html) && self::exceedsLimits($html);
    }

    /**
     * Returns whether the markup exceeds a limit, or cannot be measured.
     */
    private static function exceedsLimits(string $html): bool
    {
        try {
            $outline = new MarkupOutline($html);

            // The parser also builds the elements that the outline replaces.
            $markup = "{$outline->markup}{$outline->replaced}";

            return self::hasTooManyAttributes($markup) || self::isTooLarge($markup, $outline);
        } catch (RuntimeException) {
            // Markup that cannot be measured is not safe to parse.
            return true;
        }
    }

    /**
     * Returns whether an element would collect too many attributes.
     */
    private static function hasTooManyAttributes(string $markup): bool
    {
        $end = MarkupOutline::END;

        $attribute = self::ATTRIBUTE;

        return Pattern::count(
            '~<[a-z](?:[^ \t\n\f\r/><]++|<(?![a-z]))*+(?=[ \t\n\f\r/])'
                . "({$attribute})(?1){" . self::MAX_ATTRIBUTES . '}~i',
            $markup,
        ) > 0
        || Pattern::count("~(?:<(?:body|html){$end}|(?!\\A)\\G){$attribute}~i", $markup) > self::MAX_ATTRIBUTES;
    }

    /**
     * Returns whether the parsed markup would be too large, or would take too long to build.
     *
     * @throws RuntimeException If PCRE gives up, or the elements are nested too deeply.
     */
    private static function isTooLarge(string $markup, MarkupOutline $outline): bool
    {
        $elements = Pattern::count('~<[a-z]~i', $markup);

        // Names of the tags, and of the attributes that follow them.
        $names = Pattern::all(
            '~(?:</?+(?=[a-z])|(?!\A)\G' . self::VALUE . '[ \t\n\f\r/]*+)\K' . self::NAME . '~i',
            $markup,
        );
        $endTags = Pattern::count(
            '~</[a-z]~i',
            $markup,
        );

        $bytes = 4 * strlen($markup)
            + self::ATTRIBUTE_BYTES * (count($names) - $elements - $endTags)
            + self::COMMENT_BYTES * Pattern::count('~\0|<[!?]|</(?![a-z])~i', $markup)
            + self::ELEMENT_BYTES * $elements
            + self::END_TAG_BYTES * $endTags
            + self::NEW_ELEMENT_BYTES * Pattern::count('~</(?:br|p)' . MarkupOutline::END . '~i', $markup);

        if ($bytes > self::MAX_BYTES || count(array_flip($names)) > self::MAX_NAMES) {
            return true;
        }

        $balance = new TagBalance($outline);

        return $bytes + $balance->copiedBytes() + $balance->mergedBytes() > self::MAX_BYTES;
    }
}
