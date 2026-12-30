<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\CssSecurityTest;

use function array_column;

/**
 * Data provider for {@see CssSecurityTest} test cases.
 */
final class CssSecurityProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function declarations(): array
    {
        return [
            'attribute breakout' => [
                'color: red"><script>alert(1)</script>',
                '',
            ],
            'behavior' => [
                'behavior: url(x.htc); BEHAVIOR: url(x.htc); behavio\72 : url(x.htc)',
                '',
            ],
            'binding' => [
                '-moz-binding: url(x.xml#a); -moz-bindin\67: url(x.xml#a)',
                '',
            ],
            'block that swallows a declaration' => [
                'width: calc(1px; color: red',
                '',
            ],
            'block with the wrong closing character' => [
                'width: calc(1px]; color: red); margin: 0',
                'margin: 0',
            ],
            'braces around a declaration' => [
                '{color: red} margin: 0',
                'margin: 0',
            ],
            'closing brace' => [
                'color: red} margin: 0; padding: 0',
                'padding: 0',
            ],
            'comment inside a url' => [
                'background: url(/**/"a.png")',
                '',
            ],
            'comment that is not terminated' => [
                'margin: 0; color: red /* ; padding: 0',
                'margin: 0',
            ],
            'comment that splits a function name' => [
                'background: ur/**/l(javascript:x)',
                '',
            ],
            'comment that splits a keyword' => [
                'color: r/**/ed; -moz-/**/binding: url(a)',
                '',
            ],
            'comment that splits a url and its parenthesis' => [
                'background: url/**/(javascript:x)',
                '',
            ],
            'data URL' => [
                'background: url(data:text/html,<script>alert(1)</script>)',
                '',
            ],
            'escaped colon' => [
                'color\: red',
                '',
            ],
            'escaped escape' => [
                'content: "\\\\"; content: "\\\\\"; color: red',
                'content: "\5c "',
            ],
            'escaped expression' => [
                'width: \65 xpression(alert(1)); width: e\78pression(alert(1))',
                '',
            ],
            'escaped line feed in a string' => [
                "content: \"a\\\nb\\\r\nc\\\fd\"",
                'content: "abcd"',
            ],
            'escaped line feed in a name' => [
                "col\\\nor: red; margin: 0",
                'margin: 0',
            ],
            'escaped parenthesis in a url' => [
                'background: url(a\)b.png)',
                'background: url("a)b.png")',
            ],
            'escaped quote in a string' => [
                'content: "\"; color: red; content: \""',
                'content: "\22 ; color: red; content: \22 "',
            ],
            'escaped surrogate, null and number beyond Unicode' => [
                'content: "\0 \d800 \dfff \110000 \ffffff"',
                "content: \"\u{FFFD}\u{FFFD}\u{FFFD}\u{FFFD}\u{FFFD}\"",
            ],
            'escaped text at the limits of UTF-8 sequences' => [
                'content: "\7f\80\7ff\800\d7ff\e000\ffff\10000\1f600\10ffff"',
                "content: \"\\7f \u{80}\u{7FF}\u{800}\u{D7FF}\u{E000}\u{FFFF}\u{10000}\u{1F600}\u{10FFFF}\"",
            ],
            'escaped url with a script' => [
                'background: \75 rl(javascript:x); background: u\rl(javascript:x)',
                '',
            ],
            'escaped url with an image' => [
                'background: \75 rl(a.png); background: \55\52\4c(b.png)',
                'background: url("a.png"); background: url("b.png")',
            ],
            'escape at the end' => [
                'margin: 0; color: red\\',
                'margin: 0',
            ],
            'expression' => [
                'width: expression(alert(1)); width: EXPRESSION(alert(1)); width: expres/**/sion(alert(1))',
                '',
            ],
            'function name that is a bracket' => [
                'width: \{(a); width: \((a); color: red',
                'color: red',
            ],
            'HTML comment' => [
                'color: red <!-- ; margin: 0; --> color: blue',
                'margin: 0',
            ],
            'import' => [
                '@import "a.css"; @import url(a.css); color: red',
                'color: red',
            ],
            'Internet Explorer filter' => [
                "filter: progid:DXImageTransform.Microsoft.AlphaImageLoader(src='a.png')",
                '',
            ],
            'null byte' => [
                "color: r\0ed; col\0or: red; margin: 0",
                'margin: 0',
            ],
            'null byte in a string' => [
                "content: \"a\0b\"",
                "content: \"a\u{FFFD}b\"",
            ],
            'parenthesis without an opening one' => [
                'color: red); margin: 0',
                'margin: 0',
            ],
            'script URL' => [
                'background: url(javascript:alert(1)); background: url("java\73 cript:alert(1)")',
                '',
            ],
            'string that is not terminated' => [
                'margin: 0; content: "a; color: red',
                'margin: 0',
            ],
            'string that is not terminated on its line' => [
                "content: 'a; color: red\n; margin: 0",
                'margin: 0',
            ],
            'style element in a string' => [
                'content: "</style><script>alert(1)</script><!-- -->"',
                'content: "\3c /style\3e \3c script\3e alert(1)\3c /script\3e \3c !-- --\3e "',
            ],
            'style element in a url' => [
                'background: url("</style><script>")',
                'background: url("%3C/style%3E%3Cscript%3E")',
            ],
            'style element in an identifier' => [
                'font-family: \<\/style\>\<script\>; --\<\/style\>: a',
                'font-family: \3c \2f style\3e \3c script\3e ; --\3c \2f style\3e : a',
            ],
            'url in a string' => [
                'content: "url(javascript:x)"',
                'content: "url(javascript:x)"',
            ],
            'url that is malformed' => [
                'background: url(a b); margin: 0; background: url(a"b); padding: 0',
                'margin: 0; padding: 0',
            ],
            'url that is malformed with an escaped parenthesis' => [
                'background: url(a b\); margin: 0); padding: 0',
                'padding: 0',
            ],
            'url that is malformed with a parenthesis' => [
                'background: url(a(b); padding: 0',
                'padding: 0',
            ],
            'url that is not terminated' => [
                'margin: 0; background: url(a.png; color: red',
                'margin: 0',
            ],
            'url with a control character' => [
                "background: url(a\x01b)",
                '',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function inputs(): array
    {
        $texts = [
            ...array_column(CssProvider::customProperties(), 0),
            ...array_column(CssProvider::declarations(), 0),
            ...array_column(CssProvider::important(), 0),
            ...array_column(CssProvider::urls(), 0),
            ...array_column(CssStylesheetProvider::stylesheets(), 0),
            ...array_column(self::declarations(), 0),
            ...array_column(self::stylesheets(), 0),
        ];

        foreach ([
            ...CssStylesheetProvider::scopedSelectors(),
            ...CssStylesheetProvider::selectors(),
            ...CssStylesheetProvider::unscopableSelectors(),
            ...CssStylesheetProvider::unsupportedSelectors(),
        ] as [$selector]) {
            $texts[] = "{$selector} { color: red }";
        }

        foreach (CssStylesheetProvider::mediaQueries() as [$query]) {
            $texts[] = "@media {$query} { a { color: red } }";
        }

        $data = [];

        foreach ($texts as $text) {
            $data[$text] = [$text];
        }

        return $data;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidUtf8(): array
    {
        return [
            'continuation byte alone' => ["color: red; content: \"\x80\""],
            'encoded surrogate' => ["color: red; content: \"\xED\xA0\x80\""],
            'overlong character' => ["color: red; content: \"\xC0\xBC\""],
            'truncated character' => ["color: red; content: \"\xE2\x82\""],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function repeatedConstructs(): array
    {
        return [
            'combinators' => ['.a>'],
            'comments' => ['/*'],
            'empty rules' => ['a{}'],
            'escapes' => ['\\61'],
            'functions' => ['width:calc('],
            'media rules' => ['@media print{'],
            'parentheses' => ['('],
            'pseudo-classes' => [':not('],
            'rules' => ['a{'],
            'selector list' => ['a,'],
            'strings' => ['"\\'],
            'URLs' => ['url('],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function stylesheets(): array
    {
        return [
            'charset' => [
                '@charset "utf-7"; a { color: red }',
                'a { color: red }',
            ],
            'closing brace without a rule' => [
                '} a { color: red } b { color: blue }',
                'b { color: blue }',
            ],
            'escaped import' => [
                '@\69mport "a.css"; @imp\6frt url(a.css); a { color: red }',
                'a { color: red }',
            ],
            'escaped media rule' => [
                '@\6d edia print { a { color: red } }',
                "@media print {\na { color: red }\n}",
            ],
            'font face' => [
                '@font-face { font-family: a; src: url(a.woff) } a { color: red }',
                'a { color: red }',
            ],
            'import after a rule' => [
                'a { color: red } @import "a.css"; @IMPORT url(a.css) screen;',
                'a { color: red }',
            ],
            'import in a comment wrapper' => [
                '<!-- @import "a.css"; --> a { color: red }',
                'a { color: red }',
            ],
            'import in a media rule' => [
                '@media print { @import "a.css"; a { color: red } }',
                "@media print {\na { color: red }\n}",
            ],
            'import that is not terminated' => [
                '@import "a.css" a { color: red } b { color: blue }',
                'b { color: blue }',
            ],
            'import with a comment' => [
                '@import/**/"a.css"; @/**/import "a.css"; a { color: red } b { margin: 0 }',
                'b { margin: 0 }',
            ],
            'media query with a style element' => [
                '@media print, </style><script> { a { color: red } }',
                '',
            ],
            'null byte in a selector' => [
                "a\0 { color: red }",
                "a\u{FFFD} { color: red }",
            ],
            'property registration' => [
                '@property --x { syntax: "*"; inherits: true; initial-value: url(a) }',
                '',
            ],
            'string that is not terminated' => [
                "a { content: \"; } b { color: red\n } c { color: blue }",
                'c { color: blue }',
            ],
            'string that is not terminated in a selector' => [
                "a[b=\"c] { color: red }\n b { color: blue }",
                '',
            ],
            'style element between rules' => [
                'a { color: red } </style><script>alert(1)</script> b { color: blue }',
                'a { color: red }',
            ],
            'style element in a selector' => ['a</style><script> { color: red }', ''],
            'style element in an attribute selector' => [
                'a[b="</style><script>"] { color: red }',
                'a[b="\3c /style\3e \3c script\3e "] { color: red }',
            ],
            'style element in an escaped selector' => [
                '.\<\/style\>\<script\> { color: red }',
                '.\3c \2f style\3e \3c script\3e  { color: red }',
            ],
        ];
    }
}
