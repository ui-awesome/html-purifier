<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use Dom\Element;

use function in_array;

/**
 * Holds an open element of the output while {@see Rebuilder} adds its content.
 */
final class OutputLevel
{
    /**
     * Elements that show whitespace as it is. The HTML parser ignores a line feed right after their start tag.
     */
    public const array PREFORMATTED = [
        'listing',
        'pre',
        'textarea',
    ];

    /**
     * Elements that hide the elements around them from a tag, so that an element can hold another one of its kind.
     */
    private const array BARRIERS = [
        'applet',
        'caption',
        'marquee',
        'object',
        'td',
        'th',
    ];

    /**
     * Number of elements around the content of the level, without the ones that have ended.
     */
    public private(set) int $depth;
    /**
     * Whether whitespace is shown as it is.
     */
    public readonly bool $isPreformatted;
    /**
     * Whether the element was ended before all of its content was added, so the rest goes to the element around it.
     */
    private bool $isEnded = false;
    /**
     * Closest element around this one that has not ended, or `null` for the outermost one.
     */
    private self|null $parent;

    /**
     * Opens a level for the content of an element, inside the closest level that has not ended.
     *
     * @param Element $element Element of the output.
     * @param string $name Lowercase element name.
     * @param OutputLevel|null $parent Element around it, or `null` for the outermost one.
     */
    public function __construct(
        private readonly Element $element,
        private readonly string $name,
        self|null $parent = null,
    ) {
        $this->parent = $parent?->current();
        $this->depth = $this->parent === null ? 0 : $this->parent->depth + 1;
        $this->isPreformatted = $this->parent?->isPreformatted === true || in_array($name, self::PREFORMATTED, true);
    }

    /**
     * Returns the level that takes the next content: this one, or the closest one around it that has not ended.
     */
    public function current(): self
    {
        $level = $this;

        while ($level->isEnded && $level->parent !== null) {
            $level = $level->parent;
        }

        return $level;
    }

    /**
     * Returns the element that takes the next content.
     */
    public function element(): Element
    {
        return $this->current()->element;
    }

    /**
     * Ends the closest element with a name, as the HTML parser does before it opens another one.
     *
     * The element keeps the content added so far, up to the element that leads to this level, which moves behind it.
     *
     * @param string $name Lowercase element name.
     */
    public function end(string $name): void
    {
        $ended = $this->closest($name);

        $inner = null;

        if ($ended === null) {
            return;
        }

        for ($level = $this->current(); $level !== null && $level !== $ended; $level = $level->parent) {
            // The element around it is gone.
            --$level->depth;

            $inner = $level;
        }

        if ($inner !== null) {
            $ended->element->after($inner->element);

            $inner->parent = $ended->parent;
        }

        $ended->isEnded = true;
    }

    /**
     * Returns whether {@see end()} would end an element.
     *
     * @param string $name Lowercase element name.
     *
     * @return bool `true` if an element with the name is open and not hidden, `false` otherwise.
     */
    public function holds(string $name): bool
    {
        return $this->closest($name) !== null;
    }

    /**
     * Returns whether the level is inside an element.
     *
     * @param string $name Lowercase element name.
     *
     * @return bool `true` if an element with the name is open at any distance, `false` otherwise.
     */
    public function isInside(string $name): bool
    {
        return $this->name === $name || $this->parent?->isInside($name) === true;
    }

    /**
     * Returns the closest level with a name that no other element hides from a tag.
     */
    private function closest(string $name): self|null
    {
        for ($level = $this->current(); $level !== null; $level = $level->parent) {
            if ($level->name === $name) {
                return $level;
            }

            if (in_array($level->name, self::BARRIERS, true)) {
                return null;
            }
        }

        return null;
    }
}
