<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use ReflectionClass;
use ReflectionException;
use Tracy\Helpers;

use function dirname;
use function file_get_contents;
use function is_file;

/**
 * Builds the payload Tracy serves from its own `_tracy_bar=js` request.
 *
 * Tracy answers that request with its stylesheet folded into a `<style>` element
 * followed by its scripts, so the bar can style and drive itself. A server that
 * emits a PSR-7 response never runs Tracy's request handler, so this reproduces the
 * same bundle and it is served from a static route instead.
 *
 * @api
 */
final class TracyAssets
{
    /** @var list<string> */
    private const array CSS = [
        'assets/reset.css',
        'Bar/assets/bar.css',
        'assets/toggle.css',
        'assets/table-sort.css',
        'assets/tabs.css',
        'Dumper/assets/dumper-light.css',
        'Dumper/assets/dumper-dark.css',
        'BlueScreen/assets/bluescreen.css',
    ];

    /** @var list<string> */
    private const array JS = [
        'Bar/assets/bar.js',
        'assets/toggle.js',
        'assets/table-sort.js',
        'assets/tabs.js',
        'assets/helpers.js',
        'Dumper/assets/dumper.js',
        'BlueScreen/assets/bluescreen.js',
    ];

    /** @throws ReflectionException */
    public function build(): string
    {
        $root = $this->root();
        $css  = '';

        foreach (self::CSS as $file) {
            $path = "{$root}/{$file}";
            if (is_file($path)) {
                $css .= (string) file_get_contents($path);
            }
        }

        $js = '';

        foreach (self::JS as $file) {
            $path = "{$root}/{$file}";
            if (is_file($path)) {
                $js .= '(function() {' . (string) file_get_contents($path) . '})();' . "\n";
            }
        }

        $style =
            "'use strict';\n(function(){\n"
            . "var el = document.createElement('style');\n"
            . "el.className='tracy-debug';\n"
            . 'el.textContent='
            . Helpers::jsonEncode(Helpers::minifyCss($css))
            . ";\n"
            . "document.head.appendChild(el);\n"
            . "})();\n";

        return $style . $js;
    }

    /** @throws ReflectionException */
    private function root(): string
    {
        $source = new ReflectionClass(Helpers::class)->getFileName();

        return false === $source ? '' : dirname($source);
    }
}
