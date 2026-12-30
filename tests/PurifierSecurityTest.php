<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\html\purifier\Purifier;
use uiawesome\html\purifier\tests\provider\PurifierSecurityProvider;
use uiawesome\html\purifier\tests\support\TestCase;

/**
 * Adversarial tests for {@see Purifier} with known attacks.
 *
 * {@see PurifierSecurityProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PurifierSecurityTest extends TestCase
{
    #[DataProviderExternal(PurifierSecurityProvider::class, 'parserStates')]
    public function testAttributeValueStaysTextInAnotherParserState(string $open, string $close): void
    {
        $output = new Purifier()->purify('<p title="' . $close . '<img src=x onerror=x()>">a</p>');

        self::assertSame(
            [],
            [
                ...HTMLDocument::createFromString("{$open}{$output}{$close}", LIBXML_NOERROR, 'UTF-8')
                    ->querySelectorAll('img'),
            ],
            'The attribute value must stay text.',
        );
    }

    #[DataProviderExternal(PurifierSecurityProvider::class, 'attacks')]
    public function testNeutralizesAttack(string $html, string $expected): void
    {
        self::assertFragment(
            $expected,
            $html,
        );
    }
}
