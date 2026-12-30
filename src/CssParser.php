<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use Closure;

use function array_filter;
use function array_values;
use function implode;
use function preg_match;
use function strlen;
use function strtolower;
use function strtr;
use function substr;

/**
 * Parses CSS text into a tree of component values.
 *
 * Comments are removed, escapes are decoded and every construct that is malformed or unterminated becomes an
 * {@see CssNodeType::INVALID} node, so the declaration or rule around it can be dropped.
 *
 * @see https://www.w3.org/TR/css-syntax-3/
 */
final class CssParser
{
    /**
     * Largest accepted text in bytes; the sanitized output is held to the same limit so it can be sanitized again.
     */
    public const int MAX_BYTES = 131_072;

    /**
     * Opening characters of blocks with the character that closes them.
     */
    private const array CLOSERS = [
        '(' => ')',
        '[' => ']',
        '{' => '}',
    ];
    /**
     * Escape outside a string, with the whitespace that ends a hexadecimal one.
     */
    private const string ESCAPE = '\\\\(?:[0-9a-fA-F]{1,6}+[ \t\n]?+|[^0-9a-fA-F\n])';
    /**
     * Identifier sequence.
     */
    private const string IDENTIFIER = '(?:--|-?+(?:[_a-zA-Z\x80-\xFF]|' . self::ESCAPE . '))' . self::NAME . '*+';
    /**
     * Largest number of blocks and functions open at once.
     */
    private const int MAX_DEPTH = 32;
    /**
     * Character of an identifier after its start.
     */
    private const string NAME = '(?:[-_a-zA-Z0-9\x80-\xFF]|' . self::ESCAPE . ')';
    /**
     * Input preprocessing that the specification requires before tokenization.
     */
    private const array PREPROCESSING = [
        "\r\n" => "\n",
        "\r" => "\n",
        "\f" => "\n",
        "\0" => "\u{FFFD}",
    ];
    /**
     * Terminated string with its quotes.
     */
    private const string STRING = '"(?:[^"\\\\\n]|\\\\.)*+"|\'(?:[^\'\\\\\n]|\\\\.)*+\'';
    /**
     * Next token of the text, marked with its kind. The first group is its content without the signs around it, and the
     * second one the unit of a number.
     */
    private const string TOKEN = '~\G(?|'
        . '[ \t\n]++(*:space)'
        . '|/\*.*?\*/(*:comment)'
        . '|(' . self::STRING . ')(*:string)'
        . '|(?:/\*.*+|["\'](?:[^\\\\\n]|\\\\.)*+)(*:invalid)'
        . '|([-+]?+(?:[0-9]++(?:\.[0-9]++)?+|\.[0-9]++)(?:[eE][-+]?+[0-9]++)?+)(%|' . self::IDENTIFIER . ')?+(*:number)'
        . '|(?:<!--|-->)(*:wrapper)'
        . '|@(' . self::IDENTIFIER . ')(*:at)'
        . '|\#(' . self::IDENTIFIER . ')(*:id)'
        . '|\#(' . self::NAME . '++)(*:hash)'
        . '|(' . self::IDENTIFIER . ')\((*:function)'
        . '|(' . self::IDENTIFIER . ')(*:name)'
        . '|(.)(*:delimiter)'
        . ')~s';
    /**
     * Rest of a `url()` after its opening parenthesis: its string, its unquoted URL or, without a group, the remnants
     * of a malformed one. A quoted form that is not a plain `url("...")` does not match.
     */
    private const string URL = '~\G(?:'
        . '[ \t\n]*+(?:(?<string>' . self::STRING . ')|(?<plain>(?:[^"\'()\\\\\x00-\x20\x7F]|' . self::ESCAPE . ')*+))'
        . '[ \t\n]*+\)'
        . '|(?![ \t\n]*+["\'])(?:[^)\\\\]|\\\\.)*+\)?+'
        . ')~s';

    /**
     * Byte offset of the next token.
     */
    private int $offset = 0;

    /**
     * Starts to read a text that {@see parse()} has checked and preprocessed.
     *
     * @param string $css Preprocessed UTF-8 text.
     */
    private function __construct(private readonly string $css) {}

    /**
     * Writes a comma-separated list whose parts must all be accepted.
     *
     * @param array $nodes Component values of the list.
     * @param Closure $write Writes the component values between two commas, or returns `null` to reject them.
     *
     * @phpstan-param list<CssNode> $nodes
     * @phpstan-param Closure(list<CssNode>): (string|null) $write
     *
     * @return string|null Written parts, or `null` if one is rejected.
     */
    public static function list(array $nodes, Closure $write): string|null
    {
        $parts = [];

        foreach (self::split($nodes) as $part) {
            $text = $write($part);

            if ($text === null) {
                return null;
            }

            $parts[] = $text;
        }

        return implode(', ', $parts);
    }

    /**
     * Parses a text into component values.
     *
     * Text longer than {@see MAX_BYTES} and text that is not valid UTF-8 yield no node. A block nested deeper than
     * {@see MAX_DEPTH} levels counts as unterminated, and an unterminated block becomes a single
     * {@see CssNodeType::INVALID} node that extends to the end of the text.
     *
     * @param string $css Untrusted CSS text.
     *
     * @return array Component values in source order.
     *
     * @phpstan-return list<CssNode>
     */
    public static function parse(string $css): array
    {
        if (strlen($css) > self::MAX_BYTES || preg_match('~~u', $css) !== 1) {
            return [];
        }

        $parser = new self(strtr($css, self::PREPROCESSING));

        [$nodes] = $parser->nodes(null, self::MAX_DEPTH);

        return $nodes;
    }

    /**
     * Returns the component values that are not whitespace.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @phpstan-return list<CssNode>
     */
    public static function significant(array $nodes): array
    {
        return array_values(
            array_filter($nodes, static fn(CssNode $node): bool => $node->type !== CssNodeType::WHITESPACE),
        );
    }

    /**
     * Splits component values at their top-level commas.
     *
     * @phpstan-param list<CssNode> $nodes
     *
     * @return array Component values between the commas; the result has at least one part, and a part can be empty.
     *
     * @phpstan-return non-empty-list<list<CssNode>>
     */
    public static function split(array $nodes): array
    {
        $parts = [];
        $part = [];

        foreach ($nodes as $node) {
            if ($node->matches(CssNodeType::DELIMITER, ',')) {
                $parts[] = $part;
                $part = [];
            } else {
                $part[] = $node;
            }
        }

        $parts[] = $part;

        return $parts;
    }

    /**
     * Creates the node of a function, which `url(` starts only when its content is not a plain URL.
     */
    private function function(string $name, int $depth): CssNode
    {
        if (
            $name === 'url'
            && preg_match(self::URL, $this->css, $url, PREG_UNMATCHED_AS_NULL, $this->offset) === 1
        ) {
            $this->offset += strlen($url[0]);

            return match (true) {
                $url['string'] !== null => self::quoted(CssNodeType::URL, $url['string']),
                $url['plain'] !== null => new CssNode(CssNodeType::URL, CssEscape::decode($url['plain'])),
                default => new CssNode(CssNodeType::INVALID),
            };
        }

        return $this->nested(CssNodeType::FUNCTION, $name, ')', $depth);
    }

    /**
     * Creates a block or function from the tokens up to its closing character.
     *
     * @param CssNodeType $type {@see CssNodeType::BLOCK} or {@see CssNodeType::FUNCTION}.
     * @param string $value Opening character or function name.
     * @param string $closer Character that ends the content.
     * @param int $depth Number of levels that can still be opened.
     */
    private function nested(CssNodeType $type, string $value, string $closer, int $depth): CssNode
    {
        if ($depth === 0) {
            $this->offset = strlen($this->css);
        }

        [$children, $terminated] = $this->nodes($closer, $depth - 1);

        return $terminated
            ? new CssNode($type, $value, children: $children)
            : new CssNode(CssNodeType::INVALID);
    }

    /**
     * Creates the node of a token, with the content that follows it for a block or function.
     *
     * @param array $token Match of {@see TOKEN}.
     * @param int $depth Number of levels that can still be opened.
     *
     * @phpstan-param array<string> $token
     *
     * @return CssNode|null Node, or `null` for a comment.
     */
    private function node(array $token, int $depth): CssNode|null
    {
        $content = $token[1] ?? '';

        return match ($token['MARK'] ?? '') {
            'at' => new CssNode(
                CssNodeType::AT_KEYWORD,
                strtolower(CssEscape::decode($content)),
            ),
            'comment' => null,
            'function' => $this->function(strtolower(CssEscape::decode($content)), $depth),
            'hash' => new CssNode(
                CssNodeType::HASH,
                CssEscape::decode($content),
            ),
            'id' => new CssNode(
                CssNodeType::ID,
                CssEscape::decode($content),
            ),
            'invalid' => new CssNode(CssNodeType::INVALID),
            'name' => new CssNode(
                CssNodeType::IDENTIFIER,
                CssEscape::decode($content),
            ),
            'number' => new CssNode(
                CssNodeType::NUMBER,
                $content,
                strtolower(CssEscape::decode($token[2] ?? '')),
            ),
            'space' => new CssNode(CssNodeType::WHITESPACE),
            'string' => self::quoted(CssNodeType::STRING, $content),
            'wrapper' => new CssNode(CssNodeType::WRAPPER),
            default => isset(self::CLOSERS[$content])
                ? $this->nested(CssNodeType::BLOCK, $content, self::CLOSERS[$content], $depth)
                : new CssNode(CssNodeType::DELIMITER, $content),
        };
    }

    /**
     * Reads component values up to a closing character or the end of the text.
     *
     * @param string|null $closer Character that ends the content, or `null` for the top level.
     * @param int $depth Number of levels that can still be opened.
     *
     * @return array Component values, and whether the closing character was found.
     *
     * @phpstan-return array{list<CssNode>, bool}
     */
    private function nodes(string|null $closer, int $depth): array
    {
        $nodes = [];

        while (preg_match(self::TOKEN, $this->css, $token, offset: $this->offset) === 1) {
            $text = $token[0] ?? '';

            $this->offset += strlen($text);

            if ($text === $closer) {
                return [$nodes, true];
            }

            $node = $this->node($token, $depth);

            if ($node !== null) {
                $nodes[] = $node;
            }
        }

        // An exhausted PCRE limit also ends the loop, and what follows must not be read as if it were absent.
        if ($this->offset < strlen($this->css)) {
            $nodes[] = new CssNode(CssNodeType::INVALID);
        }

        return [
            $nodes,
            false,
        ];
    }

    /**
     * Creates a node from a string with its quotes.
     */
    private static function quoted(CssNodeType $type, string $string): CssNode
    {
        return new CssNode(
            $type,
            CssEscape::decode(substr($string, 1, -1)),
        );
    }
}
