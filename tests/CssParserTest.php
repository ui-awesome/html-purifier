<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use PHPUnit\Framework\Attributes\{Group, TestWith};
use PHPUnit\Framework\TestCase;
use uiawesome\htmlpurifier\CssNodeType;
use uiawesome\htmlpurifier\CssParser;

/**
 * Unit tests for the component values that {@see CssParser} reads.
 */
#[Group('html-purifier')]
final class CssParserTest extends TestCase
{
    #[TestWith(["\"a\nb"], 'string with a line break')]
    #[TestWith(['"a'], 'string without an end')]
    #[TestWith(['url(a b)'], 'URL with a space')]
    public function testReadsTokenThatCannotBeUsedAsInvalid(string $css): void
    {
        $nodes = CssParser::parse($css);

        self::assertSame(
            CssNodeType::INVALID,
            $nodes[0]->type ?? null,
            'A broken token must not be read as a delimiter.',
        );
    }
}
