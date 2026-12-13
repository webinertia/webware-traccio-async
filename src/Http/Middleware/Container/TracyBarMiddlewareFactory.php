<?php

declare(strict_types=1);

namespace Webware\Traccio\Http\Middleware\Container;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Tracy\Helpers;
use Webware\Traccio\Debug\BarRenderer;
use Webware\Traccio\Debug\RequestCollector;
use Webware\Traccio\Http\Middleware\TracyBarMiddleware;

use function is_array;

/** @api */
final class TracyBarMiddlewareFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): TracyBarMiddleware
    {
        /** @var mixed $config */
        $config = $container->get('config');

        return new TracyBarMiddleware(
            collector: $container->get(RequestCollector::class),
            renderer : new BarRenderer(Helpers::createId()),
            debug    : is_array($config) && true === ($config['debug'] ?? false),
        );
    }
}
