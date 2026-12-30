<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use InvalidArgumentException;
use uiawesome\html\purifier\exception\Message;

use function array_diff_key;
use function array_fill_keys;
use function array_filter;
use function array_shift;
use function array_slice;
use function count;
use function preg_match;
use function str_starts_with;
use function strlen;
use function strtolower;

/**
 * Sanitizes the CSS of `style` attributes and `<style>` elements.
 *
 * The input is parsed into component values, and the output is written from the accepted ones only, so no part of the
 * input text reaches it. A declaration that contains anything else is dropped as a whole, and so is a rule.
 *
 * {@see DEFAULT_PROPERTIES} covers text, boxes, backgrounds, borders, lists, tables, flexbox, grid, multiple columns,
 * transforms and transitions. It leaves out properties that let content cover or block the page around it (`position`,
 * `top`, `right`, `bottom`, `left`, `inset`, `z-index`, `pointer-events`, `user-select`, `resize`), properties that
 * hide or distort what the reader sees (`filter`, `backdrop-filter`, `clip-path`, `mask`), and `animation`, because
 * `@keyframes` is not supported. {@see withAddedProperties()} accepts all of them. Vendor-prefixed properties and
 * `behavior` are never accepted.
 *
 * `transform`, negative margins, `box-shadow` and `outline` can also paint outside the container. A page that shows
 * content from untrusted authors should clip its container, for example with `contain: paint`.
 *
 * `url()`, `!important`, custom properties and `var()` are rejected by default. Instances are immutable.
 */
final class Css
{
    /**
     * Properties that a new instance accepts.
     */
    public const array DEFAULT_PROPERTIES = [
        'accent-color',
        'align-content',
        'align-items',
        'align-self',
        'aspect-ratio',
        'background',
        'background-attachment',
        'background-blend-mode',
        'background-clip',
        'background-color',
        'background-image',
        'background-origin',
        'background-position',
        'background-position-x',
        'background-position-y',
        'background-repeat',
        'background-size',
        'block-size',
        'border',
        'border-block',
        'border-block-color',
        'border-block-end',
        'border-block-end-color',
        'border-block-end-style',
        'border-block-end-width',
        'border-block-start',
        'border-block-start-color',
        'border-block-start-style',
        'border-block-start-width',
        'border-block-style',
        'border-block-width',
        'border-bottom',
        'border-bottom-color',
        'border-bottom-left-radius',
        'border-bottom-right-radius',
        'border-bottom-style',
        'border-bottom-width',
        'border-collapse',
        'border-color',
        'border-end-end-radius',
        'border-end-start-radius',
        'border-image',
        'border-image-outset',
        'border-image-repeat',
        'border-image-slice',
        'border-image-source',
        'border-image-width',
        'border-inline',
        'border-inline-color',
        'border-inline-end',
        'border-inline-end-color',
        'border-inline-end-style',
        'border-inline-end-width',
        'border-inline-start',
        'border-inline-start-color',
        'border-inline-start-style',
        'border-inline-start-width',
        'border-inline-style',
        'border-inline-width',
        'border-left',
        'border-left-color',
        'border-left-style',
        'border-left-width',
        'border-radius',
        'border-right',
        'border-right-color',
        'border-right-style',
        'border-right-width',
        'border-spacing',
        'border-start-end-radius',
        'border-start-start-radius',
        'border-style',
        'border-top',
        'border-top-color',
        'border-top-left-radius',
        'border-top-right-radius',
        'border-top-style',
        'border-top-width',
        'border-width',
        'box-decoration-break',
        'box-shadow',
        'box-sizing',
        'break-after',
        'break-before',
        'break-inside',
        'caption-side',
        'caret-color',
        'clear',
        'color',
        'column-count',
        'column-fill',
        'column-gap',
        'column-rule',
        'column-rule-color',
        'column-rule-style',
        'column-rule-width',
        'column-span',
        'column-width',
        'columns',
        'content',
        'cursor',
        'direction',
        'display',
        'empty-cells',
        'flex',
        'flex-basis',
        'flex-direction',
        'flex-flow',
        'flex-grow',
        'flex-shrink',
        'flex-wrap',
        'float',
        'font',
        'font-family',
        'font-feature-settings',
        'font-kerning',
        'font-language-override',
        'font-optical-sizing',
        'font-palette',
        'font-size',
        'font-size-adjust',
        'font-stretch',
        'font-style',
        'font-synthesis',
        'font-synthesis-position',
        'font-synthesis-small-caps',
        'font-synthesis-style',
        'font-synthesis-weight',
        'font-variant',
        'font-variant-alternates',
        'font-variant-caps',
        'font-variant-east-asian',
        'font-variant-emoji',
        'font-variant-ligatures',
        'font-variant-numeric',
        'font-variant-position',
        'font-variation-settings',
        'font-weight',
        'gap',
        'grid',
        'grid-area',
        'grid-auto-columns',
        'grid-auto-flow',
        'grid-auto-rows',
        'grid-column',
        'grid-column-end',
        'grid-column-gap',
        'grid-column-start',
        'grid-gap',
        'grid-row',
        'grid-row-end',
        'grid-row-gap',
        'grid-row-start',
        'grid-template',
        'grid-template-areas',
        'grid-template-columns',
        'grid-template-rows',
        'height',
        'hyphenate-character',
        'hyphens',
        'inline-size',
        'justify-content',
        'justify-items',
        'justify-self',
        'letter-spacing',
        'line-break',
        'line-height',
        'list-style',
        'list-style-image',
        'list-style-position',
        'list-style-type',
        'margin',
        'margin-block',
        'margin-block-end',
        'margin-block-start',
        'margin-bottom',
        'margin-inline',
        'margin-inline-end',
        'margin-inline-start',
        'margin-left',
        'margin-right',
        'margin-top',
        'max-block-size',
        'max-height',
        'max-inline-size',
        'max-width',
        'min-block-size',
        'min-height',
        'min-inline-size',
        'min-width',
        'object-fit',
        'object-position',
        'opacity',
        'order',
        'orphans',
        'outline',
        'outline-color',
        'outline-offset',
        'outline-style',
        'outline-width',
        'overflow',
        'overflow-block',
        'overflow-inline',
        'overflow-wrap',
        'overflow-x',
        'overflow-y',
        'padding',
        'padding-block',
        'padding-block-end',
        'padding-block-start',
        'padding-bottom',
        'padding-inline',
        'padding-inline-end',
        'padding-inline-start',
        'padding-left',
        'padding-right',
        'padding-top',
        'page-break-after',
        'page-break-before',
        'page-break-inside',
        'place-content',
        'place-items',
        'place-self',
        'quotes',
        'row-gap',
        'tab-size',
        'table-layout',
        'text-align',
        'text-align-last',
        'text-decoration',
        'text-decoration-color',
        'text-decoration-line',
        'text-decoration-skip-ink',
        'text-decoration-style',
        'text-decoration-thickness',
        'text-emphasis',
        'text-emphasis-color',
        'text-emphasis-position',
        'text-emphasis-style',
        'text-indent',
        'text-justify',
        'text-orientation',
        'text-overflow',
        'text-shadow',
        'text-transform',
        'text-underline-offset',
        'text-underline-position',
        'text-wrap',
        'text-wrap-mode',
        'text-wrap-style',
        'transform',
        'transform-origin',
        'transition',
        'transition-behavior',
        'transition-delay',
        'transition-duration',
        'transition-property',
        'transition-timing-function',
        'unicode-bidi',
        'vertical-align',
        'visibility',
        'white-space',
        'white-space-collapse',
        'widows',
        'width',
        'word-break',
        'word-spacing',
        'word-wrap',
        'writing-mode',
    ];

    /**
     * Whether custom properties and `var()` are accepted.
     */
    private bool $customProperties = false;
    /**
     * Whether `!important` is kept.
     */
    private bool $important = false;
    /**
     * Accepted properties as keys.
     *
     * @phpstan-var array<string, true>
     */
    private array $properties;
    /**
     * Whether `url()` is accepted.
     */
    private bool $urls = false;

    /**
     * Creates a sanitizer that accepts {@see DEFAULT_PROPERTIES} without `url()`, `!important` and custom properties.
     *
     * @param Url $url Policy for the URLs of `url()`, which apply once {@see withUrls()} accepts them.
     */
    public function __construct(private readonly Url $url = new Url())
    {
        $this->properties = array_fill_keys(self::DEFAULT_PROPERTIES, true);
    }

    /**
     * Sanitizes the content of a `style` attribute.
     *
     * Every accepted declaration is kept in source order, so a fallback before a newer value survives. The result
     * returns unchanged when it is sanitized again.
     *
     * @param string $style Untrusted declaration list, with character references already decoded.
     *
     * @return string Accepted declarations in the form `name: value; name: value`, up to 128 KiB. An empty string if
     * none is accepted, or if the input is longer than 128 KiB or not valid UTF-8.
     */
    public function declarations(string $style): string
    {
        return $this->block(CssParser::parse($style));
    }

    /**
     * Sanitizes the content of a `<style>` element.
     *
     * Style rules and `@media` rules are kept; every other at-rule and every nested style rule is dropped. A rule is
     * dropped if any of its selectors is invalid or not supported. The result never contains `<`, so it cannot end the
     * element, and it returns unchanged when it is sanitized again with the same scope.
     *
     * With a scope, every selector applies only inside the container. A selector that starts with `html`, `body` or
     * `:root` applies to the container itself. Combinators inside `:is()`, `:not()` and `:where()` are not supported,
     * because they could read the page around the container.
     *
     * @param string $css Untrusted style sheet.
     * @param string $scope Class or ID selector of the container, such as `.user-content`, or an empty string to keep
     * selectors unscoped, which lets the style sheet apply to the whole page.
     *
     * @throws InvalidArgumentException If the scope is not a single class or ID selector.
     *
     * @return string Accepted rules on separate lines, up to 128 KiB. An empty string if none is accepted, or if the
     * input is longer than 128 KiB or not valid UTF-8.
     */
    public function stylesheet(string $css, string $scope = ''): string
    {
        if ($scope !== '' && preg_match('~\A[.#]-?[_a-zA-Z][-_a-zA-Z0-9]*+\z~', $scope) !== 1) {
            throw new InvalidArgumentException(
                Message::STYLE_SCOPE_INVALID->getMessage($scope),
            );
        }

        $nodes = array_filter(
            CssParser::parse($css),
            static fn(CssNode $node): bool => $node->type !== CssNodeType::WRAPPER,
        );

        return $this->rules($nodes, $scope);
    }

    /**
     * Returns a new instance that also accepts the given properties.
     *
     * @param array $properties Lowercase property names.
     *
     * @throws InvalidArgumentException If a name is not a standard property name.
     *
     * @return static New instance with the added properties.
     *
     * @phpstan-param list<string> $properties
     */
    public function withAddedProperties(array $properties): static
    {
        $new = clone $this;
        $new->properties = [
            ...$this->properties,
            ...self::names($properties),
        ];

        return $new;
    }

    /**
     * Returns a new instance that accepts or rejects custom properties (`--name`) and `var()`.
     *
     * Their values follow the same rules as any other value. `var()` can also read the custom properties of the page.
     *
     * @param bool $allow Whether to accept them.
     *
     * @return static New instance with the setting.
     */
    public function withCustomProperties(bool $allow = true): static
    {
        $new = clone $this;
        $new->customProperties = $allow;

        return $new;
    }

    /**
     * Returns a new instance that keeps or removes `!important`.
     *
     * A declaration stays without the flag when it is removed. Keeping it lets content override the styles of the page.
     *
     * @param bool $allow Whether to keep it.
     *
     * @return static New instance with the setting.
     */
    public function withImportant(bool $allow = true): static
    {
        $new = clone $this;
        $new->important = $allow;

        return $new;
    }

    /**
     * Returns a new instance that no longer accepts the given properties.
     *
     * Shorthands and longhands are separate names: without `border`, `border-width` is still accepted.
     *
     * @param array $properties Lowercase property names; a name that is not accepted is ignored.
     *
     * @throws InvalidArgumentException If a name is not a standard property name.
     *
     * @return static New instance without the properties.
     *
     * @phpstan-param list<string> $properties
     */
    public function withoutProperties(array $properties): static
    {
        $new = clone $this;
        $new->properties = array_diff_key($this->properties, self::names($properties));

        return $new;
    }

    /**
     * Returns a new instance that accepts only the given properties.
     *
     * @param array $properties Lowercase property names that replace the current ones.
     *
     * @throws InvalidArgumentException If a name is not a standard property name.
     *
     * @return static New instance with the properties.
     *
     * @phpstan-param list<string> $properties
     */
    public function withProperties(array $properties): static
    {
        $new = clone $this;
        $new->properties = self::names($properties);

        return $new;
    }

    /**
     * Returns a new instance that accepts or rejects `url()` in background, border image, list style and mask images.
     *
     * Each URL must be accepted by the {@see Url} policy as a {@see UrlKind::RESOURCE}. The browser requests these URLs
     * when it renders the content, which tells their host about the reader. In a style sheet without a scope, a
     * selector can also reveal attribute values of the page to that host.
     *
     * @param bool $allow Whether to accept them.
     *
     * @return static New instance with the setting.
     */
    public function withUrls(bool $allow = true): static
    {
        $new = clone $this;
        $new->urls = $allow;

        return $new;
    }

    /**
     * Writes the accepted declarations of a block.
     *
     * A declaration ends at a semicolon. A nested rule ends at its block and is dropped.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private function block(array $nodes): string
    {
        $declarations = [];
        $current = [];

        foreach ([...CssParser::significant($nodes), new CssNode(CssNodeType::DELIMITER, ';')] as $node) {
            if ($node->matches(CssNodeType::DELIMITER, ';')) {
                $declarations[] = $this->declaration($current);

                $current = [];
            } elseif ($node->matches(CssNodeType::BLOCK, '{')) {
                $current = [];
            } else {
                $current[] = $node;
            }
        }

        return self::join('; ', $declarations);
    }

    /**
     * Writes a declaration.
     *
     * @param array $nodes Component values without whitespace.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return string Declaration, or an empty string if it is dropped.
     */
    private function declaration(array $nodes): string
    {
        $name = array_shift($nodes);
        $colon = array_shift($nodes);

        if (
            $name?->type !== CssNodeType::IDENTIFIER
            || $colon?->matches(CssNodeType::DELIMITER, ':') !== true
        ) {
            return '';
        }

        $flag = array_slice($nodes, -2);
        $important = '';

        if (
            count($flag) === 2
            && $flag[0]->matches(CssNodeType::DELIMITER, '!')
            && $flag[1]->matches(CssNodeType::IDENTIFIER, 'important')
        ) {
            $nodes = array_slice($nodes, 0, -2);

            $important = $this->important ? ' !important' : '';
        }

        $custom = str_starts_with($name->value, '--');

        $property = $custom ? $name->value : strtolower($name->value);

        if (!($custom ? $this->customProperties : isset($this->properties[$property]))) {
            return '';
        }

        $value = new CssValue($this->urls ? $this->url : null, $this->customProperties)
            ->declaration($property, $nodes);

        return $value === null
            ? ''
            : CssEscape::identifier($property) . ": {$value}{$important}";
    }

    /**
     * Joins the parts that are not empty, up to the length that can be sanitized again.
     *
     * @phpstan-param list<string> $parts
     */
    private static function join(string $separator, array $parts): string
    {
        $text = '';

        foreach ($parts as $part) {
            $addition = $text === '' || $part === ''
                ? $part
                : $separator . $part;

            if (strlen($text) + strlen($addition) > CssParser::MAX_BYTES) {
                break;
            }

            $text .= $addition;
        }

        return $text;
    }

    /**
     * Returns property names as keys.
     *
     * @phpstan-param list<string> $properties
     *
     * @throws InvalidArgumentException If a name is not a standard property name.
     *
     * @phpstan-return array<string, true>
     */
    private static function names(array $properties): array
    {
        foreach ($properties as $property) {
            if (preg_match('~\A(?!behavior\z)[a-z]++(?:-[a-z]++)*+\z~', $property) !== 1) {
                throw new InvalidArgumentException(
                    Message::CSS_PROPERTY_NOT_ACCEPTABLE->getMessage($property),
                );
            }
        }

        return array_fill_keys($properties, true);
    }

    /**
     * Writes a style rule or an at-rule with a block.
     *
     * @param array $prelude Component values before the block, without leading whitespace.
     * @param array $content Component values of the block.
     * @param string $scope Class or ID selector of the container, or an empty string.
     *
     * @phpstan-param list<CssNode> $prelude
     * @phpstan-param list<CssNode> $content
     *
     * @return string Rule, or an empty string if it is dropped.
     */
    private function rule(array $prelude, array $content, string $scope): string
    {
        $first = $prelude[0] ?? null;

        if ($first?->type === CssNodeType::AT_KEYWORD) {
            $rules = $first->value === 'media' ? $this->rules($content, $scope) : '';
            $query = $rules === '' ? null : CssMedia::sanitize(array_slice($prelude, 1));

            return $query === null
                ? ''
                : "@media {$query} {\n{$rules}\n}";
        }

        $declarations = $this->block($content);
        $selectors = $declarations === '' ? null : CssSelector::sanitize($prelude, $scope);

        return $selectors === null
            ? ''
            : "{$selectors} { {$declarations} }";
    }

    /**
     * Writes the accepted rules of a style sheet or of an `@media` block.
     *
     * @phpstan-param array<CssNode> $nodes
     */
    private function rules(array $nodes, string $scope): string
    {
        $rules = [];
        $prelude = [];

        foreach ($nodes as $node) {
            if ($node->matches(CssNodeType::BLOCK, '{')) {
                $rules[] = $this->rule($prelude, $node->children, $scope);
                $prelude = [];
            } elseif (
                $node->matches(CssNodeType::DELIMITER, ';')
                && ($prelude[0] ?? null)?->type === CssNodeType::AT_KEYWORD
            ) {
                $prelude = [];
            } elseif ($node->type !== CssNodeType::WHITESPACE || $prelude !== []) {
                $prelude[] = $node;
            }
        }

        return self::join("\n", $rules);
    }
}
