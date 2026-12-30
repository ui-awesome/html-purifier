<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\UrlSchemeTest;

/**
 * Data provider for {@see UrlSchemeTest} test cases.
 */
final class UrlSchemeProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function enabledSchemeUrls(): array
    {
        return [
            'callto' => [
                'callto:79851112233',
                'callto:79851112233',
            ],
            'fax' => [
                'fax:+15551234567',
                'fax:+15551234567',
            ],
            'ftp with the default port' => [
                'ftp://user@a.example:21/x',
                'ftp://a.example/x',
            ],
            'ftp with the http port' => [
                'ftp://a.example:80/',
                'ftp://a.example:80/',
            ],
            'name with a dash' => [
                'foo-bar://something/something-the-local-computer-handles-when-clicked',
                'foo-bar://something/something-the-local-computer-handles-when-clicked',
            ],
            'name with a dot and a plus' => [
                'web+app.v2:x',
                'web+app.v2:x',
            ],
            'name with digits' => [
                'S3:bucket',
                's3:bucket',
            ],
            'office protocol' => [
                'ms-word:ofe|u|https://example.com/a.docx',
                'ms-word:ofe|u|https://example.com/a.docx',
            ],
            'opaque url with a percent before a pipe' => [
                'foo:%|%4|1',
                'foo:%25|%254|1',
            ],
            'opaque url with a written pipe escape' => [
                'foo:a%7Cb|c d',
                'foo:a%7Cb|c%20d',
            ],
            'opaque url with an empty part' => [
                'foo:',
                'foo:',
            ],
            'opaque url with backslashes' => [
                'foo:\\\\x',
                'foo:%5C%5Cx',
            ],
            'opaque url with unsafe characters' => [
                'foo:a b<>"%',
                'foo:a%20b%3C%3E%22%25',
            ],
            'sip' => [
                'sip:alice@example.com',
                'sip:alice@example.com',
            ],
            'telegram message' => [
                'tg://msg?text=text&to=+79851112233',
                'tg://msg?text=text&to=+79851112233',
            ],
            'telegram resolve' => [
                'tg://resolve?domain=username',
                'tg://resolve?domain=username',
            ],
            'telegram user' => [
                'tg://user?id=123456789',
                'tg://user?id=123456789',
            ],
            'viber' => [
                'viber://add?number=12345678',
                'viber://add?number=12345678',
            ],
            'websocket secure with the default port' => [
                'wss://a.example:443',
                'wss://a.example',
            ],
            'websocket with backslashes' => [
                'ws:\\\\a.example:80\\x',
                'ws://a.example/x',
            ],
            'whatsapp' => [
                'whatsapp://send?text=Text',
                'whatsapp://send?text=Text',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function fileUrls(): array
    {
        return [
            'backslashes before a path' => [
                'file:\\\\\\Users\\thanh-le\\Downloads\\my-folder',
                'file:///Users/thanh-le/Downloads/my-folder',
            ],
            'drive letter after three slashes' => [
                'file:///C:/x',
                'file:///C:/x',
            ],
            'five slashes before a share' => [
                'file://///server/share',
                'file://server/share',
            ],
            'four backslashes before a share' => [
                'file:\\\\\\\\server\\share',
                'file://server/share',
            ],
            'four slashes and nothing else' => [
                'file:////',
                'file:///',
            ],
            'host' => [
                'file://imgage.jpg',
                'file://imgage.jpg',
            ],
            'host and query' => [
                'file://server?q',
                'file://server?q',
            ],
            'host and share' => [
                'FILE://SERVER/Share',
                'file://server/Share',
            ],
            'no host and a query' => [
                'file://?q',
                'file:///?q',
            ],
            'no host and no path' => [
                'file://',
                'file:///',
            ],
            'one slash' => [
                'file:/a/b',
                'file:///a/b',
            ],
            'path' => [
                'file:///etc/hosts',
                'file:///etc/hosts',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function forbiddenSchemes(): array
    {
        return [
            'about' => ['about'],
            'blob' => ['blob'],
            'chrome' => ['chrome'],
            'chrome extension' => ['chrome-extension'],
            'data' => ['data'],
            'filesystem' => ['filesystem'],
            'jar' => ['jar'],
            'javascript' => ['javascript'],
            'javascript in mixed case' => ['JavaScript'],
            'livescript' => ['livescript'],
            'mhtml' => ['mhtml'],
            'mk' => ['mk'],
            'mozilla extension' => ['moz-extension'],
            'ms-its' => ['ms-its'],
            'res' => ['res'],
            'resource' => ['resource'],
            'vbscript' => ['vbscript'],
            'view source' => ['view-source'],
            'wyciwyg' => ['wyciwyg'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function hierarchicalUrlsWithoutHost(): array
    {
        return [
            'ftp with three slashes' => ['ftp:///a.example'],
            'ftp without slashes' => ['ftp:a.example'],
            'websocket secure with one slash' => ['wss:/a.example'],
            'websocket with three slashes' => ['ws:///a.example'],
            'websocket without slashes' => ['ws:a.example'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedSchemes(): array
    {
        return [
            'colon included' => ['http:'],
            'empty' => [''],
            'line feed at the end' => ["ftp\n"],
            'slash' => ['a/b'],
            'space' => ['a b'],
            'starting with a digit' => ['1abc'],
            'starting with a plus' => ['+abc'],
            'underscore' => ['a_b'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedFileUrls(): array
    {
        return [
            'drive letter as the host' => ['file://C:/x'],
            'host with a space' => ['file://a b/x'],
            'port' => ['file://server:80/x'],
            'userinfo' => ['file://user@server/x'],
            'without a slash' => ['file:a'],
        ];
    }
}
