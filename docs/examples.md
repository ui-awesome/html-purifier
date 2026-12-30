# Usage examples

This document shows practical, framework-agnostic examples of how to use `Purifier`, `Policy`, `Url` and `Css`.

Always store or render the returned string; never the original input.

## Restrict comments to a few elements

`withOnlyElements()` replaces the default vocabulary. Elements that are not listed are unwrapped: their content stays.
The exceptions are `iframe`, `select`, `style` and `textarea`, which are removed with their content, and elements
without content such as `img`, which disappear.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$purifier = new Purifier((new Policy())->withOnlyElements('p', 'b', 'i', 'a', 'br'));

echo $purifier->purify('<h1>Title</h1><p>Some <b>bold</b> <u>text</u><img src="a.png"></p>');
// Title<p>Some <b>bold</b> text</p>
```

## Allow more link schemes and restrict image hosts

The `Url` of a policy decides which links and resources are accepted. Host rules can apply to one kind of URL.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;
use uiawesome\html\purifier\Url;
use uiawesome\html\purifier\UrlKind;

$url = (new Url())
    ->withNavigationSchemes([...Url::DEFAULT_NAVIGATION_SCHEMES, 'tg', 'sip'])
    ->withAllowedHosts(['cdn.example.com'], UrlKind::RESOURCE)
    ->withDataImages();

$purifier = new Purifier((new Policy())->withUrl($url));

echo $purifier->purify(
    '<a href="tg://resolve?domain=user">tg</a><a href="viber://add?number=1">v</a>'
    . '<img src="https://cdn.example.com/a.png" alt=""><img src="https://tracker.example/p.gif" alt="">'
    . '<img alt="dot" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">',
);
// <a href="tg://resolve?domain=user">tg</a><a>v</a><img src="https://cdn.example.com/a.png" alt=""><img alt=""><img alt="dot" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">
```

## Check a single URL

`Url` works on its own, for example to validate a profile link.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\Url;
use uiawesome\html\purifier\UrlKind;

$url = new Url();

// A tab inside the scheme does not hide it from a browser, so it does not hide it here.
var_dump($url->sanitize(" jav\tascript:alert(1)"));
// NULL

// The scheme and host are written in lowercase, user information and the default port are removed.
echo $url->sanitize('HTTPS://user:pw@Example.COM:443/a b?q="x"'), "\n";
// https://example.com/a%20b?q=%22x%22

// Browsers read a backslash as a slash, so the host is the one before it.
echo $url->host('https:\\\\evil.example\\@good.example/'), "\n";
// evil.example

// A base URL makes relative references absolute.
echo $url->withBase('https://example.com/blog/post?id=1')->sanitize('../img/a.png', UrlKind::RESOURCE), "\n";
// https://example.com/img/a.png
```

## Control inline styles

`Css` sanitizes the declarations of a `style` attribute. Unknown properties, values that do not parse and declarations
that load a resource are removed.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\Css;
use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;
use uiawesome\html\purifier\Url;
use uiawesome\html\purifier\UrlKind;

$css = new Css();

echo $css->declarations(
    'color: RGB(255, 0, 0); width: 50%; position: fixed; background: url(https://x.example/a.png); '
    . 'float: nope !important; display: flex',
), "\n";
// color: rgb(255, 0, 0); width: 50%; display: flex

// Positioning, the important flag and custom properties are opt-in.
echo $css
    ->withAddedProperties(['position', 'top'])
    ->withImportant()
    ->withCustomProperties()
    ->declarations('position: sticky; top: 0 !important; --gap: 4px; margin: var(--gap, 8px)'), "\n";
// position: sticky; top: 0 !important; --gap: 4px; margin: var(--gap, 8px)

// URLs in CSS are checked by the Url given to the constructor.
$cdn = (new Css((new Url())->withAllowedHosts(['cdn.example.com'], UrlKind::RESOURCE)))->withUrls();

echo $cdn->declarations(
    'background-image: url(https://cdn.example.com/bg.png); list-style-image: url(https://evil.example/x.png)',
), "\n";
// background-image: url("https://cdn.example.com/bg.png")

// Passing null removes every style attribute.
echo (new Purifier((new Policy())->withCss(null)))->purify('<p style="color: red">x</p>'), "\n";
// <p>x</p>
```

## Keep scoped style sheets

Every selector is prefixed with the scope, and at-rules other than `@media` are removed. Render the result inside an
element that carries the scope class.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$purifier = new Purifier((new Policy())->withStyleBlocks('.user-content'));

$html = $purifier->purify(
    '<style>body { margin: 0 } p > a[href^="https"] { color: red } @import "x.css"; '
    . '@media print { h1 { display: none } }</style><p>x</p>',
);

echo '<div class="user-content">' . $html . '</div>';
```

The style sheet in `$html` is:

```css
.user-content { margin: 0 }
.user-content p > a[href^="https"] { color: red }
@media print {
.user-content h1 { display: none }
}
```

## Allow forms

Password, file and image inputs become text inputs, and attributes that redirect the submission are removed. Limit the
navigation hosts of the `Url` as well when forms must only post to the application.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$purifier = new Purifier((new Policy())->withForms());

echo $purifier->purify(
    '<form action="/subscribe" method="post" onsubmit="x()"><label>Email <input type="email" name="email" required>'
    . '</label><input type="password" name="p"><button type="submit" formaction="https://evil.example/">Join</button>'
    . '</form>',
);
// <form action="/subscribe" method="post"><label>Email <input type="email" name="email" required=""></label><input name="p"><button type="submit">Join</button></form>
```

## Allow a custom element and data attributes

A custom element starts with the global attributes only. Scripts of the page can act on `data-*` attributes, so list the
ones that are safe in untrusted content.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\AttributeType;
use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$policy = (new Policy())
    ->withElements('oembed')
    ->withAttributes('oembed', ['url' => AttributeType::NAVIGATION])
    ->withDataAttributes('data-id');

echo (new Purifier($policy))->purify(
    '<figure class="media" data-id="7" data-toggle="modal"><oembed url="https://www.youtube.com/watch?v=abc"></oembed>'
    . '</figure><oembed url="javascript:x()"></oembed>',
);
// <figure class="media" data-id="7"><oembed url="https://www.youtube.com/watch?v=abc"></oembed></figure><oembed></oembed>
```

## Keep inline SVG icons

`withSvgIcons()` hands each icon to the `ui-awesome/svg-sanitizer` package, which rebuilds it from its own allowlist;
its class, its handler and its script are removed, and an icon with nothing left stays as an empty element.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$purifier = new Purifier((new Policy())->withSvgIcons());

echo $purifier->purify(
    '<p><svg class="size-6" viewBox="0 0 24 24" width="24" height="24" onload="track()"><title>Save</title>'
    . '<path fill="currentColor" d="M3 3h18v18H3z"/><script>track()</script></svg> Save</p>'
    . '<svg><image href="https://example.com/p.png"/></svg>',
);
// <p><svg viewBox="0 0 24 24" width="24" height="24"><title>Save</title><path fill="currentColor" d="M3 3h18v18H3z"></path></svg> Save</p><svg></svg>
```

## Purify a whole document

`purifyDocument()` returns a complete document. It writes its own doctype and character set, keeps the title, and drops
every other element of the head except style sheets when they are enabled. The scope may be empty here, because the
style sheet has the document to itself.

```php
<?php

declare(strict_types=1);

use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$purifier = new Purifier((new Policy())->withStyleBlocks());

echo $purifier->purifyDocument(
    '<html lang="en"><head><title>Newsletter</title>'
    . '<meta http-equiv="refresh" content="0;url=https://evil.example/">'
    . '<style>body { font-family: sans-serif }</style></head>'
    . '<body style="margin: 0" onload="x()"><p class="cta">Hello</p></body></html>',
);
// <!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Newsletter</title><style>body { font-family: sans-serif }</style></head><body style="margin: 0"><p class="cta">Hello</p></body></html>
```

[Back to documentation](../README.md#documentation)
