<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\CssTest;

/**
 * Data provider for {@see CssTest} test cases.
 */
final class CssProvider
{
    /**
     * Valid value of every default property.
     */
    private const array VALUES = [
        'accent-color' => 'auto',
        'align-content' => 'space-between',
        'align-items' => 'center',
        'align-self' => 'center',
        'aspect-ratio' => '16 / 9',
        'background' => 'linear-gradient(to right, #000, #fff) no-repeat',
        'background-attachment' => 'scroll',
        'background-blend-mode' => 'multiply',
        'background-clip' => 'padding-box',
        'background-color' => 'rebeccapurple',
        'background-image' => 'linear-gradient(to right, #000, #fff)',
        'background-origin' => 'padding-box',
        'background-position' => '50% 0',
        'background-position-x' => '10px',
        'background-position-y' => '10px',
        'background-repeat' => 'no-repeat',
        'background-size' => 'cover',
        'block-size' => '50%',
        'border' => '1px solid rgb(0, 0, 0)',
        'border-block' => '1px solid rgb(0, 0, 0)',
        'border-block-color' => 'red #0f0',
        'border-block-end' => '1px solid rgb(0, 0, 0)',
        'border-block-end-color' => 'rebeccapurple',
        'border-block-end-style' => 'solid',
        'border-block-end-width' => 'thin',
        'border-block-start' => '1px solid rgb(0, 0, 0)',
        'border-block-start-color' => 'rebeccapurple',
        'border-block-start-style' => 'solid',
        'border-block-start-width' => 'thin',
        'border-block-style' => 'solid dashed',
        'border-block-width' => 'thin 2px',
        'border-bottom' => '1px solid rgb(0, 0, 0)',
        'border-bottom-color' => 'rebeccapurple',
        'border-bottom-left-radius' => '4px',
        'border-bottom-right-radius' => '4px',
        'border-bottom-style' => 'solid',
        'border-bottom-width' => 'thin',
        'border-collapse' => 'collapse',
        'border-color' => 'red #0f0 blue #00ff00',
        'border-end-end-radius' => '4px',
        'border-end-start-radius' => '4px',
        'border-image' => 'linear-gradient(red, blue) 30 / 10px stretch',
        'border-image-outset' => '2',
        'border-image-repeat' => 'round',
        'border-image-slice' => '30 fill',
        'border-image-source' => 'linear-gradient(to right, #000, #fff)',
        'border-image-width' => '2',
        'border-inline' => '1px solid rgb(0, 0, 0)',
        'border-inline-color' => 'red #0f0',
        'border-inline-end' => '1px solid rgb(0, 0, 0)',
        'border-inline-end-color' => 'rebeccapurple',
        'border-inline-end-style' => 'solid',
        'border-inline-end-width' => 'thin',
        'border-inline-start' => '1px solid rgb(0, 0, 0)',
        'border-inline-start-color' => 'rebeccapurple',
        'border-inline-start-style' => 'solid',
        'border-inline-start-width' => 'thin',
        'border-inline-style' => 'solid dashed',
        'border-inline-width' => 'thin 2px',
        'border-left' => '1px solid rgb(0, 0, 0)',
        'border-left-color' => 'rebeccapurple',
        'border-left-style' => 'solid',
        'border-left-width' => 'thin',
        'border-radius' => '10px / 20px',
        'border-right' => '1px solid rgb(0, 0, 0)',
        'border-right-color' => 'rebeccapurple',
        'border-right-style' => 'solid',
        'border-right-width' => 'thin',
        'border-spacing' => '2px 4px',
        'border-start-end-radius' => '4px',
        'border-start-start-radius' => '4px',
        'border-style' => 'solid dashed dotted none',
        'border-top' => '1px solid rgb(0, 0, 0)',
        'border-top-color' => 'rebeccapurple',
        'border-top-left-radius' => '4px',
        'border-top-right-radius' => '4px',
        'border-top-style' => 'solid',
        'border-top-width' => 'thin',
        'border-width' => 'thin 2px medium 0',
        'box-decoration-break' => 'clone',
        'box-shadow' => '0 1px 3px rgba(0, 0, 0, .2)',
        'box-sizing' => 'border-box',
        'break-after' => 'page',
        'break-before' => 'page',
        'break-inside' => 'avoid',
        'caption-side' => 'bottom',
        'caret-color' => 'auto',
        'clear' => 'both',
        'color' => 'rebeccapurple',
        'column-count' => '3',
        'column-fill' => 'balance',
        'column-gap' => 'normal',
        'column-rule' => '1px solid rgb(0, 0, 0)',
        'column-rule-color' => 'rebeccapurple',
        'column-rule-style' => 'dotted',
        'column-rule-width' => 'medium',
        'column-span' => 'all',
        'column-width' => '100px',
        'columns' => '2 100px',
        'content' => '"a" / "b"',
        'cursor' => 'pointer',
        'direction' => 'rtl',
        'display' => 'inline-flex',
        'empty-cells' => 'hide',
        'flex' => '1 1 auto',
        'flex-basis' => '50%',
        'flex-direction' => 'column',
        'flex-flow' => 'row wrap',
        'flex-grow' => '2',
        'flex-shrink' => '2',
        'flex-wrap' => 'wrap',
        'float' => 'left',
        'font' => 'italic bold 12px / 1.5 "Open Sans", serif',
        'font-family' => '"Open Sans", Verdana, sans-serif',
        'font-feature-settings' => '"smcp" on',
        'font-kerning' => 'normal',
        'font-language-override' => '"SRB"',
        'font-optical-sizing' => 'none',
        'font-palette' => 'dark',
        'font-size' => '0.5em',
        'font-size-adjust' => '0.5',
        'font-stretch' => 'condensed',
        'font-style' => 'oblique 10deg',
        'font-synthesis' => 'weight style',
        'font-synthesis-position' => 'none',
        'font-synthesis-small-caps' => 'none',
        'font-synthesis-style' => 'none',
        'font-synthesis-weight' => 'none',
        'font-variant' => 'small-caps',
        'font-variant-alternates' => 'historical-forms',
        'font-variant-caps' => 'small-caps',
        'font-variant-east-asian' => 'ruby',
        'font-variant-emoji' => 'text',
        'font-variant-ligatures' => 'no-common-ligatures',
        'font-variant-numeric' => 'tabular-nums',
        'font-variant-position' => 'sub',
        'font-variation-settings' => '"wght" 50',
        'font-weight' => '700',
        'gap' => '1rem 2vw',
        'grid' => '[a] "x y" 1fr [b] / 1fr 2fr',
        'grid-area' => '1 / 2 / span 3',
        'grid-auto-columns' => 'minmax(100px, auto)',
        'grid-auto-flow' => 'row dense',
        'grid-auto-rows' => 'minmax(100px, auto)',
        'grid-column' => '1 / -1',
        'grid-column-end' => 'span 2',
        'grid-column-gap' => 'normal',
        'grid-column-start' => 'span 2',
        'grid-gap' => '1rem 2vw',
        'grid-row' => '1 / -1',
        'grid-row-end' => 'span 2',
        'grid-row-gap' => 'normal',
        'grid-row-start' => 'span 2',
        'grid-template' => '[a] "x y" 1fr [b] / 1fr 2fr',
        'grid-template-areas' => '"a b" "c d"',
        'grid-template-columns' => '[full] repeat(2, [a b] 1fr) [end]',
        'grid-template-rows' => '[full] repeat(2, [a b] 1fr) [end]',
        'height' => '50%',
        'hyphenate-character' => '"-"',
        'hyphens' => 'auto',
        'inline-size' => '50%',
        'justify-content' => 'space-between',
        'justify-items' => 'center',
        'justify-self' => 'center',
        'letter-spacing' => 'normal',
        'line-break' => 'anywhere',
        'line-height' => '1.5',
        'list-style' => '"-" inside',
        'list-style-image' => 'none',
        'list-style-position' => 'inside',
        'list-style-type' => '"+"',
        'margin' => '-1px auto 0 2%',
        'margin-block' => '1ex 2lh',
        'margin-block-end' => '1ch',
        'margin-block-start' => '1ch',
        'margin-bottom' => '1ch',
        'margin-inline' => '1ex 2lh',
        'margin-inline-end' => '1ch',
        'margin-inline-start' => '1ch',
        'margin-left' => '1ch',
        'margin-right' => '1ch',
        'margin-top' => '1ch',
        'max-block-size' => '50%',
        'max-height' => '50%',
        'max-inline-size' => '50%',
        'max-width' => '50%',
        'min-block-size' => '50%',
        'min-height' => '50%',
        'min-inline-size' => '50%',
        'min-width' => '50%',
        'object-fit' => 'cover',
        'object-position' => '50% 0',
        'opacity' => '.5',
        'order' => '-1',
        'orphans' => '2',
        'outline' => '1px solid rgb(0, 0, 0)',
        'outline-color' => 'auto',
        'outline-offset' => '-2px',
        'outline-style' => 'auto',
        'outline-width' => 'medium',
        'overflow' => 'hidden auto',
        'overflow-block' => 'scroll',
        'overflow-inline' => 'scroll',
        'overflow-wrap' => 'break-word',
        'overflow-x' => 'scroll',
        'overflow-y' => 'scroll',
        'padding' => '1px 2em 0 2%',
        'padding-block' => '1ex 2lh',
        'padding-block-end' => '1ch',
        'padding-block-start' => '1ch',
        'padding-bottom' => '1ch',
        'padding-inline' => '1ex 2lh',
        'padding-inline-end' => '1ch',
        'padding-inline-start' => '1ch',
        'padding-left' => '1ch',
        'padding-right' => '1ch',
        'padding-top' => '1ch',
        'page-break-after' => 'always',
        'page-break-before' => 'avoid',
        'page-break-inside' => 'avoid',
        'place-content' => 'space-between',
        'place-items' => 'center',
        'place-self' => 'center',
        'quotes' => '"«" "»"',
        'row-gap' => 'normal',
        'tab-size' => '4',
        'table-layout' => 'fixed',
        'text-align' => 'justify',
        'text-align-last' => 'justify',
        'text-decoration' => 'underline wavy red',
        'text-decoration-color' => 'rebeccapurple',
        'text-decoration-line' => 'underline',
        'text-decoration-skip-ink' => 'none',
        'text-decoration-style' => 'wavy',
        'text-decoration-thickness' => 'from-font',
        'text-emphasis' => '"x" red',
        'text-emphasis-color' => 'rebeccapurple',
        'text-emphasis-position' => 'over right',
        'text-emphasis-style' => '"x"',
        'text-indent' => '2em hanging',
        'text-justify' => 'inter-word',
        'text-orientation' => 'upright',
        'text-overflow' => '"-"',
        'text-shadow' => '1px 1px 2px black, 0 0 1em blue',
        'text-transform' => 'uppercase',
        'text-underline-offset' => '2px',
        'text-underline-position' => 'under',
        'text-wrap' => 'balance',
        'text-wrap-mode' => 'wrap',
        'text-wrap-style' => 'balance',
        'transform' => 'translate(10px, 5%) rotate(5deg)',
        'transform-origin' => '50% 0',
        'transition' => 'color .3s cubic-bezier(.1, .2, .3, 1) 50ms',
        'transition-behavior' => 'allow-discrete',
        'transition-delay' => '50ms',
        'transition-duration' => '50ms',
        'transition-property' => 'color, width',
        'transition-timing-function' => 'steps(4, end)',
        'unicode-bidi' => 'isolate',
        'vertical-align' => 'middle',
        'visibility' => 'hidden',
        'white-space' => 'pre-wrap',
        'white-space-collapse' => 'preserve',
        'widows' => '2',
        'width' => '50%',
        'word-break' => 'break-all',
        'word-spacing' => 'normal',
        'word-wrap' => 'break-word',
        'writing-mode' => 'vertical-rl',
    ];

    /**
     * @return array<string, array{string, string}>
     */
    public static function customProperties(): array
    {
        return [
            'custom property keeps its letter case' => [
                '--Main-Color: RED',
                '--Main-Color: RED',
            ],
            'custom property with a forbidden function' => [
                '--x: expression(1)',
                '',
            ],
            'custom property with a string' => [
                '--x: "a", b',
                '--x: "a", b',
            ],
            'custom property with a url' => [
                '--x: url(a.png)',
                '',
            ],
            'custom property with an escaped name' => [
                '--a\:b: 1px',
                '--a\3a b: 1px',
            ],
            'custom property without a value' => [
                '--x:; --y: ; color: red',
                'color: red',
            ],
            'variable as a box size' => [
                'width: var(--w)',
                'width: var(--w)',
            ],
            'variable as a color' => [
                'color: VAR(--Main)',
                'color: var(--Main)',
            ],
            'variable as a keyword' => [
                'float: var(--side)',
                'float: var(--side)',
            ],
            'variable in a function' => [
                'width: calc(var(--w) * 2)',
                'width: calc(var(--w) * 2)',
            ],
            'variable name that is a string' => [
                'color: var("--x")',
                '',
            ],
            'variable name without dashes' => [
                'color: var(x)',
                '',
            ],
            'variable with a fallback' => [
                'margin: 0 var( --x , 1px 2px )',
                'margin: 0 var(--x, 1px 2px)',
            ],
            'variable with a forbidden fallback' => [
                'color: var(--x, expression(1))',
                '',
            ],
            'variable with a nested fallback' => [
                'color: var(--x, var(--y, red))',
                'color: var(--x, var(--y, red))',
            ],
            'variable with a string fallback' => [
                'font-family: var(--x, "A")',
                'font-family: var(--x, "A")',
            ],
            'variable with a string fallback in a color' => [
                'color: var(--x, "A")',
                '',
            ],
            'variable with an empty fallback' => [
                'color: var(--x,)',
                '',
            ],
            'variable with two names' => [
                'color: var(--x --y)',
                '',
            ],
            'variable without a name' => [
                'color: var()',
                '',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function declarations(): array
    {
        return [
            'absolute units' => [
                'margin: 1cm 1mm 1Q 1in; padding: 1pc 1pt 1px',
                'margin: 1cm 1mm 1q 1in; padding: 1pc 1pt 1px',
            ],
            'angle and time units' => [
                'transform: rotate(1DEG) rotate(1grad) rotate(1rad) rotate(1turn); transition: color 1s 1ms',
                'transform: rotate(1deg) rotate(1grad) rotate(1rad) rotate(1turn); transition: color 1s 1ms',
            ],
            'background without its url' => [
                'background: url(a.png); background: #fff',
                'background: #fff',
            ],
            'background-image with a gradient' => [
                'border-radius:4px; box-shadow:0 1px 3px rgba(0,0,0,.2);'
                    . ' background-image:linear-gradient(to right,#000,#fff)',
                'border-radius: 4px; box-shadow: 0 1px 3px rgba(0, 0, 0, .2);'
                    . ' background-image: linear-gradient(to right, #000, #fff)',
            ],
            'border color function in uppercase' => [
                'border:1px solid RGB(0, 0, 0)',
                'border: 1px solid rgb(0, 0, 0)',
            ],
            'border-radius with a slash' => [
                'border-radius: 10px/20px; border-radius: 10px / 20px',
                'border-radius: 10px / 20px; border-radius: 10px / 20px',
            ],
            'box size keywords' => [
                'width:auto; height:MAX-content; min-width:min-content; max-width:none; width:fit-content',
                'width: auto; height: MAX-content; min-width: min-content; max-width: none; width: fit-content',
            ],
            'color functions in any letter case' => [
                'color:RGB(255, 0, 0); color:HSL(0, 100%, 50%); color:Hsla(0 100% 50% / 50%); color:rgBa(1,2,3,.5)',
                'color: rgb(255, 0, 0); color: hsl(0, 100%, 50%); color: hsla(0 100% 50% / 50%);'
                    . ' color: rgba(1, 2, 3, .5)',
            ],
            'color functions of CSS Color 4 and 5' => [
                'color:hwb(1 2% 3%);color:lab(1% 2 3);color:lch(1% 2 3);color:oklab(1% 2 3);color:oklch(1% 2 3);'
                    . 'color:color(display-p3 1 0 0);color:color-mix(in srgb, red 50%, blue);'
                    . 'color:light-dark(red,blue)',
                'color: hwb(1 2% 3%); color: lab(1% 2 3); color: lch(1% 2 3); color: oklab(1% 2 3);'
                    . ' color: oklch(1% 2 3); color: color(display-p3 1 0 0); color: color-mix(in srgb, red 50%, blue);'
                    . ' color: light-dark(red, blue)',
            ],
            'color that is a keyword of another property' => [
                'color: auto; background-color: none; border-top-color: solid',
                '',
            ],
            'color that is a length' => [
                'color: 12px; color: 0; color: calc(1px)',
                '',
            ],
            'color with two components' => [
                'color: red blue; border-color: red blue; border-color: red blue red blue red',
                'border-color: red blue',
            ],
            'comma without an operand' => [
                'font-family: , Arial; font-family: Arial,; font-family: Arial,, Verdana; font-family: ,',
                '',
            ],
            'comments between tokens' => [
                '/* a */color/* b */:/* c */red/* ; } */;/**/margin/***/:0/**/auto',
                'color: red; margin: 0 auto',
            ],
            'container and viewport units' => [
                'margin:1vw 1vh 1vmin 1vmax; margin:1svh 1lvw 1dvb 1dvmax; margin:1cqw 1cqh 1cqi 1cqmin',
                'margin: 1vw 1vh 1vmin 1vmax; margin: 1svh 1lvw 1dvb 1dvmax; margin: 1cqw 1cqh 1cqi 1cqmin',
            ],
            'cursor url' => [
                'cursor: url(a.cur), auto; cursor: 5px; cursor: zoom-in',
                'cursor: zoom-in',
            ],
            'custom properties and variables' => [
                '--x: 1px; width: var(--x); color: red',
                'color: red',
            ],
            'declaration without a colon' => [
                'color red; color; : red; 1: red; color = red; margin: 0',
                'margin: 0',
            ],
            'dimension with an unknown unit' => [
                'line-height: 1foo; line-height: 1; width: abcpx; width: 1p\78 ',
                'line-height: 1; width: 1px',
            ],
            'duplicates in source order' => [
                'color: red; color: oklch(60% .2 30); color: red',
                'color: red; color: oklch(60% .2 30); color: red',
            ],
            'empty declarations' => [
                ' ; ;; color: red ;; ; ',
                'color: red',
            ],
            'empty function' => [
                'color: rgb(); width: calc( ); transform: rotate(/**/)',
                '',
            ],
            'empty input' => ['', ''],
            'empty value' => [
                'color:; color: ; color: /**/; color: !important; margin: 0',
                'margin: 0',
            ],
            'flexbox' => [
                'display:flex; justify-content:center; align-items:center; display:inline-flex; flex-direction:column;'
                    . ' flex-wrap:wrap; flex:1; gap: 1rem; order: 2',
                'display: flex; justify-content: center; align-items: center; display: inline-flex;'
                    . ' flex-direction: column; flex-wrap: wrap; flex: 1; gap: 1rem; order: 2',
            ],
            'flexbox with invalid values' => [
                'flex:-1; flex:1 -1; flex-grow:-.5; justify-content:expression(x()); flex-direction: sideways',
                '',
            ],
            'float with an invalid important value' => [
                'float:left; float:invalid !important;',
                'float: left',
            ],
            'font shorthand' => [
                'font: italic 12px/1.5 "Open Sans", Arial',
                'font: italic 12px / 1.5 "Open Sans", Arial',
            ],
            'font-family keeps its letter case' => [
                "FONT-FAMILY: 'Open Sans', Helvetica Neue, Größe",
                'font-family: "Open Sans", Helvetica Neue, Größe',
            ],
            'font-relative units' => [
                'margin:1em 1rem 1ex 1ch; margin:1lh 1rlh 1cap 1ic; margin:1REM 1rex 1rch 1rcap; margin: 1ric',
                'margin: 1em 1rem 1ex 1ch; margin: 1lh 1rlh 1cap 1ic; margin: 1rem 1rex 1rch 1rcap; margin: 1ric',
            ],
            'function that is not accepted' => [
                'width: attr(x px); content: counter(x); color: env(x); width: anchor-size(width); color: foo(1)',
                '',
            ],
            'grid' => [
                'display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)) fit-content(20%);'
                    . ' grid-template-areas:"a a" "b c"; grid-area:1/2/span 2',
                'display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)) fit-content(20%);'
                    . ' grid-template-areas: "a a" "b c"; grid-area: 1 / 2 / span 2',
            ],
            'hash that is not a color' => [
                'color:#ff; color:#fffff; color:#fffffff; color:#fffffffff; color:#ggg; color:#ff-; color:#12g456',
                '',
            ],
            'hexadecimal colors' => [
                'color:#fff; color:#FfF8; color:#012345; color:#89aBcDeF',
                'color: #fff; color: #FfF8; color: #012345; color: #89aBcDeF',
            ],
            'image sizes in percent' => [
                'width: 25%; height:50%',
                'width: 25%; height: 50%',
            ],
            'important flag' => [
                'color: red !important; margin: 0!IMPORTANT; padding: 0 ! /**/ important',
                'color: red; margin: 0; padding: 0',
            ],
            'important flag in another position' => [
                'color: !important red; color: red !important !important; color: red important; color: red !;'
                    . ' color: red'
                    . ' ! x; color: red x !important; font-family: a !b important',
                '',
            ],
            'invalid position grammar' => [
                'width: 1px 2px; margin: 1px, 2px; margin: 1px / 2px; padding: 1px 2px 3px 4px 5px;'
                    . ' margin-inline: 1px 2px 3px; gap: 1px 2px 3px',
                '',
            ],
            'keyword properties' => [
                'clear: both both; visibility: 1; position: fixed; box-sizing: #fff; text-align: center; float: LEFT',
                'text-align: center; float: LEFT',
            ],
            'length that is an angle, a time or a color' => [
                'width: 1deg; width: 1s; width: 1fr; width: 1dpi; width: #fff; width: red; width: rgb(0, 0, 0)',
                '',
            ],
            'length without a unit' => [
                'width: 100; margin: 0 1; padding: 0; margin: 0.0 -0 +0 0e3',
                'padding: 0; margin: 0.0 -0 +0 0e3',
            ],
            'line names outside a grid' => [
                'width: [a]; font-family: [a]; grid-template-rows: (a); grid-template-rows: [a;grid-template-rows: 1fr',
                '',
            ],
            'line names with other content' => [
                'order: [a]; grid-template-rows: ["a"] 1fr; grid-template-rows: [[a]];'
                    . ' grid-template-rows: [a] 1fr [b c]',
                'grid-template-rows: [a] 1fr [b c]',
            ],
            'margin and padding' => [
                'margin: 0 auto; margin-left: -10px; padding: 1px 2px 3px 4px; padding: auto; padding-left: 1px',
                'margin: 0 auto; margin-left: -10px; padding: 1px 2px 3px 4px; padding-left: 1px',
            ],
            'math functions' => [
                'width:calc((1px + 2%)*3 - 1em/2); width:MIN(1px,2%); width:clamp(1px,calc(2vw + 1px),3px);'
                    . 'width: round(up, 1px, 2px)',
                'width: calc((1px + 2%) * 3 - 1em / 2); width: min(1px, 2%); width: clamp(1px, calc(2vw + 1px), 3px);'
                    . ' width: round(up, 1px, 2px)',
            ],
            'math operator without an operand' => [
                'width: calc(1px +); width: calc(* 2); width: calc(1px * / 2); width: calc(());'
                    . ' width: calc(1px + ("a"))',
                '',
            ],
            'math syntax outside a math function' => [
                'width: 1px + 2px; width: (1px); line-height: 1 * 2; color: rgb(1 + 2, 3, 4); color: rgb((1), 2, 3)',
                '',
            ],
            'name of a color in any letter case' => [
                'color:rebeccapurple; color:DarkSlateGray; color:currentColor; color:TRANSPARENT; color:CanvasText',
                'color: rebeccapurple; color: DarkSlateGray; color: currentColor; color: TRANSPARENT;'
                    . ' color: CanvasText',
            ],
            'negative sizes' => [
                'width: -1px; padding: 1px -1px; border-width: -1px; font-size: -1px; line-height: -1; gap: -1px;'
                    . ' border-radius: -1px; border-top-left-radius: -1px; border-inline-end-width: -1px;'
                    . ' min-height: -1px; max-inline-size: -1%; column-count: -1; columns: -1; padding-block-end: -1px;'
                    . ' outline-width: -1px; column-rule-width: -1px; flex-basis: -1px; flex-shrink: -1; row-gap: -1px',
                '',
            ],
            'nested rule' => [
                'color: red; a:hover { color: blue } margin: 0; b {}; @media print { color: blue } padding: 0',
                'color: red; margin: 0; padding: 0',
            ],
            'number that is not finite' => [
                'margin:1e999px; line-height: 1e999; line-height: 1e3; line-height: calc(1e999)',
                'line-height: 1e3',
            ],
            'numbers as written' => [
                'font-size: 10px; font-size: 0.50em; width: .5208in; margin: +1.0px -0.5E+2px 1e-1px 00.10px',
                'font-size: 10px; font-size: 0.50em; width: .5208in; margin: +1.0px -0.5E+2px 1e-1px 00.10px',
            ],
            'page breaks' => [
                'page-break-after:always; page-break-before:avoid',
                'page-break-after: always; page-break-before: avoid',
            ],
            'position without values' => [
                'position: absolute; top: 0; z-index: 9; inset: 0; animation: a 1s; filter: blur(1px);'
                    . ' pointer-events: none',
                '',
            ],
            'relative and viewport sizes' => [
                'width:2rem; height:50vh; width: 1.5vw; max-width: 60ch; aspect-ratio: 16/9',
                'width: 2rem; height: 50vh; width: 1.5vw; max-width: 60ch; aspect-ratio: 16 / 9',
            ],
            'string where none is accepted' => [
                'color: "red"; width: "1px"; display: "block"; transition: "a"; transform: rotate("1deg")',
                '',
            ],
            'strings with escapes' => [
                'content: "a\"b\\\\c\a d\
e"; content: \'"\'; content: "\3c b\3e"; content: "é\e9"',
                'content: "a\22 b\5c c\a de"; content: "\22 "; content: "\3c b\3e "; content: "éé"',
            ],
            'unknown property' => [
                'colour: red; foo: bar; -webkit-box-shadow: none; -moz-binding: none; behavior: none; zoom: 1',
                '',
            ],
            'uppercase property and escaped names' => [
                'COLOR: red; c\6f lor: r\65 d; \63olor: blue',
                'color: red; color: red; color: blue',
            ],
            'wide keywords' => [
                'color: inherit; width: INITIAL; float: unset; margin: revert; display: revert-layer',
                'color: inherit; width: INITIAL; float: unset; margin: revert; display: revert-layer',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function defaultProperties(): array
    {
        $data = [];

        foreach (self::VALUES as $property => $value) {
            $data[$property] = [$property, $value];
        }

        return $data;
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function important(): array
    {
        return [
            'flag after a comment' => [
                'color: red ! /**/ IMPORTANT ; margin: 0',
                'color: red !important; margin: 0',
            ],
            'flag in the middle' => [
                'color: !important red; color: red !important !important',
                '',
            ],
            'flag on a custom property' => [
                '--x: 1px !important',
                '--x: 1px !important',
            ],
            'flag on a rejected value' => [
                'color: 1px !important; float: x!important; color: !important',
                '',
            ],
            'flag without a space' => [
                'color:red!important',
                'color: red !important',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidNames(): array
    {
        return [
            'behavior' => ['behavior'],
            'custom property' => ['--x'],
            'empty name' => [''],
            'name followed by a line feed' => ["color\n"],
            'name with a digit' => ['h1'],
            'name with a trailing dash' => ['color-'],
            'name with a value' => ['color:red'],
            'name with two dashes' => ['border--color'],
            'uppercase name' => ['Color'],
            'vendor prefix' => ['-webkit-filter'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function optionalProperties(): array
    {
        return [
            'animation' => [
                'animation',
                '1s linear(0, .5 20%, 1) a',
            ],
            'backdrop-filter' => [
                'backdrop-filter',
                'blur(1px) brightness(50%) contrast(50%) grayscale(1)',
            ],
            'bottom' => ['bottom', 'auto'],
            'clip-path' => [
                'clip-path',
                'polygon(0 0, 100% 0, 0 100%)',
            ],
            'filter' => [
                'filter',
                'hue-rotate(1deg) invert(1) opacity(1) saturate(1) sepia(1) drop-shadow(0 0 red)',
            ],
            'inset' => [
                'inset',
                '0 auto -1px 1%',
            ],
            'inset-block' => [
                'inset-block',
                '0 auto',
            ],
            'inset-block-end' => [
                'inset-block-end',
                '-1px',
            ],
            'inset-block-start' => [
                'inset-block-start',
                '-1px',
            ],
            'inset-inline' => [
                'inset-inline',
                '0 auto',
            ],
            'inset-inline-end' => [
                'inset-inline-end',
                '-1px',
            ],
            'inset-inline-start' => [
                'inset-inline-start',
                '-1px',
            ],
            'left' => [
                'left',
                '-1px',
            ],
            'mask' => [
                'mask',
                'linear-gradient(red, blue)',
            ],
            'pointer-events' => [
                'pointer-events',
                'none',
            ],
            'position' => [
                'position',
                'sticky',
            ],
            'resize' => [
                'resize',
                'both',
            ],
            'right' => [
                'right',
                '0',
            ],
            'top' => [
                'top',
                '50%',
            ],
            'user-select' => [
                'user-select',
                'none',
            ],
            'z-index' => [
                'z-index',
                '-1',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function urls(): array
    {
        return [
            'background image with a script' => [
                'background-image:url(javascript:x())',
                '',
            ],
            'background shorthand' => [
                'background: #fff url( A/b.PNG ) no-repeat',
                'background: #fff url("A/b.PNG") no-repeat',
            ],
            'border image' => [
                'border-image: url("a.png") 30; border-image-source: url(a.png)',
                'border-image: url("a.png") 30; border-image-source: url("a.png")',
            ],
            'cursor' => [
                'cursor: url(a.cur), auto',
                '',
            ],
            'empty url' => [
                'background: url(); background: url(""); background: url( )',
                '',
            ],
            'list style keeps the letter case and what follows' => [
                'list-style: URL(Img/Bullet.PNG) square inside',
                'list-style: url("Img/Bullet.PNG") square inside',
            ],
            'list style image' => [
                "list-style-image: url( 'https://example.com/A.png?b=1&c=2' )",
                'list-style-image: url("https://example.com/A.png?b=1&c=2")',
            ],
            'mask outside the accepted properties' => [
                'mask: url(a.png)',
                '',
            ],
            'other functions that load a resource' => [
                'background: image-set("a.png" 1x); background: src("a.png"); background: image("a.png");'
                    . ' background: cross-fade(url(a.png), url(b.png)); background: -webkit-image-set(url(a.png) 1x)',
                '',
            ],
            'two images' => [
                'background-image: url(a.png), url("b.png")',
                'background-image: url("a.png"), url("b.png")',
            ],
            'url in a function' => [
                'background: linear-gradient(url(a.png), red)',
                '',
            ],
            'url in an unrelated property' => [
                'color: url(a.png); font-family: url(a.png); content: url(a.png); width: url(a.png)',
                '',
            ],
            'url with a modifier' => [
                'background: url("a.png" x)',
                '',
            ],
        ];
    }
}
