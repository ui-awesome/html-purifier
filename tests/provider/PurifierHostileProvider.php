<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\provider;

use uiawesome\htmlpurifier\tests\PurifierHostileTest;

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
