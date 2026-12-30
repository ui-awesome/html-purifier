<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\UrlHostTest;

use function str_repeat;

/**
 * Data provider for {@see UrlHostTest} test cases.
 */
final class UrlHostProvider
{
    /**
     * @return array<string, array{string}>
     */
    public static function blockedUrls(): array
    {
        return [
            'backslashes' => ['\\\\evil.example'],
            'exact host' => ['http://evil.example/'],
            'network path' => ['//evil.example'],
            'other case and a trailing dot' => ['http://EVIL.example./'],
            'userinfo naming another host' => ['https://good.example@evil.example'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function hosts(): array
    {
        $label = str_repeat('a', 63);

        $longest = "{$label}.{$label}.{$label}." . str_repeat('a', 61);

        $unicode = str_repeat('é', 63);

        return [
            'ace label' => [
                'xn--mnchen-3ya.example',
                'xn--mnchen-3ya.example',
            ],
            'ace label with a delimiter and an encoded part' => [
                'xn--a-ecp.example',
                'xn--a-ecp.example',
            ],
            'ace prefix inside a label' => [
                'axn--b-.example',
                'axn--b-.example',
            ],
            'hexadecimal letters only' => [
                '0xylophone',
                '0xylophone',
            ],
            'hyphen only' => [
                '-',
                '-',
            ],
            'internationalized name' => [
                'bücher.example',
                'bücher.example',
            ],
            'internationalized name with marks and digits' => [
                'हिन्दी١.example',
                'हिन्दी١.example',
            ],
            'ipv4 address at the lowest and highest octets' => [
                '0.255.10.199',
                '0.255.10.199',
            ],
            'ipv4 address with octets from every range' => [
                '9.99.249.250',
                '9.99.249.250',
            ],
            'ipv6 address in upper case' => [
                '[2001:DB8::A]',
                '[2001:db8::a]',
            ],
            'ipv6 all zeros' => [
                '[0:0:0:0:0:0:0:0]',
                '[::]',
            ],
            'ipv6 compressed all zeros' => [
                '[::]',
                '[::]',
            ],
            'ipv6 compressing one group' => [
                '[1:2:3:4:5:6:7::]',
                '[1:2:3:4:5:6:7:0]',
            ],
            'ipv6 compressing the first group' => [
                '[::2:3:4:5:6:7:8]',
                '[0:2:3:4:5:6:7:8]',
            ],
            'ipv6 first of two equal zero runs' => [
                '[1:0:0:2:0:0:3:4]',
                '[1::2:0:0:3:4]',
            ],
            'ipv6 leading zeros' => [
                '[0001:00ab:0000:00a0:0100:0010:1000:0000]',
                '[1:ab:0:a0:100:10:1000:0]',
            ],
            'ipv6 longest zero run last' => [
                '[1:0:0:2:0:0:0:3]',
                '[1:0:0:2::3]',
            ],
            'ipv6 loopback' => [
                '[0:0:0:0:0:0:0:1]',
                '[::1]',
            ],
            'ipv6 run of seven zeros' => [
                '[1:0:0:0:0:0:0:0]',
                '[1::]',
            ],
            'ipv6 run of two zeros' => [
                '[1:2:3:0:0:6:7:8]',
                '[1:2:3::6:7:8]',
            ],
            'ipv6 single zero' => [
                '[1:0:2:3:4:5:6:7]',
                '[1:0:2:3:4:5:6:7]',
            ],
            'ipv6 with a full ipv4 tail' => [
                '[1:2:3:4:5:6:1.2.3.4]',
                '[1:2:3:4:5:6:102:304]',
            ],
            'ipv6 with a mapped ipv4 tail' => [
                '[::ffff:192.168.0.1]',
                '[::ffff:c0a8:1]',
            ],
            'ipv6 with a short ipv4 tail' => [
                '[::1.2.3.4]',
                '[::102:304]',
            ],
            'label of 63 characters' => [
                "{$label}.example",
                "{$label}.example",
            ],
            'label of 63 multibyte characters' => [
                "{$unicode}.example",
                "{$unicode}.example",
            ],
            'name of 253 characters' => [
                $longest,
                $longest,
            ],
            'name of 253 characters with a trailing dot' => [
                "{$longest}.",
                "{$longest}.",
            ],
            'name starting with digits' => [
                '123.example',
                '123.example',
            ],
            'name with a digit suffix' => [
                'example.a1',
                'example.a1',
            ],
            'name with underscores and hyphens' => [
                '_a-b_.example',
                '_a-b_.example',
            ],
            'upper case name' => [
                'ExAmPlE.CoM',
                'example.com',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function hostsOfUrls(): array
    {
        return [
            'backslashes after https' => [
                'https:\\\\evil.example',
                'evil.example',
            ],
            'backslashes before the host' => [
                '\\\\evil.example',
                'evil.example',
            ],
            'control character' => [
                "http://a.ex\x01ample/",
                null,
            ],
            'data url' => [
                'data:image/png;base64,iVBORw0KGgo=',
                null,
            ],
            'empty' => [
                '',
                null,
            ],
            'file with a host' => [
                'file://server/x',
                'server',
            ],
            'file without a host' => [
                'file:///etc/hosts',
                null,
            ],
            'fragment' => [
                '#a',
                null,
            ],
            'ftp although not enabled' => [
                'ftp://f.example/',
                'f.example',
            ],
            'http in upper case' => [
                'http://EXAMPLE.COM/',
                'example.com',
            ],
            'http without slashes' => [
                'http:x',
                null,
            ],
            'internationalized name in upper case' => [
                'http://BÜCHER.example/',
                'bÜcher.example',
            ],
            'invalid host' => [
                'http://a b/',
                null,
            ],
            'ipv6' => [
                'http://[0:0::1]:8080/',
                '[::1]',
            ],
            'javascript' => [
                'javascript:alert(1)',
                null,
            ],
            'mailto' => [
                'mailto:a@b.example',
                null,
            ],
            'mailto with slashes' => [
                'mailto://a.example',
                null,
            ],
            'network path' => [
                '//A.example/x',
                'a.example',
            ],
            'network path with a slash and a backslash' => [
                '/\\evil.example/',
                'evil.example',
            ],
            'network path with three slashes' => [
                '///a.example',
                null,
            ],
            'relative path' => [
                'a/b',
                null,
            ],
            'root relative path' => [
                '/a',
                null,
            ],
            'scheme that is empty' => [
                ':a',
                null,
            ],
            'surrounding spaces' => [
                "  https://a.example \n",
                'a.example',
            ],
            'tel' => [
                'tel:1',
                null,
            ],
            'trailing dot' => [
                'http://a.example./',
                'a.example',
            ],
            'userinfo and port' => [
                'https://u:p@a.example:8443/x',
                'a.example',
            ],
            'websocket' => [
                'ws://w.example',
                'w.example',
            ],
            'websocket secure' => [
                'wss://w.example',
                'w.example',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidEntries(): array
    {
        return [
            'empty' => [''],
            'numeric last label' => ['127.1'],
            'path' => ['a.example/x'],
            'port' => ['a.example:80'],
            'space' => ['a b'],
            'two wildcards' => ['*.*.example'],
            'unclosed ipv6 literal' => ['[::12'],
            'url' => ['https://a.example'],
            'wildcard before an ipv4 address' => ['*.127.0.0.1'],
            'wildcard before an ipv6 address' => ['*.[::1]'],
            'wildcard without a dot' => ['*a.example'],
            'wildcard without a name' => ['*.'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidHosts(): array
    {
        $label = str_repeat('a', 63);

        return [
            'ace label decoding to ascii' => ['xn--evil-.example'],
            'ace label decoding to ascii at the end' => ['a.xn--com-'],
            'ace label decoding to ascii with a trailing dot' => ['xn--evil-.'],
            'ace prefix alone' => ['xn--.example'],
            'ace prefix in upper case' => ['XN--EVIL-.example'],
            'circled digit' => ["a\u{2460}.example"],
            'combining grapheme joiner' => ["ev\u{034F}il.example"],
            'dot only' => ['.'],
            'empty label' => ['a..example'],
            'eszett before a numeric label' => ['faß.123'],
            'fullwidth digits as the last label' => ['foo.１２３'],
            'fullwidth letter' => ["\u{FF45}vil.example"],
            'hexadecimal address' => ['0x7f000001'],
            'hexadecimal last label' => ['a.0x4'],
            'hexadecimal octet' => ['0x7f.0.0.1'],
            'hexadecimal prefix alone' => ['a.0x'],
            'ideographic full stop' => ["evil\u{3002}example"],
            'integer address' => ['2130706433'],
            'ipv4 octet above 255' => ['1.2.3.256'],
            'ipv4 octets above 255' => ['300.300.300.300'],
            'ipv4 with a leading zero' => ['01.2.3.4'],
            'ipv4 with a trailing dot' => ['1.2.3.4.'],
            'ipv4 with five parts' => ['1.2.3.4.5'],
            'ipv4 with two parts' => ['127.1'],
            'ipv6 compression of no group' => ['[1:2:3:4::5:6:7:8]'],
            'ipv6 double compression' => ['[1::2::3]'],
            'ipv6 empty' => ['[]'],
            'ipv6 group of five digits' => ['[12345::]'],
            'ipv6 ipv4 before the end' => ['[::1.2.3.4:1]'],
            'ipv6 ipv4 octet above 255' => ['[::1.2.3.256]'],
            'ipv6 ipv4 with a leading zero' => ['[::01.2.3.4]'],
            'ipv6 leading single colon' => ['[:1::2]'],
            'ipv6 letters outside hexadecimal' => ['[g::]'],
            'ipv6 nine groups' => ['[1:2:3:4:5:6:7:8:9]'],
            'ipv6 seven groups' => ['[1:2:3:4:5:6:7]'],
            'ipv6 single colon' => ['[:]'],
            'ipv6 three colons' => ['[:::1]'],
            'ipv6 three colons inside' => ['[1:::2]'],
            'ipv6 too long with an ipv4 tail' => ['[1:2:3:4:5:6:7:1.2.3.4]'],
            'ipv6 trailing colon' => ['[1:2:3:4:5:6:7:]'],
            'ipv6 trailing colon after compression' => ['[1::2:]'],
            'ipv6 version literal' => ['[v1.a]'],
            'ipv6 zone identifier' => ['[::1%25eth0]'],
            'kelvin sign' => ["a\u{212A}.example"],
            'label of 64 characters' => ["a{$label}.example"],
            'leading dot' => ['.example'],
            'long s' => ["\u{017F}ite.example"],
            'mathematical letter' => ["\u{1D41E}vil.example"],
            'name of 254 characters' => ["{$label}.{$label}.{$label}." . str_repeat('a', 62)],
            'no-break space' => ["a\u{00A0}b"],
            'numeric last label' => ['foo.123'],
            'numeric last label with a trailing dot' => ['foo.09.'],
            'percent-encoded' => ['a%41.example'],
            'soft hyphen' => ["ev\u{00AD}il.example"],
            'superscript digit' => ["a\u{00B9}.example"],
            'tilde' => ['a~b.example'],
            'two trailing dots' => ['a.example..'],
            'variation selector' => ["ev\u{FE0F}il.example"],
            'zero width space' => ["ev\u{200B}il.example"],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function urlsNotBlocked(): array
    {
        return [
            'dot read literally' => ['http://evilxexample/'],
            'longer name' => ['http://notevil.example/'],
            'longer suffix' => ['http://evil.example.org/'],
            'relative path' => ['evil.example'],
            'scheme without a host' => ['mailto:a@evil.example'],
            'subdomain' => ['http://sub.evil.example/'],
            'userinfo naming the blocked host' => ['https://evil.example@good.example/'],
        ];
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function wildcardMatches(): array
    {
        return [
            'apex' => [
                'evil.example',
                true,
            ],
            'longer suffix' => [
                'a.evil.example.org',
                true,
            ],
            'name sharing the suffix' => [
                'aevil.example',
                true,
            ],
            'nested subdomain' => [
                'a.b.EVIL.example',
                false,
            ],
            'subdomain' => [
                'a.evil.example',
                false,
            ],
        ];
    }
}
