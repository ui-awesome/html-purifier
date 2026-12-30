<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, RunInSeparateProcess};
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use uiawesome\html\purifier\Css;
use uiawesome\html\purifier\tests\provider\CssSecurityProvider;

use function array_column;
use function count;
use function implode;
use function ini_set;
use function intdiv;
use function preg_match_all;
use function preg_replace;
use function str_repeat;
use function strlen;

/**
 * Security tests for {@see Css} with hostile input.
 *
 * {@see CssSecurityProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class CssSecurityTest extends TestCase
{
    /**
     * Scope of the style sheets.
     */
    private const string SCOPE = '.user-content';

    #[DataProviderExternal(CssSecurityProvider::class, 'declarations')]
    public function testDeclarations(string $style, string $expected): void
    {
        self::assertSame(
            $expected,
            self::permissive()->declarations($style),
            'Only rebuilt declarations can remain.',
        );
    }

    #[DataProviderExternal(CssSecurityProvider::class, 'invalidUtf8')]
    public function testDropsInvalidUtf8(string $style): void
    {
        self::assertSame(
            '',
            new Css()->declarations($style),
            'The declaration list must be dropped as a whole.',
        );
        self::assertSame(
            '',
            new Css()->stylesheet("a { {$style} }"),
            'The style sheet must be dropped as a whole.',
        );
    }

    /**
     * Runs alone because PCRE applies its limits by other rules to the patterns that it has already compiled.
     */
    #[RunInSeparateProcess]
    public function testExhaustedPcreLimitDropsTheDeclarationThatWasNotRead(): void
    {
        ini_set('pcre.jit', '0');
        ini_set('pcre.backtrack_limit', '2000');

        self::assertSame(
            'color: red',
            new Css()->declarations('color: red; font-family: a ' . str_repeat('b', 5_000)),
            'The name that was read cannot stand for the whole value.',
        );
    }

    #[DataProviderExternal(CssSecurityProvider::class, 'repeatedConstructs')]
    public function testRepeatedConstructsLeaveNothing(string $construct): void
    {
        $css = self::permissive();

        $input = str_repeat($construct, intdiv(32_768, strlen($construct)));

        self::assertSame(
            '',
            $css->declarations($input) . $css->stylesheet($input, self::SCOPE),
            'Nothing valid is in the input.',
        );
    }

    #[DataProviderExternal(CssSecurityProvider::class, 'inputs')]
    public function testResultIsStableAndInert(string $input): void
    {
        self::assertInvariants($input);
    }

    public function testResultIsStableAndInertForRandomInput(): void
    {
        $fragments = [
            ...array_column(CssSecurityProvider::inputs(), 0),
            ' ',
            "\n",
            ':',
            ';',
            ',',
            '{',
            '}',
            '(',
            ')',
            '[',
            ']',
            '"',
            "'",
            '\\',
            '/',
            '*',
            '/*',
            '*/',
            '<',
            '>',
            '<!--',
            '-->',
            '@',
            '@media ',
            '#',
            '.',
            '-',
            '--',
            '+',
            '~',
            '!important',
            '%',
            "\0",
            'url(',
            'calc(',
            ':is(',
            'color:',
            '</style>',
            'red',
            '1px',
            'a',
            'body',
            '.user-content',
            "\u{FFFD}",
            'é',
        ];

        $randomizer = new Randomizer(new Mt19937(20_261_226));

        for ($i = 0; $i < 200; ++$i) {
            $parts = [];

            for ($length = $randomizer->getInt(1, 12); $length > 0; --$length) {
                $fragment = $fragments[$randomizer->getInt(0, count($fragments) - 1)] ?? '';
                $parts[] = $randomizer->getInt(0, 3) === 0
                    ? (string) preg_replace('~^.{0,' . $randomizer->getInt(0, 9) . '}~su', '', $fragment)
                    : $fragment;
            }

            self::assertInvariants(implode('', $parts));
        }
    }

    #[DataProviderExternal(CssSecurityProvider::class, 'stylesheets')]
    public function testStylesheets(string $css, string $expected): void
    {
        self::assertSame(
            $expected,
            self::permissive()->stylesheet($css),
            'Only rebuilt rules can remain.',
        );
    }

    /**
     * Checks that a result is written in the canonical form alone and that a second pass does not change it.
     */
    private static function assertInert(string $input, string $result, string $again): void
    {
        // Strings are inert because they hold no quote, backslash other than an escape, line feed, `<` or `>`.
        $outside = (string) preg_replace('~"[^"\n<>]*"~', '""', $result);

        self::assertSame(
            $result,
            $again,
            "The result must be stable for: {$input}",
        );
        self::assertDoesNotMatchRegularExpression(
            '~<|-->|[\x00-\x09\x0B-\x1F\x7F]|\\\\(?![0-9a-f]{1,2} )~',
            $result,
            "The result must hold no markup, control character or free escape for: {$input}",
        );
        self::assertDoesNotMatchRegularExpression(
            '~/\*|@(?!media )|url\((?!""\))|expression\(|behavior: |(?<![\w-])-(?:moz|ms|o|webkit)-[a-z-]+: |\'~i',
            $outside,
            "The result must hold no forbidden construct for: {$input}",
        );
        self::assertSame(
            preg_match_all('~[({\[]~', $outside),
            preg_match_all('~[)}\]]~', $outside),
            "Blocks must be balanced for: {$input}",
        );
    }

    private static function assertInvariants(string $input): void
    {
        foreach ([new Css(), self::permissive()] as $css) {
            $style = $css->declarations($input);

            self::assertInert(
                $input,
                $style,
                $css->declarations($style),
            );

            foreach (['', self::SCOPE] as $scope) {
                $sheet = $css->stylesheet($input, $scope);

                self::assertInert(
                    $input,
                    $sheet,
                    $css->stylesheet($sheet, $scope),
                );
            }
        }
    }

    /**
     * Returns an instance that accepts everything that can be enabled.
     */
    private static function permissive(): Css
    {
        return new Css()
            ->withAddedProperties(
                [
                    'filter',
                    'mask',
                    'position',
                    'top',
                ],
            )
            ->withCustomProperties()
            ->withImportant()
            ->withUrls();
    }
}
