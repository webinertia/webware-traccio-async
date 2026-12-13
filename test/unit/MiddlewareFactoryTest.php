<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequest;
use Mezzio\Router\RouteCollectorInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tracy\Debugger;
use Tracy\IBarPanel;
use Webware\TraccioAsync\Debug\ConfigPanel;
use Webware\TraccioAsync\Debug\DebuggerSetup;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\Debug\RoutesPanel;
use Webware\TraccioAsync\Debug\TracyAssets;
use Webware\TraccioAsync\Http\Middleware\Container\TracyAssetsMiddlewareFactory;
use Webware\TraccioAsync\Http\Middleware\Container\TracyBarMiddlewareFactory;
use Webware\TraccioAsync\Http\Middleware\TracyAssetsMiddleware;
use Webware\TraccioAsync\Http\Middleware\TracyBarMiddleware;

use function array_map;
use function var_export;

#[CoversClass(TracyAssetsMiddlewareFactory::class)]
#[CoversClass(TracyBarMiddlewareFactory::class)]
final class MiddlewareFactoryTest extends TestCase
{
    private static function pageHandler(): RequestHandlerInterface
    {
        return new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new HtmlResponse('<html><body>page</body></html>');
            }
        };
    }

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
    public function theBarFactoryContributesTheRoutesPanelOnlyWhenARouterIsRegistered(): void
    {
        $collector = new RequestCollector();

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container
            ->method('get')
            ->willReturnCallback(static fn(string $id): mixed => match ($id) {
                'config'                       => ['debug' => true],
                RouteCollectorInterface::class => self::createStub(RouteCollectorInterface::class),
                default                        => $collector,
            });

        $middleware = new TracyBarMiddlewareFactory()($container);
        $middleware->process(new ServerRequest(), self::pageHandler());

        $panels = array_map(
            callback: static fn(IBarPanel $panel): string => $panel::class,
            array   : $collector->current()->getPanels(),
        );

        static::assertContains(ConfigPanel::class, $panels);
        static::assertContains(RoutesPanel::class, $panels);
    }

    #[Test]
    public function theBarFactoryOmitsTheRoutesPanelWithoutARouter(): void
    {
        $collector = new RequestCollector();

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(false);
        $container
            ->method('get')
            ->willReturnCallback(static fn(string $id): mixed => match ($id) {
                'config' => ['debug' => true],
                default  => $collector,
            });

        $middleware = new TracyBarMiddlewareFactory()($container);
        $middleware->process(new ServerRequest(), self::pageHandler());

        $panels = array_map(
            callback: static fn(IBarPanel $panel): string => $panel::class,
            array   : $collector->current()->getPanels(),
        );

        static::assertContains(ConfigPanel::class, $panels);
        static::assertNotContains(RoutesPanel::class, $panels);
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
