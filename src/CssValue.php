<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use function count;
use function in_array;
use function is_finite;
use function preg_match;
use function str_contains;
use function str_starts_with;
use function strtolower;

/**
 * Validates the value of a declaration component by component and writes it back in one canonical form.
 *
 * A value is accepted only if every component is known to be safe. Colors, lengths and keywords are also checked
 * against the properties that take nothing else.
 *
 * @see https://www.w3.org/TR/css-values-4/
 */
final readonly class CssValue
{
    /**
     * Type of a color, and of the functions that return one.
     */
    private const int COLOR = 1;
    /**
     * Named colors, system colors and the color keywords.
     *
     * @see https://www.w3.org/TR/css-color-4/#color-keywords
     */
    private const array COLORS = [
        'accentcolor',
        'accentcolortext',
        'activeborder',
        'activecaption',
        'activetext',
        'aliceblue',
        'antiquewhite',
        'appworkspace',
        'aqua',
        'aquamarine',
        'azure',
        'background',
        'beige',
        'bisque',
        'black',
        'blanchedalmond',
        'blue',
        'blueviolet',
        'brown',
        'burlywood',
        'buttonborder',
        'buttonface',
        'buttonhighlight',
        'buttonshadow',
        'buttontext',
        'cadetblue',
        'canvas',
        'canvastext',
        'captiontext',
        'chartreuse',
        'chocolate',
        'coral',
        'cornflowerblue',
        'cornsilk',
        'crimson',
        'currentcolor',
        'cyan',
        'darkblue',
        'darkcyan',
        'darkgoldenrod',
        'darkgray',
        'darkgreen',
        'darkgrey',
        'darkkhaki',
        'darkmagenta',
        'darkolivegreen',
        'darkorange',
        'darkorchid',
        'darkred',
        'darksalmon',
        'darkseagreen',
        'darkslateblue',
        'darkslategray',
        'darkslategrey',
        'darkturquoise',
        'darkviolet',
        'deeppink',
        'deepskyblue',
        'dimgray',
        'dimgrey',
        'dodgerblue',
        'field',
        'fieldtext',
        'firebrick',
        'floralwhite',
        'forestgreen',
        'fuchsia',
        'gainsboro',
        'ghostwhite',
        'gold',
        'goldenrod',
        'gray',
        'graytext',
        'green',
        'greenyellow',
        'grey',
        'highlight',
        'highlighttext',
        'honeydew',
        'hotpink',
        'inactiveborder',
        'inactivecaption',
        'inactivecaptiontext',
        'indianred',
        'indigo',
        'infobackground',
        'infotext',
        'ivory',
        'khaki',
        'lavender',
        'lavenderblush',
        'lawngreen',
        'lemonchiffon',
        'lightblue',
        'lightcoral',
        'lightcyan',
        'lightgoldenrodyellow',
        'lightgray',
        'lightgreen',
        'lightgrey',
        'lightpink',
        'lightsalmon',
        'lightseagreen',
        'lightskyblue',
        'lightslategray',
        'lightslategrey',
        'lightsteelblue',
        'lightyellow',
        'lime',
        'limegreen',
        'linen',
        'linktext',
        'magenta',
        'mark',
        'marktext',
        'maroon',
        'mediumaquamarine',
        'mediumblue',
        'mediumorchid',
        'mediumpurple',
        'mediumseagreen',
        'mediumslateblue',
        'mediumspringgreen',
        'mediumturquoise',
        'mediumvioletred',
        'menu',
        'menutext',
        'midnightblue',
        'mintcream',
        'mistyrose',
        'moccasin',
        'navajowhite',
        'navy',
        'oldlace',
        'olive',
        'olivedrab',
        'orange',
        'orangered',
        'orchid',
        'palegoldenrod',
        'palegreen',
        'paleturquoise',
        'palevioletred',
        'papayawhip',
        'peachpuff',
        'peru',
        'pink',
        'plum',
        'powderblue',
        'purple',
        'rebeccapurple',
        'red',
        'rosybrown',
        'royalblue',
        'saddlebrown',
        'salmon',
        'sandybrown',
        'scrollbar',
        'seagreen',
        'seashell',
        'selecteditem',
        'selecteditemtext',
        'sienna',
        'silver',
        'skyblue',
        'slateblue',
        'slategray',
        'slategrey',
        'snow',
        'springgreen',
        'steelblue',
        'tan',
        'teal',
        'thistle',
        'threeddarkshadow',
        'threedface',
        'threedhighlight',
        'threedlightshadow',
        'threedshadow',
        'tomato',
        'transparent',
        'turquoise',
        'violet',
        'visitedtext',
        'wheat',
        'white',
        'whitesmoke',
        'window',
        'windowframe',
        'windowtext',
        'yellow',
        'yellowgreen',
    ];
    /**
     * Properties whose value can contain line names, strings or a `url()`, with the matching content flags.
     */
    private const array CONTENTS = [
        'background' => self::URLS,
        'background-image' => self::URLS,
        'border-image' => self::URLS,
        'border-image-source' => self::URLS,
        'content' => self::STRINGS,
        'font' => self::STRINGS,
        'font-family' => self::STRINGS,
        'font-feature-settings' => self::STRINGS,
        'font-language-override' => self::STRINGS,
        'font-variation-settings' => self::STRINGS,
        'grid' => self::LINES | self::STRINGS,
        'grid-template' => self::LINES | self::STRINGS,
        'grid-template-areas' => self::STRINGS,
        'grid-template-columns' => self::LINES,
        'grid-template-rows' => self::LINES,
        'hyphenate-character' => self::STRINGS,
        'list-style' => self::STRINGS | self::URLS,
        'list-style-image' => self::URLS,
        'list-style-type' => self::STRINGS,
        'mask' => self::URLS,
        'mask-image' => self::URLS,
        'quotes' => self::STRINGS,
        'text-emphasis' => self::STRINGS,
        'text-emphasis-style' => self::STRINGS,
        'text-overflow' => self::STRINGS,
    ];
    /**
     * Keywords of `cursor`.
     */
    private const array CURSORS = [
        'alias',
        'all-scroll',
        'auto',
        'cell',
        'col-resize',
        'context-menu',
        'copy',
        'crosshair',
        'default',
        'e-resize',
        'ew-resize',
        'grab',
        'grabbing',
        'help',
        'move',
        'n-resize',
        'ne-resize',
        'nesw-resize',
        'no-drop',
        'none',
        'not-allowed',
        'ns-resize',
        'nw-resize',
        'nwse-resize',
        'pointer',
        'progress',
        'row-resize',
        's-resize',
        'se-resize',
        'sw-resize',
        'text',
        'vertical-text',
        'w-resize',
        'wait',
        'zoom-in',
        'zoom-out',
    ];
    /**
     * Keywords of `font-size`.
     */
    private const array FONT_SIZES = [
        'large',
        'larger',
        'math',
        'medium',
        'small',
        'smaller',
        'x-large',
        'x-small',
        'xx-large',
        'xx-small',
        'xxx-large',
    ];
    /**
     * Accepted functions with the type of their result. `url()` and `var()` have their own rules.
     */
    private const array FUNCTIONS = [
        'abs' => self::LENGTH,
        'acos' => self::LENGTH,
        'asin' => self::LENGTH,
        'atan' => self::LENGTH,
        'atan2' => self::LENGTH,
        'blur' => self::OTHER,
        'brightness' => self::OTHER,
        'calc' => self::LENGTH,
        'circle' => self::OTHER,
        'clamp' => self::LENGTH,
        'color' => self::COLOR,
        'color-mix' => self::COLOR,
        'conic-gradient' => self::OTHER,
        'contrast' => self::OTHER,
        'cos' => self::LENGTH,
        'cubic-bezier' => self::OTHER,
        'drop-shadow' => self::OTHER,
        'ellipse' => self::OTHER,
        'exp' => self::LENGTH,
        'fit-content' => self::OTHER,
        'grayscale' => self::OTHER,
        'hsl' => self::COLOR,
        'hsla' => self::COLOR,
        'hue-rotate' => self::OTHER,
        'hwb' => self::COLOR,
        'hypot' => self::LENGTH,
        'inset' => self::OTHER,
        'invert' => self::OTHER,
        'lab' => self::COLOR,
        'lch' => self::COLOR,
        'light-dark' => self::COLOR,
        'linear' => self::OTHER,
        'linear-gradient' => self::OTHER,
        'log' => self::LENGTH,
        'matrix' => self::OTHER,
        'matrix3d' => self::OTHER,
        'max' => self::LENGTH,
        'min' => self::LENGTH,
        'minmax' => self::OTHER,
        'mod' => self::LENGTH,
        'oklab' => self::COLOR,
        'oklch' => self::COLOR,
        'opacity' => self::OTHER,
        'perspective' => self::OTHER,
        'polygon' => self::OTHER,
        'pow' => self::LENGTH,
        'radial-gradient' => self::OTHER,
        'rect' => self::OTHER,
        'rem' => self::LENGTH,
        'repeat' => self::OTHER,
        'repeating-conic-gradient' => self::OTHER,
        'repeating-linear-gradient' => self::OTHER,
        'repeating-radial-gradient' => self::OTHER,
        'rgb' => self::COLOR,
        'rgba' => self::COLOR,
        'rotate' => self::OTHER,
        'rotate3d' => self::OTHER,
        'rotatex' => self::OTHER,
        'rotatey' => self::OTHER,
        'rotatez' => self::OTHER,
        'round' => self::LENGTH,
        'saturate' => self::OTHER,
        'scale' => self::OTHER,
        'scale3d' => self::OTHER,
        'scalex' => self::OTHER,
        'scaley' => self::OTHER,
        'scalez' => self::OTHER,
        'sepia' => self::OTHER,
        'sign' => self::LENGTH,
        'sin' => self::LENGTH,
        'skew' => self::OTHER,
        'skewx' => self::OTHER,
        'skewy' => self::OTHER,
        'sqrt' => self::LENGTH,
        'steps' => self::OTHER,
        'tan' => self::LENGTH,
        'translate' => self::OTHER,
        'translate3d' => self::OTHER,
        'translatex' => self::OTHER,
        'translatey' => self::OTHER,
        'translatez' => self::OTHER,
        'xywh' => self::OTHER,
    ];
    /**
     * Type of a property that takes keywords only.
     */
    private const int KEYWORD = 2;
    /**
     * Type of a length or percentage, and of the math functions, which can return one.
     */
    private const int LENGTH = 3;
    /**
     * Keywords of a border, column rule or outline style.
     */
    private const array LINE_STYLES = [
        'dashed',
        'dotted',
        'double',
        'groove',
        'hidden',
        'inset',
        'none',
        'outset',
        'ridge',
        'solid',
    ];
    /**
     * Keywords of a border, column rule or outline width.
     */
    private const array LINE_WIDTHS = [
        'medium',
        'thick',
        'thin',
    ];
    /**
     * Content flag: line names in square brackets.
     */
    private const int LINES = 1;
    /**
     * Content flag: arithmetic operators and parentheses.
     */
    private const int MATH = 2;
    /**
     * Properties whose numbers cannot have a minus sign.
     */
    private const string NON_NEGATIVE = '~\A(?:'
        . '(?:border|column-rule|outline)-(?:[a-z-]+-)?(?:radius|width)'
        . '|column-(?:count|gap|width)|columns|flex(?:-basis|-grow|-shrink)?|font-size|gap|line-height'
        . '|(?:max-|min-)?(?:block-size|height|inline-size|width)|padding(?:-[a-z-]+)?|row-gap'
        . ')\z~';
    /**
     * Type of everything that no typed property takes.
     */
    private const int OTHER = 4;
    /**
     * Keywords of `overflow` and its longhands.
     */
    private const array OVERFLOWS = [
        'auto',
        'clip',
        'hidden',
        'scroll',
        'visible',
    ];
    /**
     * Keywords of a box size.
     */
    private const array SIZES = [
        'auto',
        'fit-content',
        'max-content',
        'min-content',
        'none',
        'stretch',
    ];
    /**
     * Content flag: quoted strings.
     */
    private const int STRINGS = 4;
    /**
     * Properties that take one type, with the type, the largest number of components and their keywords.
     */
    private const array TYPED = [
        'accent-color' => [self::COLOR, 1, ['auto']],
        'background-color' => [self::COLOR, 1, []],
        'block-size' => [self::LENGTH, 1, self::SIZES],
        'border-block-color' => [self::COLOR, 2, []],
        'border-block-end-color' => [self::COLOR, 1, []],
        'border-block-end-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'border-block-end-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'border-block-start-color' => [self::COLOR, 1, []],
        'border-block-start-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'border-block-start-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'border-block-style' => [self::KEYWORD, 2, self::LINE_STYLES],
        'border-block-width' => [self::LENGTH, 2, self::LINE_WIDTHS],
        'border-bottom-color' => [self::COLOR, 1, []],
        'border-bottom-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'border-bottom-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'border-collapse' => [self::KEYWORD, 1, ['collapse', 'separate']],
        'border-color' => [self::COLOR, 4, []],
        'border-inline-color' => [self::COLOR, 2, []],
        'border-inline-end-color' => [self::COLOR, 1, []],
        'border-inline-end-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'border-inline-end-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'border-inline-start-color' => [self::COLOR, 1, []],
        'border-inline-start-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'border-inline-start-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'border-inline-style' => [self::KEYWORD, 2, self::LINE_STYLES],
        'border-inline-width' => [self::LENGTH, 2, self::LINE_WIDTHS],
        'border-left-color' => [self::COLOR, 1, []],
        'border-left-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'border-left-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'border-right-color' => [self::COLOR, 1, []],
        'border-right-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'border-right-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'border-style' => [self::KEYWORD, 4, self::LINE_STYLES],
        'border-top-color' => [self::COLOR, 1, []],
        'border-top-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'border-top-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'border-width' => [self::LENGTH, 4, self::LINE_WIDTHS],
        'bottom' => [self::LENGTH, 1, ['auto']],
        'box-sizing' => [self::KEYWORD, 1, ['border-box', 'content-box']],
        'caption-side' => [self::KEYWORD, 1, ['bottom', 'inline-end', 'inline-start', 'top']],
        'caret-color' => [self::COLOR, 1, ['auto']],
        'clear' => [self::KEYWORD, 1, ['both', 'inline-end', 'inline-start', 'left', 'none', 'right']],
        'color' => [self::COLOR, 1, []],
        'column-gap' => [self::LENGTH, 1, ['normal']],
        'column-rule-color' => [self::COLOR, 1, []],
        'column-rule-style' => [self::KEYWORD, 1, self::LINE_STYLES],
        'column-rule-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'cursor' => [self::KEYWORD, 1, self::CURSORS],
        'direction' => [self::KEYWORD, 1, ['ltr', 'rtl']],
        'empty-cells' => [self::KEYWORD, 1, ['hide', 'show']],
        'flex-direction' => [self::KEYWORD, 1, ['column', 'column-reverse', 'row', 'row-reverse']],
        'flex-wrap' => [self::KEYWORD, 1, ['nowrap', 'wrap', 'wrap-reverse']],
        'float' => [self::KEYWORD, 1, ['inline-end', 'inline-start', 'left', 'none', 'right']],
        'font-size' => [self::LENGTH, 1, self::FONT_SIZES],
        'gap' => [self::LENGTH, 2, ['normal']],
        'height' => [self::LENGTH, 1, self::SIZES],
        'inline-size' => [self::LENGTH, 1, self::SIZES],
        'inset' => [self::LENGTH, 4, ['auto']],
        'inset-block' => [self::LENGTH, 2, ['auto']],
        'inset-block-end' => [self::LENGTH, 1, ['auto']],
        'inset-block-start' => [self::LENGTH, 1, ['auto']],
        'inset-inline' => [self::LENGTH, 2, ['auto']],
        'inset-inline-end' => [self::LENGTH, 1, ['auto']],
        'inset-inline-start' => [self::LENGTH, 1, ['auto']],
        'left' => [self::LENGTH, 1, ['auto']],
        'letter-spacing' => [self::LENGTH, 1, ['normal']],
        'list-style-position' => [self::KEYWORD, 1, ['inside', 'outside']],
        'margin' => [self::LENGTH, 4, ['auto']],
        'margin-block' => [self::LENGTH, 2, ['auto']],
        'margin-block-end' => [self::LENGTH, 1, ['auto']],
        'margin-block-start' => [self::LENGTH, 1, ['auto']],
        'margin-bottom' => [self::LENGTH, 1, ['auto']],
        'margin-inline' => [self::LENGTH, 2, ['auto']],
        'margin-inline-end' => [self::LENGTH, 1, ['auto']],
        'margin-inline-start' => [self::LENGTH, 1, ['auto']],
        'margin-left' => [self::LENGTH, 1, ['auto']],
        'margin-right' => [self::LENGTH, 1, ['auto']],
        'margin-top' => [self::LENGTH, 1, ['auto']],
        'max-block-size' => [self::LENGTH, 1, self::SIZES],
        'max-height' => [self::LENGTH, 1, self::SIZES],
        'max-inline-size' => [self::LENGTH, 1, self::SIZES],
        'max-width' => [self::LENGTH, 1, self::SIZES],
        'min-block-size' => [self::LENGTH, 1, self::SIZES],
        'min-height' => [self::LENGTH, 1, self::SIZES],
        'min-inline-size' => [self::LENGTH, 1, self::SIZES],
        'min-width' => [self::LENGTH, 1, self::SIZES],
        'object-fit' => [self::KEYWORD, 1, ['contain', 'cover', 'fill', 'none', 'scale-down']],
        'outline-color' => [self::COLOR, 1, ['auto']],
        'outline-style' => [self::KEYWORD, 1, ['auto', ...self::LINE_STYLES]],
        'outline-width' => [self::LENGTH, 1, self::LINE_WIDTHS],
        'overflow' => [self::KEYWORD, 2, self::OVERFLOWS],
        'overflow-x' => [self::KEYWORD, 1, self::OVERFLOWS],
        'overflow-y' => [self::KEYWORD, 1, self::OVERFLOWS],
        'padding' => [self::LENGTH, 4, []],
        'padding-block' => [self::LENGTH, 2, []],
        'padding-block-end' => [self::LENGTH, 1, []],
        'padding-block-start' => [self::LENGTH, 1, []],
        'padding-bottom' => [self::LENGTH, 1, []],
        'padding-inline' => [self::LENGTH, 2, []],
        'padding-inline-end' => [self::LENGTH, 1, []],
        'padding-inline-start' => [self::LENGTH, 1, []],
        'padding-left' => [self::LENGTH, 1, []],
        'padding-right' => [self::LENGTH, 1, []],
        'padding-top' => [self::LENGTH, 1, []],
        'page-break-after' => [self::KEYWORD, 1, ['always', 'auto', 'avoid', 'left', 'right']],
        'page-break-before' => [self::KEYWORD, 1, ['always', 'auto', 'avoid', 'left', 'right']],
        'page-break-inside' => [self::KEYWORD, 1, ['auto', 'avoid']],
        'position' => [self::KEYWORD, 1, ['absolute', 'fixed', 'relative', 'static', 'sticky']],
        'right' => [self::LENGTH, 1, ['auto']],
        'row-gap' => [self::LENGTH, 1, ['normal']],
        'table-layout' => [self::KEYWORD, 1, ['auto', 'fixed']],
        'text-align' => [self::KEYWORD, 1, ['center', 'end', 'justify', 'left', 'match-parent', 'right', 'start']],
        'text-decoration-color' => [self::COLOR, 1, []],
        'text-emphasis-color' => [self::COLOR, 1, []],
        'top' => [self::LENGTH, 1, ['auto']],
        'visibility' => [self::KEYWORD, 1, ['collapse', 'hidden', 'visible']],
        'width' => [self::LENGTH, 1, self::SIZES],
        'word-spacing' => [self::LENGTH, 1, ['normal']],
    ];
    /**
     * Accepted units in lowercase with their type; the empty unit is a plain number.
     */
    private const array UNITS = [
        '' => self::OTHER,
        '%' => self::LENGTH,
        'cap' => self::LENGTH,
        'ch' => self::LENGTH,
        'cm' => self::LENGTH,
        'cqb' => self::LENGTH,
        'cqh' => self::LENGTH,
        'cqi' => self::LENGTH,
        'cqmax' => self::LENGTH,
        'cqmin' => self::LENGTH,
        'cqw' => self::LENGTH,
        'deg' => self::OTHER,
        'dpcm' => self::OTHER,
        'dpi' => self::OTHER,
        'dppx' => self::OTHER,
        'dvb' => self::LENGTH,
        'dvh' => self::LENGTH,
        'dvi' => self::LENGTH,
        'dvmax' => self::LENGTH,
        'dvmin' => self::LENGTH,
        'dvw' => self::LENGTH,
        'em' => self::LENGTH,
        'ex' => self::LENGTH,
        'fr' => self::OTHER,
        'grad' => self::OTHER,
        'ic' => self::LENGTH,
        'in' => self::LENGTH,
        'lh' => self::LENGTH,
        'lvb' => self::LENGTH,
        'lvh' => self::LENGTH,
        'lvi' => self::LENGTH,
        'lvmax' => self::LENGTH,
        'lvmin' => self::LENGTH,
        'lvw' => self::LENGTH,
        'mm' => self::LENGTH,
        'ms' => self::OTHER,
        'pc' => self::LENGTH,
        'pt' => self::LENGTH,
        'px' => self::LENGTH,
        'q' => self::LENGTH,
        'rad' => self::OTHER,
        'rcap' => self::LENGTH,
        'rch' => self::LENGTH,
        'rem' => self::LENGTH,
        'rex' => self::LENGTH,
        'ric' => self::LENGTH,
        'rlh' => self::LENGTH,
        's' => self::OTHER,
        'svb' => self::LENGTH,
        'svh' => self::LENGTH,
        'svi' => self::LENGTH,
        'svmax' => self::LENGTH,
        'svmin' => self::LENGTH,
        'svw' => self::LENGTH,
        'turn' => self::OTHER,
        'vb' => self::LENGTH,
        'vh' => self::LENGTH,
        'vi' => self::LENGTH,
        'vmax' => self::LENGTH,
        'vmin' => self::LENGTH,
        'vw' => self::LENGTH,
        'x' => self::OTHER,
    ];
    /**
     * Content flag: `url()`.
     */
    private const int URLS = 8;
    /**
     * Keywords that every property accepts.
     */
    private const array WIDE_KEYWORDS = [
        'inherit',
        'initial',
        'revert',
        'revert-layer',
        'unset',
    ];

    /**
     * Selects whether values can contain `url()` and `var()`.
     *
     * @param Url|null $url Policy for `url()`, or `null` to reject every `url()`.
     * @param bool $variables Whether `var()` is accepted.
     */
    public function __construct(private Url|null $url, private bool $variables) {}

    /**
     * Validates component values that belong to no property, such as the value of a media feature.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return string|null Canonical value, or `null` if a component is not accepted or there is none.
     */
    public function components(array $nodes): string|null
    {
        return $this->write($nodes, 0);
    }

    /**
     * Validates the value of a declaration.
     *
     * @param string $property Lowercase property name, or the name of a custom property with its `--` prefix.
     * @param array $nodes Component values without whitespace and without the `!important` flag.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return string|null Canonical value, or `null` if the declaration must be dropped.
     */
    public function declaration(string $property, array $nodes): string|null
    {
        $contents = str_starts_with($property, '--')
            ? self::STRINGS | self::URLS
            : self::CONTENTS[$property] ?? 0;

        return self::fits($property, $nodes)
            ? $this->write($nodes, $contents)
            : null;
    }

    /**
     * Writes one component that is not a separator.
     *
     * @return string|null Canonical text, or `null` if the component is not accepted.
     */
    private function component(CssNode $node, int $contents): string|null
    {
        return match (true) {
            $node->type === CssNodeType::IDENTIFIER => CssEscape::identifier($node->value),
            // A number that overflows is not a size any more: engines clamp it to a value the author did not write.
            $node->type === CssNodeType::NUMBER && isset(self::UNITS[$node->unit])
                => is_finite((float) $node->value) ? "{$node->value}{$node->unit}" : null,
            $node->type === CssNodeType::HASH, $node->type === CssNodeType::ID
                => preg_match('~\A(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})\z~', $node->value) === 1
                    ? "#{$node->value}"
                    : null,
            $node->type === CssNodeType::FUNCTION => $this->function($node, $contents),
            $node->type === CssNodeType::STRING && ($contents & self::STRINGS) !== 0
                => CssEscape::string($node->value),
            $node->type === CssNodeType::URL && ($contents & self::URLS) !== 0
                => self::enclose('url(', $this->url($node->value), ')'),
            $node->matches(CssNodeType::BLOCK, '(') && ($contents & self::MATH) !== 0
                => self::enclose('(', $this->write($node->children, $contents), ')'),
            $node->matches(CssNodeType::BLOCK, '[') && ($contents & self::LINES) !== 0
                => self::enclose('[', $this->write($node->children, 0), ']'),
            default => null,
        };
    }

    /**
     * Writes accepted content between its delimiters.
     */
    private static function enclose(string $opener, string|null $content, string $closer): string|null
    {
        return $content === null
            ? null
            : "{$opener}{$content}{$closer}";
    }

    /**
     * Returns whether every component has the type and the sign that the property takes.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private static function fits(string $property, array $nodes): bool
    {
        [$type, $maximum, $keywords] = self::TYPED[$property] ?? [self::OTHER, count($nodes), []];

        $signed = preg_match(self::NON_NEGATIVE, $property) !== 1;

        foreach ($nodes as $node) {
            if ($node->type === CssNodeType::NUMBER && !$signed && str_starts_with($node->value, '-')) {
                return false;
            }

            if ($type !== self::OTHER && !self::hasType($node, $type, $keywords)) {
                return false;
            }
        }

        return count($nodes) <= $maximum;
    }

    /**
     * Writes a function whose arguments are all accepted.
     *
     * The arguments can contain the line names and strings that the value around them can, or operators in a math
     * function, but never a `url()`.
     */
    private function function(CssNode $node, int $contents): string|null
    {
        $type = self::FUNCTIONS[$node->value] ?? null;

        if ($type === null && !($node->value === 'var' && $this->variables && self::isReference($node->children))) {
            return null;
        }

        $contents = $type === self::LENGTH
            ? self::MATH
            : $contents & (self::LINES | self::STRINGS);

        return self::enclose("{$node->value}(", $this->write($node->children, $contents), ')');
    }

    /**
     * Returns whether a component can be a value of a type.
     *
     * @phpstan-param list<string> $keywords
     */
    private static function hasType(CssNode $node, int $type, array $keywords): bool
    {
        $name = strtolower($node->value);

        return match ($node->type) {
            CssNodeType::FUNCTION => $name === 'var' || (self::FUNCTIONS[$name] ?? null) === $type,
            CssNodeType::HASH, CssNodeType::ID => $type === self::COLOR,
            CssNodeType::IDENTIFIER => in_array($name, [...self::WIDE_KEYWORDS, ...$keywords], true)
                || ($type === self::COLOR && in_array($name, self::COLORS, true)),
            // Zero is the only length that needs no unit.
            CssNodeType::NUMBER => $type === self::LENGTH
                && ((self::UNITS[$node->unit] ?? null) === $type || ($node->unit === '' && (float) $name === 0.0)),
            default => false,
        };
    }

    /**
     * Returns whether the arguments of `var()` are a custom property name with an optional fallback after a comma.
     *
     * @phpstan-param list<CssNode> $nodes
     */
    private static function isReference(array $nodes): bool
    {
        [$name] = CssParser::split($nodes);
        $name = CssParser::significant($name);

        return count($name) === 1
            && $name[0]->type === CssNodeType::IDENTIFIER
            && str_starts_with($name[0]->value, '--');
    }

    /**
     * Writes the URL of a `url()` as a string.
     */
    private function url(string $url): string|null
    {
        $sanitized = $this->url?->sanitize($url, UrlKind::RESOURCE);

        return $sanitized === null
            ? null
            : CssEscape::string($sanitized);
    }

    /**
     * Writes components separated by single spaces, with every separator between two operands.
     *
     * @param array $nodes Component values.
     * @param int $contents Content flags.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return string|null Canonical text, or `null` if a component is not accepted or an operand is missing.
     */
    private function write(array $nodes, int $contents): string|null
    {
        $separators = ($contents & self::MATH) === 0 ? ',/' : ',/+-*';
        $text = '';
        $complete = false;

        foreach (CssParser::significant($nodes) as $node) {
            $separator = $node->type === CssNodeType::DELIMITER && str_contains($separators, $node->value);

            if ($separator && !$complete) {
                return null;
            }

            $component = $separator
                ? $node->value
                : $this->component($node, $contents);

            if ($component === null) {
                return null;
            }

            $text .= $text === '' || $component === ',' ? $component : " {$component}";
            $complete = !$separator;
        }

        return $complete
            ? $text
            : null;
    }
}
