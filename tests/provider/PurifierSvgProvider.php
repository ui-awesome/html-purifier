<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\PurifierSvgTest;

use function str_repeat;

/**
 * Data provider for {@see PurifierSvgTest} test cases.
 */
final class PurifierSvgProvider
{
    /**
     * Icon without content that would make it hostile.
     */
    private const string ICON = '<svg><path d="M0 0h1"></path></svg>';

    /**
     * @return array<string, array{string, string}>
     */
    public static function hostile(): array
    {
        return [
            'animation of an attribute' => [
                '<svg><a><animate attributeName="href" values="javascript:x()"/><path d="M0 0h1"/></a>'
                . '<set attributeName="onmouseover" to="x()"/><g/></svg>',
                '<svg><g></g></svg>',
            ],
            'attribute values with markup' => [
                '<svg aria-label="&quot;><img src=x onerror=x()>" fill="red&quot; onload=&quot;x()">'
                . '<path d="M0 0&quot;><script>x()</script>"/></svg>',
                '<svg><path></path></svg>',
            ],
            'elements that end foreign content' => [
                '<svg><g><p>a</p></g><b onclick="x()">b</b></svg>',
                '<svg><g></g></svg><p>a</p><b>b</b>',
            ],
            'foreign object with html' => [
                '<svg><foreignObject><iframe src="javascript:x()"></iframe><p>a</p></foreignObject><g/></svg>',
                '<svg><g></g></svg>',
            ],
            'handlers and links' => [
                '<svg onload="x()"><a xlink:href="javascript:x()"><g/></a><use href="data:image/svg+xml,x#a"/>'
                . '<image href="x" onerror="x()"/><g onclick="x()"/></svg>',
                '<svg><g></g></svg>',
            ],
            'label with a cdata section' => [
                '<svg><title><![CDATA[</title><img src=x onerror=x()>]]></title>'
                . '<desc>a<![CDATA[</svg><script>x()</script>]]></desc></svg>',
                '<svg><title>&lt;/title&gt;&lt;img src=x onerror=x()&gt;</title>'
                . '<desc>a&lt;/svg&gt;&lt;script&gt;x()&lt;/script&gt;</desc></svg>',
            ],
            'label with a cdata section as text' => [
                '<svg><title>&lt;![CDATA[</title><desc>]]&gt;<b>a</b></desc></svg>',
                '<svg><title>&lt;![CDATA[</title><desc>]]&gt;</desc></svg>',
            ],
            'label with a comment' => [
                '<svg><title><!--</title><img src=x onerror=x()>--></title></svg>',
                '<svg><title></title></svg>',
            ],
            'label with a comment as text' => [
                '<svg><title>&lt;!--</title><g/></svg><img src=x alt="--><img src=x onerror=x()>">',
                '<svg><title>&lt;!--</title><g></g></svg>'
                . '<img src="x" alt="--&gt;&lt;img src=x onerror=x()&gt;">',
            ],
            'label with a glyph and a style' => [
                '<svg><desc><math><mtext><table><mglyph><style><!--</style>'
                . '<img title="--&gt;&lt;img src=1 onerror=x()&gt;"></desc></svg>',
                '<svg><desc></desc></svg>',
            ],
            'label with elements' => [
                '<svg><title>a<b>b</b><img src=x onerror="x()"><svg onload="x()"></svg><textarea></title>'
                . '<img src=x onerror="x()"></textarea>c</title><g/></svg>',
                '<svg><title>ac</title><g></g></svg>',
            ],
            'label with markup that is escaped' => [
                '<svg><title>&lt;/title&gt;&lt;img src=x onerror=x()&gt;</title>'
                . '<desc>&amp;lt;/desc&amp;gt;&amp;lt;script&amp;gt;</desc></svg>',
                '<svg><title>&lt;/title&gt;&lt;img src=x onerror=x()&gt;</title>'
                . '<desc>&amp;lt;/desc&amp;gt;&amp;lt;script&amp;gt;</desc></svg>',
            ],
            'label with null characters' => [
                "<svg><title>&lt;\0/title&gt;\0<\0script>x()</title></svg>",
                '<svg><title>&lt;/title&gt;&lt;script&gt;x()</title></svg>',
            ],
            'label with text that the parser does not read as markup' => [
                '<svg><title><style></title><img src=x onerror=x()></style><xmp></desc></xmp></title></svg>',
                '<svg><title></title></svg>',
            ],
            'paint and style sheet with a url' => [
                '<svg fill="url(javascript:x())" style="background:url(//evil.example)">'
                . '<style>@import "//evil.example";.a{fill:url(//evil.example)}*{color:red}</style>'
                . '<g class="a" filter="url(#a)"/></svg>',
                '<svg><g></g></svg>',
            ],
            'scripts' => [
                '<svg><script>x()</script><script href="data:,x()"/><g/></svg>',
                '<svg><g></g></svg>',
            ],
            'style sheet that the parser leaves' => [
                '<svg><style><img src=x onerror=x()></style></svg>a',
                '<svg></svg><img src="x">a',
            ],
            'style sheet with a script in a cdata section' => [
                '<svg><style><![CDATA[</style><script>x()</script>]]></style><g/></svg>',
                '<svg><g></g></svg>',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function icons(): array
    {
        $icon = self::ICON;

        return [
            'attributes that other elements can have' => [
                '<svg class="a" data-a="b" id="c" lang="en" style="color: red" title="d" width="8"></svg>',
                '<svg width="8"></svg>',
            ],
            'carriage returns and non-breaking spaces' => [
                '<svg aria-label="a&nbsp;b"><title>a&#13;b&nbsp;c</title><path d="M0 0&#13;h1"/></svg>',
                "<svg aria-label=\"a&nbsp;b\"><title>a\nb&nbsp;c</title><path d=\"M0 0\nh1\"></path></svg>",
            ],
            'class rules' => [
                '<svg><style>.a{fill:#40B3D8;stroke:url(#x)}</style><path class="a" d="M0 0h1"/></svg>',
                '<svg><path d="M0 0h1" fill="#40B3D8"></path></svg>',
            ],
            'comments and white space' => [
                "<svg>\n  <!-- a -->\n  <path d=\"M0 0h1\"/>\n</svg>",
                $icon,
            ],
            'every shape' => [
                '<svg><g><path d="M0 0h1"/><rect width="1" height="1"/><circle r="1"/><ellipse rx="1" ry="1"/>'
                . '<line x2="1"/><polyline points="0 0 1 1"/><polygon points="0 0 1 1 1 0"/></g></svg>',
                '<svg><g><path d="M0 0h1"></path><rect width="1" height="1"></rect><circle r="1"></circle>'
                . '<ellipse rx="1" ry="1"></ellipse><line x2="1"></line><polyline points="0 0 1 1"></polyline>'
                . '<polygon points="0 0 1 1 1 0"></polygon></g></svg>',
            ],
            'icon in a button' => [
                "<button type=\"button\">{$icon} Save</button>",
                "<button type=\"button\">{$icon} Save</button>",
            ],
            'icon in a heading' => [
                "<h2>{$icon} Title</h2>",
                "<h2>{$icon} Title</h2>",
            ],
            'icon in a link' => [
                "<a href=\"/a\">{$icon}</a>",
                "<a href=\"/a\">{$icon}</a>",
            ],
            'icon in a link that ends another one' => [
                "<a href=\"/a\">a<a href=\"/b\">{$icon}</a>",
                "<a href=\"/a\">a</a><a href=\"/b\">{$icon}</a>",
            ],
            'icon in a link that ends in it' => [
                "<a href=\"/a\"><table><a href=\"/b\">b</a></table>{$icon}</a>",
                "<a href=\"/a\"></a><a href=\"/b\">b</a><table></table>{$icon}",
            ],
            'icon in a list item' => [
                "<ul><li>{$icon} a</li></ul>",
                "<ul><li>{$icon} a</li></ul>",
            ],
            'icon in a paragraph' => [
                "<p>a {$icon} b</p>",
                "<p>a {$icon} b</p>",
            ],
            'icon in a table cell' => [
                "<table><tbody><tr><td>{$icon}</td></tr></tbody></table>",
                "<table><tbody><tr><td>{$icon}</td></tr></tbody></table>",
            ],
            'icon in a table outside its cells' => [
                "<table>{$icon}<tr><td>a</td></tr></table>",
                "{$icon}<table><tbody><tr><td>a</td></tr></tbody></table>",
            ],
            'icon in formatting elements that are misnested' => [
                "<p><b>a<p>{$icon}</b>",
                "<p><b>a</b></p><p><b>{$icon}</b></p>",
            ],
            'icon in preformatted text' => [
                "<pre>\n\n{$icon}</pre>",
                "<pre>\n\n{$icon}</pre>",
            ],
            'icon next to removed blocks' => [
                "<center>a</center>{$icon}<center>b</center>",
                "a {$icon} b",
            ],
            'icon that ends itself' => [
                'a<svg width="8"/>b',
                'a<svg width="8"></svg>b',
            ],
            'icon that never closes' => [
                'a<svg><path d="M0 0h1">',
                "a{$icon}",
            ],
            'icons that are equal' => [
                "{$icon}{$icon}<b>{$icon}</b>",
                "{$icon}{$icon}<b>{$icon}</b>",
            ],
            'labels' => [
                '<svg role="img" aria-label="&quot;a&quot; &amp; \'b\'"><title>a &lt; b &amp; c</title><desc>d</desc></svg>',
                '<svg role="img" aria-label="&quot;a&quot; &amp; \'b\'"><title>a &lt; b &amp; c</title><desc>d</desc></svg>',
            ],
            'names in another case' => [
                '<SVG VIEWBOX="0 0 8 8" PreserveAspectRatio="none"><PATH D="M0 0h1" PATHLENGTH="1"/></SVG>',
                '<svg viewBox="0 0 8 8" preserveAspectRatio="none"><path d="M0 0h1" pathLength="1"></path></svg>',
            ],
            'namespace declarations' => [
                '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:a="b">'
                . '<g a:b="c" xlink:href="#a"/><a:d/></svg>',
                '<svg><g></g></svg>',
            ],
            'namespace declarations that html ignores' => [
                '<svg xmlns="http://www.w3.org/1999/xhtml"><title xmlns="">a</title><g xmlns="a"/></svg>',
                '<svg><title>a</title><g></g></svg>',
            ],
            'nested elements up to the limit' => [
                '<svg>' . str_repeat('<g>', 31) . str_repeat('</g>', 31) . '</svg>',
                '<svg>' . str_repeat('<g>', 31) . str_repeat('</g>', 31) . '</svg>',
            ],
            'nested icon' => [
                '<svg><svg><circle r="1"/></svg><path d="M0 0h1"/></svg>',
                $icon,
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejected(): array
    {
        return [
            'attribute with a name that xml does not accept' => [
                '<svg @click="x()"></svg>',
            ],
            'attribute with an unknown prefix' => [
                '<svg a:b="c"></svg>',
            ],
            'comment next to mathml' => [
                '<!-- a --><math><mi>b</mi></math>',
            ],
            'comment with two hyphens' => [
                '<svg><!-- a -- b --></svg>',
            ],
            'icon in mathml' => [
                '<math><svg></svg><mtext><svg></svg></mtext></math>',
            ],
            'nested elements beyond the limit' => [
                '<svg>' . str_repeat('<g>', 32) . str_repeat('</g>', 32) . '</svg>',
            ],
            'nested elements that php cannot write' => [
                '<svg>' . str_repeat('<g>', 50_000) . str_repeat('</g>', 50_000) . '</svg>',
            ],
            'shape without an icon' => [
                '<path d="M0 0h1"/>',
            ],
            'template' => [
                '<svg><desc><i></i><template><b>c</b></template></desc></svg>',
            ],
            'too many elements' => [
                '<svg>' . str_repeat('<g></g>', 4_096) . '</svg>',
            ],
        ];
    }
}
