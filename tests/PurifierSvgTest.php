<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\html\purifier\{Policy, Purifier};
use uiawesome\html\purifier\tests\provider\PurifierSvgProvider;
use uiawesome\html\purifier\tests\support\TestCase;

use function htmlspecialchars;
use function libxml_clear_errors;
use function libxml_get_errors;
use function libxml_use_internal_errors;
use function str_repeat;

/**
 * Unit tests for the icons that {@see Purifier} keeps with {@see Policy::withSvgIcons()}.
 *
 * {@see PurifierSvgProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierSvgTest extends TestCase
{
    public function testCountsAnIconAsOneNestedElement(): void
    {
        self::assertFragment(
            '<div><p>a</p><svg><g><path></path></g></svg></div>',
            '<div><p>a<svg></svg></p><svg><g><path/></g></svg></div>',
            new Policy()->withMaxDepth(2)->withSvgIcons(),
        );
    }

    public function testDropsIconsByDefault(): void
    {
        $purifier = new Purifier(new Policy()->withForms());

        foreach (PurifierSvgProvider::icons() as [$html]) {
            self::assertStringNotContainsString(
                '<svg',
                $purifier->purify($html),
                "Icon of: {$html}",
            );
        }
    }

    public function testDropsIconsWhenTheElementIsRemoved(): void
    {
        self::assertFragment(
            'a<b>c</b>',
            'a<svg><title>b</title></svg><b>c</b>',
            new Policy()->withSvgIcons()->withoutElements('svg'),
        );
        self::assertFragment(
            'ac',
            'a<svg><title>b</title></svg><b>c</b>',
            new Policy()->withSvgIcons()->withOnlyElements(),
        );
        self::assertFragment(
            'a<svg><title>b</title></svg>c',
            'a<svg><title>b</title></svg><b>c</b>',
            new Policy()->withSvgIcons()->withOnlyElements('svg'),
        );
    }

    #[DataProviderExternal(PurifierSvgProvider::class, 'rejected')]
    public function testDropsIconThatTheSanitizerRejects(string $html): void
    {
        self::assertFragment(
            '<b>a</b>b',
            "<b>a</b>{$html}b",
            new Policy()->withSvgIcons(),
        );
    }

    #[DataProviderExternal(PurifierSvgProvider::class, 'icons')]
    public function testKeepsIcons(string $html, string $expected): void
    {
        $policy = new Policy()->withForms()->withSvgIcons();

        self::assertFragment(
            $expected,
            $html,
            $policy,
        );
        self::assertDocument(
            "<!DOCTYPE html><html><head><meta charset=\"utf-8\"></head><body>{$expected}</body></html>",
            $html,
            $policy,
        );
    }

    public function testLeavesNoErrorOfRejectedIcon(): void
    {
        $previous = libxml_use_internal_errors(true);

        libxml_clear_errors();

        try {
            new Purifier(new Policy()->withSvgIcons())->purify('<svg a:b="c"></svg>');

            self::assertSame(
                [],
                libxml_get_errors(),
                'The caller must not see the errors of an icon.',
            );
            self::assertTrue(
                libxml_use_internal_errors(),
                'The error mode of the caller must not change.',
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    #[DataProviderExternal(PurifierSvgProvider::class, 'hostile')]
    public function testRemovesHostileContentOfIcons(string $html, string $expected): void
    {
        $policy = new Policy()->withSvgIcons();

        self::assertFragment(
            $expected,
            $html,
            $policy,
        );
        self::assertDocument(
            "<!DOCTYPE html><html><head><meta charset=\"utf-8\"></head><body>{$expected}</body></html>",
            $html,
            $policy,
        );
    }

    public function testReturnsSourceAsTextWhenIconsMakeTheOutputTooLong(): void
    {
        $html = '<svg><style>.a{stroke-dasharray:none}</style>' . str_repeat('<g class="a"/>', 20) . '</svg>';

        $policy = new Policy()->withMaxLength(400)->withSvgIcons();

        self::assertFragment(
            htmlspecialchars($html, ENT_NOQUOTES),
            $html,
            $policy,
        );
        self::assertFragment(
            '<svg>' . str_repeat('<g stroke-dasharray="none"></g>', 12) . '</svg>',
            '<svg><style>.a{stroke-dasharray:none}</style>' . str_repeat('<g class="a"/>', 12) . '</svg>',
            $policy,
        );
    }

    public function testTakesTheTitleOfDocumentFromHtmlOnly(): void
    {
        self::assertDocument(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><svg><title>a</title></svg></body></html>',
            '<svg><title>a</title></svg>',
            new Policy()->withSvgIcons(),
        );
    }
}
