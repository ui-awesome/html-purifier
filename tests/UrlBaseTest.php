<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\htmlpurifier\exception\Message;
use uiawesome\htmlpurifier\tests\provider\UrlBaseProvider;
use uiawesome\htmlpurifier\Url;
use uiawesome\htmlpurifier\UrlKind;

/**
 * Unit tests for the reference resolution of {@see Url} against a base URL.
 *
 * {@see UrlBaseProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class UrlBaseTest extends TestCase
{
    public function testAppliesHostRulesToTheResolvedUrl(): void
    {
        $sanitizer = new Url()->withBase('https://a.example/');

        self::assertNull(
            $sanitizer->withAllowedHosts(['b.example'])->sanitize('x'),
            'The base host must be allowed.',
        );
        self::assertSame(
            'https://a.example/x',
            $sanitizer->withAllowedHosts(['a.example'])->sanitize('x'),
            'An allowed base host must pass.',
        );
        self::assertNull($sanitizer->withBlockedHosts(['a.example'])->sanitize('x'), 'Blocked base host.');
    }

    public function testAppliesRelativeSettingBeforeResolution(): void
    {
        $sanitizer = new Url()
            ->withBase('https://a.example/')
            ->withRelativeUrls(false);

        self::assertNull(
            $sanitizer->sanitize('x'),
            'A relative input must be rejected.',
        );
        self::assertSame(
            'https://b.example',
            $sanitizer->sanitize('//b.example'),
            'Network path is resolved.',
        );
    }

    public function testAppliesSchemesToTheResolvedUrl(): void
    {
        $sanitizer = new Url()
            ->withBase('http://a.example/')
            ->withResourceSchemes(['https']);

        self::assertNull(
            $sanitizer->sanitize('x', UrlKind::RESOURCE),
            'Base scheme must be allowed.',
        );
        self::assertSame(
            'http://a.example/x',
            $sanitizer->sanitize('x'),
            'Navigation allows the base scheme.',
        );
    }

    public function testKeepsAbsoluteUrlAsWritten(): void
    {
        $sanitizer = new Url()->withBase('http://a.example/x/');

        self::assertSame(
            'https://z.example/a/../b',
            $sanitizer->sanitize('https://z.example/a/../b'),
            'Dot segments of an absolute URL must stay.',
        );
        self::assertSame(
            'mailto:a@b.example',
            $sanitizer->sanitize('mailto:a@b.example'),
            'Opaque URL must stay.',
        );
    }

    public function testKeepsAnotherSchemeOnlyWhenEnabled(): void
    {
        $sanitizer = new Url()->withBase('http://a/b/c/d;p?q');

        self::assertNull(
            $sanitizer->sanitize('g:h'),
            'Scheme must be rejected by default.',
        );
        self::assertSame(
            'g:h',
            $sanitizer->withNavigationSchemes(['g', 'http'])->sanitize('g:h'),
            'An enabled scheme is not resolved.',
        );
    }

    public function testLimitsTheLengthOfTheResolvedUrl(): void
    {
        $sanitizer = new Url()
            ->withBase('http://a.example/')
            ->withMaxLength(19);

        self::assertSame(
            'http://a.example/bc',
            $sanitizer->sanitize('bc'),
            'The limit must be accepted.',
        );
        self::assertNull(
            $sanitizer->sanitize('bcd'),
            'A longer result must be rejected.',
        );
    }

    #[DataProviderExternal(UrlBaseProvider::class, 'rejectedReferences')]
    public function testRejectsReferenceAgainstBase(string $reference): void
    {
        self::assertNull(
            new Url()->withBase('http://a.example/')->sanitize($reference),
            'URL must be rejected.',
        );
    }

    public function testRemovesBaseWithNull(): void
    {
        $sanitizer = new Url()
            ->withBase('http://a.example/')
            ->withBase(null);

        self::assertSame(
            'x',
            $sanitizer->sanitize('x'),
            'Reference must stay relative.',
        );
    }

    #[DataProviderExternal(UrlBaseProvider::class, 'baseUrls')]
    public function testResolvesAgainstNormalizedBase(string $base, string $reference, string $expected): void
    {
        $sanitizer = new Url()->withBase($base);

        self::assertSame(
            $expected,
            $sanitizer->sanitize($reference),
            'Resolved URL mismatch.',
        );
        self::assertSame(
            $expected,
            $sanitizer->sanitize($expected),
            'A second pass must change nothing.',
        );
    }

    public function testResolvesNetworkPathWithOnlyTheBaseSchemeAllowed(): void
    {
        $sanitizer = new Url()
            ->withBase('https://a.example/')
            ->withResourceSchemes(['https']);

        self::assertSame(
            'https://b.example/c',
            $sanitizer->sanitize('//b.example/c', UrlKind::RESOURCE),
            'The scheme is known from the base.',
        );
    }

    public function testResolvesResourceAndKeepsEmptyResourceRejected(): void
    {
        $sanitizer = new Url()->withBase('https://a.example/x/');

        self::assertSame(
            'https://a.example/x/y',
            $sanitizer->sanitize('y', UrlKind::RESOURCE),
            'Resolved.',
        );
        self::assertNull(
            $sanitizer->sanitize('', UrlKind::RESOURCE),
            'Empty resource stays rejected.',
        );
    }

    #[DataProviderExternal(UrlBaseProvider::class, 'rfcExamples')]
    public function testResolvesRfcExample(string $reference, string $expected): void
    {
        $sanitizer = new Url()->withBase('http://a/b/c/d;p?q');

        self::assertSame(
            $expected,
            $sanitizer->sanitize($reference),
            'Resolved URL mismatch.',
        );
        self::assertSame(
            $expected,
            $sanitizer->sanitize($expected),
            'A second pass must change nothing.',
        );
    }

    #[DataProviderExternal(UrlBaseProvider::class, 'invalidBases')]
    public function testThrowInvalidArgumentExceptionForInvalidBase(string $base): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::BASE_URL_INVALID->getMessage($base),
        );

        new Url()->withBase($base);
    }
}
