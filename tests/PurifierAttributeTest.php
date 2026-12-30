<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\html\purifier\Purifier;
use uiawesome\html\purifier\tests\provider\PurifierAttributeProvider;
use uiawesome\html\purifier\tests\support\TestCase;

/**
 * Unit tests for the attribute names and values that {@see Purifier} keeps with the default policy.
 *
 * {@see PurifierAttributeProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierAttributeTest extends TestCase
{
    #[DataProviderExternal(PurifierAttributeProvider::class, 'names')]
    public function testKeepsAllowedNamesOnly(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }

    #[DataProviderExternal(PurifierAttributeProvider::class, 'values')]
    public function testNormalizesValuesByType(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }
}
