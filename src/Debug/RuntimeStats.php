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

use Async\Coroutine;
use Override;

use function array_count_values;
use function array_map;
use function array_slice;
use function array_values;
use function Async\available_parallelism;
use function Async\cpu_usage;
use function Async\get_coroutines;
use function Async\runtime_stats;
use function function_exists;
use function getmypid;
use function is_array;
use function memory_get_peak_usage;
use function memory_get_usage;

/**
 * Reads the TrueAsync runtime's own telemetry into a single snapshot.
 *
 * Every line here needs `ext-true_async`, so this is the package's second extension
 * boundary and `codecov.yml` excludes it, the same way it excludes
 * `AsyncContextLocator`. The panel takes the finished snapshot, which keeps rendering
 * measurable on a runner that has no extension.
 *
 * @internal
 *
 * @import-type RuntimeShape from RuntimeStatsInterface
 */
final class RuntimeStats implements RuntimeStatsInterface
{
    private const int MAX_LIVE = 25;

    /** @return RuntimeShape|null Null when the host has no TrueAsync extension. */
    #[Override]
    public function snapshot(): ?array
    {
        if (! function_exists(
            function: 'Async\runtime_stats',
        )) {
            return null;
        }

        /**
         * The extension documents these keys as always present.
         *
         * @var array{
         *     coroutines_total: int,
         *     coroutines_active: int,
         *     microtasks_queue: int,
         *     resumed_queue: int,
         *     fiber_pool_count: int,
         *     fiber_pool_capacity: int,
         *     fiber_pool_min: int,
         *     fiber_stack_size: int,
         *     fiber_pool_virtual_bytes: int,
         * } $stats
         */
        $stats = runtime_stats();

        /**
         * @var array{
         *     cpu_count: int,
         *     process_percent: float,
         *     system_percent: float,
         *     interval_sec: float,
         *     loadavg?: list<float>|null,
         * } $cpu
         */
        $cpu = cpu_usage();

        /** @var list<Coroutine> $coroutines */
        $coroutines = get_coroutines();

        $states = array_count_values(array_map(
            callback: $this->state(...),
            array   : $coroutines,
        ));

        return [
            'process'    => [
                'pid'               => (int) getmypid(),
                'memory_bytes'      => memory_get_usage(
                    real_usage: true,
                ),
                'peak_memory_bytes' => memory_get_peak_usage(
                    real_usage: true,
                ),
            ],
            'cpu'        => [
                'count'           => $cpu['cpu_count'],
                'parallelism'     => available_parallelism(),
                'process_percent' => $cpu['process_percent'],
                'system_percent'  => $cpu['system_percent'],
                'interval_sec'    => $cpu['interval_sec'],
                'load'            => $this->load($cpu),
            ],
            'coroutines' => [
                'total'      => $stats['coroutines_total'],
                'active'     => $stats['coroutines_active'],
                'running'    => $states['running'] ?? 0,
                'suspended'  => $states['suspended'] ?? 0,
                'queued'     => $states['queued'] ?? 0,
                'completed'  => $states['completed'] ?? 0,
                'microtasks' => $stats['microtasks_queue'],
                'resumed'    => $stats['resumed_queue'],
            ],
            'fibers'     => [
                'pool'          => $stats['fiber_pool_count'],
                'capacity'      => $stats['fiber_pool_capacity'],
                'min'           => $stats['fiber_pool_min'],
                'stack_bytes'   => $stats['fiber_stack_size'],
                'virtual_bytes' => $stats['fiber_pool_virtual_bytes'],
            ],
            'live'       => array_values(array_map(
                callback: $this->describe(...),
                array   : array_slice(
                    array : $coroutines,
                    offset: 0,
                    length: self::MAX_LIVE,
                ),
            )),
        ];
    }

    /** @return array{id: int, state: string, spawn: string, suspend: string} */
    private function describe(Coroutine $coroutine): array
    {
        return [
            'id'      => $coroutine->getId(),
            'state'   => $this->state($coroutine),
            'spawn'   => $coroutine->getSpawnLocation(),
            'suspend' => $coroutine->getSuspendLocation(),
        ];
    }

    /**
     * @param array<string, mixed> $cpu
     *
     * @return list<float>
     */
    private function load(array $cpu): array
    {
        /** @var list<float>|null $load */
        $load = $cpu['loadavg'] ?? null;

        return is_array($load) ? array_values($load) : [];
    }

    private function state(Coroutine $coroutine): string
    {
        return match (true) {
            $coroutine->isCompleted() => 'completed',
            $coroutine->isCancelled() => 'cancelled',
            $coroutine->isRunning()   => 'running',
            $coroutine->isQueued()    => 'queued',
            $coroutine->isStarted()   => 'suspended',
            default                   => 'pending',
        };
    }
}
