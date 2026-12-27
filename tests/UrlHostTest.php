<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use PHPUnit\Framework\TestCase;
use uiawesome\htmlpurifier\exception\Message;
use uiawesome\htmlpurifier\tests\provider\UrlHostProvider;
use uiawesome\htmlpurifier\Url;
use uiawesome\htmlpurifier\UrlKind;

/**
 * Unit tests for the host validation, host accessor and host rules of {@see Url}.
 *
 * {@see UrlHostProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class UrlHostTest extends TestCase
{
    #[TestWith(['a.web1'], 'digits in the last label')]
    #[TestWith(['a.1a'], 'last label starting with a digit')]
    public function testAcceptsWildcardBeforeNameWithDigits(string $host): void
    {
        $sanitizer = new Url()->withAllowedHosts(["*.{$host}"]);

        self::assertSame(
            "//x.{$host}",
            $sanitizer->sanitize("//x.{$host}"),
            'Subdomain must pass.',
        );
    }

    public function testAppliesEveryEntryOfAHostList(): void
    {
        $blocked = new Url()->withBlockedHosts(['a.example', 'b.example']);
        $allowed = new Url()->withAllowedHosts(['a.example', 'b.example']);

        self::assertNull(
            $blocked->sanitize('https://b.example/'),
            'The second blocked entry must apply.',
        );
        self::assertNotNull(
            $allowed->sanitize('https://b.example/'),
            'The second allowed entry must apply.',
        );
    }

    public function testBlockedHostWinsOverAllowedHost(): void
    {
        $sanitizer = new Url()
            ->withAllowedHosts(['*.example', 'a.example'])
            ->withBlockedHosts(['a.example']);

        self::assertNull(
            $sanitizer->sanitize('https://a.example/'),
            'Blocked host must be rejected.',
        );
        self::assertSame(
            'https://b.example/',
            $sanitizer->sanitize('https://b.example/'),
            'Other host must pass.',
        );
    }

    public function testBlocksInternationalizedHostRegardlessOfCase(): void
    {
        $sanitizer = new Url()->withBlockedHosts(['bücher.example']);

        self::assertNull(
            $sanitizer->sanitize('https://BÜCHER.example/'),
            'Unicode case must not matter.',
        );
        self::assertNotNull(
            $sanitizer->sanitize('https://bucher.example/'),
            'Another name must pass.',
        );
    }

    public function testBlocksNavigationHostsWithoutAffectingResources(): void
    {
        $sanitizer = new Url()->withBlockedHosts(['a.example'], UrlKind::NAVIGATION);

        self::assertNull(
            $sanitizer->sanitize('https://a.example/'),
            'Navigation must be rejected.',
        );
        self::assertNotNull(
            $sanitizer->sanitize('https://a.example/', UrlKind::RESOURCE),
            'Resource must pass.',
        );
    }

    public function testHostListsReplaceThePreviousOnes(): void
    {
        $sanitizer = new Url()
            ->withAllowedHosts(['a.example'])
            ->withBlockedHosts(['b.example']);

        self::assertNotNull(
            $sanitizer->withAllowedHosts(['c.example'])->sanitize('https://c.example/'),
            'The allowlist must be replaced.',
        );
        self::assertNull(
            $sanitizer->withAllowedHosts(['c.example'])->sanitize('https://a.example/'),
            'The previous entry must be gone.',
        );
        self::assertNotNull(
            $sanitizer->withAllowedHosts([])->sanitize('https://d.example/'),
            'An empty allowlist removes the restriction.',
        );
        self::assertNotNull(
            $sanitizer->withAllowedHosts([])->withBlockedHosts([])->sanitize('https://b.example/'),
            'An empty blocklist removes the restriction.',
        );
    }

    public function testKeepsAllowedHostsOnly(): void
    {
        $sanitizer = new Url()
            ->withNavigationSchemes(['file', 'http', 'https', 'mailto'])
            ->withAllowedHosts(['Example.com']);

        self::assertSame(
            'http://example.com/',
            $sanitizer->sanitize('http://example.COM/'),
            'Case must not matter.',
        );
        self::assertNull(
            $sanitizer->sanitize('http://other.example/'),
            'Other host must be rejected.',
        );
        self::assertNull(
            $sanitizer->sanitize('file:///etc/hosts'),
            'A URL without a host cannot be allowed.',
        );
        self::assertSame(
            '/a',
            $sanitizer->sanitize('/a'),
            'Relative reference must pass.',
        );
        self::assertSame(
            'mailto:a@b.example',
            $sanitizer->sanitize('mailto:a@b.example'),
            'No host to check.',
        );
    }

    #[DataProviderExternal(UrlHostProvider::class, 'urlsNotBlocked')]
    public function testKeepsHostThatIsNotBlocked(string $url): void
    {
        self::assertNotNull(
            new Url()->withBlockedHosts(['evil.example'])->sanitize($url),
            'URL must pass.',
        );
    }

    #[DataProviderExternal(UrlHostProvider::class, 'hosts')]
    public function testKeepsValidHostInNormalizedForm(string $host, string $expected): void
    {
        $sanitizer = new Url();

        self::assertSame(
            "http://{$expected}/",
            $sanitizer->sanitize("http://{$host}/"),
            'Host mismatch.',
        );
        self::assertSame(
            "http://{$expected}/",
            $sanitizer->sanitize("http://{$expected}/"),
            'A second pass must change nothing.',
        );
    }

    public function testMatchesIpv6HostInAnyForm(): void
    {
        $sanitizer = new Url()->withBlockedHosts(['[0:0::0:1]']);

        self::assertNull(
            $sanitizer->sanitize('http://[::1]/'),
            'Same address must be rejected.',
        );
        self::assertNotNull(
            $sanitizer->sanitize('http://[::2]/'),
            'Other address must pass.',
        );
    }

    #[DataProviderExternal(UrlHostProvider::class, 'wildcardMatches')]
    public function testMatchesSubdomainsWithAWildcard(string $host, bool $passes): void
    {
        $sanitizer = new Url()->withBlockedHosts(['*.evil.example']);

        self::assertSame(
            $passes,
            $sanitizer->sanitize("https://{$host}/") !== null,
            'Wildcard match mismatch.',
        );
    }

    #[TestWith(['https://bücher.example/'], 'internationalized subdomain of an allowed suffix')]
    #[TestWith(['https://a.bücher.a.example/'], 'internationalized label before an allowed name')]
    public function testNeverAllowsNonAsciiHostThroughAnAllowlist(string $url): void
    {
        $sanitizer = new Url()->withAllowedHosts(['*.example']);

        self::assertNull(
            $sanitizer->sanitize($url),
            'A non-ASCII host cannot be proven allowed.',
        );
        self::assertSame(
            $url,
            new Url()->sanitize($url),
            'It passes without an allowlist.',
        );
    }

    #[DataProviderExternal(UrlHostProvider::class, 'hostsOfUrls')]
    public function testReadsHostOfUrl(string $url, string|null $expected): void
    {
        self::assertSame(
            $expected,
            new Url()->host($url),
            'Host mismatch.',
        );
    }

    public function testReadsHostRegardlessOfRulesAndBase(): void
    {
        $sanitizer = new Url()
            ->withBlockedHosts(['a.example'])
            ->withBase('https://base.example/');

        self::assertSame(
            'a.example',
            $sanitizer->host('https://a.example/'),
            'Blocked host is still read.',
        );
        self::assertNull(
            $sanitizer->host('x'),
            'A relative reference has no host of its own.',
        );
    }

    #[DataProviderExternal(UrlHostProvider::class, 'blockedUrls')]
    public function testRejectsBlockedHost(string $url): void
    {
        $sanitizer = new Url()->withBlockedHosts(['Evil.Example.']);

        self::assertNull(
            $sanitizer->sanitize($url),
            'Navigation to the host must be rejected.',
        );
        self::assertNull(
            $sanitizer->sanitize($url, UrlKind::RESOURCE),
            'Resource of the host must be rejected.',
        );
    }

    #[DataProviderExternal(UrlHostProvider::class, 'invalidHosts')]
    public function testRejectsInvalidHost(string $host): void
    {
        $sanitizer = new Url();

        self::assertNull(
            $sanitizer->sanitize("http://{$host}/"),
            'URL must be rejected.',
        );
        self::assertNull(
            $sanitizer->sanitize("//{$host}/"),
            'Network path must be rejected.',
        );
        self::assertNull(
            $sanitizer->host("http://{$host}/"),
            'No host must be read.',
        );
    }

    public function testRestrictsResourceHostsWithoutAffectingNavigation(): void
    {
        $sanitizer = new Url()->withAllowedHosts(['mysite.example'], UrlKind::RESOURCE);

        self::assertSame(
            'https://mysite.example/a.png',
            $sanitizer->sanitize('https://mysite.example/a.png', UrlKind::RESOURCE),
            'Own resource must pass.',
        );
        self::assertNull(
            $sanitizer->sanitize('https://tracker.example/a.png', UrlKind::RESOURCE),
            'Foreign resource must be rejected.',
        );
        self::assertSame(
            'https://tracker.example/',
            $sanitizer->sanitize('https://tracker.example/'),
            'Navigation must be unaffected.',
        );
    }

    #[DataProviderExternal(UrlHostProvider::class, 'invalidEntries')]
    public function testThrowInvalidArgumentExceptionForInvalidAllowedHost(string $host): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::HOST_INVALID->getMessage($host),
        );

        new Url()->withAllowedHosts(['a.example', $host]);
    }

    #[DataProviderExternal(UrlHostProvider::class, 'invalidEntries')]
    public function testThrowInvalidArgumentExceptionForInvalidBlockedHost(string $host): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::HOST_INVALID->getMessage($host),
        );

        new Url()->withBlockedHosts([$host], UrlKind::RESOURCE);
    }

    public function testThrowInvalidArgumentExceptionForNonAsciiAllowedHost(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::ALLOWED_HOST_NOT_PUNYCODE->getMessage('bücher.example'),
        );

        new Url()->withAllowedHosts(['bücher.example']);
    }
}
