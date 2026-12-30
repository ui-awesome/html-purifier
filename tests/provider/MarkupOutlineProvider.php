<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\MarkupOutlineTest;

/**
 * Data provider for {@see MarkupOutlineTest} test cases.
 */
final class MarkupOutlineProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function exact(): array
    {
        return [
            'bogus comments' => [
                'a<!b>c<?d>e</ f>g</>h<![CDATA[<b>]]>i',
                'a#c#e#g h#]]>i',
            ],
            'bogus comment that never closes' => [
                'a<!b',
                'a#',
            ],
            'comment' => [
                'a<!-- <b x> - -- > -->c',
                'a#c',
            ],
            'comment that closes at once' => [
                '<!-->a--><!--->b-->',
                '#a-->#b-->',
            ],
            'comment that closes with a bang' => [
                '<!--a--!>b-->',
                '#b-->',
            ],
            'comment that never closes' => [
                'a<!--<b>--',
                'a#',
            ],
            'doctype and end tag without a name' => [
                '<!DOCTYPE html "a">b</>c<!doctype',
                ' b c ',
            ],
            'end tag with attributes' => [
                '</b a=">"></B "x>',
                '</b></B>',
            ],
            'mathml' => [
                'a<math display="block"><semantics><mrow><mi>x</mi><!-- - --><mo class="a">=</mo></mrow>'
                . '<annotation encoding="tex">x</annotation></semantics></math >b',
                'a#b',
            ],
            'null characters' => [
                "a\0b<i\0>\0",
                'a&b<i&>&',
            ],
            'raw text' => [
                '<script src=a>if (a<b && "<p x>") {}</script><style>a>b{}</STYLE ><title><b></title><textarea></b></textarea>'
                . '<xmp><b></xmp><iframe><b></iframe><noembed><b></noembed><noframes><b></noframes>',
                '<script src="a" number=1></script><style number=2></style><title number=3></title>'
                . '<textarea number=4></textarea><xmp number=5></xmp><iframe number=6></iframe>'
                . '<noembed number=7></noembed><noframes number=8></noframes>',
            ],
            'raw text ends at its own end tag' => [
                '<title></b></titles></title><b>',
                '<title number=1></title><b>',
            ],
            'raw text that never closes' => [
                '<title><b>',
                '<title number=1></title>',
            ],
            'script with a comment' => [
                '<script><!-- a<b --></script><b>',
                '<script number=1></script><b>',
            ],
            'script with a start tag' => [
                '<script>"<script>"</script><b>',
                '<script number=1></script><b>',
            ],
            'select' => [
                'a<select name="a"><optgroup label=b><option value="1" selected>c</option><option>d</optgroup></select>e',
                'a#e',
            ],
            'select whose end tag ends no option' => [
                'a<select><option>b</option></option></select>',
                'a<select><option>b</option></option></select>',
            ],
            'select whose options end each other' => [
                '<select><optgroup><option>a<option>b<optgroup><option>c</optgroup></select><select><option>a<option>b'
                . '</option></option></select>',
                '#<select><option>a<option>b</option></option></select>',
            ],
            'select whose groups end each other' => [
                '<select><optgroup><optgroup></optgroup></optgroup></select>',
                '<select><optgroup><optgroup></optgroup></optgroup></select>',
            ],
            'signs that start no tag' => ['a < b <1 <', 'a < b <1 <'],
            'svg' => [
                'a<svg width="1"><!-- - --><title>b</title><g><path d="M0 0"/><feBlend/></g><style><![CDATA[a>b]]]></style>'
                . '</svg>c',
                'a#c',
            ],
            'svg in another letter case' => [
                '<SVG><G><path></g></Svg>a',
                '#a',
            ],
            'svg that ends itself' => [
                '<svg /><style><![CDATA[a>b]]></style><!--c--></svg>',
                '<svg /><style>_</style>#</svg>',
            ],
            'svg whose end tag ends the element around it' => [
                '<g><svg></g><path/></svg><a><svg><g></g></a/></svg>',
                '<g><svg></g><path/></svg><a><svg><g></g></a/></svg>',
            ],
            'svg whose end tag ends more than one element' => [
                '<svg><g><a><path></g></svg>',
                '#',
            ],
            'tags that are well formed' => [
                "<p class=\"a b\" id='c' x=y/z checked / ><br/></p >",
                "<p class=\"a b\" id='c' x=y/z checked / ><br/></p >",
            ],
            'tags with markup in quotes' => [
                '<p title="a > <b>" id=\'"\'>c</p>',
                '<p title="&a & &b&&" id="_&_" number=1>c</p>',
            ],
            'tags with odd attributes' => [
                "<p a\"b=c'd \"<e =f x= y=z / >",
                '<p a_b="c_d" __e="f" x="y=z" number=1>',
            ],
            'tags with odd names and values' => [
                "<b'c=d><I x=><u =g/h>",
                '<b_c_d number=1><I x="" number=2><u _g="" h="" number=3>',
            ],
            'template' => [
                '<TEMPLATE a="b"><!-- </template><col> --><tr><style>a>b</template></style></x></Template><!--c--><col>',
                '<TEMPLATE a="b">#<tr><style number=1></style></x></Template>#<col>',
            ],
            'unfinished tag' => [
                'a<b c',
                'a',
            ],
            'unfinished tag with a quote' => [
                'a<b c="d>e<i>',
                'a',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function inexact(): array
    {
        return [
            'frameset' => [
                '<!--a--><frameset><!--b-->',
                '#<frameset><!--b-->',
            ],
            'mathml with html' => [
                '<math><mi><b>a</b></mi></math><!--b-->',
                '<math><mi><b>a</b></mi></math><!--b-->',
            ],
            'plaintext' => [
                '<plaintext><b>',
                '<plaintext><b>',
            ],
            'raw text that is not well formed' => [
                '<title a="b',
                '<title a="b',
            ],
            'script with a comment and a start tag' => [
                '<i><script><!--<script></script>--></script>',
                '<i><script><!--<script></script>--></script>',
            ],
            'select with other elements' => [
                '<select><b>a</b></select>',
                '<select><b>a</b></select>',
            ],
            'svg with an html element' => [
                '<svg><foreignObject><p>a</p></foreignObject></svg>',
                '<svg><foreignObject><p>a</p></foreignObject></svg>',
            ],
            'svg with a tag in a cdata section' => [
                '<svg><style><![CDATA[<b>]]></style></svg>',
                '<svg><style><![CDATA[<b>]]></style></svg>',
            ],
            'svg with markup in its style' => [
                '<svg><style><b></style></svg>',
                '<svg><style><b></style></svg>',
            ],
            'svg without an end' => [
                '<svg><path/>',
                '<svg><path/>',
            ],
            'template' => [
                '<p title=">"><template><p title=">">',
                '<p title="&&&" number=1><template><p title=">">',
            ],
            'template with a column' => [
                '<!--a--><template><i></i><col></template><!--b-->',
                '#<template><i></i><col></template><!--b-->',
            ],
            'template with a column after its raw text' => [
                '<template><title></template></title><col></template><!--b-->',
                '<template><title></template></title><col></template><!--b-->',
            ],
            'template with a script that has a comment' => [
                '<template><script><!--</script></template><!--b-->',
                '<template><script><!--</script></template><!--b-->',
            ],
            'template with a template' => [
                '<template><template></template><col></template><!--b-->',
                '<template><template></template><col></template><!--b-->',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function replaced(): array
    {
        return [
            'comments and cdata sections' => [
                '<svg><!--<b>--><style><![CDATA[a>b]]]></style><!-- - --!></svg>',
                '<svg>#<style>_</style>#</svg>',
            ],
            'element that is not closed' => [
                '<g><svg></g></svg>',
                '',
            ],
            'nothing' => [
                '<b>a</b><!--c--><title>d</title>',
                '',
            ],
            'several elements' => [
                'a<svg><path d="M0 0"/></svg>b<math><mi>x</mi></math><select><option a>c</select>',
                '<svg><path d="M0 0"/></svg><math><mi>x</mi></math><select><option a>c</select>',
            ],
        ];
    }
}
