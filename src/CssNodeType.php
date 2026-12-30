<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

/**
 * Represents the kinds of component values that {@see CssParser} produces.
 */
enum CssNodeType
{
    /**
     * At-keyword, such as `@media`; the value is the lowercase name without the `@`.
     */
    case AT_KEYWORD;

    /**
     * Balanced block; the value is its opening character and the children are its content.
     */
    case BLOCK;

    /**
     * Any other single character, including a closing character without an opening one.
     */
    case DELIMITER;

    /**
     * Function; the value is the lowercase name and the children are its arguments.
     */
    case FUNCTION;

    /**
     * Hash whose name is not an identifier, such as `#012`; the value is the name without the `#`.
     */
    case HASH;

    /**
     * Hash whose name is an identifier, such as `#top` or `#fff`; the value is the name without the `#`.
     */
    case ID;

    /**
     * Identifier; the value is the decoded name in its original letter case.
     */
    case IDENTIFIER;

    /**
     * Malformed or unterminated construct, which no grammar accepts.
     */
    case INVALID;

    /**
     * Number, percentage or dimension; the value is the number as written and the unit is lowercase, `%` or empty.
     */
    case NUMBER;

    /**
     * Quoted string; the value is the decoded text.
     */
    case STRING;

    /**
     * `url()` in its quoted or unquoted form; the value is the decoded URL.
     */
    case URL;

    /**
     * Run of whitespace.
     */
    case WHITESPACE;

    /**
     * `<!--` or `-->`, which a style sheet ignores between its top-level rules.
     */
    case WRAPPER;
}
