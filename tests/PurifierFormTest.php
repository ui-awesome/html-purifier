<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\htmlpurifier\AttributeType;
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PurifierFormProvider;
use uiawesome\htmlpurifier\tests\support\TestCase;

/**
 * Unit tests for the forms that {@see Purifier} writes with {@see Policy::withForms()}.
 *
 * {@see PurifierFormProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierFormTest extends TestCase
{
    #[DataProviderExternal(PurifierFormProvider::class, 'forms')]
    public function testKeepsSafeFormControls(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
            new Policy()->withForms(),
        );
    }

    public function testKeepsTheAttributesOfAnElementThatIsAlreadyAllowed(): void
    {
        $policy = new Policy()
            ->withForms()
            ->withAttributes('button', ['formaction' => AttributeType::NAVIGATION])
            ->withForms();

        self::assertFragment(
            '<button formaction="/a">b</button><button>c</button>',
            '<button formaction="/a">b</button><button formaction="javascript:x()">c</button>',
            $policy,
        );
    }

    public function testRemovesFormElementsAgain(): void
    {
        self::assertFragment(
            '<form>ab</form>',
            '<form><button>a</button><select><option>x</option></select>b</form>',
            new Policy()->withForms()->withoutElements('button', 'select'),
        );
    }
}
