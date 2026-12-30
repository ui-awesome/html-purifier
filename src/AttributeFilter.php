<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use Dom\Element;

use function array_key_exists;
use function array_map;
use function array_unique;
use function count;
use function implode;
use function in_array;
use function is_array;
use function preg_match;
use function preg_match_all;
use function rtrim;
use function str_replace;
use function str_starts_with;
use function strtolower;
use function substr;
use function trim;

/**
 * Validates the attributes of an untrusted element against the rules of a {@see Policy}.
 */
final class AttributeFilter
{
    /**
     * Characters that HTML treats as whitespace, in text and in attribute values.
     */
    public const string WHITESPACE = " \t\n\f\r";

    /**
     * Link types that are safe on an untrusted link. `opener` gives the target access to the page and `me` claims that
     * the page and the target belong to the same person.
     */
    private const array LINK_TYPES = [
        'alternate',
        'author',
        'bookmark',
        'external',
        'help',
        'license',
        'next',
        'nofollow',
        'noopener',
        'noreferrer',
        'prev',
        'search',
        'sponsored',
        'tag',
        'ugc',
    ];
    /**
     * Maximum number of attributes that an element keeps. {@see ParserLoad} accepts more than twice as many, so the
     * output can always be parsed again.
     */
    private const int MAX_ATTRIBUTES = 100;
    /**
     * One candidate of a `srcset` attribute: a URL, which can contain commas but not end with one, and its descriptor.
     */
    private const string SOURCE_CANDIDATE = '~([^ \t\n\f\r,][^ \t\n\f\r]*(?<!,))'
        . '(?:[ \t\n\f\r]++([^ \t\n\f\r,][^,]*+))?+~';
    /**
     * Descriptor of a candidate: a width above zero or a density. A browser drops a candidate with any other one.
     */
    private const string SOURCE_DESCRIPTOR = '~\A(?:0*+[1-9]\d*+w|(?:\d++(?:\.\d++)?+|\.\d++)(?:[eE][+-]?+\d++)?+x)?+\z~';

    /**
     * Sanitized declarations by the `style` value they come from.
     *
     * The parser copies formatting elements into each block, so one long value in the input can appear thousands of
     * times.
     *
     * @phpstan-var array<string, string>
     */
    private array $declarations = [];
    /**
     * Attribute rules by the name of the element that they apply to.
     *
     * @phpstan-var array<string, array<string, AttributeType|list<string>|null>>
     */
    private array $rules = [];

    /**
     * Applies the rules of one policy to all elements of the same markup.
     *
     * @param Policy $policy Rules that the attributes must meet.
     */
    public function __construct(private readonly Policy $policy) {}

    /**
     * Returns the attributes that an element keeps.
     *
     * An element keeps the first 100 allowed attributes, besides the `rel` and `target` that the policy adds.
     *
     * @param Element $element Element as parsed.
     * @param string $name Element name that selects the rules.
     * @param array $ids IDs used so far, keyed by themselves. The ID of the element is added, or removed if it is
     * repeated.
     *
     * @return array Normalized values by attribute name.
     *
     * @phpstan-param array<string, string> $ids
     *
     * @phpstan-return array<string, string>
     */
    public function filter(Element $element, string $name, array &$ids): array
    {
        return $element->hasAttributes() ? $this->allowed($element, $name, $ids) : [];
    }

    /**
     * Returns the allowed attributes of an element that has any.
     *
     * @phpstan-param array<string, string> $ids
     *
     * @phpstan-return array<string, string>
     */
    private function allowed(Element $element, string $name, array &$ids): array
    {
        if (!isset($this->rules[$name])) {
            $this->rules[$name] = $this->policy->attributeRules($name);
        }

        $kept = [];

        foreach ($element->attributes as $attribute) {
            // Each read of a DOM property builds a new string, so the name is read once.
            $attributeName = $attribute->name;

            $rule = self::rule($this->rules[$name], $attributeName);

            $value = match (true) {
                $rule === null => null,
                is_array($rule) => self::keyword($attribute->value, $rule),
                $name === 'iframe' && $attributeName === 'src' => $this->policy->frameSource($attribute->value),
                default => $this->normalize($attribute->value, $rule),
            };

            if ($value === null || ($attributeName === 'id' && isset($ids[$value]))) {
                continue;
            }

            if ($attributeName === 'id') {
                $ids[$value] = $value;
            }

            $kept[$attributeName] = $value;

            if (count($kept) === self::MAX_ATTRIBUTES) {
                break;
            }
        }

        return isset($kept['href']) || isset($kept['rel']) || isset($kept['target'])
            ? $this->secureLink($kept)
            : $kept;
    }

    /**
     * Returns the name of a form control unless it would replace a member of its form.
     */
    private static function controlName(string $value): string|null
    {
        return $value === '' || isset(FormMembers::NAMES[$value])
            ? null
            : $value;
    }

    /**
     * Returns the sanitized declarations of a `style` attribute.
     */
    private function declarations(string $value): string|null
    {
        $this->declarations[$value] ??= $this->policy->css?->declarations($value) ?? '';

        return $this->declarations[$value] === ''
            ? null
            : $this->declarations[$value];
    }

    /**
     * Returns a `#name` reference with the prefix of the policy, or `null` if the value is not one.
     */
    private function fragment(string $value): string|null
    {
        $id = str_starts_with($value, '#') ? $this->id(substr($value, 1)) : null;

        return $id === null
            ? null
            : "#{$id}";
    }

    /**
     * Returns an ID with the prefix of the policy, or `null` if it is not valid or IDs are off.
     */
    private function id(string $value): string|null
    {
        $prefix = $this->policy->idPrefix;

        if ($prefix === null || preg_match('~\A[^ \t\n\f\r]++\z~', $value) !== 1) {
            return null;
        }

        return str_starts_with($value, $prefix) ? $value : $prefix . $value;
    }

    /**
     * Returns an integer within a range in its canonical form.
     */
    private static function integer(string $value, int $min, int $max): string|null
    {
        $number = (int) $value;

        return preg_match('~\A[+-]?\d{1,10}\z~', $value) === 1 && $number >= $min && $number <= $max
            ? (string) $number
            : null;
    }

    /**
     * Returns the allowed keyword that a value stands for.
     *
     * @phpstan-param list<string> $keywords
     */
    private static function keyword(string $value, array $keywords): string|null
    {
        foreach ([$value, strtolower($value)] as $keyword) {
            if (in_array($keyword, $keywords, true)) {
                return $keyword;
            }
        }

        return null;
    }

    /**
     * Returns a length in pixels, without its unit, or a percentage.
     */
    private static function length(string $value): string|null
    {
        if (preg_match('~\A(\d++(?:\.\d++)?+)(?:px|(%))?\z~i', $value, $matches) !== 1) {
            return null;
        }

        $unit = $matches[2] ?? '';

        return (float) $value <= ($unit === '' ? 65_535 : 100)
            ? "{$matches[1]}{$unit}"
            : null;
    }

    /**
     * Returns a link type unless it is not safe on an untrusted link.
     */
    private function linkType(string $value): string|null
    {
        $value = strtolower($value);

        return in_array($value, [...self::LINK_TYPES, ...$this->policy->linkRel], true)
            ? $value
            : null;
    }

    /**
     * Returns a value if it matches a pattern.
     */
    private static function matching(string $value, string $pattern): string|null
    {
        return preg_match($pattern, $value) === 1
            ? $value
            : null;
    }

    /**
     * Returns a link URL.
     *
     * The target of a `#fragment` link gets the prefix of the IDs before the URL is checked, because a base URL makes
     * the link absolute.
     */
    private function navigation(string $value): string|null
    {
        // The URL sanitizer and the browser drop these characters as well.
        $reference = str_replace(["\t", "\n", "\r"], '', trim($value, "\x00..\x20"));

        return $this->policy->url->sanitize($this->fragment($reference) ?? $value);
    }

    /**
     * Returns a value in the form that its type allows, or `null` if the value does not match the type.
     */
    private function normalize(string $value, AttributeType $type): string|null
    {
        $trimmed = trim($value, self::WHITESPACE);

        return match ($type) {
            AttributeType::BOOLEAN => '',
            AttributeType::CLASSES => self::tokens(
                $value,
                fn(string $name): string|null => $this->policy->allowsClass($name) ? $name : null,
            ),
            AttributeType::CONTROL_NAME => self::controlName($value),
            AttributeType::COORDINATES => self::matching(
                implode(',', self::split($trimmed, " \t\n\f\r,")),
                '~\A-?\d++(?:\.\d++)?+(?:,-?\d++(?:\.\d++)?+)*+\z~',
            ),
            AttributeType::DATE_TIME => self::matching(
                $trimmed,
                '~\A[0-9DHMPSTWYZ:.,+ -]{1,64}\z~i',
            ),
            AttributeType::ID => $this->id($value),
            AttributeType::ID_REFERENCES => self::tokens($value, $this->id(...)),
            AttributeType::INTEGER => self::integer($trimmed, -2_147_483_648, 2_147_483_647),
            AttributeType::LANGUAGE => self::matching(
                $trimmed,
                '~\A(?:[a-z]{1,8}(?:-[a-z0-9]{1,8})*+)?+\z~i',
            ),
            AttributeType::LENGTH => self::length($trimmed),
            AttributeType::LINK_TYPES => self::tokens($value, $this->linkType(...)),
            AttributeType::MAP_REFERENCE => $this->fragment($value),
            AttributeType::MEDIA => self::matching(
                $trimmed,
                '~\A[a-z0-9 ():,.%+*/<>=-]++\z~i',
            ),
            AttributeType::NAVIGATION => $this->navigation($value),
            AttributeType::NON_NEGATIVE_INTEGER => self::integer($trimmed, 0, 2_147_483_647),
            AttributeType::NUMBER => self::matching(
                $trimmed,
                '~\A-?(?:\d++(?:\.\d++)?+|\.\d++)(?:e[+-]?\d++)?+\z~i',
            ),
            AttributeType::RESOURCE => $this->policy->url->sanitize($value, UrlKind::RESOURCE),
            AttributeType::ROW_SPAN => self::integer($trimmed, 0, 65_534),
            AttributeType::SOURCE_SET => $this->sourceSet($value),
            AttributeType::SPAN => self::integer($trimmed, 1, 1_000),
            AttributeType::STYLE => $this->declarations($value),
            AttributeType::TEXT => $value,
            AttributeType::TOKENS => self::tokens($value, static fn(string $token): string => $token),
        };
    }

    /**
     * Returns the rule for an attribute name, which can come from the rule for all names with its prefix.
     *
     * @phpstan-param array<string, AttributeType|list<string>|null> $rules
     *
     * @phpstan-return AttributeType|list<string>|null
     */
    private static function rule(array $rules, string $name): AttributeType|array|null
    {
        if (preg_match('~\A((?:aria|data)-(?=.))?+[a-z0-9_.-]++\z~', $name, $matches) !== 1) {
            return null;
        }

        return array_key_exists($name, $rules)
            ? $rules[$name]
            : $rules[($matches[1] ?? '') . '*'] ?? null;
    }

    /**
     * Applies the link rules of the policy and protects the page from the windows that a link opens.
     *
     * @phpstan-param array<string, string> $attributes
     *
     * @phpstan-return array<string, string>
     */
    private function secureLink(array $attributes): array
    {
        $types = self::split($attributes['rel'] ?? '');
        $marksLinks = $this->policy->linkRel !== [] || $this->policy->linkTarget !== null;

        if ($marksLinks && isset($attributes['href']) && $this->policy->isExternal($attributes['href'])) {
            $types = [
                ...$types,
                ...$this->policy->linkRel,
            ];

            if ($this->policy->linkTarget !== null) {
                $attributes['target'] = $this->policy->linkTarget;
            }
        }

        if (!in_array($attributes['target'] ?? '_self', ['_parent', '_self', '_top'], true)) {
            $types[] = 'noopener';
        }

        if ($types !== []) {
            $attributes['rel'] = implode(' ', array_unique($types));
        }

        return $attributes;
    }

    /**
     * Splits an image source set into URLs and descriptors, as a browser does.
     *
     * @phpstan-return list<array{string, string}>
     *
     * @see https://html.spec.whatwg.org/multipage/images.html#parse-a-srcset-attribute
     */
    private static function sourceCandidates(string $value): array
    {
        preg_match_all(self::SOURCE_CANDIDATE, $value, $matches, PREG_SET_ORDER);

        return array_map(
            static fn(array $match): array => [$match[1], trim($match[2] ?? '', self::WHITESPACE)],
            $matches,
        );
    }

    /**
     * Returns the valid candidates of an image source set.
     *
     * A candidate is dropped if a browser would not read it back as the URL and descriptor that were checked. The URL
     * sanitizer strips control characters, so it can uncover a comma that moves the boundary between two candidates.
     */
    private function sourceSet(string $value): string|null
    {
        $candidates = [];

        foreach (self::sourceCandidates($value) as [$source, $descriptor]) {
            $url = $this->policy->url->sanitize($source, UrlKind::RESOURCE);
            $candidate = rtrim("{$url} {$descriptor}");

            if (
                preg_match(self::SOURCE_DESCRIPTOR, $descriptor) === 1
                && self::sourceCandidates($candidate) === [[$url, $descriptor]]
            ) {
                $candidates[] = $candidate;
            }
        }

        return $candidates === []
            ? null
            : implode(', ', $candidates);
    }

    /**
     * Splits a value at any of the given characters and leaves out empty parts.
     *
     * @phpstan-return list<string>
     */
    private static function split(string $value, string $separators = self::WHITESPACE): array
    {
        preg_match_all("~[^{$separators}]++~", $value, $matches);

        return $matches[0] ?? [];
    }

    /**
     * Returns the tokens that a filter accepts, separated by single spaces.
     *
     * @phpstan-param callable(string): (string|null) $filter
     */
    private static function tokens(string $value, callable $filter): string|null
    {
        $tokens = [];

        foreach (self::split($value) as $part) {
            $token = $filter($part);

            if ($token !== null) {
                $tokens[] = $token;
            }
        }

        return $tokens === []
            ? null
            : implode(' ', $tokens);
    }
}
