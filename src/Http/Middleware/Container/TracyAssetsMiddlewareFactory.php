<?php

declare(strict_types=1);

namespace Webware\Traccio\Http\Middleware\Container;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\Traccio\Debug\TracyAssets;
use Webware\Traccio\Http\Middleware\TracyAssetsMiddleware;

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
