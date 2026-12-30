<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use Closure;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use PHPUnit\Framework\TestCase;
use uiawesome\html\purifier\exception\Message;
use uiawesome\html\purifier\tests\provider\UrlProvider;
use uiawesome\html\purifier\{Url, UrlKind};

use function str_repeat;

/**
 * Unit tests for {@see Url} with the default configuration, length limits, relative references and immutability.
 *
 * {@see UrlProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class UrlTest extends TestCase
{
    public function testAcceptsMaxLengthOfOne(): void
    {
        $sanitizer = new Url()->withMaxLength(1);

        self::assertSame(
            'a',
            $sanitizer->sanitize('a'),
            'One byte must be accepted.',
        );
        self::assertNull(
            $sanitizer->sanitize('ab'),
            'Two bytes must be rejected.',
        );
    }

    public function testKeepsNetworkPathWhenRelativeUrlsAreDisabled(): void
    {
        self::assertSame(
            '//a.example/x',
            new Url()->withRelativeUrls(false)->sanitize('//a.example/x'),
            'A network path names a host, so it is not a relative reference.',
        );
    }

    #[DataProviderExternal(UrlProvider::class, 'navigationUrls')]
    public function testKeepsNormalizedNavigationUrl(string $url, string $expected): void
    {
        $sanitizer = new Url();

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

    #[DataProviderExternal(UrlProvider::class, 'resourceUrls')]
    public function testKeepsNormalizedResourceUrl(string $url, string $expected): void
    {
        $sanitizer = new Url();

        self::assertSame(
            $expected,
            $sanitizer->sanitize($url, UrlKind::RESOURCE),
            'Normalized URL mismatch.',
        );
        self::assertSame(
            $expected,
            $sanitizer->sanitize($expected, UrlKind::RESOURCE),
            'A second pass must change nothing.',
        );
    }

    public function testLimitsTheLengthOfTheInput(): void
    {
        $sanitizer = new Url()->withMaxLength(20);

        self::assertSame(
            'https://a.example/12',
            $sanitizer->sanitize(' https://a.example/12 '),
            'Surrounding spaces must not count.',
        );
        self::assertNull(
            $sanitizer->sanitize('https://a.example/123'),
            'A longer URL must be rejected.',
        );
        self::assertNull(
            $sanitizer->sanitize('https://user@a.example/'),
            'A long input must be rejected even when the result would fit.',
        );
    }

    public function testLimitsTheLengthOfTheResult(): void
    {
        $sanitizer = new Url()->withMaxLength(10);

        self::assertSame(
            '12345%20xy',
            $sanitizer->sanitize('12345 xy'),
            'An encoded result within the limit passes.',
        );
        self::assertNull(
            $sanitizer->sanitize('123456 xy'),
            'Encoding must not exceed the limit.',
        );
    }

    #[DataProviderExternal(UrlProvider::class, 'relativeReferences')]
    public function testRejectsRelativeReferenceWhenRelativeUrlsAreDisabled(string $url): void
    {
        $sanitizer = new Url()->withRelativeUrls(false);

        self::assertNull(
            $sanitizer->sanitize($url),
            'Reference must be rejected.',
        );
        self::assertSame(
            $url,
            $sanitizer->withRelativeUrls(true)->sanitize($url),
            'Reference must be accepted again.',
        );
    }

    #[DataProviderExternal(UrlProvider::class, 'rejectedResourceUrls')]
    public function testRejectsResourceUrl(string $url): void
    {
        self::assertNull(
            new Url()->sanitize($url, UrlKind::RESOURCE),
            'Resource must be rejected.',
        );
    }

    #[DataProviderExternal(UrlProvider::class, 'rejectedUrls')]
    public function testRejectsUnsafeNavigationUrl(string $url): void
    {
        self::assertNull(
            new Url()->sanitize($url),
            'URL must be rejected.',
        );
    }

    public function testRejectsUrlLongerThanTheDefaultLimit(): void
    {
        $url = 'https://a.example/' . str_repeat('a', 8_192 - 18);

        self::assertSame(
            $url,
            new Url()->sanitize($url),
            'The limit itself must be accepted.',
        );
        self::assertNull(
            new Url()->sanitize("{$url}a"),
            'One byte more must be rejected.',
        );
        self::assertSame(
            'a.example',
            new Url()->host($url),
            'Host of the longest URL must be read.',
        );
        self::assertNull(
            new Url()->host("{$url}a"),
            'Host of a too long URL must not be read.',
        );
    }

    #[TestWith([0], 'zero')]
    #[TestWith([-1], 'negative')]
    public function testThrowInvalidArgumentExceptionForMaxLengthBelowOne(int $maxLength): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::MAX_URL_LENGTH_INVALID->getMessage($maxLength),
        );

        new Url()->withMaxLength($maxLength);
    }

    /**
     * @param Closure(Url): Url $configure
     */
    #[DataProviderExternal(UrlProvider::class, 'withers')]
    public function testWitherReturnsNewInstanceAndKeepsTheOriginal(
        Closure $configure,
        string $url,
        UrlKind $kind,
    ): void {
        $original = new Url();
        $before = $original->sanitize($url, $kind);
        $configured = $configure($original);

        self::assertNotSame(
            $original,
            $configured,
            'A new instance is expected.',
        );
        self::assertNotSame(
            $before,
            $configured->sanitize($url, $kind),
            'New instance must behave differently.',
        );
        self::assertSame(
            $before,
            $original->sanitize($url, $kind),
            'Original must be unchanged.',
        );
    }
}
