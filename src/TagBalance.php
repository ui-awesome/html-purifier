<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier;

use RuntimeException;
use uiawesome\htmlpurifier\exception\Message;

use function array_flip;
use function array_pop;
use function count;
use function end;
use function explode;
use function in_array;
use function intdiv;
use function max;
use function str_starts_with;
use function strlen;
use function strtolower;
use function trim;

/**
 * Matches the start and end tags of a {@see MarkupOutline}, and measures what they can make a parser copy.
 *
 * A matched element is no longer open, so it adds nothing to the work for the tags after it. The parser can have ended
 * it before its end tag, because a start tag inside of it can end an element around it. So each formatting element is
 * assumed to be opened again as often as its content allows, and each end tag to be ignored. Every tag without a match
 * is assumed to have the worst effect that the parsing algorithm gives it. Outside the exact part of the outline, a tag
 * can be hidden from the parser by a comment or a quote, so only elements that hold nothing but matched elements and
 * text are matched.
 *
 * @see https://html.spec.whatwg.org/multipage/parsing.html#tree-construction
 */
final class TagBalance
{
    /**
     * Memory of an attribute that the parser copies, in bytes.
     */
    private const int ATTRIBUTE_BYTES = 450;
    /**
     * Level from which the part of a table holds content.
     */
    private const int CELL_LEVEL = 3;
    /**
     * Memory of a character of a tag that the parser copies, in bytes.
     */
    private const int CHARACTER_BYTES = 5;
    /**
     * Memory of an element that the parser copies, in bytes.
     */
    private const int ELEMENT_BYTES = 350;
    /**
     * Additional memory of a character that is longer in the output than in the tag, in bytes.
     */
    private const int ESCAPE_BYTES = 11;
    /**
     * Elements that the parser opens again in the next block when they were left open.
     */
    private const array FORMATTING = [
        'b',
        'big',
        'code',
        'em',
        'font',
        'i',
        'nobr',
        's',
        'small',
        'strike',
        'strong',
        'tt',
        'u',
    ];
    /**
     * Start tags that the parser ignores in the body, so that the text around them becomes one node.
     */
    private const array IGNORED = ['body', 'frame', 'head', 'html'];
    /**
     * Elements that do not interrupt the formatting elements around them.
     */
    private const array INLINE = [
        ...self::FORMATTING,
        'a',
        'abbr',
        'bdi',
        'bdo',
        'br',
        'cite',
        'data',
        'del',
        'dfn',
        'img',
        'input',
        'ins',
        'kbd',
        'label',
        'mark',
        'q',
        'samp',
        'span',
        'sub',
        'sup',
        'time',
        'var',
        'wbr',
    ];
    /**
     * Maximum number of open elements that the parser walks through, added up over all tags.
     */
    private const int MAX_NESTING = 200_000_000;
    /**
     * Maximum length of a start tag that is not well formed, in bytes.
     */
    private const int MAX_TAG = 4_096;
    /**
     * Open elements that the start tag of an element ends.
     */
    private const array OPTIONAL_END = [
        'caption' => ['p'],
        'col' => ['p'],
        'colgroup' => ['p'],
        'dd' => ['dd', 'dt', 'p'],
        'dt' => ['dd', 'dt', 'p'],
        'li' => ['li', 'p'],
        'p' => ['p'],
        'tbody' => ['p'],
        'td' => ['p'],
        'tfoot' => ['p'],
        'th' => ['p'],
        'thead' => ['p'],
        'tr' => ['p'],
    ];
    /**
     * Open elements that the end tag of an element ends, if they are not only `p`.
     */
    private const array OPTIONAL_END_IN = [
        'dir' => [
            'li',
            'p',
        ],
        'dl' => [
            'dd',
            'dt',
            'p',
        ],
        'menu' => [
            'li',
            'p',
        ],
        'ol' => [
            'li',
            'p',
        ],
        'p' => [],
        'ul' => [
            'li',
            'p',
        ],
    ];
    /**
     * Comments, end tags of `p` and start tags that the parser ignores or adds somewhere else as long as it is not in the
     * body. They do not start the body either.
     */
    private const array OUTSIDE_BODY = [
        '!--',
        '/p',
        'base',
        'basefont',
        'bgsound',
        'link',
        'meta',
        'noframes',
        'script',
        'style',
        'template',
        'title',
    ];
    /**
     * Table and its parts by level: a part ends the open parts of the same or a deeper level.
     */
    private const array TABLE_LEVELS = [
        'caption' => 3,
        'col' => 1,
        'colgroup' => 1,
        'table' => 0,
        'tbody' => 1,
        'td' => 3,
        'tfoot' => 1,
        'th' => 3,
        'thead' => 1,
        'tr' => 2,
    ];
    /**
     * Start tags that the parser drops in some places, such as a form in a form, or an image with this name in a table.
     */
    private const array UNSURE = [...self::IGNORED, 'form', 'frameset', 'image', 'noscript'];
    /**
     * Elements without an end tag, also inside SVG and MathML.
     */
    private const array VOID = [
        'br',
        'embed',
        'hr',
        'img',
        'meta',
    ];
    /**
     * Elements without an end tag, outside SVG and MathML.
     */
    private const array VOID_IN_HTML = [
        ...self::VOID,
        'area',
        'base',
        'input',
        'link',
        'source',
        'track',
        'wbr',
    ];

    /**
     * Memory for the copies of links, and of the formatting elements that were matched, in bytes.
     */
    private int $copied = 0;
    /**
     * Number of open elements, without the ones that cannot hold another one of their kind.
     */
    private int $depth = 0;
    /**
     * Elements that the parser opens again, as keys.
     *
     * @phpstan-var array<string, int>
     */
    private readonly array $formatting;
    /**
     * Offset up to which a tag that is not well formed could hide other tags from the parser.
     */
    private int $hiddenUntil = 0;
    /**
     * Elements that do not interrupt the formatting elements around them, as keys.
     *
     * @phpstan-var array<string, int>
     */
    private readonly array $inline;
    /**
     * Number of tags so far that make the parser open formatting elements again.
     */
    private int $interruptions = 0;
    /**
     * Whether the body could still have to start, also after its end tag.
     */
    private bool $isOutsideBody = true;
    /**
     * Memory for a copy of the largest open link, in bytes.
     */
    private int $linkBytes = 0;
    /**
     * Memory for the text that ended before a new node, in bytes.
     */
    private int $merged = 0;
    /**
     * Number of open elements that the parser walks through, added up over all tags.
     */
    private int $nesting = 0;
    /**
     * Offset of the current tag or text in the outline.
     */
    private int $offset = 0;
    /**
     * Start tags around the innermost open one, from the outermost inwards.
     *
     * @phpstan-var list<OpenTag>
     */
    private array $outer = [];
    /**
     * Number of open templates.
     */
    private int $templates = 0;
    /**
     * Innermost start tag without an end tag. The first one stands for the markup as a whole.
     */
    private OpenTag $top;
    /**
     * Start tags that the parser can drop, as keys.
     *
     * @phpstan-var array<string, int>
     */
    private readonly array $unsure;
    /**
     * Elements without an end tag, as keys.
     *
     * @phpstan-var array<string, int>
     */
    private readonly array $void;

    /**
     * @param MarkupOutline $outline Tags to match.
     *
     * @throws RuntimeException If PCRE gives up, or the open elements exceed {@see MAX_NESTING}.
     */
    public function __construct(private readonly MarkupOutline $outline)
    {
        $this->formatting = array_flip(self::FORMATTING);

        $this->inline = array_flip(self::INLINE);

        $this->top = new OpenTag('', '', $this->interruptions);

        $this->unsure = array_flip(self::UNSURE);

        $this->void = array_flip($outline->isExact ? self::VOID_IN_HTML : self::VOID);

        Pattern::replace(
            '~(?<text>(?:[^<]++|<(?![a-z/!?]))++)|<(?:(?<slash>/?)(?<name>' . MarkupOutline::NAME . ')' . MarkupOutline::ATTRIBUTES
            . '|(?<malformed>/?[a-z][^ \t\n\f\r/>]*+)(?=(?<rest>.{0,' . self::MAX_TAG . '}))'
            . '|(?<comment>!(?!doctype)|\?|/(?!>)))?+~is',
            function (array $token): string {
                match (true) {
                    isset($token['name'], $token[0]) => ($token['slash'] ?? '') === '/'
                        ? $this->end(strtolower($token['name']), $token[0])
                        : $this->start(strtolower($token['name']), $token[0]),
                    isset($token['malformed']) => $this->malformed(
                        strtolower($token['malformed']),
                        $token['rest'] ?? '',
                    ),
                    isset($token['comment']) => $this->comment(),
                    // The parser drops an end tag without a name, and a doctype.
                    default => $this->text($token['text'] ?? '_'),
                };

                $this->offset += strlen($token[0] ?? '');

                return '';
            },
            $outline->markup,
        );
    }

    /**
     * Returns the memory for the formatting elements that the parser opens again, in bytes.
     *
     * The parser keeps up to three open elements with the same name and attributes, and one link, which is assumed to be
     * the largest open one.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    public function copiedBytes(): int
    {
        $bytes = $this->copied;
        $copies = [];

        foreach ([...$this->outer, $this->top] as $open) {
            $copies[$open->tag] = ($copies[$open->tag] ?? 0) + 1;
            $bytes += $copies[$open->tag] > 3 ? 0 : $this->copies($open);
        }

        return $bytes;
    }

    /**
     * Returns the memory for the text that the parser adds to an earlier text node, in bytes.
     *
     * The parser copies the node each time that it cannot grow in place. This happens to the text around ignored tags,
     * and to the text of a table that is not in a cell, which moves in front of the table.
     */
    public function mergedBytes(): int
    {
        $regions = ['table', 'template', ...($this->outline->isExact ? [] : ['frameset', 'select'])];

        $bytes = $this->merged;
        $isRegion = false;
        $length = 0;
        $tags = 0;

        foreach ([...$this->outer, $this->top] as $open) {
            $bytes += self::merge($open->textTags, $open->textLength);

            // Everything from the first element that moves or ignores its content.
            $isRegion = $isRegion || in_array($open->name, $regions, true);

            if ($isRegion) {
                $length += strlen($open->tag) + $open->length;
                $tags += 1 + $open->tags;
            }
        }

        return $bytes + self::merge($tags, $length);
    }

    /**
     * Moves the innermost open tag into the content of the tag around it.
     */
    private function absorb(): void
    {
        $tag = $this->pop();

        $this->top->isBroken = $this->top->isBroken || $tag->isBroken;
        $this->top->length += strlen($tag->tag) + $tag->length;
        $this->top->tags += 1 + $tag->tags;
    }

    /**
     * Absorbs the innermost open tags as long as they have one of the given names.
     *
     * @phpstan-param list<string> $names
     */
    private function absorbAll(array $names): void
    {
        while (in_array($this->top->name, $names, true)) {
            $this->absorb();
        }
    }

    /**
     * Returns whether a tag surely adds a node next to the text before it.
     *
     * @param string $name Lowercase name of a start tag, a name after a slash for an end tag that adds an element, or
     * `!--` for a comment.
     */
    private function addsNode(string $name): bool
    {
        return match (true) {
            // The exact part has no other tag of this kind left, except in a table.
            $name !== 'table' && isset(self::TABLE_LEVELS[$name]) => $this->outline->isExact,
            isset($this->unsure[$name]) => false,
            // A template ignores end tags until it has another element.
            $this->templates > 0 && $name[0] === '/' => false,
            $this->isBetweenCells(), $this->offset < $this->hiddenUntil => false,
            default => !$this->isOutsideBody
                || ($this->outline->isExact && !in_array($name, self::OUTSIDE_BODY, true)),
        };
    }

    /**
     * Passes a comment, which could be the start of one that hides the tags after it.
     */
    private function comment(): void
    {
        $this->pass(MarkupOutline::MARK, $this->addsNode('!--'));
        $this->leave(MarkupOutline::MARK);
    }

    /**
     * Returns the memory for the copies of a formatting element since its start tag, in bytes.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    private function copies(OpenTag $open): int
    {
        return isset($this->formatting[$open->name])
            ? self::copyBytes($open->tag) * ($this->interruptions - $open->interruptions)
            : 0;
    }

    /**
     * Returns the memory for a copy of an element, in bytes.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    private static function copyBytes(string $tag): int
    {
        // The name of the tag matches as well.
        $attributes = Pattern::count('~' . MarkupOutline::ANY_ATTRIBUTE . '~', $tag) - 1;
        // Characters that are longer in the output, such as a quote, and bytes that could be invalid.
        $escaped = Pattern::count('~["&<>\x80-\xFF]~', $tag);

        return self::ELEMENT_BYTES
            + self::ATTRIBUTE_BYTES * $attributes
            + self::CHARACTER_BYTES * strlen($tag)
            + self::ESCAPE_BYTES * $escaped;
    }

    /**
     * Matches an end tag with the innermost open tag.
     */
    private function end(string $name, string $tag): void
    {
        $this->walk();

        $this->isOutsideBody = $this->isOutsideBody || in_array($name, ['body', 'head', 'html'], true);

        if ($this->outline->isExact && $this->endOptional($name, $tag)) {
            return;
        }

        if (
            $this->top->name === $name
            && !$this->top->isBroken
            // Without its table, a part is ignored and its text joins the text around it.
            && ($this->outline->isExact || ($name !== 'frameset' && !isset(self::TABLE_LEVELS[$name])))
        ) {
            $this->copied += $this->copies($this->pop());

            $this->hold(MarkupOutline::MARK);
        } else {
            $this->interrupt();
            $this->leave($tag);
        }

        // These end tags add an element if there is none to end.
        $this->pass($tag, in_array($name, ['br', 'p'], true) && $this->addsNode("/{$name}"));
    }

    /**
     * Ends the open tags that an end tag implies, and the parts of a table.
     *
     * @return bool `true` if the end tag needs no match, `false` otherwise.
     */
    private function endOptional(string $name, string $tag): bool
    {
        $this->absorbAll(self::OPTIONAL_END_IN[$name] ?? ['p']);

        if ($name === 'form' && $this->isBetweenCells()) {
            $this->pass($tag, false);

            return true;
        }

        if ($this->tableLevel() === null || !isset(self::TABLE_LEVELS[$name])) {
            return false;
        }

        while ($this->tableLevel() > self::TABLE_LEVELS[$name]) {
            $this->absorb();
        }

        if ($name === 'table') {
            return false;
        }

        $this->hold($tag);

        if ($this->top->name === $name) {
            $this->absorb();
        }

        $this->pass($tag, false);

        return true;
    }

    /**
     * Adds a tag to the content of the innermost open tag.
     *
     * @param string $tag Tag, or {@see MarkupOutline::MARK} for an element that was closed.
     */
    private function hold(string $tag): void
    {
        $this->top->length += strlen($tag);

        ++$this->top->tags;
    }

    /**
     * Assumes that the parser opens formatting elements again.
     */
    private function interrupt(): void
    {
        ++$this->interruptions;

        $this->copied += $this->linkBytes;
    }

    /**
     * Returns whether a start tag can make the parser open formatting elements again.
     */
    private function interrupts(string $name): bool
    {
        // A link ends the link before it, and so does `nobr`.
        return $name === 'a' || $name === 'nobr' || !isset($this->inline[$name]);
    }

    /**
     * Returns whether the innermost open tag is surely a table, or a part of one that holds no text.
     */
    private function isBetweenCells(): bool
    {
        return $this->outline->isExact && ($this->tableLevel() ?? self::CELL_LEVEL) < self::CELL_LEVEL;
    }

    /**
     * Returns whether the parser surely reads the current tag or text: it is in the exact part of the outline, or ends it.
     */
    private function isSure(): bool
    {
        return $this->offset <= $this->outline->exactLength;
    }

    /**
     * Keeps something in the innermost open tag that prevents its match.
     */
    private function leave(string $tag): void
    {
        $this->hold($tag);

        $this->top->isBroken = true;
    }

    /**
     * Assumes the worst about a tag that is not well formed.
     *
     * @param string $name Lowercase name, after a slash if it is an end tag.
     * @param string $rest Markup after the name.
     *
     * @throws RuntimeException If the tag has no end within the measured length.
     */
    private function malformed(string $name, string $rest): void
    {
        $this->walk();

        if ($this->interrupts($name)) {
            $this->interrupt();
        }

        $isEnd = str_starts_with($name, '/');

        $this->pass("<{$name}>", !$isEnd && $this->addsNode($name));

        $end = Pattern::all('~\A' . MarkupOutline::TAG_REST . '~', $rest)[0] ?? null;

        if ($end === null && ($name === 'a' || isset($this->formatting[$name]))) {
            throw new RuntimeException(
                Message::TAG_END_OUT_OF_REACH->getMessage($name),
            );
        }

        $this->hiddenUntil = $end === null
            ? PHP_INT_MAX
            : max($this->hiddenUntil, $this->offset + strlen("<{$name}{$end}"));

        if (!$isEnd) {
            $this->open($name, "<{$name}{$end}");
        }

        $this->leave("<{$name}>");
    }

    /**
     * Returns the memory for the copies of a text that grows around tags, in bytes.
     */
    private static function merge(int $tags, int $length): int
    {
        return intdiv($tags * $length, 5);
    }

    /**
     * Returns `1` if start tags with a name can nest without limit, `0` otherwise.
     */
    private function nests(string $name): int
    {
        return $name === 'li' || $name === 'p'
            || ($this->outline->isExact && $name !== 'table' && isset(self::TABLE_LEVELS[$name]))
            ? 0
            : 1;
    }

    /**
     * Makes a start tag the innermost open one.
     */
    private function open(string $name, string $tag): void
    {
        $open = new OpenTag($name, $tag, $this->interruptions);

        $open->linkBytes = $this->linkBytes;

        if ($name === 'a') {
            $this->linkBytes = max($this->linkBytes, self::copyBytes($tag));
        }

        // The text before goes on in the element if the parser ignores the tag, and behind it if it adds it elsewhere.
        $open->textLength = $this->top->textLength;
        $open->textTags = $this->top->textTags;

        $this->outer[] = $this->top;

        $this->top = $open;

        $this->depth += $this->nests($name);
        $this->templates += $name === 'template' ? 1 : 0;
    }

    /**
     * Ends the text before a tag that adds a node, or adds the tag to the text if the parser could ignore it.
     */
    private function pass(string $tag, bool $addsNode): void
    {
        if (!$addsNode) {
            $this->top->textLength += strlen($tag);

            ++$this->top->textTags;

            return;
        }

        $this->merged += self::merge($this->top->textTags, $this->top->textLength);

        $this->top->textLength = 0;
        $this->top->textTags = 0;
    }

    /**
     * Removes the innermost open tag and returns it.
     *
     * The text after it can become one node with the text before the element, or with its last text if the parser ended
     * the element before.
     */
    private function pop(): OpenTag
    {
        $tag = $this->top;

        $this->depth -= $this->nests($tag->name);

        $this->linkBytes = $tag->linkBytes;
        $this->templates -= $tag->name === 'template' ? 1 : 0;

        $this->top = array_pop($this->outer) ?? $tag;

        $this->top->textLength = max($this->top->textLength, $tag->textLength);
        $this->top->textTags = max($this->top->textTags, $tag->textTags);

        return $tag;
    }

    /**
     * Opens a start tag.
     */
    private function start(string $name, string $tag): void
    {
        $this->walk();

        if ($this->interrupts($name)) {
            $this->interrupt();
        }

        $this->isOutsideBody = $this->isOutsideBody && !$this->startsBody($name);

        if (in_array($name, self::IGNORED, true)) {
            $this->pass($tag, false);
            $this->leave($tag);

            return;
        }

        if ($this->outline->isExact && $this->startOptional($name, $tag)) {
            return;
        }

        $this->pass($tag, $this->addsNode($name));

        if (isset($this->void[$name])) {
            $this->hold(MarkupOutline::MARK);
        } else {
            $this->open($name, $tag);
        }
    }

    /**
     * Ends the open tags that a start tag implies, and the parts of a table.
     *
     * @return bool `true` if the start tag needs no end tag, `false` otherwise.
     */
    private function startOptional(string $name, string $tag): bool
    {
        $this->absorbAll(self::OPTIONAL_END[$name] ?? []);

        if ($name === 'form' && $this->isBetweenCells()) {
            $this->pass($tag, false);
            $this->hold(MarkupOutline::MARK);

            return true;
        }

        if (!isset(self::TABLE_LEVELS[$name])) {
            return false;
        }

        if ($name === 'table') {
            // A table ends the table around it, unless it is in a cell.
            $this->top->isBroken = $this->top->isBroken || $this->isBetweenCells();

            return false;
        }

        if ($this->tableLevel() === null) {
            $this->pass($tag, false);
            $this->leave($tag);

            return true;
        }

        while ($this->tableLevel() >= self::TABLE_LEVELS[$name]) {
            $this->absorb();
        }

        return false;
    }

    /**
     * Returns whether the parser is surely in the body after a start tag.
     */
    private function startsBody(string $name): bool
    {
        return $this->isSure()
            && $this->templates === 0
            && (
                $name === 'body'
                || (
                    !isset(self::TABLE_LEVELS[$name])
                    && !isset($this->unsure[$name])
                    && !in_array($name, self::OUTSIDE_BODY, true)
                )
            );
    }

    /**
     * Returns the level of the innermost open tag in its table, or `null` if it is not a part of a table.
     */
    private function tableLevel(): int|null
    {
        return self::TABLE_LEVELS[$this->top->name] ?? null;
    }

    /**
     * Adds text to the innermost open tag.
     *
     * @param string $text Text, with {@see MarkupOutline::MARK} in the place of comments and elements.
     */
    private function text(string $text): void
    {
        $parts = explode(MarkupOutline::MARK, $text);
        $marks = count($parts) - 1;

        $this->top->length += strlen($text);
        $this->top->tags += $marks;

        $addsNode = $this->addsNode('!--');

        if (trim($text, " \t\n\f\r\0") !== '') {
            // This text moves in front of the table.
            $this->top->isBroken = $this->top->isBroken || $this->isBetweenCells();
            $this->isOutsideBody = $this->isOutsideBody && (!$this->isSure() || $this->templates > 0);
        }

        if ($marks === 0 || !$addsNode) {
            $this->top->textLength += strlen($text);
            $this->top->textTags += $marks;

            return;
        }

        $this->top->textLength += strlen($parts[0]);

        $this->pass(MarkupOutline::MARK, true);

        $this->top->textLength = strlen(end($parts));
    }

    /**
     * Counts the open elements that the parser walks through for a tag.
     *
     * @throws RuntimeException If the sum exceeds {@see MAX_NESTING}.
     */
    private function walk(): void
    {
        $this->nesting += $this->depth;

        if ($this->nesting > self::MAX_NESTING) {
            throw new RuntimeException(
                Message::MARKUP_NESTED_TOO_DEEPLY->getMessage(),
            );
        }
    }
}
