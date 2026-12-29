<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier;

use Dom\{Element, HTMLDocument, Text};

use function array_flip;
use function array_intersect_key;
use function array_pop;
use function in_array;
use function preg_replace_callback;
use function str_starts_with;
use function strspn;
use function strtr;

/**
 * Parses untrusted markup and writes the elements, attributes and text that a {@see Policy} allows.
 *
 * Nothing of the parsed tree is moved to the output: each allowed element is created in a new document. One instance is
 * used for all passes over the same markup.
 */
final class Rebuilder
{
    /**
     * HTML namespace URI. Elements of any other namespace are dropped, except for SVG icons.
     */
    private const string HTML_NAMESPACE = 'http://www.w3.org/1999/xhtml';
    /**
     * Elements that the start tag of another one with the same name ends.
     */
    private const array NOT_NESTED = ['a', 'nobr'];
    /**
     * Inline elements that show something without holding text.
     */
    private const array REPLACED = ['audio', 'iframe', 'img', 'input', 'video'];
    /**
     * SVG namespace URI. Its elements are only kept as icons.
     */
    private const string SVG_NAMESPACE = 'http://www.w3.org/2000/svg';
    /**
     * Elements that the HTML parser ignores outside a table.
     */
    private const array TABLE_PARTS = [
        'caption',
        'col',
        'colgroup',
        'tbody',
        'td',
        'tfoot',
        'th',
        'thead',
        'tr',
    ];
    /**
     * Characters that HTML shows as a space.
     */
    private const string WHITESPACE = " \t\n\f\r";

    private readonly AttributeFilter $attributeFilter;
    /**
     * Elements that start on a new line, as keys.
     *
     * @phpstan-var array<string, int>
     */
    private readonly array $blocks;
    /**
     * Sanitizer of SVG icons, or `null` before the first one.
     */
    private SvgIcons|null $icons = null;
    /**
     * IDs used so far in a pass, keyed by themselves.
     *
     * @phpstan-var array<string, string>
     */
    private array $ids = [];
    /**
     * Whether the last thing in the output keeps the next word apart from it.
     */
    private bool $isSeparated = true;
    /**
     * Whether an element that started on a new line was removed since the last word.
     */
    private bool $needsSeparator = false;
    /**
     * Text to add to the output before the next tag.
     */
    private string $text = '';

    /**
     * @param Policy $policy Elements, attributes and values to keep.
     */
    public function __construct(private readonly Policy $policy)
    {
        static $blocks = array_flip(Vocabulary::BLOCKS);

        $this->attributeFilter = new AttributeFilter($policy);

        $this->blocks = $blocks;
    }

    /**
     * Parses a whole document and writes its safe form.
     *
     * @param string $html Untrusted document.
     *
     * @return string Document with the allowed content.
     */
    public function document(string $html): string
    {
        $this->reset();

        $source = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
        $document = HTMLDocument::createEmpty();

        $root = self::create($document, $document, 'html', $this->rootAttributes($source));
        $head = self::create($document, $root, 'head');

        self::create($document, $head, 'meta', ['charset' => 'utf-8']);

        if ($source->title !== '') {
            self::create($document, $head, 'title')->append($source->title);
        }

        if ($this->policy->allowsElement('style')) {
            foreach ($source->querySelectorAll('head > style') as $style) {
                $this->addStyleSheet($style, $document, $head);
            }
        }

        if ($source->body !== null) {
            $attributes = $this->attributeFilter->filter($source->body, 'body', $this->ids);

            $this->addContent($source->body, $document, self::create($document, $root, 'body', $attributes));
        }

        return '<!DOCTYPE html>' . self::escapeAttributes($document->saveHtml());
    }

    /**
     * Parses a fragment and writes its safe form.
     *
     * @param string $html Untrusted markup, as it would appear inside `<body>`.
     *
     * @return string Markup with the allowed content.
     */
    public function fragment(string $html): string
    {
        $this->reset();

        $source = self::createBody(HTMLDocument::createEmpty());

        $source->innerHTML = $html;

        $document = HTMLDocument::createEmpty();

        $body = self::createBody($document);

        $this->addContent($source, $document, $body);

        return self::escapeAttributes($body->innerHTML);
    }

    /**
     * Adds the allowed content of an untrusted element to an element of the output.
     *
     * Walks the tree with an explicit stack, because untrusted markup can nest elements without limit.
     */
    private function addContent(Element $source, HTMLDocument $document, Element $target): void
    {
        $stack = [];

        $node = $source->firstChild;
        $level = new OutputLevel($target, 'body');
        $edge = Edge::INLINE;

        while (true) {
            if ($node === null) {
                $this->addText($level);
                $this->separate($edge);

                if ($stack === []) {
                    return;
                }

                [$node, $level, $edge] = array_pop($stack);

                continue;
            }

            $inner = null;

            if ($node instanceof Text) {
                $this->read($node->data);
            } elseif ($node instanceof Element && $node->namespaceURI === self::HTML_NAMESPACE) {
                $inner = $this->addElement($node, $document, $level);
            } elseif (
                $node instanceof Element
                && $this->policy->allowsElement('svg')
                && $node->namespaceURI === self::SVG_NAMESPACE
            ) {
                $this->addIcon($node, $document, $level->current());
            }

            if ($inner === null) {
                $node = $node->nextSibling;

                continue;
            }

            $stack[] = [$node->nextSibling, $level, $edge];

            $node = $node->firstChild;
            [$level, $edge] = $inner;
        }
    }

    /**
     * Adds an element without its content, or prepares to add its content without the element.
     *
     * @return array|null Where the content of the element goes and what follows it, or `null` if there is none.
     *
     * @phpstan-return array{OutputLevel, Edge}|null
     */
    private function addElement(Element $source, HTMLDocument $document, OutputLevel $level): array|null
    {
        $level = $level->current();

        $name = $source->localName;

        $isBlock = isset($this->blocks[$name]);

        if ($this->isUnwrapped($name, $level)) {
            if (in_array($name, Vocabulary::DROPPED, true)) {
                return null;
            }

            $edge = $isBlock && !$level->isPreformatted ? Edge::SPACE : Edge::INLINE;

            $this->separate($edge);

            return [$level, $edge];
        }

        $endsAnother = in_array($name, self::NOT_NESTED, true) && $level->holds($name);

        // An element that ends another one takes its place.
        if ($level->depth === $this->policy->maxDepth && !$endsAnother) {
            return null;
        }

        if ($name === 'style') {
            $this->addText($level);
            $this->addStyleSheet($source, $document, $level->element());

            return null;
        }

        $attributes = $this->attributeFilter->filter($source, $name, $this->ids);

        if ($name === 'iframe' && !isset($attributes['src'])) {
            // The frame is not written, so another element can have its ID.
            unset($this->ids[$attributes['id'] ?? '']);

            return null;
        }

        $edge = $isBlock ? Edge::LINE : Edge::INLINE;

        $this->separate($edge);
        $this->read('');
        $this->addText($level);

        if ($endsAnother) {
            $level->end($name);
        }

        $element = self::create($document, $level->element(), $name, $attributes);

        if (in_array($name, self::REPLACED, true)) {
            $this->isSeparated = false;
        }

        return $name === 'iframe' ? null : [new OutputLevel($element, $name, $level), $edge];
    }

    /**
     * Adds an SVG icon, unless its sanitizer rejects it.
     */
    private function addIcon(Element $source, HTMLDocument $document, OutputLevel $level): void
    {
        if ($level->depth === $this->policy->maxDepth) {
            return;
        }

        $this->icons ??= new SvgIcons($this->policy->maxLength);

        $icon = $this->icons->sanitize($source);

        if ($icon !== null) {
            $this->read('');
            $this->addText($level);

            $level->element()->append($document->importNode($icon, true));

            $this->isSeparated = false;
        }
    }

    /**
     * Adds a style sheet, unless nothing of it is allowed.
     */
    private function addStyleSheet(Element $source, HTMLDocument $document, Element $parent): void
    {
        $css = $this->policy->css?->stylesheet($source->innerHTML, $this->policy->styleScope) ?? '';

        if ($css !== '') {
            $attributes = $this->attributeFilter->filter($source, 'style', $this->ids);

            self::create($document, $parent, 'style', $attributes)->append($css);
        }
    }

    /**
     * Adds the text read so far, repeating a first line feed that the HTML parser would ignore.
     */
    private function addText(OutputLevel $level): void
    {
        if ($this->text === '') {
            return;
        }

        $element = $level->element();
        $isIgnored = str_starts_with($this->text, "\n")
            && $element->firstChild === null
            && in_array($element->localName, ['listing', 'pre', 'textarea'], true);

        $element->append($isIgnored ? "\n{$this->text}" : $this->text);

        $this->text = '';
    }

    /**
     * Creates an element at the end of its parent.
     *
     * @phpstan-param array<string, string> $attributes
     */
    private static function create(
        HTMLDocument $document,
        Element|HTMLDocument $parent,
        string $name,
        array $attributes = [],
    ): Element {
        $element = $document->createElement($name);

        foreach ($attributes as $attribute => $value) {
            $element->setAttribute($attribute, $value);
        }

        $parent->append($element);

        return $element;
    }

    /**
     * Creates the body of an empty document.
     *
     * The body is attached to the document because PHP frees a detached tree recursively, which overflows the stack
     * when the markup is deeply nested.
     */
    private static function createBody(HTMLDocument $document): Element
    {
        return self::create($document, $document, 'body');
    }

    /**
     * Escapes the angle brackets in attribute values, which the HTML serializer of PHP writes as they are.
     *
     * A browser does not need it, but code that searches the markup for tags can mistake such a value for one.
     *
     * @see https://html.spec.whatwg.org/multipage/parsing.html#escapingString
     */
    private static function escapeAttributes(string $html): string
    {
        return preg_replace_callback(
            '~(?<=<)[a-z][^ >]*+(?: [^ =]++="[^"]*+")++~',
            static fn(array $matches): string => strtr($matches[0], ['<' => '&lt;', '>' => '&gt;']),
            $html,
        ) ?? $html;
    }

    /**
     * Returns whether an element is written without its tags.
     *
     * An allowed element is, too, where the HTML parser would ignore its start tag.
     */
    private function isUnwrapped(string $name, OutputLevel $level): bool
    {
        return !$this->policy->allowsElement($name)
            || ($name === 'form' && $level->isInside('form'))
            || (in_array($name, self::TABLE_PARTS, true) && !$this->policy->allowsElement('table'));
    }

    /**
     * Reads text, or an inline element if the text is empty, and keeps it apart from the word before it if necessary.
     */
    private function read(string $text): void
    {
        if ($this->needsSeparator && !$this->isSeparated && strspn($text, self::WHITESPACE) === 0) {
            $this->text .= ' ';
            $this->isSeparated = true;
        }

        $this->needsSeparator = false;

        if ($text !== '') {
            $this->text .= $text;
            $this->isSeparated = strspn($text, self::WHITESPACE, -1) === 1;
        }
    }

    /**
     * Forgets the state of the last pass.
     */
    private function reset(): void
    {
        $this->ids = [];
        $this->isSeparated = true;
    }

    /**
     * Returns the language and direction of a document.
     *
     * @phpstan-return array<string, string>
     */
    private function rootAttributes(HTMLDocument $source): array
    {
        $ids = [];

        return $source->documentElement === null
            ? []
            : array_intersect_key(
                $this->attributeFilter->filter($source->documentElement, 'html', $ids),
                array_flip(['dir', 'lang']),
            );
    }

    /**
     * Passes the start or the end of an element.
     */
    private function separate(Edge $edge): void
    {
        $this->isSeparated = $this->isSeparated || $edge === Edge::LINE;
        $this->needsSeparator = ($this->needsSeparator || $edge === Edge::SPACE) && $edge !== Edge::LINE;
    }
}
