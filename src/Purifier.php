<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use Closure;
use LogicException;
use uiawesome\html\purifier\exception\Message;

use function htmlspecialchars;
use function preg_match;
use function strlen;

/**
 * Turns untrusted HTML into safe HTML that keeps only what a {@see Policy} allows.
 *
 * The markup is parsed with the HTML5 parser of PHP and rebuilt element by element in a new document, so nothing that
 * the policy does not name can reach the output. The output is parsed and rebuilt again until it no longer changes,
 * which makes a second call return the same bytes. Instances are immutable and can be reused.
 */
final readonly class Purifier
{
    /**
     * Number of times that the markup is rebuilt while it changes.
     */
    private const int MAX_PASSES = 8;
    /**
     * Tag that {@see purifyDocument()} does not write around plain text.
     */
    private const string OTHER_TAG = '~<(?!!DOCTYPE|/?(?:body|head|html|meta|title)[ >])~';
    /**
     * Character that the parser or the serializer changes in text. Any other text is its own safe form, unless it is
     * not valid UTF-8, for which the pattern fails.
     */
    private const string SPECIAL_CHARACTER = '~[\0\r&<>\x{A0}]~u';

    /**
     * Creates a purifier for one policy, which accepts rich text by default.
     *
     * @param Policy $policy Elements, attributes and values to keep.
     */
    public function __construct(private Policy $policy = new Policy()) {}

    /**
     * Returns the safe form of an HTML fragment.
     *
     * The input is read as UTF-8; invalid bytes become U+FFFD. Never fails on untrusted markup. A second call returns
     * the result unchanged.
     *
     * The result is the source as escaped text if the markup or its safe form is longer than
     * {@see Policy::withMaxLength()} allows, or is built to exhaust the parser.
     *
     * @param string $html Untrusted markup, as it would appear inside `<body>`.
     *
     * @throws LogicException If the policy keeps `<style>` elements without a scope.
     *
     * @return string Safe markup for the content of an element such as `<div>`.
     */
    public function purify(string $html): string
    {
        if ($this->policy->allowsElement('style') && $this->policy->styleScope === '') {
            throw new LogicException(
                Message::STYLE_SCOPE_REQUIRED->getMessage(),
            );
        }

        return preg_match(self::SPECIAL_CHARACTER, $html) === 0
            ? $html
            : $this->stabilize(
                $html,
                static fn(Rebuilder $rebuilder, string $markup): string => $rebuilder->fragment($markup),
            );
    }

    /**
     * Returns the safe form of a whole HTML document.
     *
     * The result has a `<!DOCTYPE html>`, the UTF-8 character set, the title, and the `lang` and `dir` attributes of
     * the root element. The body keeps the global attributes of the policy. The input is read as UTF-8, whatever
     * character set it declares. What {@see purify()} states about invalid bytes, a second call and limits applies here
     * as well.
     *
     * @param string $html Untrusted document. Missing parts are added.
     *
     * @return string Safe document.
     */
    public function purifyDocument(string $html): string
    {
        return $this->stabilize(
            $html,
            static fn(Rebuilder $rebuilder, string $markup): string => $rebuilder->document($markup),
        );
    }

    /**
     * Returns whether the parser can read the markup within the limits.
     *
     * Text without elements is cheap to parse and has no maximum length, so the escaped source is always accepted, also
     * as the body of a document.
     */
    private function accepts(string $markup): bool
    {
        return (strlen($markup) <= $this->policy->maxLength || preg_match(self::OTHER_TAG, $markup) === 0)
            && !ParserLoad::isExcessive($markup);
    }

    /**
     * Rebuilds the markup until parsing it again gives the same result.
     *
     * A browser does not always read serialized markup as the tree that it was written from. Only markup that survives
     * another pass is returned, so the browser cannot find an element that the policy did not check. Markup that still
     * changes after the last pass is reduced to its text.
     *
     * @phpstan-param Closure(Rebuilder, string): string $rebuild
     */
    private function stabilize(string $html, Closure $rebuild): string
    {
        $markup = $html;
        $rebuilder = new Rebuilder($this->policy);

        for ($pass = 0; $pass < self::MAX_PASSES; ++$pass) {
            // The safe form can be larger than its source, so it has to be accepted as well.
            $markup = $this->accepts($markup) ? $markup : htmlspecialchars($html);

            $output = $rebuild($rebuilder, $markup);

            if ($output === $markup) {
                return $output;
            }

            $markup = $output;
        }

        // The first pass removes the elements, and the second one normalizes the line breaks of the text.
        $rebuilder = new Rebuilder($this->policy->withOnlyElements());

        return $rebuild($rebuilder, $rebuild($rebuilder, $markup));
    }
}
