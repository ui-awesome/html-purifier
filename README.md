<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <img src="https://raw.githubusercontent.com/ui-awesome/.github/refs/heads/main/logo/ui_awesome.png" alt="UI Awesome" width="25%">
    </picture>
    <h1 align="center">HTML Purifier</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/ui-awesome/html-purifier/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/html-purifier/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/ui-awesome/html-purifier" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/ui-awesome/html-purifier.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/ui-awesome/html-purifier/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fui-awesome%2Fhtml-purifier%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/ui-awesome/html-purifier/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/html-purifier/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>HTML5 purifier for PHP</strong><br>
    <em>Rebuild untrusted HTML from an allowlist policy with a standard HTML5 parser.</em>
</p>

## Features

<picture>
    <source media="(min-width: 768px)" srcset="https://raw.githubusercontent.com/ui-awesome/html-purifier/main/docs/svgs/features.svg">
    <img src="https://raw.githubusercontent.com/ui-awesome/html-purifier/main/docs/svgs/features-mobile.svg" alt="Feature Overview" style="width: 100%;">
</picture>

## Quick start

### Installation

```bash
composer require ui-awesome/html-purifier:^0.2
```

The package requires PHP `8.4` or later with the `dom` extension. Its only runtime dependency is
`ui-awesome/svg-sanitizer`, used for SVG icons.

### Usage

An application stores comments that its users write in a rich text editor and renders them inside its own pages. This
one carries event handlers, a script, a `javascript:` link and a style that would cover the page.

```php
use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$comment = <<<HTML
<h2 onclick="track()">Trip report</h2>
<p style="color: #c00; position: fixed">Photos from the <a href="https://example.org/harbor" target="_blank">harbor</a>.</p>
<figure><img src="/uploads/harbor.jpg" alt="Harbor at dawn" onerror="steal()"><figcaption>Dawn</figcaption></figure>
<script>steal()</script>
<a href="javascript:steal()">More</a>
HTML;

// One instance serves every request: the purifier is immutable and keeps no state between calls.
$purifier = new Purifier();

$html = $purifier->purify($comment);

// Store and render $html, never $comment.
echo $html;
// <h2>Trip report</h2>
// <p style="color: #c00">Photos from the <a href="https://example.org/harbor" target="_blank" rel="noopener">harbor</a>.</p>
// <figure><img src="/uploads/harbor.jpg" alt="Harbor at dawn"><figcaption>Dawn</figcaption></figure>
//
// <a>More</a>
```

The same call covers the other outcomes:

```php
// HTML5 elements are part of the default policy.
$purifier->purify('<article><video controls poster="p.jpg"><source src="a.mp4" type="video/mp4"></video></article>');
// <article><video controls="" poster="p.jpg"><source src="a.mp4" type="video/mp4"></video></article>

// An element that is not allowed is unwrapped: its content stays.
$purifier->purify('<font color="red">old</font> <my-widget>text</my-widget>');
// old text

// Scripts, frames, MathML and similar elements are removed with their content. So is SVG, unless the policy keeps icons.
$purifier->purify('<svg><a xlink:href="javascript:x()">x</a></svg><iframe src="https://example.com/"></iframe>kept');
// kept

// With `withSvgIcons()`, a static icon is rebuilt: its shapes stay, its class, handler and script are removed.
new Purifier(new Policy()->withSvgIcons())->purify(
    '<svg class="size-6" viewBox="0 0 24 24" onload="track()"><path d="M3 3h18v18H3z"/><script>track()</script></svg>',
);
// <svg viewBox="0 0 24 24"><path d="M3 3h18v18H3z"></path></svg>

// Text is escaped by the DOM serializer and written as UTF-8.
$purifier->purify('5 < 6 &amp; caf&eacute;');
// 5 &lt; 6 &amp; café

// Purified markup is stable: a second pass returns the same bytes.
$purifier->purify($html) === $html; // true
```

`Purifier::purify()` takes the content of an element and returns the content of an element. `Purifier::purifyDocument()`
takes a whole document and returns one, with its `<!DOCTYPE html>`, character set, title and body.

### Policy

A `Policy` names what survives. Every method returns a modified copy, so a policy can be shared.

```php
use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;

$policy = (new Policy())
    ->withIds('user-')
    ->withIframes('www.youtube-nocookie.com')
    ->withHosts('example.com', '*.example.com')
    ->withLinkRel('nofollow', 'ugc');

echo (new Purifier($policy))->purify(
    '<h2 id="intro">Intro</h2><a href="#intro">top</a> <a href="https://example.com/a">in</a> '
    . '<a href="https://other.example/">out</a>'
    . '<iframe src="https://www.youtube-nocookie.com/embed/abc" width="560" height="315"></iframe>'
    . '<iframe src="https://evil.example/"></iframe>',
);
// <h2 id="user-intro">Intro</h2><a href="#user-intro">top</a> <a href="https://example.com/a">in</a> <a href="https://other.example/" rel="nofollow ugc">out</a><iframe src="https://www.youtube-nocookie.com/embed/abc" width="560" height="315"></iframe>
```

## What survives

The default policy accepts rich text. Everything else is off until its method is called.

| Content            | Default policy                                                                                                                    | Method that changes it                                          |
| ------------------ | --------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------- |
| Sections and text  | `article`, `section`, `nav`, `header`, `footer`, headings, paragraphs, lists, quotes, `pre`, `code`, `mark`, `time` and the rest. | `withElements()`, `withOnlyElements()`, `withoutElements()`     |
| Media              | `img` with `srcset`, `picture`, `audio`, `video` without `autoplay`, `source`, `track`, `figure`, `map` and `area`.               | The same methods                                                |
| Tables             | The whole table model, with `colspan`, `rowspan`, `scope`, `headers` and sizes for email markup.                                  | The same methods                                                |
| Attributes         | `class`, `dir`, `hidden`, `lang`, `role`, `title`, `translate`, `aria-*` and the attributes of each element.                      | `withAttributes()`, `withoutAttributes()`, `withClasses()`      |
| Links              | `http`, `https`, `mailto`, `tel` and `sms`, and relative URLs. `target="_blank"` gains `rel="noopener"`.                          | `withUrl()`, `withHosts()`, `withLinkRel()`, `withLinkTarget()` |
| Resources          | `http`, `https` and relative URLs. `data:` images are off.                                                                        | `withUrl()`                                                     |
| `style` attributes | Sanitized against a list of properties. `url()`, `!important`, custom properties and `position` are off.                          | `withCss()`                                                     |
| `<style>` elements | Removed.                                                                                                                          | `withStyleBlocks()`                                             |
| IDs and names      | Removed, with the attributes that refer to them.                                                                                  | `withIds()`                                                     |
| `data-*`           | Removed.                                                                                                                          | `withDataAttributes()`                                          |
| Forms              | Unwrapped; `select` and `textarea` are removed with their content.                                                                | `withForms()`                                                   |
| Frames             | Removed.                                                                                                                          | `withIframes()`                                                 |
| SVG icons          | Removed.                                                                                                                          | `withSvgIcons()`                                                |

Some content can never be enabled: `script`, `noscript`, `template`, `object`, `embed`, `base`, `meta`, `link`, SVG
other than static icons, MathML, event handler attributes, `srcdoc`, comments, and the `javascript`, `vbscript` and
`data` schemes outside `data:` images.

The purifier applies the HTML Standard through the parser, so it repairs markup the way a browser does. Text such as
`a<b` starts a tag in HTML and is read as one; write `a &lt; b` or `a < b`.

## Legacy markup

The package targets HTML5. It reads HTML 4 and XHTML input, because the parser accepts whatever a browser accepts, and
makes it safe like any other input. It does not preserve that markup:

- Presentational elements such as `font`, `center`, `big`, `strike`, `tt` and `acronym` are unwrapped: their text stays
  and their formatting is lost.
- Presentational attributes such as `align`, `bgcolor`, `border`, `cellpadding` and `valign` are removed.
- Nothing is converted to CSS, and the output is always HTML5 syntax (`<br>`, not `<br />`). XHTML output is not
  available.

Support for legacy markup is out of scope and will not be added. An application that has to keep such content can allow
each element and attribute itself with `Policy::withElements()` and `Policy::withAttributes()`.

## Security model

- The input is parsed by `Dom\HTMLDocument`, the HTML5 parser of PHP, and nothing from that tree is moved to the output.
  Allowed elements, validated attributes and text are created again in a new document.
- The output is parsed and rebuilt until it stops changing, so the markup a browser reads is the markup that was
  checked.
- Markup longer than 1 MiB, or built to exhaust the parser, is not parsed and is returned as escaped text. The limit is
  set with `Policy::withMaxLength()`.
- URLs are read the way browsers read them: whitespace, control characters, backslashes and letter case cannot hide a
  scheme or a host.
- CSS is tokenized and written again from its tokens. No input text is copied to the output.

Any `class` name is kept by default, so the content can use the classes of the page; on a page with utility classes,
limit them with `Policy::withClasses()`.

Purified markup belongs in the content of an element of an HTML page. Purify again after any change made by code that
handles untrusted data, and do not place the result inside an attribute, a script or a style sheet.

## Benchmark

[![Tally](https://img.shields.io/github/actions/workflow/status/ui-awesome/html-purifier/benchmark.yml?style=for-the-badge&label=Tally&logo=github)](https://github.com/ui-awesome/html-purifier/actions/workflows/benchmark.yml)
[![PHPBench](https://img.shields.io/github/actions/workflow/status/ui-awesome/html-purifier/benchmark.yml?style=for-the-badge&label=PHPBench&logo=github)](https://github.com/ui-awesome/html-purifier/actions/workflows/benchmark.yml)

Version `0.2.0` against `0.1.0`, on the same inputs. Both ran on one Ryzen 5 5600X with PHP `8.6.0`, OPcache enabled and
JIT disabled. Time is the PHPBench mode of ten iterations; instructions are counted by Tally under Valgrind and do not
depend on the load of the machine.

| Workload                                    | `0.1.0` (µs) | `0.2.0` (µs) |  Time | Instructions |
| ------------------------------------------- | -----------: | -----------: | ----: | -----------: |
| Article of 38 KiB                           |        5,692 |        5,745 | +0.9% |        +0.0% |
| Whole document with a style sheet, 2.5 KiB  |          975 |          961 | -1.5% |        +0.0% |
| Comment of 398 bytes                        |           88 |           87 | -0.5% |        +0.0% |
| 60 short fragments of a page of widgets     |          549 |          545 | -0.8% |        +0.0% |
| 120 paragraphs with links and images        |        4,925 |        4,865 | -1.2% |        -0.0% |
| 120 paragraphs with different inline styles |        4,486 |        4,529 | +1.0% |        -0.1% |
| Editor export of 16 KiB, mostly discarded   |        2,070 |        2,045 | -1.2% |        +0.0% |
| Comment with unsafe content, two passes     |          195 |          193 | -1.5% |        +0.0% |

Each row is one purified input, or one batch of fragments, with the same output in both versions. `0.2.0` renames the
namespace and changes nothing else in the code, so the instruction counts stay the same and the time differences are
noise. See the [methodology and results](https://github.com/ui-awesome/html-purifier/blob/main/docs/benchmark.md) for
all 13 cases and what the numbers do not show.

## Documentation

Practical guides for purifying untrusted HTML and for the package's development checks.

- 📚 [Installation guide](https://github.com/ui-awesome/html-purifier/blob/main/docs/installation.md)
- ⚙️ [Configuration guide](https://github.com/ui-awesome/html-purifier/blob/main/docs/configuration.md)
- 💡 [Usage examples](https://github.com/ui-awesome/html-purifier/blob/main/docs/examples.md)
- 🧪 [Testing guide](https://github.com/ui-awesome/html-purifier/blob/main/docs/testing.md)
- 📊 [Benchmark](https://github.com/ui-awesome/html-purifier/blob/main/docs/benchmark.md)
- 🔄 [Upgrade guide](UPGRADE.md)

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.4-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.4/en.php)
[![Latest Stable Version](https://img.shields.io/packagist/v/ui-awesome/html-purifier.svg?style=for-the-badge&logo=packagist&logoColor=white&label=Stable)](https://packagist.org/packages/ui-awesome/html-purifier)
[![Total Downloads](https://img.shields.io/packagist/dt/ui-awesome/html-purifier.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/ui-awesome/html-purifier)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/ui-awesome/html-purifier/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/ui-awesome/html-purifier/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/ui-awesome/html-purifier/actions/workflows/quality.yml)
[![StyleCI](https://img.shields.io/badge/dynamic/xml?url=https%3A%2F%2Fgithub.styleci.io%2Frepos%2F1494018496%2Fshield%3Fbranch%3Dmain&query=%2F%2F*%5Blocal-name%28%29%3D%27text%27%5D%5B2%5D&label=StyleCI&style=for-the-badge&logo=github&logoColor=white&color=4F5D95)](https://github.styleci.io/repos/1494018496?branch=main)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/ui-awesome/html-purifier/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/ui-awesome/html-purifier)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/ui-awesome/html-purifier/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/ui-awesome/html-purifier/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)

## Credits

Inspired by [`ezyang/htmlpurifier`](https://github.com/ezyang/htmlpurifier) by Edward Z. Yang.

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)
