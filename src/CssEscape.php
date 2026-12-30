<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use function chr;
use function dechex;
use function intval;
use function ord;
use function preg_replace_callback;

/**
 * Decodes CSS escapes and writes identifiers and strings in one canonical escaped form.
 *
 * @see https://www.w3.org/TR/css-syntax-3/#consume-escaped-code-point
 */
final class CssEscape
{
    /**
     * Character written for an escape that names no Unicode scalar value.
     */
    private const string REPLACEMENT = "\u{FFFD}";

    /**
     * Decodes the escapes of a name or of the text between the quotes of a string.
     *
     * An escaped line feed, which only a string can contain, is removed.
     *
     * @param string $text UTF-8 text in which every backslash starts a valid escape.
     *
     * @return string Decoded text.
     */
    public static function decode(string $text): string
    {
        return preg_replace_callback(
            '~\\\\(?:([0-9a-fA-F]{1,6}+)[ \t\n]?+|\n|(.))~s',
            static fn(array $escape): string => $escape[2] ?? (
                $escape[1] === null ? '' : self::character(intval($escape[1], 16))
            ),
            $text,
            flags: PREG_UNMATCHED_AS_NULL,
        ) ?? '';
    }

    /**
     * Writes a name as a CSS identifier.
     *
     * @param string $name Decoded name.
     *
     * @return string Identifier made of ASCII letters, digits, `-`, `_`, hexadecimal escapes and non-ASCII characters.
     */
    public static function identifier(string $name): string
    {
        return preg_replace_callback(
            '~\A-?\K[0-9]|\A-\z|[^-_a-zA-Z0-9\x80-\xFF]~',
            static fn(array $match): string => self::escape($match[0]),
            $name,
        ) ?? '';
    }

    /**
     * Writes a text as a double-quoted CSS string without raw control characters, `<` or `>`.
     *
     * @param string $text Decoded text.
     *
     * @return string Quoted string.
     */
    public static function string(string $text): string
    {
        $escaped = preg_replace_callback(
            '~[\x00-\x1F\x7F"\\\\<>]~',
            static fn(array $match): string => self::escape($match[0]),
            $text,
        );

        return "\"{$escaped}\"";
    }

    /**
     * Encodes a code point as UTF-8.
     *
     * @param int $codePoint Number that the escape names.
     *
     * @return string Encoded character, or U+FFFD for zero, a surrogate or a number beyond Unicode.
     */
    private static function character(int $codePoint): string
    {
        return match (true) {
            $codePoint === 0,
            $codePoint >= 0xD800 && $codePoint <= 0xDFFF,
            $codePoint > 0x10FFFF => self::REPLACEMENT,
            $codePoint < 0x80 => chr($codePoint),
            $codePoint < 0x800 => chr(0xC0 | $codePoint >> 6) . self::continuation($codePoint),
            $codePoint < 0x10000 => chr(0xE0 | $codePoint >> 12)
                . self::continuation($codePoint >> 6)
                . self::continuation($codePoint),
            default => chr(0xF0 | $codePoint >> 18)
                . self::continuation($codePoint >> 12)
                . self::continuation($codePoint >> 6)
                . self::continuation($codePoint),
        };
    }

    /**
     * Returns the UTF-8 continuation byte that holds the six lowest bits of a number.
     */
    private static function continuation(int $bits): string
    {
        return chr(0x80 | $bits & 0x3F);
    }

    /**
     * Writes an ASCII character as a hexadecimal escape.
     */
    private static function escape(string $character): string
    {
        return '\\' . dechex(ord($character)) . ' ';
    }
}
