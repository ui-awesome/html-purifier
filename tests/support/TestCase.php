<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\support;

use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;

/**
 * Base test case with the assertions that every purified fragment and document must meet.
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    /**
     * Asserts the exact output of a document, and that purifying the output again changes nothing.
     *
     * @param string $expected Expected markup.
     * @param string $html Untrusted document.
     * @param Policy $policy Policy of the purifier.
     */
    protected static function assertDocument(string $expected, string $html, Policy $policy = new Policy()): void
    {
        $purifier = new Purifier($policy);

        self::assertSame(
            $expected,
            $purifier->purifyDocument($html),
            'Purified document mismatch.',
        );
        self::assertSame(
            $expected,
            $purifier->purifyDocument($expected),
            'A second pass must change nothing.',
        );
    }
    /**
     * Asserts the exact output of a fragment, and that purifying the output again changes nothing.
     *
     * @param string $expected Expected markup.
     * @param string $html Untrusted fragment.
     * @param Policy $policy Policy of the purifier.
     */
    protected static function assertFragment(string $expected, string $html, Policy $policy = new Policy()): void
    {
        $purifier = new Purifier($policy);

        self::assertSame(
            $expected,
            $purifier->purify($html),
            'Purified fragment mismatch.',
        );
        self::assertSame(
            $expected,
            $purifier->purify($expected),
            'A second pass must change nothing.',
        );
    }
}
