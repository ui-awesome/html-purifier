<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests;

use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\html\purifier\OutputLevel;
use uiawesome\html\purifier\tests\provider\OutputLevelProvider;

/**
 * Unit tests for the open elements that {@see OutputLevel} holds.
 *
 * {@see OutputLevelProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class OutputLevelTest extends TestCase
{
    public function testDepthCountsOnlyElementsThatHaveNotEnded(): void
    {
        $body = self::body();
        $a = self::open(self::open($body, 'p'), 'a');
        $i = self::open($a, 'i');
        $b = self::open($i, 'b');

        $b->end('a');

        self::assertSame(
            [
                2,
                3,
            ],
            [
                $i->depth,
                $b->depth,
            ],
            'Elements that move out of the ended one must rise.',
        );
        self::assertSame(
            1,
            $a->current()->depth,
            'The rest must go to the level around the ended one.',
        );
        self::assertSame(
            [
                4,
                2,
            ],
            [
                self::open($b, 'a')->depth,
                self::open($a, 'u')->depth,
            ],
            'New levels must not count the ended one.',
        );
    }

    public function testEndMovesTheElementThatLeadsToTheLevelBehindTheEndedOne(): void
    {
        $body = self::body();
        $a = self::open($body, 'a');
        $span = self::open(self::open($a, 'div'), 'span');

        $span->end('a');
        $span->element()->append('1');
        $a->element()->append('2');

        self::assertSame(
            '<a></a><div><span>1</span></div>2',
            $body->element()->innerHTML,
            'Output mismatch.',
        );
    }

    public function testEndOfTheLevelItselfMovesNothing(): void
    {
        $body = self::body();
        $a = self::open(self::open($body, 'p'), 'a');

        $a->end('a');
        $a->element()->append('1');

        self::assertSame(
            '<p><a></a>1</p>',
            $body->element()->innerHTML,
            'The rest must go to the element around it.',
        );
    }

    public function testEndOnlyEndsTheClosestElement(): void
    {
        $body = self::body();
        $outer = self::open($body, 'a');
        $inner = self::open(self::open($outer, 'div'), 'a');

        $inner->end('a');
        $outer->element()->append('1');

        self::assertSame(
            '<a><div><a></a></div>1</a>',
            $body->element()->innerHTML,
            'The outer element must stay open.',
        );
    }

    public function testEndPassesElementsThatHaveEnded(): void
    {
        $body = self::body();
        $a = self::open(self::open($body, 'nobr'), 'a');
        $div = self::open($a, 'div');

        $div->end('a');
        $a->end('nobr');
        $a->element()->append('1');

        self::assertSame(
            '<nobr><a></a><div></div></nobr>1',
            $body->element()->innerHTML,
            'The rest must go to the closest element that has not ended.',
        );
    }

    #[DataProviderExternal(OutputLevelProvider::class, 'barriers')]
    public function testEndStopsAtBarrier(string $barrier): void
    {
        $body = self::body();
        $a = self::open($body, 'a');
        $b = self::open(self::open($a, $barrier), 'b');

        $b->end('a');
        $a->element()->append('1');

        self::assertSame(
            "<a><{$barrier}><b></b></{$barrier}>1</a>",
            $body->element()->innerHTML,
            'The element outside the barrier must stay open.',
        );
    }

    public function testHoldsElementsThatCanEnd(): void
    {
        $a = self::open(self::body(), 'a');
        $td = self::open(self::open($a, 'b'), 'td');
        $nobr = self::open($td, 'nobr');

        self::assertTrue(
            $nobr->holds('nobr'),
            'The level itself must count.',
        );
        self::assertFalse(
            $nobr->holds('a'),
            'An element outside of a barrier must be hidden.',
        );
        self::assertTrue(
            $td->holds('td'),
            'A barrier must not hide itself.',
        );
        self::assertFalse(
            $a->holds('b'),
            'Elements inside must not count.',
        );

        $nobr->end('nobr');

        self::assertFalse(
            $nobr->holds('nobr'),
            'An element must not end twice.',
        );
    }

    public function testKnowsTheElementsAround(): void
    {
        $form = self::open(self::body(), 'form');
        $b = self::open(self::open($form, 'td'), 'b');

        self::assertTrue(
            $b->isInside('form'),
            'No element must hide the ones around it.',
        );
        self::assertTrue(
            $form->isInside('form'),
            'The level itself must count.',
        );
        self::assertFalse(
            $b->isInside('a'),
            'Another name must not match.',
        );
        self::assertSame(
            3,
            $b->depth,
            'Every element around the content must count.',
        );
    }

    public function testWhitespaceIsShownInsidePreformattedElements(): void
    {
        $p = self::open(self::body(), 'p');
        $pre = self::open($p, 'pre');
        $b = self::open($pre, 'b');

        self::assertFalse(
            $p->isPreformatted,
            'A paragraph must collapse whitespace.',
        );
        self::assertTrue(
            $pre->isPreformatted,
            'The element itself must count.',
        );
        self::assertTrue(
            $b->isPreformatted,
            'Elements inside must count.',
        );
    }

    /**
     * Returns the level of an empty body.
     */
    private static function body(): OutputLevel
    {
        return new OutputLevel(HTMLDocument::createEmpty()->createElement('body'), 'body');
    }

    /**
     * Opens an element inside another one.
     */
    private static function open(OutputLevel $parent, string $name): OutputLevel
    {
        $element = $parent->element()->ownerDocument?->createElement($name);

        self::assertInstanceOf(
            Element::class,
            $element,
            'The element must be created.',
        );

        $parent->element()->append($element);

        return new OutputLevel($element, $name, $parent);
    }
}
