<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use LogicException;
use PHPUnit\Framework\Attributes\Group;
use uiawesome\htmlpurifier\Css;
use uiawesome\htmlpurifier\exception\Message;
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\support\TestCase;
use uiawesome\htmlpurifier\Url;

use function hrtime;
use function str_repeat;
use function substr_count;

/**
 * Unit tests for the `style` attributes and `<style>` elements that {@see Purifier} writes.
 */
#[Group('html-purifier')]
final class PurifierStyleTest extends TestCase
{
    public function testDropsStyleSheetWithoutAcceptedRules(): void
    {
        self::assertFragment(
            'ab',
            'a<style>@import url(x.css);</style><style></style>b',
            new Policy()->withStyleBlocks('.content'),
        );
    }

    public function testKeepsScopedStyleSheet(): void
    {
        self::assertFragment(
            '<style media="print">.content p { color: red }</style><p>a</p>',
            '<style media="print" title="A" class="b" type="text/css" onload="x()">p { color: red; behavior: url(x) }'
            . '</style><p>a</p>',
            new Policy()->withStyleBlocks('.content'),
        );
    }

    public function testKeepsStyleSheetBetweenItsTexts(): void
    {
        self::assertFragment(
            'a<style>.content p { color: red }</style>b',
            'a<style>p { color: red }</style>b',
            new Policy()->withStyleBlocks('.content'),
        );
    }

    public function testRemovesAllStylesWithoutCssSanitizer(): void
    {
        self::assertFragment(
            '<p>a</p>',
            '<style>p { color: red }</style><p style="color: red">a</p>',
            new Policy()->withStyleBlocks('.content')->withCss(null),
        );
    }

    public function testRemovesStyleAttributeWithoutAcceptedDeclarations(): void
    {
        self::assertFragment(
            '<p>a</p><p>b</p>',
            '<p style="behavior: url(x.htc)">a</p><p style="">b</p>',
        );
    }

    public function testSanitizesRepeatedStyleOnce(): void
    {
        $style = str_repeat('color: red; ', 800);
        $time = hrtime(true);

        $output = new Purifier()->purify("<p><b style=\"{$style}\">" . str_repeat('<p>x', 100));

        self::assertSame(
            100,
            substr_count($output, '>x</b>'),
            'The element must be opened again in each paragraph.',
        );
        self::assertLessThan(
            1_000_000_000,
            hrtime(true) - $time,
            'The same value must not be sanitized again.',
        );
    }

    public function testSanitizesStyleAttribute(): void
    {
        self::assertFragment(
            '<img class="img-fluid" src="/storage/uploads/abc.jpeg" alt="abc.jpeg" style="width: 25%">',
            '<img class="img-fluid" src="/storage/uploads/abc.jpeg" alt="abc.jpeg" style="width: 25%; behavior: x;">',
        );
    }

    public function testStyleSheetCannotLeaveItsElement(): void
    {
        self::assertFragment(
            '<style>.content p::before { content: "\3c /style\3e \3c img src=x onerror=x()\3e " }</style>',
            '<style>p::before { content: "<\\/style><img src=x onerror=x()>" }</style>',
            new Policy()->withStyleBlocks('.content'),
        );
    }

    public function testThrowLogicExceptionWhenFragmentStylesHaveNoScope(): void
    {
        $purifier = new Purifier(new Policy()->withStyleBlocks());

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::STYLE_SCOPE_REQUIRED->getMessage(),
        );

        $purifier->purify('a');
    }

    public function testUsesTheUrlPolicyOfTheCssSanitizer(): void
    {
        $css = new Css(new Url()->withAllowedHosts(['ok.example']))->withUrls();

        $output = new Purifier(new Policy()
            ->withCss($css))
            ->purify(
                '<p style="background-image: url(https://ok.example/a.png)">a</p>'
                . '<p style="background-image: url(https://evil.example/a.png)">b</p>',
            );

        self::assertStringContainsString(
            'https://ok.example/a.png',
            $output,
            'The allowed host must be kept.',
        );
        self::assertStringNotContainsString(
            'evil.example',
            $output,
            'Any other host must be removed.',
        );
    }
}
