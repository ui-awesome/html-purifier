<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\htmlpurifier\MarkupOutline;
use uiawesome\htmlpurifier\OrdinaryMarkup;
use uiawesome\htmlpurifier\TagBalance;
use uiawesome\htmlpurifier\tests\provider\OrdinaryMarkupProvider;

use function str_repeat;

/**
 * Unit tests for the markup that {@see OrdinaryMarkup} recognizes.
 *
 * {@see OrdinaryMarkupProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class OrdinaryMarkupTest extends TestCase
{
    #[DataProviderExternal(OrdinaryMarkupProvider::class, 'measured')]
    public function testLeavesOtherMarkupToBeMeasured(string $html): void
    {
        self::assertFalse(
            OrdinaryMarkup::matches($html),
            'The markup must be measured.',
        );
    }

    #[DataProviderExternal(OrdinaryMarkupProvider::class, 'ordinary')]
    public function testRecognizesMarkupThatOpensNoElementAgain(string $html): void
    {
        self::assertTrue(
            OrdinaryMarkup::matches($html),
            'The markup must be recognized.',
        );

        $outline = new MarkupOutline($html);

        self::assertTrue(
            $outline->isExact,
            'The tokenizer must have only one way to read it.',
        );
        self::assertSame(
            0,
            new TagBalance($outline)->copiedBytes(),
            'The parser must have nothing to copy.',
        );
    }

    public function testRecognizesMarkupUpToTheLargestLength(): void
    {
        $html = str_repeat('a', OrdinaryMarkup::MAX_BYTES);

        self::assertTrue(
            OrdinaryMarkup::matches($html),
            'The largest length must be recognized.',
        );
        self::assertFalse(
            OrdinaryMarkup::matches("{$html}a"),
            'Longer markup must be measured.',
        );
    }
}
