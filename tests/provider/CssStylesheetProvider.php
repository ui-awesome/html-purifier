<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\CssStylesheetTest;

/**
 * Data provider for {@see CssStylesheetTest} test cases.
 */
final class CssStylesheetProvider
{
    /**
     * @return array<string, array{string}>
     */
    public static function invalidScopes(): array
    {
        return [
            'class followed by a line feed' => [".a\n"],
            'class that starts with a digit' => ['.1a'],
            'class with a dash and a digit' => ['.-1'],
            'class with a pseudo-class' => ['.a:hover'],
            'class with an escape' => ['.a\\{'],
            'name without a prefix' => ['a'],
            'only a dash' => ['.-'],
            'only a prefix' => ['.'],
            'space' => [' '],
            'space before the class' => [' .a'],
            'two classes' => ['.a.b'],
            'two selectors' => ['.a, .b'],
            'universal selector' => ['*'],
        ];
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function mediaQueries(): array
    {
        return [
            'boolean feature' => [
                '(COLOR)',
                '(color)',
            ],
            'colon after a range value' => [
                '(1px < width: 2px)',
                null,
            ],
            'colon with a function' => [
                '(min-width: calc(1px + 2em))',
                '(min-width: calc(1px + 2em))',
            ],
            'comment between words' => [
                'screen/**/and/**/(width)',
                'screen and (width)',
            ],
            'condition in parentheses' => [
                '((width) and (height)) or (not (color))',
                '((width) and (height)) or (not (color))',
            ],
            'empty parentheses' => [
                '()',
                null,
            ],
            'empty prelude' => [
                '',
                null,
            ],
            'empty query in a list' => [
                'screen,,print',
                null,
            ],
            'equal range' => [
                '(width = 1px)',
                '(width = 1px)',
            ],
            'equal range between two values' => [
                '(1px = width = 1px)',
                null,
            ],
            'feature in a function' => [
                'screen and(width)',
                null,
            ],
            'feature value named like a feature' => [
                '(hover:hover) and (any-pointer: coarse)',
                '(hover: hover) and (any-pointer: coarse)',
            ],
            'feature without a value' => [
                '(width:)',
                null,
            ],
            'list of queries' => [
                'Screen , PRINT,all',
                'screen, print, all',
            ],
            'media type and a list of conditions' => [
                'only screen and (width) and (height)',
                'only screen and (width) and (height)',
            ],
            'media type and a negated condition' => [
                'not speech and not (width)',
                'not speech and not (width)',
            ],
            'media type and an alternative' => [
                'screen and (width) or (height)',
                null,
            ],
            'media type in parentheses' => [
                '(screen)',
                null,
            ],
            'line names as a value' => [
                '(width: [a])',
                null,
            ],
            'missing condition' => [
                'screen and',
                null,
            ],
            'mixed operators' => [
                '(width) and (height) or (color)',
                null,
            ],
            'negated condition' => [
                'NOT (width)',
                'not (width)',
            ],
            'negated condition in a sequence' => [
                'not (width) and (height)',
                null,
            ],
            'nested parentheses' => [
                '(((width: 1px)))',
                '(((width: 1px)))',
            ],
            'only without a media type' => [
                'only (width)',
                null,
            ],
            'range between two values' => [
                '(400px<=width<=700px)',
                '(700px >= width >= 400px)',
            ],
            'range between two values from high to low' => [
                '(700px > width >= 400px)',
                '(700px > width >= 400px)',
            ],
            'range between two values in both directions' => [
                '(400px < width > 700px)',
                null,
            ],
            'range between two values with a missing value' => [
                '(400px < width <)',
                null,
            ],
            'range between two values with a strict end' => [
                '(400px <= width < 700px)',
                '(700px > width >= 400px)',
            ],
            'range between values without a feature' => [
                '(1px < 2px)',
                null,
            ],
            'range with an unknown unit' => [
                '(1foo < width < 2px)',
                null,
            ],
            'range with an unknown unit at the end' => [
                '(1px < width < 2foo)',
                null,
            ],
            'range with the feature first' => [
                '(width<600px)',
                '(600px > width)',
            ],
            'range with the feature first and no reversal' => [
                '(width>=600px)',
                '(width >= 600px)',
            ],
            'range with the feature last' => [
                '(600px<=width)',
                '(width >= 600px)',
            ],
            'range with the feature last and no reversal' => [
                '(600px>width)',
                '(600px > width)',
            ],
            'ratio' => [
                '(min-aspect-ratio:16/9)',
                '(min-aspect-ratio: 16 / 9)',
            ],
            'ratio in a range' => [
                '(4/3 < aspect-ratio)',
                '(aspect-ratio > 4 / 3)',
            ],
            'several alternatives' => [
                '(width) or (height) or (grid)',
                '(width) or (height) or (grid)',
            ],
            'square brackets' => [
                '[width]',
                null,
            ],
            'string value' => [
                '(width: "1px")',
                null,
            ],
            'two media types' => [
                'screen print',
                null,
            ],
            'unknown feature' => [
                '(foo: 1px)',
                null,
            ],
            'unknown feature that only contains a known name' => [
                '(xmin-width: 1px)',
                null,
            ],
            'unknown media type' => [
                'tv',
                null,
            ],
            'url value' => [
                '(width: url(a))',
                null,
            ],
            'variable value' => [
                '(width: var(--x))',
                null,
            ],
            'vendor feature' => [
                '(-webkit-min-device-pixel-ratio: 2)',
                null,
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function scopedSelectors(): array
    {
        return [
            'adjacent sibling of a descendant' => [
                '* img[tabindex="0"] + div',
                '.user-content * img[tabindex="0"] + div',
            ],
            'attributes and a legacy pseudo-element' => [
                '.fonts-stage-2 [aria-label][data-balloon-pos]:after',
                '.user-content .fonts-stage-2 [aria-label][data-balloon-pos]::after',
            ],
            'body' => [
                'body',
                '.user-content',
            ],
            'body in a later position' => [
                '.dark body p',
                '.user-content .dark body p',
            ],
            'body with a class and a pseudo-element' => [
                'BODY.a::before',
                '.user-content.a::before',
            ],
            'child of the body' => [
                'body>p',
                '.user-content > p',
            ],
            'child of the root and its body' => [
                'html > body > p',
                '.user-content > p',
            ],
            'compound selectors in a list' => [
                'p:is(.a, b):not([c])',
                '.user-content p:is(.a, b):not([c])',
            ],
            'container' => [
                '.user-content',
                '.user-content',
            ],
            'container in a pseudo-class' => [
                'p:not(.user-content)',
                '.user-content p:not(.user-content)',
            ],
            'container with a type and a child' => [
                'div.user-content > p',
                'div.user-content > p',
            ],
            'container without the letter case' => [
                '.User-Content',
                '.user-content .User-Content',
            ],
            'descendant' => [
                'p a',
                '.user-content p a',
            ],
            'has with a sibling of a descendant' => [
                'p:has(+ a b)',
                '.user-content p:has(+ a b)',
            ],
            'list' => [
                'a,body,b',
                '.user-content a, .user-content, .user-content b',
            ],
            'nested body' => [
                'body body',
                '.user-content body',
            ],
            'position in a filtered list' => [
                'p:nth-child(1 of .a)',
                '.user-content p:nth-child(1 of .a)',
            ],
            'pseudo-element' => [
                '::before',
                '.user-content ::before',
            ],
            'root' => [
                ':root',
                '.user-content',
            ],
            'root and body with classes' => [
                'html.dark body#x.y p',
                '.user-content.dark#x.y p',
            ],
            'root in a later position' => [
                'p :root',
                '.user-content p :root',
            ],
            'root pseudo-class on a type' => [
                'p:root',
                '.user-content p:root',
            ],
            'root type with its pseudo-class' => [
                'html:root:hover',
                '.user-content:hover',
            ],
            'siblings in the container' => [
                '.user-content p:first-child:not(:nth-last-of-type(2))',
                '.user-content p:first-child:not(:nth-last-of-type(2))',
            ],
            'text that looks like a pseudo-class' => [
                '.user-content[title=":first-child"].a\:only-child',
                '.user-content[title=":first-child"].a\3a only-child',
            ],
            'universal selector' => [
                '*',
                '.user-content *',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function selectors(): array
    {
        return [
            'attribute' => [
                '[data-x]',
                '[data-x]',
            ],
            'attribute equal to an identifier' => [
                'a[ b = c ]',
                'a[b="c"]',
            ],
            'attribute flag' => [
                '[a="b" I],[a=b s]',
                '[a="b" i], [a="b" s]',
            ],
            'attribute named like a pseudo-element' => [
                '[before=after]',
                '[before="after"]',
            ],
            'attribute operators' => [
                'a[href^="https"][b~="c"][d|=e][f$=g][h*=i]',
                'a[href^="https"][b~="c"][d|="e"][f$="g"][h*="i"]',
            ],
            'attribute value with special characters' => [
                '[a="<b>\"]"]',
                '[a="\3c b\3e \22 ]"]',
            ],
            'class and ID' => [
                '.a.B#c-1#-d#--e.after',
                '.a.B#c-1#-d#--e.after',
            ],
            'combinators' => [
                'a>b+c~d e',
                'a > b + c ~ d e',
            ],
            'combinators with comments' => [
                'a /**/ > /**/ b /**/ /**/ c',
                'a > b c',
            ],
            'comment between simple selectors' => [
                'a/**/.b',
                'a.b',
            ],
            'direction' => [
                'p:dir( LTR ), p:dir(rtl)',
                'p:dir(ltr), p:dir(rtl)',
            ],
            'escaped names' => [
                '.a\:b#\31 a, \61 [\62 ], .\31',
                '.a\3a b#\31 a, a[b], .\31 ',
            ],
            'has with every combinator' => [
                'p:has(a b, > c, +d, ~ e > f)',
                'p:has(a b, > c, + d, ~ e > f)',
            ],
            'has with only-child' => [
                'p:has(br:only-child)',
                'p:has(br:only-child)',
            ],
            'language' => [
                'p:lang(es), p:lang("fr-*", de)',
                'p:lang(es), p:lang("fr-*", de)',
            ],
            'language named like a pseudo-element' => [
                'p:lang(before, after)',
                'p:lang(before, after)',
            ],
            'legacy pseudo-elements' => [
                'a:before,a:AFTER,p:first-line,p:first-letter',
                'a::before, a::after, p::first-line, p::first-letter',
            ],
            'logical pseudo-classes' => [
                ':is(ul, ol) > li:NOT(.a, :first-child a):where(*)',
                ':is(ul, ol) > li:not(.a, :first-child a):where(*)',
            ],
            'non-ASCII names' => [
                '.größe #日本',
                '.größe #日本',
            ],
            'position' => [
                'li:nth-child(2n+1), li:nth-last-child(2), li:nth-of-type(ODD), li:nth-last-of-type( even )',
                'li:nth-child(2n+1), li:nth-last-child(2), li:nth-of-type(odd), li:nth-last-of-type(even)',
            ],
            'position in a filtered list without a space' => [
                'a:nth-child(1 of.b)',
                'a:nth-child(1 of .b)',
            ],
            'position in every form' => [
                ':nth-child(n):nth-child(-N):nth-child(+n):nth-child(-n+3):nth-child(-2n - 1):nth-child(+5)'
                    . ':nth-child(n-1):nth-child(2n- 1):nth-child( 10n + 01 )',
                ':nth-child(n):nth-child(-n):nth-child(+n):nth-child(-n+3):nth-child(-2n-1):nth-child(+5)'
                    . ':nth-child(n-1):nth-child(2n-1):nth-child(10n+01)',
            ],
            'position in a filtered list' => [
                'li:nth-child(2n + 1 of .a b, c), li:nth-last-child(1 OF d)',
                'li:nth-child(2n+1 of .a b, c), li:nth-last-child(1 of d)',
            ],
            'pseudo-classes' => [
                'a:active:any-link:focus:focus-visible:focus-within:HOVER:link:target:visited',
                'a:active:any-link:focus:focus-visible:focus-within:hover:link:target:visited',
            ],
            'pseudo-classes of form controls' => [
                ':checked:disabled:enabled:optional:placeholder-shown:read-only:read-write:required',
                ':checked:disabled:enabled:optional:placeholder-shown:read-only:read-write:required',
            ],
            'pseudo-elements' => [
                '::before,a ::AFTER,b::marker,c::placeholder,d::selection,e:hover::first-line,f::first-letter',
                '::before, a ::after, b::marker, c::placeholder, d::selection, e:hover::first-line, f::first-letter',
            ],
            'structural pseudo-classes' => [
                ':root:empty:first-child:first-of-type:last-child:last-of-type:only-child:only-of-type',
                ':root:empty:first-child:first-of-type:last-child:last-of-type:only-child:only-of-type',
            ],
            'type and universal' => [
                'H1 , *, *.a , before',
                'h1, *, *.a, before',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function stylesheets(): array
    {
        return [
            'at-rule in a rule' => [
                'a { color: red; @media print { color: blue } margin: 0 }',
                '.user-content a { color: red; margin: 0 }',
            ],
            'at-rules that are not supported' => [
                '@charset "a"; @import url(a.css); @import "a.css" screen; @namespace svg url(a);'
                    . '@font-face { font-family: a; src: url(a) } @keyframes a { from { color: red } }'
                    . '@page { margin: 0 } @property --x { syntax: "*" } @supports (color: red) { a { color: red } }'
                    . '@container (width > 1px) { a { color: red } } @layer a, b; @layer a { a { color: red } }'
                    . '@scope (a) { a { color: red } } @foo; @bar {} p { color: red }',
                '.user-content p { color: red }',
            ],
            'at-rules without a prelude' => [
                '@foo; a { color: red }',
                '.user-content a { color: red }',
            ],
            'comments around rules' => [
                "/*! important comment */\nh1{color:white;text-align:center} /*! another */\n"
                    . 'p{font-family:verdana;font-size:20px}',
                ".user-content h1 { color: white; text-align: center }\n"
                    . '.user-content p { font-family: verdana; font-size: 20px }',
            ],
            'declarations without a rule' => [
                'color: red; margin: 0',
                '',
            ],
            'empty media rule' => [
                '@media print {} @media print { a {} } a { color: red }',
                '.user-content a { color: red }',
            ],
            'empty rules' => [
                'a {} b { } c { color: 1px } d { color: red }',
                '.user-content d { color: red }',
            ],
            'empty sheet' => [
                " \n",
                '',
            ],
            'HTML comment wrapper' => [
                '<!-- p{color:red} -->',
                '.user-content p { color: red }',
            ],
            'HTML comment wrapper in a media rule' => [
                '@media print { <!-- a{color:red} --> b{color:red} }',
                '',
            ],
            'HTML comment wrapper in a selector' => [
                'a <!-- b { color: red }',
                '.user-content a b { color: red }',
            ],
            'media rule before a rule' => [
                '@media print { div {color:red} } div {font-size:3em}',
                "@media print {\n.user-content div { color: red }\n}\n.user-content div { font-size: 3em }",
            ],
            'media rule in uppercase with two rules' => [
                '@MEDIA screen and (max-width:600px){a{color:red}b{color:blue}}',
                "@media screen and (max-width: 600px) {\n"
                    . ".user-content a { color: red }\n.user-content b { color: blue }\n}",
            ],
            'media rule with a declaration' => [
                '@media print { color: red; a { color: red } }',
                '',
            ],
            'media rule with a semicolon' => [
                '@media print; a { color: red }',
                '.user-content a { color: red }',
            ],
            'media rule without a space' => [
                '@media(color){a{color:red}}',
                "@media (color) {\n.user-content a { color: red }\n}",
            ],
            'media rules nested' => [
                '@media print { @media (color) { a { color: red } } }',
                "@media print {\n@media (color) {\n.user-content a { color: red }\n}\n}",
            ],
            'nested rule' => [
                'a { color: red; b { color: blue } &:hover { color: blue } margin: 0 }',
                '.user-content a { color: red; margin: 0 }',
            ],
            'rule without a selector' => [
                '{ color: red } a { color: red }',
                '.user-content a { color: red }',
            ],
            'semicolon before a rule' => [
                '; a { color: red } b { color: red }',
                '.user-content b { color: red }',
            ],
            'unknown at-rule with a media block' => [
                '@foo { @media print { a { color: red } } }',
                '',
            ],
            'unterminated rule' => [
                'a { color: red } b { color: red',
                '.user-content a { color: red }',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unscopableSelectors(): array
    {
        return [
            'ancestor in a filtered position' => ['p:nth-child(1 of html p)'],
            'ancestor in a has condition' => ['p:has(a:is(html *))'],
            'ancestor in a logical pseudo-class' => ['p:is(html:has(input[value^="a"]) *)'],
            'ancestor in a negation' => ['p:not(.logged-in *)'],
            'first child' => ['.user-content:first-child'],
            'first child in a class' => ['div.a.user-content.b:first-child p'],
            'first child in a logical pseudo-class' => ['.user-content:is(.a, :first-child)'],
            'first child in a negation of a string' => ['.user-content[title=":a"]:not([title="b"]:first-child)'],
            'first child of the body' => ['html > body:first-child p'],
            'first of its type' => ['.user-content:first-of-type'],
            'has on the body' => ['html body:has(~ input)'],
            'has on the container' => ['.user-content:has(+ input[value^="a"])'],
            'has on the container in a negation' => ['.user-content:not(:has(a))'],
            'has on the root' => [':root:has(a)'],
            'last child' => ['.user-content:last-child'],
            'last of its type' => ['.user-content:last-of-type'],
            'last of its type in a negation' => ['.user-content:not(:last-of-type)'],
            'only child' => ['.user-content:only-child'],
            'only child in nested pseudo-classes' => ['.user-content:where(:not(:is(:only-child)))'],
            'only one of its type' => ['.user-content:only-of-type'],
            'position of the container' => ['.user-content:nth-child(1 of .a)'],
            'position of the container from the end' => ['body:nth-last-child(2)'],
            'position of the container in its type' => ['.user-content:nth-of-type(1)'],
            'position of the container in its type from the end' => ['html:nth-last-of-type(1)'],
            'sibling of the body' => ['body ~ div'],
            'sibling of the container' => ['.user-content + div p'],
            'sibling of the root' => ['html + body'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsupportedSelectors(): array
    {
        return [
            'attribute flag that is unknown' => ['[a=b x]'],
            'attribute flag without a value' => ['[a i]'],
            'attribute name that is a string' => ['["a"]'],
            'attribute with a namespace' => ['[a|b]'],
            'attribute with an empty name' => ['[]'],
            'attribute with an unknown operator' => ['[a!=b]'],
            'attribute with more than a flag' => ['[a=b i s]'],
            'attribute without a value' => ['[a=]'],
            'class that is a number' => ['.1a'],
            'class without a name' => ['a.'],
            'column combinator' => ['a || b'],
            'combinator at the end' => ['a >'],
            'combinator at the start' => ['> a'],
            'combinator twice' => ['a > > b'],
            'curly block in a pseudo-class' => [':is({a})'],
            'direction that is a string' => [':dir("ltr")'],
            'direction that is unknown' => [':dir(auto)'],
            'direction twice' => [':dir(ltr rtl)'],
            'empty argument' => [':is()'],
            'empty direction' => [':dir()'],
            'empty language' => [':lang(es,)'],
            'empty selector in a list' => ['a,,b'],
            'has with an empty relative selector' => [':has(>)'],
            'ID that starts with a dash and a digit' => ['#-1'],
            'ID that starts with a digit' => ['#1a'],
            'language that is a number' => [':lang(1)'],
            'languages without a comma' => [':lang(es de)'],
            'namespace' => ['svg|a'],
            'nesting selector' => ['&.a'],
            'number' => ['a 1'],
            'parentheses' => ['(a)'],
            'percentage' => ['50%'],
            'position of a type in a filtered list' => [':nth-of-type(1 of a)'],
            'position that is a decimal' => [':nth-child(1.5)'],
            'position that is a string' => [':nth-child("odd")'],
            'position that is not terminated' => [':nth-child(2n+)'],
            'position with a comment in the step' => [':nth-child(2/**/n)'],
            'position with a prefix' => [':nth-child(x odd)'],
            'position with a space after the sign' => [':nth-child(+ 1)'],
            'position with a space in the step' => [':nth-child(2 n)'],
            'position with a suffix' => [':nth-child(odd x)'],
            'position with an empty filter' => [':nth-child(1 of)'],
            'position with two numbers' => [':nth-child(1 2)'],
            'position without a step' => [':nth-child()'],
            'position without a step before the filter' => [':nth-child(of a)'],
            'pseudo-class after a legacy pseudo-element' => ['a:before:hover'],
            'pseudo-class after a pseudo-element' => ['a::before:hover'],
            'pseudo-class that is unknown' => ['a:foo'],
            'pseudo-class with unknown arguments' => ['a:foo(b)'],
            'pseudo-class without its arguments' => ['a:not'],
            'pseudo-element before a combinator' => ['a::before b'],
            'pseudo-element in a list' => [':is(a::before)'],
            'pseudo-element in a legacy form' => ['a:marker'],
            'pseudo-element that is unknown' => ['a::part'],
            'pseudo-element with a vendor prefix' => ['a::-webkit-scrollbar'],
            'pseudo-element with arguments' => ['a::slotted(b)'],
            'shadow host' => [':host'],
            'space after a colon' => ['a: hover'],
            'space after a dot' => ['. a'],
            'string' => ['"a"'],
            'three colons' => ['a:::before'],
            'two type selectors' => ['a/**/b'],
            'type after a class' => ['.a*'],
            'unsupported selector in a list' => ['a, b:foo'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validScopes(): array
    {
        return [
            'class' => ['.a'],
            'class that starts with a dash' => ['.-a_B-1'],
            'class with one character' => ['._'],
            'ID' => ['#post-12'],
        ];
    }
}
