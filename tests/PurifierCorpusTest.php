<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use Closure;
use Dom\{Comment, Element, HTMLDocument, ProcessingInstruction, Text};
use PHPUnit\Framework\Attributes\{CoversNothing, DataProviderExternal, Group};
use uiawesome\html\purifier\{ParserLoad, Policy, Purifier};
use uiawesome\html\purifier\tests\provider\PurifierSecurityProvider;
use uiawesome\html\purifier\tests\support\TestCase;

use function explode;
use function in_array;
use function preg_match;
use function strtolower;

/**
 * Property tests for {@see Purifier}: the rules that no output can break, for the inputs of every provider.
 *
 * They run the whole package for each input, so they do not count as coverage.
 *
 * {@see PurifierSecurityProvider} for test case data providers.
 */
#[CoversNothing]
#[Group('html-purifier')]
final class PurifierCorpusTest extends TestCase
{
    /**
     * Pattern of the attributes that the elements of an icon can have.
     */
    private const string ICON_ATTRIBUTES = '~\A(?:aria-(?:hidden|label)|clip-rule|c[xy]|d|fill(?:-opacity|-rule)?|focusable'
        . '|height|opacity|pathLength|points|preserveAspectRatio|r[xy]?|role|stroke(?:-[a-z]+)?|transform'
        . '|vector-effect|version|viewBox|width|[xy][12]?)\z~';
    /**
     * Elements that an icon can hold.
     */
    private const array ICON_ELEMENTS = [
        'circle',
        'desc',
        'ellipse',
        'g',
        'line',
        'path',
        'polygon',
        'polyline',
        'rect',
        'svg',
        'title',
    ];
    /**
     * Attributes whose value is a URL, or a list of URLs.
     */
    private const array URL_ATTRIBUTES = [
        'action',
        'cite',
        'formaction',
        'href',
        'poster',
        'src',
        'srcset',
    ];

    /**
     * @param Closure(Policy): Policy $configure
     */
    #[DataProviderExternal(PurifierSecurityProvider::class, 'policies')]
    public function testEveryDocumentIsSafeAndStable(Closure $configure): void
    {
        $policy = $configure(new Policy());

        $purifier = new Purifier($policy);

        foreach (PurifierSecurityProvider::inputs() as $html) {
            $output = $purifier->purifyDocument($html);

            self::assertSame(
                $output,
                $purifier->purifyDocument($output),
                "Second pass changed the result of: {$html}",
            );
            self::assertSafe(
                $output,
                $policy,
                $html,
            );
        }
    }

    /**
     * @param Closure(Policy): Policy $configure
     */
    #[DataProviderExternal(PurifierSecurityProvider::class, 'policies')]
    public function testEveryFragmentIsSafeAndStable(Closure $configure): void
    {
        $policy = $configure(new Policy());

        $purifier = new Purifier($policy);

        foreach (PurifierSecurityProvider::inputs() as $html) {
            $output = $purifier->purify($html);

            self::assertSame(
                $output,
                $purifier->purify($output),
                "Second pass changed the result of: {$html}",
            );
            self::assertSafe(
                $output,
                $policy,
                $html,
            );
        }
    }

    /**
     * Asserts the rules that no output can break, whatever the policy keeps.
     */
    private static function assertSafe(string $output, Policy $policy, string $html): void
    {
        self::assertSame(
            1,
            preg_match('~~u', $output),
            "Invalid UTF-8 in the result of: {$html}",
        );
        self::assertFalse(
            ParserLoad::isExcessive($output),
            "Output that is not cheap to parse, from: {$html}",
        );

        $document = HTMLDocument::createFromString($output, LIBXML_NOERROR, 'UTF-8');

        foreach ($document->querySelectorAll('*') as $element) {
            $name = $element->localName;

            if ($element->namespaceURI === 'http://www.w3.org/2000/svg') {
                self::assertSafeIcon(
                    $element,
                    $policy,
                    $html,
                );

                continue;
            }

            self::assertSame(
                'http://www.w3.org/1999/xhtml',
                $element->namespaceURI,
                "Foreign element from: {$html}",
            );
            self::assertTrue(
                in_array($name, ['body', 'head', 'html', 'meta', 'title'], true) || $policy->allowsElement($name),
                "Element '{$name}' is not allowed, from: {$html}",
            );

            foreach ($element->attributes as $attribute) {
                self::assertSame(
                    1,
                    preg_match('~\A(?!on|srcdoc\z|xmlns\z|is\z)[a-z][a-z0-9_.-]*\z~', $attribute->name),
                    "Attribute '{$attribute->name}' is not allowed, from: {$html}",
                );

                if (in_array($attribute->name, self::URL_ATTRIBUTES, true)) {
                    foreach (explode(', ', strtolower($attribute->value)) as $url) {
                        self::assertSame(
                            1,
                            preg_match('~\A(?:(?:https?|mailto|sms|tel):|[^:]*\z|[^:]*[/?\#])~', $url),
                            "URL '{$url}' is not allowed, from: {$html}",
                        );
                    }
                }
            }

            foreach ($element->childNodes as $node) {
                self::assertFalse(
                    $node instanceof Comment || $node instanceof ProcessingInstruction,
                    "Comment or instruction from: {$html}",
                );
            }
        }
    }

    /**
     * Asserts the rules for an element of an icon: only its labels have text, and nothing in it is read as HTML.
     */
    private static function assertSafeIcon(Element $element, Policy $policy, string $html): void
    {
        $name = $element->localName;

        self::assertTrue(
            $policy->allowsElement('svg') && in_array($name, self::ICON_ELEMENTS, true),
            "Element '{$name}' of an icon is not allowed, from: {$html}",
        );

        foreach ($element->attributes as $attribute) {
            self::assertSame(
                1,
                preg_match(self::ICON_ATTRIBUTES, $attribute->name),
                "Attribute '{$attribute->name}' of an icon is not allowed, from: {$html}",
            );
        }

        foreach ($element->childNodes as $node) {
            self::assertTrue(
                in_array($name, ['desc', 'title'], true)
                    ? $node instanceof Text
                    : $node instanceof Element && $node->namespaceURI === $element->namespaceURI,
                "Other content in an icon, from: {$html}",
            );
        }
    }
}
