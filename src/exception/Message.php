<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\exception;

use function sprintf;

/**
 * Defines exception message templates.
 *
 * Use {@see Message::getMessage()} to format the template with `sprintf()` arguments.
 */
enum Message: string
{
    /**
     * Error when an allowed host has non-ASCII characters, which could never match.
     */
    case ALLOWED_HOST_NOT_PUNYCODE = "Allowed host '%s' must be written in punycode.";

    /**
     * Error when an attribute can never be allowed.
     */
    case ATTRIBUTE_NOT_ALLOWABLE = "Attribute '%s' cannot be allowed.";

    /**
     * Error when an attribute is given a value type other than the one it requires.
     */
    case ATTRIBUTE_TYPE_NOT_ALLOWABLE = "Attribute '%s' cannot be allowed with this value type.";

    /**
     * Error when the base URL is not an absolute `http` or `https` URL.
     */
    case BASE_URL_INVALID = "Base URL must be an absolute 'http' or 'https' URL, '%s' given.";

    /**
     * Error when a class name pattern is not valid.
     */
    case CLASS_NAME_INVALID = "Invalid class name '%s'.";

    /**
     * Error when a CSS property can never be accepted.
     */
    case CSS_PROPERTY_NOT_ACCEPTABLE = "The CSS property '%s' cannot be accepted.";

    /**
     * Error when a `data-*` attribute name is not valid.
     */
    case DATA_ATTRIBUTE_NAME_INVALID = "Invalid data attribute name '%s'.";

    /**
     * Error when an element can never be allowed by name.
     */
    case ELEMENT_NOT_ALLOWABLE = "Element '%s' cannot be allowed by name.";

    /**
     * Error when attributes are configured for an element that is not allowed.
     */
    case ELEMENT_NOT_ALLOWED = "Element '%s' is not allowed, so it has no attributes.";

    /**
     * Error when frames are enabled without a host.
     */
    case FRAME_HOST_REQUIRED = 'At least one frame host is required.';

    /**
     * Error when a host is not valid.
     */
    case HOST_INVALID = "Invalid host '%s'.";

    /**
     * Error when an ID prefix is not valid.
     */
    case ID_PREFIX_INVALID = "Invalid ID prefix '%s'.";

    /**
     * Error when a link target is not one of the accepted keywords.
     */
    case LINK_TARGET_INVALID = "Invalid link target '%s'.";

    /**
     * Error when a link type is not valid.
     */
    case LINK_TYPE_INVALID = "Invalid link type '%s'.";

    /**
     * Error when the markup nests elements beyond what the cost estimate follows.
     */
    case MARKUP_NESTED_TOO_DEEPLY = 'The markup is nested too deeply.';

    /**
     * Error when the maximum depth is lower than `1`.
     */
    case MAX_DEPTH_INVALID = "Maximum depth must be at least '1', '%d' given.";

    /**
     * Error when the maximum markup length is lower than `1`.
     */
    case MAX_LENGTH_INVALID = "Maximum length must be at least '1', '%d' given.";

    /**
     * Error when the maximum URL length is lower than `1`.
     */
    case MAX_URL_LENGTH_INVALID = "Maximum URL length must be at least '1', '%d' given.";

    /**
     * Error when a regular expression fails on its subject.
     */
    case REGULAR_EXPRESSION_FAILED = 'Regular expression failed: %s';

    /**
     * Error when a style sheet scope is not a single class or ID selector.
     */
    case STYLE_SCOPE_INVALID = "The scope '%s' is not a single class or ID selector.";

    /**
     * Error when a fragment is purified with style blocks enabled and no scope.
     */
    case STYLE_SCOPE_REQUIRED = 'Style blocks need a scope, unless the input is a whole document.';

    /**
     * Error when attributes are configured for SVG icons, whose attributes the sanitizer selects.
     */
    case SVG_ATTRIBUTES_NOT_CONFIGURABLE = 'The attributes of SVG icons cannot be configured.';

    /**
     * Error when the end of a start tag cannot be found within the scanned markup.
     */
    case TAG_END_OUT_OF_REACH = "The end of a '%s' tag is out of reach.";

    /**
     * Error when a URL scheme can never be allowed.
     */
    case URL_SCHEME_FORBIDDEN = "URL scheme '%s' can never be allowed.";

    /**
     * Error when a URL scheme is not valid.
     */
    case URL_SCHEME_INVALID = "Invalid URL scheme '%s'.";

    /**
     * Returns the formatted message string for the error case.
     *
     * @param int|string ...$argument Values to insert into the message template.
     *
     * @return string Formatted error message with interpolated arguments.
     */
    public function getMessage(int|string ...$argument): string
    {
        return sprintf($this->value, ...$argument);
    }
}
