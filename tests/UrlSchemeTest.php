<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use PHPUnit\Framework\TestCase;
use uiawesome\htmlpurifier\exception\Message;
use uiawesome\htmlpurifier\tests\provider\UrlSchemeProvider;
use uiawesome\htmlpurifier\Url;
use uiawesome\htmlpurifier\UrlKind;

/**
 * Unit tests for the scheme allowlists of {@see Url}, including `file` and protocol-relative URLs.
 *
 * {@see UrlSchemeProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class UrlSchemeTest extends TestCase
{
    public function testDefaultNavigationSchemesStayWhenMerged(): void
    {
        $sanitizer = new Url()->withNavigationSchemes([...Url::DEFAULT_NAVIGATION_SCHEMES, 'ftp']);

        self::assertSame(
            'ftp://a.example',
            $sanitizer->sanitize('ftp://a.example'),
            'Added scheme must pass.',
        );
        self::assertSame(
            'tel:1',
            $sanitizer->sanitize('tel:1'),
            'Default scheme must pass.',
        );
    }

    public function testEmptySchemeListKeepsRelativeReferencesOnly(): void
    {
        $sanitizer = new Url()->withNavigationSchemes([]);

        self::assertNull(
            $sanitizer->sanitize('https://a.example'),
            'Absolute URL must be rejected.',
        );
        self::assertNull(
            $sanitizer->sanitize('//a.example'),
            'Protocol-relative URL must be rejected.',
        );
        self::assertSame(
            'a',
            $sanitizer->sanitize('a'),
            'Relative reference must pass.',
        );
    }

    #[DataProviderExternal(UrlSchemeProvider::class, 'fileUrls')]
    public function testKeepsFileUrlWhenEnabled(string $url, string $expected): void
    {
        $sanitizer = new Url()->withNavigationSchemes(['file']);

        self::assertSame(
            $expected,
            $sanitizer->sanitize($url),
            'Normalized URL mismatch.',
        );
        self::assertSame(
            $expected,
            $sanitizer->sanitize($expected),
            'A second pass must change nothing.',
        );
    }

    #[DataProviderExternal(UrlSchemeProvider::class, 'enabledSchemeUrls')]
    public function testKeepsUrlOfAnEnabledScheme(string $url, string $expected): void
    {
        $sanitizer = new Url()->withNavigationSchemes(
            [
                'callto',
                'fax',
                'foo',
                'foo-bar',
                'ftp',
                'ms-word',
                's3',
                'sip',
                'TG',
                'viber',
                'web+app.v2',
                'whatsapp',
                'ws',
                'wss',
            ],
        );

        self::assertSame(
            $expected,
            $sanitizer->sanitize($url),
            'Normalized URL mismatch.',
        );
        self::assertSame(
            $expected,
            $sanitizer->sanitize($expected),
            'A second pass must change nothing.',
        );
    }

    #[DataProviderExternal(UrlSchemeProvider::class, 'hierarchicalUrlsWithoutHost')]
    public function testRejectsEnabledHierarchicalSchemeWithoutHost(string $url): void
    {
        $sanitizer = new Url()->withNavigationSchemes(['ftp', 'ws', 'wss']);

        self::assertNull(
            $sanitizer->sanitize($url),
            'URL must be rejected.',
        );
    }

    #[DataProviderExternal(UrlSchemeProvider::class, 'rejectedFileUrls')]
    public function testRejectsMalformedFileUrl(string $url): void
    {
        self::assertNull(
            new Url()->withNavigationSchemes(['file'])->sanitize($url),
            'URL must be rejected.',
        );
    }

    /**
     * @param list<string> $schemes
     */
    #[TestWith([['http']], 'http only')]
    #[TestWith([['https']], 'https only')]
    public function testRejectsNetworkPathUnlessBothWebSchemesAreAllowed(array $schemes): void
    {
        $sanitizer = new Url()->withResourceSchemes($schemes);

        self::assertNull(
            $sanitizer->sanitize('//a.example/x', UrlKind::RESOURCE),
            'Page scheme is unknown.',
        );
        self::assertSame(
            '//a.example/x',
            $sanitizer->sanitize('//a.example/x'),
            'Navigation is unchanged.',
        );
    }

    public function testResourceSchemesDoNotAffectNavigation(): void
    {
        $sanitizer = new Url()->withResourceSchemes(['https', 'CID']);

        self::assertSame(
            'cid:part1',
            $sanitizer->sanitize('cid:part1', UrlKind::RESOURCE),
            'Added resource scheme.',
        );
        self::assertNull(
            $sanitizer->sanitize('cid:part1'),
            'Navigation must not gain the scheme.',
        );
        self::assertNull(
            $sanitizer->sanitize('http://a.example', UrlKind::RESOURCE),
            'Removed resource scheme.',
        );
        self::assertSame(
            'http://a.example',
            $sanitizer->sanitize('http://a.example'),
            'Navigation is unchanged.',
        );
    }

    public function testSchemeListReplacesTheDefaults(): void
    {
        $sanitizer = new Url()->withNavigationSchemes(['https']);

        self::assertNull(
            $sanitizer->sanitize('http://a.example'),
            'Removed scheme must be rejected.',
        );
        self::assertNull(
            $sanitizer->sanitize('mailto:a@b.example'),
            'Removed scheme must be rejected.',
        );
        self::assertSame(
            'http://a.example',
            $sanitizer->sanitize('http://a.example', UrlKind::RESOURCE),
            'Resources keep their own schemes.',
        );
    }

    #[DataProviderExternal(UrlSchemeProvider::class, 'malformedSchemes')]
    public function testThrowInvalidArgumentExceptionForMalformedScheme(string $scheme): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::URL_SCHEME_INVALID->getMessage($scheme),
        );

        new Url()->withNavigationSchemes([$scheme]);
    }

    #[DataProviderExternal(UrlSchemeProvider::class, 'forbiddenSchemes')]
    public function testThrowInvalidArgumentExceptionWhenNavigationSchemeCanNeverBeAllowed(string $scheme): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::URL_SCHEME_FORBIDDEN->getMessage($scheme),
        );

        new Url()->withNavigationSchemes(['https', $scheme]);
    }

    #[DataProviderExternal(UrlSchemeProvider::class, 'forbiddenSchemes')]
    public function testThrowInvalidArgumentExceptionWhenResourceSchemeCanNeverBeAllowed(string $scheme): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::URL_SCHEME_FORBIDDEN->getMessage($scheme),
        );

        new Url()->withResourceSchemes([$scheme]);
    }
}
