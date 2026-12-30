# Configuration

The package has no configuration files. Three immutable objects describe what survives, and every `with*()` method
returns a modified copy.

- `Policy` names the elements and attributes that are kept and switches the optional features on.
- `Url` decides which links and resources are accepted. A policy receives it through `Policy::withUrl()`.
- `Css` decides which declarations of a `style` attribute or a `<style>` element are accepted. A policy receives it
  through `Policy::withCss()`.

Invalid configuration throws `InvalidArgumentException` when the method is called, never while markup is purified.

## Policy

| Method                                          | Effect                                                                                                       |
| ----------------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| `withElements(string ...$names)`                | Allows more elements, including custom elements such as `my-widget`.                                         |
| `withOnlyElements(string ...$names)`            | Allows the given elements only.                                                                              |
| `withoutElements(string ...$names)`             | Removes elements. Their content stays, except for `iframe`, `select`, `style` and `textarea`.                |
| `withAttributes(string $element, array $rules)` | Allows attributes on an element, or on every element with `*`, each with an `AttributeType` or keyword list. |
| `withoutAttributes(string $element, ...$names)` | Removes attributes from an element, or global attributes with `*`.                                           |
| `withDataAttributes(string ...$names)`          | Allows the listed `data-*` attributes, or all of them without names.                                         |
| `withClasses(string ...$names)`                 | Limits `class` to the listed names; a name ending in `*` allows a prefix. Without names, any class.          |
| `withIds(string $prefix = '')`                  | Keeps IDs, anchor names and the attributes that refer to them, with a prefix.                                |
| `withForms()`                                   | Allows forms and their controls.                                                                             |
| `withIframes(string ...$hosts)`                 | Allows `iframe` elements whose `https` source is on one of the hosts.                                        |
| `withSvgIcons()`                                | Keeps static inline SVG icons, rebuilt by `ui-awesome/svg-sanitizer`.                                        |
| `withStyleBlocks(string $scope = '')`           | Keeps `<style>` elements, sanitized and scoped to a class or ID selector.                                    |
| `withHosts(string ...$hosts)`                   | Treats links to the hosts as internal.                                                                       |
| `withLinkRel(string ...$types)`                 | Adds link types such as `nofollow` to external links.                                                        |
| `withLinkTarget(string\|null $target)`          | Sets the target of external links.                                                                           |
| `withMaxDepth(int $maxDepth)`                   | Limits nested elements. The default is `128`.                                                                |
| `withMaxLength(int $bytes)`                     | Limits the length of the markup. The default is `1048576` bytes.                                             |
| `withUrl(Url $url)`                             | Checks links and resources with another `Url`.                                                               |
| `withCss(Css\|null $css)`                       | Sanitizes CSS with another `Css`, or removes all CSS with `null`.                                            |

Elements and attributes that can run code or change the page around the content are rejected by these methods: `script`,
`noscript`, `template`, `object`, `embed`, `base`, `meta`, `link`, `svg`, `math`, attributes whose name starts with
`on`, `srcdoc`, `is` and names with a colon. Attributes that carry a URL, an ID or link types only accept their own
type, so `href` cannot be declared as plain text.

### Attribute types

`AttributeType` names the grammar of a value. A value that does not match removes the attribute.

| Type                                   | Accepted value                                                           |
| -------------------------------------- | ------------------------------------------------------------------------ |
| `TEXT`                                 | Any text.                                                                |
| `TOKENS`                               | Space-separated tokens.                                                  |
| `CLASSES`                              | Class names, limited to the ones of `withClasses()`.                     |
| `BOOLEAN`                              | Presence; written with an empty value.                                   |
| `INTEGER`, `NON_NEGATIVE_INTEGER`      | Integers within 32 bits.                                                 |
| `NUMBER`                               | A floating-point number.                                                 |
| `LENGTH`                               | Pixels from `0` to `65535`, or a percentage up to `100%`, with decimals. |
| `NAVIGATION`                           | A URL the user can go to, checked by `Url` as `UrlKind::NAVIGATION`.     |
| `RESOURCE`                             | A URL the page loads, checked by `Url` as `UrlKind::RESOURCE`.           |
| `SOURCE_SET`                           | The candidates of a `srcset`, each checked as a resource.                |
| `ID`, `ID_REFERENCES`, `MAP_REFERENCE` | IDs and references, with the prefix of `withIds()`.                      |
| `LANGUAGE`, `DATE_TIME`, `MEDIA`       | Language tags, dates and durations, media queries.                       |
| `COORDINATES`, `SPAN`, `ROW_SPAN`      | Image map coordinates and table spans.                                   |
| `LINK_TYPES`, `CONTROL_NAME`           | `rel` values and names of form controls.                                 |
| A list of strings                      | One of the keywords, compared as written and in lowercase.               |

A keyword list is compared with the value as written and with its lowercase form, and the keyword that matches is
written. Lowercase keywords therefore accept any letter case, while `['Right']` accepts `Right` only.

```php
use uiawesome\html\purifier\AttributeType;
use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$policy = (new Policy())
    ->withAttributes(
        '*',
        [
            'itemscope' => AttributeType::BOOLEAN,
            'itemprop' => AttributeType::TOKENS,
            'itemtype' => AttributeType::NAVIGATION,
        ],
    )
    ->withAttributes('td', ['align' => ['left', 'center', 'right']]);

echo (new Purifier($policy))->purify(
    '<div itemscope itemtype="https://schema.org/Person"><span itemprop="name">Ada</span></div>'
    . '<table><tr><td align="CENTER">x</td></tr></table>',
);
// <div itemscope="" itemtype="https://schema.org/Person"><span itemprop="name">Ada</span></div><table><tbody><tr><td align="center">x</td></tr></tbody></table>
```

### Class names

Any class name is kept by default, which lets rich text editors and syntax highlighters style the content. It also lets
the content use every class of the page: on a page with utility classes, `class="fixed inset-0 z-50"` on a link covers
the page. Limit the names when the page has such classes.

```php
use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$purifier = new Purifier((new Policy())->withClasses('language-*', 'note'));

echo $purifier->purify(
    '<pre><code class="language-php fixed inset-0">echo 1;</code></pre><p class="note z-50">n</p><p class="fixed">f</p>',
);
// <pre><code class="language-php">echo 1;</code></pre><p class="note">n</p><p>f</p>
```

### Limits

Markup longer than `withMaxLength()` and markup built to exhaust the HTML parser are not parsed. The result is the
source as escaped text, so nothing is lost silently and nothing is executed. With the default limit of 1 MiB, a call
needs up to about 256 MB of memory and a few seconds for markup written to be as expensive as possible; ordinary content
needs a fraction of that. Text without tags has no limit. An element keeps at most 100 attributes.

### IDs

IDs are removed by default, because an ID of untrusted content can hide a global variable of the page or become the
target of its scripts. `withIds('user-')` keeps them with a prefix the page does not use. The prefix is added to `id`,
to anchor and image map names, to every reference (`for`, `headers`, `aria-labelledby`, `usemap` and similar) and to
`#fragment` links. A repeated ID is removed.

Names of form controls get no prefix, because they are the keys of the submitted data. A control whose name would
replace a member of its form for the scripts of the page, such as `submit`, `action` or `parentNode`, loses the name.

### SVG icons

`withSvgIcons()` keeps inline `<svg>` elements that are static icons, through the
[`ui-awesome/svg-sanitizer`](https://github.com/ui-awesome/svg-sanitizer) package, which is installed with this one.

Every icon is handed to that package, which rebuilds it from its own allowlist: shapes, groups, `title` and `desc`
labels, the viewport, sizes, fill and stroke. Scripts, styles, links, images, IDs, classes and event handlers are
removed, and an icon that the package rejects is removed with its content. The attributes of an icon are decided by that
package alone, so `withAttributes('svg', ...)` and `withoutAttributes('svg', ...)` throw `InvalidArgumentException`.

- Classes are removed, so an icon that takes its size from a class such as `size-6` needs `width` and `height`
  attributes, or a rule of the page for the element around it.
- An icon must be well-formed XML once the HTML parser has read it. Attributes such as `@click` or `:class` and
  undeclared prefixes such as `inkscape:label` make the package reject the whole icon.
- An icon can draw outside its box with a `transform` or a large size. Give the container `contain: paint` when the
  content must not cover the page.

### Style sheets

`withStyleBlocks('.user-content')` keeps `<style>` elements. Every selector is prefixed with the scope, so the rules
apply only inside the element that carries that class, and `html`, `body` and `:root` become the scope itself.
`Purifier::purify()` throws `LogicException` when style sheets are on without a scope; only `Purifier::purifyDocument()`
accepts an empty scope.

## Url

| Method                                                     | Default                                 |
| ---------------------------------------------------------- | --------------------------------------- |
| `withNavigationSchemes(array $schemes)`                    | `http`, `https`, `mailto`, `tel`, `sms` |
| `withResourceSchemes(array $schemes)`                      | `http`, `https`                         |
| `withRelativeUrls(bool $allow)`                            | `true`                                  |
| `withBase(string\|null $base)`                             | `null`: relative URLs stay relative     |
| `withAllowedHosts(array $hosts, UrlKind\|null $kind)`      | No restriction                          |
| `withBlockedHosts(array $hosts, UrlKind\|null $kind)`      | No host blocked                         |
| `withDataImages(bool $allow = true, int $maxLength = ...)` | Off                                     |
| `withMaxLength(int $maxLength)`                            | `8192` bytes                            |

- Scheme lists replace the current list. Spread the default constant to extend it:
  `[...Url::DEFAULT_NAVIGATION_SCHEMES, 'tg', 'sip']`. Scheme names may contain digits, `+`, `-` and `.`.
- The `javascript`, `vbscript`, `data`, `blob`, `about` and browser-internal schemes are rejected by both methods.
- A host entry matches itself only. `*.example.com` matches every subdomain but not `example.com`. Matching ignores
  letter case and the port. Pass `UrlKind::RESOURCE` or `UrlKind::NAVIGATION` to limit a rule to one kind.
- Host names are not converted between Unicode and Punycode. A blocklist needs both forms of an international name, and
  an international host never matches an allowlist.
- `data:` images accept `png`, `gif`, `jpeg`, `webp` and `avif` in base64, checked against the signature of the type.
  SVG is never accepted.
- User information (`user:password@`) is removed from accepted URLs.

`Url::sanitize()` returns the normalized URL, or `null` when it is rejected. `Url::host()` returns the host a browser
would connect to.

## Css

| Method                                     | Default                                         |
| ------------------------------------------ | ----------------------------------------------- |
| `withAddedProperties(array $properties)`   | `Css::DEFAULT_PROPERTIES`                       |
| `withProperties(array $properties)`        | Replaces the list                               |
| `withoutProperties(array $properties)`     | Removes properties                              |
| `withUrls(bool $allow = true)`             | Off: declarations with `url()` are removed      |
| `withImportant(bool $allow = true)`        | Off: the flag is removed, the declaration stays |
| `withCustomProperties(bool $allow = true)` | Off: `--name` and `var()` are removed           |

The default properties cover text, color, box model, borders, tables, lists, flexbox, grid, multiple columns, transforms
and transitions. Properties that take content out of its container are off until they are added: `position`, `top`,
`right`, `bottom`, `left`, `inset`, `z-index`, `animation`, `filter`, `backdrop-filter`, `clip-path`, `mask`,
`pointer-events`, `user-select` and `resize`. Vendor-prefixed properties are always rejected.

URLs in CSS are checked by the `Url` given to the `Css` constructor, as resources.

The default properties can still draw outside the box of the content, for example with `transform` or a negative margin.
Give the container `contain: paint` when the content must not cover the page; `overflow: hidden` alone does not stop an
element that the page's own classes position outside the container.

Style sheets keep style rules and `@media` rules. Every other at-rule is removed.

[Back to documentation](../README.md#documentation)
