<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\ParserLoadTest;

use function str_repeat;
use function str_replace;

/**
 * Data provider for {@see ParserLoadTest} test cases.
 */
final class ParserLoadProvider
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function limits(): iterable
    {
        yield 'attributes in a tag' => [
            '<p' . self::repeat(' a~=1', 255) . '>',
            '<p' . self::repeat(' a~=1', 256) . '>',
        ];
        yield 'attributes in a tag of a select' => [
            '<select><option' . self::repeat(' a~=1', 255) . '></select>',
            '<select><option' . self::repeat(' a~=1', 256) . '></select>',
        ];
        yield 'attributes in a tag of mathml' => [
            '<math><mrow' . self::repeat(' a~=1', 255) . '></mrow></math>',
            '<math><mrow' . self::repeat(' a~=1', 256) . '></mrow></math>',
        ];
        yield 'attributes in a tag of svg' => [
            '<svg><g' . self::repeat(' a~=1', 255) . '></g></svg>',
            '<svg><g' . self::repeat(' a~=1', 256) . '></g></svg>',
        ];
        yield 'attributes in all root tags' => [
            self::repeat('<html a~ b~ c=1>', 50) . '<BODY' . self::repeat(' a~', 105) . '>',
            self::repeat('<html a~ b~ c=1>', 50) . '<BODY' . self::repeat(' a~', 106) . '>',
        ];

        // Bytes for each unit with its tags: 1,670, 1,154, 2,928 and 1,412. The text has 604 bytes.
        $markup = str_repeat('<p a>', 30_000) . str_repeat('<!>', 30_000) . str_repeat('<p></p>', 30_000)
            . str_repeat('<p>', 19_433) . str_repeat('a', 151);

        yield 'memory' => [
            $markup,
            "{$markup}g",
        ];

        // Bytes for each unit with its tags: 1,670, 1,154, 2,037, 2,928 and 1,412. The text has 1,180 bytes.
        $markup = str_repeat('<p a>', 25_000) . str_repeat('<!>', 25_000) . str_repeat('<pr></pr>', 25_000)
            . str_repeat('<p></p>', 25_000) . str_repeat('<p>', 3_735) . str_repeat('a', 295);

        yield 'memory with ignored end tags' => [
            $markup,
            "{$markup}g",
        ];
        yield 'names' => [
            self::repeat("<p a~=1 b~='2'>", 24_999) . '<p c>',
            self::repeat("<p a~=1 b~='2'>", 24_999) . '<p c d>',
        ];
        yield 'names in svg' => [
            '<svg>' . self::repeat('<g a~ b~/>', 24_999) . '</svg>',
            '<svg>' . self::repeat('<g a~ b~/>', 24_999) . '<g c/></svg>',
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ordinary(): iterable
    {
        $words = 'if (a <y ' . str_repeat('word ', 300);

        yield 'comment' => [
            "<!-- {$words} -->",
        ];
        yield 'comments after a long text' => [
            str_repeat('a', 800_000) . str_repeat('<!--x-->', 1_500) . '<b>end</b>',
        ];
        yield 'formatting elements around blocks' => [
            '<font face="a" size="2"><b>' . str_repeat('<div><p>a</p></div>', 10_000) . '</b></font>',
        ];
        yield 'formatting elements that are closed' => [
            str_repeat('<p><b title="a">a</b> b <i>c</i></p>', 10_000),
        ];
        yield 'icons with labels' => [
            str_repeat('<p><svg viewBox="0 0 8 8"><title>a &lt; b</title><path d="M0 0h1"></path></svg></p>', 10_000),
        ];
        yield 'image with a long description' => [
            "<img alt=\"{$words}\">",
        ];
        yield 'large data image' => [
            '<img src="data:image/png;base64,' . str_repeat('QUJD', 100_000) . '">',
        ];
        yield 'large script' => [
            '<script>' . str_repeat('if(a<b&&c>d){e="<p>"}', 10_000) . '</script>',
        ];
        yield 'large style sheet' => [
            '<style>' . str_repeat('a>b{color:red}', 10_000) . '</style>',
        ];
        yield 'large svg icon' => [
            '<svg>' . str_repeat('<path d="M0 0L1 1"/>', 10_000) . '</svg>',
        ];
        yield 'large table' => [
            '<table>' . str_repeat("<tr><td>a</td><td>b</td></tr>\n", 4_000) . '</table>',
        ];
        yield 'large table without optional end tags' => [
            '<table>' . str_repeat('<tr><td>a<td>b', 4_000) . '</table>',
        ];
        yield 'large page with a template in its head' => [
            '<!DOCTYPE html><html><head><template><svg><path d="M0 0"/></svg></template><style>a{}</style></head><body>'
                . str_repeat('<div><p>' . str_repeat('word ', 300) . "</p><!--a--><ul><li>a</li></ul></div>\n", 300)
                . str_repeat('<p>a</p>', 10_000) . '</body></html>',
        ];
        yield 'long text with signs' => [
            str_repeat('a < b & c ', 10_000),
        ];
        yield 'script' => [
            "<script>{$words}</script>",
        ];
        yield 'script string outside the exact part' => [
            "<select><p></p></select><script>'<i class=\\\"a b\\\">'</script>" . str_repeat('<p>a</p>', 5_000),
        ];
        yield 'style sheet' => [
            "<style>{$words}</style>",
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function rejected(): iterable
    {
        yield 'attributes in many root tags' => [
            self::repeat('<html a~ b~ c~ d~>', 100),
        ];
        yield 'attributes in many tags of a document' => [
            self::repeat('<body a~ b~ c~ d~>', 100),
        ];
        yield 'attributes of a tag after svg that ends itself' => [
            '<svg/><style><![CDATA[</style><p' . self::repeat(' a~=1', 256) . '>]]></style></svg>',
        ];
        yield 'attributes of a tag outside the exact part' => [
            '<template><p title=">"' . self::repeat(' a~="<"', 256) . '>',
        ];
        yield 'attributes of a tag that is not in svg any more' => [
            '<g><svg></g><style><![CDATA[</style><p' . self::repeat(' a~=1', 256) . '>]]></style></svg>',
        ];
        yield 'cells of a foreign element' => [
            '<svg>' . str_repeat('<td>', 40_000),
        ];
        yield 'elements of a select' => [
            '<select>' . str_repeat('<option>', 160_000) . '</select>',
        ];
        yield 'end tags that leave mathml' => [
            '<math>' . str_repeat('<mrow>', 15_000) . str_repeat('</mtd>', 15_000) . '</math>',
        ];
        yield 'formatting element in a definition' => [
            '<dl><dd><b title="' . str_repeat('a', 20_000) . '">' . str_repeat('<dt>x</dt>', 5_000) . '</b></dd></dl>',
        ];
        yield 'formatting element in a list item' => [
            '<ul><li><b title="' . str_repeat('a', 20_000) . '">' . str_repeat('<li>x</li>', 5_000) . '</b></li></ul>',
        ];
        yield 'formatting element with a long attribute' => [
            '<p><b title="' . str_repeat('a', 20_000) . '">' . str_repeat('<p>x', 5_000),
        ];
        yield 'formatting element with a long attribute that is closed' => [
            '<p><b title="' . str_repeat('a', 20_000) . '">' . str_repeat('<p>x</p>', 5_000) . '</b></p>',
        ];
        yield 'formatting element with a long attribute that is closed, around blocks' => [
            '<p><b title="' . str_repeat('a', 20_000) . '">' . str_repeat('<div>x</div>', 5_000) . '</b></p>',
        ];
        yield 'formatting element with a long attribute that is closed, outside the exact part' => [
            '<select><p></p></select><p title=">"><b title="' . str_repeat('a', 20_000) . '">'
                . str_repeat('<p>x</p>', 5_000) . '</b></p>',
        ];
        yield 'formatting element with a long style' => [
            '<p><b style="' . str_repeat('color:red;', 500) . '">' . str_repeat('<p>x', 20_000),
        ];
        yield 'formatting elements' => [
            '<p>' . self::repeat('<b title=~>', 800) . str_repeat('<p>x', 800),
        ];
        yield 'formatting elements that are closed' => [
            '<p>' . self::repeat('<i title=~>', 300) . str_repeat('<p>x</p>', 3_000) . str_repeat('</i>', 300) . '</p>',
        ];
        yield 'formatting elements hidden by comments' => [
            self::repeat('<b title=~><!--</b>-->', 800) . str_repeat('<p>x', 800),
        ];
        yield 'formatting elements hidden by svg' => [
            self::repeat('<svg><style><!--</style></svg></b>--></svg><b title=~>', 800) . str_repeat('<p>x', 800),
        ];
        yield 'formatting elements that are misnested' => [
            self::repeat('<b title=~><i title=~>', 600) . str_repeat('</i>x', 600),
        ];
        yield 'groups of options' => [
            str_repeat('<optgroup>', 30_000) . str_repeat('<li>', 30_000),
        ];
        yield 'links that get larger' => [
            '<p>' . self::repeat('<p><a title="' . str_repeat('a', 1_000) . '">', 2) . str_repeat('<p>x', 16_000)
                . '<a title="' . str_repeat('a', 4_000) . '">' . str_repeat('<p>x', 4_000)
                . '<a title="' . str_repeat('a', 16_000) . '">' . str_repeat('<p>x', 1_000)
                . '<a title="' . str_repeat('a', 64_000) . '">' . str_repeat('<p>x', 250),
        ];
        yield 'text after end tags of elements that ended' => [
            '<p>' . str_repeat('<span>', 5_000) . '<div></div>'
                . str_repeat('</span x=1>' . str_repeat('a', 100), 5_000) . '</p>',
        ];
        yield 'text after end tags of links that ended' => [
            str_repeat('<a>', 5_000) . str_repeat('</a x=1>' . str_repeat('a', 100), 5_000),
        ];
        yield 'text after end tags of list items outside the exact part' => [
            '<select><p></p></select>' . str_repeat('<li>', 40_000) . str_repeat('</li x=1>xxxxx', 40_000),
        ];
        yield 'text after end tags of options that ended' => [
            '<select>' . str_repeat('<option>', 5_000)
                . str_repeat('</option x=1>' . str_repeat('a', 100), 5_000) . '</select>',
        ];
        yield 'text between ignored tags' => [
            str_repeat('a<tr x=1>', 40_000),
        ];
        yield 'text between ignored tags, comments and null characters' => [
            str_repeat("</><!DOCTYPE>\0</x x=1>" . str_repeat('a', 100), 5_000),
        ];
        yield 'text in a table' => [
            '<table>' . str_repeat('a<!>', 31_000),
        ];
        yield 'text of spaces between templates after the head' => [
            '</head>' . str_repeat('<template x=1><i></i></template>          ', 20_000),
        ];
        yield 'text of spaces in a caption' => [
            '<table><caption>' . str_repeat('</tr x=1>          ', 20_000) . '</caption></table>',
        ];
        yield 'text of spaces in a table' => [
            '<table>' . str_repeat('<br x=1>          ', 20_000) . '</table>',
        ];
        yield 'text of spaces in a table with elements' => [
            '<table>' . str_repeat('<b x=1><i></i></b>          ', 20_000) . '</table>',
        ];
        yield 'unknown elements' => [
            self::repeat('<x~>a</x~>', 60_000),
        ];
    }

    /**
     * Repeats a pattern, replacing `~` with the number of the copy.
     */
    private static function repeat(string $pattern, int $count): string
    {
        $text = '';

        for ($i = 0; $i < $count; ++$i) {
            $text .= str_replace('~', (string) $i, $pattern);
        }

        return $text;
    }
}
