<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Http\Middleware;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionException;
use RuntimeException;
use Webware\TraccioAsync\Debug\BarRenderer;
use Webware\TraccioAsync\Debug\ConfigPanel;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\Debug\RequestPanel;
use Webware\TraccioAsync\Debug\RoutesPanel;
use Webware\TraccioAsync\Debug\SqlPanel;

use function str_contains;
use function str_replace;

/**
 * Collects the bar for the request and writes it into the response.
 *
 * Replaces traccio's TracyDebuggerMiddleware on a TrueAsync host: traccio hands its
 * panels to Tracy's process-wide bar, which a long-running worker never flushes. It
 * also replaces traccio's RequestPanelMiddleware, so the panels those two middleware
 * would have added are contributed here, to the request's own collector.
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
        private ?ConfigPanel $configPanel = null,
        private ?RoutesPanel $routesPanel = null,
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
            panel: new SqlPanel(
                collector: $collector,
            ),
        );

        if ($this->configPanel instanceof ConfigPanel) {
            $collector->addPanel(
                panel: $this->configPanel,
            );
        }

        if ($this->routesPanel instanceof RoutesPanel) {
            $collector->addPanel(
                panel: $this->routesPanel,
            );
        }

        // traccio's RequestPanel dumps through Dumper::dump(), which writes to STDOUT
        // under the cli SAPI this server runs, so the request is dumped with toHtml().
        $collector->addPanel(
            panel: new RequestPanel(
                request: $request,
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
