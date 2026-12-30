<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\html\purifier\Css;
use uiawesome\html\purifier\exception\Message;
use uiawesome\html\purifier\tests\provider\CssStylesheetProvider;

use function str_repeat;

/**
 * Unit tests for the style sheets of {@see Css}.
 *
 * {@see CssStylesheetProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class CssStylesheetTest extends TestCase
{
    /**
     * Scope of the test cases.
     */
    private const string SCOPE = '.user-content';

    #[DataProviderExternal(CssStylesheetProvider::class, 'validScopes')]
    public function testAcceptsClassOrIdAsScope(string $scope): void
    {
        self::assertSame(
            "{$scope} p, {$scope} { color: red }",
            new Css()->stylesheet("p, {$scope} { color: red }", $scope),
            'The scope must be the ancestor of every other selector.',
        );
    }

    #[DataProviderExternal(CssStylesheetProvider::class, 'unscopableSelectors')]
    public function testDropsRulesThatReachOutsideTheScope(string $selector): void
    {
        self::assertSame(
            '.user-content b { color: red }',
            new Css()->stylesheet("{$selector} { color: red } b { color: red }", self::SCOPE),
            'The rule must be dropped as a whole.',
        );
        self::assertNotSame(
            '',
            new Css()->stylesheet("{$selector} { color: red }"),
            'The selector must be valid without a scope.',
        );
    }

    #[DataProviderExternal(CssStylesheetProvider::class, 'unsupportedSelectors')]
    public function testDropsRulesWithAnUnsupportedSelector(string $selector): void
    {
        self::assertSame(
            'b { color: red }',
            new Css()->stylesheet("{$selector} { color: red } b { color: red }"),
            'No part of the selector can survive.',
        );
        self::assertSame(
            '.user-content b { color: red }',
            new Css()->stylesheet("{$selector} { color: red } b { color: red }", self::SCOPE),
            'The scope cannot make the selector valid.',
        );
    }

    #[DataProviderExternal(CssStylesheetProvider::class, 'mediaQueries')]
    public function testMediaQueries(string $query, string|null $expected): void
    {
        $css = new Css();

        $sheet = $css->stylesheet("@media {$query} { a { color: red } }");

        self::assertSame(
            $expected === null ? '' : "@media {$expected} {\na { color: red }\n}",
            $sheet,
            'The query must be valid as a whole.',
        );
        self::assertSame(
            $sheet,
            $css->stylesheet($sheet),
            'The result must be stable.',
        );
    }

    public function testNestingLimitCountsBlocksAndFunctions(): void
    {
        $css = new Css();

        // The media rules and the style rule open one level each.
        $open = str_repeat('@media print{', 31);
        $close = str_repeat('}', 31);

        self::assertStringContainsString(
            'a { color: red }',
            $css->stylesheet("{$open}a{color:red}{$close}"),
            'A rule at the limit must survive.',
        );
        self::assertSame(
            '',
            $css->stylesheet("{$open}@media print{a{color:red}}{$close}"),
            'A rule beyond the limit must be dropped.',
        );
        $value = str_repeat('calc(', 32) . '1px' . str_repeat(')', 32);

        self::assertSame(
            'color: red',
            $css->declarations("color: red; width: calc({$value}); margin: 0"),
            'Content after a value beyond the limit must be dropped.',
        );
        self::assertSame(
            "width: {$value}; margin: 0",
            $css->declarations("width: {$value}; margin: 0"),
            'A value at the limit must survive.',
        );
    }

    public function testOutputStopsAtTheLimit(): void
    {
        // Each `<` grows from one to four bytes, so two complete rules exceed the limit.
        $css = new Css();

        $rule = 'a { content: "' . str_repeat('<', 16_381) . '" }';

        $result = $css->stylesheet("{$rule} {$rule} b { color: red }", self::SCOPE);

        self::assertSame(
            '.user-content a { content: "' . str_repeat('\3c ', 16_381) . '" }',
            $result,
            'Rules must be kept while they fit.',
        );
        self::assertSame(
            $result,
            $css->stylesheet($result, self::SCOPE),
            'A truncated result must be stable.',
        );
    }

    #[DataProviderExternal(CssStylesheetProvider::class, 'scopedSelectors')]
    public function testScopedSelectors(string $selector, string $expected): void
    {
        $css = new Css();

        self::assertSame(
            "{$expected} { color: red }",
            $css->stylesheet("{$selector}{color:red}", self::SCOPE),
            'The selector must be limited to the container.',
        );
        self::assertSame(
            "{$expected} { color: red }",
            $css->stylesheet("{$expected} { color: red }", self::SCOPE),
            'The scope must not be added twice.',
        );
    }

    #[DataProviderExternal(CssStylesheetProvider::class, 'selectors')]
    public function testSelectors(string $selector, string $expected): void
    {
        $css = new Css();

        self::assertSame(
            "{$expected} { color: red }",
            $css->stylesheet("{$selector}{color:red}"),
            'Every part of the selector must survive.',
        );
        self::assertSame(
            "{$expected} { color: red }",
            $css->stylesheet("{$expected} { color: red }"),
            'The result must be stable.',
        );
    }

    #[DataProviderExternal(CssStylesheetProvider::class, 'stylesheets')]
    public function testStylesheets(string $css, string $expected): void
    {
        self::assertSame(
            $expected,
            new Css()->stylesheet($css, self::SCOPE),
            'Exactly the supported rules must survive.',
        );
    }

    #[DataProviderExternal(CssStylesheetProvider::class, 'invalidScopes')]
    public function testThrowInvalidArgumentExceptionForScope(string $scope): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::STYLE_SCOPE_INVALID->getMessage($scope),
        );

        new Css()->stylesheet('', $scope);
    }
}
