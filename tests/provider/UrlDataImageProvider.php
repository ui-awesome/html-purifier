<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\provider;

use uiawesome\html\purifier\tests\UrlDataImageTest;

use function base64_encode;

/**
 * Data provider for {@see UrlDataImageTest} test cases.
 */
final class UrlDataImageProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function acceptedImages(): array
    {
        $avif = base64_encode("\x00\x00\x00\x1Cftypavif");
        $avis = base64_encode("\x00\x00\x0A\x0Aftypavis");

        $webp = 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==';

        return [
            'avif' => [
                "data:image/avif;base64,{$avif}",
                "data:image/avif;base64,{$avif}",
            ],
            'avif sequence with line feed bytes in the box size' => [
                "data:image/avif;base64,{$avis}",
                "data:image/avif;base64,{$avis}",
            ],
            'gif 87a' => [
                'data:image/gif;base64,R0lGODdh',
                'data:image/gif;base64,R0lGODdh',
            ],
            'gif 89a' => [
                'data:image/gif;base64,R0lGODlh',
                'data:image/gif;base64,R0lGODlh',
            ],
            'jpeg' => [
                'data:image/jpeg;base64,/9j/4AAQSkZJRg==',
                'data:image/jpeg;base64,/9j/4AAQSkZJRg==',
            ],
            'jpg alias' => [
                'data:image/jpg;base64,/9j/4AAQSkZJRg==',
                'data:image/jpeg;base64,/9j/4AAQSkZJRg==',
            ],
            'jpg alias in upper case' => [
                'DATA:IMAGE/JPG;BASE64,/9j/4AAQSkZJRg==',
                'data:image/jpeg;base64,/9j/4AAQSkZJRg==',
            ],
            'media type in upper case' => [
                'DATA:IMAGE/PNG;BASE64,iVBORw0KGgo=',
                'data:image/png;base64,iVBORw0KGgo=',
            ],
            'missing padding' => [
                'data:image/png;base64,iVBORw0KGgo',
                'data:image/png;base64,iVBORw0KGgo=',
            ],
            'payload with spaces and line breaks' => [
                "data:image/png;base64, iVBO Rw0K\r\n\tGgo= ",
                'data:image/png;base64,iVBORw0KGgo=',
            ],
            'png truncated after its magic number' => [
                'data:image/png;base64,iVBORw0KGgo=',
                'data:image/png;base64,iVBORw0KGgo=',
            ],
            'webp' => [
                "data:image/webp;base64,{$webp}",
                "data:image/webp;base64,{$webp}",
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedImages(): array
    {
        $png = 'iVBORw0KGgo=';

        return [
            'avif with another major brand' => [
                'data:image/avif;base64,' . base64_encode("\x00\x00\x00\x1Cftypmif1"),
            ],
            'avif with the brand at the start' => [
                'data:image/avif;base64,' . base64_encode('ftypavif'),
            ],
            'bitmap' => [
                'data:image/bmp;base64,Qk0=',
            ],
            'characters outside base64' => [
                'data:image/png;base64,iVBORw0KGgo!',
            ],
            'charset parameter' => [
                "data:image/png;charset=utf-8;base64,{$png}",
            ],
            'data after the padding' => [
                'data:image/png;base64,iVBORw0=KGgo',
            ],
            'empty payload' => [
                'data:image/png;base64,',
            ],
            'fragment' => [
                "data:image/png;base64,{$png}#a",
            ],
            'gif with an unknown version' => [
                'data:image/gif;base64,' . base64_encode('GIF88a'),
            ],
            'gif with its magic number later' => [
                'data:image/gif;base64,' . base64_encode('xGIF89a'),
            ],
            'jpeg cut after two bytes' => [
                'data:image/jpeg;base64,' . base64_encode("\xFF\xD8"),
            ],
            'jpeg with its magic number later' => [
                'data:image/jpeg;base64,' . base64_encode("x\xFF\xD8\xFF"),
            ],
            'jpg alias without its semicolon' => [
                'data:image/jpg:base64,/9j/4AAQSkZJRg==',
            ],
            'longer subtype' => [
                "data:image/pngx;base64,{$png}",
            ],
            'no base64 flag' => [
                "data:image/png,{$png}",
            ],
            'no media type' => [
                "data:;base64,{$png}",
            ],
            'percent-encoded padding' => [
                'data:image/png;base64,iVBORw0KGgo%3D',
            ],
            'png declared as gif' => [
                "data:image/gif;base64,{$png}",
            ],
            'png declared as jpg' => [
                "data:image/jpg;base64,{$png}",
            ],
            'png with its magic number later' => [
                'data:image/png;base64,' . base64_encode("x\x89PNG\r\n\x1A\n"),
            ],
            'space after the scheme' => [
                "data: image/png;base64,{$png}",
            ],
            'svg' => [
                'data:image/svg+xml;base64,PHN2Zz4=',
            ],
            'text declared as png' => [
                'data:image/png;base64,PHNjcmlwdD4=',
            ],
            'text html' => [
                'data:text/html;base64,PHNjcmlwdD4=',
            ],
            'url-safe alphabet' => [
                'data:image/png;base64,iVBORw0KGgo-_w==',
            ],
            'webp with another form type' => [
                'data:image/webp;base64,' . base64_encode('RIFF1234WAVE'),
            ],
            'webp with its magic number later' => [
                'data:image/webp;base64,' . base64_encode('xRIFF1234WEBP'),
            ],
        ];
    }
}
