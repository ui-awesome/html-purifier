<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\html\purifier\exception\Message;
use uiawesome\html\purifier\tests\provider\CssProvider;
use uiawesome\html\purifier\{Css, Url, UrlKind};

use function array_column;
use function setlocale;
use function sprintf;
use function str_repeat;
use function strlen;
use function strtoupper;

/**
 * Unit tests for the declaration lists and the configuration of {@see Css}.
 *
 * {@see CssProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class CssTest extends TestCase
{
    /**
     * Documented input and output limit, written out so that a changed limit fails these tests.
     */
    private const int MAX_BYTES = 131_072;

    /**
     * Locale that was active before the test.
     */
    private string $locale = 'C';

    #[DataProviderExternal(CssProvider::class, 'defaultProperties')]
    public function testAcceptsEveryDefaultProperty(string $property, string $value): void
    {
        $css = new Css();

        self::assertSame(
            "{$property}: {$value}",
            $css->declarations("{$property}:{$value}"),
            'A valid value must survive.',
        );
        self::assertSame(
            "{$property}: {$value}",
            $css->declarations(strtoupper($property) . ":{$value};"),
            'The property name must be written in lowercase.',
        );
        self::assertSame(
            '',
            $css->withoutProperties([$property])->declarations("{$property}:{$value}"),
            'A removed property must be dropped.',
        );
    }

    #[DataProviderExternal(CssProvider::class, 'optionalProperties')]
    public function testAcceptsOptionalPropertiesOnRequest(string $property, string $value): void
    {
        $css = new Css();

        self::assertSame(
            '',
            $css->declarations("{$property}:{$value}"),
            'The property must be dropped by default.',
        );
        self::assertSame(
            "{$property}: {$value}; color: red",
            $css->withAddedProperties([$property])->declarations("{$property}:{$value};color:red"),
            'The property must be added to the defaults.',
        );
        self::assertSame(
            "{$property}: {$value}",
            $css->withProperties([$property])->declarations("{$property}:{$value};color:red"),
            'The property must replace the defaults.',
        );
    }

    public function testConfigurationReturnsNewInstances(): void
    {
        $css = new Css();

        $style = '--x: 1px; background: url(a.png); color: red !important; top: 0';

        $css->withAddedProperties(['top']);
        $css->withCustomProperties();
        $css->withImportant();
        $css->withoutProperties(['color']);
        $css->withProperties([]);
        $css->withUrls();

        self::assertSame(
            'color: red',
            $css->declarations($style),
            'The original instance must keep its configuration.',
        );
        self::assertSame(
            '--x: 1px; background: url("a.png"); color: red !important; top: 0',
            $css
                ->withAddedProperties(['top'])
                ->withCustomProperties()
                ->withImportant()
                ->withUrls()
                ->declarations($style),
            'Options must accumulate.',
        );
        self::assertSame(
            'color: red',
            $css
                ->withCustomProperties()
                ->withCustomProperties(false)
                ->withImportant()
                ->withImportant(false)
                ->withUrls()
                ->withUrls(false)
                ->declarations($style),
            'Each option must be reversible.',
        );
    }

    #[DataProviderExternal(CssProvider::class, 'customProperties')]
    public function testCustomProperties(string $style, string $expected): void
    {
        self::assertSame(
            $expected,
            new Css()->withCustomProperties()->declarations($style),
            'Only safe references and values must survive.',
        );
    }

    #[DataProviderExternal(CssProvider::class, 'declarations')]
    public function testDeclarations(string $style, string $expected): void
    {
        $css = new Css();

        self::assertSame(
            $expected,
            $css->declarations($style),
            'Exactly the valid declarations must survive.',
        );
        self::assertSame(
            $expected,
            $css->declarations($expected),
            'The result must be stable.',
        );
    }

    public function testDefaultPropertiesHaveOneCaseEach(): void
    {
        self::assertSame(
            Css::DEFAULT_PROPERTIES,
            array_column(CssProvider::defaultProperties(), 0),
            'The list must be sorted and every property needs a valid value.',
        );
    }

    #[DataProviderExternal(CssProvider::class, 'important')]
    public function testImportant(string $style, string $expected): void
    {
        self::assertSame(
            $expected,
            new Css()->withCustomProperties()->withImportant()->declarations($style),
            'The flag must follow a valid value.',
        );
    }

    public function testInputLimitCountsBytes(): void
    {
        $css = new Css();

        $style = 'color: red;' . str_repeat(' ', self::MAX_BYTES - 11);

        self::assertSame(
            'color: red',
            $css->declarations($style),
            'Input at the limit must be read.',
        );
        self::assertSame(
            '',
            $css->declarations($style . ' '),
            'Input over the limit must be dropped.',
        );
    }

    public function testKeepsDeprecatedSystemColors(): void
    {
        foreach (
            [
                'activeborder',
                'activecaption',
                'appworkspace',
                'background',
                'buttonborder',
                'buttonface',
                'buttonhighlight',
                'buttonshadow',
                'buttontext',
                'captiontext',
                'graytext',
                'highlight',
                'highlighttext',
                'inactiveborder',
                'inactivecaption',
                'inactivecaptiontext',
                'infobackground',
                'infotext',
                'menu',
                'menutext',
                'scrollbar',
                'threeddarkshadow',
                'threedface',
                'threedhighlight',
                'threedlightshadow',
                'threedshadow',
                'window',
                'windowframe',
                'windowtext',
            ] as $color
        ) {
            self::assertSame(
                "color: {$color}; border: 1px solid {$color}",
                new Css()->declarations("color: {$color}; border: 1px solid {$color}"),
                "Color '{$color}' must be kept.",
            );
        }
    }

    public function testNumbersDoNotDependOnTheLocale(): void
    {
        // The assertions hold with or without the locale, which not every host has installed.
        setlocale(LC_ALL, ['de_DE.UTF-8', 'de_DE.utf8', 'es_ES.UTF-8', 'fr_FR.UTF-8']);

        self::assertSame(
            'width: .5208in; line-height: 1.5; margin: 0.0 -0.5px',
            new Css()->declarations(
                'width:.5208in; width:abcpx; margin:1e999px; height:--5px; width:,5px;'
                    . ' line-height:1.5; margin:0.0 -0.5px',
            ),
            'Numbers must be written as in the input.',
        );
    }

    public function testOutputStopsAtTheLimit(): void
    {
        // Each `<` grows from one to four bytes, and the two complete declarations fill the limit exactly.
        $css = new Css();

        $input = 'content: "' . str_repeat('<', 16_381) . '"';
        $output = 'content: "' . str_repeat('\3c ', 16_381) . '"';

        self::assertSame(
            self::MAX_BYTES,
            strlen("{$output}; {$output}"),
            'The expected result must be as long as the limit.',
        );
        self::assertSame(
            "{$output}; {$output}",
            $css->declarations("{$input}; {$input}; order: 1"),
            'Declarations must be kept while they fit.',
        );
        self::assertSame(
            "{$output}; {$output}",
            $css->declarations("{$output}; {$output}"),
            'The result must be usable as input.',
        );
        self::assertSame(
            $output,
            $css->declarations("{$input}; 1; {$input} <; {$input}, a; order: 1"),
            'Nothing can follow the first declaration that does not fit.',
        );
    }

    #[DataProviderExternal(CssProvider::class, 'invalidNames')]
    public function testThrowInvalidArgumentExceptionForAddedPropertyName(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::CSS_PROPERTY_NOT_ACCEPTABLE->getMessage($name),
        );

        new Css()->withAddedProperties(['color', $name]);
    }

    #[DataProviderExternal(CssProvider::class, 'invalidNames')]
    public function testThrowInvalidArgumentExceptionForPropertyName(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::CSS_PROPERTY_NOT_ACCEPTABLE->getMessage($name),
        );

        new Css()->withProperties([$name]);
    }

    #[DataProviderExternal(CssProvider::class, 'invalidNames')]
    public function testThrowInvalidArgumentExceptionForRemovedPropertyName(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::CSS_PROPERTY_NOT_ACCEPTABLE->getMessage($name),
        );

        new Css()->withoutProperties([$name]);
    }

    public function testUrlPolicyAppliesToResources(): void
    {
        $url = new Url()->withAllowedHosts(['cdn.example.com'], UrlKind::RESOURCE);
        $css = new Css($url)->withUrls();

        self::assertSame(
            'background: url("https://cdn.example.com/a.png")',
            $css->declarations(
                'background: url(https://cdn.example.com/a.png); background: url(https://evil.example/a.png)',
            ),
            'Only accepted hosts must survive.',
        );
    }

    #[DataProviderExternal(CssProvider::class, 'urls')]
    public function testUrls(string $style, string $expected): void
    {
        self::assertSame(
            $expected,
            new Css()->withUrls()->declarations($style),
            'Only accepted URLs in image properties must survive.',
        );
        self::assertSame(
            '',
            new Css()->declarations($style),
            sprintf('No URL can survive by default: %s', $style),
        );
    }

    protected function setUp(): void
    {
        $this->locale = (string) setlocale(LC_ALL, '0');
    }

    protected function tearDown(): void
    {
        setlocale(LC_ALL, $this->locale);
    }
}
