<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\provider;

use Closure;
use uiawesome\htmlpurifier\Pattern;
use uiawesome\htmlpurifier\tests\PatternTest;

/**
 * Data provider for {@see PatternTest} test cases.
 */
final class PatternProvider
{
    /**
     * @return array<string, array{Closure(): mixed}>
     */
    public static function calls(): array
    {
        return [
            'all' => [static fn(): array => Pattern::all('~(?:a|b)*d~', 'ababcd')],
            'count' => [static fn(): int => Pattern::count('~(?:a|b)*d~', 'ababcd')],
            'replace' => [static fn(): string => Pattern::replace('~(?:a|b)*d~', static fn(): string => '', 'ababcd')],
        ];
    }
}
