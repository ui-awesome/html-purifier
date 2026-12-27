<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use RuntimeException;
use uiawesome\htmlpurifier\exception\Message;
use uiawesome\htmlpurifier\MarkupOutline;
use uiawesome\htmlpurifier\TagBalance;
use uiawesome\htmlpurifier\tests\provider\TagBalanceProvider;

use function str_repeat;

/**
 * Unit tests for the cost that {@see TagBalance} gives to unmatched tags.
 *
 * {@see TagBalanceProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class TagBalanceTest extends TestCase
{
    #[DataProviderExternal(TagBalanceProvider::class, 'shallow')]
    public function testAcceptsElementsThatDoNotNest(string $html): void
    {
        self::assertSame(
            0,
            new TagBalance(new MarkupOutline($html))->copiedBytes(),
            'The markup must be measured.',
        );
    }

    #[DataProviderExternal(TagBalanceProvider::class, 'limits')]
    public function testAcceptsNestingUpToTheLimit(string $html, string $deeper, int $expected): void
    {
        self::assertSame(
            $expected,
            new TagBalance(new MarkupOutline($html))->copiedBytes(),
            'The limit itself must be accepted.',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            Message::MARKUP_NESTED_TOO_DEEPLY->getMessage(),
        );

        new TagBalance(new MarkupOutline($deeper));
    }

    #[DataProviderExternal(TagBalanceProvider::class, 'copied')]
    public function testCountsFormattingElementsThatAreOpenedAgain(string $html, int $expected): void
    {
        self::assertSame(
            $expected,
            new TagBalance(new MarkupOutline($html))->copiedBytes(),
            'Copied bytes mismatch.',
        );
    }

    #[DataProviderExternal(TagBalanceProvider::class, 'merged')]
    public function testCountsTextThatIsMerged(string $html, int $expected): void
    {
        self::assertSame(
            $expected,
            new TagBalance(new MarkupOutline($html))->mergedBytes(),
            'Merged bytes mismatch.',
        );
    }

    public function testMeasuresTagUpToItsMaximumLength(): void
    {
        $tag = static fn(int $length): string => '<select><p><b "' . str_repeat('x', $length - 3) . '>';

        self::assertSame(
            0,
            new TagBalance(new MarkupOutline($tag(4_096)))->copiedBytes(),
            'The tag must be measured.',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            Message::TAG_END_OUT_OF_REACH->getMessage('b'),
        );

        new TagBalance(new MarkupOutline($tag(4_097)));
    }

    #[DataProviderExternal(TagBalanceProvider::class, 'deep')]
    public function testThrowRuntimeExceptionForDeeplyNestedElements(string $html): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            Message::MARKUP_NESTED_TOO_DEEPLY->getMessage(),
        );

        new TagBalance(new MarkupOutline($html));
    }
}
