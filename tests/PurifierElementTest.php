<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PurifierElementProvider;
use uiawesome\htmlpurifier\tests\support\TestCase;

/**
 * Unit tests for the elements and text that {@see Purifier} keeps with the default policy.
 *
 * {@see PurifierElementProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierElementTest extends TestCase
{
    #[DataProviderExternal(PurifierElementProvider::class, 'dropped')]
    public function testDropsElementWithItsContent(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }

    #[DataProviderExternal(PurifierElementProvider::class, 'kept')]
    public function testKeepsHtml5ElementsUnchanged(string $html): void
    {
        self::assertFragment(
            $html,
            $html,
        );
    }

    #[DataProviderExternal(PurifierElementProvider::class, 'whitespace')]
    public function testKeepsLineFeedsThatTheParserIgnores(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }

    public function testKeepsWordsApartWhenOnlyTheTableIsRemoved(): void
    {
        self::assertFragment(
            'a b c',
            '<table><caption>a</caption><tr><td>b</td><td>c</td></tr></table>',
            new Policy()->withoutElements('table'),
        );
    }

    #[DataProviderExternal(PurifierElementProvider::class, 'separated')]
    public function testKeepsWordsOfRemovedBlocksApart(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
            new Policy()->withOnlyElements('b', 'br', 'img', 'p', 'pre', 'span'),
        );
    }

    #[DataProviderExternal(PurifierElementProvider::class, 'text')]
    public function testNormalizesText(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }

    #[DataProviderExternal(PurifierElementProvider::class, 'unwrapped')]
    public function testUnwrapsElementAndKeepsItsContent(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }
}
