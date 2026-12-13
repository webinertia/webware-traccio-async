<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Http\Middleware\Container;

use Mezzio\Router\RouteCollectorInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Tracy\Debugger;
use Tracy\Helpers;
use Webware\TraccioAsync\Debug\BarRenderer;
use Webware\TraccioAsync\Debug\ConfigPanel;
use Webware\TraccioAsync\Debug\DebuggerSetup;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\Debug\RoutesPanel;
use Webware\TraccioAsync\Http\Middleware\TracyBarMiddleware;

use function interface_exists;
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
        /** @var array<array-key, mixed> $config */
        $config = $container->get('config');
        $debug  = true === ($config['debug'] ?? false);

        /** @var mixed $tracy */
        $tracy = $config[Debugger::class] ?? null;

        if ($debug && is_array($tracy)) {
            DebuggerSetup::apply($tracy);
        }

        $routes = interface_exists(RouteCollectorInterface::class)
        && $container->has(RouteCollectorInterface::class)
            ? $container->get(RouteCollectorInterface::class)
            : null;

        return new TracyBarMiddleware(
            collector  : $container->get(RequestCollector::class),
            renderer   : new BarRenderer(Helpers::createId()),
            debug      : $debug,
            configPanel: new ConfigPanel($config),
            routesPanel: $routes instanceof RouteCollectorInterface ? new RoutesPanel($routes) : null,
        );
    }
}
