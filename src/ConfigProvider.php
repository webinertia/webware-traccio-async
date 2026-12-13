<?php

declare(strict_types=1);

namespace Webware\TraccioAsync;

use PhpDb\Adapter\Adapter;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\Debug\TracyAssets;
use Webware\TraccioAsync\Http\Middleware\Container\TracyAssetsMiddlewareFactory;
use Webware\TraccioAsync\Http\Middleware\Container\TracyBarMiddlewareFactory;
use Webware\TraccioAsync\Http\Middleware\TracyAssetsMiddleware;
use Webware\TraccioAsync\Http\Middleware\TracyBarMiddleware;
use Webware\TraccioAsync\PhpDb\RequestProfilerDelegator;

/**
 * Wires the bar this package renders for a TrueAsync host.
 *
 * The package is self contained: its panels, templates and formatter sit under its own
 * namespace, and it does not require webware/traccio. A host that also uses traccio on
 * another runtime installs both and pipes whichever middleware matches the runtime.
 *
 * @api
 */
final readonly class ConfigProvider
{
    /** @return array<string, mixed> */
    public function getDependencies(): array
    {
        return [
            'invokables' => [
                RequestCollector::class => RequestCollector::class,
                TracyAssets::class      => TracyAssets::class,
            ],
            'factories'  => [
                TracyAssetsMiddleware::class => TracyAssetsMiddlewareFactory::class,
                TracyBarMiddleware::class    => TracyBarMiddlewareFactory::class,
            ],
            'delegators' => [
                Adapter::class => [
                    RequestProfilerDelegator::class,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),
        ];
    }
}
