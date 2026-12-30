<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use InvalidArgumentException;
use uiawesome\html\purifier\exception\Message;

use function array_fill_keys;
use function array_filter;
use function array_flip;
use function array_intersect_key;
use function array_key_exists;
use function array_map;
use function implode;
use function in_array;
use function preg_match;
use function preg_quote;
use function str_replace;
use function str_starts_with;
use function strtolower;

/**
 * Describes the elements, attributes and values that {@see Purifier} keeps.
 *
 * A new policy accepts rich text: sections, lists, tables, images, media and links, with `class`, `style`, `title`,
 * `role` and `aria-*` attributes. Forms, frames, style sheets, SVG icons, IDs and `data-*` attributes are off until
 * their method is called. Instances are immutable: every method returns a modified copy.
 *
 * @phpstan-type AttributeRule AttributeType|list<string>
 */
final class Policy
{
    /**
     * Sanitizer of `style` attributes and style sheets, or `null` to remove them all.
     */
    public private(set) Css|null $css;
    /**
     * Prefix of every ID and ID reference, or `null` to remove them all.
     */
    public private(set) string|null $idPrefix = null;
    /**
     * Link types added to external links.
     *
     * @phpstan-var list<string>
     */
    public private(set) array $linkRel = [];
    /**
     * Target of external links, or `null` to keep the one they have.
     */
    public private(set) string|null $linkTarget = null;
    /**
     * Number of nested elements that the output can have.
     */
    public private(set) int $maxDepth = 128;
    /**
     * Maximum length of markup, in bytes.
     */
    public private(set) int $maxLength = 1_048_576;
    /**
     * Selector prefix of style sheets, empty for unscoped ones.
     */
    public private(set) string $styleScope = '';
    /**
     * Sanitizer of link and resource URLs.
     */
    public private(set) Url $url;
    /**
     * Pattern of the allowed class names, or `null` to allow any.
     */
    private string|null $classes = null;
    /**
     * Allowed elements with their own attributes; a `null` rule removes a global attribute from the element.
     *
     * @phpstan-var array<string, array<string, AttributeRule|null>>
     */
    private array $elements = Vocabulary::ELEMENTS;
    /**
     * Sanitizer of frame sources, or `null` while frames are off.
     */
    private Url|null $frameUrl = null;
    /**
     * Attributes that every allowed element accepts; a `null` rule excludes a name from a wildcard.
     *
     * @phpstan-var array<string, AttributeRule|null>
     */
    private array $globalAttributes = Vocabulary::GLOBAL_ATTRIBUTES;
    /**
     * Sanitizer that only accepts the hosts of internal links, or `null` when every link with a host is external.
     */
    private Url|null $internalUrl = null;

    /**
     * Creates a policy for rich text without forms, frames, style sheets, SVG icons, IDs or `data-*` attributes.
     */
    public function __construct()
    {
        $this->css = new Css();
        $this->url = new Url();
    }

    /**
     * Returns whether a class name stays in the output.
     *
     * @param string $name Class name.
     *
     * @return bool `true` if the policy keeps the class name, `false` otherwise.
     */
    public function allowsClass(string $name): bool
    {
        return $this->classes === null || preg_match($this->classes, $name) === 1;
    }

    /**
     * Returns whether an element is recreated in the output.
     *
     * @param string $name Lowercase element name.
     *
     * @return bool `true` if the policy keeps the element, `false` otherwise.
     */
    public function allowsElement(string $name): bool
    {
        return isset($this->elements[$name]);
    }

    /**
     * Returns the attribute rules that apply to an element.
     *
     * @param string $element Lowercase element name. An element that is not allowed has the global attributes only, and
     * `style` has its own attributes only.
     *
     * @return array Rules by attribute name; `null` removes the attribute.
     *
     * @phpstan-return array<string, AttributeRule|null>
     */
    public function attributeRules(string $element): array
    {
        $rules = $this->elements[$element] ?? [];

        // A `title` would make a style sheet one of the alternatives that the page offers.
        return $element === 'style'
            ? $rules
            : self::mergeRules($rules, $this->globalAttributes);
    }

    /**
     * Returns the normalized source of an allowed frame.
     *
     * @param string $source Untrusted URL. A protocol-relative URL is read as `https`.
     *
     * @return string|null Normalized `https` URL on an allowed host and the default port, or `null` if the frame is
     * rejected.
     */
    public function frameSource(string $source): string|null
    {
        $url = $this->frameUrl?->sanitize($source, UrlKind::RESOURCE) ?? '';

        // The sanitizer leaves the default port out, so any port is another one.
        return preg_match('~\Ahttps://(?:\[[^\]]*\]|[^:/?\#]*)(?![^/?\#])~', $url) === 1
            ? $url
            : null;
    }

    /**
     * Returns whether a link leaves the site.
     *
     * @param string $url Normalized link URL.
     *
     * @return bool `true` if the URL has a host that {@see withHosts()} does not list, `false` otherwise.
     */
    public function isExternal(string $url): bool
    {
        $host = $this->url->host($url);

        return $host !== null && $this->internalUrl?->sanitize("https://{$host}/") === null;
    }

    /**
     * Returns a new instance that allows more attributes.
     *
     * An attribute of an element takes precedence over a global one with the same name. Attributes that carry a URL, an
     * ID or link types only accept their own type, so a value check cannot be bypassed.
     *
     * @param string $element Name of an allowed element, or `*` for every element.
     * @param array $attributes Value types by attribute name. A list of strings allows those keywords, matched as
     * written or in lowercase.
     *
     * @throws InvalidArgumentException If the element is not allowed, the attribute can never be allowed, or the type
     * is not one that the attribute accepts.
     *
     * @return self New instance with the attributes.
     *
     * @phpstan-param array<string, AttributeRule> $attributes
     */
    public function withAttributes(string $element, array $attributes): self
    {
        $rules = [];

        foreach ($attributes as $name => $rule) {
            $name = strtolower($name);

            if (
                preg_match('~\A(?!on)[a-z_][a-z0-9_.-]*\z~', $name) !== 1
                || in_array($name, Vocabulary::DENIED_ATTRIBUTES, true)
                || ($name !== 'media' && strtolower($element) === 'style')
            ) {
                throw new InvalidArgumentException(
                    Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage($name),
                );
            }

            if (
                !in_array($rule, Vocabulary::REQUIRED_TYPES[$name] ?? [$rule], true)
                || (
                    $rule === AttributeType::CONTROL_NAME
                    && !in_array(strtolower($element), Vocabulary::CONTROLS, true)
                )
            ) {
                throw new InvalidArgumentException(
                    Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage($name),
                );
            }

            $rules[$name] = $rule;
        }

        return $this->withRules($element, $rules);
    }

    /**
     * Returns a new instance that limits the class names of the content.
     *
     * Any class name is allowed by default, so content can use every style of the page. A link that covers the page
     * only needs the right utility classes, and scripts of the page can react to a class as well.
     *
     * @param string ...$names Allowed names, matched case-sensitively. A name that ends with `*` allows every name with
     * that prefix. They replace the current ones; without names, any class name is allowed.
     *
     * @throws InvalidArgumentException If a name is empty, contains whitespace, or has a `*` before its end.
     *
     * @return self New instance with the class names.
     */
    public function withClasses(string ...$names): self
    {
        $patterns = [];

        foreach ($names as $name) {
            if (preg_match('~\A(?=.)[^ \t\n\f\r*]*\*?\z~', $name) !== 1) {
                throw new InvalidArgumentException(
                    Message::CLASS_NAME_INVALID->getMessage($name),
                );
            }

            $patterns[] = str_replace('\*', '.*', preg_quote($name, '~'));
        }

        $new = clone $this;
        $new->classes = $patterns === [] ? null : '~\A(?:' . implode('|', $patterns) . ')\z~s';

        return $new;
    }

    /**
     * Returns a new instance that sanitizes CSS with another sanitizer.
     *
     * The URLs in the CSS are checked by the {@see Url} given to the sanitizer, not by the one of {@see withUrl()}.
     *
     * @param Css|null $css CSS sanitizer, or `null` to remove every `style` attribute and `<style>` element.
     *
     * @return self New instance with the CSS sanitizer.
     */
    public function withCss(Css|null $css): self
    {
        $new = clone $this;
        $new->css = $css;

        return $new;
    }

    /**
     * Returns a new instance that allows `data-*` attributes.
     *
     * Scripts of the page can act on these attributes, so list only the ones that are safe in untrusted content.
     *
     * @param string ...$names Full attribute names, such as `data-id`. They replace the ones allowed before; without
     * names, every `data-*` attribute is allowed.
     *
     * @throws InvalidArgumentException If a name does not start with `data-` or has characters other than ASCII
     * letters, digits, hyphens, periods and underscores.
     *
     * @return self New instance with the attributes.
     */
    public function withDataAttributes(string ...$names): self
    {
        $names = array_map(strtolower(...), $names);

        foreach ($names as $name) {
            if (preg_match('~\Adata-[a-z0-9_.-]+\z~', $name) !== 1) {
                throw new InvalidArgumentException(
                    Message::DATA_ATTRIBUTE_NAME_INVALID->getMessage($name),
                );
            }
        }

        $new = clone $this;
        $new->globalAttributes = array_fill_keys($names === [] ? ['data-*'] : $names, AttributeType::TEXT)
            + self::mergeRules(['data-*' => null], $this->globalAttributes);

        return $new;
    }

    /**
     * Returns a new instance that allows more elements.
     *
     * A standard element that was removed gets its standard attributes back. Any other name, such as a custom element,
     * starts with the global attributes only; add its own with {@see withAttributes()}. An element that is already
     * allowed keeps its attributes.
     *
     * @param string ...$names Element names.
     *
     * @throws InvalidArgumentException If a name is not valid, can never be allowed, or belongs to a feature with its
     * own method, such as {@see withForms()}.
     *
     * @return self New instance with the elements.
     */
    public function withElements(string ...$names): self
    {
        $new = clone $this;

        foreach (array_map(strtolower(...), $names) as $name) {
            $new->elements[$name] ??= self::standardAttributes($name);
        }

        return $new;
    }

    /**
     * Returns a new instance that allows forms and their controls.
     *
     * Adds `button`, `datalist`, `fieldset`, `form`, `input`, `label`, `legend`, `meter`, `optgroup`, `option`,
     * `output`, `progress`, `select` and `textarea`. Password, file and image inputs become text inputs, and
     * `formaction` and `form` attributes are removed. A form of untrusted content can ask the user for data and send it
     * anywhere, so limit the navigation hosts of the {@see Url} as well. A form without an accepted `action` submits to
     * the current page.
     *
     * @return self New instance with the form elements.
     */
    public function withForms(): self
    {
        $new = clone $this;
        $new->elements += Vocabulary::FORM_ELEMENTS;

        return $new;
    }

    /**
     * Returns a new instance that treats links to the given hosts as internal.
     *
     * Internal links are left out of {@see withLinkRel()} and {@see withLinkTarget()}, and so are links without a host.
     * A host matches itself only; `*.example.com` matches every subdomain of `example.com` but not `example.com`. A
     * link with a non-ASCII host is always external.
     *
     * @param string ...$hosts Hosts that replace the current ones; without hosts, every link with a host is external.
     *
     * @no-named-arguments
     *
     * @throws InvalidArgumentException If a host is not valid.
     *
     * @return self New instance with the internal hosts.
     */
    public function withHosts(string ...$hosts): self
    {
        $new = clone $this;
        $new->internalUrl = $hosts === [] ? null : self::urlForHosts($hosts);

        return $new;
    }

    /**
     * Returns a new instance that keeps IDs, anchor and image map names, and the attributes that refer to them.
     *
     * An ID of untrusted content can hide a global variable of the page or be the target of its scripts and links. Set
     * a prefix that the page does not use to prevent it. The prefix is also added to references and to `#fragment`
     * links, and a value that already has it stays unchanged. A repeated ID is removed. Names of form controls get no
     * prefix.
     *
     * @param string $prefix Prefix of IDs, or an empty string to keep them as written.
     *
     * @throws InvalidArgumentException If the prefix does not start with a letter or has characters other than ASCII
     * letters, digits, hyphens and underscores.
     *
     * @return self New instance that keeps IDs.
     */
    public function withIds(string $prefix = ''): self
    {
        if (preg_match('~\A(?:[a-zA-Z][a-zA-Z0-9_-]*)?\z~', $prefix) !== 1) {
            throw new InvalidArgumentException(
                Message::ID_PREFIX_INVALID->getMessage($prefix),
            );
        }

        $new = clone $this;
        $new->idPrefix = $prefix;

        return $new;
    }

    /**
     * Returns a new instance that allows `iframe` elements from the given hosts.
     *
     * Only `https` sources on the default port are kept, and a frame without an accepted source is removed. The hosts
     * are independent of the {@see Url} of the policy. No `sandbox` attribute is added; one in the content is kept.
     *
     * @param string ...$hosts Hosts that replace the current ones. A host matches itself only; `*.example.com` matches
     * every subdomain of `example.com` but not `example.com`.
     *
     * @no-named-arguments
     *
     * @throws InvalidArgumentException If no host is given or a host is not valid.
     *
     * @return self New instance with the frame hosts.
     */
    public function withIframes(string ...$hosts): self
    {
        if ($hosts === []) {
            throw new InvalidArgumentException(
                Message::FRAME_HOST_REQUIRED->getMessage(),
            );
        }

        $new = clone $this;
        $new->elements['iframe'] ??= Vocabulary::IFRAME_ATTRIBUTES;
        $new->frameUrl = self::urlForHosts($hosts);

        return $new;
    }

    /**
     * Returns a new instance that adds link types to external links.
     *
     * @param string ...$types Link types that replace the current ones, such as `nofollow` and `ugc`.
     *
     * @throws InvalidArgumentException If a link type is not valid, or is `opener`.
     *
     * @return self New instance with the link types.
     */
    public function withLinkRel(string ...$types): self
    {
        $new = clone $this;
        $new->linkRel = [];

        foreach (array_map(strtolower(...), $types) as $type) {
            if (preg_match('~\A(?!opener\z)[a-z][a-z0-9-]*\z~', $type) !== 1) {
                throw new InvalidArgumentException(
                    Message::LINK_TYPE_INVALID->getMessage($type),
                );
            }

            $new->linkRel[] = $type;
        }

        return $new;
    }

    /**
     * Returns a new instance that sets the target of external links.
     *
     * @param string|null $target `_blank`, `_self`, `_parent` or `_top`, or `null` to keep the target of each link. A
     * `_blank` link always gets the `noopener` link type.
     *
     * @throws InvalidArgumentException If the target is not one of these keywords.
     *
     * @return self New instance with the link target.
     */
    public function withLinkTarget(string|null $target): self
    {
        if (!in_array($target, [null, '_blank', '_parent', '_self', '_top'], true)) {
            throw new InvalidArgumentException(
                Message::LINK_TARGET_INVALID->getMessage($target),
            );
        }

        $new = clone $this;
        $new->linkTarget = $target;

        return $new;
    }

    /**
     * Returns a new instance with another limit of nested elements.
     *
     * @param int $maxDepth Number of nested elements in the output. Deeper elements are removed with their content. An
     * SVG icon counts as one element, whatever it holds.
     *
     * @throws InvalidArgumentException If the limit is lower than `1`.
     *
     * @return self New instance with the limit.
     */
    public function withMaxDepth(int $maxDepth): self
    {
        if ($maxDepth < 1) {
            throw new InvalidArgumentException(
                Message::MAX_DEPTH_INVALID->getMessage($maxDepth),
            );
        }

        $new = clone $this;
        $new->maxDepth = $maxDepth;

        return $new;
    }

    /**
     * Returns a new instance with another limit for the length of the markup.
     *
     * Longer markup is not parsed; the result is its source as escaped text. Text without tags has no limit.
     *
     * @param int $bytes Maximum length in bytes. Defaults to `1048576`, which needs up to 256 MB of memory if every
     * byte is used to exhaust the parser. Raise it if the content embeds large `data:` images.
     *
     * @throws InvalidArgumentException If the limit is lower than `1`.
     *
     * @return self New instance with the limit.
     */
    public function withMaxLength(int $bytes): self
    {
        if ($bytes < 1) {
            throw new InvalidArgumentException(
                Message::MAX_LENGTH_INVALID->getMessage($bytes),
            );
        }

        $new = clone $this;
        $new->maxLength = $bytes;

        return $new;
    }

    /**
     * Returns a new instance that allows the given elements only.
     *
     * Names are resolved as in {@see withElements()}. Elements of a feature stay only if they are listed and their
     * feature is already on.
     *
     * @param string ...$names Element names.
     *
     * @throws InvalidArgumentException If {@see withElements()} rejects a name.
     *
     * @return self New instance with the elements.
     */
    public function withOnlyElements(string ...$names): self
    {
        $new = $this->withElements(...$names);
        $new->elements = array_intersect_key($new->elements, array_flip(array_map(strtolower(...), $names)));

        return $new;
    }

    /**
     * Returns a new instance that removes attributes.
     *
     * @param string $element Name of an allowed element, or `*` for the global attributes. The attributes that an
     * element defines itself are not affected by `*`.
     * @param string ...$names Attribute names. The names `aria-*` and `data-*` stand for all attributes with that
     * prefix, also the ones that were allowed by their full name.
     *
     * @throws InvalidArgumentException If the element is not allowed.
     *
     * @return self New instance without the attributes.
     */
    public function withoutAttributes(string $element, string ...$names): self
    {
        return $this->withRules($element, array_fill_keys(array_map(strtolower(...), $names), null));
    }

    /**
     * Returns a new instance that removes elements.
     *
     * The content of a removed element stays, except for elements such as `iframe`, `select`, `style`, `svg` and
     * `textarea`, which are removed with their content.
     *
     * @param string ...$names Element names. Names that are not allowed are ignored.
     *
     * @return self New instance without the elements.
     */
    public function withoutElements(string ...$names): self
    {
        $new = clone $this;

        foreach (array_map(strtolower(...), $names) as $name) {
            unset($new->elements[$name]);
        }

        return $new;
    }

    /**
     * Returns a new instance that keeps `<style>` elements, with their CSS sanitized.
     *
     * `media` is the only attribute that they keep.
     *
     * @param string $scope Class or ID selector of the element that contains the output, such as `.user-content`. Leave
     * it empty only for {@see Purifier::purifyDocument()}; {@see Purifier::purify()} requires a scope, because the
     * rules would otherwise apply to the whole page.
     *
     * @throws InvalidArgumentException If the scope is not a single class or ID selector.
     *
     * @return self New instance that keeps style sheets.
     */
    public function withStyleBlocks(string $scope = ''): self
    {
        // The CSS sanitizer rejects an invalid scope.
        new Css()->stylesheet('', $scope);

        $new = clone $this;
        $new->elements['style'] ??= Vocabulary::STYLE_ATTRIBUTES;
        $new->styleScope = $scope;

        return $new;
    }

    /**
     * Returns a new instance that keeps static inline SVG icons.
     *
     * The `ui-awesome/svg-sanitizer` package rebuilds each icon with its shapes, their paint and its labels, and
     * decides alone which attributes stay: classes, IDs, links and inline styles are removed, whatever the policy
     * allows for other elements. An icon without `width` and `height` attributes needs a size from the page. An icon
     * that the package rejects is removed with its content, as every icon is by default.
     *
     * @return self New instance that keeps SVG icons.
     */
    public function withSvgIcons(): self
    {
        $new = clone $this;
        $new->elements['svg'] = [];

        return $new;
    }

    /**
     * Returns a new instance that checks links and resources with another URL sanitizer.
     *
     * URLs in CSS are checked by the {@see Url} of the {@see Css} sanitizer, and frame sources by the hosts of
     * {@see withIframes()}.
     *
     * @param Url $url URL sanitizer.
     *
     * @return self New instance with the URL sanitizer.
     */
    public function withUrl(Url $url): self
    {
        $new = clone $this;
        $new->url = $url;

        return $new;
    }

    /**
     * Returns attribute rules that take precedence over other ones.
     *
     * A rule for all names with a prefix also takes the place of the rules for single names with it.
     *
     * @phpstan-param array<string, AttributeRule|null> $rules
     * @phpstan-param array<string, AttributeRule|null> $others
     *
     * @phpstan-return array<string, AttributeRule|null>
     */
    private static function mergeRules(array $rules, array $others): array
    {
        foreach (['aria-', 'data-'] as $prefix) {
            if (array_key_exists("{$prefix}*", $rules)) {
                $others = array_filter(
                    $others,
                    static fn(string $name): bool => !str_starts_with($name, $prefix),
                    ARRAY_FILTER_USE_KEY,
                );
            }
        }

        return $rules + $others;
    }

    /**
     * Returns the initial attributes of an element that is allowed by name.
     *
     * @throws InvalidArgumentException If the name is not valid or not available.
     *
     * @phpstan-return array<string, AttributeRule>
     */
    private static function standardAttributes(string $name): array
    {
        if (
            preg_match('~\A[a-z][a-z0-9_.-]*\z~', $name) !== 1
            || in_array($name, ['body', 'html', ...Vocabulary::DROPPED], true)
            || isset(Vocabulary::FORM_ELEMENTS[$name])
        ) {
            throw new InvalidArgumentException(
                Message::ELEMENT_NOT_ALLOWABLE->getMessage($name),
            );
        }

        return Vocabulary::ELEMENTS[$name] ?? [];
    }

    /**
     * Returns a sanitizer that accepts `https` URLs on the given hosts.
     *
     * @throws InvalidArgumentException If a host is not valid.
     *
     * @phpstan-param list<string> $hosts
     */
    private static function urlForHosts(array $hosts): Url
    {
        return new Url()
            // Gives protocol-relative URLs their scheme.
            ->withBase('https://localhost/')
            ->withNavigationSchemes(['https'])
            ->withResourceSchemes(['https'])
            ->withRelativeUrls(false)
            ->withAllowedHosts($hosts);
    }

    /**
     * Returns a new instance with attribute rules added to an element or to the global attributes.
     *
     * @throws InvalidArgumentException If the element is not allowed, or is an SVG icon.
     *
     * @phpstan-param array<string, AttributeRule|null> $rules
     */
    private function withRules(string $element, array $rules): self
    {
        $element = strtolower($element);
        $new = clone $this;

        if ($element === '*') {
            $new->globalAttributes = self::mergeRules($rules, $this->globalAttributes);
        } elseif ($element === 'svg') {
            throw new InvalidArgumentException(
                Message::SVG_ATTRIBUTES_NOT_CONFIGURABLE->getMessage(),
            );
        } elseif (isset($this->elements[$element])) {
            $new->elements[$element] = self::mergeRules($rules, $this->elements[$element]);
        } else {
            throw new InvalidArgumentException(
                Message::ELEMENT_NOT_ALLOWED->getMessage($element),
            );
        }

        return $new;
    }
}
