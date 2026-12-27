<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PurifierMediaProvider;
use uiawesome\htmlpurifier\tests\support\TestCase;
use uiawesome\htmlpurifier\Url;
use uiawesome\htmlpurifier\UrlKind;

use function array_map;
use function implode;
use function rtrim;
use function strcspn;
use function strlen;
use function strspn;
use function substr;
use function trim;

/**
 * Unit tests for the images, players and sources that {@see Purifier} writes.
 *
 * {@see PurifierMediaProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierMediaTest extends TestCase
{
    /**
     * @param list<array{string, string}> $expected
     */
    #[DataProviderExternal(PurifierMediaProvider::class, 'sourceSets')]
    public function testBrowserReadsTheCandidatesThatWereChecked(string $srcset, array $expected): void
    {
        $written = implode(', ', array_map(static fn(array $item): string => rtrim(implode(' ', $item)), $expected));

        self::assertFragment(
            $written === '' ? '<img>' : "<img srcset=\"{$written}\">",
            "<img srcset=\"{$srcset}\">",
        );

        $html = new Purifier()->purify("<img srcset=\"{$srcset}\">");

        $image = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8')->querySelector('img');

        self::assertSame(
            $expected,
            self::readSourceSet($image?->getAttribute('srcset') ?? ''),
            'Candidate boundaries must not move.',
        );
    }

    public function testKeepsImagesFromTheResourceHostsOnly(): void
    {
        $policy = new Policy()->withUrl(new Url()->withAllowedHosts(['mysite.example'], UrlKind::RESOURCE));

        self::assertFragment(
            '<img src="https://mysite.example/a.png"><img><a href="https://tracker.example/">x</a>',
            '<img src="https://mysite.example/a.png"><img src="https://tracker.example/a.png">'
            . '<a href="https://tracker.example/">x</a>',
            $policy,
        );
    }

    #[DataProviderExternal(PurifierMediaProvider::class, 'media')]
    public function testKeepsSafeMediaAttributes(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }

    public function testRejectsSourceCandidateThatHidesAnotherHost(): void
    {
        $policy = new Policy()->withUrl(new Url()->withAllowedHosts(['ok.example'], UrlKind::RESOURCE));

        self::assertFragment(
            '<img><img srcset="//ok.example/b.png 2x">',
            '<img srcset="&#1;,//evil.example/x.png 1x">'
            . '<img srcset="a.png,&#1;,//evil.example/x.png 1x, //ok.example/b.png 2x">',
            $policy,
        );
    }

    /**
     * Reads a `srcset` with the state machine of the HTML standard, apart from descriptors with parentheses.
     *
     * @return list<array{string, string}> URL and descriptor of each candidate.
     */
    private static function readSourceSet(string $value): array
    {
        $whitespace = " \t\n\f\r";
        $candidates = [];

        $position = strspn($value, "{$whitespace},");

        while ($position < strlen($value)) {
            $length = strcspn($value, $whitespace, $position);
            $url = substr($value, $position, $length);

            $position += $length;
            $descriptor = '';

            if (rtrim($url, ',') === $url) {
                $length = strcspn($value, ',', $position);
                $descriptor = trim(substr($value, $position, $length), $whitespace);

                $position += $length;
            }

            $candidates[] = [
                rtrim($url, ','),
                $descriptor,
            ];

            $position += strspn($value, "{$whitespace},", $position);
        }

        return $candidates;
    }
}
