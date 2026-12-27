<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PurifierIframeProvider;
use uiawesome\htmlpurifier\tests\support\TestCase;
use uiawesome\htmlpurifier\Url;

/**
 * Unit tests for the frames that {@see Purifier} writes with {@see Policy::withIframes()}.
 *
 * {@see PurifierIframeProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierIframeTest extends TestCase
{
    public function testFrameHostsAreIndependentOfTheUrlPolicy(): void
    {
        $policy = new Policy()
            ->withIframes('www.youtube.com')
            ->withUrl(new Url()->withAllowedHosts(['mysite.example']));

        self::assertFragment(
            '<iframe src="https://www.youtube.com/"></iframe>',
            '<iframe src="https://www.youtube.com/"></iframe><iframe src="https://mysite.example/"></iframe>',
            $policy,
        );
    }

    #[DataProviderExternal(PurifierIframeProvider::class, 'iframes')]
    public function testKeepsFramesFromTheListedHosts(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
            new Policy()->withIframes('www.youtube.com', 'player.vimeo.com', '*.maps.example'),
        );
    }

    public function testLastHostsReplaceTheEarlierOnes(): void
    {
        self::assertFragment(
            '<iframe src="https://b.example/"></iframe>',
            '<iframe src="https://a.example/"></iframe><iframe src="https://b.example/" title="x"></iframe>',
            new Policy()->withIframes('a.example')->withoutAttributes('iframe', 'title')->withIframes('b.example'),
        );
    }

    public function testRejectsEverySourceWhileFramesAreOff(): void
    {
        self::assertNull(
            new Policy()->frameSource('https://a.example/'),
            'No host is allowed yet.',
        );
    }

    public function testRejectsRelativeSourceForAnyHost(): void
    {
        self::assertFragment(
            '<iframe src="https://localhost/b"></iframe>',
            '<iframe src="/a"></iframe><iframe src="//localhost/b"></iframe>',
            new Policy()->withIframes('localhost'),
        );
    }

    public function testRemovesEveryFrameAgain(): void
    {
        self::assertFragment(
            'a',
            '<iframe src="https://a.example/">b</iframe>a',
            new Policy()->withIframes('a.example')->withoutElements('iframe'),
        );
    }
}
