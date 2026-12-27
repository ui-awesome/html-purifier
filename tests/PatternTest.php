<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use Closure;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use RuntimeException;
use uiawesome\htmlpurifier\exception\Message;
use uiawesome\htmlpurifier\ParserLoad;
use uiawesome\htmlpurifier\Pattern;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\tests\provider\PatternProvider;

use function ini_set;

/**
 * Unit tests for {@see Pattern}, and for its callers when PCRE gives up.
 *
 * {@see PatternProvider} for test case data providers.
 */
#[Group('html-purifier')]
final class PatternTest extends TestCase
{
    private string|false $backtrackLimit = false;
    private string|false $jit = false;

    public function testMarkupThatCannotBeMeasuredIsNotParsed(): void
    {
        self::exhaustPcre();

        self::assertTrue(
            ParserLoad::isExcessive('<p>a</p>'),
            'A failed measurement must reject the markup.',
        );
        self::assertSame(
            '&lt;p&gt;a&lt;/p&gt;',
            new Purifier()->purify('<p>a</p>'),
            'The source must be the result.',
        );
    }

    public function testReplacesMatchesWithTheirGroups(): void
    {
        self::assertSame(
            '[a|-][-|b]',
            Pattern::replace(
                '~(a)|(b)~',
                static fn(array $match): string => '[' . ($match[1] ?? '-') . '|' . ($match[2] ?? '-') . ']',
                'ab',
            ),
            "A group without a match must be 'null'.",
        );
    }

    public function testReturnsMatchesAndTheirNumber(): void
    {
        self::assertSame(
            [
                'a1',
                'a2',
            ],
            Pattern::all('~a\d~', 'a1ba2'),
            'Whole matches in order.',
        );
        self::assertSame(
            [],
            Pattern::all('~x~', 'a'),
            'No match must be an empty list.',
        );
        self::assertSame(
            2,
            Pattern::count('~a\d~', 'a1ba2'),
            'Number of matches mismatch.',
        );
        self::assertSame(
            0,
            Pattern::count('~x~', 'a'),
            'No match must count as zero.',
        );
    }

    /**
     * @param Closure(): mixed $call
     */
    #[DataProviderExternal(PatternProvider::class, 'calls')]
    public function testThrowRuntimeExceptionWhenPcreGivesUp(Closure $call): void
    {
        self::exhaustPcre();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            Message::REGULAR_EXPRESSION_FAILED->getMessage('Backtrack limit exhausted'),
        );

        $call();
    }

    protected function setUp(): void
    {
        $this->backtrackLimit = ini_get('pcre.backtrack_limit');
        $this->jit = ini_get('pcre.jit');
    }

    protected function tearDown(): void
    {
        ini_set('pcre.backtrack_limit', (string) $this->backtrackLimit);
        ini_set('pcre.jit', (string) $this->jit);
    }

    private static function exhaustPcre(): void
    {
        ini_set('pcre.jit', '0');
        ini_set('pcre.backtrack_limit', '1');
    }
}
