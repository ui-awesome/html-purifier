<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\provider;

use Closure;
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\tests\PurifierIdTest;
use uiawesome\htmlpurifier\Url;

/**
 * Data provider for {@see PurifierIdTest} test cases.
 */
final class PurifierIdProvider
{
    /**
     * @return array<string, array{Closure(Policy): Policy, string, string}>
     */
    public static function ids(): array
    {
        $prefixed = static fn(Policy $policy): Policy => $policy->withIds('u-');
        $plain = static fn(Policy $policy): Policy => $policy->withIds();

        return [
            'anchor and map names' => [
                $prefixed,
                '<a name="a">b</a><map name="c"></map><img name="d">',
                '<a name="u-a">b</a><map name="u-c"></map><img>',
            ],
            'aria references' => [
                $prefixed,
                '<p aria-labelledby=" a  b" aria-describedby="a" aria-controls="a" aria-owns="a" aria-details="a"'
                . ' aria-activedescendant="a" aria-flowto="a" aria-errormessage="a" aria-label="a">',
                '<p aria-labelledby="u-a u-b" aria-describedby="u-a" aria-controls="u-a" aria-owns="u-a"'
                . ' aria-details="u-a" aria-activedescendant="u-a" aria-flowto="u-a" aria-errormessage="u-a"'
                . ' aria-label="a"></p>',
            ],
            'form references' => [
                static fn(Policy $policy): Policy => $policy->withIds('u-')->withForms(),
                '<label for="a">b</label><input id="a" name="a" list="c"><datalist id="c"></datalist>'
                . '<output for="a c" name="d"></output>',
                '<label for="u-a">b</label><input id="u-a" name="a" list="u-c"><datalist id="u-c"></datalist>'
                . '<output for="u-a u-c" name="d"></output>',
            ],
            'fragment links' => [
                $prefixed,
                '<a href="#a">a</a><a href=" #b">b</a><a href="#">c</a><a href="/d#a">d</a><a href="#u-e">e</a>',
                '<a href="#u-a">a</a><a href="#u-b">b</a><a href="#">c</a><a href="/d#a">d</a><a href="#u-e">e</a>',
            ],
            'fragment links with a base url' => [
                static fn(Policy $policy): Policy => $policy
                    ->withIds('u-')
                    ->withUrl(new Url()->withBase('https://a.example/b')),
                '<a href=" #c">c</a><a href="/d#c">d</a>',
                '<a href="https://a.example/b#u-c">c</a><a href="https://a.example/d#c">d</a>',
            ],
            'fragment links with control characters' => [
                $prefixed,
                '<a href="#f&#9;oo">a</a><a href="&#1; &#13;#&#10;b&#13; &#31;">b</a><a href="&#9;/d#&#9;c">c</a>',
                '<a href="#u-foo">a</a><a href="#u-b">b</a><a href="/d#c">c</a>',
            ],
            'fragment links with control characters and a base url' => [
                static fn(Policy $policy): Policy => $policy
                    ->withIds('u-')
                    ->withUrl(new Url()->withBase('https://a.example/b')),
                '<a href="#f&#9;oo">go</a><p id="foo">target</p>',
                '<a href="https://a.example/b#u-foo">go</a><p id="u-foo">target</p>',
            ],
            'id of a frame that is removed' => [
                static fn(Policy $policy): Policy => $policy->withIframes('a.example')->withIds(),
                '<iframe id="x"></iframe><p id="x">a</p><iframe src="https://a.example/" id="y"></iframe><p id="y">b</p>',
                '<p id="x">a</p><iframe src="https://a.example/" id="y"></iframe><p>b</p>',
            ],
            'id of a frame that is removed and repeated' => [
                static fn(Policy $policy): Policy => $policy->withIframes('a.example')->withIds(),
                '<p id="x">a</p><iframe id="x"></iframe><p id="x">b</p><iframe></iframe>',
                '<p id="x">a</p><p>b</p>',
            ],
            'id of an element beyond the depth' => [
                static fn(Policy $policy): Policy => $policy->withIds()->withMaxDepth(1),
                '<p><b id="x">a</b></p><p id="x">b</p>',
                '<p></p><p id="x">b</p>',
            ],
            'image map' => [
                $prefixed,
                '<img src="m.gif" usemap="#Map"><map name="Map"><area shape="poly" coords="224,2,235,2,250,10"'
                . ' href="https://test.com"><area href="javascript:x()"></map>',
                '<img src="m.gif" usemap="#u-Map"><map name="u-Map"><area shape="poly" coords="224,2,235,2,250,10"'
                . ' href="https://test.com"><area></map>',
            ],
            'image map reference without a number sign' => [$prefixed, '<img usemap="Map">', '<img>'],
            'image map without the id feature' => [
                static fn(Policy $policy): Policy => $policy,
                '<img src="m.gif" usemap="#Map"><map name="Map"><area shape="rect"></map>',
                '<img src="m.gif"><map><area shape="rect"></map>',
            ],
            'invalid ids' => [
                $prefixed,
                '<p id=""><p id="a b"><p id=" a"><p id="a&#10;"><p id="é&quot;">',
                '<p></p><p></p><p></p><p></p><p id="u-é&quot;"></p>',
            ],
            'prefix that is already there' => [
                $prefixed,
                '<p id="u-a"><p id="u-"><p id="U-a">',
                '<p id="u-a"></p><p id="u-"></p><p id="u-U-a"></p>',
            ],
            'repeated ids' => [
                $prefixed,
                '<p id="a"><p id="a" title="b"><p id="u-a"><p id="A"><p id="0"><p id="0">',
                '<p id="u-a"></p><p title="b"></p><p></p><p id="u-A"></p><p id="u-0"></p><p></p>',
            ],
            'table headers' => [
                $prefixed,
                '<table><tbody><tr><th id="a">b</th><td headers="a c">d</td></tr></tbody></table>',
                '<table><tbody><tr><th id="u-a">b</th><td headers="u-a u-c">d</td></tr></tbody></table>',
            ],
            'without a prefix' => [
                $plain,
                '<p id="a"><a href="#a" name="b">c</a><a href="#">d</a><img usemap="#b">',
                '<p id="a"><a href="#a" name="b">c</a><a href="#">d</a><img usemap="#b"></p>',
            ],
        ];
    }
}
