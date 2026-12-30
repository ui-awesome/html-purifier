<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use Closure;
use uiawesome\html\purifier\{AttributeType, Policy};
use uiawesome\html\purifier\tests\{PurifierCorpusTest, PurifierSecurityTest};

use function str_repeat;

/**
 * Data provider for {@see PurifierSecurityTest} and {@see PurifierCorpusTest} test cases.
 */
final class PurifierSecurityProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function attacks(): array
    {
        return [
            'annotation-xml that turns svg into html' => [
                '<math><annotation-xml encoding="text/html"><style><img src=x onerror=x()></style>'
                . '</annotation-xml></math>a',
                'a',
            ],
            'attribute that closes its element' => [
                '<p title="</p><img src=x onerror=x()>">a</p>',
                '<p title="&lt;/p&gt;&lt;img src=x onerror=x()&gt;">a</p>',
            ],
            'attribute that opens a comment' => [
                '<p title="--><img src=x onerror=x()>">a</p><!-- <p title="--><img src=x onerror=x()>">',
                '<p title="--&gt;&lt;img src=x onerror=x()&gt;">a</p><img src="x">"&gt;',
            ],
            'background and lowsrc' => [
                '<table background="javascript:x()"><tbody><tr><td background="javascript:x()">a'
                . '</td></tr></tbody></table>'
                . '<img lowsrc="javascript:x()" dynsrc="javascript:x()">',
                '<table><tbody><tr><td>a</td></tr></tbody></table><img>',
            ],
            'comment in a foreign element' => [
                '<svg><!--</svg><img src=x onerror=x()>-->a',
                '',
            ],
            'comment that never closes' => [
                'a<!-- <img src=x onerror=x()>',
                'a',
            ],
            'foreign object with a style' => [
                '<svg><foreignObject><style><img src=x onerror=x()></style></foreignObject></svg>a',
                'a',
            ],
            'foreign style that the parser leaves' => [
                '<svg><style><img src=x onerror=x()></style></svg>a',
                '<img src="x">a',
            ],
            'foreign title with a comment' => [
                '<svg><title><!--</title></svg><img src=x onerror=x()>-->a</title></svg>b',
                'b',
            ],
            'form nesting' => [
                '<form><div></form><form><p>a</p></form>',
                '<div><p>a</p></div>',
            ],
            'formatting element opened again in each paragraph' => [
                '<p><b>a<p>b<p>c</b>d',
                '<p><b>a</b></p><p><b>b</b></p><p><b>c</b>d</p>',
            ],
            'formatting elements that are misnested' => [
                '<b>a<p>b</b>c</p><i>d<b>e</i>f</b>',
                '<b>a</b><p><b>b</b>c</p><i>d<b>e</b></i><b>f</b>',
            ],
            'link in a link' => [
                '<a href="/a">a<a href="/b">b</a>c</a>',
                '<a href="/a">a</a><a href="/b">b</a>c',
            ],
            'link in a link with blocks' => [
                '<a href="/a"><div><a href="/b">b</a></div></a>',
                '<a href="/a"></a><div><a href="/a"></a><a href="/b">b</a></div>',
            ],
            'link in a link through a table' => [
                '<a href="/a">a<table><a href="/b">b</table>c',
                '<a href="/a">a</a><a href="/b">b</a><table></table><a href="/b">c</a>',
            ],
            'math that holds a glyph and a style' => [
                '<math><mtext><table><mglyph><style><!--</style><img title="--&gt;&lt;img src=1 onerror=x()&gt;">',
                '',
            ],
            'math title that turns into html' => [
                '<math><mi><title><img src=x onerror=x()></title></mi></math>a',
                'a',
            ],
            'nested option and select' => [
                '<select><option><style></select><img src=x onerror=x()></style></option></select>a',
                'a',
            ],
            'noscript that hides an attribute' => [
                '<noscript><p title="</noscript><img src=x onerror=x()>"></p></noscript>a',
                'a',
            ],
            'null characters in names' => [
                "<img\0 src=x onerror=x()><img src=x on\0error=x()>",
                '<img src="x">',
            ],
            'script in a table' => [
                '<table><script>x()</script><tr><td><script>x()</script>a</td></tr></table>',
                '<table><tbody><tr><td>a</td></tr></tbody></table>',
            ],
            'script in pieces' => [
                '<scr<script>x()</script>ipt>x()</script>',
                'x()ipt&gt;x()',
            ],
            'script with a slash in its tag' => [
                '<script/src="https://evil.example/x.js"></script>a',
                'a',
            ],
            'svg links and handlers' => [
                '<svg onload="x()"><a xlink:href="javascript:x()"><text>a</text></a><use href="data:x"/></svg>b',
                'b',
            ],
            'svg that ends at a paragraph' => [
                '<svg></p><style><a title="</style><img src=x onerror=x()>">',
                '<p></p><img src="x">"&gt;',
            ],
            'template that hides a handler' => [
                '<template><img src=x onerror=x()></template><div><template><script>x()</script></template>a</div>',
                '<div>a</div>',
            ],
            'text area that closes early' => [
                '<textarea><img title="</textarea><img src=x onerror=x()>">',
                '<img src="x">"&gt;',
            ],
            'title that closes early' => [
                '<title><img title="</title><img src=x onerror=x()>">',
                '<img src="x">"&gt;',
            ],
            'unquoted attribute breakout' => [
                '<img src=`x`onerror=x()>',
                '<img src="%60x%60onerror=x()">',
            ],
            'xmp and noembed with an attribute' => [
                '<xmp><p title="</xmp><img src=x onerror=x()>"></xmp><noembed></p><script>x()</script></noembed>a',
                '<img src="x">"&gt;a',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function inputs(): array
    {
        $inputs = [
            '<form><table></form><form><table></form><form><table></form>a',
            str_repeat('<div>', 200) . 'a',
            '<!--',
            '<',
            '</',
            '<a <b',
            '<a href="javascript:x()" href="/a">a',
            '<a href="&#x6A;avascript:x()">a<area href=javascript:x()>',
            '<form action=javascript:x()><button formaction=javascript:x()>'
            . '<input formaction=javascript:x() src=javascript:x()>',
            '<iframe src="javascript:x()"></iframe><iframe src="https://www.youtube.com/" srcdoc="'
            . '<script>x()</script>">',
            '<style>p{background:url(javascript:x())}</style><style>@import "javascript:x()";p{color:red}</style>',
            '<x-a href="javascript:x()" onclick="x()" data-x="<script>"><x-b></x-a>',
            '<table><td><table><td><a href=1><table><td><a href=2>',
            '<ruby><rtc><rt><rb>a</ruby><isindex><keygen><image src=x onerror=x()>',
            "<listing>\n\na</listing><pre>\r\n\r\na</pre>&#13;&#10;&#13;",
            '<nobr><b>a<nobr>b<table><nobr>c</table>d',
        ];

        foreach (
            [
                PurifierAttributeProvider::names(),
                PurifierAttributeProvider::values(),
                PurifierElementProvider::dropped(),
                PurifierElementProvider::kept(),
                PurifierElementProvider::text(),
                PurifierElementProvider::unwrapped(),
                PurifierElementProvider::whitespace(),
                PurifierFormProvider::forms(),
                PurifierIframeProvider::iframes(),
                PurifierLinkProvider::defaults(),
                PurifierMediaProvider::media(),
                PurifierSvgProvider::hostile(),
                PurifierSvgProvider::icons(),
                PurifierSvgProvider::rejected(),
                PurifierTableProvider::tables(),
                self::attacks(),
            ] as $cases
        ) {
            foreach ($cases as [$html]) {
                $inputs[] = $html;
            }
        }

        foreach (
            [
                PolicyProvider::policies(),
                PurifierDocumentProvider::documents(),
                PurifierIdProvider::ids(),
                PurifierLinkProvider::policies(),
            ] as $cases
        ) {
            foreach ($cases as [, $html]) {
                $inputs[] = $html;
            }
        }

        foreach (PurifierMediaProvider::sourceSets() as [$srcset]) {
            $inputs[] = "<img srcset=\"{$srcset}\">";
        }

        return $inputs;
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function parserStates(): array
    {
        return [
            'comment' => [
                '<!-- ',
                ' -->',
            ],
            'noscript' => [
                '<noscript>',
                '</noscript>',
            ],
            'style' => [
                '<style>',
                '</style>',
            ],
            'textarea' => [
                '<textarea>',
                '</textarea>',
            ],
            'title' => [
                '<title>',
                '</title>',
            ],
        ];
    }

    /**
     * @return array<string, array{Closure(Policy): Policy}>
     */
    public static function policies(): array
    {
        return [
            'default' => [
                static fn(Policy $policy): Policy => $policy,
            ],
            'every feature' => [
                static fn(Policy $policy): Policy => $policy
                    ->withAttributes('*', ['itemprop' => AttributeType::TOKENS, 'itemscope' => AttributeType::BOOLEAN])
                    ->withDataAttributes()
                    ->withElements('center', 'font', 'listing', 'marquee', 'nobr', 'x-a', 'x-b')
                    ->withForms()
                    ->withHosts('a.example')
                    ->withIds('u-')
                    ->withIframes('www.youtube.com')
                    ->withLinkRel('nofollow')
                    ->withLinkTarget('_blank')
                    ->withStyleBlocks('.content')
                    ->withSvgIcons(),
            ],
            'inline elements only' => [
                static fn(Policy $policy): Policy => $policy->withOnlyElements(
                    'a',
                    'b',
                    'br',
                    'em',
                    'i',
                    'nobr',
                    'span',
                ),
            ],
            'text only' => [
                static fn(Policy $policy): Policy => $policy->withOnlyElements(),
            ],
            'without containers' => [
                static fn(Policy $policy): Policy => $policy
                    ->withForms()
                    ->withoutElements('div', 'form', 'li', 'p', 'select', 'table', 'tbody', 'ul'),
            ],
        ];
    }
}
