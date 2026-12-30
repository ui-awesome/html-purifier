<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use function array_pad;
use function bin2hex;
use function count;
use function explode;
use function implode;
use function ltrim;
use function pack;
use function preg_match;
use function preg_match_all;
use function preg_replace;
use function rtrim;
use function str_ends_with;
use function str_split;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function usort;

/**
 * Validates URL hosts and writes them in the form a browser reads them.
 *
 * Accepts registered names, IPv4 dotted quads and bracketed IPv6 literals. Non-ASCII names are not converted to
 * punycode. Characters that a browser would map to ASCII or ignore, and ACE labels that decode to ASCII, are rejected.
 *
 * @see https://url.spec.whatwg.org/#host-parsing
 */
final class UrlHost
{
    /**
     * Letters, marks and digits that the IDNA mapping of browsers turns into ASCII or removes.
     *
     * @see https://www.unicode.org/reports/tr46/
     */
    private const string COMPATIBILITY = '/[\x{AA}\x{BA}\x{132}\x{133}\x{13F}\x{140}\x{149}\x{17F}\x{1C4}-\x{1CC}'
        . '\x{1F1}-\x{1F3}\x{2B0}-\x{2B8}\x{2E0}-\x{2E4}\x{34F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}'
        . '\x{1D2C}-\x{1D6A}\x{1D78}\x{1D9B}-\x{1DBF}\x{1E9A}\x{2071}\x{207F}\x{2090}-\x{209C}\x{2100}-\x{214F}'
        . '\x{2C7C}\x{2C7D}\x{3164}\x{A69C}\x{A69D}\x{A770}\x{A7F1}-\x{A7F4}\x{A7F8}\x{A7F9}\x{AB5C}-\x{AB5F}'
        . '\x{FB00}-\x{FB06}\x{FE00}-\x{FE0F}\x{FF00}-\x{FFEF}\x{10780}-\x{107BF}\x{1CCF0}-\x{1CCF9}'
        . '\x{1D400}-\x{1D7FF}\x{1FBF0}-\x{1FBF9}\x{E0100}-\x{E01EF}]/u';
    /**
     * ACE label with an empty encoded part, which a browser reads as plain ASCII: `xn--evil-` becomes `evil`.
     */
    private const string HOLLOW_ACE = '/(?:\A|\.)xn--(?:[^.]*-)?(?![^.])/';
    /**
     * Dotted-quad IPv4 address without leading zeros.
     */
    private const string IPV4 = '(?:(?:25[0-5]|2[0-4][0-9]|1[0-9][0-9]|[1-9]?[0-9])\.){3}'
        . '(?:25[0-5]|2[0-4][0-9]|1[0-9][0-9]|[1-9]?[0-9])';
    /**
     * Registered name of at most 253 characters, with labels of at most 63 and an optional trailing dot.
     */
    private const string NAME = '/\A(?=.{1,253}\.?\z)[-_\p{L}\p{M}\p{Nd}]{1,63}+(?:\.[-_\p{L}\p{M}\p{Nd}]{1,63}+)*+'
        . '\.?\z/u';
    /**
     * Last label that makes a browser read the whole host as an IPv4 address.
     */
    private const string NUMERIC = '/(?:\A|\.)(?:[0-9]++|0x[0-9a-f]*+)\.?\z/';

    /**
     * Returns the normalized form of a host.
     *
     * ASCII letters are lowercased and an IPv6 literal is written in its compressed form.
     *
     * @param string $host Host as written in a URL, without userinfo and port.
     *
     * @return string|null Normalized host, or `null` when the host is not valid.
     */
    public static function parse(string $host): string|null
    {
        $host = strtolower($host);

        if (str_starts_with($host, '[')) {
            return str_ends_with($host, ']') ? self::ipv6(substr($host, 1, -1)) : null;
        }

        if (preg_match(self::NUMERIC, $host) === 1) {
            return preg_match('/\A' . self::IPV4 . '\z/', $host) === 1 ? $host : null;
        }

        $valid = preg_match(self::NAME, $host) === 1
            && preg_match(self::COMPATIBILITY, $host) === 0
            && preg_match(self::HOLLOW_ACE, $host) === 0;

        return $valid
            ? $host
            : null;
    }

    /**
     * Validates an IPv6 address and compresses its longest run of zero groups.
     */
    private static function ipv6(string $address): string|null
    {
        if (preg_match('/\A(.*:)(' . self::IPV4 . ')\z/', $address, $matches) === 1) {
            $words = str_split(bin2hex(pack('C4', ...explode('.', $matches[2]))), 4);
            $address = $matches[1] . implode(':', $words);
        }

        $halves = explode('::', $address, 2);

        $groups = $halves[0] === '' ? [] : explode(':', $halves[0]);

        if (isset($halves[1])) {
            $tail = $halves[1] === '' ? [] : explode(':', $halves[1]);

            // The `::` stands for at least one group of zeros.
            if (count($groups) + count($tail) > 7) {
                return null;
            }

            $groups = [
                ...array_pad($groups, 8 - count($tail), '0'),
                ...$tail,
            ];
        }

        $hex = implode(':', $groups);

        if (preg_match('/\A[0-9a-f]{1,4}(?::[0-9a-f]{1,4}){7}\z/', $hex) !== 1) {
            return null;
        }

        $hex = preg_replace('/\b0{1,3}(?=[0-9a-f])/', '', $hex) ?? '';

        preg_match_all('/\b0(?::0)+\b/', $hex, $matches, PREG_OFFSET_CAPTURE);

        $runs = $matches[0];

        // The sort is stable, so the first of the longest runs comes first.
        usort($runs, static fn(array $first, array $second): int => strlen($second[0]) <=> strlen($first[0]));

        if (isset($runs[0])) {
            [$run, $offset] = $runs[0];

            $hex = rtrim(substr($hex, 0, $offset), ':') . '::' . ltrim(substr($hex, $offset + strlen($run)), ':');
        }

        return "[{$hex}]";
    }
}
