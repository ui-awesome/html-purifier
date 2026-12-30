<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

/**
 * Represents the grammar that the value of an allowed attribute must match.
 *
 * Pass a case to {@see Policy::withAttributes()} to allow an attribute. A value that does not match its type removes
 * the attribute. An attribute that takes one of a fixed set of keywords uses a list of strings instead of a case.
 */
enum AttributeType
{
    /**
     * Presence alone carries the meaning, so any value is written as an empty string.
     */
    case BOOLEAN;

    /**
     * Space-separated class names, limited to the ones of {@see Policy::withClasses()}.
     */
    case CLASSES;

    /**
     * Name of a form control, except the names of the members of a form, which it would hide from scripts. Only form
     * controls accept it.
     */
    case CONTROL_NAME;

    /**
     * Numbers separated by commas or spaces, written with commas.
     */
    case COORDINATES;

    /**
     * Characters of the HTML date, time and duration formats.
     */
    case DATE_TIME;

    /**
     * Element ID, with the prefix of {@see Policy::withIds()}; removed while IDs are off.
     */
    case ID;

    /**
     * Space-separated element IDs, with the prefix of {@see Policy::withIds()}; removed while IDs are off.
     */
    case ID_REFERENCES;

    /**
     * Signed 32-bit integer.
     */
    case INTEGER;

    /**
     * Language tag such as `pt-BR`, or an empty string for an unknown language.
     */
    case LANGUAGE;

    /**
     * Pixels from `0` to `65535`, or a percentage from `0%` to `100%`, with or without a fraction. A `px` suffix is
     * accepted and dropped.
     */
    case LENGTH;

    /**
     * Link types of a `rel` attribute, limited to the ones that are safe on an untrusted link.
     */
    case LINK_TYPES;

    /**
     * Reference to an image map by name, with the prefix of {@see Policy::withIds()}; removed while IDs are off.
     */
    case MAP_REFERENCE;

    /**
     * Characters of media queries and of the `sizes` attribute.
     */
    case MEDIA;

    /**
     * URL that the user can go to, checked by {@see Url} as {@see UrlKind::NAVIGATION}.
     */
    case NAVIGATION;

    /**
     * Integer from `0` to `2147483647`.
     */
    case NON_NEGATIVE_INTEGER;

    /**
     * Floating-point number.
     */
    case NUMBER;

    /**
     * URL that the page loads, checked by {@see Url} as {@see UrlKind::RESOURCE}.
     */
    case RESOURCE;

    /**
     * Number of rows that a table cell spans, from `0` to `65534`.
     */
    case ROW_SPAN;

    /**
     * Image candidates of a `srcset` attribute, each checked by {@see Url} as {@see UrlKind::RESOURCE}.
     */
    case SOURCE_SET;

    /**
     * Number of columns that a table cell or column spans, from `1` to `1000`.
     */
    case SPAN;

    /**
     * CSS declarations, sanitized by {@see Css::declarations()}. Reserved for the built-in `style` attribute.
     */
    case STYLE;

    /**
     * Any text.
     */
    case TEXT;

    /**
     * Space-separated tokens, written as given with single spaces.
     */
    case TOKENS;
}
