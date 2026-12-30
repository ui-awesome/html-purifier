<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use Dom\{Element, HTMLDocument, XMLDocument};
use uiawesome\svg\sanitizer\Sanitizer;

use function array_pop;
use function count;
use function strlen;

/**
 * Turns inline SVG icons of untrusted markup into safe ones with the `ui-awesome/svg-sanitizer` package.
 *
 * An icon is written as XML, and the markup that the sanitizer returns for it is parsed as a new document, so nothing
 * of the untrusted tree is moved. One instance is used for all passes over the same markup and sanitizes equal icons
 * once.
 */
final class SvgIcons
{
    /**
     * Maximum number of bytes that a byte of HTML takes up in XML, such as a line feed in an attribute.
     */
    private const int BYTES_IN_XML = 5;
    /**
     * Maximum number of nested elements in an icon.
     *
     * PHP writes XML recursively and fails on deeply nested elements. The sanitizer accepts fewer than this number.
     */
    private const int MAX_DEPTH = 64;

    /**
     * Number of bytes that the safe icons have more than their sources.
     */
    private int $growth = 0;
    /**
     * Safe icons by their source, both as XML. A rejected icon is empty.
     *
     * @phpstan-var array<string, string>
     */
    private array $icons = [];
    /**
     * Sanitizer of the `ui-awesome/svg-sanitizer` package, which decides what an icon keeps.
     */
    private readonly Sanitizer $sanitizer;

    /**
     * Prepares to sanitize all icons of the same markup, whose maximum length limits their growth.
     *
     * @param int $maxLength Maximum length of the markup, in bytes.
     */
    public function __construct(private readonly int $maxLength)
    {
        $this->sanitizer = new Sanitizer();
    }

    /**
     * Returns the safe form of an icon.
     *
     * @param Element $source Untrusted `svg` element of an HTML document.
     *
     * @return Element|null Root element of a new document, without the namespace declaration that HTML does not need,
     * or `null` if the icon is rejected.
     */
    public function sanitize(Element $source): Element|null
    {
        $document = $source->ownerDocument;

        // Class rules can make an icon longer than its source. Beyond this growth, the output is longer than the maximum in
        // any case, so the purifier returns the source as text and needs no more icons.
        if (
            $this->growth > self::BYTES_IN_XML * $this->maxLength
            || !$document instanceof HTMLDocument
            || !self::canBeWritten($source)
        ) {
            return null;
        }

        $xml = $document->saveXml($source);

        $icon = $xml === false ? '' : $this->icon($xml);

        $root = $icon === '' ? null : XMLDocument::createFromString($icon, LIBXML_NONET)->documentElement;

        $root?->removeAttribute('xmlns');

        return $root;
    }

    /**
     * Returns whether PHP can write an element as XML, whatever its content is.
     *
     * The content of a `template` cannot be reached from here, but PHP would write it as well.
     */
    private static function canBeWritten(Element $source): bool
    {
        // Holds the next element of each level below the icon.
        $stack = [$source->firstElementChild];

        while ($stack !== []) {
            $element = array_pop($stack);

            if ($element === null) {
                continue;
            }

            if ($element->localName === 'template' || count($stack) === self::MAX_DEPTH) {
                return false;
            }

            $stack[] = $element->nextElementSibling;
            $stack[] = $element->firstElementChild;
        }

        return true;
    }

    /**
     * Returns the safe form of an icon as XML, or an empty string if the sanitizer rejects it.
     */
    private function icon(string $xml): string
    {
        $icon = $this->icons[$xml] ?? null;

        if ($icon === null) {
            $icon = $this->sanitizer->sanitize($xml);

            if ($icon === false) {
                $icon = '';
            }

            $this->icons[$xml] = $icon;
            // The next pass reads what this one writes.
            $this->icons[$icon] = $icon;
        }

        $this->growth += strlen($icon) - strlen($xml);

        return $icon;
    }
}
