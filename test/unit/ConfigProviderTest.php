<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PhpDb\Adapter\Adapter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Traccio\Debug\BarRenderer;
use Webware\Traccio\Debug\RequestCollector;
use Webware\Traccio\Debug\TracyAssets;
use Webware\Traccio\Http\Middleware\Container\TracyAssetsMiddlewareFactory;
use Webware\Traccio\Http\Middleware\Container\TracyBarMiddlewareFactory;
use Webware\Traccio\Http\Middleware\TracyAssetsMiddleware;
use Webware\Traccio\Http\Middleware\TracyBarMiddleware;
use Webware\Traccio\PhpDb\RequestProfilerDelegator;
use Webware\TraccioAsync\ConfigProvider;

#[CoversClass(ConfigProvider::class)]
#[CoversMethod(ConfigProvider::class, '__invoke')]
#[CoversMethod(ConfigProvider::class, 'getDependencies')]
final class ConfigProviderTest extends TestCase
{
    #[Test]
    public function wiresTheAsyncBarOverTraccio(): void
    {
        $dependencies = [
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

        static::assertSame($dependencies, new ConfigProvider()->getDependencies());
        static::assertSame(['dependencies' => $dependencies], new ConfigProvider()->__invoke());
    }
}
