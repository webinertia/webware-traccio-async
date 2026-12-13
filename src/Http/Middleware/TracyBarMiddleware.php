<?php

declare(strict_types=1);

namespace Webware\Traccio\Http\Middleware;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionException;
use RuntimeException;
use Webware\Traccio\Debug\BarRenderer;
use Webware\Traccio\Debug\RequestCollector;
use Webware\Traccio\Debug\RequestSqlPanel;

use function str_contains;
use function str_replace;

/**
 * Collects the bar for the request and writes it into the response.
 *
 * Replaces traccio's TracyDebuggerMiddleware on a TrueAsync host: traccio hands its
 * panels to Tracy's process-wide bar, which a long-running worker never flushes.
 *
 * @api
 */
final readonly class TracyBarMiddleware implements MiddlewareInterface
{
    private const string HTML = 'text/html';

    public function __construct(
        private RequestCollector $collector,
        private BarRenderer $renderer,
        private bool $debug,
    ) {}

    /**
     * @throws ReflectionException
     * @throws RuntimeException
     */
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (! $this->debug) {
            return $handler->handle(
                request: $request,
            );
        }

        $collector = $this->collector->current();
        $collector->addPanel(
            panel: new RequestSqlPanel(
                collector: $collector,
            ),
        );
        $response = $handler->handle(
            request: $request,
        );
        $body = (string) $response->getBody();

        if (! str_contains(
            haystack: $response->getHeaderLine('Content-Type'),
            needle  : self::HTML,
        )) {
            return $response;
        }
        $bar = $this->renderer->render(
            panels: $collector->getPanels(),
        );
        $html = str_contains(
            haystack: $body,
            needle  : '</body>',
        )
            ? str_replace(
                search : '</body>',
                replace: "{$bar}</body>",
                subject: $body,
            )
            : $body . $bar;

        $response->getBody()->rewind();
        $response
            ->getBody()
            ->write(
                string: $html,
            );

        return $response;
    }
}
