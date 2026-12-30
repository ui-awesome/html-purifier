<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use RuntimeException;

use function array_pop;
use function end;
use function in_array;
use function str_starts_with;
use function strlen;
use function strtolower;
use function strtr;

/**
 * Reduces untrusted markup to the tags that an HTML parser finds in it, to estimate the work that they cause.
 *
 * Comments, the content of `<script>` and similar elements, and quoted attribute values can hold text that looks like
 * tags. The outline removes them exactly as an HTML tokenizer reads them. The tokenizer depends on the elements around
 * a tag inside SVG, MathML, `<select>`, `<frameset>`, `<plaintext>` and a `<template>` with a `<col>`. Common forms of
 * the first three hold only what a tokenizer reads in the same way everywhere, so the outline can replace them. Any
 * other occurrence ends the exact part, and the rest of the markup stays as it is.
 *
 * The outline never decides what the purifier keeps.
 *
 * @see https://html.spec.whatwg.org/multipage/parsing.html#tokenization
 */
final class MarkupOutline
{
    /**
     * Any attribute, as a tokenizer reads it between tags.
     */
    public const string ANY_ATTRIBUTE = '[ \t\n\f\r/]*+[^ \t\n\f\r/>][^ \t\n\f\r/>=]*+(?:[ \t\n\f\r]*+=[ \t\n\f\r]*+'
        . '(?:"[^"]*+"|\'[^\']*+\'|[^ \t\n\f\r>"\'][^ \t\n\f\r>]*+|(?=>))|(?![ \t\n\f\r]*+=))';
    /**
     * Well-formed attribute. Quotes and angle brackets are only accepted where a tokenizer reads them the same way in
     * every state.
     */
    public const string ATTRIBUTE = '[ \t\n\f\r/]*+[^ \t\n\f\r"\'<>/=]++(?:[ \t\n\f\r]*+=[ \t\n\f\r]*+'
        . '(?:"[^"<>]*+"|\'[^\'<>]*+\'|[^ \t\n\f\r"\'<>=`]++))?+';
    /**
     * Rest of a well-formed start tag after its name.
     */
    public const string ATTRIBUTES = '(?:' . self::ATTRIBUTE . ')*+[ \t\n\f\r/]*+>';
    /**
     * End of a tag name.
     */
    public const string END = '(?=[ \t\n\f\r/>])';
    /**
     * Stands for something that was removed. It is not whitespace, so it does not join the text around it.
     */
    public const string MARK = "\0";
    /**
     * Well-formed tag name.
     */
    public const string NAME = '[a-z][^ \t\n\f\r"\'<>/=]*+';
    /**
     * Rest of any start tag after its name, as a tokenizer reads it between tags.
     */
    public const string TAG_REST = '(?:' . self::ANY_ATTRIBUTE . ')*+[ \t\n\f\r/]*+>';
    /**
     * CDATA section without a sign that could start a tag, because HTML reads the section as a comment that ends
     * sooner.
     */
    private const string CDATA = '<!\[CDATA\[(?:[^\]<]++|\](?!\]>))*+\]\]>';
    /**
     * Comment, or what a tokenizer reads as one.
     */
    private const string COMMENT = '!--(?:-?>|(?:[^-]++|-(?!-!?>))*+(?:--!?>|\z))|[!?][^>]*+>?|/(?![a-z])[^>]*+>?';
    /**
     * Options and groups that the start tag of another one ends.
     */
    private const array OPTIONAL_END = [
        'optgroup' => [
            'optgroup',
            'option',
        ],
        'option' => ['option'],
    ];
    /**
     * Elements whose content is text.
     */
    private const string RAW_TEXT = 'iframe|noembed|noframes|script|style|textarea|title|xmp';
    /**
     * Template that holds neither a column nor another template.
     *
     * The parser ignores most elements in a template that starts with a column, also the ones that hold raw text.
     */
    private const string TEMPLATE = 'template' . self::END . self::ATTRIBUTES . '(?:[^<]++|' . self::WHOLE_COMMENT
        . '|<(' . self::RAW_TEXT . ')' . self::END . self::ATTRIBUTES . '(?:[^<]++|<(?!/\g{-1}' . self::END . '|!--))*+'
        . '</\g{-1}[ \t\n\f\r]*+>|</?+(?!(?:col|template|' . self::RAW_TEXT . ')' . self::END . ')' . self::NAME
        . self::ATTRIBUTES . ')*+</template' . self::END;
    /**
     * Groups that decide what the outline keeps of a token.
     *
     * The parser drops a doctype and an end tag without a name, so nothing takes their place in the parsed markup.
     *
     * The content of a script can end at another place than its first end tag if it has both a comment and a start tag,
     * so such a script ends the exact part.
     */
    private const string TOKENS = '~<(?:'
        . '(?<whole>' . self::WHOLE_SVG . '|' . self::WHOLE_MATHML . '|' . self::WHOLE_SELECT . ')'
        . '|(?<dropped>!doctype[^>]*+>?|/>)'
        . '|(?<comment>' . self::COMMENT . ')'
        . '|(?<raw>' . self::RAW_TEXT . ')' . self::END . '(?<start>' . self::TAG_REST . ')'
        . '(?:(?:[^<]++|<(?!/\k<raw>' . self::END . '|!--))*+|(?:[^<]++|<(?!/?\k<raw>' . self::END . '))*+)'
        . '(?:</\k<raw>' . self::END . self::TAG_REST . '|\z)'
        . '|(?<opaque>(?:frameset|math|plaintext|select|svg|(?!' . self::TEMPLATE . ')template|' . self::RAW_TEXT . ')'
        . self::END . '.*+)'
        . '|/?' . self::NAME . self::ATTRIBUTES . '(*SKIP)(*FAIL)'
        . '|(?<slash>/?)(?<name>[a-z][^ \t\n\f\r/>]*+)(?<rest>' . self::TAG_REST . ')'
        . '|(?<unfinished>/?[a-z].*+)'
        . ')~is';
    /**
     * Comment with an end of its own, unlike `<!-->`.
     */
    private const string WHOLE_COMMENT = '<!--(?!-?>)(?:[^-]++|-(?!-!?>))*+--!?>';
    /**
     * Element that holds text only, which makes no difference between markup and raw text.
     */
    private const string WHOLE_LEAF = self::END . self::ATTRIBUTES
        . '(?:[^<]++|' . self::CDATA . ')*+</\g{-1}[ \t\n\f\r]*+>';
    /**
     * MathML that only holds MathML.
     */
    private const string WHOLE_MATHML = 'math' . self::END . self::ATTRIBUTES . '(?:[^<]++|' . self::WHOLE_COMMENT
        . '|</?(?:maction|menclose|merror|mfenced|mfrac|mmultiscripts|mover|mpadded|mphantom|mprescripts|mroot|mrow'
        . '|mspace|msqrt|mstyle|msub|msubsup|msup|mtable|mtd|mtr|munder|munderover|none|semantics)'
        . self::END . self::ATTRIBUTES . '|<(annotation|mi|mn|mo|ms|mtext)' . self::WHOLE_LEAF . ')*+</math[ \t\n\f\r]*+>';
    /**
     * Selection list that only holds options.
     */
    private const string WHOLE_SELECT = 'select' . self::END . self::ATTRIBUTES . '(?:[^<]++|</?(?:optgroup|option)'
        . self::END . self::ATTRIBUTES . ')*+</select[ \t\n\f\r]*+>';
    /**
     * SVG that only holds SVG.
     */
    private const string WHOLE_SVG = 'svg' . self::END . self::ATTRIBUTES . '(?:[^<]++|' . self::WHOLE_COMMENT
        . '|</?(?:a|animate|animatemotion|animatetransform|circle|clippath|defs|ellipse|fe[a-z]++|filter|g|image|line'
        . '|lineargradient|marker|mask|metadata|mpath|path|pattern|polygon|polyline|radialgradient|rect|set|stop|switch'
        . '|symbol|text|textpath|tspan|use|view)' . self::END . self::ATTRIBUTES
        . '|<(desc|script|style|title)' . self::WHOLE_LEAF . ')*+</svg[ \t\n\f\r]*+>';

    /**
     * Length of the exact part of the outline, in bytes.
     */
    public readonly int $exactLength;
    /**
     * Whether the outline is exact up to its end.
     */
    public private(set) bool $isExact = true;
    /**
     * Tags and text, with {@see MARK} in the place of what was removed.
     */
    public readonly string $markup;
    /**
     * Elements that the outline replaced as a whole. They change nothing around them, but the parser builds them too.
     */
    public private(set) string $replaced = '';
    /**
     * Length of the rest of the markup, after the exact part.
     */
    private int $restLength = 0;
    /**
     * Number of tags that were rewritten.
     */
    private int $rewritten = 0;

    /**
     * Reduces markup to its outline, which the properties hold.
     *
     * @param string $html Untrusted markup.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    public function __construct(string $html)
    {
        // The parser drops a null character of the text, so it must not look like a mark.
        $this->markup = Pattern::replace(self::TOKENS, $this->outline(...), strtr($html, self::MARK, '&'));

        $this->exactLength = strlen($this->markup) - $this->restLength;
    }

    /**
     * Returns whether every end tag of an element that was recognized as a whole ends an element inside of it.
     *
     * Any other end tag can end the element itself, and the parser reads what follows as HTML.
     *
     * @param string $element Element without comments and CDATA sections.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    private static function isClosed(string $element): bool
    {
        $open = [];

        // Names of the tags, after a slash if it is an end tag, without the start tags that need no end tag.
        foreach (Pattern::all('~<\K(?:/|(?![^>]*+(?<=/)>))[^ \t\n\f\r/>]++~', $element) as $name) {
            $name = strtolower($name);

            if ($name[0] !== '/') {
                while (in_array(end($open), self::OPTIONAL_END[$name] ?? [], true)) {
                    array_pop($open);
                }

                $open[] = $name;

                continue;
            }

            do {
                $last = array_pop($open);

                if ($last === null) {
                    return false;
                }
            } while ("/{$last}" !== $name);
        }

        return true;
    }

    /**
     * Replaces the signs that a well-formed name of a tag or an attribute cannot have.
     */
    private static function name(string $name): string
    {
        return strtr($name, '"\'<=', '____');
    }

    /**
     * Returns what the outline keeps of a token.
     *
     * @phpstan-param array<string|null> $token
     */
    private function outline(array $token): string
    {
        if (isset($token['whole'])) {
            return $this->whole("<{$token['whole']}");
        }

        if (isset($token['comment'])) {
            return self::MARK;
        }

        if (isset($token['dropped'])) {
            return ' ';
        }

        if (isset($token['raw'], $token['start'])) {
            return $this->rewrite($token['raw'], $token['start']) . "</{$token['raw']}>";
        }

        if (isset($token['opaque'])) {
            $this->isExact = false;
            $this->restLength = strlen("<{$token['opaque']}");

            return "<{$token['opaque']}";
        }

        if (isset($token['name'], $token['rest'])) {
            return ($token['slash'] ?? '') === '/'
                ? '</' . self::name($token['name']) . '>'
                : $this->rewrite($token['name'], $token['rest']);
        }

        // A tokenizer drops a tag that the end of the input cuts off.
        return '';
    }

    /**
     * Returns a start tag with the same attributes in a well-formed notation.
     *
     * An ampersand takes the place of the characters that the output has to escape, too. Different tags must stay
     * different, but characters are replaced, so each tag gets a number.
     */
    private function rewrite(string $name, string $rest): string
    {
        $attributes = Pattern::replace(
            '~[ \t\n\f\r/]*+(?:([^ \t\n\f\r/>][^ \t\n\f\r/>=]*+)(?:[ \t\n\f\r]*+=[ \t\n\f\r]*+'
            . '("[^"]*+"|\'[^\']*+\'|[^ \t\n\f\r>"\'][^ \t\n\f\r>]*+)?+)?+|>)~',
            static fn(array $attribute): string => isset($attribute[1])
                ? ' ' . self::name($attribute[1]) . '="' . strtr($attribute[2] ?? '', '"\'<>', '&_&&') . '"'
                : '',
            $rest,
        );

        return '<' . self::name($name) . $attributes . ' number=' . ++$this->rewritten . '>';
    }

    /**
     * Returns what the outline keeps of an element that was recognized as a whole.
     */
    private function whole(string $element): string
    {
        $element = Pattern::replace(
            '~' . self::CDATA . '|<!--.*?--!?>~s',
            static fn(array $token): string => str_starts_with($token[0] ?? '', '<!--') ? self::MARK : '_',
            $element,
        );

        if (!self::isClosed($element)) {
            return $element;
        }

        $this->replaced .= $element;

        return self::MARK;
    }
}
