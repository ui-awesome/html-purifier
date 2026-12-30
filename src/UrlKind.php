<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

/**
 * Represents what a URL is used for, which decides the schemes it may use.
 */
enum UrlKind
{
    /**
     * Destination the user navigates to, such as `href`, `cite`, `action` and `formaction`.
     */
    case NAVIGATION;

    /**
     * Resource the page loads, such as `src`, `poster`, `srcset` and `url()` in CSS.
     */
    case RESOURCE;
}
