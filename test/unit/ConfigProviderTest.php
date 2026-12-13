<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PhpDb\Adapter\Adapter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\TraccioAsync\ConfigProvider;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\Debug\TracyAssets;
use Webware\TraccioAsync\Http\Middleware\Container\TracyAssetsMiddlewareFactory;
use Webware\TraccioAsync\Http\Middleware\Container\TracyBarMiddlewareFactory;
use Webware\TraccioAsync\Http\Middleware\TracyAssetsMiddleware;
use Webware\TraccioAsync\Http\Middleware\TracyBarMiddleware;
use Webware\TraccioAsync\PhpDb\RequestProfilerDelegator;

#[CoversClass(ConfigProvider::class)]
#[CoversMethod(ConfigProvider::class, '__invoke')]
#[CoversMethod(ConfigProvider::class, 'getDependencies')]
final class ConfigProviderTest extends TestCase
{
    #[Test]
    public function wiresTheBarThisPackageRenders(): void
    {
        $dependencies = [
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

        static::assertSame($dependencies, new ConfigProvider()->getDependencies());
        static::assertSame(['dependencies' => $dependencies], new ConfigProvider()->__invoke());
    }
}
