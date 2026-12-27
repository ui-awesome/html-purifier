<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use Closure;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PurifierIdProvider;
use uiawesome\htmlpurifier\tests\support\TestCase;

/**
 * Unit tests for the IDs and references that {@see Purifier} writes with {@see Policy::withIds()}.
 *
 * {@see PurifierIdProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierIdTest extends TestCase
{
    /**
     * @param Closure(Policy): Policy $configure
     */
    #[DataProviderExternal(PurifierIdProvider::class, 'ids')]
    public function testKeepsIdsAndTheirReferencesTogether(Closure $configure, string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
            $configure(new Policy()),
        );
    }

    public function testRepeatedIdsAreForgottenBetweenCalls(): void
    {
        $purifier = new Purifier(new Policy()->withIds());

        self::assertSame(
            '<p id="a"></p>',
            $purifier->purify('<p id="a"></p>'),
            'The ID must be kept.',
        );
        self::assertSame(
            '<p id="a"></p>',
            $purifier->purify('<p id="a"></p>'),
            'A call must not affect the next one.',
        );
    }
}
