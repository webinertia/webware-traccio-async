<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use function extract;
use function ob_get_clean;
use function ob_start;

/**
 * Renders this package's panel templates.
 *
 * The templates read their locals from the scope doing the `require`, so they are
 * introduced there rather than assigned as locals this class would appear not to use.
 *
 * @internal
 */
final class Templates
{
    /** @param array<string, mixed> $data */
    public static function render(string $name, array $data): string
    {
        $file = __DIR__ . "/templates/{$name}";

        extract($data);

        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
