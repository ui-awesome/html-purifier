<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\PurifierFormTest;

/**
 * Data provider for {@see PurifierFormTest} test cases.
 */
final class PurifierFormProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function forms(): array
    {
        return [
            'button' => [
                '<button type="button" onclick="alert(\'Hello world!\')">Click Me!</button>',
                '<button type="button">Click Me!</button>',
            ],
            'button that changes the form or the page' => [
                '<button type="submit" name="a" value="1" disabled formaction="https://evil.example/" form="login"'
                . ' popovertarget="menu" command="show-modal" commandfor="dialog">a</button>',
                '<button type="submit" name="a" value="1" disabled="">a</button>',
            ],
            'control names that hide a member of the form' => [
                '<form><input name="submit"><input name="getElementsByTagName"><input name="classList"><input name="length">'
                . '<input name="__proto__"><input name="constructor"><input name="id"><input name="onclick"><input name="">'
                . '<input name="email"><input name="Submit"><input name="a[b]"></form>',
                '<form><input><input><input><input><input><input><input><input><input><input name="email">'
                . '<input name="Submit"><input name="a[b]"></form>',
            ],
            'control names usual in contact forms' => [
                '<form><input name="name"><textarea name="title"></textarea><input name="action"><input name="method">'
                . '</form>',
                '<form><input name="name"><textarea name="title"></textarea><input><input></form>',
            ],
            'field set and labels' => [
                '<fieldset disabled name="a"><legend>b</legend><label for="c">d</label></fieldset>',
                '<fieldset disabled="" name="a"><legend>b</legend><label>d</label></fieldset>',
            ],
            'form attributes' => [
                '<form action="/a" method="POST" autocomplete="off" name="cookie" target="_top" enctype="x" novalidate>'
                . '</form>',
                '<form action="/a" method="post" autocomplete="off"></form>',
            ],
            'form with an unsafe action and method' => [
                '<form action="javascript:x()" method="dialog"></form>',
                '<form></form>',
            ],
            'form in a form' => [
                '<form><form><input></form></form>',
                '<form><input></form>',
            ],
            'form in a form with text around it' => [
                '<form>a<div>x</form><form>b</div>',
                '<form>a<div>x b</div></form>',
            ],
            'form in a form that was not closed' => [
                '<form>a<div></form><form>b</div></form>c',
                '<form>a<div>b</div></form>c',
            ],
            'gauges' => [
                '<meter value="0.5" min="-1" max="1e2" low=".25" high="5E-1" optimum="1.5e+1">a</meter>'
                . '<progress value=" 3 " max="10">b</progress>',
                '<meter value="0.5" min="-1" max="1e2" low=".25" high="5E-1" optimum="1.5e+1">a</meter>'
                . '<progress value="3" max="10">b</progress>',
            ],
            'gauges with other values' => [
                '<meter value="a" min="1a" max="a1" low="1." high="." optimum="1e">a</meter>'
                . '<progress max="+1"></progress>',
                '<meter>a</meter><progress></progress>',
            ],
            'input types' => [
                '<input type="TEXT" name="a" value="b" placeholder="c" required readonly maxlength="5" minlength="1"'
                . ' size="10" autocomplete="ON"><input type="checkbox" checked><input type="hidden" value="d">'
                . '<input type="number" min="1" max="9" step="any"><input type="email" multiple>',
                '<input type="text" name="a" value="b" placeholder="c" required="" readonly="" maxlength="5"'
                . ' minlength="1" size="10" autocomplete="on"><input type="checkbox" checked=""><input type="hidden"'
                . ' value="d"><input type="number" min="1" max="9" step="any"><input type="email" multiple="">',
            ],
            'input types that are not allowed' => [
                '<input type="password" autocomplete="current-password"><input type="file" accept="x">'
                . '<input type="image" src="a.png" formaction="/b"><input pattern="(a+)+" autofocus>',
                '<input><input><input><input>',
            ],
            'integers at their limits' => [
                '<input size="0" maxlength="2147483647"><input size="-1" maxlength="2147483648">',
                '<input size="0" maxlength="2147483647"><input>',
            ],
            'output and data list' => [
                '<output for="a" name="b">c</output><datalist><option value="d"></option></datalist>',
                '<output name="b">c</output><datalist><option value="d"></option></datalist>',
            ],
            'select' => [
                '<select name="a" multiple size="3" required><optgroup label="b" disabled><option value="1" selected'
                . ' label="c">d<option disabled>e</select>',
                '<select name="a" multiple="" size="3" required=""><optgroup label="b" disabled=""><option value="1"'
                . ' selected="" label="c">d</option><option disabled="">e</option></optgroup></select>',
            ],
            'text area' => [
                '<textarea name="a" rows="2" cols="3" wrap="HARD" placeholder="b"><b>c</b></textarea>',
                '<textarea name="a" rows="2" cols="3" wrap="hard" placeholder="b">&lt;b&gt;c&lt;/b&gt;</textarea>',
            ],
            'text area that closes early' => [
                '<textarea></textarea><script>x()</script>',
                '<textarea></textarea>',
            ],
            'text area with leading line feeds' => [
                "<textarea>\n\na</textarea>",
                "<textarea>\n\na</textarea>",
            ],
        ];
    }
}
