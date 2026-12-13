<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\PhpDb;

use PhpDb\Adapter\Adapter;
use PhpDb\Adapter\AdapterInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\TraccioAsync\Debug\RequestCollector;

/**
 * Installs the request-routing profiler on the adapter.
 *
 * Traccio's delegator installs one Profiler per adapter, and a worker keeps that
 * adapter for its whole life, so every request's queries would land in one list.
 * This installs a profiler that resolves the running request's collector instead.
 *
 * @api
 */
final readonly class RequestProfilerDelegator
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container, string $name, callable $callback): AdapterInterface
    {
        /** @var Adapter&AdapterInterface $adapter */
        $adapter = $callback($container, $name);
        $adapter->setProfiler(new RequestProfiler($container->get(RequestCollector::class)));

        return $adapter;
    }
}
