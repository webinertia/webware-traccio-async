<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\TraccioAsync\Debug\RuntimePanel;

use function str_contains;

#[CoversClass(RuntimePanel::class)]
final class RuntimePanelTest extends TestCase
{
    /**
     * @param list<array{id: int, state: string, spawn: string, suspend: string}> $live
     *
     * @return array{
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
    private static function snapshot(array $live = []): array
    {
        return [
            'process'    => [
                'pid'               => 4321,
                'memory_bytes'      => 33_554_432,
                'peak_memory_bytes' => 41_943_040,
            ],
            'cpu'        => [
                'count'           => 8,
                'parallelism'     => 8,
                'process_percent' => 12.5,
                'system_percent'  => 31.0,
                'interval_sec'    => 1.5,
                'load'            => [0.5, 0.75, 1.0],
            ],
            'coroutines' => [
                'total'      => 6,
                'active'     => 4,
                'running'    => 1,
                'suspended'  => 2,
                'queued'     => 1,
                'completed'  => 2,
                'microtasks' => 3,
                'resumed'    => 0,
            ],
            'fibers'     => [
                'pool'          => 2,
                'capacity'      => 5,
                'min'           => 4,
                'stack_bytes'   => 2_097_152,
                'virtual_bytes' => 4_194_304,
            ],
            'live'       => $live,
        ];
    }

    #[Test]
    public function aRuntimeWithoutLoadAverageSaysSo(): void
    {
        $snapshot                = self::snapshot();
        $snapshot['cpu']['load'] = [];

        static::assertStringContainsString(
            'n/a',
            new RuntimePanel(
                snapshot: $snapshot,
            )->getPanel(),
        );
    }

    #[Test]
    public function thePanelListsTheLiveCoroutines(): void
    {
        $panel = new RuntimePanel(
            snapshot: self::snapshot([
                [
                    'id'      => 42,
                    'state'   => 'suspended',
                    'spawn'   => '/app/src/Handler.php:31',
                    'suspend' => '/app/vendor/php-db/Connection.php:88',
                ],
            ]),
        )->getPanel();

        foreach (['42', 'suspended', '/app/src/Handler.php:31', '/app/vendor/php-db/Connection.php:88'] as $expected) {
            static::assertTrue(
                str_contains($panel, $expected),
                "The live table does not report {$expected}.",
            );
        }

        static::assertFalse(str_contains($panel, 'No coroutines.'));
    }

    #[Test]
    public function thePanelReportsProcessCpuAndSchedulerFigures(): void
    {
        $panel = new RuntimePanel(
            snapshot: self::snapshot(),
        )->getPanel();

        foreach ([
            'Async Runtime',
            '4321',
            '32.0 MB',
            '40.0 MB',
            '12.5%',
            '31.0%',
            '1.50s',
            '0.50 / 0.75 / 1.00',
            '2 / 5',
            'No coroutines.',
        ] as $expected) {
            static::assertTrue(
                str_contains($panel, $expected),
                "The panel does not report {$expected}.",
            );
        }
    }

    #[Test]
    public function theTabSummarisesTheRuntime(): void
    {
        $tab = new RuntimePanel(
            snapshot: self::snapshot(),
        )->getTab();

        static::assertStringContainsString('Async: 4 coro / 12% cpu / 2 fibers', $tab);
    }
}
