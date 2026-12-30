<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use Dom\{Element, HTMLDocument, XMLDocument};
use PHPUnit\Framework\Attributes\{Group, TestWith};
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use uiawesome\html\purifier\{Policy, Rebuilder, SvgIcons};

use function str_repeat;

/**
 * Unit tests for the limits of {@see SvgIcons}.
 */
#[Group('html-purifier')]
final class SvgIconsTest extends TestCase
{
    #[TestWith([1, 32, true])]
    #[TestWith([1, 33, false])]
    #[TestWith([2, 33, true])]
    public function testAcceptsIconsUntilTheyHaveGrownTooMuch(int $maxLength, int $elements, bool $isAccepted): void
    {
        $icons = new SvgIcons($maxLength);

        self::assertNotNull(
            $icons->sanitize(self::icon(self::growing($elements))),
            'The first icon must be accepted.',
        );
        self::assertSame(
            $isAccepted,
            $icons->sanitize(self::icon('<svg></svg>')) !== null,
            'Five bytes for each byte of the limit are the maximum.',
        );
    }

    #[TestWith([64, true])]
    #[TestWith([65, false])]
    public function testChecksTheDepthThatPhpWritesRecursively(int $depth, bool $isAccepted): void
    {
        $icon = self::icon('<svg><g></g>' . str_repeat('<g>', $depth) . str_repeat('</g>', $depth) . '</svg>');

        // The sanitizer rejects both, so the limit cannot be seen from outside.
        self::assertSame(
            $isAccepted,
            new ReflectionMethod(SvgIcons::class, 'canBeWritten')->invoke(null, $icon),
            'Only the elements below the icon count.',
        );
    }

    public function testCountsTheGrowthOfAllIconsAndPasses(): void
    {
        $rebuilder = new Rebuilder(new Policy()->withMaxLength(1)->withSvgIcons());

        $grown = '<svg>' . str_repeat('<g fill="red"></g>', 30) . '</svg>';

        self::assertSame(
            "{$grown}<svg></svg>{$grown}",
            $rebuilder->fragment(self::growing(30) . '<svg></svg>' . self::growing(30)),
            'Three bytes do not exceed the limit.',
        );
        self::assertSame(
            '',
            $rebuilder->fragment('<svg></svg>'),
            'Six bytes exceed the limit.',
        );
    }

    public function testRejectsElementOfAnotherKindOfDocument(): void
    {
        $icon = XMLDocument::createFromString('<svg xmlns="http://www.w3.org/2000/svg"/>')->documentElement;

        self::assertNotNull(
            $icon,
            'The document must have a root element.',
        );
        self::assertNull(
            new SvgIcons(1)->sanitize($icon),
            'Only markup that an HTML parser has read is expected.',
        );
    }

    public function testReturnsRootOfNewDocument(): void
    {
        $source = self::icon('<svg><title>a</title></svg>');

        $icon = new SvgIcons(1)->sanitize($source);

        self::assertNotNull(
            $icon,
            'The icon must be accepted.',
        );
        self::assertNotSame(
            $source->ownerDocument,
            $icon->ownerDocument,
            'Nothing of the source may be moved.',
        );
        self::assertFalse(
            $icon->hasAttribute('xmlns'),
            'HTML needs no namespace declaration.',
        );
        self::assertSame(
            'a',
            $icon->textContent,
            'The label must stay.',
        );
    }

    /**
     * Returns an icon that is `$elements - 27` bytes longer when its class rule has become an attribute.
     */
    private static function growing(int $elements): string
    {
        return '<svg><style>.a{fill:red}</style>' . str_repeat('<g class="a"></g>', $elements) . '</svg>';
    }

    private static function icon(string $html): Element
    {
        $icon = HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('svg');

        self::assertNotNull(
            $icon,
            'The markup must hold an icon.',
        );

        return $icon;
    }
}
