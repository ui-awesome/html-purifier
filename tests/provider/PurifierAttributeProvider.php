<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\PurifierAttributeTest;

use function str_repeat;

/**
 * Data provider for {@see PurifierAttributeTest} test cases.
 */
final class PurifierAttributeProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        return [
            'aria attributes' => [
                '<p aria-label="a" aria-hidden="true" role="note">',
                '<p aria-label="a" aria-hidden="true" role="note"></p>',
            ],
            'aria attribute with an asterisk' => [
                '<p aria-*="a">',
                '<p></p>',
            ],
            'aria attribute with an invalid character' => [
                '<p aria-la"bel="a">',
                '<p></p>',
            ],
            'aria attribute without a name' => [
                '<p aria-="a">',
                '<p></p>',
            ],
            'asterisk' => [
                '<p *="a">',
                '<p></p>',
            ],
            'autoplay' => [
                '<video autoplay></video>',
                '<video></video>',
            ],
            'contenteditable, tabindex and accesskey' => [
                '<p contenteditable tabindex="1" accesskey="s">',
                '<p></p>',
            ],
            'data attributes' => [
                '<p data-test="foo" data-test2="bar" data-test3="baz">test</p>',
                '<p>test</p>',
            ],
            'data attribute that a wildcard name would match' => [
                '<p data-*="a">',
                '<p></p>',
            ],
            'duplicate attribute' => [
                '<p title="a" title="b" TITLE="c">',
                '<p title="a"></p>',
            ],
            'event handlers' => [
                '<p onclick="x()" ONMOUSEOVER="x()" onx>',
                '<p></p>',
            ],
            'id and name' => [
                '<p id="a"><a name="b"></a>',
                '<p><a></a></p>',
            ],
            'id references' => [
                '<p aria-labelledby="a" aria-describedby="b">',
                '<p></p>',
            ],
            'legacy presentational attributes' => [
                '<p align="center"><img src="a.png" border="1" hspace="2">',
                '<p><img src="a.png"></p>',
            ],
            'microdata' => [
                '<div itemscope itemtype="https://schema.org/FAQPage">',
                '<div></div>',
            ],
            'mixed case' => [
                '<P TitLe="A">',
                '<p title="A"></p>',
            ],
            'names with markup characters' => [
                '<p " <a =x a"b=1 <=2 \'>t',
                '<p>t</p>',
            ],
            'non-ascii name' => [
                '<p é="1" aria-é="1">',
                '<p></p>',
            ],
            'prefixed names' => [
                '<p xml:lang="en" xmlns="x" xlink:href="x">',
                '<p></p>',
            ],
            'slashes between attributes' => [
                '<p/title="a"/class="b"/>',
                '<p title="a" class="b"></p>',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function values(): array
    {
        return [
            'boolean with a value' => [
                '<ol reversed="false"></ol>',
                '<ol reversed=""></ol>',
            ],
            'boolean without a value' => [
                '<details open></details>',
                '<details open=""></details>',
            ],
            'class separated by whitespace' => [
                "<p class=' a\n\tb\r\f c '>",
                '<p class="a b c"></p>',
            ],
            'class with case and symbols' => [
                '<p class="A md:w-1/2 é">',
                '<p class="A md:w-1/2 é"></p>',
            ],
            'class with whitespace only' => [
                '<p class=" ">',
                '<p></p>',
            ],
            'coordinates' => [
                '<area coords=" 1, 2 ,3 4,-5.5 ">',
                '<area coords="1,2,3,4,-5.5">',
            ],
            'coordinates that are not numbers' => [
                '<area coords="1,a">',
                '<area>',
            ],
            'coordinates with a letter after' => [
                '<area coords="1,2a">',
                '<area>',
            ],
            'coordinates with a letter before' => [
                '<area coords="a1,2">',
                '<area>',
            ],
            'coordinates without numbers' => [
                '<area coords=" ">',
                '<area>',
            ],
            'datetime' => [
                '<time datetime=" 2026-12-26T10:00:00.5+01:00 "></time>',
                '<time datetime="2026-12-26T10:00:00.5+01:00"></time>',
            ],
            'datetime as a duration' => [
                '<time datetime="P1DT2h3m"></time>',
                '<time datetime="P1DT2h3m"></time>',
            ],
            'datetime of 64 characters' => [
                '<time datetime="' . str_repeat('1', 64) . '"></time>',
                '<time datetime="' . str_repeat('1', 64) . '"></time>',
            ],
            'datetime of 65 characters' => [
                '<time datetime="' . str_repeat('1', 65) . '"></time>',
                '<time></time>',
            ],
            'datetime that is empty' => [
                '<time datetime=""></time>',
                '<time></time>',
            ],
            'datetime with other characters' => [
                '<time datetime="1x"></time><del datetime="x1"></del>',
                '<time></time><del></del>',
            ],
            'direction' => [
                '<p dir="RTL">',
                '<p dir="rtl"></p>',
            ],
            'direction that is unknown' => [
                '<p dir="up">',
                '<p></p>',
            ],
            'hidden' => [
                '<p hidden="until-found">',
                '<p hidden=""></p>',
            ],
            'integer at its limits' => [
                '<ol start="-2147483648"></ol><ol start="2147483647"></ol>',
                '<ol start="-2147483648"></ol><ol start="2147483647"></ol>',
            ],
            'integer beyond its limits' => [
                '<ol start="-2147483649"></ol><ol start="2147483648"></ol>',
                '<ol></ol><ol></ol>',
            ],
            'integer in another form' => [
                '<ol start=" +007 "></ol>',
                '<ol start="7"></ol>',
            ],
            'integer with other characters' => [
                '<ol start="1a"></ol><ol start="a1"></ol><ol start=""></ol><ol start="1.5"></ol>',
                '<ol></ol><ol></ol><ol></ol><ol></ol>',
            ],
            'integer with ten and eleven digits' => [
                '<ol start="0000000012"></ol><ol start="00000000012"></ol>',
                '<ol start="12"></ol><ol></ol>',
            ],
            'language' => [
                '<p lang=" en "><p lang="zh-Hant-TW"><p lang="">',
                '<p lang="en"></p><p lang="zh-Hant-TW"></p><p lang=""></p>',
            ],
            'language that is not a tag' => [
                '<p lang="en_US"><p lang="abcdefghi"><p lang="en-"><p lang="-en"><p lang="en-abcdefghi"><p lang="é">',
                '<p></p><p></p><p></p><p></p><p></p><p></p>',
            ],
            'list type keeps its case' => [
                '<ol type="A"></ol><ol type="a"></ol><ol type="I"></ol><ol type="i"></ol><ol type="1"></ol>',
                '<ol type="A"></ol><ol type="a"></ol><ol type="I"></ol><ol type="i"></ol><ol type="1"></ol>',
            ],
            'list type that is unknown' => [
                '<ol type="x"></ol>',
                '<ol></ol>',
            ],
            'list with reversed, start and type' => [
                '<ol reversed="reversed" start="3" type="i"><li>x</li></ol>',
                '<ol reversed="" start="3" type="i"><li>x</li></ol>',
            ],
            'list value' => [
                '<ol><li value="-3">a</li></ol>',
                '<ol><li value="-3">a</li></ol>',
            ],
            'role with several tokens' => [
                '<p role="  none  presentation ">',
                '<p role="none presentation"></p>',
            ],
            'text with a line break' => [
                "<p title='a\r\nb&#13;c'>",
                "<p title=\"a\nb\nc\"></p>",
            ],
            'text with a null character' => [
                "<p title='a\0b'>",
                "<p title=\"a\u{FFFD}b\"></p>",
            ],
            'text with invalid utf-8' => [
                "<p title='a\xFF'>",
                "<p title=\"a\u{FFFD}\"></p>",
            ],
            'text with markup' => [
                '<p title="<b>&quot;&amp;\'' . "\u{A0}" . '" lang="a">a &lt;b title="x"&gt;',
                '<p title="&lt;b&gt;&quot;&amp;\'&nbsp;" lang="a">a &lt;b title="x"&gt;</p>',
            ],
            'text with whitespace only' => [
                '<p title="   ">',
                '<p title="   "></p>',
            ],
            'text without a value' => [
                '<p title>',
                '<p title=""></p>',
            ],
            'translate' => [
                '<p translate="NO"><p translate="maybe">',
                '<p translate="no"></p><p></p>',
            ],
        ];
    }
}
