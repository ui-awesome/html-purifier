<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use PHPUnit\Framework\TestCase;
use uiawesome\htmlpurifier\exception\Message;
use uiawesome\htmlpurifier\tests\provider\UrlDataImageProvider;
use uiawesome\htmlpurifier\Url;
use uiawesome\htmlpurifier\UrlKind;

use function base64_encode;
use function str_repeat;
use function strlen;

/**
 * Unit tests for the `data:` images of {@see Url}.
 *
 * {@see UrlDataImageProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class UrlDataImageTest extends TestCase
{
    #[DataProviderExternal(UrlDataImageProvider::class, 'acceptedImages')]
    public function testKeepsImageWithCanonicalPayload(string $url, string $expected): void
    {
        $sanitizer = new Url()->withDataImages();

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

    public function testLimitsTheLengthOfTheImageUrl(): void
    {
        $url = 'data:image/png;base64,iVBORw0KGgo=';

        $sanitizer = new Url()->withMaxLength(1);

        self::assertSame(
            $url,
            $sanitizer->withDataImages(maxLength: strlen($url))->sanitize($url, UrlKind::RESOURCE),
            'The other limit must not apply.',
        );
        self::assertNull(
            $sanitizer->withDataImages(maxLength: strlen($url) - 1)->sanitize($url, UrlKind::RESOURCE),
            'A longer URL must be rejected.',
        );
        self::assertNull(
            $sanitizer->withDataImages(maxLength: 33)->sanitize(
                'data:image/png;base64,iVBORw0KGgo',
                UrlKind::RESOURCE,
            ),
            'Padding must not exceed the limit.',
        );
    }

    #[DataProviderExternal(UrlDataImageProvider::class, 'acceptedImages')]
    public function testRejectsImageByDefaultAndForNavigation(string $url, string $expected): void
    {
        $enabled = new Url()->withDataImages();

        self::assertNull(
            new Url()->sanitize($url, UrlKind::RESOURCE),
            'Off by default.',
        );
        self::assertNull(
            new Url()->sanitize($expected, UrlKind::RESOURCE),
            'Canonical form is off by default.',
        );
        self::assertNull(
            $enabled->sanitize($url),
            'Never a navigation target.',
        );
        self::assertNull(
            $enabled->withDataImages(false)->sanitize($url, UrlKind::RESOURCE),
            'Disabled again.',
        );
        self::assertNull(
            $enabled->host($url),
            'A data URL has no host.',
        );
    }

    public function testRejectsImageUrlLongerThanTheDefaultLimit(): void
    {
        $payload = base64_encode("\x89PNG\r\n\x1A\n" . str_repeat("\x00", 786_406));

        $sanitizer = new Url()->withDataImages();

        self::assertSame(
            "data:image/png;base64,{$payload}",
            $sanitizer->sanitize("data:image/png;base64,  {$payload}", UrlKind::RESOURCE),
            'An input of 1 MiB must be accepted.',
        );
        self::assertNull(
            $sanitizer->sanitize("data:image/png;base64,   {$payload}", UrlKind::RESOURCE),
            'One byte more must be rejected.',
        );
    }

    #[DataProviderExternal(UrlDataImageProvider::class, 'rejectedImages')]
    public function testRejectsInvalidImage(string $url): void
    {
        self::assertNull(
            new Url()->withDataImages()->sanitize($url, UrlKind::RESOURCE),
            'URL must be rejected.',
        );
    }

    #[TestWith([0, true], 'zero')]
    #[TestWith([-1, false], 'negative while disabling')]
    public function testThrowInvalidArgumentExceptionForDataImageLengthBelowOne(int $maxLength, bool $allow): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::MAX_URL_LENGTH_INVALID->getMessage($maxLength),
        );

        new Url()->withDataImages($allow, $maxLength);
    }
}
