<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\provider;

use Closure;
use uiawesome\htmlpurifier\tests\UrlTest;
use uiawesome\htmlpurifier\Url;
use uiawesome\htmlpurifier\UrlKind;

/**
 * Data provider for {@see UrlTest} test cases.
 */
final class UrlProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function navigationUrls(): array
    {
        return [
            'absolute http url' => [
                'http://example.com/a/b',
                'http://example.com/a/b',
            ],
            'absolute https url with query and fragment' => [
                'https://example.com/a?b=c&d=e#f',
                'https://example.com/a?b=c&d=e#f',
            ],
            'at sign before the host twice' => [
                'https://a@b@c.example/',
                'https://c.example/',
            ],
            'backslash before at sign' => [
                'https://evil.example\\@good.example/',
                'https://evil.example/@good.example/',
            ],
            'backslash in a fragment' => [
                'https://a.example/#\\x',
                'https://a.example/#%5Cx',
            ],
            'backslash in a query' => [
                '?a=\\',
                '?a=%5C',
            ],
            'backslash in a relative path' => [
                'a\\b',
                'a/b',
            ],
            'backslashes in authority and path' => [
                'https:\\\\evil.example\\x',
                'https://evil.example/x',
            ],
            'backslashes starting a network path' => [
                '\\\\evil.example\\x',
                '//evil.example/x',
            ],
            'braces, pipe, caret and backtick' => [
                'https://a.example/{|}^`',
                'https://a.example/%7B%7C%7D%5E%60',
            ],
            'default http port' => [
                'http://a.example:80/x',
                'http://a.example/x',
            ],
            'default https port with leading zeros' => [
                'https://a.example:000443',
                'https://a.example',
            ],
            'empty port' => [
                'http://a.example:/x',
                'http://a.example/x',
            ],
            'empty reference' => [
                '',
                '',
            ],
            'encoded colon stays a relative path' => [
                'javascript%3Aalert(1)',
                'javascript%3Aalert(1)',
            ],
            'forward slash and backslash starting a network path' => [
                '/\\evil.example/',
                '//evil.example/',
            ],
            'fragment only' => [
                '#top',
                '#top',
            ],
            'highest port' => [
                'http://a.example:65535/',
                'http://a.example:65535/',
            ],
            'http port on https' => [
                'https://a.example:80/',
                'https://a.example:80/',
            ],
            'ipv4 address with a port' => [
                'http://192.168.0.1:8080/',
                'http://192.168.0.1:8080/',
            ],
            'ipv6 address with a port' => [
                'http://[0:0::1]:8080/',
                'http://[::1]:8080/',
            ],
            'leading zeros in a port' => [
                'http://a.example:08080/',
                'http://a.example:8080/',
            ],
            'mailto' => [
                'mailto:user@example.com',
                'mailto:user@example.com',
            ],
            'mailto in upper case' => [
                'MAILTO:User@Example.com',
                'mailto:User@Example.com',
            ],
            'mailto share link' => [
                'mailto:?subject=x&body=y z',
                'mailto:?subject=x&body=y%20z',
            ],
            'mailto with a pipe' => [
                'mailto:a@b.example?subject=a|b',
                'mailto:a@b.example?subject=a%7Cb',
            ],
            'mailto with a subject' => [
                'mailto:user@example.com?subject=Hi there',
                'mailto:user@example.com?subject=Hi%20there',
            ],
            'mailto with an encoded at sign' => [
                'mailto:user%40example.com',
                'mailto:user%40example.com',
            ],
            'mailto with two addresses' => [
                'mailto:a@b.example,c@d.example',
                'mailto:a@b.example,c@d.example',
            ],
            'network path keeps the port' => [
                '//a.example:80/x',
                '//a.example:80/x',
            ],
            'non-ascii host and path' => [
                'https://bücher.example/straße?q=é#ü',
                'https://bücher.example/straße?q=é#ü',
            ],
            'percent at the end' => [
                '100%',
                '100%25',
            ],
            'percent before a single hex digit' => [
                'https://a.example/%4',
                'https://a.example/%254',
            ],
            'percent before a valid escape' => [
                '%%41',
                '%25%41',
            ],
            'percent before letters that are not hex' => [
                'https://a.example/%zz',
                'https://a.example/%25zz',
            ],
            'pipe in a relative path' => [
                'a|b',
                'a%7Cb',
            ],
            'port zero' => [
                'http://a.example:00/',
                'http://a.example:0/',
            ],
            'query only' => [
                '?page=2',
                '?page=2',
            ],
            'query without a path' => [
                'http://a.example?x',
                'http://a.example?x',
            ],
            'quotes and angle brackets' => [
                'https://a.example/"<>',
                'https://a.example/%22%3C%3E',
            ],
            'relative path' => [
                'docs/page.html',
                'docs/page.html',
            ],
            'relative path with a colon after a dot segment' => [
                './a:b',
                './a:b',
            ],
            'relative path with a colon in a later segment' => [
                'a/b:c',
                'a/b:c',
            ],
            'root relative path' => [
                '/a/b',
                '/a/b',
            ],
            'scheme and host in upper case' => [
                'HTTPS://Example.COM/A?B#C',
                'https://example.com/A?B#C',
            ],
            'sms' => [
                'sms:+15551234567',
                'sms:+15551234567',
            ],
            'sms with a body' => [
                'sms:+1 555,+1 556?body=a b#1',
                'sms:+1555,+1556?body=a%20b#1',
            ],
            'spaces inside' => [
                'a b.html',
                'a%20b.html',
            ],
            'surrounding control characters and spaces' => [
                "\x00\x1f http://a.example/ \x0c",
                'http://a.example/',
            ],
            'tabs and line breaks inside' => [
                "ht\ttps://exa\nmple.com/\ra",
                'https://example.com/a',
            ],
            'tel' => [
                'tel:+21321312312',
                'tel:+21321312312',
            ],
            'tel with a hash' => [
                'tel:*123#',
                'tel:*123%23',
            ],
            'tel with an escape' => [
                'tel:+1%C3%A9',
                'tel:+1%C3%A9',
            ],
            'tel with parameters and visual separators' => [
                'tel:+1 (555) 123-45.67;ext=1,2',
                'tel:+1(555)123-45.67;ext=1,2',
            ],
            'tel with vanity letters' => [
                'TEL:1-800-Flowers',
                'tel:1-800-Flowers',
            ],
            'trailing dot in the host' => [
                'http://example.com./',
                'http://example.com./',
            ],
            'unicode line separator' => [
                "https://a.example/\u{2028}",
                "https://a.example/\u{2028}",
            ],
            'userinfo' => [
                'https://user:pa%40ss@a.example/',
                'https://a.example/',
            ],
            'userinfo that looks like a host' => [
                'https://good.example@evil.example/',
                'https://evil.example/',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedResourceUrls(): array
    {
        return [
            'data image by default' => ['data:image/png;base64,iVBORw0KGgo='],
            'empty reference' => [''],
            'javascript' => ['javascript:alert(1)'],
            'mailto' => ['mailto:user@example.com'],
            'sms' => ['sms:+15551234567'],
            'tel' => ['tel:+15551234567'],
            'whitespace only' => [" \t\n "],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedUrls(): array
    {
        return [
            'about' => ['about:blank'],
            'at sign without a host' => ['http://user@/'],
            'backslash before a colon' => ['a\\b:c'],
            'blob' => ['blob:https://a.example/1'],
            'brackets around a name' => ['http://[a.example]/'],
            'byte order mark before javascript' => ["\u{FEFF}javascript:alert(1)"],
            'closing bracket in a name' => ['http://a]/'],
            'colon first' => [':a'],
            'colon in the first segment' => ['a:b'],
            'control character inside' => ["http://a.example/\x01b"],
            'custom scheme by default' => ['foo-bar://x'],
            'data html' => ['data:text/html,<script>alert(1)</script>'],
            'data image by default' => ['data:image/png;base64,iVBORw0KGgo='],
            'delete character' => ["a\x7fb"],
            'digit before the scheme name' => ['1http://a.example/'],
            'empty scheme with slashes' => ['://a.example'],
            'encoded host' => ['http://a%41.example/'],
            'file by default' => ['file://imgage.jpg'],
            'form feed inside' => ["a\x0cb"],
            'four slashes after https' => ['https:////a.example'],
            'ftp by default' => ['ftp://a.example/'],
            'host with a space' => ['http://exa mple.com/'],
            'host with an empty label' => ['http://a..example/'],
            'http with one slash' => ['http:/example.com'],
            'http with three slashes' => ['http:///example.com'],
            'http without a host' => ['http://'],
            'http without slashes' => ['http:example.com'],
            'invalid utf-8' => ["http://a.example/\xff"],
            'javascript' => ['javascript:alert(1)'],
            'javascript after a control character' => ["\x01javascript:alert(1)"],
            'javascript after a non-breaking space' => ["\u{00A0}javascript:alert(1)"],
            'javascript after a space' => [' javascript:alert(1)'],
            'javascript in fullwidth letters' => ["\u{FF4A}avascript:alert(1)"],
            'javascript in mixed case' => ['JaVaScRiPt:alert(1)'],
            'javascript split by a backslash' => ['java\\script:alert(1)'],
            'javascript split by a line feed' => ["java\nscript:alert(1)"],
            'javascript split by a space' => ['java script:alert(1)'],
            'javascript split by a tab' => ["jav\tascript:alert(1)"],
            'javascript split by a zero' => ["java\x00script:alert(1)"],
            'livescript' => ['livescript:x'],
            'mailto with a fragment only' => ['mailto:#a@b.example'],
            'mailto with an empty query' => ['mailto:?'],
            'mailto with an empty query and a fragment' => ['mailto:?#a@b.example'],
            'mailto without a domain' => ['mailto:user@'],
            'mailto without a local part' => ['mailto:@example.com'],
            'mailto without an address' => ['mailto:'],
            'mailto without an at sign' => ['mailto:user?subject=a@b'],
            'next line control character' => ["a\u{0085}b"],
            'port above the maximum' => ['http://a.example:65536/'],
            'port far above the maximum' => ['http://a.example:99999999999999999999/'],
            'port only' => ['http://:80/'],
            'port that is not a number' => ['http://a.example:8a/'],
            'six-digit port' => ['http://a.example:165535/'],
            'sms without a number' => ['sms:?body=1'],
            'tel empty' => ['tel:'],
            'tel with a digit inside an escape only' => ['tel:%23'],
            'tel with a query' => ['tel:123?body=x'],
            'tel with angle brackets' => ['tel:1<2'],
            'tel with slashes' => ['tel://123'],
            'tel without a digit' => ['tel:abc'],
            'telegram by default' => ['tg://user?id=1'],
            'text after an ipv6 literal' => ['http://[::1]x/'],
            'three backslashes' => ['\\\\\\evil.example'],
            'three slashes' => ['///evil.example'],
            'two ports' => ['http://a.example:1:2/'],
            'unclosed ipv6 literal' => ['http://[::1/'],
            'vbscript' => ['vbscript:msgbox(1)'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function relativeReferences(): array
    {
        return [
            'empty reference' => [''],
            'fragment' => ['#a'],
            'query' => ['?a'],
            'relative path' => ['a'],
            'root relative path' => ['/a'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function resourceUrls(): array
    {
        return [
            'absolute http url' => [
                'http://a.example/a.png',
                'http://a.example/a.png',
            ],
            'absolute https url' => [
                'https://a.example/a.png',
                'https://a.example/a.png',
            ],
            'fragment only' => [
                '#a',
                '#a',
            ],
            'network path' => [
                '//a.example/a.png',
                '//a.example/a.png',
            ],
            'relative path' => [
                'img/a b.png',
                'img/a%20b.png',
            ],
        ];
    }

    /**
     * @return array<string, array{Closure(Url): Url, string, UrlKind}>
     */
    public static function withers(): array
    {
        return [
            'allowed hosts' => [
                static fn(Url $url): Url => $url->withAllowedHosts(['a.example']),
                'https://b.example/',
                UrlKind::NAVIGATION,
            ],
            'base' => [
                static fn(Url $url): Url => $url->withBase('https://a.example/'),
                'x',
                UrlKind::NAVIGATION,
            ],
            'blocked hosts' => [
                static fn(Url $url): Url => $url->withBlockedHosts(['b.example']),
                'https://b.example/',
                UrlKind::RESOURCE,
            ],
            'data images' => [
                static fn(Url $url): Url => $url->withDataImages(),
                'data:image/png;base64,iVBORw0KGgo=',
                UrlKind::RESOURCE,
            ],
            'maximum length' => [
                static fn(Url $url): Url => $url->withMaxLength(3),
                'abcd',
                UrlKind::NAVIGATION,
            ],
            'navigation schemes' => [
                static fn(Url $url): Url => $url->withNavigationSchemes(['tg']),
                'tg://resolve',
                UrlKind::NAVIGATION,
            ],
            'relative urls' => [
                static fn(Url $url): Url => $url->withRelativeUrls(false),
                'a',
                UrlKind::NAVIGATION,
            ],
            'resource schemes' => [
                static fn(Url $url): Url => $url->withResourceSchemes(['cid']),
                'cid:part1',
                UrlKind::RESOURCE,
            ],
        ];
    }
}
