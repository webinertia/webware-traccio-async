<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use Tracy\Debugger;
use Tracy\Dumper;

/**
 * Renders a value the way this package's panels show it.
 *
 * Dumper::dump() is unusable on this host: it writes to STDOUT whenever PHP_SAPI is
 * cli, and a TrueAsync worker runs under that SAPI, so the output never reaches the
 * response. Dumper::toHtml() is SAPI independent.
 *
 * @internal
 */
final class Dump
{
    public static function html(mixed $value): string
    {
        $location = true === Debugger::$showLocation
            ? Debugger::$showLocation
            : Dumper::LOCATION_CLASS | Dumper::LOCATION_SOURCE;

        return Dumper::toHtml($value, [
            Dumper::DEPTH        => Debugger::$maxDepth,
            Dumper::ITEMS        => Debugger::$maxItems,
            Dumper::TRUNCATE     => Debugger::$maxLength,
            Dumper::LOCATION     => $location,
            Dumper::KEYS_TO_HIDE => Debugger::$keysToHide,
            Dumper::THEME        => Debugger::$dumpTheme,
            Dumper::LAZY         => true,
        ]);
    }
}
