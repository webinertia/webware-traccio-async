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

/**
 * The telemetry contract the bar renders against.
 *
 * Implemented by `RuntimeStats`, which reads `ext-true_async`. The seam exists so the
 * middleware can be exercised on a runner that has no extension: there the real
 * implementation reports no snapshot and the panel is omitted.
 *
 * @api
 *
 * @type RuntimeShape = array{
 *     process: array{pid: int, memory_bytes: int, peak_memory_bytes: int},
 *     cpu: array{
 *         count: int,
 *         parallelism: int,
 *         process_percent: float,
 *         system_percent: float,
 *         interval_sec: float,
 *         load: list<float>,
 *     },
 *     coroutines: array{
 *         total: int,
 *         active: int,
 *         running: int,
 *         suspended: int,
 *         queued: int,
 *         completed: int,
 *         microtasks: int,
 *         resumed: int,
 *     },
 *     fibers: array{pool: int, capacity: int, min: int, stack_bytes: int, virtual_bytes: int},
 *     live: list<array{id: int, state: string, spawn: string, suspend: string}>,
 * }
 */
interface RuntimeStatsInterface
{
    /** @return RuntimeShape|null Null when the host cannot report telemetry. */
    public function snapshot(): ?array;
}
