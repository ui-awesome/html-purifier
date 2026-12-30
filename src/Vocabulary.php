<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

/**
 * Defines the elements and attributes that {@see Policy} starts from, and the names that no policy can allow.
 *
 * @see https://html.spec.whatwg.org/multipage/indices.html
 */
final class Vocabulary
{
    /**
     * Elements that start on a new line, as keys. Removing only their tags would join the words around them.
     */
    public const array BLOCKS = [
        'address' => true,
        'article' => true,
        'aside' => true,
        'blockquote' => true,
        'br' => true,
        'caption' => true,
        'center' => true,
        'dd' => true,
        'details' => true,
        'dialog' => true,
        'dir' => true,
        'div' => true,
        'dl' => true,
        'dt' => true,
        'fieldset' => true,
        'figcaption' => true,
        'figure' => true,
        'footer' => true,
        'form' => true,
        'h1' => true,
        'h2' => true,
        'h3' => true,
        'h4' => true,
        'h5' => true,
        'h6' => true,
        'header' => true,
        'hgroup' => true,
        'hr' => true,
        'legend' => true,
        'li' => true,
        'listing' => true,
        'main' => true,
        'menu' => true,
        'nav' => true,
        'ol' => true,
        'optgroup' => true,
        'option' => true,
        'p' => true,
        'pre' => true,
        'search' => true,
        'section' => true,
        'summary' => true,
        'table' => true,
        'tbody' => true,
        'td' => true,
        'tfoot' => true,
        'th' => true,
        'thead' => true,
        'tr' => true,
        'ul' => true,
    ];
    /**
     * Elements that take part in the submission of a form under their name.
     */
    public const array CONTROLS = ['button', 'fieldset', 'input', 'output', 'select', 'textarea'];
    /**
     * Attributes that no policy can allow, besides names that start with `on` or contain a colon.
     *
     * They run code, load a document, act on elements of the page or change how the browser treats the element.
     */
    public const array DENIED_ATTRIBUTES = [
        'attributionsrc',
        'autofocus',
        'command',
        'commandfor',
        'http-equiv',
        'interestfor',
        'is',
        'nonce',
        'popover',
        'popovertarget',
        'popovertargetaction',
        'slot',
        'srcdoc',
        'style',
        'xmlns',
    ];
    /**
     * Elements that are removed together with their content, unless a feature of the policy allows them.
     */
    public const array DROPPED = [
        'applet',
        'base',
        'embed',
        'frame',
        'frameset',
        'head',
        'iframe',
        'link',
        'math',
        'meta',
        'noembed',
        'noframes',
        'noscript',
        'object',
        'plaintext',
        'script',
        'select',
        'style',
        'svg',
        'template',
        'textarea',
        'title',
        'xmp',
    ];
    /**
     * Elements of the default policy, each with the attributes it adds to {@see GLOBAL_ATTRIBUTES}.
     */
    public const array ELEMENTS = [
        'a' => [
            'href' => AttributeType::NAVIGATION,
            'hreflang' => AttributeType::LANGUAGE,
            'name' => AttributeType::ID,
            'rel' => AttributeType::LINK_TYPES,
            'target' => [
                '_blank',
                '_self',
            ],
        ],
        'abbr' => [],
        'address' => [],
        'area' => [
            'alt' => AttributeType::TEXT,
            'coords' => AttributeType::COORDINATES,
            'href' => AttributeType::NAVIGATION,
            'rel' => AttributeType::LINK_TYPES,
            'shape' => [
                'circle',
                'default',
                'poly',
                'rect',
            ],
            'target' => [
                '_blank',
                '_self',
            ],
        ],
        'article' => [],
        'aside' => [],
        'audio' => self::MEDIA,
        'b' => [],
        'bdi' => [],
        'bdo' => [],
        'blockquote' => ['cite' => AttributeType::NAVIGATION],
        'br' => [],
        'caption' => [],
        'cite' => [],
        'code' => [],
        'col' => self::COLUMN,
        'colgroup' => self::COLUMN,
        'data' => ['value' => AttributeType::TEXT],
        'dd' => [],
        'del' => self::EDIT,
        'details' => ['open' => AttributeType::BOOLEAN],
        'dfn' => [],
        'div' => [],
        'dl' => [],
        'dt' => [],
        'em' => [],
        'figcaption' => [],
        'figure' => [],
        'footer' => [],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'h4' => [],
        'h5' => [],
        'h6' => [],
        'header' => [],
        'hgroup' => [],
        'hr' => [],
        'i' => [],
        'img' => [
            ...self::DIMENSIONS,
            'alt' => AttributeType::TEXT,
            'decoding' => [
                'async',
                'auto',
                'sync',
            ],
            'loading' => [
                'eager',
                'lazy',
            ],
            'sizes' => AttributeType::MEDIA,
            'src' => AttributeType::RESOURCE,
            'srcset' => AttributeType::SOURCE_SET,
            'usemap' => AttributeType::MAP_REFERENCE,
        ],
        'ins' => self::EDIT,
        'kbd' => [],
        'li' => ['value' => AttributeType::INTEGER],
        'main' => [],
        'map' => ['name' => AttributeType::ID],
        'mark' => [],
        'menu' => [],
        'nav' => [],
        'ol' => [
            'reversed' => AttributeType::BOOLEAN,
            'start' => AttributeType::INTEGER,
            'type' => [
                '1',
                'A',
                'I',
                'a',
                'i',
            ],
        ],
        'p' => [],
        'picture' => [],
        'pre' => [],
        'q' => ['cite' => AttributeType::NAVIGATION],
        'rp' => [],
        'rt' => [],
        'ruby' => [],
        's' => [],
        'samp' => [],
        'search' => [],
        'section' => [],
        'small' => [],
        'source' => [
            ...self::DIMENSIONS,
            'media' => AttributeType::MEDIA,
            'sizes' => AttributeType::MEDIA,
            'src' => AttributeType::RESOURCE,
            'srcset' => AttributeType::SOURCE_SET,
            'type' => AttributeType::TEXT,
        ],
        'span' => [],
        'strong' => [],
        'sub' => [],
        'summary' => [],
        'sup' => [],
        'table' => self::DIMENSIONS,
        'tbody' => [],
        'td' => self::CELL,
        'tfoot' => [],
        'th' => [
            ...self::CELL,
            'abbr' => AttributeType::TEXT,
            'scope' => [
                'col',
                'colgroup',
                'row',
                'rowgroup',
            ],
        ],
        'thead' => [],
        'time' => ['datetime' => AttributeType::DATE_TIME],
        'tr' => [],
        'track' => [
            'default' => AttributeType::BOOLEAN,
            'kind' => [
                'captions',
                'chapters',
                'descriptions',
                'metadata',
                'subtitles',
            ],
            'label' => AttributeType::TEXT,
            'src' => AttributeType::RESOURCE,
            'srclang' => AttributeType::LANGUAGE,
        ],
        'u' => [],
        'ul' => [],
        'var' => [],
        'video' => [
            ...self::MEDIA,
            ...self::DIMENSIONS,
            'playsinline' => AttributeType::BOOLEAN,
            'poster' => AttributeType::RESOURCE,
        ],
        'wbr' => [],
    ];
    /**
     * Elements that {@see Policy::withForms()} adds, with their attributes.
     */
    public const array FORM_ELEMENTS = [
        'button' => [
            ...self::CONTROL,
            'type' => [
                'button',
                'reset',
                'submit',
            ],
            'value' => AttributeType::TEXT,
        ],
        'datalist' => [],
        'fieldset' => self::CONTROL,
        'form' => [
            'action' => AttributeType::NAVIGATION,
            'autocomplete' => [
                'off',
                'on',
            ],
            'method' => [
                'get',
                'post',
            ],
        ],
        'input' => [
            ...self::TEXT_CONTROL,
            'checked' => AttributeType::BOOLEAN,
            'list' => AttributeType::ID_REFERENCES,
            'max' => AttributeType::TEXT,
            'min' => AttributeType::TEXT,
            'multiple' => AttributeType::BOOLEAN,
            'size' => AttributeType::NON_NEGATIVE_INTEGER,
            'step' => AttributeType::TEXT,
            'type' => [
                'button',
                'checkbox',
                'color',
                'date',
                'datetime-local',
                'email',
                'hidden',
                'month',
                'number',
                'radio',
                'range',
                'reset',
                'search',
                'submit',
                'tel',
                'text',
                'time',
                'url',
                'week',
            ],
            'value' => AttributeType::TEXT,
        ],
        'label' => ['for' => AttributeType::ID_REFERENCES],
        'legend' => [],
        'meter' => [
            ...self::GAUGE,
            'high' => AttributeType::NUMBER,
            'low' => AttributeType::NUMBER,
            'min' => AttributeType::NUMBER,
            'optimum' => AttributeType::NUMBER,
        ],
        'optgroup' => [
            'disabled' => AttributeType::BOOLEAN,
            'label' => AttributeType::TEXT,
        ],
        'option' => [
            'disabled' => AttributeType::BOOLEAN,
            'label' => AttributeType::TEXT,
            'selected' => AttributeType::BOOLEAN,
            'value' => AttributeType::TEXT,
        ],
        'output' => [
            'for' => AttributeType::ID_REFERENCES,
            'name' => AttributeType::CONTROL_NAME,
        ],
        'progress' => self::GAUGE,
        'select' => [
            ...self::CONTROL,
            'autocomplete' => ['off', 'on'],
            'multiple' => AttributeType::BOOLEAN,
            'required' => AttributeType::BOOLEAN,
            'size' => AttributeType::NON_NEGATIVE_INTEGER,
        ],
        'textarea' => [
            ...self::TEXT_CONTROL,
            'cols' => AttributeType::NON_NEGATIVE_INTEGER,
            'rows' => AttributeType::NON_NEGATIVE_INTEGER,
            'wrap' => ['hard', 'soft'],
        ],
    ];
    /**
     * Attributes that every allowed element accepts. A name that ends with `-*` stands for any name with that prefix.
     */
    public const array GLOBAL_ATTRIBUTES = [
        'aria-*' => AttributeType::TEXT,
        'aria-actions' => AttributeType::ID_REFERENCES,
        'aria-activedescendant' => AttributeType::ID_REFERENCES,
        'aria-controls' => AttributeType::ID_REFERENCES,
        'aria-describedby' => AttributeType::ID_REFERENCES,
        'aria-details' => AttributeType::ID_REFERENCES,
        'aria-errormessage' => AttributeType::ID_REFERENCES,
        'aria-flowto' => AttributeType::ID_REFERENCES,
        'aria-labelledby' => AttributeType::ID_REFERENCES,
        'aria-owns' => AttributeType::ID_REFERENCES,
        'class' => AttributeType::CLASSES,
        'dir' => ['auto', 'ltr', 'rtl'],
        'hidden' => AttributeType::BOOLEAN,
        'id' => AttributeType::ID,
        'lang' => AttributeType::LANGUAGE,
        'role' => AttributeType::TOKENS,
        'style' => AttributeType::STYLE,
        'title' => AttributeType::TEXT,
        'translate' => ['no', 'yes'],
    ];
    /**
     * Attributes of an `iframe`, which {@see Policy::withIframes()} adds.
     */
    public const array IFRAME_ATTRIBUTES = [
        ...self::DIMENSIONS,
        'allowfullscreen' => AttributeType::BOOLEAN,
        'loading' => [
            'eager',
            'lazy',
        ],
        'referrerpolicy' => [
            'no-referrer',
            'no-referrer-when-downgrade',
            'origin',
            'origin-when-cross-origin',
            'same-origin',
            'strict-origin',
            'strict-origin-when-cross-origin',
            'unsafe-url',
        ],
        'sandbox' => AttributeType::TOKENS,
        'src' => AttributeType::RESOURCE,
    ];
    /**
     * Only types that each attribute with a security-relevant value can be allowed with.
     */
    public const array REQUIRED_TYPES = [
        'action' => [AttributeType::NAVIGATION],
        'anchor' => [AttributeType::ID_REFERENCES],
        'archive' => [AttributeType::RESOURCE],
        'aria-actions' => [AttributeType::ID_REFERENCES],
        'aria-activedescendant' => [AttributeType::ID_REFERENCES],
        'aria-controls' => [AttributeType::ID_REFERENCES],
        'aria-describedby' => [AttributeType::ID_REFERENCES],
        'aria-details' => [AttributeType::ID_REFERENCES],
        'aria-errormessage' => [AttributeType::ID_REFERENCES],
        'aria-flowto' => [AttributeType::ID_REFERENCES],
        'aria-labelledby' => [AttributeType::ID_REFERENCES],
        'aria-owns' => [AttributeType::ID_REFERENCES],
        'background' => [AttributeType::RESOURCE],
        'cite' => [AttributeType::NAVIGATION],
        'class' => [AttributeType::CLASSES],
        'classid' => [AttributeType::RESOURCE],
        'codebase' => [AttributeType::RESOURCE],
        'contextmenu' => [AttributeType::ID_REFERENCES],
        'data' => [AttributeType::RESOURCE],
        'dynsrc' => [AttributeType::RESOURCE],
        'for' => [AttributeType::ID_REFERENCES],
        'form' => [AttributeType::ID_REFERENCES],
        'formaction' => [AttributeType::NAVIGATION],
        'headers' => [AttributeType::ID_REFERENCES],
        'href' => [AttributeType::NAVIGATION],
        'icon' => [AttributeType::RESOURCE],
        'id' => [AttributeType::ID],
        'imagesrcset' => [AttributeType::SOURCE_SET],
        'itemid' => [AttributeType::NAVIGATION],
        'itemref' => [AttributeType::ID_REFERENCES],
        'list' => [AttributeType::ID_REFERENCES],
        'longdesc' => [AttributeType::NAVIGATION],
        'lowsrc' => [AttributeType::RESOURCE],
        'manifest' => [AttributeType::RESOURCE],
        'name' => [AttributeType::CONTROL_NAME, AttributeType::ID],
        'ping' => [AttributeType::NAVIGATION],
        'poster' => [AttributeType::RESOURCE],
        'profile' => [AttributeType::NAVIGATION],
        'rel' => [AttributeType::LINK_TYPES],
        'src' => [AttributeType::RESOURCE],
        'srcset' => [AttributeType::SOURCE_SET],
        'usemap' => [AttributeType::MAP_REFERENCE],
    ];
    /**
     * Attributes of a `style` element, which {@see Policy::withStyleBlocks()} adds.
     */
    public const array STYLE_ATTRIBUTES = ['media' => AttributeType::MEDIA];
    /**
     * Attributes of a table cell.
     */
    private const array CELL = [
        ...self::DIMENSIONS,
        'colspan' => AttributeType::SPAN,
        'headers' => AttributeType::ID_REFERENCES,
        'rowspan' => AttributeType::ROW_SPAN,
    ];
    /**
     * Attributes of a table column.
     */
    private const array COLUMN = [
        'span' => AttributeType::SPAN,
        'width' => AttributeType::LENGTH,
    ];
    /**
     * Attributes that every form control accepts.
     */
    private const array CONTROL = [
        'disabled' => AttributeType::BOOLEAN,
        'name' => AttributeType::CONTROL_NAME,
    ];
    /**
     * Rendered size.
     */
    private const array DIMENSIONS = [
        'height' => AttributeType::LENGTH,
        'width' => AttributeType::LENGTH,
    ];
    /**
     * Attributes of an edit.
     */
    private const array EDIT = [
        'cite' => AttributeType::NAVIGATION,
        'datetime' => AttributeType::DATE_TIME,
    ];
    /**
     * Attributes of a gauge.
     */
    private const array GAUGE = [
        'max' => AttributeType::NUMBER,
        'value' => AttributeType::NUMBER,
    ];
    /**
     * Attributes of a media player. `autoplay` is left out on purpose.
     */
    private const array MEDIA = [
        'controls' => AttributeType::BOOLEAN,
        'loop' => AttributeType::BOOLEAN,
        'muted' => AttributeType::BOOLEAN,
        'preload' => [
            'auto',
            'metadata',
            'none',
        ],
        'src' => AttributeType::RESOURCE,
    ];
    /**
     * Attributes of a form control that takes text.
     */
    private const array TEXT_CONTROL = [
        ...self::CONTROL,
        'autocomplete' => [
            'off',
            'on',
        ],
        'maxlength' => AttributeType::NON_NEGATIVE_INTEGER,
        'minlength' => AttributeType::NON_NEGATIVE_INTEGER,
        'placeholder' => AttributeType::TEXT,
        'readonly' => AttributeType::BOOLEAN,
        'required' => AttributeType::BOOLEAN,
    ];
}
