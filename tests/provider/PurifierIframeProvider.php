<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\PurifierIframeTest;

/**
 * Data provider for {@see PurifierIframeTest} test cases.
 */
final class PurifierIframeProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function iframes(): array
    {
        return [
            'accepted source' => [
                '<iframe src="https://www.youtube.com/embed/abc123"></iframe>',
                '<iframe src="https://www.youtube.com/embed/abc123"></iframe>',
            ],
            'accepted source with credentials of another host' => [
                '<iframe src="https://evil.example@www.youtube.com/"></iframe>',
                '<iframe src="https://www.youtube.com/"></iframe>',
            ],
            'attributes' => [
                '<iframe src="https://player.vimeo.com/video/1" width="640" height="50%" title="a" loading="lazy"'
                . ' allowfullscreen referrerpolicy="no-referrer" sandbox="allow-scripts" allow="camera" name="b"'
                . ' srcdoc="<script>x()</script>" onload="x()" frameborder="0"></iframe>',
                '<iframe src="https://player.vimeo.com/video/1" width="640" height="50%" title="a" loading="lazy"'
                . ' allowfullscreen="" referrerpolicy="no-referrer" sandbox="allow-scripts"></iframe>',
            ],
            'content is removed' => [
                '<iframe src="https://www.youtube.com/"><img src=x onerror="x()"></iframe>a',
                '<iframe src="https://www.youtube.com/"></iframe>a',
            ],
            'host in another case' => [
                '<iframe src="HTTPS://WWW.YouTube.com/embed/a"></iframe>',
                '<iframe src="https://www.youtube.com/embed/a"></iframe>',
            ],
            'host that ends with an accepted one' => [
                '<iframe src="https://evilwww.youtube.com/"></iframe>'
                . '<iframe src="https://a.www.youtube.com/"></iframe>',
                '',
            ],
            'host that starts with an accepted one' => [
                '<iframe src="https://www.youtube.com.evil.example/"></iframe>',
                '',
            ],
            'host with another port' => [
                '<iframe src="https://www.youtube.com:8443/x"></iframe><iframe src="https://www.youtube.com:1"></iframe>',
                '',
            ],
            'host with the default port' => [
                '<iframe src="https://www.youtube.com:443/a:b"></iframe><iframe src="https://www.youtube.com?a:1"></iframe>'
                . '<iframe src="https://www.youtube.com#a:1"></iframe>',
                '<iframe src="https://www.youtube.com/a:b"></iframe><iframe src="https://www.youtube.com?a:1"></iframe>'
                . '<iframe src="https://www.youtube.com#a:1"></iframe>',
            ],
            'http source' => [
                '<iframe src="http://www.youtube.com/embed/a"></iframe>',
                '',
            ],
            'other host' => [
                '<iframe src="https://evil.example/"></iframe>',
                '',
            ],
            'other host before an accepted one' => [
                '<iframe src="https://www.youtube.com@evil.example/"></iframe>'
                . '<iframe src="https://evil.example\@www.youtube.com/"></iframe>',
                '',
            ],
            'protocol-relative source becomes https' => [
                '<iframe src=" //www.youtube.com/embed/a"></iframe>',
                '<iframe src="https://www.youtube.com/embed/a"></iframe>',
            ],
            'relative source' => [
                '<iframe src="/a"></iframe><iframe src=""></iframe><iframe src="#a"></iframe>',
                '',
            ],
            'source with another scheme' => [
                '<iframe src="javascript:x()"></iframe><iframe src="data:text/html,x"></iframe>'
                . '<iframe src="about:blank"></iframe>',
                '',
            ],
            'srcdoc without a source' => [
                '<iframe srcdoc="<script>x()</script>"></iframe>',
                '',
            ],
            'subdomain of a wildcard host' => [
                '<iframe src="https://a.maps.example/"></iframe><iframe src="https://maps.example/"></iframe>',
                '<iframe src="https://a.maps.example/"></iframe>',
            ],
            'without a source' => [
                'a<iframe></iframe>b',
                'ab',
            ],
        ];
    }
}
