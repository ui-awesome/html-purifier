<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\PurifierHostileTest;

use function preg_replace_callback;
use function str_repeat;

/**
 * Data provider for {@see PurifierHostileTest} test cases.
 */
final class PurifierHostileProvider
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function hostile(): iterable
    {
        yield 'attributes in a select' => [
            '<select><option' . self::repeat(' a~=1', 32_000) . '></option></select>',
        ];
        yield 'attributes in mathml' => [
            '<math><mrow' . self::repeat(' a~=1', 32_000) . '></mrow></math>',
        ];
        yield 'attributes in svg' => [
            '<svg><g' . self::repeat(' a~=1', 32_000) . '></g></svg>',
        ];
        yield 'attributes of the root element' => [
            self::repeat('<html' . str_repeat(' a~', 120) . '>', 100),
        ];
        yield 'blocks that never close' => [
            str_repeat('<div>', 21_000),
        ];
        yield 'cells of a foreign element' => [
            '<svg>' . str_repeat('<td>', 21_000) . str_repeat('</x>', 21_000),
        ];
        yield 'end tags that leave mathml' => [
            '<math>' . str_repeat('<mrow>', 80_000) . str_repeat('</mtd>', 80_000) . '</math>',
        ];
        yield 'end tags that open an element' => [
            str_repeat('</p>', 1_000),
        ];
        yield 'formatting element with a long attribute' => [
            '<p><b title="' . str_repeat('a', 20_000) . '">' . str_repeat('<p>x', 5_000),
        ];
        yield 'formatting element with a long attribute of quotes' => [
            "<p><b title='" . str_repeat('"', 5_000) . "'>" . str_repeat('<p>x', 300),
        ];
        yield 'formatting element with a long attribute that is closed' => [
            '<p><b title="' . str_repeat('a', 20_000) . '">' . str_repeat('<p>x</p>', 5_000) . '</b></p>',
        ];
        yield 'formatting element with a long attribute that is removed' => [
            '<p><font face="' . str_repeat('a', 20_000) . '">' . str_repeat('<p>x', 5_000),
        ];
        yield 'formatting element with a long style' => [
            '<p><b style="' . str_repeat('color:red;', 500) . '">' . str_repeat('<p>x', 1_000),
        ];
        yield 'groups of options' => [
            str_repeat('<optgroup>', 21_000) . str_repeat('<li>', 21_000),
        ];
        yield 'links in links' => [
            str_repeat('<a href=x>' . str_repeat('<div>', 60) . '<a href=y>t', 20),
        ];
        yield 'small elements' => [
            str_repeat('<img>', 1_000),
        ];
        yield 'tables that never close' => [
            str_repeat('<table><tr><td>', 21_000),
        ];
        yield 'text after end tags of list items' => [
            '<select><p></p></select>' . str_repeat('<li>', 40_000) . str_repeat('</li x=1>xxxxx', 40_000),
        ];
        yield 'text around line breaks' => [
            str_repeat('&#13;<p>', 1_000),
        ];
        yield 'text around line breaks of a table' => [
            '<table>' . str_repeat('<br x=1>          ', 40_000) . '</table>',
        ];
        yield 'text in a table' => [
            '<table>' . str_repeat('a<!>', 31_000),
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function icons(): iterable
    {
        $long = 'M0 0' . str_repeat('L1 1', 4_095);

        yield 'attributes in an icon' => [
            '<svg>' . str_repeat('<g' . self::repeat(' a~=1', 255) . '></g>', 500) . '</svg>',
        ];
        yield 'class rules that make icons grow' => [
            self::repeat(
                '<svg width=~><style>.a{stroke-dasharray:' . str_repeat('1.' . str_repeat('1', 29) . ' ', 32) . '}</style>'
                . str_repeat('<g class="a"></g>', 250) . '</svg>',
                180,
            ),
        ];
        yield 'elements that php cannot write' => [
            '<svg>' . str_repeat('<g>', 95_000) . str_repeat('</g>', 95_000) . '</svg>',
        ];
        yield 'icon of a million characters' => [
            '<svg><title>' . str_repeat('&', 1_000_000) . '</title></svg>',
        ];
        yield 'icons between line breaks' => [
            self::repeat('&#13;<svg width=~></svg>', 8_000),
        ];
        yield 'icons in formatting elements' => [
            self::repeat('<b><i><svg width=~></svg></i></b>', 8_000),
        ];
        yield 'icons in formatting elements that are opened again' => [
            '<p><b><i><u><em>' . self::repeat('<p><svg width=~></svg></p>', 4_000),
        ];
        yield 'icons that are rejected at their end' => [
            self::repeat(
                '<svg width=~>' . str_repeat('<g></g>', 4_000) . '<g a:b=c></g></svg>',
                20,
            ),
        ];
        yield 'icons that end themselves' => [
            self::repeat('<svg width=~ />', 8_000),
        ];
        yield 'icons with the longest paths' => [
            self::repeat('<svg width=~>' . str_repeat("<path d=\"{$long}\"></path>", 15) . '</svg>', 4),
        ];
        yield 'template that php cannot write' => [
            '<svg><desc>' . str_repeat('<template>', 9_000),
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function recognized(): iterable
    {
        yield 'attributes' => [
            '<p a b c d e f g h i j k l m n o p>',
        ];
        yield 'elements' => [
            '<b></b>',
        ];
        yield 'elements that never close' => [
            '<q>',
        ];
        yield 'empty style sheets and end tags' => [
            '<style a></style>' . str_repeat('</p>', 13),
        ];
        yield 'end tags' => [
            '</p>',
        ];
        yield 'links in a formatting element' => [
            '<strong>' . str_repeat('<a></a>', 2_000) . '</strong>',
        ];
        yield 'table parts' => [
            '<table>' . str_repeat('</tr>', 100) . '</table>',
        ];
    }

    /**
     * Repeats a pattern, replacing `~` with a new number each time.
     */
    private static function repeat(string $pattern, int $count): string
    {
        $text = str_repeat($pattern, $count);

        $number = 0;

        return preg_replace_callback(
            '~\~~',
            static function () use (&$number): string {
                return (string) $number++;
            },
            $text,
        ) ?? '';
    }
}
