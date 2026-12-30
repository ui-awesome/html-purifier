<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use Closure;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\html\purifier\{Policy, Purifier};
use uiawesome\html\purifier\tests\provider\PurifierDocumentProvider;
use uiawesome\html\purifier\tests\support\TestCase;

/**
 * Unit tests for the whole documents that {@see Purifier} writes.
 *
 * {@see PurifierDocumentProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierDocumentTest extends TestCase
{
    /**
     * @param Closure(Policy): Policy $configure
     */
    #[DataProviderExternal(PurifierDocumentProvider::class, 'documents')]
    public function testWritesSafeDocument(Closure $configure, string $html, string $expected): void
    {
        self::assertDocument(
            $expected,
            $html,
            $configure(new Policy()),
        );
    }
}
