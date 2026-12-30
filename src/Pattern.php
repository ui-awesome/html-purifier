<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use Closure;
use RuntimeException;
use uiawesome\html\purifier\exception\Message;

use function preg_last_error_msg;
use function preg_match_all;
use function preg_replace_callback;

/**
 * Runs regular expressions whose failure must not be mistaken for "no match".
 *
 * PCRE gives up on a subject that exceeds its limits, and untrusted input can be chosen to exceed them.
 */
final class Pattern
{
    /**
     * Returns the matches of a pattern.
     *
     * @throws RuntimeException If PCRE gives up.
     *
     * @return array Matches in order.
     *
     * @phpstan-return list<string>
     */
    public static function all(string $pattern, string $subject): array
    {
        return preg_match_all($pattern, $subject, $matches) === false
            ? self::fail()
            : $matches[0] ?? [];
    }

    /**
     * Returns the number of matches of a pattern.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    public static function count(string $pattern, string $subject): int
    {
        $count = preg_match_all($pattern, $subject);

        return $count === false
            ? self::fail()
            : $count;
    }

    /**
     * Replaces the matches of a pattern with the result of a callback.
     *
     * @param Closure $callback Receives the groups of a match; a group that takes no part in it is `null`.
     *
     * @phpstan-param Closure(array<string|null>): string $callback
     *
     * @throws RuntimeException If PCRE gives up.
     */
    public static function replace(string $pattern, Closure $callback, string $subject): string
    {
        return preg_replace_callback($pattern, $callback, $subject, flags: PREG_UNMATCHED_AS_NULL) ?? self::fail();
    }

    /**
     * Reports that PCRE gave up.
     *
     * @throws RuntimeException Always.
     */
    private static function fail(): never
    {
        throw new RuntimeException(
            Message::REGULAR_EXPRESSION_FAILED->getMessage(preg_last_error_msg()),
        );
    }
}
