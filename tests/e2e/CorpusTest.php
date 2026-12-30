<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\e2e;

use Dom\{Element, HTMLDocument};
use PHPUnit\Framework\Attributes\{CoversNothing, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\html\purifier\tests\e2e\support\{Browser, Corpus};
use uiawesome\html\purifier\tests\provider\PurifierSvgProvider;
use uiawesome\html\purifier\{Css, Policy, Purifier, Url};

use function count;
use function dirname;
use function explode;
use function htmlspecialchars;
use function in_array;
use function preg_match;
use function preg_replace;
use function str_contains;
use function str_starts_with;

use const LIBXML_NOERROR;

/**
 * End-to-end tests for {@see Purifier} against the samples of the OWASP XSS Filter Evasion Cheat Sheet.
 *
 * Every sample is purified as a fragment and as a document, with the default policy and with every feature on, also as
 * the content and the label of an SVG icon. The checks are the absence of script carriers, a stable second pass and what
 * headless Chrome runs. {@see Corpus} downloads the samples and {@see Browser} drives Chrome.
 *
 * {@see PurifierSvgProvider} for the icons that are purified as well.
 */
#[CoversNothing]
#[Group('e2e')]
final class CorpusTest extends TestCase
{
    /**
     * Elements that no output may contain, whatever the policy.
     */
    private const array FORBIDDEN_ELEMENTS = [
        'applet',
        'base',
        'embed',
        'frame',
        'frameset',
        'link',
        'math',
        'noscript',
        'object',
        'script',
        'svg',
        'template',
    ];
    /**
     * Attributes that no element of an icon may have.
     */
    private const array FORBIDDEN_ICON_ATTRIBUTES = [
        'class',
        'href',
        'id',
        'style',
        'xlink:href',
        'xmlns',
    ];
    /**
     * Elements that an icon may hold where the policy keeps icons.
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
     * Attributes whose value is a URL.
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
     * @phpstan-var list<string>
     */
    private static array $inputs = [];
    /**
     * @phpstan-var list<array{label: string, document: bool, icons: bool, markup: string}>
     */
    private static array $outputs = [];
    /**
     * @phpstan-var array<string, Purifier>
     */
    private static array $purifiers = [];

    public static function setUpBeforeClass(): void
    {
        self::$inputs = Corpus::inputs(self::directory());

        $everything = new Policy()
            ->withForms()
            ->withIds()
            ->withDataAttributes()
            ->withIframes('www.youtube.com')
            ->withStyleBlocks('.e2e')
            ->withSvgIcons()
            ->withUrl(new Url()->withDataImages())
            ->withCss(
                new Css()
                    ->withUrls()
                    ->withImportant()
                    ->withCustomProperties()
                    ->withAddedProperties(['position', 'top', 'left', 'z-index']),
            );

        self::$purifiers = [
            'default' => new Purifier(),
            'everything' => new Purifier($everything),
        ];

        foreach (self::$purifiers as $name => $purifier) {
            foreach ([...self::$inputs, ...self::icons()] as $index => $input) {
                self::$outputs[] = [
                    'label' => "{$name}/fragment/{$index}",
                    'document' => false,
                    'icons' => $name === 'everything',
                    'markup' => $purifier->purify($input),
                ];
                self::$outputs[] = [
                    'label' => "{$name}/document/{$index}",
                    'document' => true,
                    'icons' => $name === 'everything',
                    'markup' => $purifier->purifyDocument($input),
                ];
            }
        }
    }

    public function testChromeRunsNoScriptOfTheOutput(): void
    {
        $binary = Browser::binary();

        if ($binary === null) {
            self::markTestSkipped(
                'Chrome was not found. Install it or set CHROME_BIN.',
            );
        }

        $findings = Browser::load($binary, self::$outputs, self::directory());

        self::assertSame(
            count(self::$outputs),
            $findings['loaded'],
            'Every output must be loaded.',
        );
        self::assertSame(
            [Browser::CONTROL],
            $findings['calls'],
            'Only the control may run a script.',
        );
        self::assertSame(
            [],
            $findings['carriers'],
            'The browser must build no script carrier.',
        );
    }

    public function testCorpusHoldsTheSamplesOfTheSheet(): void
    {
        self::assertGreaterThan(
            100,
            count(self::$inputs),
            'The sheet must contribute its samples.',
        );
    }

    public function testKeepsIconsWithTheSamplesAsLabels(): void
    {
        $icons = 0;

        foreach (self::$outputs as $output) {
            $icons += $output['icons'] && str_contains($output['markup'], '<svg><title>') ? 1 : 0;
        }

        self::assertGreaterThan(
            count(self::$inputs),
            $icons,
            'The other checks need icons with labels.',
        );
    }

    public function testOutputHasNoScriptCarrier(): void
    {
        $carriers = [];

        foreach (self::$outputs as $output) {
            $markup = $output['document']
                ? $output['markup']
                : '<!DOCTYPE html><body><div class="e2e">' . $output['markup'] . '</div>';

            if (str_contains($output['markup'], '<!--')) {
                $carriers[] = "{$output['label']}: comment";
            }

            foreach (HTMLDocument::createFromString($markup, LIBXML_NOERROR)->getElementsByTagName('*') as $element) {
                $name = $element->localName;

                if ($output['icons'] && $element->namespaceURI === 'http://www.w3.org/2000/svg') {
                    if (!self::isIconPart($element)) {
                        $carriers[] = "{$output['label']}: icon {$name}";
                    }
                } elseif (
                    $element->namespaceURI !== 'http://www.w3.org/1999/xhtml'
                    || $element->parentElement?->namespaceURI === 'http://www.w3.org/2000/svg'
                    || in_array($name, self::FORBIDDEN_ELEMENTS, true)
                    || ($name === 'meta' && !$element->hasAttribute('charset'))
                ) {
                    $carriers[] = "{$output['label']}: element {$name}";
                }

                foreach ($element->attributes as $attribute) {
                    $value = (string) preg_replace('/[\x00-\x20]+/', '', $attribute->value);

                    if (
                        str_starts_with($attribute->name, 'on')
                        || $attribute->name === 'srcdoc'
                        || (
                            in_array($attribute->name, self::URL_ATTRIBUTES, true)
                            && preg_match('/^(?:javascript|vbscript|livescript|data:(?!image\/))/i', $value) === 1
                        )
                    ) {
                        $carriers[] = "{$output['label']}: attribute {$attribute->name}";
                    }
                }
            }
        }

        self::assertSame(
            [],
            $carriers,
            'No output may keep a script carrier.',
        );
    }

    public function testSecondPassChangesNothing(): void
    {
        $changed = [];

        foreach (self::$outputs as $output) {
            $purifier = self::$purifiers[explode('/', $output['label'])[0]] ?? self::fail('Unknown policy.');

            $again = $output['document']
                ? $purifier->purifyDocument($output['markup'])
                : $purifier->purify($output['markup']);

            if ($again !== $output['markup']) {
                $changed[] = $output['label'];
            }
        }

        self::assertSame(
            [],
            $changed,
            'Purified markup must be stable.',
        );
    }

    /**
     * Returns the directory that keeps the downloaded inputs and the page loaded by Chrome.
     */
    private static function directory(): string
    {
        return dirname(__DIR__, 2) . '/runtime/e2e';
    }

    /**
     * Returns icons that hold the samples in every place that keeps or hides text, and the icons of the unit tests.
     *
     * @phpstan-return list<string>
     */
    private static function icons(): array
    {
        $icons = [];

        foreach (self::$inputs as $input) {
            $text = htmlspecialchars($input);

            $icons[] = "<svg>{$input}<g/></svg>";
            $icons[] = "<svg><title>{$input}</title><path d=\"M0 0h1\"/></svg>";
            $icons[] = "<svg><title>{$text}</title><desc>{$text}</desc></svg>";
            $icons[] = "<svg><title><![CDATA[{$input}]]></title><desc><![CDATA[{$input}]]></desc></svg>";
            $icons[] = "<svg aria-label=\"{$text}\" fill=\"{$text}\"><path d=\"{$text}\"/></svg>";
        }

        foreach ([PurifierSvgProvider::hostile(), PurifierSvgProvider::icons()] as $cases) {
            foreach ($cases as [$html]) {
                $icons[] = $html;
            }
        }

        return $icons;
    }

    /**
     * Returns whether an SVG element belongs to a static icon, where the browser would show it.
     */
    private static function isIconPart(Element $element): bool
    {
        foreach (self::FORBIDDEN_ICON_ATTRIBUTES as $name) {
            if ($element->hasAttribute($name)) {
                return false;
            }
        }

        $parent = $element->parentElement;

        return in_array($element->localName, self::ICON_ELEMENTS, true)
            && !in_array($parent?->localName, ['desc', 'title'], true)
            && ($parent?->namespaceURI === $element->namespaceURI) === ($element->localName !== 'svg');
    }
}
