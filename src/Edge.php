<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

/**
 * Represents what the end of an element means for the words around it.
 */
enum Edge
{
    /**
     * The words around the end can belong together.
     */
    case INLINE;

    /**
     * The end tag stays, and starts a new line.
     */
    case LINE;

    /**
     * The end tag started a new line but is removed, so only a space can keep the words apart.
     */
    case SPACE;
}
