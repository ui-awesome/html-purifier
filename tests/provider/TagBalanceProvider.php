<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\TagBalanceTest;

use function str_repeat;
use function strlen;

/**
 * Data provider for {@see TagBalanceTest} test cases.
 */
final class TagBalanceProvider
{
    /**
     * @return iterable<string, array{string, int}>
     */
    public static function copied(): iterable
    {
        yield 'attributes' => [
            '<b title="a b" id=c><p>',
            350 + 2 * 450 + 5 * 20 + 11 * 4,
        ];
        yield 'attributes with characters that are escaped' => [
            "<b title='\"&' lang=\"\xFF\u{A0}\"><b title=\"a<b>c\"><p>",
            350 + 2 * 450 + 5 * 25 + 11 * 9 + 350 + 2 * 450 + 5 * 28 + 11 * 8,
        ];
        yield 'block in a formatting element' => [
            '<b><p>a</p><div>b</div></b><p>c',
            2 * 387,
        ];
        yield 'block that holds an unclosed formatting element' => [
            '<div><b></div><p>',
            2 * 387,
        ];
        yield 'comment that could hide the end tag of a formatting element' => [
            '<select><p><b><!--</b><p>',
            2 * 387,
        ];
        yield 'end tags without a start tag' => [
            '<b></x></i>',
            2 * 387,
        ];
        yield 'end tag that does not match' => [
            '<b><i></b><p>',
            4 * 387,
        ];
        yield 'equal formatting elements' => [
            '<b><b><b><b><b><p>',
            3 * 387,
        ];
        yield 'formatting element opened later' => [
            '<p><b><p><p>',
            2 * 387,
        ];
        yield 'formatting element whose content is broken' => [
            '<b><tr></b><p>',
            3 * 387,
        ];
        yield 'formatting elements that are closed' => [
            '<p><b title=a><i><p>b</p></i></b></p><p>c',
            350 + 450 + 5 * 11 + 11 * 2 + 387,
        ];
        yield 'inline elements' => [
            '<b><span>a</span><img><x-a><p>',
            2 * 387,
        ];
        yield 'link after a larger one' => [
            '<a href=x><a><p>',
            2 * (350 + 450 + 5 * 10 + 11 * 2),
        ];
        yield 'link around a larger one that is closed' => [
            '<a><b><a href=x></a><p>',
            2 * 387 + 2 * 387,
        ];
        yield 'links' => [
            '<a><p><p><p><a href=x><p><p>',
            4 * 387 + 2 * (350 + 450 + 5 * 10 + 11 * 2),
        ];
        yield 'links that are closed' => [
            '<a><p></p></a><a><p></p><p></p></a>',
            3 * 387,
        ];
        yield 'links and formatting elements' => [
            '<i><a href=x><p>',
            2 * 387 + 350 + 450 + 5 * 10 + 11 * 2,
        ];
        yield 'later link that weighs more' => [
            '<a><a href=' . str_repeat('x', 100) . '><p>',
            387 + 350 + 450 + 5 * 109 + 11 * 2,
        ];
        yield 'markup without formatting elements' => [
            '<p>a<p>b</div>',
            0,
        ];
        yield 'optional end tags' => [
            '<b><p>a<p>b</b><p>',
            2 * 387,
        ];
        yield 'tag that is not well formed' => [
            '<select><p><b title=">"><p><p>',
            2 * (350 + 450 + 5 * 13 + 11 * 5),
        ];
        yield 'tag that is not well formed, with odd attributes' => [
            '<select><p><b "1 "2 \'3=" >"/<4>' . '<p>',
            350 + 4 * 450 + 5 * 20 + 11 * 8,
        ];
        yield 'tag that is not well formed, of another element' => [
            '<select><p><p title=">"><b><p title=">">',
            387,
        ];
        yield 'end tag that is not well formed' => [
            '<select><p><b></b title=">"><p>',
            2 * 387,
        ];
        yield 'uppercase name of a tag that is not well formed' => [
            '<select><p><B "><p>',
            350 + 450 + 5 * 5 + 11 * 3,
        ];
        yield 'uppercase names' => [
            '<B><P></P></B><I><DIV>',
            2 * 387,
        ];

        $names = [
            'b',
            'big',
            'code',
            'em',
            'font',
            'i',
            'nobr',
            's',
            'small',
            'strike',
            'strong',
            'tt',
            'u',
        ];

        foreach ($names as $name) {
            yield "open again: {$name}" => [
                "<{$name}><p>",
                350 + 5 * strlen("<{$name}>") + 11 * 2,
            ];
        }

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
            yield "no interruption: {$name}" => [
                "<b title=x><{$name}>a</{$name}>",
                0,
            ];
        }

        foreach (['br', 'img', 'input', 'wbr'] as $name) {
            yield "no interruption without an end tag: {$name}" => [
                "<b><{$name}><{$name}>",
                0,
            ];
        }

        foreach (['a', 'dialog', 'embed', 'hr', 'link', 'meta', 'nobr', 'p', 'x-a'] as $name) {
            yield "interruption: {$name}" => [
                "<b><{$name}>",
                387,
            ];
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function deep(): iterable
    {
        $names = [
            'cells of a foreign element' => [
                '<svg><foreignObject>',
                '<td>',
            ],
            'definitions in list items' => [
                '',
                '<li><dd>',
            ],
            'elements that are not well formed' => [
                '<select><p>',
                '<div title=">">',
            ],
            'groups of options' => [
                '',
                '<optgroup>',
            ],
            'inputs outside the exact part' => [
                '<select><p>',
                '<input>',
            ],
            'tables' => [
                '',
                '<table><tr><td>',
            ],
            'tables without cells' => [
                '',
                '<table>',
            ],
        ];

        foreach ($names as $name => [$start, $unit]) {
            yield $name => [$start . str_repeat($unit, 20_002)];
        }
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function limits(): iterable
    {
        // The image walks through 10,000 elements, and the line break through one.
        $divs = str_repeat('<div>', 9_999) . '<img>' . str_repeat('<div>', 10_000);

        yield 'start tags' => [
            "<b>{$divs}",
            "<b><br>{$divs}",
            387 * 19_999,
        ];

        $divs = str_repeat('<div>', 9_999) . '</x>' . str_repeat('<div>', 10_000);

        yield 'end tag' => [
            "<b>{$divs}",
            "<b><br>{$divs}",
            387 * 20_000,
        ];

        // Two tags that match, inside of 4,999 and 5,000 elements.
        $divs = '<br>' . str_repeat('<div>', 4_998) . '<x></x>' . str_repeat('<div>', 15_001);

        yield 'element that matches' => [
            "<b>{$divs}",
            "<b><br>{$divs}",
            387 * 20_000,
        ];

        // The row and the cell do not count, and the line break is inside of 9,996 elements.
        $divs = '<table><tr><td>' . str_repeat('<div>', 9_994) . '<br>' . str_repeat('<div>', 10_004);

        yield 'cell of a table' => [
            "<b>{$divs}",
            "<b><br>{$divs}",
            387 * 20_001,
        ];
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function merged(): iterable
    {
        $long = str_repeat('a', 100);
        $space = str_repeat(' ', 100);

        yield 'comment after the body' => [
            "<x></x></body>{$space}<!>{$space}",
            intdiv(3 * 212, 5),
        ];
        yield 'comment after the text that starts the body' => [
            "{$long}<!>{$long}<tr>{$long}",
            intdiv(204, 5),
        ];
        yield 'comment ends the text node' => [
            "a<x></x>{$long}<!>{$long}<tr>{$long}",
            intdiv(104, 5) + intdiv(204, 5),
        ];
        yield 'comment in a body that starts again' => [
            "</body><body>{$space}<!>{$space}",
            intdiv(2 * 113, 5),
        ];
        yield 'comment outside the exact part' => [
            "<x></x><select><p></p></select>{$long}<!>{$long}",
            intdiv(109, 5),
        ];
        yield 'comments end the text node' => [
            "a<x></x>{$long}<!>b<!>{$long}<tr>{$long}",
            intdiv(104, 5) + intdiv(204, 5),
        ];
        yield 'doctype outside the exact part' => [
            "<x></x><select><p></p></select>{$long}<!DOCTYPE>{$long}",
            intdiv(218, 5),
        ];
        yield 'element without an end tag after ignored tags' => [
            "{$long}<tr>{$long}<img>",
            intdiv(204, 5),
        ];
        yield 'elements after ignored tags' => [
            "{$long}<tr>{$long}<b>a</b>",
            intdiv(204, 5) + intdiv(5, 5),
        ];
        yield 'elements end the text node' => [
            "{$long}<b>{$long}</b>{$long}<p>{$long}</p>{$long}</br>{$long}",
            intdiv(204, 5),
        ];
        yield 'elements of the head after its end' => [
            "</head>{$space}<link>{$space}<title>a</title>{$space}<p>{$space}</p>",
            intdiv(4 * 337, 5),
        ];
        yield 'end tag of an element that another one ended' => [
            "<p><span><div></div></span>{$long}</span>{$long}",
            intdiv(3 * 220, 5),
        ];
        yield 'end tag without a name outside the exact part' => [
            "<x></x><select><p></p></select>{$long}</>{$long}",
            intdiv(214, 5),
        ];
        yield 'end tags of paragraphs' => [
            "a{$space}</p>{$space}</p>{$space}",
            0,
        ];
        yield 'end tags of paragraphs before the body' => [
            "{$space}</p>{$space}</p>{$space}",
            intdiv(2 * 308, 5),
        ];
        yield 'end tags without a start tag' => [
            "{$long}</x>{$long}</div a=\">\">{$long}",
            intdiv(2 * 310, 5),
        ];
        yield 'form that never ends' => [
            "{$long}<form>{$long}",
            intdiv(106, 5) + intdiv(206, 5),
        ];
        yield 'forms' => [
            "{$long}</form>{$long}",
            intdiv(207, 5),
        ];
        yield 'forms in a form' => [
            "<form>{$long}<form>{$long}</form>{$long}</form>{$long}",
            intdiv(4 * 426, 5),
        ];
        yield 'frameset that ends' => [
            "<frameset>{$long}</frameset>{$long}<b></b>{$long}",
            intdiv(10, 5) + intdiv(4 * 328, 5) + intdiv(3 * 322, 5),
        ];
        yield 'image with its other name' => [
            "a{$long}<image>{$long}",
            intdiv(108, 5) + intdiv(208, 5),
        ];
        yield 'noscript' => [
            "a<noscript>{$long}</noscript>{$long}",
            intdiv(2 * 222, 5),
        ];
        yield 'paragraphs with optional end tags' => [
            "{$long}<p>{$long}</x>{$long}<p>",
            intdiv(204, 5),
        ];
        yield 'part of a table that is not well formed' => [
            "<select><p></p></select>{$long}<tr x\"=1>{$long}",
            intdiv(2 * 113, 5) + intdiv(2 * 219, 5),
        ];
        yield 'parts of a table that are not well formed' => [
            "<x></x><select><p></p></select><tr a=\"<b>\">{$long}<tr a=\"<b>\">{$long}",
            intdiv(2 * 13, 5) + intdiv(3 * 20, 5) + intdiv(4 * 126, 5) + intdiv(5 * 133, 5) + intdiv(5 * 235, 5),
        ];
        yield 'root elements' => [
            "{$long}<html a=1>{$long}<body>{$long}<head>{$long}</head>",
            intdiv(4 * 429, 5),
        ];
        yield 'select with other elements' => [
            "<select>{$long}<b>{$long}",
            intdiv(2 * 211, 5),
        ];
        yield 'several text nodes' => [
            "{$long}<tr>{$long}<p>{$long}<tr>{$long}",
            2 * intdiv(204, 5),
        ];
        yield 'sign in the text' => [
            "{$long}<tr>a < b",
            intdiv(109, 5),
        ];
        yield 'sign in the text outside the exact part' => [
            "<select><p></p></select>{$long}<tr>a < b",
            intdiv(2 * 113, 5) + intdiv(2 * 118, 5),
        ];
        yield 'start tag after the body and outside the exact part' => [
            "<x></x><select><p></p></select></body>{$long}<p>{$long}",
            intdiv(3 * 119, 5) + intdiv(3 * 219, 5),
        ];
        yield 'start tag in the body and outside the exact part' => [
            "</head><body><select><p></p></select>{$long}<p>{$long}",
            intdiv(2 * 13, 5) + intdiv(109, 5),
        ];
        yield 'start tag of the body outside the exact part' => [
            "</head><template><col></template><body>{$long}<p>{$long}",
            intdiv(2 * 17, 5) + intdiv(3 * 22, 5) + intdiv(6 * 142, 5) + intdiv(6 * 242, 5) + intdiv(5 * 235, 5),
        ];
        yield 'start tag that is not well formed' => [
            "<x></x><select><p></p></select>{$long}<p a=\"<\">{$long}",
            intdiv(109, 5),
        ];
        yield 'table cells with elements' => [
            "<table>\n<thead><tr><th><b>{$long}</b></th></tr></thead>\n<tbody><tr><td><table><tr><td>{$long}</table>"
            . '</td></tr></tbody></table>',
            intdiv(4 * 123, 5) + intdiv(5 * 134, 5),
        ];
        yield 'table cells with optional end tags' => [
            "<table><caption>{$long}<colgroup><col><tr><th>{$long}<td><p>{$long}<p>{$long}<tr><td>{$long}</td>\n</tr>"
            . "<tfoot><tr><td>{$long}</tfoot></table>",
            intdiv(2 * 111, 5) + intdiv(2 * 116, 5),
        ];
        yield 'table in a table' => [
            "<table><table></table>{$long}",
            intdiv(2 * 108, 5) + intdiv(2 * 115, 5),
        ];
        yield 'table parts outside a table' => [
            "{$long}<td>{$long}</td>{$long}",
            intdiv(2 * 309, 5),
        ];
        yield 'table that ends in a table' => [
            '<table><table></table></table>',
            22,
        ];
        yield 'table that is not well formed' => [
            "<x></x><select><p></p></select><table a=\">\">{$long}</table>",
            intdiv(9, 5) + intdiv(115, 5) + intdiv(3 * 135, 5),
        ];
        yield 'table with a form between its rows' => [
            "<table><form><tr><td>{$long}</td></tr></form><tr><td>{$long}</td></tr></table>",
            intdiv(6, 5) + intdiv(3 * 117, 5) + intdiv(3 * 118, 5),
        ];
        yield 'table with a void element' => [
            '<table><hr>',
            3,
        ];
        yield 'table with an element between its cells' => [
            "<table><b>{$long}</b><tr><td>{$long}</table>",
            intdiv(2 * 107, 5) + intdiv(108, 5),
        ];
        yield 'table with an end tag of a paragraph' => [
            "<table>{$space}</p>{$space}</table>",
            intdiv(2 * 212, 5) + intdiv(3 * 219, 5),
        ];
        yield 'table with comments between its cells' => [
            "<table><!-- a -->\n<tr><!-- b --><td>{$long}</td><!-- c --></tr></table>",
            intdiv(4 * 119, 5),
        ];
        yield 'table with elements between its spaces' => [
            "<table>{$space}<b><i></i></b>{$space}<tr><td></table>",
            intdiv(103, 5) + intdiv(2 * 207, 5) + intdiv(8, 5),
        ];
        yield 'table with line breaks between its spaces' => [
            "<table>{$space}<br>{$space}</table>",
            intdiv(2 * 212, 5),
        ];
        yield 'table with text after a cell' => [
            "<table><tr><td>a</td>{$long}<td>b</table>",
            intdiv(6 * 134, 5) + intdiv(106, 5) + intdiv(9, 5),
        ];
        yield 'table with text after a cell that ends another one' => [
            "<table><tr><td>a<td>b</td>{$long}</table>",
            intdiv(6 * 134, 5) + intdiv(2 * 114, 5),
        ];
        yield 'table with text before a form' => [
            "<table>{$long}<form>",
            intdiv(2 * 108, 5) + intdiv(106, 5),
        ];
        yield 'table with text between its cells' => [
            "<table>{$long}<!><tr><td>{$long}</td></tr></table>",
            intdiv(7 * 234, 5) + intdiv(101, 5) + intdiv(3 * 118, 5),
        ];
        yield 'table without an end' => [
            "<table>{$long}<!>{$long}",
            intdiv(2 * 208, 5) + intdiv(201, 5),
        ];
        yield 'tag after a quote with a sign' => [
            "<x></x><select><p></p></select></x a=\"<b>\">{$long}<p>{$long}",
            intdiv(3 * 20, 5) + intdiv(3 * 122, 5),
        ];
        yield 'tag after a quote with a sign, without a space' => [
            "<x></x><select><p></p></select></x a=\"<b>\"><i>{$long}</x>{$long}",
            intdiv(3 * 20, 5) + intdiv(3 * 22, 5) + intdiv(204, 5),
        ];
        yield 'tag after a quote without an end in reach' => [
            '<x></x><select><p></p></select></x "' . str_repeat('y', 5_000) . "\"><p>{$long}",
            intdiv(3 * 5020, 5) + intdiv(3 * 5120, 5),
        ];
        yield 'tag in a quote with another quote' => [
            "<x></x><select><p></p></select></x a=\"</y b='<i>'><p>{$long}\">",
            intdiv(4 * 28, 5) + intdiv(5 * 33, 5) + intdiv(5 * 135, 5),
        ];
        yield 'template before the body' => [
            "</head><template></template><div></div>{$space}<link>{$space}",
            intdiv(3 * 28, 5) + intdiv(106, 5),
        ];
        yield 'template with an element before the body' => [
            "</head><template><div></div></template>{$space}<link>{$space}",
            intdiv(2 * 17, 5) + intdiv(4 * 234, 5),
        ];
        yield 'template with end tags after an element' => [
            '<img><template><p></b></p>',
            19,
        ];
        yield 'template with end tags of paragraphs' => [
            "a<template>{$long}</p>{$long}</p>{$long}</template>",
            intdiv(3 * 319, 5) + intdiv(4 * 329, 5),
        ];
        yield 'template with text before the body' => [
            "</head><template>a</template>{$space}<link>{$space}",
            intdiv(4 * 235, 5),
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function shallow(): iterable
    {
        yield 'cells' => [
            '<table>' . str_repeat('<tr><td>a<th>b', 10_000),
        ];
        yield 'definitions' => [
            '<dl>' . str_repeat('<dt>a<dd>b', 10_100),
        ];
        yield 'images' => [
            str_repeat('<img>', 20_100),
        ];
        yield 'long tag that is not well formed, of another element' => [
            '<select><p><p "' . str_repeat('x', 5_000) . '>',
        ];
        yield 'list items' => [
            '<ul>' . str_repeat('<li>a', 20_100),
        ];
        yield 'list items outside the exact part' => [
            '<select><p>' . str_repeat('<li>a', 20_100),
        ];
        yield 'paragraphs' => [
            str_repeat('<p>a', 20_100),
        ];
        yield 'paragraphs outside the exact part' => [
            '<select><p>' . str_repeat('<p>a', 20_100),
        ];
        yield 'parts of a table outside a table' => [
            str_repeat('<td>a', 20_100),
        ];
        yield 'root elements' => [
            str_repeat('<body>', 20_100),
        ];
    }
}
