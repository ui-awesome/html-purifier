<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use PHPUnit\Framework\TestCase;
use uiawesome\html\purifier\MarkupOutline;
use uiawesome\html\purifier\tests\provider\MarkupOutlineProvider;

use function str_replace;

/**
 * Unit tests for the tags that {@see MarkupOutline} finds in markup.
 *
 * {@see MarkupOutlineProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class MarkupOutlineTest extends TestCase
{
    #[TestWith(['a<!--b--><i>', 5])]
    #[TestWith(['a<!--b--><i><template><!--c-->', 5])]
    #[TestWith(['<svg><p>', 0])]
    public function testFindsTheEndOfTheExactPart(string $html, int $expected): void
    {
        self::assertSame(
            $expected,
            new MarkupOutline($html)->exactLength,
            'The length must count the bytes of the outline.',
        );
    }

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

    #[DataProviderExternal(MarkupOutlineProvider::class, 'replaced')]
    public function testKeepsTheElementsThatItReplaces(string $html, string $expected): void
    {
        self::assertSame(
            $expected,
            str_replace(MarkupOutline::MARK, '#', new MarkupOutline($html)->replaced),
            'Replaced elements mismatch.',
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
