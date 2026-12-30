<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\benchmarks\support;

use InvalidArgumentException;
use uiawesome\html\purifier\Policy;
use uiawesome\html\purifier\Purifier;
use UnexpectedValueException;

use function array_keys;
use function explode;
use function htmlspecialchars;
use function implode;
use function sprintf;
use function str_repeat;
use function str_starts_with;

use const ENT_NOQUOTES;

/**
 * Deterministic markup shared by the Tally and PHPBench suites.
 *
 * Every document is built from fixed arithmetic, without randomness or the clock, so each run measures the same bytes.
 * The benchmarks call only {@see Purifier::purify()} and {@see Purifier::purifyDocument()}, the stable entry points,
 * and each document stresses one stage: the fixed cost of a call, the rebuild of rich text, tables, inline styles and
 * their cache, URLs, the discarding of unsafe markup, the text that needs no parser, the parser guard, the
 * document mode, a comment that needs a second pass, and the many short fragments of a page of widgets.
 *
 * {@see verify()} checks once per case, outside the measured region, that the document still takes the intended
 * branch by comparing the result with the exact expected markup. {@see unchecked()} gives every measured call its own
 * copy of the document, so that no call reuses a validity mark that PHP stored on the string.
 */
final class Corpus
{
    /**
     * Expected outcome: the purifier removes the handlers, the unsafe link and style, and the script of each block.
     */
    private const string CLEANED = 'cleaned';
    /**
     * Expected outcome: the purifier removes the unsafe markup and keeps one paragraph of each block.
     */
    private const string DISCARDED = 'discarded';
    /**
     * Expected outcome: the parser guard refuses the markup and the purifier returns its source as text.
     */
    private const string ESCAPED = 'escaped';
    /**
     * Expected outcome: the purifier returns the markup unchanged.
     */
    private const string KEPT = 'kept';
    /**
     * Expected outcome of each document, keyed by its name.
     *
     * @var array<string, string>
     */
    private const array OUTCOMES = [
        'article' => self::KEPT,
        'comment' => self::KEPT,
        'discarded-markup' => self::DISCARDED,
        'document' => self::KEPT,
        'guarded-markup' => self::ESCAPED,
        'inline-styles' => self::KEPT,
        'links' => self::KEPT,
        'long-article' => self::KEPT,
        'plain-text' => self::KEPT,
        'repeated-styles' => self::KEPT,
        'table' => self::KEPT,
        'unsafe-comment' => self::CLEANED,
        'widget-labels' => self::KEPT,
    ];

    /**
     * Builds a document of the corpus.
     *
     * @param string $name Document name from {@see documentNames()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     *
     * @return string Document bytes.
     */
    public static function document(string $name): string
    {
        return match ($name) {
            'article' => self::article(12),
            'comment' => self::article(1),
            'discarded-markup' => self::discarded(60),
            'document' => '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Report</title>'
                . "<style>p { margin: 0 }\n.note { color: #06c }</style></head><body class=\"page\">"
                . self::article(6) . '</body></html>',
            'guarded-markup' => self::guarded(20_000, 5_000),
            'inline-styles' => self::styles(120, false),
            'links' => self::links(120),
            'long-article' => self::article(96),
            'plain-text' => str_repeat('Plain words without any markup, repeated to fill a long comment. ', 400),
            'repeated-styles' => self::styles(120, true),
            'table' => self::table(150),
            'unsafe-comment' => self::unsafe(6),
            'widget-labels' => self::labels(60),
            default => throw new InvalidArgumentException(
                "Unknown document '{$name}'.",
            ),
        };
    }

    /**
     * Returns the names of the documents, in the order of {@see OUTCOMES}.
     *
     * @return array Document names.
     *
     * @phpstan-return list<string>
     */
    public static function documentNames(): array
    {
        return array_keys(self::OUTCOMES);
    }

    /**
     * Returns the purifier that a document is measured with.
     *
     * The whole document keeps its style sheet, which needs a policy of its own; every other document uses the
     * default policy.
     *
     * @param string $name Document name from {@see documentNames()}.
     *
     * @return Purifier Purifier to reuse for every call of the case.
     */
    public static function purifier(string $name): Purifier
    {
        return $name === 'document'
            ? new Purifier(new Policy()->withStyleBlocks())
            : new Purifier();
    }

    /**
     * Purifies a document through the entry point of its case.
     *
     * @param Purifier $purifier Purifier from {@see purifier()}.
     * @param string $name Document name from {@see documentNames()}.
     * @param string $html Document bytes.
     *
     * @return string Purified markup.
     */
    public static function purify(Purifier $purifier, string $name, string $html): string
    {
        if ($name === 'widget-labels') {
            $labels = [];

            foreach (explode("\n", $html) as $label) {
                $labels[] = $purifier->purify($label);
            }

            return implode("\n", $labels);
        }

        return $name === 'document'
            ? $purifier->purifyDocument($html)
            : $purifier->purify($html);
    }

    /**
     * Returns a copy of a document that PHP has not validated as UTF-8 yet.
     *
     * @param string $html Document bytes, not empty.
     *
     * @return string Equal bytes in a new string.
     */
    public static function unchecked(string $html): string
    {
        $copy = $html;
        $copy[0] = $html[0];

        return $copy;
    }

    /**
     * Checks that a document takes the branch its case measures.
     *
     * @param string $name Document name from {@see documentNames()}.
     * @param string $html Document bytes from {@see document()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     * @throws UnexpectedValueException if the purifier returns other markup than the case expects.
     */
    public static function verify(string $name, string $html): void
    {
        $expected = match (self::OUTCOMES[$name] ?? throw new InvalidArgumentException("Unknown document '{$name}'.")) {
            self::CLEANED => self::unsafeResult(6),
            self::DISCARDED => self::discardedResult(60),
            self::ESCAPED => htmlspecialchars($html, ENT_NOQUOTES),
            default => $html,
        };

        $purifier = self::purifier($name);

        if (self::purify($purifier, $name, $html) !== $expected) {
            throw new UnexpectedValueException(
                "Document '{$name}' no longer takes the intended branch.",
            );
        }

        if (self::OUTCOMES[$name] === self::ESCAPED && !str_starts_with($purifier->purify(self::guarded(20, 5)), '<p>')) {
            throw new UnexpectedValueException(
                "The control of document '{$name}' is no longer purified.",
            );
        }
    }

    /**
     * Builds rich text the default policy keeps as written: headings, paragraphs, lists, figures, code and quotes.
     */
    private static function article(int $sections): string
    {
        $html = '';

        for ($i = 1; $i <= $sections; $i++) {
            $html .= sprintf(
                '<h2>Section %1$d</h2><p>Paragraph %1$d with <strong>bold</strong>, <em>emphasis</em> and a '
                . '<a href="https://example.com/page/%1$d">link</a>.</p><ul><li>First item %1$d</li><li>Second item'
                . '</li></ul><figure><img src="/uploads/photo-%1$d.jpg" alt="Photo %1$d" width="640" height="480">'
                . '<figcaption>Caption %1$d</figcaption></figure><pre><code class="language-php">echo %1$d;</code>'
                . '</pre><blockquote><p>Quote %1$d</p></blockquote>',
                $i,
            );
        }

        return $html;
    }

    /**
     * Builds an editor export made mostly of markup that the default policy removes.
     */
    private static function discarded(int $blocks): string
    {
        $html = '';

        for ($i = 1; $i <= $blocks; $i++) {
            $html .= sprintf(
                '<script>var message = "tracking call number %1$d"; track(%1$d);</script><style>.x%1$d{color:red}'
                . '</style><svg viewBox="0 0 10 10"><path d="M0 0L10 10"/></svg><iframe src="https://example.com/%1$d">'
                . '</iframe><!-- comment %1$d --><p onclick="track(%1$d)" data-editor="%1$d">kept %1$d</p>',
                $i,
            );
        }

        return $html;
    }

    /**
     * Returns the markup that the default policy leaves of {@see discarded()}.
     */
    private static function discardedResult(int $blocks): string
    {
        $html = '';

        for ($i = 1; $i <= $blocks; $i++) {
            $html .= "<p>kept {$i}</p>";
        }

        return $html;
    }

    /**
     * Builds markup whose open formatting element the parser would copy into every following paragraph.
     */
    private static function guarded(int $titleLength, int $paragraphs): string
    {
        return '<p><b title="' . str_repeat('a', $titleLength) . '">' . str_repeat('<p>x', $paragraphs);
    }

    /**
     * Builds the short fragments of a page of widgets, one per line: button texts, badges and plain labels.
     */
    private static function labels(int $widgets): string
    {
        $labels = [];

        for ($i = 1; $i <= $widgets; $i++) {
            $labels[] = match ($i % 3) {
                0 => "<strong>Save {$i}</strong> changes",
                1 => "Item {$i} <span class=\"badge\">new</span>",
                default => "Cancel {$i}",
            };
        }

        return implode("\n", $labels);
    }

    /**
     * Builds paragraphs with links and images whose URLs differ.
     */
    private static function links(int $paragraphs): string
    {
        $html = '';

        for ($i = 1; $i <= $paragraphs; $i++) {
            $html .= sprintf(
                '<p><a href="https://example.com/a/%1$d?b=%1$d&amp;c=2">Link %1$d</a> <a href="/local/%1$d#top">Local'
                . '</a> <a href="mailto:user%1$d@example.com">Mail</a> <img src="/img/%1$d.png" srcset="/img/%1$d.png 1x,'
                . ' /img/%1$d-2x.png 2x" alt=""></p>',
                $i,
            );
        }

        return $html;
    }

    /**
     * Builds paragraphs with a `style` attribute, with the same declarations in each or a color of its own.
     */
    private static function styles(int $paragraphs, bool $repeated): string
    {
        $html = '';

        for ($i = 1; $i <= $paragraphs; $i++) {
            $html .= sprintf(
                '<p style="color: #%06x; margin: 4px 8px; font-size: 14px; text-align: center">Styled %d</p>',
                $repeated ? 0x336699 : ($i * 7_919) % 0xffffff,
                $i,
            );
        }

        return $html;
    }

    /**
     * Builds a table with a caption, a header and rows of four cells.
     */
    private static function table(int $rows): string
    {
        $html = '<table><caption>Report</caption><thead><tr><th scope="col">Name</th><th scope="col">Value</th>'
            . '<th scope="col">Unit</th><th scope="col">Note</th></tr></thead><tbody>';

        for ($i = 1; $i <= $rows; $i++) {
            $html .= "<tr><td>Row {$i}</td><td>{$i}</td><td>kg</td><td colspan=\"1\">Note {$i}</td></tr>";
        }

        return $html . '</tbody></table>';
    }

    /**
     * Builds a short comment whose paragraphs carry a handler, an unsafe style and link, and a script.
     */
    private static function unsafe(int $paragraphs): string
    {
        $html = '';

        for ($i = 1; $i <= $paragraphs; $i++) {
            $html .= sprintf(
                '<p onclick="track(%1$d)" style="position: fixed; color: #c00">Unsafe %1$d <a href="javascript:x()">'
                . 'link</a></p><script>track(%1$d)</script>',
                $i,
            );
        }

        return $html;
    }

    /**
     * Returns the markup that the default policy leaves of {@see unsafe()}.
     */
    private static function unsafeResult(int $paragraphs): string
    {
        $html = '';

        for ($i = 1; $i <= $paragraphs; $i++) {
            $html .= "<p style=\"color: #c00\">Unsafe {$i} <a>link</a></p>";
        }

        return $html;
    }
}
