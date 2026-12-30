<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

/**
 * Holds a start tag whose end tag {@see TagBalance} has not found yet.
 */
final class OpenTag
{
    /**
     * Whether the element holds something that a parser could read in another way than as its content.
     */
    public bool $isBroken = false;
    /**
     * Length of the content in bytes, with one byte for each element that was closed.
     */
    public int $length = 0;
    /**
     * Memory for a copy of the largest link around the element, in bytes.
     */
    public int $linkBytes = 0;
    /**
     * Number of tags in the content, with one for each element that was closed.
     */
    public int $tags = 0;
    /**
     * Length of the text that could become one node, with the tags in it, in bytes.
     */
    public int $textLength = 0;
    /**
     * Number of tags in the text that could become one node.
     */
    public int $textTags = 0;

    /**
     * Records a start tag at the place where it opens an element.
     *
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
