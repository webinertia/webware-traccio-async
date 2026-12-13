<?php

declare(strict_types=1);

/*
 * This file is part of the Webware Traccio Async package.
 *
 * Copyright (c) 2025-2026 Joey Smith <jsmith@webinertia.net>
 * and contributors.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Webware\TraccioAsync\Debug;

use Override;
use Tracy\IBarPanel;

/**
 * Shows what the TrueAsync runtime did while the request ran.
 *
 * The snapshot is taken when the bar is built, so the numbers describe the worker at the
 * end of the request: the coroutines it still holds, the scheduler queues, the fiber pool
 * and the CPU load the process is under. Requests handled earlier on the same worker are
 * not part of it, which is the point: this is per-request observability on a runtime whose
 * workers are long lived.
 *
 * @api
 *
 * @import-type RuntimeShape from RuntimeStatsInterface
 */
final readonly class RuntimePanel implements IBarPanel
{
    /** @param RuntimeShape $snapshot */
    public function __construct(
        private array $snapshot,
    ) {}

    #[Override]
    public function getPanel(): string
    {
        return Templates::render(
            name: 'runtime.panel.phtml',
            data: ['snapshot' => $this->snapshot],
        );
    }

    #[Override]
    public function getTab(): string
    {
        return Templates::render(
            name: 'runtime.tab.phtml',
            data: [
                'coroutines' => $this->snapshot['coroutines']['active'],
                'cpu'        => $this->snapshot['cpu']['process_percent'],
                'fibers'     => $this->snapshot['fibers']['pool'],
            ],
        );
    }
}
