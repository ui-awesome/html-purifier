<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\OrdinaryMarkupTest;

use function implode;
use function range;
use function str_repeat;

/**
 * Data provider for {@see OrdinaryMarkupTest} test cases.
 */
final class OrdinaryMarkupProvider
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function measured(): iterable
    {
        yield 'attribute without a closing quote' => ['<p title="a>b</p>'];
        yield 'attribute with a sign' => ['<p title="a > b">c</p>'];
        yield 'attributes beyond the limit' => ['<p' . self::attributes(255) . '>a</p>'];
        yield 'cell that never closes' => ['<table><tr><td>a</table>'];
        yield 'cell with a block' => ['<table><tr><td><p>a</p></td></tr></table>'];
        yield 'cell with an end tag of another element' => ['<table><tr><td></x></td></tr></table><p>a</p>'];
        yield 'comment that closes at once' => ['<!-->a-->'];
        yield 'comment that closes with a bang' => ['<!--a--!>b-->'];
        yield 'comment that never closes' => ['<!--a'];
        yield 'comment with hyphens' => ['<!-- a -- b -->'];
        yield 'doctype' => ['<!DOCTYPE html>a'];
        yield 'end tag of a formatting element without a start tag' => ['a</b>'];
        yield 'end tag of a link without a start tag' => ['a</a>'];
        yield 'end tag without a name' => ['a</>'];
        yield 'formatting element that never closes' => ['<p><b>a</p>'];
        yield 'formatting element with a block' => ['<b><p>a</p></b>'];
        yield 'formatting element with a link and an attribute' => ['<b title="a"><a href="/">b</a></b>'];
        yield 'formatting elements that are misnested' => ['<b><i>a</b></i>'];
        yield 'inline elements in five levels' => ['<b><i><u><s><em>a</em></s></u></i></b>'];
        yield 'link in a link' => ['<a href="/a">a<a href="/b">b</a></a>'];
        yield 'link in an inline element of a formatting element' => ['<b><i><a href="/">a</a></i></b>'];
        yield 'link that never closes' => ['<p><a href="/">a</p>'];
        yield 'script with a sign' => ['<script>if (a<b) c()</script>'];
        yield 'script with too many attributes for its outline' => ['<script' . self::attributes(255) . '></script>'];
        yield 'table in a cell' => ['<table><tr><td><table></table></td></tr></table>'];
        yield 'table part outside a table' => ['<td>a</td>'];
        yield 'table that never closes' => ['<table><tr><td>a</td></tr>'];
        yield 'table with an element between its cells' => ['<table><b>a</b><tr><td>b</td></tr></table>'];
        yield 'table with text between its cells' => ['<table>a<tr><td>b</td></tr></table>'];
        yield 'tag that never ends' => ['a<p class="b"'];

        $names = [
            'base',
            'basefont',
            'bgsound',
            'body',
            'caption',
            'col',
            'colgroup',
            'form',
            'frame',
            'frameset',
            'head',
            'html',
            'image',
            'link',
            'math',
            'meta',
            'nobr',
            'noembed',
            'noframes',
            'noscript',
            'plaintext',
            'select',
            'svg',
            'tbody',
            'td',
            'template',
            'textarea',
            'tfoot',
            'th',
            'thead',
            'title',
            'tr',
            'xmp',
        ];

        foreach ($names as $name) {
            yield "element: {$name}" => ["<{$name}>a</{$name}>"];
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ordinary(): iterable
    {
        yield 'attributes in every notation' => ['<p a b=c d="e f" g=\'h\' i = j/>a</p >'];
        yield 'attributes up to the limit' => ['<p' . self::attributes(254) . '>a</p>'];
        yield 'blocks' => ['<h2>a</h2><ul><li>b<li>c</ul><div><p>d<p>e</div></section>'];
        yield 'comments' => ['<!-- a - <b> --><p>b</p><!---->'];
        yield 'custom element' => ['<x-a b="c">d</x-a>'];
        yield 'elements without an end tag' => ['a<br>b<hr/><b>c<img src="d" alt=""><wbr></b>'];
        yield 'empty input' => [''];
        yield 'formatting elements in four levels' => ['<b><i title="a">b<u>c<s>d</s></u></i></b>'];
        yield 'frame' => ['<iframe src="https://a.example/"></iframe>a'];
        yield 'long attribute' => ['<img src="data:image/png;base64,' . str_repeat('QUJD', 1_000) . '">'];
        yield 'script and style' => ['<script src="a">b</script><STYLE>p { color: red }</style >a'];
        yield 'signs in the text' => ['a < b <3 <'];
        yield 'table' => [
            "<table class=\"a\">\n<caption>b</caption><colgroup><col span=\"2\"></colgroup>\n<thead><tr><th>c</th></tr>"
            . "</thead>\n<tbody><tr><td><strong>d</strong><br><a href=\"/\">e</a></td><td></td></tr></tbody></table>f",
        ];
        yield 'text' => ['a &amp; b > c'];
        yield 'uppercase names' => ['<P>a<B>b</B></P><TABLE><TR><TD>c</td></tr></table>'];
        yield 'words in a link' => ['<a href="/"><span class="a"><b>b</b></span> c</a>'];

        $names = [
            'abbr',
            'b',
            'bdi',
            'bdo',
            'big',
            'cite',
            'code',
            'data',
            'del',
            'dfn',
            'em',
            'font',
            'i',
            'ins',
            'kbd',
            'label',
            'mark',
            'q',
            's',
            'samp',
            'small',
            'span',
            'strike',
            'strong',
            'sub',
            'sup',
            'time',
            'tt',
            'u',
            'var',
        ];

        foreach ($names as $name) {
            yield "inline element: {$name}" => ["<a href=\"/\"><{$name} title=\"a\">b</{$name}></a>"];
        }
    }

    /**
     * Returns a number of different attributes.
     */
    private static function attributes(int $count): string
    {
        return ' a' . implode(' a', range(1, $count));
    }
}
