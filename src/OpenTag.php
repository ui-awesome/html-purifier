<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier;

/**
 * Holds a start tag whose end tag {@see TagBalance} has not found yet.
 */
final class OpenTag
{
    /**
     * Text and tags after the start tag, with {@see MarkupOutline::MARK} in the place of the elements that were closed.
     */
    public string $content = '';
    /**
     * Whether the element holds something that a parser could read in another way than as its content.
     */
    public bool $isBroken = false;

    /**
     * @param string $name Lowercase element name.
     * @param string $tag Start tag.
     * @param int $interruptions Number of tags before this one that made the parser open formatting elements again.
     */
    public function __construct(
        public readonly string $name,
        public readonly string $tag,
        public readonly int $interruptions,
    ) {}
}
