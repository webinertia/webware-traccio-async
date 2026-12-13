<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Webware\Traccio\Debug\BarRenderer;
use Webware\Traccio\Debug\RequestCollector;
use Webware\Traccio\Http\Middleware\TracyBarMiddleware;

use function str_contains;
use function strpos;
use function strpos as position;

#[CoversClass(TracyBarMiddleware::class)]
final class TracyBarMiddlewareTest extends TestCase
{
    private static function handler(ResponseInterface $response): RequestHandlerInterface
    {
        return new class($response) implements RequestHandlerInterface {
            public function __construct(
                private readonly ResponseInterface $response,
            ) {}

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response;
            }
        };
    }

    private static function middleware(bool $debug): TracyBarMiddleware
    {
        return new TracyBarMiddleware(
            collector: new RequestCollector(),
            renderer : new BarRenderer('test-request'),
            debug    : $debug,
        );
    }

    #[Test]
    public function aResponseThatIsNotHtmlIsLeftAlone(): void
    {
        $response = new JsonResponse(['rows' => 3]);

        $result = self::middleware(true)->process(new ServerRequest(), self::handler($response));

        static::assertSame('{"rows":3}', (string) $result->getBody());
        static::assertFalse(str_contains((string) $result->getBody(), 'Tracy.Debug.init'));
    }

    #[Test]
    public function debugOffLeavesTheResponseAlone(): void
    {
        $response = new HtmlResponse('<html><body>plain</body></html>');

        $result = self::middleware(false)->process(new ServerRequest(), self::handler($response));

        static::assertSame('<html><body>plain</body></html>', (string) $result->getBody());
        static::assertFalse(str_contains((string) $result->getBody(), 'Tracy.Debug.init'));
    }

    #[Test]
    public function theBarIsAppendedWhenTheResponseHasNoBodyTag(): void
    {
        $response = new HtmlResponse('bare text');

        $body = (string) self::middleware(true)
            ->process(new ServerRequest(), self::handler($response))
            ->getBody();

        static::assertStringContainsString('Tracy.Debug.init', $body);
        static::assertStringStartsWith('bare text', $body);
    }

    #[Test]
    public function theBarIsWrittenIntoAnHtmlResponseBeforeTheClosingBodyTag(): void
    {
        $response = new HtmlResponse('<html><body>page</body></html>');

        $body = (string) self::middleware(true)
            ->process(new ServerRequest(), self::handler($response))
            ->getBody();

        static::assertStringContainsString('Tracy.Debug.init', $body);
        static::assertStringContainsString('_traccio/assets.js', $body);
        static::assertTrue(str_contains($body, '</body>'));
        static::assertLessThan(
            position(
                haystack: $body,
                needle  : '</body>',
            ),
            position(
                haystack: $body,
                needle  : 'Tracy.Debug.init',
            ),
            'The bar must appear before the closing body tag.',
        );
    }
}
