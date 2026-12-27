<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier;

use RuntimeException;
use uiawesome\htmlpurifier\exception\Message;

use function array_flip;
use function array_keys;
use function array_map;
use function array_pop;
use function implode;
use function in_array;
use function intdiv;
use function max;
use function strlen;
use function strtolower;
use function substr_count;
use function trim;

/**
 * Matches the start and end tags of a {@see MarkupOutline}, and measures what the unmatched ones cost a parser.
 *
 * A matched element leaves the parser as it found it, so its content no longer matters. Every other tag is assumed to
 * have the worst effect that the parsing algorithm gives it. Outside the exact part of the outline, a tag can be hidden
 * from the parser by a comment or a quote, so only elements that hold nothing but matched elements and text are
 * matched.
 *
 * @see https://html.spec.whatwg.org/multipage/parsing.html#tree-construction
 */
final class TagBalance
{
    /**
     * Memory of an attribute that the parser copies, in bytes.
     */
    private const int ATTRIBUTE_BYTES = 250;
    /**
     * Level from which the part of a table holds content.
     */
    private const int CELL_LEVEL = 3;
    /**
     * Memory of an element that the parser copies, in bytes.
     */
    private const int ELEMENT_BYTES = 350;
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
     * Tags that the parser ignores in the body, so that the text around them becomes one node.
     */
    private const array IGNORED = ['body', 'frame', 'frameset', 'head', 'html'];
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
     * Number of open elements, without the ones that cannot hold another one of their kind.
     */
    private int $depth = 0;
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
     * Start tags of formatting elements and links that are not well formed.
     *
     * @phpstan-var list<OpenTag>
     */
    private array $malformed = [];
    /**
     * Number of open elements that the parser walks through, added up over all tags.
     */
    private int $nesting = 0;
    /**
     * Start tags around the innermost open one, from the outermost inwards.
     *
     * @phpstan-var list<OpenTag>
     */
    private array $outer = [];
    /**
     * Innermost start tag without an end tag. The first one stands for the markup as a whole.
     */
    private OpenTag $top;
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
        $this->inline = array_flip(self::INLINE);

        $this->top = new OpenTag('', '', $this->interruptions);

        $this->void = array_flip($outline->isExact ? self::VOID_IN_HTML : self::VOID);

        Pattern::replace(
            '~(?<text>[^<]++)|<(?:(?<slash>/?)(?<name>' . MarkupOutline::NAME . ')' . MarkupOutline::ATTRIBUTES
            . '|(?<malformed>/?[a-z][^ \t\n\f\r/>]*+)(?=(?<rest>.{0,' . self::MAX_TAG . '}))|(?<comment>[!?/]))?+~is',
            function (array $token): string {
                match (true) {
                    isset($token['name'], $token[0]) => ($token['slash'] ?? '') === '/'
                        ? $this->end(strtolower($token['name']), $token[0])
                        : $this->start(strtolower($token['name']), $token[0]),
                    isset($token['malformed']) => $this->malformed(
                        strtolower($token['malformed']),
                        $token['rest'] ?? '',
                    ),
                    isset($token['comment']) => $this->leave(MarkupOutline::MARK),
                    // A sign that starts no tag is text.
                    default => $this->text($token['text'] ?? '_'),
                };

                return '';
            },
            $outline->markup,
        );
    }

    /**
     * Returns the memory for the formatting elements that the parser opens again, in bytes.
     *
     * The parser keeps up to three elements with the same name and attributes, and one link.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    public function copiedBytes(): int
    {
        $bytes = 0;
        $link = 0;
        $copies = [];

        foreach ([...$this->outer, $this->top, ...$this->malformed] as $open) {
            if ($open->name !== 'a' && !in_array($open->name, self::FORMATTING, true)) {
                continue;
            }

            // The name of the tag matches as well.
            $attributes = Pattern::count('~' . MarkupOutline::ANY_ATTRIBUTE . '~', $open->tag) - 1;

            $size = self::ELEMENT_BYTES + self::ATTRIBUTE_BYTES * $attributes + 3 * strlen($open->tag);
            $total = $size * ($this->interruptions - $open->interruptions);

            if ($open->name === 'a') {
                $link = max($link, $total);
            } else {
                $copies[$open->tag] = ($copies[$open->tag] ?? 0) + 1;
                $bytes += $copies[$open->tag] > 3 ? 0 : $total;
            }
        }

        return $bytes + $link;
    }

    /**
     * Returns the memory for the text that the parser adds to an earlier text node, in bytes.
     *
     * The parser copies the node each time that it cannot grow in place. This happens to the text around ignored tags,
     * and to the text of a table that is not in a cell, which moves in front of the table.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    public function mergedBytes(): int
    {
        $rest = implode(
            '',
            array_map(static fn(OpenTag $open): string => $open->tag . $open->content, [...$this->outer, $this->top]),
        );

        $end = MarkupOutline::END;

        $ignored = implode('|', ['form', ...self::IGNORED, ...array_keys(self::TABLE_LEVELS)]);

        $regions = $this->outline->isExact ? 'table' : 'frameset|select|table|template';

        $bytes = 0;

        // Text between ignored tags, and everything from the first element that moves or ignores its content.
        foreach (
            [
                ...Pattern::all(
                    "~(?:[^<\\0]++|</?(?!table{$end})(?:{$ignored}){$end}[^>]*+>|</(?!(?:br|p){$end})[a-z][^>]*+>)++~i",
                    $rest,
                ),
                ...Pattern::all("~<(?:{$regions}){$end}.*+~is", $rest),
            ] as $run
        ) {
            $bytes += intdiv((substr_count($run, '<') + substr_count($run, MarkupOutline::MARK)) * strlen($run), 5);
        }

        return $bytes;
    }

    /**
     * Moves the innermost open tag into the content of the tag around it.
     */
    private function absorb(): void
    {
        $tag = $this->pop();

        $this->top->content .= $tag->tag . $tag->content;
        $this->top->isBroken = $this->top->isBroken || $tag->isBroken;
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
     * Matches an end tag with the innermost open tag.
     */
    private function end(string $name, string $tag): void
    {
        $this->walk();

        if ($this->outline->isExact && $this->endOptional($name, $tag)) {
            return;
        }

        if (
            $this->top->name === $name
            && !$this->top->isBroken
            // Without its table, a part is ignored and its text joins the text around it.
            && ($this->outline->isExact || !isset(self::TABLE_LEVELS[$name]))
        ) {
            $this->pop();
            $this->top->content .= MarkupOutline::MARK;
        } else {
            ++$this->interruptions;

            $this->leave($tag);
        }
    }

    /**
     * Ends the open tags that an end tag implies, and the parts of a table.
     *
     * @return bool `true` if the end tag needs no match, `false` otherwise.
     */
    private function endOptional(string $name, string $tag): bool
    {
        $this->absorbAll(self::OPTIONAL_END_IN[$name] ?? ['p']);

        if ($this->tableLevel() === null || !isset(self::TABLE_LEVELS[$name])) {
            return $name === 'form' && $this->isBetweenCells();
        }

        while ($this->tableLevel() > self::TABLE_LEVELS[$name]) {
            $this->absorb();
        }

        if ($name === 'table') {
            return false;
        }

        $this->top->content .= $tag;

        if ($this->top->name === $name) {
            $this->absorb();
        }

        return true;
    }

    /**
     * Returns `1` if a tag can make the parser open formatting elements again, `0` otherwise.
     */
    private function interrupts(string $name): int
    {
        // A link ends the link before it, and so does `nobr`.
        return $name === 'a' || $name === 'nobr' || !isset($this->inline[$name]) ? 1 : 0;
    }

    /**
     * Returns whether the innermost open tag is a table, or a part of one that holds no text.
     */
    private function isBetweenCells(): bool
    {
        return ($this->tableLevel() ?? self::CELL_LEVEL) < self::CELL_LEVEL;
    }

    /**
     * Keeps something in the innermost open tag that prevents its match.
     */
    private function leave(string $markup): void
    {
        $this->top->content .= $markup;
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

        $this->interruptions += $this->interrupts($name);
        $this->depth += $this->nests($name);

        if ($name === 'a' || in_array($name, self::FORMATTING, true)) {
            $tag = Pattern::all('~\A' . MarkupOutline::TAG_REST . '~', $rest)[0]
                ?? throw new RuntimeException(Message::TAG_END_OUT_OF_REACH->getMessage($name));

            $this->malformed[] = new OpenTag($name, "<{$name}{$tag}", $this->interruptions);
        }

        $this->leave("<{$name}>");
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
     * Removes the innermost open tag and returns it.
     */
    private function pop(): OpenTag
    {
        $tag = $this->top;

        $this->depth -= $this->nests($tag->name);
        $this->top = array_pop($this->outer) ?? $tag;

        return $tag;
    }

    /**
     * Opens a start tag.
     */
    private function start(string $name, string $tag): void
    {
        $this->walk();
        $this->interruptions += $this->interrupts($name);

        if (in_array($name, self::IGNORED, true)) {
            $this->leave($tag);
        } elseif (isset($this->void[$name])) {
            $this->top->content .= MarkupOutline::MARK;
        } elseif (!$this->outline->isExact || !$this->startOptional($name, $tag)) {
            $this->outer[] = $this->top;

            $this->top = new OpenTag($name, $tag, $this->interruptions);

            $this->depth += $this->nests($name);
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
            $this->top->content .= MarkupOutline::MARK;

            return true;
        }

        if ($name === 'table' || !isset(self::TABLE_LEVELS[$name])) {
            return false;
        }

        if ($this->tableLevel() === null) {
            $this->leave($tag);

            return true;
        }

        while ($this->tableLevel() >= self::TABLE_LEVELS[$name]) {
            $this->absorb();
        }

        return false;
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
     */
    private function text(string $text): void
    {
        $this->top->content .= $text;

        // This text moves in front of the table.
        if ($this->isBetweenCells() && trim($text, " \t\n\f\r\0") !== '') {
            $this->top->isBroken = true;
        }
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
