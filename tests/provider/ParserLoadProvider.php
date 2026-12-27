<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\provider;

use uiawesome\htmlpurifier\tests\ParserLoadTest;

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
        yield 'attributes in all root tags' => [
            self::repeat('<html a~ b~ c=1>', 50) . '<BODY' . self::repeat(' a~', 105) . '>',
            self::repeat('<html a~ b~ c=1>', 50) . '<BODY' . self::repeat(' a~', 106) . '>',
        ];

        // Bytes for each unit with its tags: 1,270, 1,154, 1,536, 2,428 and 1,012. The text has 880 bytes.
        $markup = str_repeat('<p a>', 30_000) . str_repeat('<!>', 30_000) . str_repeat('<pr></pr>', 30_000)
            . str_repeat('<p></p>', 30_000) . str_repeat('<p>', 8_260) . str_repeat('a', 220);

        yield 'memory' => [
            $markup,
            "{$markup}g",
        ];
        yield 'names' => [
            self::repeat("<p a~=1 b~='2'>", 24_999) . '<p c>',
            self::repeat("<p a~=1 b~='2'>", 24_999) . '<p c d>',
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
        yield 'long text with signs' => [
            str_repeat('a < b & c ', 10_000),
        ];
        yield 'script' => [
            "<script>{$words}</script>",
        ];
        yield 'script string outside the exact part' => [
            "<template></template><script>'<i class=\\\"a b\\\">'</script>" . str_repeat('<p>a</p>', 5_000),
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
        yield 'attributes of a tag outside the exact part' => [
            '<template><p title=">"' . self::repeat(' a~="<"', 256) . '>',
        ];
        yield 'cells of a foreign element' => [
            '<svg>' . str_repeat('<td>', 40_000),
        ];
        yield 'formatting element with a long attribute' => [
            '<p><b title="' . str_repeat('a', 20_000) . '">' . str_repeat('<p>x', 5_000),
        ];
        yield 'formatting element with a long style' => [
            '<p><b style="' . str_repeat('color:red;', 500) . '">' . str_repeat('<p>x', 20_000),
        ];
        yield 'formatting elements' => [
            '<p>' . self::repeat('<b title=~>', 800) . str_repeat('<p>x', 800),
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
        yield 'text between ignored tags' => [
            str_repeat('a<tr x=1>', 40_000),
        ];
        yield 'text in a table' => [
            '<table>' . str_repeat('a<!>', 31_000),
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
