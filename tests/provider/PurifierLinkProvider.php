<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use Closure;
use uiawesome\html\purifier\{Policy, Url};
use uiawesome\html\purifier\tests\PurifierLinkTest;

use function str_repeat;

/**
 * Data provider for {@see PurifierLinkTest} test cases.
 */
final class PurifierLinkProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function defaults(): array
    {
        return [
            'area' => [
                '<area href="https://a.example/" target="_blank" rel="opener">',
                '<area href="https://a.example/" target="_blank" rel="noopener">',
            ],
            'citations' => [
                '<q cite="/a">a</q><blockquote cite="javascript:x()">b</blockquote><del cite="/c">c</del>',
                '<q cite="/a">a</q><blockquote>b</blockquote><del cite="/c">c</del>',
            ],
            'empty href' => [
                '<a href="">a</a>',
                '<a href="">a</a>',
            ],
            'fragment' => [
                '<a href="#a">a</a><a href="#">b</a>',
                '<a href="#a">a</a><a href="#">b</a>',
            ],
            'javascript scheme' => [
                '<a href="javascript:alert(1)">a</a>',
                '<a>a</a>',
            ],
            'javascript scheme as character references' => [
                '<a href="&#106;avascript&colon;alert(1)">a</a><a href="java&#9;script:alert(1)">b</a>'
                . '<a href=" &#1;javascript:alert(1)">c</a>',
                '<a>a</a><a>b</a><a>c</a>',
            ],
            'language of the target' => [
                '<a href="/a" hreflang="es">a</a>',
                '<a href="/a" hreflang="es">a</a>',
            ],
            'links in a link that was not closed' => [
                '<p>keep <b>me</b></p><a href="/x">1' . str_repeat('<div>', 56) . '<a href="/y">t</a>2',
                // The HTML parser itself only closes the outer link in the first eight levels.
                '<p>keep <b>me</b></p><a href="/x">1</a>' . str_repeat('<div><a href="/x"></a>', 8)
                . str_repeat('<div>', 48) . '<a href="/y">t</a>2'
                . str_repeat('</div>', 56),
            ],
            'mail, phone and message links' => [
                '<a href="mailto:a@b.example">a</a><a href="tel:+34123">b</a><a href="sms:+34123">c</a>',
                '<a href="mailto:a@b.example">a</a><a href="tel:+34123">b</a><a href="sms:+34123">c</a>',
            ],
            'ping and download' => [
                '<a href="/a" ping="/b" download="c">a</a>',
                '<a href="/a">a</a>',
            ],
            'rel in another order' => [
                '<a href="http://www.google.de" target="_blank" rel="noopener noreferrer">testlink</a>',
                '<a href="http://www.google.de" target="_blank" rel="noopener noreferrer">testlink</a>',
            ],
            'rel that ends with noopener' => [
                '<a href="http://www.google.de" target="_blank" rel="noreferrer noopener">testlink</a>',
                '<a href="http://www.google.de" target="_blank" rel="noreferrer noopener">testlink</a>',
            ],
            'rel with every allowed type' => [
                '<a rel="alternate author bookmark external help license next nofollow noopener noreferrer prev search'
                . ' sponsored tag ugc">a</a>',
                '<a rel="alternate author bookmark external help license next nofollow noopener noreferrer prev search'
                . ' sponsored tag ugc">a</a>',
            ],
            'rel with mixed case and repeated types' => [
                "<a rel='NoFollow\tnofollow  UGC'>a</a>",
                '<a rel="nofollow ugc">a</a>',
            ],
            'rel with types that are not allowed' => [
                '<a rel="me opener stylesheet tag">a</a><a rel="opener">b</a><a rel="">c</a>',
                '<a rel="tag">a</a><a>b</a><a>c</a>',
            ],
            'target in another case' => [
                '<a href="/a" target="_BLANK">a</a>',
                '<a href="/a" target="_blank" rel="noopener">a</a>',
            ],
            'target that keeps the page' => [
                '<a href="/a" target="_self">a</a>',
                '<a href="/a" target="_self">a</a>',
            ],
            'targets that leave a frame or name a window' => [
                '<a target="_top">a</a><a target="_parent">b</a><a target="main">c</a>',
                '<a>a</a><a>b</a><a>c</a>',
            ],
        ];
    }

    /**
     * @return array<string, array{Closure(Policy): Policy, string, string}>
     */
    public static function policies(): array
    {
        $trusted = static fn(Policy $policy): Policy => $policy
            ->withHosts('domain1.de', 'partner.example')
            ->withLinkRel('nofollow');

        $schemes = [
            ...Url::DEFAULT_NAVIGATION_SCHEMES,
            'tg',
        ];

        return [
            'custom scheme' => [
                static fn(Policy $policy): Policy => $policy
                    ->withUrl(new Url()->withNavigationSchemes($schemes))
                    ->withLinkRel('nofollow'),
                '<a href="tg://user?id=1">a</a>',
                '<a href="tg://user?id=1">a</a>',
            ],
            'external link gains the types' => [
                $trusted,
                '<a href="https://other.example/">x</a>',
                '<a href="https://other.example/" rel="nofollow">x</a>',
            ],
            'external link keeps its own types first' => [
                static fn(Policy $policy): Policy => $policy->withLinkRel('nofollow', 'UGC'),
                '<a rel="tag ugc" href="//other.example/" target="_blank">x</a>',
                '<a rel="tag ugc nofollow noopener" href="//other.example/" target="_blank">x</a>',
            ],
            'forced target of external links' => [
                static fn(Policy $policy): Policy => $policy
                    ->withLinkTarget('_blank')
                    ->withHosts('a.example'),
                '<a href="https://a.example/">a</a><a href="https://b.example/" target="_self">b</a><a href="/c">c</a>',
                '<a href="https://a.example/">a</a><a href="https://b.example/" target="_blank" rel="noopener">b</a>'
                . '<a href="/c">c</a>',
            ],
            'forced target that leaves a frame' => [
                static fn(Policy $policy): Policy => $policy->withLinkTarget('_top'),
                '<a href="https://b.example/" target="_blank">b</a>',
                '<a href="https://b.example/" target="_top">b</a>',
            ],
            'forced target that leaves the parent frame' => [
                static fn(Policy $policy): Policy => $policy->withLinkTarget('_parent'),
                '<a href="https://b.example/">b</a>',
                '<a href="https://b.example/" target="_parent">b</a>',
            ],
            'host with a non-ascii name is external' => [
                static fn(Policy $policy): Policy => $policy
                    ->withHosts('*.example')
                    ->withLinkRel('nofollow'),
                '<a href="https://é.example/">a</a><a href="https://e.example/">b</a>',
                '<a href="https://é.example/" rel="nofollow">a</a><a href="https://e.example/">b</a>',
            ],
            'hosts match in any case' => [
                static fn(Policy $policy): Policy => $policy
                    ->withHosts('Example.COM')
                    ->withLinkRel('nofollow'),
                '<a href="https://EXAMPLE.com/">a</a><a href="https://www.example.com/">b</a>',
                '<a href="https://example.com/">a</a><a href="https://www.example.com/" rel="nofollow">b</a>',
            ],
            'hosts with a wildcard' => [
                static fn(Policy $policy): Policy => $policy
                    ->withHosts('*.example.com')
                    ->withLinkRel('nofollow'),
                '<a href="https://a.b.example.com/">a</a><a href="https://example.com/">b</a>',
                '<a href="https://a.b.example.com/">a</a><a href="https://example.com/" rel="nofollow">b</a>',
            ],
            'hosts with another port or scheme are internal' => [
                static fn(Policy $policy): Policy => $policy
                    ->withHosts('example.com')
                    ->withLinkRel('nofollow'),
                '<a href="http://example.com:8080/">a</a><a href="//example.com/">b</a>',
                '<a href="http://example.com:8080/">a</a><a href="//example.com/">b</a>',
            ],
            'internal links' => [
                $trusted,
                '<a href="https://domain1.de/a">a</a><a href="https://partner.example/">b</a><a href="/c">c</a>'
                . '<a href="#d">d</a><a href="mailto:e@other.example">e</a>',
                '<a href="https://domain1.de/a">a</a><a href="https://partner.example/">b</a><a href="/c">c</a>'
                . '<a href="#d">d</a><a href="mailto:e@other.example">e</a>',
            ],
            'link type that is not allowed by default' => [
                static fn(Policy $policy): Policy => $policy->withLinkRel('me'),
                '<a href="https://a.example/">a</a><a href="/b" rel="me">b</a>',
                '<a href="https://a.example/" rel="me">a</a><a href="/b" rel="me">b</a>',
            ],
            'link without a URL' => [
                static fn(Policy $policy): Policy => $policy
                    ->withLinkRel('nofollow')
                    ->withLinkTarget('_blank'),
                '<a rel="tag">a</a><a target="_self">b</a>',
                '<a rel="tag">a</a><a target="_self">b</a>',
            ],
            'links resolved against a base are external unless listed' => [
                static fn(Policy $policy): Policy => $policy
                    ->withUrl(new Url()->withBase('https://a.example/x/'))
                    ->withLinkRel('nofollow'),
                '<a href="b">b</a>',
                '<a href="https://a.example/x/b" rel="nofollow">b</a>',
            ],
            'more targets' => [
                static fn(Policy $policy): Policy => $policy->withAttributes(
                    'a',
                    ['target' => ['_top', 'main']],
                ),
                '<a target="_top">a</a><a target="main">b</a><a target="_blank">c</a>',
                '<a target="_top">a</a><a target="main" rel="noopener">b</a><a>c</a>',
            ],
            'without hosts every host is external' => [
                static fn(Policy $policy): Policy => $policy
                    ->withHosts('domain1.de')
                    ->withLinkRel('nofollow')
                    ->withHosts(),
                '<a href="https://domain1.de/">a</a>',
                '<a href="https://domain1.de/" rel="nofollow">a</a>',
            ],
        ];
    }
}
