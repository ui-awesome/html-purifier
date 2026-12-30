<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\PurifierTableTest;

/**
 * Data provider for {@see PurifierTableTest} test cases.
 */
final class PurifierTableProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function tables(): array
    {
        return [
            'caption with a heading' => [
                '<table><caption><h2>a</h2><p>b</p></caption><tbody><tr><td>c</td></tr></tbody></table>',
                '<table><caption><h2>a</h2><p>b</p></caption><tbody><tr><td>c</td></tr></tbody></table>',
            ],
            'cell attributes' => [
                '<table><tbody><tr><th scope="COL" abbr="a" colspan="2">a</th><td rowspan="0" headers="x" abbr="b"'
                . ' scope="row" align="left" bgcolor="red">b</td></tr></tbody></table>',
                '<table><tbody><tr><th scope="col" abbr="a" colspan="2">a</th><td rowspan="0">b</td>'
                . '</tr></tbody></table>',
            ],
            'column outside a table' => [
                '<col span="2">a<colgroup><col></colgroup>',
                'a',
            ],
            'column without a group' => [
                '<table><col span="2" width="10%"></table>',
                '<table><colgroup><col span="2" width="10%"></colgroup></table>',
            ],
            'comments between the parts' => [
                '<table><!-- a --><tr><!-- b --><td>c</td><!-- d --></tr><!-- e --></table>',
                '<table><tbody><tr><td>c</td></tr></tbody></table>',
            ],
            'empty row' => [
                '<table><tbody><tr><td rowspan="2">test</td></tr><tr></tr><tr><td>foo</td></tr></tbody></table>',
                '<table><tbody><tr><td rowspan="2">test</td></tr><tr></tr><tr><td>foo</td></tr></tbody></table>',
            ],
            'foot before the body' => [
                '<table><tfoot><tr><td>a</td></tr></tfoot><tbody><tr><td>b</td></tr></tbody></table>',
                '<table><tfoot><tr><td>a</td></tr></tfoot><tbody><tr><td>b</td></tr></tbody></table>',
            ],
            'head without rows' => [
                '<table><thead></thead></table>',
                '<table><thead></thead></table>',
            ],
            'sizes' => [
                '<table width="100%" height="50" border="1" cellpadding="2"><tbody><tr>'
                . '<td width="50%" height="10">a</td>'
                . '</tr></tbody></table>',
                '<table width="100%" height="50"><tbody><tr><td width="50%" height="10">a</td></tr></tbody></table>',
            ],
            'sizes with fractions' => [
                '<table width="99.5%"><colgroup><col width="33.33%"></colgroup><tbody><tr><td width="33.33%" height="1.5px">a'
                . '</td></tr></tbody></table>',
                '<table width="99.5%"><colgroup><col width="33.33%"></colgroup><tbody><tr><td width="33.33%" height="1.5">a'
                . '</td></tr></tbody></table>',
            ],
            'spans at their limits' => [
                '<table><colgroup span="1000"></colgroup><tbody><tr><td colspan="1" rowspan="65534">a</td>'
                . '<td colspan="1000" rowspan="0">b</td></tr></tbody></table>',
                '<table><colgroup span="1000"></colgroup><tbody><tr><td colspan="1" rowspan="65534">a</td>'
                . '<td colspan="1000" rowspan="0">b</td></tr></tbody></table>',
            ],
            'spans beyond their limits' => [
                '<table><colgroup span="0"></colgroup><tbody><tr><td colspan="0" rowspan="65535">a</td>'
                . '<td colspan="1001" rowspan="-1">b</td></tr></tbody></table>',
                '<table><colgroup></colgroup><tbody><tr><td>a</td><td>b</td></tr></tbody></table>',
            ],
            'text and elements outside the cells' => [
                '<table>a<tr>b<td>c</td><p>d</p></tr></table>',
                'ab<p>d</p><table><tbody><tr><td>c</td></tr></tbody></table>',
            ],
        ];
    }
}
