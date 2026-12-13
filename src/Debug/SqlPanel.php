<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use Override;
use Tracy\IBarPanel;

/**
 * The database panel for one request.
 *
 * The adapter's profiler is replaced on this host by one that resolves the running
 * request, so this panel reads the request's own profiler rather than the adapter.
 *
 * @api
 *
 * @import-type FormattedDataShape from ProfilerDataFormatter
 */
final readonly class SqlPanel implements IBarPanel
{
    public function __construct(
        private Collector $collector,
    ) {}

    #[Override]
    public function getPanel(): string
    {
        return Templates::render(
            name: 'database.panel.phtml',
            data: $this->format(),
        );
    }

    #[Override]
    public function getTab(): string
    {
        $summary = $this->format()['summary'];

        return Templates::render(
            name: 'database.tab.phtml',
            data: [
                'count' => $summary['total_queries'],
                'total' => $summary['total_elapsed'],
            ],
        );
    }

    /** @return FormattedDataShape */
    private function format(): array
    {
        return new ProfilerDataFormatter()->format(
            profiles: $this->collector->getProfiler()->getProfiles(),
        );
    }
}
