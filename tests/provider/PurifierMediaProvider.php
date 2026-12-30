<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\PurifierMediaTest;

/**
 * Data provider for {@see PurifierMediaTest} test cases.
 */
final class PurifierMediaProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function media(): array
    {
        return [
            'alternative text of spaces' => [
                '<img src="a.png" alt="   ">',
                '<img src="a.png" alt="   ">',
            ],
            'alternative text that is empty' => [
                '<img src="a.png" alt="">',
                '<img src="a.png" alt="">',
            ],
            'audio' => [
                '<audio src="a.mp3" controls loop muted preload="NONE" autoplay></audio>',
                '<audio src="a.mp3" controls="" loop="" muted="" preload="none"></audio>',
            ],
            'image loading hints' => [
                '<img src="a.png" loading="lazy" decoding="async" fetchpriority="high" crossorigin>',
                '<img src="a.png" loading="lazy" decoding="async">',
            ],
            'image with a density that starts with a period' => [
                '<img srcset="small.png .5x" alt="">',
                '<img srcset="small.png .5x" alt="">',
            ],
            'image with an error handler' => [
                '<img src="javascript:x()" onerror="x()" alt="a">',
                '<img alt="a">',
            ],
            'lengths' => [
                '<img width="0" height="65535"><img width=" 100px " height="100%"><img width="0%" height="1PX">'
                . '<img width="65535.0" height="100.0%"><img width="050" height="1.50">',
                '<img width="0" height="65535"><img width="100" height="100%"><img width="0%" height="1">'
                . '<img width="65535.0" height="100.0%"><img width="050" height="1.50">',
            ],
            'lengths that are not valid' => [
                '<img width="65536" height="101%"><img width="-1" height="a"><img width="px" height="%">'
                . '<img width="1em" height="1%px"><img width="a1" height="1."><img width=".5" height="1.5.5">'
                . '<img width="65535.1" height="100.1%"><img width="1px%" height="+1">',
                '<img><img><img><img><img><img><img><img>',
            ],
            'picture' => [
                '<picture><source srcset="a.webp 1x, b.webp 2x" type="image/webp" media="(min-width: 600px)">'
                . '<img src="a.png" sizes="(max-width: 600px) 480px, calc(100vw - 2em)"></picture>',
                '<picture><source srcset="a.webp 1x, b.webp 2x" type="image/webp" media="(min-width: 600px)">'
                . '<img src="a.png" sizes="(max-width: 600px) 480px, calc(100vw - 2em)"></picture>',
            ],
            'picture source with a range query' => [
                '<picture><source srcset="a" media=" (400px <= width) "></picture>',
                '<picture><source srcset="a" media="(400px &lt;= width)"></picture>',
            ],
            'sizes and media with other characters' => [
                '<img sizes="1px;2px"><source media="&quot;"><img sizes="{1px"><img sizes="">',
                '<img><source><img><img>',
            ],
            'video with an error handler' => [
                '<video src="a.mp4" onerror="x()"></video>',
                '<video src="a.mp4"></video>',
            ],
            'video with a source' => [
                '<video controls width="640" poster="p.jpg"><source src="a.mp4" type="video/mp4"></video>',
                '<video controls="" width="640" poster="p.jpg"><source src="a.mp4" type="video/mp4"></video>',
            ],
            'video with an unsafe poster and source' => [
                '<video poster="javascript:x()" playsinline><source src="javascript:x()">'
                . '<track kind="captions" src="a.vtt" srclang="en" label="English" default></video>',
                '<video playsinline=""><source>'
                . '<track kind="captions" src="a.vtt" srclang="en" label="English" default=""></video>',
            ],
        ];
    }

    /**
     * @return array<string, array{string, list<array{string, string}>}>
     */
    public static function sourceSets(): array
    {
        return [
            'commas around the candidates' => [
                ',, a.png 1x ,,, b.png 2x,',
                [
                    [
                        'a.png',
                        '1x',
                    ],
                    [
                        'b.png',
                        '2x',
                    ],
                ],
            ],
            'comma after a control character' => [
                '&#1;,//evil.example/x.png 1x',
                [],
            ],
            'comma before a control character' => [
                'a.png,&#1; 1x, b.png',
                [['b.png', '']],
            ],
            'commas in a url' => [
                'a,b.png 1x,c.png',
                [
                    [
                        'a,b.png',
                        '1x',
                    ],
                    [
                        'c.png',
                        '',
                    ],
                ],
            ],
            'densities' => [
                'a.png .5x, b.png 1e0x, c.png 1.5E-2x, d.png .5e+1x, e.png 0x, f.png 01.50x',
                [
                    [
                        'a.png',
                        '.5x',
                    ],
                    [
                        'b.png',
                        '1e0x',
                    ],
                    [
                        'c.png',
                        '1.5E-2x',
                    ],
                    [
                        'd.png',
                        '.5e+1x',
                    ],
                    [
                        'e.png',
                        '0x',
                    ],
                    [
                        'f.png',
                        '01.50x',
                    ],
                ],
            ],
            'densities that are not valid' => [
                'a.png -1x, b.png 1X, c.png 1x 2x, d.png x, e.png 1.x, f.png 1x1, g.png +1x, h.png .x, i.png 1ex'
                . ', j.png 1e1.5x, k.png e1x, l.png 1.5.5x, m.png -.5x, n.png x1x, o.png 1.5x',
                [
                    [
                        'o.png',
                        '1.5x',
                    ],
                ],
            ],
            'line breaks and tabs' => [
                "a.png\n 10w\t,\r\n b.png\f200w",
                [
                    [
                        'a.png',
                        '10w',
                    ],
                    [
                        'b.png',
                        '200w',
                    ],
                ],
            ],
            'no candidate' => [
                ' , ',
                [],
            ],
            'single candidate' => [
                'a.png',
                [
                    [
                        'a.png',
                        '',
                    ],
                ],
            ],
            'spaces in a url as references' => [
                'a&#x20;b.png 1x',
                [],
            ],
            'unsafe schemes' => [
                'javascript:alert(1) 1x, data:text/html,x 2x, a.png 3x',
                [
                    [
                        'a.png',
                        '3x',
                    ],
                ],
            ],
            'widths' => [
                'a.png 100w, https://a.example/b.png 2000w',
                [
                    [
                        'a.png',
                        '100w',
                    ],
                    [
                        'https://a.example/b.png',
                        '2000w',
                    ],
                ],
            ],
            'widths that are not valid' => [
                'a.png 0w, b.png 00w, c.png 1h, d.png 1.5w, e.png 1e1w, f.png -1w, g.png w1w, h.png 1w1, i.png w'
                . ', j.png 1W, k.png 2w',
                [
                    [
                        'k.png',
                        '2w',
                    ],
                ],
            ],
            'widths with leading zeros' => [
                'a.png 01w, b.png 0010w',
                [
                    [
                        'a.png',
                        '01w',
                    ],
                    [
                        'b.png',
                        '0010w',
                    ],
                ],
            ],
        ];
    }
}
