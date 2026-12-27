<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier;

use function array_diff;
use function array_map;
use function array_slice;
use function array_splice;
use function implode;
use function in_array;
use function ltrim;
use function preg_match;
use function preg_match_all;
use function rtrim;
use function str_replace;
use function strcspn;
use function strlen;
use function strspn;
use function strtolower;
use function substr;
use function trim;

/**
 * Validates selector lists, limits them to a container and writes them back in one canonical form.
 *
 * The structure of a selector is checked on its shape, a string with one character per component value, so an offset
 * in the shape is also the index of a component value. {@see letter()} defines the characters.
 *
 * With a scope, a rule can style only the container and its descendants, and its conditions can read nothing outside
 * the container: `:is()`, `:not()`, `:where()` and `:nth-child(... of ...)` take no combinator, because an ancestor in
 * their arguments could be an ancestor of the container.
 *
 * @see https://www.w3.org/TR/selectors-4/
 */
final readonly class CssSelector
{
    /**
     * Shape of the content of an attribute selector without whitespace.
     */
    private const string ATTRIBUTE = '~\A[ie](?:([\~|^$*]?+=)[ies][ie]?+)?+\z~';
    /**
     * Characters of a shape that separate compound selectors.
     */
    private const string COMBINATORS = ' >+~';
    /**
     * Shape of a selector with combinators and without a pseudo-element.
     */
    private const string COMPLEX = '~\G' . self::SEQUENCE . self::COMPOUND . '\z~';
    /**
     * Shape of a type selector, class, ID, attribute selector and pseudo-class sequence.
     */
    private const string COMPOUND = '(?:[ie*](?:' . self::SIMPLE . ')*+|(?:' . self::SIMPLE . ')++)';
    /**
     * Pseudo-elements that also have a form with one colon.
     */
    private const array LEGACY_PSEUDO_ELEMENTS = [
        'after',
        'before',
        'first-letter',
        'first-line',
    ];
    /**
     * Shape of a selector that has no combinator.
     */
    private const string PLAIN = '~\G' . self::COMPOUND . '\z~';
    /**
     * Accepted pseudo-classes without arguments.
     */
    private const array PSEUDO_CLASSES = [
        'active',
        'any-link',
        'checked',
        'disabled',
        'empty',
        'enabled',
        'first-child',
        'first-of-type',
        'focus',
        'focus-visible',
        'focus-within',
        'hover',
        'last-child',
        'last-of-type',
        'link',
        'only-child',
        'only-of-type',
        'optional',
        'placeholder-shown',
        'read-only',
        'read-write',
        'required',
        'root',
        'target',
        'visited',
    ];
    /**
     * Shape of a pseudo-element at the end of a selector.
     */
    private const string PSEUDO_ELEMENT = '(?:::[ie]|:e)';
    /**
     * Accepted pseudo-elements.
     */
    private const array PSEUDO_ELEMENTS = [
        ...self::LEGACY_PSEUDO_ELEMENTS,
        'marker',
        'placeholder',
        'selection',
    ];
    /**
     * Shape of a selector that `:has()` takes.
     */
    private const string RELATIVE = '~\G(?:[>+\~] *+)?+' . self::SEQUENCE . self::COMPOUND . '\z~';
    /**
     * Selectors of the page root, which become the scope.
     */
    private const array ROOTS = [
        ':root',
        'body',
        'html',
    ];
    /**
     * Shape of the compound selectors that a combinator follows.
     */
    private const string SEQUENCE = '(?:' . self::COMPOUND . '(?: *[>+\~] *+| ++))*+';
    /**
     * Pseudo-class that depends on the siblings of an element, also as the argument of another one. Only a string can
     * hold a colon that starts none.
     */
    private const string SIBLINGS = '~"[^"]*+"(*SKIP)(*FAIL)|:(?:has\(|nth-|(?:first|last|only)-(?:child|of-type))~';
    /**
     * Shape of a selector that follows the optional type selector of a compound one.
     */
    private const string SIMPLE = '\.[ie]|h|b|:[if]';
    /**
     * Shape of the selector of a rule.
     */
    private const string TOP = '~\G' . self::SEQUENCE
        . '(?:' . self::COMPOUND . self::PSEUDO_ELEMENT . '?+|' . self::PSEUDO_ELEMENT . ')\z~';

    /**
     * @param string $scope Class or ID selector of the container, or an empty string to write selectors unscoped.
     */
    private function __construct(private string $scope) {}

    /**
     * Writes the selector list of a rule.
     *
     * @param array $nodes Component values before the block of the rule.
     * @param string $scope Class or ID selector of the container, or an empty string to write selectors unscoped.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return string|null Canonical selector list, or `null` if any selector is invalid or not supported.
     */
    public static function sanitize(array $nodes, string $scope): string|null
    {
        return new self($scope)->list($nodes, self::TOP);
    }

    /**
     * Writes an attribute selector with its value as a quoted string.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private static function attribute(array $nodes): string|null
    {
        $nodes = CssParser::significant($nodes);

        if (preg_match(self::ATTRIBUTE, self::shape($nodes), $match) !== 1) {
            return null;
        }

        $operator = $match[1] ?? '';

        $text = CssEscape::identifier($nodes[0]->value ?? '') . $operator;

        // The value follows the name and the operator, and the case flag follows the value.
        foreach (array_slice($nodes, 1 + strlen($operator)) as $index => $node) {
            $flag = strtolower($node->value);

            if ($index === 1 && !in_array($flag, ['i', 's'], true)) {
                return null;
            }

            $text .= $index === 0 ? CssEscape::string($node->value) : " {$flag}";
        }

        return "[{$text}]";
    }

    /**
     * Writes one selector of a list.
     *
     * @param array $nodes Component values between two commas.
     * @param string $pattern Shape that the selector must have.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private function complex(array $nodes, string $pattern): string|null
    {
        $shape = rtrim(self::shape($nodes));
        $start = strspn($shape, ' ');

        if (preg_match($pattern, $shape, offset: $start) !== 1) {
            return null;
        }

        $compounds = [];
        $length = strlen($shape);

        while ($start < $length) {
            $combinator = strspn($shape, self::COMBINATORS, $start);
            $compound = strcspn($shape, self::COMBINATORS, $start + $combinator);

            $parts = $this->compound($nodes, substr($shape, $start + $combinator, $compound), $start + $combinator);

            if ($parts === null) {
                return null;
            }

            $compounds[] = [trim(substr($shape, $start, $combinator)), $parts];
            $start += $combinator + $compound;
        }

        if ($pattern === self::TOP && $this->scope !== '') {
            $compounds = $this->limit($compounds);
        }

        $text = '';

        foreach ($compounds ?? [] as [$combinator, $parts]) {
            $text .= ($combinator === '' ? ' ' : " {$combinator} ") . implode('', $parts);
        }

        return $text === ''
            ? null
            : ltrim($text);
    }

    /**
     * Writes the selectors of one element that no combinator separates.
     *
     * @param array $nodes Component values of the whole selector.
     * @param string $shape Shape of the compound selector.
     * @param int $offset Index of its first component value.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return array|null Simple selectors in source order, or `null` if one of them is not accepted.
     *
     * @phpstan-return list<string>|null
     */
    private function compound(array $nodes, string $shape, int $offset): array|null
    {
        $parts = [];

        preg_match_all('~([.:]*+)[^.:]~', $shape, $matches, PREG_SET_ORDER);

        foreach ($matches as [$simple, $prefix]) {
            $offset += strlen($prefix);
            $part = isset($nodes[$offset]) ? $this->simple($simple, $nodes[$offset]) : null;

            if ($part === null) {
                return null;
            }

            $parts[] = $part;
            ++$offset;
        }

        return $parts;
    }

    /**
     * Writes the argument of `:dir()`.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private static function direction(array $nodes): string|null
    {
        $nodes = CssParser::significant($nodes);
        $direction = strtolower($nodes[0]->value ?? '');

        return self::shape($nodes) === 'i' && in_array($direction, ['ltr', 'rtl'], true)
            ? $direction
            : null;
    }

    /**
     * Writes a pseudo-class with arguments.
     */
    private function functional(CssNode $node): string|null
    {
        $nodes = $node->children;

        $arguments = match ($node->value) {
            'dir' => self::direction($nodes),
            'has' => $this->list($nodes, self::RELATIVE),
            'is', 'not', 'where' => $this->nested($nodes),
            'lang' => self::languages($nodes),
            'nth-child', 'nth-last-child' => $this->position($nodes, true),
            'nth-last-of-type', 'nth-of-type' => $this->position($nodes, false),
            default => null,
        };

        return $arguments === null
            ? null
            : ":{$node->value}({$arguments})";
    }

    /**
     * Writes the arguments of `:lang()`, each an identifier or a string.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private static function languages(array $nodes): string|null
    {
        $languages = [];

        foreach (CssParser::split($nodes) as $part) {
            $part = CssParser::significant($part);

            if (preg_match('~\A[ies]\z~', self::shape($part)) !== 1) {
                return null;
            }

            foreach ($part as $node) {
                $languages[] = $node->type === CssNodeType::STRING
                    ? CssEscape::string($node->value)
                    : CssEscape::identifier($node->value);
            }
        }

        return implode(', ', $languages);
    }

    /**
     * Returns the character that stands for a component value in a shape.
     *
     * A delimiter stands for itself. It is never a letter or a digit, because those start other component values.
     */
    private static function letter(CssNode $node): string
    {
        return match ($node->type) {
            CssNodeType::BLOCK => $node->value === '[' ? 'b' : '?',
            CssNodeType::DELIMITER => $node->value,
            CssNodeType::FUNCTION => 'f',
            CssNodeType::ID => 'h',
            CssNodeType::IDENTIFIER => in_array(strtolower($node->value), self::LEGACY_PSEUDO_ELEMENTS, true)
                ? 'e'
                : 'i',
            CssNodeType::STRING => 's',
            CssNodeType::WHITESPACE => ' ',
            default => '?',
        };
    }

    /**
     * Limits a selector to the container and its descendants.
     *
     * A selector whose first element is the page root or the container starts at the container itself. It is rejected
     * if it continues to a sibling of the container, or if the container has a pseudo-class that depends on its
     * siblings, such as `:has()`, `:first-child` or `:nth-of-type()`. `:empty` only depends on the content.
     *
     * @param array $compounds Combinators with the simple selectors that follow them.
     *
     * @phpstan-param list<array{string, list<string>}> $compounds
     *
     * @return array|null Limited selector, or `null` if it is rejected.
     *
     * @phpstan-return list<array{string, list<string>}>|null
     */
    private function limit(array $compounds): array|null
    {
        $first = $compounds[0][1] ?? [];
        [$combinator, $second] = $compounds[1] ?? ['', []];

        if (in_array($first[0] ?? '', self::ROOTS, true)) {
            $length = 1;

            if (($second[0] ?? '') === 'body' && $first[0] !== 'body' && in_array($combinator, ['', '>'], true)) {
                $first = [...$first, ...$second];
                $length = 2;
            }

            $first = [$this->scope, ...array_diff($first, self::ROOTS)];

            array_splice($compounds, 0, $length, [['', $first]]);
        } elseif (!in_array($this->scope, $first, true)) {
            return [['', [$this->scope]], ...$compounds];
        }

        return in_array($compounds[1][0] ?? '', ['+', '~'], true)
            || preg_match(self::SIBLINGS, implode('', $first)) === 1
                ? null
                : $compounds;
    }

    /**
     * Writes a selector list whose selectors must all be accepted.
     *
     * @param array $nodes Component values of the list.
     * @param string $pattern Shape that every selector must have.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private function list(array $nodes, string $pattern): string|null
    {
        $selectors = [];

        foreach (CssParser::split($nodes) as $part) {
            $selector = $this->complex($part, $pattern);

            if ($selector === null) {
                return null;
            }

            $selectors[] = $selector;
        }

        return implode(', ', $selectors);
    }

    /**
     * Writes a selector list that applies to the element itself.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private function nested(array $nodes): string|null
    {
        return $this->list($nodes, $this->scope === '' ? self::COMPLEX : self::PLAIN);
    }

    /**
     * Writes the `An+B` argument of a pseudo-class such as `:nth-child()`.
     *
     * @param array $nodes Arguments.
     * @param bool $filtered Whether a selector list can follow the keyword `of`.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @see https://www.w3.org/TR/css-syntax-3/#anb-microsyntax
     */
    private function position(array $nodes, bool $filtered): string|null
    {
        $filter = '';
        $step = '';

        foreach ($nodes as $index => $node) {
            if ($filtered && $node->matches(CssNodeType::IDENTIFIER, 'of')) {
                $list = $this->nested(array_slice($nodes, $index + 1));

                if ($list === null) {
                    return null;
                }

                $filter = " of {$list}";

                break;
            }

            // A number never continues in the next component value, so the space keeps `2 n` from reading as `2n`.
            $step .= match ($node->type) {
                CssNodeType::DELIMITER, CssNodeType::IDENTIFIER => $node->value,
                CssNodeType::NUMBER => "{$node->value}{$node->unit} ",
                CssNodeType::WHITESPACE => ' ',
                default => '?',
            };
        }

        $step = strtolower($step);

        return preg_match(
            '~\A *+(?:even|odd|[-+]?+[0-9]++|[-+]?+[0-9]*+n(?: *+[-+] *+[0-9]++)?+) *+\z~',
            $step,
        ) === 1
            ? str_replace(' ', '', $step) . $filter
            : null;
    }

    /**
     * Returns the shape of component values, one character for each.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private static function shape(array $nodes): string
    {
        return implode('', array_map(self::letter(...), $nodes));
    }

    /**
     * Writes a simple selector.
     *
     * @param string $shape Prefix with the letter of the component value.
     * @param CssNode $node Component value that names the selector.
     */
    private function simple(string $shape, CssNode $node): string|null
    {
        $name = CssEscape::identifier($node->value);
        $keyword = strtolower($node->value);

        return match ($shape) {
            '*' => '*',
            'b' => self::attribute($node->children),
            // Type selectors ignore the letter case in HTML.
            'e', 'i' => strtolower($name),
            'h' => "#{$name}",
            '.e', '.i' => ".{$name}",
            ':f' => $this->functional($node),
            ':i' => in_array($keyword, self::PSEUDO_CLASSES, true) ? ":{$keyword}" : null,
            default => in_array($keyword, self::PSEUDO_ELEMENTS, true) ? "::{$keyword}" : null,
        };
    }
}
