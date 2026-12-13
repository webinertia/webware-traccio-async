<?php

declare(strict_types=1);

namespace Webware\Traccio\Debug;

use Override;
use Tracy\IBarPanel;

use function count;
use function htmlspecialchars;
use function is_array;
use function is_numeric;
use function number_format;

use const ENT_QUOTES;

/**
 * The database panel for one request.
 *
 * Traccio's panel reads the adapter, whose profiler is shared by the whole worker.
 * This one reads the request's own collector, so a panel shows only the queries the
 * request that produced it ran.
 *
 * @api
 */
final readonly class RequestSqlPanel implements IBarPanel
{
    public function __construct(
        private Collector $collector,
    ) {}

    #[Override]
    public function getPanel(): string
    {
        $profiles = $this->collector->getProfiler()->getProfiles();
        if ([] === $profiles) {
            return '<h1>Queries</h1><p>No query ran for this request.</p>';
        }

        $rows  = '';
        $total = 0.0;

        foreach ($profiles as $profile) {
            /** @var mixed $profile */
            if (! is_array($profile)) {
                continue;
            }

            $elapsed = is_numeric(
                value: $profile['elapse'] ?? null,
            )
                ? (float) $profile['elapse']
                : 0.0;
            $total += $elapsed;
            $rows .=
                '<tr><td>'
                . number_format(
                    num     : $elapsed * 1_000,
                    decimals: 3,
                )
                . ' ms</td><td><code>'
                . htmlspecialchars(
                    string: (string) ($profile['sql'] ?? ''),
                    flags : ENT_QUOTES,
                )
                . '</code></td></tr>';
        }

        return (
            '<h1>Queries</h1><table><tbody>'
                . $rows
                . '</tbody></table><p>Total '
                . number_format(
                    num     : $total * 1_000,
                    decimals: 3,
                )
                . ' ms</p>'
        );
    }

    #[Override]
    public function getTab(): string
    {
        return (
            '<span title="Queries">SQL '
                . count(
                    value: $this->collector->getProfiler()->getProfiles(),
                )
                . '</span>'
        );
    }
}
