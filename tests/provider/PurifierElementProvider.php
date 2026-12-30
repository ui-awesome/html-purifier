<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\PurifierElementTest;

/**
 * Data provider for {@see PurifierElementTest} test cases.
 */
final class PurifierElementProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function dropped(): array
    {
        return [
            'applet' => [
                'a<applet code="x"><p>b</p></applet>c',
                'ac',
            ],
            'base' => [
                'a<base href="https://evil.example/">b',
                'ab',
            ],
            'embed' => [
                'a<embed src="x.swf">b',
                'ab',
            ],
            'frame outside a frameset' => [
                'a<frame src="x">b',
                'ab',
            ],
            'frameset before the content' => [
                '<frameset onload="x()"><frame src="x"></frameset>a',
                'a',
            ],
            'iframe' => [
                'a<iframe src="https://evil.example/">b</iframe>c',
                'ac',
            ],
            'link' => [
                'a<link rel="stylesheet" href="x.css">b',
                'ab',
            ],
            'math' => [
                'a<math><mi>b</mi></math>c',
                'ac',
            ],
            'meta' => [
                'a<meta http-equiv="refresh" content="0;url=x">b',
                'ab',
            ],
            'noembed' => [
                'a<noembed><b>b</b></noembed>c',
                'ac',
            ],
            'noframes' => [
                'a<noframes><b>b</b></noframes>c',
                'ac',
            ],
            'noscript' => [
                'a<noscript><b>b</b></noscript>c',
                'ac',
            ],
            'object' => [
                'a<object data="x"><b>b</b></object>c',
                'ac',
            ],
            'plaintext' => [
                'a<plaintext><b>b</b></plaintext>c',
                'a',
            ],
            'script' => [
                'a<script>b</script>c',
                'ac',
            ],
            'select' => [
                'a<select><option>b</option></select>c',
                'ac',
            ],
            'style' => [
                'a<style>p { color: red }</style>b',
                'ab',
            ],
            'svg' => [
                'a<svg><text>b</text></svg>c',
                'ac',
            ],
            'template with hidden content' => [
                'a<template><b onclick="x()">b</b></template>c',
                'ac',
            ],
            'textarea' => [
                'a<textarea>b</textarea>c',
                'ac',
            ],
            'title' => [
                'a<title>b</title>c',
                'ac',
            ],
            'uppercase name' => [
                'a<SCRIPT>b</SCRIPT>c',
                'ac',
            ],
            'xmp' => [
                'a<xmp><b>b</b></xmp>c',
                'ac',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function kept(): array
    {
        return [
            'address' => [
                '<address>a</address>',
            ],
            'article with sections, details and a figure' => [
                '<article><header><h2>t</h2></header><section><details><summary>s</summary>x</details>'
                . '<figure><img src="a.png" alt="a"><figcaption>c</figcaption></figure></section>'
                . '<footer>f</footer></article>',
            ],
            'block link around a table' => [
                '<a href="/x"><table><tbody><tr><td>a</td></tr></tbody></table></a>',
            ],
            'block link around a table with links' => [
                '<a href="/x"><table><caption><a href="/c">c</a></caption><tbody><tr><th><a href="/h">h</a></th>'
                . '<td>a<a href="/y">b</a></td></tr></tbody></table></a>',
            ],
            'definition list' => [
                '<dl><dt>a</dt><dd>b</dd></dl>',
            ],
            'edits' => [
                '<del>a</del><ins>b</ins>',
            ],
            'empty elements' => [
                '<p></p><div></div><span></span>',
            ],
            'headings' => [
                '<h1>1</h1><h2>2</h2><h3>3</h3><h4>4</h4><h5>5</h5><h6>6</h6>',
            ],
            'heading group' => [
                '<hgroup><h1>a</h1><p>b</p></hgroup>',
            ],
            'line breaks at the start' => [
                '<br><br>a<br>',
            ],
            'lists' => [
                '<ul><li>a</li></ul><ol><li>b</li></ol><menu><li>c</li></menu>',
            ],
            'page regions' => [
                '<main><nav>a</nav><aside>b</aside><search>c</search></main>',
            ],
            'preformatted text with elements' => [
                "<pre><code>a\n  <b>b</b></code></pre>",
            ],
            'quotes and a break' => [
                '<blockquote>a</blockquote><hr><q>b</q>',
            ],
            'ruby' => [
                '<ruby>a<rp>(</rp><rt>b</rt><rp>)</rp></ruby>',
            ],
            'text level elements' => [
                '<abbr>a</abbr><b>b</b><bdi>c</bdi><bdo>d</bdo><cite>e</cite><code>f</code><data>g</data><dfn>h</dfn>'
                . '<em>i</em><i>j</i><kbd>k</kbd><mark>l</mark><s>m</s><samp>n</samp><small>o</small><span>p</span>'
                . '<strong>q</strong><sub>r</sub><sup>s</sup><time>t</time><u>u</u><var>v</var><wbr>',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function separated(): array
    {
        return [
            'blocks' => [
                '<center>First line</center><center>Second line</center>',
                'First line Second line',
            ],
            'blocks around an image' => [
                '<div><img alt="a"></div><div>b</div>',
                '<img alt="a"> b',
            ],
            'blocks around inline elements' => [
                '<div><b>a</b></div><div><span>b</span></div>',
                '<b>a</b> <span>b</span>',
            ],
            'blocks in a preformatted element' => [
                '<pre><div>a</div><div>b</div></pre>',
                '<pre>ab</pre>',
            ],
            'blocks in an inline element' => [
                '<span><div>a</div></span>b<b><div>c</div></b>',
                '<span>a</span> b<b> c</b>',
            ],
            'blocks in an inline element after a block' => [
                '<div>a</div><b><div>c</div></b>',
                'a <b>c</b>',
            ],
            'blocks next to a kept block' => [
                '<h1>Title</h1><p>Some text</p><div>more</div>',
                'Title<p>Some text</p>more',
            ],
            'blocks next to a kept line break' => [
                '<div>a</div><br><div>b</div>',
                'a<br>b',
            ],
            'blocks next to a kept preformatted element' => [
                '<div>a</div><pre>b</pre><div>c</div>',
                'a<pre>b</pre>c',
            ],
            'blocks without text' => [
                '<div></div>a<div></div>b<div></div>',
                'a b',
            ],
            'dropped elements' => [
                'a<svg></svg>b<div>c</div><svg></svg>d',
                'ab c d',
            ],
            'inline elements' => [
                '<i>a</i><u>b</u><x-a>c</x-a>',
                'abc',
            ],
            'lists' => [
                '<ul><li>a</li><li>b<ol><li>c</li></ol></li></ul><dl><dt>d</dt><dd>e</dd></dl>',
                'a b c d e',
            ],
            'nested blocks' => [
                '<div><div>a</div></div><section><div>b</div></section>',
                'a b',
            ],
            'no-break space' => [
                '<div>a&nbsp;</div><div>b</div>',
                'a&nbsp; b',
            ],
            'table' => [
                '<table><caption>a</caption><tr><td>b</td><td>c</td></tr><tr><th>d</th></tr></table>',
                'a b c d',
            ],
            'whitespace after a block' => [
                "<div>a</div>\n<div>b</div>",
                "a\nb",
            ],
            'whitespace in a block' => [
                "<div>a </div><div>b</div><div>\tc</div>",
                "a b\tc",
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function text(): array
    {
        return [
            'ampersand' => [
                'a & b',
                'a &amp; b',
            ],
            'byte order mark is kept as a character' => [
                "\u{FEFF}a",
                "\u{FEFF}a",
            ],
            'carriage return' => [
                "a\rb",
                "a\nb",
            ],
            'cdata section' => [
                'a<![CDATA[b]]>c',
                'ac',
            ],
            'character references become characters' => [
                '&eacute;&#x20AC;&copy;',
                "é€\u{A9}",
            ],
            'comment' => [
                'a<!-- <style> -->b',
                'ab',
            ],
            'comment that closes with a bang' => [
                'a<!-- b --!>c',
                'ac',
            ],
            'comment that closes at once' => [
                'a<!-->b',
                'ab',
            ],
            'doctype' => [
                '<!DOCTYPE html>a',
                'a',
            ],
            'empty input' => [
                '',
                '',
            ],
            'greater-than sign' => [
                'a > b',
                'a &gt; b',
            ],
            'invalid utf-8' => [
                "a\xFFb\xC3",
                "a\u{FFFD}b\u{FFFD}",
            ],
            'less-than sign before a letter starts a tag' => [
                'x<y',
                'x',
            ],
            'less-than sign before a space' => [
                'x < y',
                'x &lt; y',
            ],
            'line breaks' => [
                "a\r\nb\rc",
                "a\nb\nc",
            ],
            'line feed as a reference' => [
                'a&#13;b',
                "a\nb",
            ],
            'markup characters' => [
                'a &amp; b &lt;b&gt; " \'',
                'a &amp; b &lt;b&gt; " \'',
            ],
            'no-break space' => [
                "a\u{A0}b&nbsp;c",
                'a&nbsp;b&nbsp;c',
            ],
            'no-break space without a reference' => [
                "a\u{A0}b",
                'a&nbsp;b',
            ],
            'null character' => [
                "a\0b",
                'ab',
            ],
            'null character as a reference' => [
                'a&#0;b',
                "a\u{FFFD}b",
            ],
            'processing instruction' => [
                'a<?php echo 1 ?>b',
                'ab',
            ],
            'stray end tags' => [
                '</body>a</html>b</div>',
                'ab',
            ],
            'surrogate as a reference' => [
                'a&#xD800;b',
                "a\u{FFFD}b",
            ],
            'text only' => [
                'a b',
                'a b',
            ],
            'text with quotes, control characters and other spaces' => [
                "\n\t\f\x01\x7F\"a'\u{85}\u{2028}\u{10FFFF}\n",
                "\n\t\f\x01\x7F\"a'\u{85}\u{2028}\u{10FFFF}\n",
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unwrapped(): array
    {
        return [
            'button' => [
                '<button type="button" onclick="x()">Click Me!</button>',
                'Click Me!',
            ],
            'custom element' => [
                '<x-card><b>a</b></x-card>',
                '<b>a</b>',
            ],
            'legacy presentational elements' => [
                '<center>a</center><font color="red">b</font><big>c</big><tt>d</tt><strike>e</strike>'
                . '<marquee>f</marquee><blink>g</blink>',
                'a bcdefg',
            ],
            'name with a prefix' => [
                '<o:p>a</o:p>',
                'a',
            ],
            'nested unknown elements' => [
                '<x-a><y-b><i>a</i></y-b>b</x-a>c',
                '<i>a</i>bc',
            ],
            'page elements' => [
                '<html onload="x()"><head></head><body onload="x()">a</body></html>',
                'a',
            ],
            'unknown element in a kept one' => [
                '<p>a<foo>b</foo>c</p>',
                '<p>abc</p>',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function whitespace(): array
    {
        return [
            'pre with a line feed only' => [
                "<pre>\n</pre>",
                '<pre></pre>',
            ],
            'pre with one line feed' => [
                "<pre>\na</pre>",
                '<pre>a</pre>',
            ],
            'pre with one line feed after an element' => [
                "<pre><b>a</b>\nb</pre>",
                "<pre><b>a</b>\nb</pre>",
            ],
            'pre with two line feeds' => [
                "<pre>\n\na</pre>",
                "<pre>\n\na</pre>",
            ],
            'pre with two line feeds after an unwrapped element' => [
                "<pre><font></font>\n\na</pre>",
                "<pre>\n\n\na</pre>",
            ],
            'pre with two line feeds in an unwrapped element' => [
                "<pre><font>\n\na</font></pre>",
                "<pre>\n\n\na</pre>",
            ],
            'span with a line feed' => [
                "<span>\na</span>",
                "<span>\na</span>",
            ],
            'text around blocks' => [
                "\n <p>a</p>\n ",
                "\n <p>a</p>\n ",
            ],
        ];
    }
}
