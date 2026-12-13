<?php

declare(strict_types=1);

/**
 * This file is part of the Webware Traccio Async package.
 *
 * Copyright (c) 2026 Joey Smith <jsmith@webinertia.net>
 * and contributors.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Webware\TraccioAsync;

use PhpDb\Adapter\Adapter;
use Webware\ConfigManager\Attribute\LoadAfter;
use Webware\Traccio\ConfigProvider as TraccioConfigProvider;
use Webware\Traccio\Debug\BarRenderer;
use Webware\Traccio\Debug\RequestCollector;
use Webware\Traccio\Debug\TracyAssets;
use Webware\Traccio\Http\Middleware\Container\TracyAssetsMiddlewareFactory;
use Webware\Traccio\Http\Middleware\Container\TracyBarMiddlewareFactory;
use Webware\Traccio\Http\Middleware\TracyAssetsMiddleware;
use Webware\Traccio\Http\Middleware\TracyBarMiddleware;
use Webware\Traccio\PhpDb\RequestProfilerDelegator;

/**
 * Wires the async bar alongside traccio's own provider.
 *
 * This package's implementations live in traccio's namespaces, because they replace
 * traccio's services. The provider itself keeps this package's own root namespace, as
 * every component's does, and a consumer that registers both aliases the imports.
 *
 * @api
 */
#[LoadAfter(TraccioConfigProvider::class)]
final readonly class ConfigProvider
{
    /** @return array<string, mixed> */
    public function getDependencies(): array
    {
        return [
            'invokables' => [
                BarRenderer::class      => BarRenderer::class,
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
