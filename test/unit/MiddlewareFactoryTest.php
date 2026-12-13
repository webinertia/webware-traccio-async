<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Tracy\Debugger;
use Webware\TraccioAsync\Debug\DebuggerSetup;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\Debug\TracyAssets;
use Webware\TraccioAsync\Http\Middleware\Container\TracyAssetsMiddlewareFactory;
use Webware\TraccioAsync\Http\Middleware\Container\TracyBarMiddlewareFactory;
use Webware\TraccioAsync\Http\Middleware\TracyAssetsMiddleware;
use Webware\TraccioAsync\Http\Middleware\TracyBarMiddleware;

use function var_export;

#[CoversClass(TracyAssetsMiddlewareFactory::class)]
#[CoversClass(TracyBarMiddlewareFactory::class)]
final class MiddlewareFactoryTest extends TestCase
{
    #[Test]
    public function theAssetFactoryBuildsTheMiddleware(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn(new TracyAssets());

        static::assertInstanceOf(
            TracyAssetsMiddleware::class,
            new TracyAssetsMiddlewareFactory()($container),
        );
    }

    #[Test]
    public function theBarFactoryAppliesTheTracyConfiguration(): void
    {
        DebuggerSetup::reset();
        $theme = Debugger::$dumpTheme;

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(false);
        $container
            ->method('get')
            ->willReturnCallback(static fn(string $id): mixed => match ($id) {
                'config' => [
                    'debug'         => true,
                    Debugger::class => ['dumpTheme' => 'dark'],
                ],
                default  => new RequestCollector(),
            });

        try {
            new TracyBarMiddlewareFactory()($container);

            static::assertSame('dark', Debugger::$dumpTheme);
        } finally {
            Debugger::$dumpTheme = $theme;
            DebuggerSetup::reset();
        }
    }

    #[Test]
    public function theBarFactoryReadsTheDebugFlag(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container
            ->method('get')
            ->willReturnCallback(static fn(string $id): mixed => match ($id) {
                'config' => ['debug' => true],
                default  => new RequestCollector(),
            });

        $middleware = new TracyBarMiddlewareFactory()($container);

        static::assertInstanceOf(TracyBarMiddleware::class, $middleware);
        static::assertStringContainsString('debug', var_export(
            value : $middleware,
            return: true,
        ));
    }
}
