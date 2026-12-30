<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use InvalidArgumentException;
use uiawesome\html\purifier\exception\Message;

use function array_map;
use function array_pop;
use function array_shift;
use function array_slice;
use function base64_decode;
use function base64_encode;
use function count;
use function end;
use function explode;
use function implode;
use function in_array;
use function ltrim;
use function preg_match;
use function preg_quote;
use function preg_replace_callback;
use function rawurlencode;
use function rtrim;
use function str_replace;
use function str_starts_with;
use function strcspn;
use function strlen;
use function strncasecmp;
use function strtolower;
use function substr;
use function trim;

/**
 * Validates and normalizes a URL taken from untrusted markup, reading it the way a browser does.
 *
 * The input is the attribute value after the HTML parser decoded its character references, and the result is plain text
 * that still needs escaping for its destination. Surrounding spaces and control characters are stripped, tabs and line
 * breaks removed, backslashes of hierarchical URLs turned into slashes, and userinfo dropped. Instances are immutable.
 *
 * @see https://url.spec.whatwg.org/
 */
final class Url
{
    /**
     * Schemes allowed for {@see UrlKind::NAVIGATION} until {@see withNavigationSchemes()} replaces them.
     */
    public const array DEFAULT_NAVIGATION_SCHEMES = [
        'http',
        'https',
        'mailto',
        'tel',
        'sms',
    ];
    /**
     * Schemes allowed for {@see UrlKind::RESOURCE} until {@see withResourceSchemes()} replaces them.
     */
    public const array DEFAULT_RESOURCE_SCHEMES = [
        'http',
        'https',
    ];
    /**
     * Userinfo, host and port of an authority. The host starts after the last `@`, and leading zeros of the port and
     * ports above 65535 are not captured.
     */
    private const string AUTHORITY = '/\A(?:.*@)?(\[[^\[\]@]*\]|[^:@\[\]]*)(?::(?:0*('
        . '[0-9]{1,4}|[1-5][0-9]{4}|6[0-4][0-9]{3}|65[0-4][0-9]{2}|655[0-2][0-9]|6553[0-5]'
        . '))?)?\z/';
    /**
     * Ports that a browser leaves out of a URL.
     */
    private const array DEFAULT_PORTS = [
        'ftp' => '21',
        'http' => '80',
        'https' => '443',
        'ws' => '80',
        'wss' => '443',
    ];
    /**
     * Schemes that run code, embed a document or reach browser internals, which no configuration can allow.
     */
    private const array FORBIDDEN_SCHEMES = [
        'about',
        'blob',
        'chrome',
        'chrome-extension',
        'data',
        'filesystem',
        'jar',
        'javascript',
        'livescript',
        'mhtml',
        'mk',
        'moz-extension',
        'ms-its',
        'res',
        'resource',
        'vbscript',
        'view-source',
        'wyciwyg',
    ];
    /**
     * Magic number of each image type that a `data:` URL can carry.
     */
    private const array IMAGE_SIGNATURES = [
        'avif' => '/\A.{4}ftypavi[fs]/s',
        'gif' => '/\AGIF8[79]a/',
        'jpeg' => '/\A\xFF\xD8\xFF/',
        'png' => '/\A\x89PNG\r\n\x1A\n/',
        'webp' => '/\ARIFF.{4}WEBP/s',
    ];
    /**
     * Schemes for which a browser requires an authority and reads backslashes as slashes.
     */
    private const array SPECIAL_SCHEMES = [
        'file',
        'ftp',
        'http',
        'https',
        'ws',
        'wss',
    ];

    /**
     * Host patterns that absolute URLs must match, per {@see UrlKind} name; empty allows every host.
     *
     * @phpstan-var array{NAVIGATION: list<string>, RESOURCE: list<string>}
     */
    private array $allowedHosts = [
        'NAVIGATION' => [],
        'RESOURCE' => [],
    ];
    /**
     * Scheme, authority, path and query of the base URL.
     *
     * @phpstan-var array{string, string, string, string}|null
     */
    private array|null $base = null;
    /**
     * Host patterns that are rejected, per {@see UrlKind} name.
     *
     * @phpstan-var array{NAVIGATION: list<string>, RESOURCE: list<string>}
     */
    private array $blockedHosts = [
        'NAVIGATION' => [],
        'RESOURCE' => [],
    ];
    /**
     * Maximum length of a `data:` URL, or `null` to reject them all.
     */
    private int|null $maxDataLength = null;
    /**
     * Maximum length of any other URL.
     */
    private int $maxLength = 8_192;
    /**
     * Whether references without a scheme or host are accepted.
     */
    private bool $relativeUrls = true;
    /**
     * Allowed schemes, per {@see UrlKind} name.
     *
     * @phpstan-var array{NAVIGATION: list<string>, RESOURCE: list<string>}
     */
    private array $schemes = [
        'NAVIGATION' => self::DEFAULT_NAVIGATION_SCHEMES,
        'RESOURCE' => self::DEFAULT_RESOURCE_SCHEMES,
    ];

    /**
     * Returns the host that a URL points to.
     *
     * Reads `file`, `ftp`, `http`, `https`, `ws`, `wss` and protocol-relative URLs, whether or not the configured
     * schemes and host rules allow them. The base URL does not apply.
     *
     * @param string $url Untrusted URL.
     *
     * @return string|null Host with ASCII letters in lowercase, without a trailing dot and with the brackets of an IPv6
     * literal, or `null` for relative, opaque, hostless and malformed URLs.
     */
    public function host(string $url): string|null
    {
        $url = self::clean($url);

        if ($url === null || strlen($url) > $this->maxLength) {
            return null;
        }

        $scheme = self::scheme($url) ?? '';

        if ($scheme !== '') {
            if (!in_array($scheme, self::SPECIAL_SCHEMES, true)) {
                return null;
            }

            $url = substr($url, strlen($scheme) + 1);
        }

        $host = rtrim(self::split($scheme, $url)[0] ?? '', '.');

        return $host === '' ? null : $host;
    }

    /**
     * Returns the normalized form of an allowed URL.
     *
     * A reference without a scheme is kept relative unless a base URL is set. A colon in its first segment always ends
     * a scheme name, so write such a relative path as `./a:b`. An empty reference is allowed for navigation only.
     *
     * The result is accepted again, unchanged, by the same instance.
     *
     * @param string $url Untrusted URL.
     * @param UrlKind $kind What the URL is used for, which selects the schemes and host rules.
     *
     * @return string|null Normalized URL, or `null` when the URL is rejected.
     */
    public function sanitize(string $url, UrlKind $kind = UrlKind::NAVIGATION): string|null
    {
        $url = self::clean($url);

        if ($url === null) {
            return null;
        }

        $scheme = self::scheme($url);

        $limit = $scheme === 'data' ? $this->maxDataLength : $this->maxLength;

        if ($limit === null || strlen($url) > $limit) {
            return null;
        }

        $result = match (true) {
            $scheme === null => $this->reference($url, $kind),
            $scheme === 'data' => $kind === UrlKind::RESOURCE ? self::dataImage($url) : null,
            default => $this->absolute($scheme, substr($url, strlen($scheme) + 1), $kind),
        };

        // Encoding and resolution can lengthen a URL past the limit that a second pass applies.
        return $result === null || strlen($result) > $limit
            ? null
            : $result;
    }

    /**
     * Returns a new instance that limits hierarchical URLs to the given hosts.
     *
     * A host matches itself only; a `*.example.com` entry matches every subdomain of `example.com` but not
     * `example.com`. Matching ignores case, a trailing dot and the port, so every port of an allowed host is allowed.
     * Relative references still pass, and a URL resolved against the base must match. A URL with a non-ASCII host never
     * matches, because no IDN normalization is done, so list internationalized domains in their punycode form. Schemes
     * without a host, such as `mailto`, are not affected.
     *
     * @param array $hosts Hosts that replace the current allowlist; an empty array removes the restriction.
     * @param UrlKind|null $kind Kind the list applies to, or `null` for both.
     *
     * @throws InvalidArgumentException If an entry is not a valid host, or is not ASCII.
     *
     * @return static New instance with the allowlist.
     *
     * @phpstan-param list<string> $hosts
     */
    public function withAllowedHosts(array $hosts, UrlKind|null $kind = null): static
    {
        foreach ($hosts as $host) {
            if (!self::isAscii($host)) {
                throw new InvalidArgumentException(
                    Message::ALLOWED_HOST_NOT_PUNYCODE->getMessage($host),
                );
            }
        }

        $patterns = self::hostPatterns($hosts);
        $new = clone $this;

        foreach ($kind === null ? UrlKind::cases() : [$kind] as $case) {
            $new->allowedHosts[$case->name] = $patterns;
        }

        return $new;
    }

    /**
     * Returns a new instance that resolves relative and protocol-relative references against a base URL.
     *
     * The resolved URL is subject to the schemes and host rules, so an allowlist must include the base host.
     *
     * @param string|null $base Absolute `http` or `https` URL, or `null` to keep references relative.
     *
     * @throws InvalidArgumentException If the base is not an absolute `http` or `https` URL.
     *
     * @return static New instance with the base URL.
     *
     * @see https://www.rfc-editor.org/rfc/rfc3986#section-5.2
     */
    public function withBase(string|null $base): static
    {
        $new = clone $this;
        $new->base = $base === null ? null : self::parseBase($base);

        return $new;
    }

    /**
     * Returns a new instance that rejects hierarchical URLs on the given hosts.
     *
     * Entries match as in {@see withAllowedHosts()}, on every port. A block takes precedence over the allowlist.
     *
     * A blocklist of internationalized names is best effort. Names are compared as written, so list both the Unicode
     * and the punycode form, but not even both cover every spelling: a browser reads a precomposed letter and the same
     * letter with a combining mark as one name, and only the listed spelling is blocked. Use
     * {@see withAllowedHosts()} where a host must be kept out reliably.
     *
     * @param array $hosts Hosts that replace the current blocklist.
     * @param UrlKind|null $kind Kind the list applies to, or `null` for both.
     *
     * @throws InvalidArgumentException If an entry is not a valid host.
     *
     * @return static New instance with the blocklist.
     *
     * @phpstan-param list<string> $hosts
     */
    public function withBlockedHosts(array $hosts, UrlKind|null $kind = null): static
    {
        $patterns = self::hostPatterns($hosts);
        $new = clone $this;

        foreach ($kind === null ? UrlKind::cases() : [$kind] as $case) {
            $new->blockedHosts[$case->name] = $patterns;
        }

        return $new;
    }

    /**
     * Returns a new instance that accepts or rejects `data:` images as resources.
     *
     * Only base64 `avif`, `gif`, `jpeg`, `png` and `webp` payloads that start with the magic number of their type pass,
     * and `image/jpg` is written as `image/jpeg`. The image itself is not decoded, so a truncated file passes. They are
     * never accepted for navigation.
     *
     * @param bool $allow Whether to accept them.
     * @param int $maxLength Maximum length of the `data:` URL in bytes.
     *
     * @throws InvalidArgumentException If the maximum length is lower than `1`.
     *
     * @return static New instance with the setting.
     */
    public function withDataImages(bool $allow = true, int $maxLength = 1_048_576): static
    {
        self::assertLength($maxLength);

        $new = clone $this;
        $new->maxDataLength = $allow ? $maxLength : null;

        return $new;
    }

    /**
     * Returns a new instance with another maximum length for URLs that are not `data:` URLs.
     *
     * @param int $maxLength Maximum length in bytes, for the input and for the result. Defaults to `8192`.
     *
     * @throws InvalidArgumentException If the maximum length is lower than `1`.
     *
     * @return static New instance with the limit.
     */
    public function withMaxLength(int $maxLength): static
    {
        self::assertLength($maxLength);

        $new = clone $this;
        $new->maxLength = $maxLength;

        return $new;
    }

    /**
     * Returns a new instance that replaces the schemes allowed for navigation.
     *
     * Merge {@see DEFAULT_NAVIGATION_SCHEMES} into the list to add schemes to the defaults.
     *
     * @param array $schemes Scheme names, without the colon.
     *
     * @throws InvalidArgumentException If a name is not a valid scheme or can never be allowed.
     *
     * @return static New instance with the schemes.
     *
     * @phpstan-param list<string> $schemes
     */
    public function withNavigationSchemes(array $schemes): static
    {
        $new = clone $this;
        $new->schemes['NAVIGATION'] = self::schemeList($schemes);

        return $new;
    }

    /**
     * Returns a new instance that accepts or rejects references without a scheme or host.
     *
     * Rejecting them applies to the input, even when a base URL could resolve them. Protocol-relative URLs name a host
     * and are not affected.
     *
     * @param bool $allow Whether to accept them.
     *
     * @return static New instance with the setting.
     */
    public function withRelativeUrls(bool $allow): static
    {
        $new = clone $this;
        $new->relativeUrls = $allow;

        return $new;
    }

    /**
     * Returns a new instance that replaces the schemes allowed for resources.
     *
     * Protocol-relative URLs without a base pass only while both `http` and `https` are allowed.
     *
     * @param array $schemes Scheme names, without the colon.
     *
     * @throws InvalidArgumentException If a name is not a valid scheme or can never be allowed.
     *
     * @return static New instance with the schemes.
     *
     * @phpstan-param list<string> $schemes
     */
    public function withResourceSchemes(array $schemes): static
    {
        $new = clone $this;
        $new->schemes['RESOURCE'] = self::schemeList($schemes);

        return $new;
    }

    /**
     * Normalizes a URL that has a scheme.
     */
    private function absolute(string $scheme, string $rest, UrlKind $kind): string|null
    {
        if (!in_array($scheme, $this->schemes[$kind->name], true)) {
            return null;
        }

        return match (true) {
            in_array($scheme, self::SPECIAL_SCHEMES, true) => $this->hierarchical($scheme, $rest, $kind),
            $scheme === 'mailto' => self::mailto($rest),
            $scheme === 'sms', $scheme === 'tel' => self::phone($scheme, $rest),
            // Office URI schemes separate their arguments with a literal `|`.
            default => "{$scheme}:" . implode('|', array_map(self::encode(...), explode('|', $rest))),
        };
    }

    /**
     * Rejects a length limit that no URL could meet.
     */
    private static function assertLength(int $maxLength): void
    {
        if ($maxLength < 1) {
            throw new InvalidArgumentException(Message::MAX_URL_LENGTH_INVALID->getMessage($maxLength));
        }
    }

    /**
     * Strips what a browser ignores and rejects invalid UTF-8 and the remaining control characters.
     */
    private static function clean(string $url): string|null
    {
        $url = str_replace(["\t", "\n", "\r"], '', trim($url, "\x00..\x20"));

        return preg_match('/\A\P{Cc}*+\z/u', $url) === 1
            ? $url
            : null;
    }

    /**
     * Returns a `data:` image with a canonical base64 payload.
     */
    private static function dataImage(string $url): string|null
    {
        // `image/jpg` is not a registered type, but editors write it.
        if (strncasecmp($url, 'data:image/jpg;', 15) === 0) {
            $url = 'data:image/jpeg;' . substr($url, 15);
        }

        foreach (self::IMAGE_SIGNATURES as $type => $signature) {
            $prefix = "data:image/{$type};base64,";

            if (strncasecmp($url, $prefix, strlen($prefix)) === 0) {
                $bytes = base64_decode(substr($url, strlen($prefix)), true);

                return $bytes !== false && preg_match($signature, $bytes) === 1
                    ? $prefix . base64_encode($bytes)
                    : null;
            }
        }

        return null;
    }

    /**
     * Percent-encodes the characters that are not safe in a URL, keeping existing escapes and non-ASCII text.
     */
    private static function encode(string $value): string
    {
        return preg_replace_callback(
            '/%(?![0-9A-Fa-f]{2})|[ "<>\\\\^`{|}]/',
            static fn(array $matches): string => rawurlencode($matches[0]),
            $value,
        ) ?? '';
    }

    /**
     * Normalizes a URL with an authority; an empty scheme stands for a protocol-relative URL.
     */
    private function hierarchical(string $scheme, string $rest, UrlKind $kind): string|null
    {
        $parts = self::split($scheme, $rest);

        if ($parts === null) {
            return null;
        }

        [$host, $port, $tail] = $parts;

        $name = rtrim($host, '.');
        $allowed = $this->allowedHosts[$kind->name];

        // Without IDN normalization, a non-ASCII host cannot be proven to be an allowed one.
        if (
            self::matchesHost($name, $this->blockedHosts[$kind->name])
            || ($allowed !== [] && (!self::isAscii($name) || !self::matchesHost($name, $allowed)))
        ) {
            return null;
        }

        $prefix = $scheme === '' ? '//' : "{$scheme}://";

        return "{$prefix}{$host}{$port}" . self::encode($tail);
    }

    /**
     * Compiles host entries into case-insensitive patterns.
     *
     * @phpstan-param list<string> $hosts
     *
     * @phpstan-return list<string>
     */
    private static function hostPatterns(array $hosts): array
    {
        $patterns = [];

        foreach ($hosts as $host) {
            $wildcard = str_starts_with($host, '*.');
            $name = UrlHost::parse($wildcard ? substr($host, 2) : $host);

            // A wildcard cannot precede an IP address.
            if ($name === null || ($wildcard && preg_match('/\]\z|\A[0-9.]+\z/', $name) === 1)) {
                throw new InvalidArgumentException(
                    Message::HOST_INVALID->getMessage($host),
                );
            }

            $name = preg_quote(rtrim($name, '.'), '/');

            $patterns[] = $wildcard ? "/\\.{$name}\\z/iu" : "/\\A{$name}\\z/iu";
        }

        return $patterns;
    }

    /**
     * Returns whether a host has ASCII characters only.
     */
    private static function isAscii(string $host): bool
    {
        return preg_match('/[^\x00-\x7F]/', $host) === 0;
    }

    /**
     * Validates a `mailto` URL that names at least one address, or has only a query as share links do.
     */
    private static function mailto(string $rest): string|null
    {
        return preg_match('/\A(?:[^?#]+(?:@|%40)[^?#]|\?[^#])/', $rest) === 1
            ? 'mailto:' . self::encode($rest)
            : null;
    }

    /**
     * Returns whether a host matches any of the patterns.
     *
     * @phpstan-param list<string> $patterns
     */
    private static function matchesHost(string $host, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $host) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parses a base URL into its scheme, authority, path and query.
     *
     * @phpstan-return array{string, string, string, string}
     */
    private static function parseBase(string $base): array
    {
        $url = self::clean($base) ?? '';
        $scheme = self::scheme($url) ?? '';
        $parts = $scheme === 'http' || $scheme === 'https'
            ? self::split($scheme, substr($url, strlen($scheme) + 1))
            : null;

        if ($parts === null) {
            throw new InvalidArgumentException(
                Message::BASE_URL_INVALID->getMessage($base),
            );
        }

        [$host, $port, $tail] = $parts;

        $end = strcspn($tail, '?#');
        $path = $end === 0 ? '/' : substr($tail, 0, $end);

        return [
            $scheme,
            "//{$host}{$port}",
            $path,
            substr($tail, $end, strcspn($tail, '#', $end)),
        ];
    }

    /**
     * Validates a `tel` or `sms` URL.
     *
     * Spaces are removed from the number and `#` is written as `%23`, because a literal `#` would start a fragment and
     * cut the number. Only `sms` takes a query.
     *
     * @see https://www.rfc-editor.org/rfc/rfc3966
     * @see https://www.rfc-editor.org/rfc/rfc5724
     */
    private static function phone(string $scheme, string $rest): string|null
    {
        $end = strcspn($rest, '?');
        $number = str_replace([' ', '#'], ['', '%23'], substr($rest, 0, $end));
        $query = substr($rest, $end);

        // The number needs a digit that is not part of an escape.
        $valid = preg_match(
            '/\A(?=(?:%[0-9a-f]{2}|[^%0-9])*+[0-9])(?:%[0-9a-f]{2}|[0-9a-z+\-.();=,*])++\z/i',
            $number,
        ) === 1;

        if (!$valid || ($query !== '' && $scheme === 'tel')) {
            return null;
        }

        return "{$scheme}:{$number}" . self::encode($query);
    }

    /**
     * Normalizes a reference without a scheme.
     */
    private function reference(string $url, UrlKind $kind): string|null
    {
        $url = self::slashes($url);
        $networkPath = str_starts_with($url, '//');

        if (($url === '' && $kind === UrlKind::RESOURCE) || (!$networkPath && !$this->relativeUrls)) {
            return null;
        }

        if ($this->base !== null) {
            return $this->resolve($url, $kind, $this->base);
        }

        if (!$networkPath) {
            return self::encode($url);
        }

        $schemes = $this->schemes[$kind->name];

        // The page decides the scheme of a protocol-relative URL, so both must be allowed.
        return in_array('http', $schemes, true) && in_array('https', $schemes, true)
            ? $this->hierarchical('', $url, $kind)
            : null;
    }

    /**
     * Removes the `.` and `..` segments of a path, whose first segment is the root and always stays.
     *
     * @see https://www.rfc-editor.org/rfc/rfc3986#section-5.2.4
     */
    private static function removeDotSegments(string $path): string
    {
        $segments = explode('/', $path);
        $output = [array_shift($segments)];

        foreach ($segments as $segment) {
            if ($segment === '..') {
                if (count($output) > 1) {
                    array_pop($output);
                }
            } elseif ($segment !== '.') {
                $output[] = $segment;
            }
        }

        if (in_array(end($segments), ['.', '..'], true)) {
            $output[] = '';
        }

        return implode('/', $output);
    }

    /**
     * Resolves a reference against the base URL and normalizes the result.
     *
     * @phpstan-param array{string, string, string, string} $base
     */
    private function resolve(string $reference, UrlKind $kind, array $base): string|null
    {
        [$scheme, $authority, $basePath, $baseQuery] = $base;

        $end = strcspn($reference, '?#');
        $path = substr($reference, 0, $end);
        $suffix = substr($reference, $end);

        if (str_starts_with($path, '//')) {
            // The host takes the place of the root segment, so no `..` can remove it.
            $authority = '//';
            $path = self::removeDotSegments(substr($path, 2));
        } elseif ($path === '') {
            $path = $basePath;
            $suffix = str_starts_with($suffix, '?') ? $suffix : $baseQuery . $suffix;
        } else {
            $directory = implode('/', array_slice(explode('/', $basePath), 0, -1));
            $path = self::removeDotSegments($path[0] === '/' ? $path : "{$directory}/{$path}");
        }

        return $this->absolute($scheme, $authority . $path . $suffix, $kind);
    }

    /**
     * Returns the lowercased text before the first colon, when no `/`, `?` or `#` comes first.
     */
    private static function scheme(string $url): string|null
    {
        return preg_match('~\A([^/?#:]*):~', $url, $matches) === 1
            ? strtolower($matches[1])
            : null;
    }

    /**
     * Validates the schemes of an allowlist.
     *
     * @phpstan-param list<string> $schemes
     *
     * @phpstan-return list<string>
     */
    private static function schemeList(array $schemes): array
    {
        $list = [];

        foreach ($schemes as $scheme) {
            $name = strtolower($scheme);

            if (preg_match('/\A[a-z][a-z0-9+.\-]*+\z/', $name) !== 1) {
                throw new InvalidArgumentException(
                    Message::URL_SCHEME_INVALID->getMessage($scheme),
                );
            }

            if (in_array($name, self::FORBIDDEN_SCHEMES, true)) {
                throw new InvalidArgumentException(
                    Message::URL_SCHEME_FORBIDDEN->getMessage($scheme),
                );
            }

            $list[] = $name;
        }

        return $list;
    }

    /**
     * Turns the backslashes before the query and fragment into slashes.
     */
    private static function slashes(string $url): string
    {
        $end = strcspn($url, '?#');

        return str_replace('\\', '/', substr($url, 0, $end)) . substr($url, $end);
    }

    /**
     * Splits what follows the scheme of a hierarchical URL into its host, port and remainder.
     *
     * @phpstan-return array{string, string, string}|null The host, the port with its colon and the rest, or `null` when
     * the authority is malformed.
     */
    private static function split(string $scheme, string $rest): array|null
    {
        $rest = self::slashes($rest);

        $path = ltrim($rest, '/');
        $slashes = strlen($rest) - strlen($path);

        if ($scheme === 'file' && $slashes > 0) {
            // One or three slashes start a path; two, or four and more (UNC), start a host.
            $rest = ($slashes === 1 || $slashes === 3 ? '///' : '//') . $path;
        } elseif ($slashes !== 2) {
            return null;
        }

        $length = strcspn($rest, '/?#', 2);
        $authority = substr($rest, 2, $length);
        $tail = substr($rest, 2 + $length);

        if ($scheme === 'file') {
            if ($authority === '') {
                return ['', '', str_starts_with($tail, '/') ? $tail : "/{$tail}"];
            }

            $host = UrlHost::parse($authority);

            return $host === null ? null : [$host, '', $tail];
        }

        if (preg_match(self::AUTHORITY, $authority, $matches) !== 1) {
            return null;
        }

        $host = UrlHost::parse($matches[1]);
        $port = $matches[2] ?? '';

        if ($host === null) {
            return null;
        }

        return [
            $host,
            in_array($port, ['', self::DEFAULT_PORTS[$scheme] ?? ''], true) ? '' : ":{$port}",
            $tail,
        ];
    }
}
