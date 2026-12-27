<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\htmlpurifier\MarkupOutline;
use uiawesome\htmlpurifier\tests\provider\MarkupOutlineProvider;

use function str_replace;

/**
 * Unit tests for the tags that {@see MarkupOutline} finds in markup.
 *
 * {@see MarkupOutlineProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class MarkupOutlineTest extends TestCase
{
    #[DataProviderExternal(MarkupOutlineProvider::class, 'inexact')]
    public function testKeepsMarkupWhoseTokensDependOnTheElementsAround(string $html, string $expected): void
    {
        $outline = new MarkupOutline($html);

        self::assertSame(
            $expected,
            self::readable($outline),
            'Outline mismatch.',
        );
        self::assertFalse(
            $outline->isExact,
            'The outline must not claim to be exact.',
        );
    }

    #[DataProviderExternal(MarkupOutlineProvider::class, 'exact')]
    public function testRemovesWhatIsNoTag(string $html, string $expected): void
    {
        $outline = new MarkupOutline($html);

        self::assertSame(
            $expected,
            self::readable($outline),
            'Outline mismatch.',
        );
        self::assertTrue(
            $outline->isExact,
            'The outline must be exact.',
        );
    }

    private static function readable(MarkupOutline $outline): string
    {
        return str_replace(MarkupOutline::MARK, '#', $outline->markup);
    }
}
