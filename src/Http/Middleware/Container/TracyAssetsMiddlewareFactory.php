<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Http\Middleware\Container;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\TraccioAsync\Debug\TracyAssets;
use Webware\TraccioAsync\Http\Middleware\TracyAssetsMiddleware;

/** @api */
final class TracyAssetsMiddlewareFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): TracyAssetsMiddleware
    {
        return new TracyAssetsMiddleware($container->get(TracyAssets::class));
    }
}
