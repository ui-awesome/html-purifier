<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\e2e\support;

use RuntimeException;

use function array_map;
use function array_values;
use function explode;
use function fclose;
use function file_put_contents;
use function getenv;
use function html_entity_decode;
use function implode;
use function is_array;
use function is_executable;
use function is_int;
use function is_resource;
use function is_string;
use function json_decode;
use function json_encode;
use function preg_match;
use function proc_close;
use function proc_open;
use function rawurlencode;
use function stream_get_contents;
use function strtr;

use const ENT_HTML5;
use const ENT_QUOTES;
use const JSON_HEX_AMP;
use const JSON_HEX_APOS;
use const JSON_HEX_QUOT;
use const JSON_HEX_TAG;
use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_THROW_ON_ERROR;

/**
 * Loads purified markup in headless Chrome and reports what the browser ran and built from it.
 *
 * Fragments are assigned to `innerHTML` in a live document and whole documents are written into a frame. Calls to
 * `alert()`, `confirm()` and `prompt()` are recorded, and the tree that the browser built is searched for script
 * carriers. SVG is one of them, except for the elements and attributes of a static icon where the policy keeps icons. An
 * unsanitized image with an error handler is loaded first as a control: a run without its call proves nothing.
 */
final class Browser
{
    /**
     * Label of the call made by the control markup.
     */
    public const string CONTROL = 'control:alert:1';
    /**
     * Names of the Chrome and Chromium binaries, searched in `PATH` when `CHROME_BIN` is not set.
     */
    private const array BINARIES = [
        'google-chrome-stable',
        'google-chrome',
        'chromium',
        'chromium-browser',
    ];
    /**
     * Page that loads every output and writes its findings as JSON into the `result` element.
     */
    private const string HARNESS = <<<'HTML'
        <!DOCTYPE html><meta charset="utf-8"><body><pre id="result">pending</pre><div id="host" class="e2e"></div><script>
        var calls = [], current = 'none', carriers = [], host = document.getElementById('host');
        function hook(view) {
            ['alert', 'confirm', 'prompt'].forEach(function (name) {
                view[name] = function (message) { calls.push(current + ':' + name + ':' + message); };
            });
        }
        var html = 'http://www.w3.org/1999/xhtml', svg = 'http://www.w3.org/2000/svg';
        var shapes = ['svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'title', 'desc'];
        function scan(root, icons) {
            root.querySelectorAll('*').forEach(function (element) {
                var name = element.localName, parent = element.parentNode.namespaceURI;
                if (icons && element.namespaceURI === svg) {
                    if (shapes.indexOf(name) < 0 || (parent === svg) !== (name !== 'svg')
                        || ['title', 'desc'].indexOf(element.parentNode.localName) >= 0) {
                        carriers.push(current + ':icon:' + name);
                    }
                    for (var item of element.attributes) {
                        if (/^(?:class|href|id|style|xlink:.*|xml.*)$/.test(item.name)) {
                            carriers.push(current + ':icon:' + name + ':' + item.name);
                        }
                    }
                } else if (element.namespaceURI !== html || parent === svg
                    || ['script', 'object', 'embed', 'base', 'link', 'template', 'svg', 'math'].indexOf(name) >= 0) {
                    carriers.push(current + ':element:' + name);
                }
                for (var attribute of element.attributes) {
                    var value = attribute.value.replace(/[\x00-\x20]/g, '');
                    if (attribute.name.indexOf('on') === 0 || attribute.name === 'srcdoc'
                        || /^(javascript|vbscript):/i.test(value)) {
                        carriers.push(current + ':attribute:' + attribute.name);
                    }
                }
            });
        }
        hook(window);
        current = 'control';
        host.innerHTML = '<img src="x" onerror="alert(1)">';
        var frame = document.createElement('iframe');
        document.body.appendChild(frame);
        var outputs = __OUTPUTS__, index = 0;
        function step() {
            var end = Math.min(index + 200, outputs.length);
            for (; index < end; index++) {
                var output = outputs[index];
                current = output.label;
                if (output.document) {
                    var view = frame.contentWindow, page = view.document;
                    page.open();
                    hook(view);
                    page.write(output.markup);
                    page.close();
                    scan(page, output.icons);
                } else {
                    var container = document.createElement('div');
                    host.appendChild(container);
                    container.innerHTML = output.markup;
                    scan(container, output.icons);
                }
            }
            if (index < outputs.length) {
                setTimeout(step, 0);
            } else {
                setTimeout(function () {
                    document.getElementById('result').textContent = JSON.stringify(
                        {loaded: outputs.length, calls: calls, carriers: carriers}
                    );
                }, 1500);
            }
        }
        setTimeout(step, 300);
        </script>
        HTML;

    /**
     * Returns the path of the Chrome binary, or `null` when none is installed.
     *
     * The `CHROME_BIN` environment variable takes precedence over the binaries found in `PATH`.
     */
    public static function binary(): string|null
    {
        $configured = getenv('CHROME_BIN');

        if (is_string($configured) && $configured !== '') {
            return is_executable($configured) ? $configured : null;
        }

        $path = getenv('PATH');

        foreach (explode(':', is_string($path) ? $path : '') as $directory) {
            foreach (self::BINARIES as $name) {
                if (is_executable("{$directory}/{$name}")) {
                    return "{$directory}/{$name}";
                }
            }
        }

        return null;
    }

    /**
     * Loads the outputs in Chrome and returns its findings.
     *
     * Hosted GitHub runners do not let Chrome start its sandbox, so it is turned off there and nowhere else.
     *
     * @param string $binary Path of the Chrome binary.
     * @param array $outputs Purified markup with a label, whether it is a whole document, and whether it can hold icons.
     * @param string $directory Directory for the page that Chrome loads.
     *
     * @throws RuntimeException If Chrome cannot be started or returns no findings.
     *
     * @return array Number of outputs loaded, calls recorded and script carriers found.
     *
     * @phpstan-param list<array{label: string, document: bool, icons: bool, markup: string}> $outputs
     *
     * @phpstan-return array{loaded: int, calls: list<string>, carriers: list<string>}
     */
    public static function load(string $binary, array $outputs, string $directory): array
    {
        $page = "{$directory}/harness.html";

        $json = json_encode(
            $outputs,
            JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );

        if (file_put_contents($page, strtr(self::HARNESS, ['__OUTPUTS__' => $json])) === false) {
            throw new RuntimeException(
                "The page '{$page}' cannot be written.",
            );
        }

        $command = [
            $binary,
            '--headless',
            '--disable-gpu',
            '--virtual-time-budget=120000',
            '--dump-dom',
        ];

        if (getenv('GITHUB_ACTIONS') === 'true') {
            $command[] = '--no-sandbox';
        }

        $command[] = 'file://' . implode('/', array_map(rawurlencode(...), explode('/', $page)));

        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);

        $output = $pipes[1] ?? null;

        if (!is_resource($process) || !is_resource($output)) {
            throw new RuntimeException(
                'Chrome cannot be started.',
            );
        }

        $dom = stream_get_contents($output);

        fclose($output);
        proc_close($process);

        if ($dom === false || preg_match('~<pre id="result">(\{[^<]*)</pre>~', $dom, $match) !== 1) {
            throw new RuntimeException(
                'Chrome returned no findings.',
            );
        }

        $result = json_decode(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5), true, 8, JSON_THROW_ON_ERROR);

        if (!is_array($result) || !is_array($result['calls'] ?? null) || !is_array($result['carriers'] ?? null)) {
            throw new RuntimeException(
                'Chrome returned findings in another format.',
            );
        }

        $text = static fn(mixed $value): string => is_string($value) ? $value : '';

        $loaded = $result['loaded'] ?? 0;

        return [
            'loaded' => is_int($loaded) ? $loaded : 0,
            'calls' => array_map($text, array_values($result['calls'])),
            'carriers' => array_map($text, array_values($result['carriers'])),
        ];
    }
}
