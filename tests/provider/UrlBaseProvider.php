<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\UrlBaseTest;

/**
 * Data provider for {@see UrlBaseTest} test cases.
 */
final class UrlBaseProvider
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function baseUrls(): array
    {
        return [
            'base fragment is dropped' => [
                'https://a.example/x/y?q#frag',
                '',
                'https://a.example/x/y?q',
            ],
            'base port is kept' => [
                'http://a.example:8080/',
                '/x',
                'http://a.example:8080/x',
            ],
            'base query containing slashes' => [
                'http://a.example/x?p=/y/z',
                'g',
                'http://a.example/g',
            ],
            'base query kept for a fragment' => [
                'http://a.example/x?p=/y/z',
                '#s',
                'http://a.example/x?p=/y/z#s',
            ],
            'base scheme, userinfo, host case and default port normalized' => [
                'HTTPS://User@A.Example:443/x/y',
                'z',
                'https://a.example/x/z',
            ],
            'base with a fragment and no query' => [
                'http://a.example/x#frag',
                '',
                'http://a.example/x',
            ],
            'base with backslashes' => [
                'https:\\\\a.example\\dir\\page',
                'x',
                'https://a.example/dir/x',
            ],
            'base with only a query' => [
                'http://a.example?q',
                'g',
                'http://a.example/g',
            ],
            'base without a path and a fragment' => [
                'http://a.example',
                '#s',
                'http://a.example/#s',
            ],
            'base without a path and a query reference' => [
                'http://a.example',
                '?y',
                'http://a.example/?y',
            ],
            'base without a path and a relative reference' => [
                'http://a.example',
                'g',
                'http://a.example/g',
            ],
            'base without a path and an empty reference' => [
                'http://a.example',
                '',
                'http://a.example/',
            ],
            'network path climbing above the host' => [
                'http://a.example/x',
                '//g/../..',
                'http://g/',
            ],
            'network path with a default port' => [
                'http://a.example/',
                '//G.example:80',
                'http://g.example',
            ],
            'network path with a query and no path' => [
                'http://a.example/x',
                '//g?y',
                'http://g?y',
            ],
            'network path with backslashes' => [
                'http://a.example/x/y',
                '\\\\evil.example\\p',
                'http://evil.example/p',
            ],
            'network path with dot segments' => [
                'https://a.example/x',
                '//g/a/../b/.',
                'https://g/b/',
            ],
            'network path with userinfo' => [
                'http://a.example/',
                '//user@g/h',
                'http://g/h',
            ],
            'reference with backslashes above the base' => [
                'http://a.example/x/y/z',
                '..\\..\\w',
                'http://a.example/w',
            ],
            'reference with characters to encode' => [
                'http://a.example/a b/',
                'c d?e f#g h',
                'http://a.example/a%20b/c%20d?e%20f#g%20h',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidBases(): array
    {
        return [
            'empty' => [''],
            'ftp' => ['ftp://a.example/'],
            'http without a host' => ['http://'],
            'http without slashes' => ['http:a.example'],
            'invalid host' => ['http://a b/'],
            'invalid utf-8' => ["http://a.example/\xff"],
            'javascript' => ['javascript://a.example/'],
            'mailto' => ['mailto:a@b.example'],
            'network path' => ['//a.example/'],
            'relative path' => ['/a'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedReferences(): array
    {
        return [
            'network path whose host is a dot segment' => ['//../g'],
            'network path with an invalid host' => ['//a b/'],
            'network path without a host' => ['//:80'],
            'strict parsing of the base scheme without slashes' => ['http:g'],
            'three slashes' => ['///g'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function rfcExamples(): array
    {
        return [
            'abnormal above the root by four' => [
                '../../../../g',
                'http://a/g',
            ],
            'abnormal above the root by three' => [
                '../../../g',
                'http://a/g',
            ],
            'abnormal current directory before a parent' => [
                './../g',
                'http://a/b/g',
            ],
            'abnormal current directory in a parameter' => [
                'g;x=1/./y',
                'http://a/b/c/g;x=1/y',
            ],
            'abnormal current directory in the middle' => [
                'g/./h',
                'http://a/b/c/g/h',
            ],
            'abnormal current directory segment at the end' => [
                './g/.',
                'http://a/b/c/g/',
            ],
            'abnormal dot after a name' => [
                'g.',
                'http://a/b/c/g.',
            ],
            'abnormal dot before a name' => [
                '.g',
                'http://a/b/c/.g',
            ],
            'abnormal dot segments in a fragment' => [
                'g#s/./x',
                'http://a/b/c/g#s/./x',
            ],
            'abnormal dot segments in a fragment after a parent' => [
                'g#s/../x',
                'http://a/b/c/g#s/../x',
            ],
            'abnormal dot segments in a query' => [
                'g?y/./x',
                'http://a/b/c/g?y/./x',
            ],
            'abnormal dot segments in a query after a parent' => [
                'g?y/../x',
                'http://a/b/c/g?y/../x',
            ],
            'abnormal parent in a parameter' => [
                'g;x=1/../y',
                'http://a/b/c/y',
            ],
            'abnormal parent in the middle' => [
                'g/../h',
                'http://a/b/c/h',
            ],
            'abnormal root relative current directory' => [
                '/./g',
                'http://a/g',
            ],
            'abnormal root relative parent' => [
                '/../g',
                'http://a/g',
            ],
            'abnormal two dots after a name' => [
                'g..',
                'http://a/b/c/g..',
            ],
            'abnormal two dots before a name' => [
                '..g',
                'http://a/b/c/..g',
            ],
            'normal current directory' => [
                '.',
                'http://a/b/c/',
            ],
            'normal current directory and name' => [
                './g',
                'http://a/b/c/g',
            ],
            'normal current directory with a slash' => [
                './',
                'http://a/b/c/',
            ],
            'normal empty reference' => [
                '',
                'http://a/b/c/d;p?q',
            ],
            'normal fragment' => [
                '#s',
                'http://a/b/c/d;p?q#s',
            ],
            'normal name' => [
                'g',
                'http://a/b/c/g',
            ],
            'normal name with a fragment' => [
                'g#s',
                'http://a/b/c/g#s',
            ],
            'normal name with a parameter' => [
                'g;x',
                'http://a/b/c/g;x',
            ],
            'normal name with a parameter, query and fragment' => [
                'g;x?y#s',
                'http://a/b/c/g;x?y#s',
            ],
            'normal name with a query' => [
                'g?y',
                'http://a/b/c/g?y',
            ],
            'normal name with a query and fragment' => [
                'g?y#s',
                'http://a/b/c/g?y#s',
            ],
            'normal name with a slash' => [
                'g/',
                'http://a/b/c/g/',
            ],
            'normal network path' => [
                '//g',
                'http://g',
            ],
            'normal parameter' => [
                ';x',
                'http://a/b/c/;x',
            ],
            'normal parent' => [
                '..',
                'http://a/b/',
            ],
            'normal parent and name' => [
                '../g',
                'http://a/b/g',
            ],
            'normal parent with a slash' => [
                '../',
                'http://a/b/',
            ],
            'normal query' => [
                '?y',
                'http://a/b/c/d;p?y',
            ],
            'normal root relative' => [
                '/g',
                'http://a/g',
            ],
            'normal two parents' => [
                '../..',
                'http://a/',
            ],
            'normal two parents and name' => [
                '../../g',
                'http://a/g',
            ],
            'normal two parents with a slash' => [
                '../../',
                'http://a/',
            ],
        ];
    }
}
