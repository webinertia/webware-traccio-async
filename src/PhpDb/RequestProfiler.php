<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\PhpDb;

use Override;
use PhpDb\Adapter\Exception\InvalidArgumentException;
use PhpDb\Adapter\Exception\RuntimeException;
use PhpDb\Adapter\Profiler\ProfilerInterface;
use PhpDb\Adapter\StatementContainerInterface;
use Webware\TraccioAsync\Debug\RequestCollector;

/**
 * Routes profile records to the request that is running.
 *
 * One instance is installed on the adapter for the life of the worker. It resolves
 * the current request's profiler at record time, which keeps concurrent requests off
 * each other's SQL panels.
 *
 * @api
 */
final readonly class RequestProfiler implements ProfilerInterface
{
    public function __construct(
        private RequestCollector $collector,
    ) {}

    /** @throws RuntimeException */
    #[Override]
    public function profilerFinish(): ProfilerInterface
    {
        $this->collector->current()->getProfiler()->profilerFinish();

        return $this;
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    #[Override]
    public function profilerStart(StatementContainerInterface|string $target): ProfilerInterface
    {
        $this->collector
            ->current()
            ->getProfiler()
            ->profilerStart(
                target: $target,
            );

        return $this;
    }
}
