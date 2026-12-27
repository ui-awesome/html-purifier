<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier;

use function array_reverse;
use function array_slice;
use function implode;
use function in_array;
use function preg_match;
use function preg_replace;
use function str_contains;
use function strlen;
use function strtolower;
use function strtr;
use function trim;

/**
 * Validates media query lists and writes them back in one canonical form.
 *
 * As in {@see CssSelector}, the structure is checked on a string with one character per component value. A range that
 * uses `<` is reversed, because the output of a style sheet never contains that character.
 *
 * @see https://www.w3.org/TR/mediaqueries-4/
 */
final class CssMedia
{
    /**
     * Shape of a condition in parentheses: `not`, or conditions joined by one of `and` and `or`.
     */
    private const string CONDITION = 'np|p(?:(?:ap)*+|(?:op)*+)';
    /**
     * Shape of a media feature: a name alone, a name and a value on either side, or a name between two values with
     * operators of the same direction. The groups are the first value, its operator, the other operator and its value.
     */
    private const string FEATURE = '~\A(?|()()f()()'
        . '|()()f([:=]|[<>]=?+)([fv]++)'
        . '|([fv]++)(=|[<>]=?+)f()()'
        . '|([fv]++)(<=?+)f(<=?+)([fv]++)'
        . '|([fv]++)(>=?+)f(>=?+)([fv]++)'
        . ')\z~';
    /**
     * Accepted media features without their `min-` or `max-` prefix.
     */
    private const array FEATURES = [
        'any-hover',
        'any-pointer',
        'aspect-ratio',
        'color',
        'color-gamut',
        'color-index',
        'device-aspect-ratio',
        'device-height',
        'device-width',
        'display-mode',
        'dynamic-range',
        'forced-colors',
        'grid',
        'height',
        'hover',
        'inverted-colors',
        'monochrome',
        'orientation',
        'overflow-block',
        'overflow-inline',
        'pointer',
        'prefers-color-scheme',
        'prefers-contrast',
        'prefers-reduced-data',
        'prefers-reduced-motion',
        'prefers-reduced-transparency',
        'resolution',
        'scan',
        'scripting',
        'update',
        'width',
    ];
    /**
     * Shape of a media query: a condition, or a media type with an optional condition without `or`.
     */
    private const string QUERY = '[ny]?t(?:a(?:np|p(?:ap)*+))?|' . self::CONDITION;
    /**
     * Keywords and media types with their character in a shape.
     */
    private const array WORDS = [
        'all' => 't',
        'and' => 'a',
        'not' => 'n',
        'only' => 'y',
        'or' => 'o',
        'print' => 't',
        'screen' => 't',
        'speech' => 't',
    ];

    /**
     * Writes a media query list.
     *
     * @param array $nodes Component values between `@media` and its block.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return string|null Canonical list, or `null` if a query is empty, invalid or not supported.
     */
    public static function sanitize(array $nodes): string|null
    {
        $queries = [];

        foreach (CssParser::split($nodes) as $part) {
            $query = self::query($part, self::QUERY);

            if ($query === null) {
                return null;
            }

            $queries[] = $query;
        }

        return implode(', ', $queries);
    }

    /**
     * Writes a media feature without its parentheses.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private static function feature(array $nodes): string|null
    {
        $nodes = CssParser::significant($nodes);
        $shape = '';

        foreach ($nodes as $node) {
            $name = preg_replace('~\A(?:max|min)-~', '', strtolower($node->value));

            $shape .= match (true) {
                $node->type === CssNodeType::IDENTIFIER && in_array($name, self::FEATURES, true) => 'f',
                $node->type === CssNodeType::DELIMITER && $node->value !== '/' => $node->value,
                default => 'v',
            };
        }

        if (preg_match(self::FEATURE, $shape, $match) !== 1) {
            return null;
        }

        [, $before, $beforeOperator, $operator, $after] = $match;

        $position = strlen($before) + strlen($beforeOperator);
        $name = strtolower($nodes[$position]->value ?? '');

        $left = self::value($nodes, 0, strlen($before));
        $right = self::value($nodes, $position + 1 + strlen($operator), strlen($after));

        if ($left === null || $right === null) {
            return null;
        }

        if ($operator === ':') {
            return "{$name}: {$right}";
        }

        $range = [$left, $beforeOperator, $name, $operator, $right];

        // The values are already escaped, so only an operator can contain `<`.
        if (str_contains(implode('', $range), '<')) {
            $range = array_reverse($range);
        }

        return trim(strtr(implode(' ', $range), '<', '>'));
    }

    /**
     * Writes a media query, or the condition or media feature inside parentheses.
     *
     * @param array $nodes Component values of the query.
     * @param string $pattern Shape that the query must have.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private static function query(array $nodes, string $pattern): string|null
    {
        $shape = '';
        $words = [];

        foreach (CssParser::significant($nodes) as $node) {
            $word = strtolower($node->value);

            if ($node->matches(CssNodeType::BLOCK, '(')) {
                $content = self::query($node->children, self::CONDITION);

                if ($content === null) {
                    return null;
                }

                $shape .= 'p';
                $words[] = "({$content})";
            } else {
                $shape .= $node->type === CssNodeType::IDENTIFIER ? self::WORDS[$word] ?? '?' : '?';
                $words[] = $word;
            }
        }

        if (preg_match("~\\A(?:{$pattern})\\z~", $shape) === 1) {
            return implode(' ', $words);
        }

        return $pattern === self::CONDITION
            ? self::feature($nodes)
            : null;
    }

    /**
     * Writes one side of a media feature.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return string|null Canonical value, empty if the feature has none on that side, or `null` if it is not accepted.
     */
    private static function value(array $nodes, int $offset, int $length): string|null
    {
        return $length === 0
            ? ''
            : new CssValue(null, false)->components(array_slice($nodes, $offset, $length));
    }
}
