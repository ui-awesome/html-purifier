<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use PHPUnit\Framework\Attributes\{CoversNothing, DataProviderExternal, Group};
use ReflectionMethod;
use uiawesome\html\purifier\{OrdinaryMarkup, ParserLoad, Policy, Purifier};
use uiawesome\html\purifier\tests\provider\PurifierHostileProvider;
use uiawesome\html\purifier\tests\support\TestCase;

use function hrtime;
use function intdiv;
use function memory_get_peak_usage;
use function memory_get_usage;
use function memory_reset_peak_usage;
use function str_repeat;
use function strlen;

/**
 * Tests for the time and memory that {@see Purifier} needs for hostile markup.
 *
 * They run the whole package for each input, so they do not count as coverage.
 *
 * {@see PurifierHostileProvider} for test case data providers.
 */
#[CoversNothing]
#[Group('html-purifier')]
final class PurifierHostileTest extends TestCase
{
    /**
     * Memory that a hostile input can take, besides the memory in use.
     */
    private const int MAX_BYTES = 256 * 1_048_576;
    /**
     * Time that a hostile input can take; the parser alone would need minutes or gigabytes for some of them.
     */
    private const int MAX_NANOSECONDS = 5_000_000_000;

    #[DataProviderExternal(PurifierHostileProvider::class, 'icons')]
    public function testHandlesHostileIconsInTimeAndMemory(string $html): void
    {
        self::assertBounded(
            new Purifier(new Policy()->withSvgIcons()),
            $html,
        );
    }

    #[DataProviderExternal(PurifierHostileProvider::class, 'hostile')]
    public function testHandlesHostileMarkupInTimeAndMemory(string $html): void
    {
        self::assertBounded(
            new Purifier(),
            $html,
        );
    }

    /**
     * Skipping the measurement must not let anything reach the parser that the measurement would refuse.
     */
    #[DataProviderExternal(PurifierHostileProvider::class, 'recognized')]
    public function testMeasurementAcceptsTheLargestRecognizedMarkup(string $unit): void
    {
        $html = str_repeat($unit, intdiv(OrdinaryMarkup::MAX_BYTES, strlen($unit)));

        self::assertTrue(
            OrdinaryMarkup::matches($html),
            'The markup must be recognized.',
        );
        self::assertFalse(
            new ReflectionMethod(ParserLoad::class, 'exceedsLimits')->invoke(null, $html),
            'The measured markup must be accepted, too.',
        );
    }

    /**
     * Asserts the time and memory of a fragment and a document, and that their results are cheap to purify again.
     */
    private static function assertBounded(Purifier $purifier, string $html): void
    {
        foreach ([$purifier->purify(...), $purifier->purifyDocument(...)] as $purify) {
            memory_reset_peak_usage();

            $memory = memory_get_usage();
            $time = hrtime(true);

            $output = $purify($html);

            self::assertLessThan(
                self::MAX_NANOSECONDS,
                hrtime(true) - $time,
                'The time must stay bounded.',
            );
            self::assertLessThan(
                self::MAX_BYTES,
                memory_get_peak_usage() - $memory,
                'The memory must stay bounded.',
            );
            self::assertFalse(
                ParserLoad::isExcessive($output),
                'The output must be cheap to parse.',
            );
            self::assertSame(
                $output,
                $purify($output),
                'A second pass must change nothing.',
            );
        }
    }
}
