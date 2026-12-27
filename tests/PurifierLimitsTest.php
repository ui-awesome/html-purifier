<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests;

use Closure;
use DOMDocument;
use ErrorException;
use PHPUnit\Framework\Attributes\{Group, RunInSeparateProcess};
use ReflectionMethod;
use uiawesome\htmlpurifier\Policy;
use uiawesome\htmlpurifier\Purifier;
use uiawesome\htmlpurifier\Rebuilder;
use uiawesome\htmlpurifier\tests\support\TestCase;

use function implode;
use function ini_set;
use function libxml_clear_errors;
use function libxml_get_errors;
use function libxml_use_internal_errors;
use function restore_error_handler;
use function set_error_handler;
use function str_repeat;
use function strtr;

/**
 * Tests for the limits of {@see Purifier}, and for its effect on the caller.
 */
#[Group('html-purifier')]
final class PurifierLimitsTest extends TestCase
{
    public function testDropsElementsBeyondTheDefaultDepth(): void
    {
        self::assertFragment(
            str_repeat('<div>', 128) . 'a' . str_repeat('</div>', 128),
            str_repeat('<div>', 128) . 'a<div>b</div>',
        );
    }

    /**
     * PHP frees a tree without a document recursively and would overflow the stack, which ends the process.
     */
    #[RunInSeparateProcess]
    public function testFreesDeeplyNestedMarkup(): void
    {
        ini_set('memory_limit', '1G');

        $rebuilder = new Rebuilder(new Policy());

        self::assertSame(
            '',
            $rebuilder->fragment('<svg>' . str_repeat('<td>', 500_000)),
            'The content must be dropped.',
        );
    }

    public function testKeepsCallerStateAndRaisesNoError(): void
    {
        $previous = libxml_use_internal_errors(true);

        libxml_clear_errors();

        new DOMDocument()->loadXML('<a><b></a>');

        $errors = libxml_get_errors();

        set_error_handler(
            static function (int $severity, string $message, string $file, int $line): never {
                throw new ErrorException($message, 0, $severity, $file, $line);
            },
        );

        try {
            foreach (["<p a a <b \"\0\xFF</p><!-->", '<svg><p></svg>', '<img srcset="'] as $html) {
                new Purifier()->purify($html);
                new Purifier()->purifyDocument($html);
            }

            self::assertNotSame(
                [],
                $errors,
                'The caller must have an error of its own.',
            );
            self::assertEquals(
                $errors,
                libxml_get_errors(),
                'The errors of the caller must not change.',
            );
            self::assertTrue(
                libxml_use_internal_errors(),
                'The error mode of the caller must not change.',
            );
        } finally {
            restore_error_handler();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function testKeepsMarkupAroundTextThatLooksLikeTags(): void
    {
        $words = str_repeat('word ', 300);
        $script = str_repeat("if (a <y {$words} && b>c) { e = '<p class=\\'x\\'>' }", 100);

        self::assertFragment(
            "<p>a</p><img src=\"b.png\" alt=\"&lt;y {$words}\">c",
            "<script>{$script}</script><p>a</p><!-- <y {$words} --><img src=\"b.png\" alt=\"<y {$words}\">"
            . "<style>{$script}</style>c",
        );
        self::assertDocument(
            '<!DOCTYPE html><html><head><meta charset="utf-8"><title>T</title></head><body><p>a</p></body></html>',
            "<head><script>{$script}</script><title>T</title></head><p>a</p><script>{$script}</script>",
        );
    }

    public function testKeepsMarkupThatSettlesInTheLastPass(): void
    {
        $passes = 0;

        $output = self::stabilize(
            '<b>a</b>',
            static function (Rebuilder $rebuilder, string $markup) use (&$passes): string {
                return ++$passes < 8 ? "{$markup}<i>{$passes}</i>" : $rebuilder->fragment($markup);
            },
        );

        self::assertSame(
            '<b>a</b><i>1</i><i>2</i><i>3</i><i>4</i><i>5</i><i>6</i><i>7</i>',
            $output,
            'Eight passes must be enough.',
        );
    }

    public function testKeepsNoMoreAttributesThanCanBeParsedAgain(): void
    {
        $attributes = static function (int $count): string {
            $text = '';

            for ($i = 0; $i < $count; ++$i) {
                $text .= " aria-a{$i}=\"\"";
            }

            return $text;
        };

        self::assertFragment(
            '<a target="_blank"' . $attributes(99) . ' rel="noopener">a</a>',
            '<a target="_blank"' . $attributes(253) . '>a</a>',
        );
        self::assertFragment(
            '<a' . $attributes(98) . ' href="//a.example/" rel="tag nofollow noopener" target="_blank">a</a>',
            '<a' . $attributes(98) . ' href="//a.example/" rel="tag" id="a">a</a>',
            new Policy()->withLinkRel('nofollow')->withLinkTarget('_blank'),
        );
    }

    public function testReducesMarkupThatDoesNotSettleToItsText(): void
    {
        $passes = 0;

        $output = self::stabilize(
            '<b>a</b>',
            static function (Rebuilder $rebuilder, string $markup) use (&$passes): string {
                ++$passes;

                return $rebuilder->fragment("{$markup}&#13;<i>{$passes}</i>");
            },
        );

        self::assertSame(
            "a\n1\n2\n3\n4\n5\n6\n7\n8\n9\r10",
            $output,
            'Two passes for the text must follow after eight passes.',
        );
    }

    public function testReturnsLongMarkupAsText(): void
    {
        $policy = new Policy()->withMaxLength(20);

        self::assertFragment(
            '<b>1234567890123</b>',
            '<b>1234567890123</b>',
            $policy,
        );
        self::assertFragment(
            '&lt;b&gt;12345678901234&lt;/b&gt;',
            '<b>12345678901234</b>',
            $policy,
        );
        self::assertFragment(
            'text &amp; without tags has no limit',
            'text &amp; without tags has no limit',
            $policy,
        );
        self::assertFragment(
            '&lt;p&gt;1234567890123456',
            '<p>1234567890123456',
            $policy,
        );
    }

    public function testReturnsLongMarkupAsTextOfDocument(): void
    {
        $policy = new Policy()->withMaxLength(20);

        self::assertDocument(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>&lt;b&gt;12345678901234&lt;/b&gt;'
            . '</body></html>',
            '<b>12345678901234</b>',
            $policy,
        );
        self::assertDocument(
            '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>a</title></head>'
            . '<body class="b">text</body></html>',
            '<html lang="en"><title>a</title><body class="b">text</html>',
            $policy,
        );
    }

    public function testReturnsMarkupBeyondTheDefaultLengthAsText(): void
    {
        $text = str_repeat('a', 1_048_576 - 7);

        self::assertFragment(
            "<b>{$text}</b>",
            "<b>{$text}</b>",
        );
        self::assertFragment(
            "&lt;b&gt;a{$text}&lt;/b&gt;",
            "<b>a{$text}</b>",
        );
    }

    public function testReturnsSourceAsTextWhenItWouldExhaustTheParser(): void
    {
        $tags = [];

        for ($i = 0; $i < 500; ++$i) {
            $tags[] = "<b title={$i}>";
        }

        $html = implode('', $tags) . str_repeat('<p>a', 700);

        self::assertFragment(
            strtr($html, ['<' => '&lt;', '>' => '&gt;']),
            $html,
        );
        self::assertDocument(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'
            . strtr($html, ['<' => '&lt;', '>' => '&gt;']) . '</body></html>',
            $html,
        );
    }

    /**
     * Runs the passes of the purifier with another rebuild, because no known markup needs all of them.
     *
     * @param Closure(Rebuilder, string): string $rebuild
     */
    private static function stabilize(string $html, Closure $rebuild): mixed
    {
        return new ReflectionMethod(Purifier::class, 'stabilize')->invoke(new Purifier(), $html, $rebuild);
    }
}
