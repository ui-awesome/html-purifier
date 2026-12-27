<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier;

use Dom\Element;

use function in_array;

/**
 * Holds an open element of the output while {@see Rebuilder} adds its content.
 */
final class OutputLevel
{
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
     * Elements that show whitespace as it is.
     */
    private const array PREFORMATTED = [
        'listing',
        'pre',
        'textarea',
    ];

    /**
     * Number of elements around the content of the level.
     */
    public readonly int $depth;
    /**
     * Whether whitespace is shown as it is.
     */
    public readonly bool $isPreformatted;
    /**
     * Whether the element was ended before all of its content was added, so the rest goes to the element around it.
     */
    private bool $isEnded = false;

    /**
     * @param Element $element Element of the output.
     * @param string $name Lowercase element name.
     * @param OutputLevel|null $parent Element around it, or `null` for the outermost one.
     */
    public function __construct(
        private readonly Element $element,
        private readonly string $name,
        private readonly self|null $parent = null,
    ) {
        $this->depth = $parent === null ? 0 : $parent->depth + 1;
        $this->isPreformatted = $parent?->isPreformatted === true || in_array($name, self::PREFORMATTED, true);
    }

    /**
     * Returns the element that takes the next content.
     */
    public function element(): Element
    {
        return $this->isEnded && $this->parent !== null
            ? $this->parent->element()
            : $this->element;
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
        $inner = null;

        for ($level = $this; $level !== null; $level = $level->parent) {
            if ($level->isEnded) {
                continue;
            }

            if ($level->name === $name) {
                if ($inner !== null) {
                    $level->element->after($inner->element);
                }

                $level->isEnded = true;

                return;
            }

            if (in_array($level->name, self::BARRIERS, true)) {
                return;
            }

            $inner = $level;
        }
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
}
