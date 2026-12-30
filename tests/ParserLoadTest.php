<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\html\purifier\ParserLoad;
use uiawesome\html\purifier\tests\provider\ParserLoadProvider;

/**
 * Unit tests for the limits of {@see ParserLoad}.
 *
 * {@see ParserLoadProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class ParserLoadTest extends TestCase
{
    #[DataProviderExternal(ParserLoadProvider::class, 'limits')]
    public function testAcceptsMarkupUpToTheLimit(string $atLimit, string $beyondLimit): void
    {
        self::assertFalse(
            ParserLoad::isExcessive($atLimit),
            'The limit itself must be accepted.',
        );
        self::assertTrue(
            ParserLoad::isExcessive($beyondLimit),
            'One step beyond the limit must be rejected.',
        );
    }

    #[DataProviderExternal(ParserLoadProvider::class, 'ordinary')]
    public function testAcceptsOrdinaryMarkup(string $html): void
    {
        self::assertFalse(
            ParserLoad::isExcessive($html),
            'The markup must be parsed.',
        );
    }

    #[DataProviderExternal(ParserLoadProvider::class, 'rejected')]
    public function testRejectsMarkupThatExhaustsTheParser(string $html): void
    {
        self::assertTrue(
            ParserLoad::isExcessive($html),
            'The markup must not be parsed.',
        );
    }
}
