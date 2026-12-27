<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\provider;

use uiawesome\htmlpurifier\tests\TagBalanceTest;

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
            350 + 500 + 3 * 20,
        ];
        yield 'block in a formatting element' => [
            '<b><p>a</p><div>b</div></b><p>c',
            0,
        ];
        yield 'block that holds an unclosed formatting element' => [
            '<div><b></div><p>',
            2 * 359,
        ];
        yield 'end tags without a start tag' => [
            '<b></x></i>',
            2 * 359,
        ];
        yield 'end tag that does not match' => [
            '<b><i></b><p>',
            4 * 359,
        ];
        yield 'equal formatting elements' => [
            '<b><b><b><b><b><p>',
            3 * 359,
        ];
        yield 'formatting element opened later' => [
            '<p><b><p><p>',
            2 * 359,
        ];
        yield 'formatting element whose content is broken' => [
            '<b><tr></b><p>',
            3 * 359,
        ];
        yield 'inline elements' => [
            '<b><span>a</span><img><x-a><p>',
            2 * 359,
        ];
        yield 'links' => [
            '<a><p><a href=x><p><p>',
            4 * 359,
        ];
        yield 'links and formatting elements' => [
            '<i><a href=x><p>',
            2 * 359 + 350 + 250 + 3 * 10,
        ];
        yield 'later link that weighs more' => [
            '<a><a href=' . str_repeat('x', 100) . '><p>',
            350 + 250 + 3 * 109,
        ];
        yield 'markup without formatting elements' => [
            '<p>a<p>b</div>',
            0,
        ];
        yield 'optional end tags' => [
            '<b><p>a<p>b</b><p>',
            0,
        ];
        yield 'tag that is not well formed' => [
            '<template><b title=">"><p><p>',
            2 * (350 + 250 + 3 * 13),
        ];
        yield 'tag that is not well formed, with odd attributes' => [
            '<template><b "1 "2 \'3=" >"/<4>' . '<p>',
            350 + 4 * 250 + 3 * 20,
        ];
        yield 'tag that is not well formed, of another element' => [
            '<template><p title=">"><b><p title=">">',
            359,
        ];
        yield 'end tag that is not well formed' => [
            '<template><b></b title=">"><p>',
            2 * 359,
        ];
        yield 'uppercase name of a tag that is not well formed' => [
            '<template><B "><p>',
            350 + 250 + 3 * 5,
        ];
        yield 'uppercase names' => [
            '<B><P></P></B><I><DIV>',
            359,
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
                350 + 3 * strlen("<{$name}>"),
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
                359,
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
                '<template>',
                '<div title=">">',
            ],
            'groups of options' => [
                '',
                '<optgroup>',
            ],
            'inputs outside the exact part' => [
                '<template>',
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
            359 * 19_999,
        ];

        $divs = str_repeat('<div>', 9_999) . '</x>' . str_repeat('<div>', 10_000);

        yield 'end tag' => [
            "<b>{$divs}",
            "<b><br>{$divs}",
            359 * 20_000,
        ];

        // Two tags that match, inside of 4,999 and 5,000 elements.
        $divs = '<br>' . str_repeat('<div>', 4_998) . '<x></x>' . str_repeat('<div>', 15_001);

        yield 'element that matches' => [
            "<b>{$divs}",
            "<b><br>{$divs}",
            359 * 20_000,
        ];

        // The row and the cell do not count, and the line break is inside of 9,996 elements.
        $divs = '<table><tr><td>' . str_repeat('<div>', 9_994) . '<br>' . str_repeat('<div>', 10_004);

        yield 'cell of a table' => [
            "<b>{$divs}",
            "<b><br>{$divs}",
            359 * 20_001,
        ];
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function merged(): iterable
    {
        $long = str_repeat('a', 100);

        yield 'comment ends the text node' => [
            "{$long}<!>{$long}<tr>{$long}",
            intdiv(204, 5),
        ];
        yield 'elements end the text node' => [
            "{$long}<b>{$long}</b>{$long}<p>{$long}</p>{$long}</br>{$long}",
            0,
        ];
        yield 'end tags without a start tag' => [
            "{$long}</x>{$long}</div a=\">\">{$long}",
            intdiv(2 * 310, 5),
        ];
        yield 'element without an end tag after ignored tags' => [
            "{$long}<tr>{$long}<img>",
            intdiv(204, 5),
        ];
        yield 'elements after ignored tags' => [
            "{$long}<tr>{$long}<b>a</b>",
            intdiv(204, 5),
        ];
        yield 'form that never ends' => [
            "{$long}<form>{$long}",
            intdiv(206, 5),
        ];
        yield 'forms' => [
            "{$long}</form>{$long}",
            intdiv(207, 5),
        ];
        yield 'root elements' => [
            "{$long}<html a=1>{$long}<body>{$long}<head>{$long}</head>",
            intdiv(4 * 429, 5),
        ];
        yield 'select with other elements' => [
            "<select>{$long}<b>{$long}",
            intdiv(2 * 211, 5),
        ];
        yield 'paragraphs with optional end tags' => [
            "{$long}<p>{$long}</x>{$long}<p>",
            intdiv(206, 5),
        ];
        yield 'part of a table that is not well formed' => [
            "<template></template>{$long}<tr x\"=1>{$long}",
            intdiv(210, 5),
        ];
        yield 'several text nodes' => [
            "{$long}<tr>{$long}<p>{$long}<tr>{$long}",
            intdiv(204, 5) + intdiv(206, 5),
        ];
        yield 'sign in the text' => [
            "{$long}<tr>a < b",
            intdiv(109, 5),
        ];
        yield 'sign in the text outside the exact part' => [
            "<template></template>{$long}<tr>a < b",
            intdiv(109, 5),
        ];
        yield 'table cells with optional end tags' => [
            "<table><caption>{$long}<colgroup><col><tr><th>{$long}<td><p>{$long}<p>{$long}<tr><td>{$long}</td>\n</tr>"
            . "<tfoot><tr><td>{$long}</tfoot></table>",
            0,
        ];

        yield 'table cells with elements' => [
            "<table>\n<thead><tr><th><b>{$long}</b></th></tr></thead>\n<tbody><tr><td><table><tr><td>{$long}</table>"
            . '</td></tr></tbody></table>',
            0,
        ];
        yield 'table parts outside a table' => [
            "{$long}<td>{$long}</td>{$long}",
            intdiv(2 * 309, 5),
        ];
        yield 'table with a form between its rows' => [
            "<table><form><tr><td>{$long}</td></tr></form><tr><td>{$long}</td></tr></table>",
            0,
        ];
        yield 'table with comments between its cells' => [
            "<table><!-- a -->\n<tr><!-- b --><td>{$long}</td><!-- c --></tr></table>",
            0,
        ];
        yield 'table with text after a cell that ends another one' => [
            "<table><tr><td>a<td>b</td>{$long}</table>",
            intdiv(6 * 134, 5) + intdiv(5 * 133, 5),
        ];
        yield 'table with text after a cell' => [
            "<table><tr><td>a</td>{$long}<td>b</table>",
            intdiv(6 * 134, 5) + intdiv(5 * 133, 5),
        ];
        yield 'table with an element between its cells' => [
            "<table><b>{$long}</b><tr><td>{$long}</table>",
            0,
        ];
        yield 'table with text between its cells' => [
            "<table>{$long}<!><tr><td>{$long}</td></tr></table>",
            intdiv(7 * 234, 5) + intdiv(5 * 126, 5),
        ];
        yield 'table with text before a form' => [
            "<table>{$long}<form>",
            intdiv(2 * 108, 5),
        ];
        yield 'table without an end' => [
            "<table>{$long}<!>{$long}",
            intdiv(2 * 208, 5),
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
            '<template><p "' . str_repeat('x', 5_000) . '>',
        ];
        yield 'list items' => [
            '<ul>' . str_repeat('<li>a', 20_100),
        ];
        yield 'list items outside the exact part' => [
            '<template>' . str_repeat('<li>a', 20_100),
        ];
        yield 'paragraphs' => [
            str_repeat('<p>a', 20_100),
        ];
        yield 'paragraphs outside the exact part' => [
            '<template>' . str_repeat('<p>a', 20_100),
        ];
        yield 'parts of a table outside a table' => [
            str_repeat('<td>a', 20_100),
        ];
        yield 'root elements' => [
            str_repeat('<body>', 20_100),
        ];
    }
}
