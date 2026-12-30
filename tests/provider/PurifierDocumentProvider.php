<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use Closure;
use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\tests\PurifierDocumentTest;

/**
 * Data provider for {@see PurifierDocumentTest} test cases.
 */
final class PurifierDocumentProvider
{
    /**
     * @return array<string, array{Closure(Policy): Policy, string, string}>
     */
    public static function documents(): array
    {
        $default = static fn(Policy $policy): Policy => $policy;
        $styles = static fn(Policy $policy): Policy => $policy->withStyleBlocks();

        return [
            'body attributes' => [
                $default,
                '<html><body style="color:white; background-color:black" class="a" lang="en" dir="ltr" onload="x()"'
                . ' bgcolor="red" id="b"><p>hello, world!</p></body></html>',
                self::document(
                    '<p>hello, world!</p>',
                    body: ' style="color: white; background-color: black" class="a" lang="en" dir="ltr"',
                ),
            ],
            'content after the body' => [
                $default,
                '<body>a</body></html>b<!-- c --><p>d</p>',
                self::document('ab<p>d</p>'),
            ],
            'empty input' => [
                $default,
                '',
                self::document(''),
            ],
            'empty title' => [
                $default,
                '<title> </title>a',
                self::document('a'),
            ],
            'fragment' => [
                $default,
                'a <b>b</b>',
                self::document('a <b>b</b>'),
            ],
            'frameset' => [
                $default,
                '<html><frameset onload="x()"><frame src="x"><noframes>a</noframes></frameset></html>',
                self::document(''),
            ],
            'head elements' => [
                $default,
                '<head><base href="https://evil.example/"><meta charset="iso-8859-1"><meta http-equiv="refresh"'
                . ' content="0;url=x"><link rel="stylesheet" href="x.css"><script>x()</script><style>p{color:red}'
                . '</style><noscript><link href="x.css"></noscript><title>T</title></head><body>é</body>',
                self::document('é', head: '<title>T</title>'),
            ],
            'ids of the root element are not used up' => [
                static fn(Policy $policy): Policy => $policy->withIds(),
                '<html id="a"><body id="b"><p id="a">x</p><p id="b">y</p></body></html>',
                self::document('<p id="a">x</p><p>y</p>', body: ' id="b"'),
            ],
            'language and direction' => [
                $default,
                '<html lang="es" dir="RTL" class="a" title="b" onclick="x()">a</html>',
                self::document('a', html: ' lang="es" dir="rtl"'),
            ],
            'missing doctype keeps a table out of its paragraph' => [
                $default,
                '<p>a<table><tr><td>b</td></tr></table>',
                self::document('<p>a</p><table><tbody><tr><td>b</td></tr></tbody></table><p></p>'),
            ],
            'noscript in the head ends at its first body element' => [
                $default,
                '<head><noscript><p onclick="x()">a</p></noscript></head>b',
                self::document('<p>a</p>b'),
            ],
            'several bodies' => [$default, 'a<body>b<body class="x">c', self::document('abc', body: ' class="x"')],
            'style sheets in the head and the body' => [
                $styles,
                '<head><style media="print">p{color:red}</style><style>@import "x";</style></head>'
                . '<body><style>b{color:blue}</style><p>a</p></body>',
                self::document(
                    '<style>b { color: blue }</style><p>a</p>',
                    head: '<style media="print">p { color: red }</style>',
                ),
            ],
            'style sheets with a scope' => [
                static fn(Policy $policy): Policy => $policy->withStyleBlocks('.a'),
                '<style>p{color:red}</style>',
                self::document('', head: '<style>.a p { color: red }</style>'),
            ],
            'title and body' => [
                $default,
                '<!DOCTYPE html><html><head><title>T</title></head><body><p onclick="x()">a</p></body></html>',
                self::document('<p>a</p>', head: '<title>T</title>'),
            ],
            'title with markup' => [
                $default,
                "<title>\n a <b>&amp;&lt;/title&gt; \n </title>",
                self::document('', head: '<title>a &lt;b&gt;&amp;&lt;/title&gt;</title>'),
            ],
        ];
    }

    /**
     * Returns the document that the purifier writes for a body.
     */
    private static function document(string $content, string $html = '', string $head = '', string $body = ''): string
    {
        return "<!DOCTYPE html><html{$html}><head><meta charset=\"utf-8\">{$head}</head>"
            . "<body{$body}>{$content}</body></html>";
    }
}
