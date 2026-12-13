<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Webware\TraccioAsync\Debug\TracyAssets;
use Webware\TraccioAsync\Http\Middleware\TracyAssetsMiddleware;

use function str_contains;
use function strlen;

#[CoversClass(TracyAssets::class)]
#[CoversClass(TracyAssetsMiddleware::class)]
final class TracyAssetsTest extends TestCase
{
    #[Test]
    public function anyOtherPathReachesTheHandler(): void
    {
        $response = new TracyAssetsMiddleware(new TracyAssets())->process(
            new ServerRequest()->withUri(
                new ServerRequest()
                    ->getUri()
                    ->withPath('/db'),
            ),
            $this->handler(),
        );

        static::assertSame(204, $response->getStatusCode());
    }

    #[Test]
    public function theBundleCarriesTracysStyleAndScripts(): void
    {
        $bundle = new TracyAssets()->build();

        static::assertStringContainsString("document.createElement('style')", $bundle);
        static::assertStringContainsString('Tracy', $bundle);
        static::assertGreaterThan(10_000, strlen($bundle));
    }

    #[Test]
    public function theMiddlewareServesTheBundle(): void
    {
        $middleware = new TracyAssetsMiddleware(new TracyAssets());

        $response = $middleware->process(
            new ServerRequest()->withUri(
                new ServerRequest()
                    ->getUri()
                    ->withPath('/_traccio/assets.js'),
            ),
            $this->handler(),
        );

        static::assertSame(200, $response->getStatusCode());
        static::assertSame(
            'application/javascript; charset=UTF-8',
            $response->getHeaderLine('Content-Type'),
        );
        static::assertTrue(str_contains((string) $response->getBody(), 'Tracy'));
    }

    private function handler(): RequestHandlerInterface
    {
        return new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('', 204);
            }
        };
    }
}
