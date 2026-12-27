<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PurifierTableProvider;
use uiawesome\htmlpurifier\tests\support\TestCase;

/**
 * Unit tests for the tables that {@see Purifier} writes.
 *
 * {@see PurifierTableProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierTableTest extends TestCase
{
    #[DataProviderExternal(PurifierTableProvider::class, 'tables')]
    public function testKeepsTheStructureThatTheParserBuilds(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }

    public function testRemovesPartsThatLoseTheirTable(): void
    {
        self::assertFragment(
            'a b',
            '<table><colgroup><col></colgroup><tr><td>a</td><td>b</td></tr></table>',
            new Policy()->withoutElements('table'),
        );
    }
}
