<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Http\Middleware;

use Laminas\Diactoros\Exception\InvalidArgumentException;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\Stream;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionException;
use RuntimeException;
use Webware\TraccioAsync\Debug\TracyAssets;

use function str_ends_with;

/**
 * Serves the Tracy asset bundle the loader script asks for.
 *
 * Tracy answers this from its own `_tracy_bar=js` request. A server that emits a
 * PSR-7 response never runs that handler, so the bundle is built here and served at
 * a fixed path. The extension can serve it from a mount too; this keeps the package
 * working without a host configuration.
 *
 * @api
 */
final readonly class TracyAssetsMiddleware implements MiddlewareInterface
{
    public const string PATH = '/_traccio/assets.js';

    public function __construct(
        private TracyAssets $assets,
    ) {}

    /**
     * @throws InvalidArgumentException
     * @throws ReflectionException
     * @throws RuntimeException
     */
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (! str_ends_with(
            haystack: $request->getUri()->getPath(),
            needle  : self::PATH,
        )) {
            return $handler->handle(
                request: $request,
            );
        }

        $stream = new Stream('php://temp', 'wb+');
        $stream->write(
            string: $this->assets->build(),
        );
        $stream->rewind();

        return new Response(
            body   : $stream,
            status : 200,
            headers: [
                'Content-Type'  => ['application/javascript; charset=UTF-8'],
                'Cache-Control' => ['public, max-age=864000'],
            ],
        );
    }
}
