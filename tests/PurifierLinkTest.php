<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use Closure;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PurifierLinkProvider;
use uiawesome\htmlpurifier\tests\support\TestCase;

/**
 * Unit tests for the URL, `rel` and `target` of the links that {@see Purifier} writes.
 *
 * {@see PurifierLinkProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierLinkTest extends TestCase
{
    /**
     * @param Closure(Policy): Policy $configure
     */
    #[DataProviderExternal(PurifierLinkProvider::class, 'policies')]
    public function testAppliesTheLinkPolicy(Closure $configure, string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
            $configure(new Policy()),
        );
    }

    #[DataProviderExternal(PurifierLinkProvider::class, 'defaults')]
    public function testKeepsSafeLinks(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }
}
