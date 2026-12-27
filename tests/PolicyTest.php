<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use Closure;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\htmlpurifier\AttributeType;
use uiawesome\htmlpurifier\exception\Message;
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PolicyProvider;
use uiawesome\htmlpurifier\tests\support\TestCase;
use uiawesome\htmlpurifier\Vocabulary;

use function array_diff_key;
use function array_keys;

/**
 * Unit tests for the configuration of {@see Policy} and its effect on {@see Purifier}.
 *
 * {@see PolicyProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PolicyTest extends TestCase
{
    #[DataProviderExternal(PolicyProvider::class, 'linkTargets')]
    public function testAcceptsLinkTarget(string|null $target): void
    {
        self::assertSame(
            $target,
            new Policy()->withLinkTarget($target)->linkTarget,
            'The target must be kept.',
        );
    }

    /**
     * @param Closure(Policy): Policy $configure
     */
    #[DataProviderExternal(PolicyProvider::class, 'policies')]
    public function testChangesWhatThePurifierKeeps(Closure $configure, string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
            $configure(new Policy()),
        );
    }

    public function testEveryBuiltInAttributeMeetsTheRulesOfTheConfiguration(): void
    {
        $sets = [
            '*' => array_diff_key(Vocabulary::GLOBAL_ATTRIBUTES, ['aria-*' => true, 'style' => true]),
            'iframe' => Vocabulary::IFRAME_ATTRIBUTES,
            'style' => Vocabulary::STYLE_ATTRIBUTES,
            ...Vocabulary::ELEMENTS,
            ...Vocabulary::FORM_ELEMENTS,
        ];

        $policy = new Policy()->withForms()->withIframes('a.example')->withStyleBlocks();

        foreach ($sets as $element => $attributes) {
            self::assertEquals(
                $policy,
                $policy->withAttributes($element, $attributes),
                "Attributes of '{$element}' must be allowed as they are.",
            );
        }
    }

    public function testEveryBuiltInElementCanBeAllowedByName(): void
    {
        $policy = new Policy()->withOnlyElements();

        foreach (array_keys(Vocabulary::ELEMENTS) as $element) {
            self::assertTrue(
                $policy->withElements($element)->allowsElement($element),
                "Element '{$element}' must need no feature.",
            );
        }
    }

    /**
     * @param Closure(Policy): Policy $configure
     */
    #[DataProviderExternal(PolicyProvider::class, 'methods')]
    public function testReturnsModifiedCopy(Closure $configure): void
    {
        $policy = new Policy();

        $copy = $configure($policy);

        self::assertNotEquals(
            $policy,
            $copy,
            'The copy must have the setting.',
        );
        self::assertEquals(
            new Policy(),
            $policy,
            'The original must not change.',
        );
    }

    /**
     * @param Closure(Policy): Policy $configure
     */
    #[DataProviderExternal(PolicyProvider::class, 'invalidConfigurations')]
    public function testThrowInvalidArgumentExceptionForInvalidConfiguration(Closure $configure, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            $message,
        );

        $configure((new Policy()));
    }

    public function testThrowInvalidArgumentExceptionForStyleSheetsWithoutTheirFeature(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::ELEMENT_NOT_ALLOWED->getMessage('style'),
        );

        new Policy()->withAttributes('style', ['media' => AttributeType::MEDIA]);
    }
}
