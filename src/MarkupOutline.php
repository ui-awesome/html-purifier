<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier;

use RuntimeException;

use function strtr;

/**
 * Reduces untrusted markup to the tags that an HTML parser finds in it, to estimate the work that they cause.
 *
 * Comments, the content of `<script>` and similar elements, and quoted attribute values can hold text that looks like
 * tags. The outline removes them exactly as an HTML tokenizer reads them. The tokenizer depends on the elements around
 * a tag inside SVG, MathML, `<select>`, `<template>`, `<frameset>` and `<plaintext>`. Common forms of the first three
 * are recognized as a whole; any other occurrence ends the exact part, and the rest of the markup stays as it is.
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
     * Well-formed attribute. Quotes and angle brackets are only accepted where a tokenizer reads them the same way in
     * every state.
     */
    private const string ATTRIBUTE = '[ \t\n\f\r/]*+[^ \t\n\f\r"\'<>/=]++(?:[ \t\n\f\r]*+=[ \t\n\f\r]*+'
        . '(?:"[^"<>]*+"|\'[^\'<>]*+\'|[^ \t\n\f\r"\'<>=`]++))?+';
    /**
     * Comment, or what a tokenizer reads as one.
     */
    private const string COMMENT = '!--(?:-?>|(?:[^-]++|-(?!-!?>))*+(?:--!?>|\z))|[!?][^>]*+>?|/(?![a-z])[^>]*+>?';
    /**
     * Elements whose content is text.
     */
    private const string RAW_TEXT = 'iframe|noembed|noframes|script|style|textarea|title|xmp';
    /**
     * Groups that decide what the outline keeps of a token.
     *
     * The content of a script can end at another place than its first end tag if it has both a comment and a start tag,
     * so such a script ends the exact part.
     */
    private const string TOKENS = '~<(?:'
        . '(?<whole>' . self::WHOLE_SVG . '|' . self::WHOLE_MATHML . '|' . self::WHOLE_SELECT . '|' . self::COMMENT . ')'
        . '|(?<raw>' . self::RAW_TEXT . ')' . self::END . '(?<start>' . self::TAG_REST . ')'
        . '(?:(?:[^<]++|<(?!/\k<raw>' . self::END . '|!--))*+|(?:[^<]++|<(?!/?\k<raw>' . self::END . '))*+)'
        . '(?:</\k<raw>' . self::END . self::TAG_REST . '|\z)'
        . '|(?<opaque>(?:frameset|math|plaintext|select|svg|template|' . self::RAW_TEXT . ')' . self::END . '.*+)'
        . '|/?' . self::NAME . self::ATTRIBUTES . '(*SKIP)(*FAIL)'
        . '|(?<slash>/?)(?<name>[a-z][^ \t\n\f\r/>]*+)(?<rest>' . self::TAG_REST . ')'
        . '|(?<unfinished>/?[a-z].*+)'
        . ')~is';
    /**
     * Element that holds text only, which makes no difference between markup and raw text.
     */
    private const string WHOLE_LEAF = self::END . self::ATTRIBUTES
        . '(?:[^<]++|<!\[CDATA\[(?:[^\]]++|\](?!\]>))*+\]\]>)*+</\g{-1}[ \t\n\f\r]*+>';
    /**
     * MathML that only holds MathML.
     */
    private const string WHOLE_MATHML = 'math' . self::END . self::ATTRIBUTES . '(?:[^<]++|<!--(?!-?>)(?:[^-]++|-(?!-!?>))*+'
        . '--!?>|</?(?:maction|menclose|merror|mfenced|mfrac|mmultiscripts|mover|mpadded|mphantom|mprescripts|mroot|mrow'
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
    private const string WHOLE_SVG = 'svg' . self::END . self::ATTRIBUTES . '(?:[^<]++|<!--(?!-?>)(?:[^-]++|-(?!-!?>))*+'
        . '--!?>|</?(?:a|animate|animatemotion|animatetransform|circle|clippath|defs|ellipse|fe[a-z]++|filter|g|image|line'
        . '|lineargradient|marker|mask|metadata|mpath|path|pattern|polygon|polyline|radialgradient|rect|set|stop|switch'
        . '|symbol|text|textpath|tspan|use|view)' . self::END . self::ATTRIBUTES
        . '|<(desc|script|style|title)' . self::WHOLE_LEAF . ')*+</svg[ \t\n\f\r]*+>';

    /**
     * Whether the outline is exact up to its end.
     */
    public private(set) bool $isExact = true;
    /**
     * Tags and text, with {@see MARK} in the place of what was removed.
     */
    public readonly string $markup;
    /**
     * Number of tags that were rewritten.
     */
    private int $rewritten = 0;

    /**
     * @param string $html Untrusted markup.
     *
     * @throws RuntimeException If PCRE gives up.
     */
    public function __construct(string $html)
    {
        $this->markup = Pattern::replace(self::TOKENS, $this->outline(...), $html);
    }

    /**
     * Returns what the outline keeps of a token.
     *
     * @phpstan-param array<string|null> $token
     */
    private function outline(array $token): string
    {
        if (isset($token['whole'])) {
            return self::MARK;
        }

        if (isset($token['raw'], $token['start'])) {
            return $this->rewrite($token['raw'], $token['start']) . "</{$token['raw']}>";
        }

        if (isset($token['opaque'])) {
            $this->isExact = false;

            return "<{$token['opaque']}";
        }

        if (isset($token['name'], $token['rest'])) {
            return ($token['slash'] ?? '') === '/'
                ? '</' . strtr($token['name'], '"\'<=', '____') . '>'
                : $this->rewrite($token['name'], $token['rest']);
        }

        // A tokenizer drops a tag that the end of the input cuts off.
        return '';
    }

    /**
     * Returns a start tag with the same attributes in a well-formed notation.
     *
     * Different tags must stay different, but characters are replaced, so each tag gets a number.
     */
    private function rewrite(string $name, string $rest): string
    {
        $attributes = Pattern::replace(
            '~[ \t\n\f\r/]*+(?:([^ \t\n\f\r/>][^ \t\n\f\r/>=]*+)(?:[ \t\n\f\r]*+=[ \t\n\f\r]*+'
            . '("[^"]*+"|\'[^\']*+\'|[^ \t\n\f\r>"\'][^ \t\n\f\r>]*+)?+)?+|>)~',
            static fn(array $attribute): string => isset($attribute[1])
                ? ' ' . strtr($attribute[1], '"\'<=', '____') . '="' . strtr($attribute[2] ?? '', '"\'<>', '____') . '"'
                : '',
            $rest,
        );

        return '<' . strtr($name, '"\'<=', '____') . $attributes . ' number=' . ++$this->rewritten . '>';
    }
}
