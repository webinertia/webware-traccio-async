<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\PhpDb;

use Override;
use PhpDb\Adapter\Exception\InvalidArgumentException;
use PhpDb\Adapter\Exception\RuntimeException;
use PhpDb\Adapter\Profiler\Profiler;
use PhpDb\Adapter\Profiler\ProfilerInterface;
use PhpDb\Adapter\StatementContainerInterface;
use Webware\TraccioAsync\Debug\RequestCollector;

use function Async\current_coroutine;

/**
 * Routes profile records to the request, and within it to the coroutine that is running.
 *
 * One instance is installed on the adapter for the life of the worker. It resolves the
 * request's collector at record time, so concurrent requests stay off each other's SQL
 * panels, and the collector hands each coroutine its own profiler because a fan-out would
 * otherwise interleave start and finish on one instance.
 *
 * @api
 */
final readonly class RequestProfiler implements ProfilerInterface
{
    public function __construct(
        private RequestCollector $collector,
    ) {}

    private static function coroutineId(): int
    {
        return current_coroutine()->getId();
    }

    /** @throws RuntimeException */
    #[Override]
    public function profilerFinish(): ProfilerInterface
    {
        $this->profiler()->profilerFinish();

        return $this;
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    #[Override]
    public function profilerStart(StatementContainerInterface|string $target): ProfilerInterface
    {
        $this->profiler()->profilerStart(
            target: $target,
        );

        return $this;
    }

    private function profiler(): Profiler
    {
        return $this->collector
            ->current()
            ->profilerFor(
                coroutineId: self::coroutineId(),
            );
    }
}
