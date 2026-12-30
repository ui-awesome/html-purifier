<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use Closure;
use uiawesome\html\purifier\{AttributeType, Css, Policy, Url};
use uiawesome\html\purifier\exception\Message;
use uiawesome\html\purifier\tests\PolicyTest;

/**
 * Data provider for {@see PolicyTest} test cases.
 */
final class PolicyProvider
{
    /**
     * @return array<string, array{Closure(Policy): Policy, string}>
     */
    public static function invalidConfigurations(): array
    {
        $attribute = static fn(string $name): Closure
            => static fn(Policy $policy): Policy => $policy->withAttributes('p', [$name => AttributeType::TEXT]);
        $element = static fn(string $name): Closure
            => static fn(Policy $policy): Policy => $policy->withElements($name);

        $cases = [
            'attribute of an element that is not allowed' => [
                static fn(Policy $policy): Policy => $policy->withAttributes('X-A', ['a' => AttributeType::TEXT]),
                Message::ELEMENT_NOT_ALLOWED->getMessage('x-a'),
            ],
            'attribute that is an event handler' => [
                $attribute('onClick'),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('onclick'),
            ],
            'attribute that is an unknown event handler' => [
                $attribute('onx'),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('onx'),
            ],
            'attribute that names a custom element' => [
                $attribute('is'),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('is'),
            ],
            'attribute with a document' => [
                $attribute('srcdoc'),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('srcdoc'),
            ],
            'attribute with a namespace' => [
                $attribute('xmlns'),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('xmlns'),
            ],
            'attribute with a prefix' => [
                $attribute('xlink:href'),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('xlink:href'),
            ],
            'attribute with a quote at the end' => [
                $attribute("a'"),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('a\''),
            ],
            'attribute with a space at the start' => [
                $attribute(' a'),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage(' a'),
            ],
            'attribute with css' => [
                $attribute('style'),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('style'),
            ],
            'attribute without a name' => [
                $attribute(''),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage(''),
            ],
            'class name of a list without a prefix' => [
                static fn(Policy $policy): Policy => $policy->withClasses('*-a'),
                Message::CLASS_NAME_INVALID->getMessage('*-a'),
            ],
            'class name that is empty' => [
                static fn(Policy $policy): Policy => $policy->withClasses('a', ''),
                Message::CLASS_NAME_INVALID->getMessage(''),
            ],
            'class name with whitespace' => [
                static fn(Policy $policy): Policy => $policy->withClasses("a\nb"),
                Message::CLASS_NAME_INVALID->getMessage("a\nb"),
            ],
            'class names without their type' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'p',
                    ['class' => AttributeType::TOKENS],
                ),
                Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage('class'),
            ],
            'control name of an element that is no control' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'img',
                    ['name' => AttributeType::CONTROL_NAME],
                ),
                Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage('name'),
            ],
            'control name of every element' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    '*',
                    ['name' => AttributeType::CONTROL_NAME],
                ),
                Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage('name'),
            ],
            'control name under another name' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'p',
                    ['a' => AttributeType::CONTROL_NAME],
                ),
                Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage('a'),
            ],
            'data attribute with an invalid character' => [
                static fn(Policy $policy): Policy => $policy->withDataAttributes('data-a', 'data-b c'),
                Message::DATA_ATTRIBUTE_NAME_INVALID->getMessage('data-b c'),
            ],
            'data attribute without the prefix' => [
                static fn(Policy $policy): Policy => $policy->withDataAttributes('xdata-id'),
                Message::DATA_ATTRIBUTE_NAME_INVALID->getMessage('xdata-id'),
            ],
            'depth of zero' => [
                static fn(Policy $policy): Policy => $policy->withMaxDepth(0),
                Message::MAX_DEPTH_INVALID->getMessage(0),
            ],
            'element of the document' => [
                $element('BODY'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('body'),
            ],
            'element of the forms feature' => [
                $element('button'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('button'),
            ],
            'element of the frames feature' => [
                $element('iframe'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('iframe'),
            ],
            'element of the icons feature' => [
                $element('SVG'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('svg'),
            ],
            'element of the style sheets feature' => [
                $element('style'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('style'),
            ],
            'element that is always dropped' => [
                $element('script'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('script'),
            ],
            'element that is the root' => [
                $element('html'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('html'),
            ],
            'element with a space at the end' => [
                $element('x-a '),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('x-a '),
            ],
            'element with a space at the start' => [
                $element(' x-a'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage(' x-a'),
            ],
            'element without a name' => [
                $element(''),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage(''),
            ],
            'frames without hosts' => [
                static fn(Policy $policy): Policy => $policy->withIframes(),
                Message::FRAME_HOST_REQUIRED->getMessage(),
            ],
            'frame host with a scheme' => [
                static fn(Policy $policy): Policy => $policy->withIframes('https://a.example'),
                Message::HOST_INVALID->getMessage('https://a.example'),
            ],
            'icon attribute' => [
                static fn(Policy $policy): Policy => $policy
                    ->withSvgIcons()
                    ->withAttributes('SVG', ['title' => AttributeType::TEXT]),
                Message::SVG_ATTRIBUTES_NOT_CONFIGURABLE->getMessage(),
            ],
            'id prefix that starts with a digit' => [
                static fn(Policy $policy): Policy => $policy->withIds('1a'),
                Message::ID_PREFIX_INVALID->getMessage('1a'),
            ],
            'id prefix with a space' => [
                static fn(Policy $policy): Policy => $policy->withIds('a '),
                Message::ID_PREFIX_INVALID->getMessage('a '),
            ],
            'internal host with a path' => [
                static fn(Policy $policy): Policy => $policy->withHosts('a.example/b'),
                Message::HOST_INVALID->getMessage('a.example/b'),
            ],
            'length of zero' => [
                static fn(Policy $policy): Policy => $policy->withMaxLength(0),
                Message::MAX_LENGTH_INVALID->getMessage(0),
            ],
            'link target with a name' => [
                static fn(Policy $policy): Policy => $policy->withLinkTarget('main'),
                Message::LINK_TARGET_INVALID->getMessage('main'),
            ],
            'link type that gives access to the page' => [
                static fn(Policy $policy): Policy => $policy->withLinkRel('nofollow', 'Opener'),
                Message::LINK_TYPE_INVALID->getMessage('opener'),
            ],
            'link type with a space' => [
                static fn(Policy $policy): Policy => $policy->withLinkRel('nofollow ugc'),
                Message::LINK_TYPE_INVALID->getMessage('nofollow ugc'),
            ],
            'link type with a symbol at the start' => [
                static fn(Policy $policy): Policy => $policy->withLinkRel('-a'),
                Message::LINK_TYPE_INVALID->getMessage('-a'),
            ],
            'only elements with one that is always dropped' => [
                static fn(Policy $policy): Policy => $policy->withOnlyElements('p', 'object'),
                Message::ELEMENT_NOT_ALLOWABLE->getMessage('object'),
            ],
            'removed attribute of an element that is not allowed' => [
                static fn(Policy $policy): Policy => $policy->withoutAttributes('x-a', 'title'),
                Message::ELEMENT_NOT_ALLOWED->getMessage('x-a'),
            ],
            'removed attribute of an icon' => [
                static fn(Policy $policy): Policy => $policy->withSvgIcons()->withoutAttributes('svg', 'role'),
                Message::SVG_ATTRIBUTES_NOT_CONFIGURABLE->getMessage(),
            ],
            'style sheet attribute' => [
                static fn(Policy $policy): Policy => $policy
                    ->withStyleBlocks()
                    ->withAttributes('STYLE', ['title' => AttributeType::TEXT]),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage('title'),
            ],
            'style scope that is not a class or id' => [
                static fn(Policy $policy): Policy => $policy->withStyleBlocks('p > a'),
                "The scope 'p > a' is not a single class or ID selector.",
            ],
            'url attribute with a list of keywords' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'a',
                    ['href' => ['javascript:x()']],
                ),
                Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage('href'),
            ],
            'url attribute with a text value' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'a',
                    ['HREF' => AttributeType::TEXT],
                ),
                Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage('href'),
            ],
            'url attribute without a check of its elements' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    '*',
                    ['formaction' => AttributeType::TOKENS],
                ),
                Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage('formaction'),
            ],
        ];

        foreach (
            [
                'attributionsrc',
                'autofocus',
                'command',
                'commandfor',
                'http-equiv',
                'interestfor',
                'nonce',
                'popover',
                'popovertarget',
                'popovertargetaction',
                'slot',
            ] as $name
        ) {
            $cases["attribute that acts on the page: {$name}"] = [
                $attribute($name),
                Message::ATTRIBUTE_NOT_ALLOWABLE->getMessage($name),
            ];
        }

        foreach (
            [
                'anchor',
                'archive',
                'aria-owns',
                'background',
                'codebase',
                'contextmenu',
                'data',
                'icon',
                'id',
                'itemid',
                'itemref',
                'longdesc',
                'lowsrc',
                'manifest',
                'ping',
                'profile',
                'rel',
                'srcset',
                'usemap',
            ] as $name
        ) {
            $cases["attribute that needs its own type: {$name}"] = [
                $attribute($name),
                Message::ATTRIBUTE_TYPE_NOT_ALLOWABLE->getMessage($name),
            ];
        }

        return $cases;
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function linkTargets(): array
    {
        return [
            'new window' => ['_blank'],
            'parent frame' => ['_parent'],
            'same window' => ['_self'],
            'target of each link' => [null],
            'top window' => ['_top'],
        ];
    }

    /**
     * @return array<string, array{Closure(Policy): Policy}>
     */
    public static function methods(): array
    {
        return [
            'withAttributes' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'p',
                    ['a' => AttributeType::TEXT],
                ),
            ],
            'withClasses' => [
                static fn(Policy $policy): Policy => $policy->withClasses('a'),
            ],
            'withCss' => [
                static fn(Policy $policy): Policy => $policy->withCss(null),
            ],
            'withDataAttributes' => [
                static fn(Policy $policy): Policy => $policy->withDataAttributes(),
            ],
            'withElements' => [
                static fn(Policy $policy): Policy => $policy->withElements('x-a'),
            ],
            'withForms' => [
                static fn(Policy $policy): Policy => $policy->withForms(),
            ],
            'withHosts' => [
                static fn(Policy $policy): Policy => $policy->withHosts('a.example'),
            ],
            'withIds' => [
                static fn(Policy $policy): Policy => $policy->withIds('a-'),
            ],
            'withIframes' => [
                static fn(Policy $policy): Policy => $policy->withIframes('a.example'),
            ],
            'withLinkRel' => [
                static fn(Policy $policy): Policy => $policy->withLinkRel('nofollow'),
            ],
            'withLinkTarget' => [
                static fn(Policy $policy): Policy => $policy->withLinkTarget('_blank'),
            ],
            'withMaxDepth' => [
                static fn(Policy $policy): Policy => $policy->withMaxDepth(1),
            ],
            'withMaxLength' => [
                static fn(Policy $policy): Policy => $policy->withMaxLength(1),
            ],
            'withOnlyElements' => [
                static fn(Policy $policy): Policy => $policy->withOnlyElements('p'),
            ],
            'withoutAttributes' => [
                static fn(Policy $policy): Policy => $policy->withoutAttributes('*', 'title'),
            ],
            'withoutElements' => [
                static fn(Policy $policy): Policy => $policy->withoutElements('p'),
            ],
            'withStyleBlocks' => [
                static fn(Policy $policy): Policy => $policy->withStyleBlocks('.a'),
            ],
            'withSvgIcons' => [
                static fn(Policy $policy): Policy => $policy->withSvgIcons(),
            ],
            'withUrl' => [
                static fn(Policy $policy): Policy => $policy
                    ->withUrl(new Url()
                    ->withRelativeUrls(false)),
            ],
        ];
    }

    /**
     * @return array<string, array{Closure(Policy): Policy, string, string}>
     */
    public static function policies(): array
    {
        $microdata = static fn(Policy $policy): Policy => $policy->withAttributes(
            '*',
            [
                'accesskey' => AttributeType::TEXT,
                'itemprop' => AttributeType::TOKENS,
                'itemscope' => AttributeType::BOOLEAN,
                'itemtype' => AttributeType::NAVIGATION,
            ],
        );
        $oembed = static fn(Policy $policy): Policy => $policy
            ->withElements('oembed')
            ->withAttributes('oembed', ['url' => AttributeType::NAVIGATION]);

        return [
            'attribute of an element over the global one' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'p',
                    ['title' => ['a', 'b']],
                ),
                '<p title="A"><p title="c"><i title="c"></i>',
                '<p title="a"></p><p><i title="c"></i></p>',
            ],
            'attribute with keywords matched as written first' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'TD',
                    ['ALIGN' => ['left', 'Right']],
                ),
                '<table><tbody><tr><td align="LEFT">a</td><td align="Right">b</td>'
                . '<td align="right">c</td></tr></tbody></table>',
                '<table><tbody><tr><td align="left">a</td><td align="Right">b</td><td>c</td></tr></tbody></table>',
            ],
            'class names' => [
                static fn(Policy $policy): Policy => $policy->withClasses('lead', 'language-*', 'a.b'),
                '<p class="fixed lead LEAD language-php inset-0">a</p><p class="language- a.b axb lead-1">b</p>'
                . '<p class="fixed">c</p>',
                '<p class="lead language-php">a</p><p class="language- a.b">b</p><p>c</p>',
            ],
            'class names of an element' => [
                static fn(Policy $policy): Policy => $policy
                    ->withClasses('a')
                    ->withoutAttributes('*', 'class')
                    ->withAttributes('p', ['class' => AttributeType::CLASSES]),
                '<p class="a b"><b class="a">c</b></p>',
                '<p class="a"><b>c</b></p>',
            ],
            'class names without a limit again' => [
                static fn(Policy $policy): Policy => $policy
                    ->withClasses('a')
                    ->withClasses(),
                '<p class="fixed inset-0">a</p>',
                '<p class="fixed inset-0">a</p>',
            ],
            'control name in another case' => [
                static fn(Policy $policy): Policy => $policy
                    ->withForms()
                    ->withoutAttributes('button', 'name')
                    ->withAttributes('BUTTON', ['NAME' => AttributeType::CONTROL_NAME]),
                '<button name="a">b</button><button name="submit">c</button>',
                '<button name="a">b</button><button>c</button>',
            ],
            'css sanitizer with other properties' => [
                static fn(Policy $policy): Policy => $policy
                    ->withCss(new Css()
                    ->withProperties(['color'])),
                '<p style="color: red; width: 1px">a</p>',
                '<p style="color: red">a</p>',
            ],
            'custom element with its attributes' => [
                static fn(Policy $policy): Policy => $policy
                    ->withElements('x-rating')
                    ->withAttributes('x-rating', ['href' => AttributeType::NAVIGATION, 'size' => ['l', 's']]),
                '<x-rating size="L" href="javascript:x()" class="a" onclick="x()">a</x-rating>'
                . '<x-rating size="m" href="/b">',
                '<x-rating size="l" class="a">a</x-rating><x-rating href="/b"></x-rating>',
            ],
            'data attributes by name' => [
                static fn(Policy $policy): Policy => $policy->withDataAttributes('data-ID', 'data-a.b_c'),
                '<p data-id="1" DATA-A.B_C="2" data-other="3">a</p>',
                '<p data-id="1" data-a.b_c="2">a</p>',
            ],
            'data attributes by name replace the wildcard' => [
                static fn(Policy $policy): Policy => $policy->withDataAttributes()->withDataAttributes('data-id'),
                '<p data-id="1" data-other="3" aria-label="b">a</p>',
                '<p data-id="1" aria-label="b">a</p>',
            ],
            'data attributes of any name' => [
                static fn(Policy $policy): Policy => $policy->withDataAttributes(),
                '<p data-test="foo" data-Test2="bar" data-="x" data-é="x" data-a:b="x" data-x="<b>">test</p>',
                '<p data-test="foo" data-test2="bar" data-x="&lt;b&gt;">test</p>',
            ],
            'default elements only, without the custom one' => [
                static fn(Policy $policy): Policy => $policy,
                '<figure class="media">'
                . '<oembed url="https://www.youtube.com/watch?v=nxLvxo0-NXs&amp;t=9s"></oembed></figure>',
                '<figure class="media"></figure>',
            ],
            'element that is allowed again' => [
                static fn(Policy $policy): Policy => $policy
                    ->withoutElements('A', 'b')
                    ->withElements('A'),
                '<a href="/a"><b>a</b></a>',
                '<a href="/a">a</a>',
            ],
            'element with a url attribute' => [
                $oembed,
                '<figure class="media">'
                . '<oembed url="https://www.youtube.com/watch?v=nxLvxo0-NXs&amp;t=9s"></oembed></figure>'
                . '<oembed url="javascript:x()"></oembed>',
                '<figure class="media">'
                . '<oembed url="https://www.youtube.com/watch?v=nxLvxo0-NXs&amp;t=9s"></oembed></figure>'
                . '<oembed></oembed>',
            ],
            'frame without a type of its own keeps the host check' => [
                static fn(Policy $policy): Policy => $policy
                    ->withIframes('a.example')
                    ->withAttributes('iframe', ['src' => AttributeType::RESOURCE]),
                '<iframe src="https://b.example/"></iframe><iframe src="https://a.example/"></iframe>',
                '<iframe src="https://a.example/"></iframe>',
            ],
            'legacy element' => [
                static fn(Policy $policy): Policy => $policy
                    ->withElements('font')
                    ->withAttributes('font', ['color' => AttributeType::TEXT]),
                '<font color="red" size="2">a</font>',
                '<font color="red">a</font>',
            ],
            'listing keeps its leading line feed' => [
                static fn(Policy $policy): Policy => $policy->withElements('listing'),
                "<listing>\n\na</listing>",
                "<listing>\n\na</listing>",
            ],
            'microdata' => [
                $microdata,
                '<div itemscope itemtype="https://schema.org/FAQPage"><h3 itemprop="name" accesskey="s">q</h3></div>'
                . '<p itemtype="javascript:x()">a</p>',
                '<div itemscope="" itemtype="https://schema.org/FAQPage"><h3 itemprop="name" accesskey="s">q</h3></div>'
                . '<p>a</p>',
            ],
            'nested element that ends another one at the depth' => [
                static fn(Policy $policy): Policy => $policy->withMaxDepth(2),
                '<a><marquee><a><b>x</b></a></marquee></a>',
                '<a></a><a><b>x</b></a>',
            ],
            'nested element that ends another one at the lowest depth' => [
                static fn(Policy $policy): Policy => $policy->withMaxDepth(1),
                '<a>a<marquee><a>b<i>c</i></a>d<i>e</i></marquee></a>',
                '<a>a</a><a>b</a>d<i>e</i>',
            ],
            'nested element that ends no other one at the depth' => [
                static fn(Policy $policy): Policy => $policy->withMaxDepth(1),
                '<p>a<a>b</a>c</p>',
                '<p>ac</p>',
            ],
            'nested element that moves behind the one that ends' => [
                static fn(Policy $policy): Policy => $policy->withMaxDepth(2),
                '<a><marquee><i><a>a<b>b</b></a>c<b>d<u>e</u></b></i>f<b>g<u>h</u></b></marquee></a>',
                '<a></a><i><a>a</a>c<b>d</b></i>f<b>g<u>h</u></b>',
            ],
            'nested elements beyond the depth' => [
                static fn(Policy $policy): Policy => $policy->withMaxDepth(2),
                '<div><p>a<b>b</b>c</p><font><i>d<u>e</u></i></font></div>f',
                '<div><p>ac</p><i>d</i></div>f',
            ],
            'nested elements up to the depth' => [
                static fn(Policy $policy): Policy => $policy->withMaxDepth(1),
                '<b>a</b>c<i>d<u>e</u></i>',
                '<b>a</b>c<i>d</i>',
            ],
            'only some elements' => [
                static fn(Policy $policy): Policy => $policy->withOnlyElements('P', 'a'),
                '<div><p>a<b>b</b><a href="/c">c</a></p></div>',
                '<p>ab<a href="/c">c</a></p>',
            ],
            'only some elements of a feature that is on' => [
                static fn(Policy $policy): Policy => $policy
                    ->withForms()
                    ->withOnlyElements('button', 'x-a'),
                '<form><button type="button">a</button><x-a>b</x-a></form>',
                '<button type="button">a</button><x-a>b</x-a>',
            ],
            'removed attribute of an element' => [
                static fn(Policy $policy): Policy => $policy->withoutAttributes('A', 'HREF', 'title'),
                '<a href="/a" title="b" class="c">d</a><p title="e">f</p>',
                '<a class="c">d</a><p title="e">f</p>',
            ],
            'removed attribute that is allowed again' => [
                static fn(Policy $policy): Policy => $policy
                    ->withoutAttributes('p', 'title')
                    ->withAttributes('p', ['title' => AttributeType::TEXT]),
                '<p title="a">b</p>',
                '<p title="a">b</p>',
            ],
            'removed element keeps its content' => [
                static fn(Policy $policy): Policy => $policy->withoutElements('B', 'x-a'),
                '<p><b>a</b></p>',
                '<p>a</p>',
            ],
            'removed global attributes' => [
                static fn(Policy $policy): Policy => $policy->withoutAttributes('*', 'aria-hidden', 'class', 'style'),
                '<p aria-hidden="true" aria-label="a" class="b" style="color: red">c</p>',
                '<p aria-label="a">c</p>',
            ],
            'removed wildcard' => [
                static fn(Policy $policy): Policy => $policy->withoutAttributes('*', 'aria-*'),
                '<p aria-hidden="true" title="a">b</p>',
                '<p title="a">b</p>',
            ],
            'removed wildcard of an element' => [
                static fn(Policy $policy): Policy => $policy
                    ->withAttributes('p', ['data-id' => AttributeType::TEXT, 'data' => AttributeType::RESOURCE])
                    ->withDataAttributes('data-key')
                    ->withoutAttributes('P', 'DATA-*'),
                '<p data-id="a" data-key="b" data="c" aria-label="d">e</p><i data-key="f">g</i>',
                '<p data="c" aria-label="d">e</p><i data-key="f">g</i>',
            ],
            'removed wildcard of an element, with a name that is allowed again' => [
                static fn(Policy $policy): Policy => $policy
                    ->withoutAttributes('p', 'data-*')
                    ->withDataAttributes()
                    ->withAttributes('p', ['data-id' => AttributeType::TEXT]),
                '<p data-id="a" data-key="b">c</p><i data-key="d">e</i>',
                '<p data-id="a">c</p><i data-key="d">e</i>',
            ],
            'removed wildcard with names of data attributes' => [
                static fn(Policy $policy): Policy => $policy
                    ->withDataAttributes('data-id')
                    ->withoutAttributes('*', 'data-*'),
                '<p data-id="a" title="b" aria-label="c">d</p>',
                '<p title="b" aria-label="c">d</p>',
            ],
            'removed wildcard with names of data attributes that are allowed again' => [
                static fn(Policy $policy): Policy => $policy
                    ->withDataAttributes()
                    ->withoutAttributes('*', 'data-*')
                    ->withDataAttributes('data-id'),
                '<p data-id="a" data-key="b">c</p>',
                '<p data-id="a">c</p>',
            ],
            'removed wildcard with names of references' => [
                static fn(Policy $policy): Policy => $policy
                    ->withIds('u-')
                    ->withDataAttributes('data-id')
                    ->withoutAttributes('*', 'aria-*'),
                '<p id="a" aria-controls="a" aria-owns="a" aria-label="a" data-id="b">c</p>',
                '<p id="u-a" data-id="b">c</p>',
            ],
            'removed wildcard with names of references that are allowed again' => [
                static fn(Policy $policy): Policy => $policy
                    ->withIds('u-')
                    ->withoutAttributes('*', 'aria-*')
                    ->withAttributes('*', ['aria-owns' => AttributeType::ID_REFERENCES]),
                '<p aria-controls="a" aria-owns="a" aria-label="a">c</p>',
                '<p aria-owns="u-a">c</p>',
            ],
            'style sheet attributes stay removed when the scope changes' => [
                static fn(Policy $policy): Policy => $policy
                    ->withStyleBlocks('.a')
                    ->withoutAttributes('style', 'media')
                    ->withStyleBlocks('.b'),
                '<style media="print">p{color:red}</style>',
                '<style>.b p { color: red }</style>',
            ],
            'url sanitizer with data images' => [
                static fn(Policy $policy): Policy => $policy
                    ->withUrl(new Url()
                    ->withDataImages()),
                '<img src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">',
                '<img src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">',
            ],
        ];
    }
}
