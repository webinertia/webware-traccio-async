<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use Tracy\Debugger;

use function array_filter;
use function array_values;
use function is_array;
use function is_bool;
use function is_int;
use function is_string;

/**
 * Applies the host's Tracy configuration once per worker.
 *
 * Debugger::enable() is deliberately not called. It installs handlers that render into
 * PHP's output stream, which a server framing a PSR-7 response never flushes, and this
 * package renders the bar into the response itself. What the panels read while dumping
 * is the property set below.
 *
 * @internal
 */
final class DebuggerSetup
{
    private static bool $applied = false;

    /** @param array<array-key, mixed> $config */
    public static function apply(array $config): void
    {
        if (self::$applied) {
            return;
        }

        self::$applied = true;

        /** @var mixed $theme */
        $theme = $config['dumpTheme'] ?? null;
        if (is_string($theme)) {
            Debugger::$dumpTheme = $theme;
        }

        /** @var mixed $location */
        $location = $config['showLocation'] ?? null;
        if (is_bool($location)) {
            Debugger::$showLocation = $location;
        }

        /** @var mixed $keys */
        $keys = $config['keysToHide'] ?? null;
        if (is_array($keys)) {
            Debugger::$keysToHide = array_values(
                array_filter(
                    array   : $keys,
                    callback: is_string(...),
                ),
            );
        }

        /** @var mixed $depth */
        $depth = $config['maxDepth'] ?? null;
        if (is_int($depth)) {
            Debugger::$maxDepth = $depth;
        }

        /** @var mixed $items */
        $items = $config['maxItems'] ?? null;
        if (is_int($items)) {
            Debugger::$maxItems = $items;
        }

        /** @var mixed $length */
        $length = $config['maxLength'] ?? null;
        if (is_int($length)) {
            Debugger::$maxLength = $length;
        }
    }

    /** @internal */
    public static function reset(): void
    {
        self::$applied = false;
    }
}
