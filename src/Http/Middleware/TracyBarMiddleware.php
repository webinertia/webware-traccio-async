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
use Tracy\IBarPanel;
use Webware\TraccioAsync\Debug\BarRenderer;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\Debug\RequestPanel;
use Webware\TraccioAsync\Debug\RuntimePanel;
use Webware\TraccioAsync\Debug\RuntimeStats;
use Webware\TraccioAsync\Debug\RuntimeStatsInterface;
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
 *
 * @param list<IBarPanel> $panels Panels contributed by the host, added before the request panel.
 */
final readonly class TracyBarMiddleware implements MiddlewareInterface
{
    private const string HTML = 'text/html';

    /**
     * @param list<IBarPanel> $panels
     */
    public function __construct(
        private RequestCollector $collector,
        private BarRenderer $renderer,
        private bool $debug,
        private array $panels = [],
        private RuntimeStatsInterface $runtime = new RuntimeStats(),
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

        foreach ($this->panels as $panel) {
            $collector->addPanel(
                panel: $panel,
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

        // Taken here, after the handler ran, so the numbers describe the worker at the
        // end of the request rather than before it started.
        $snapshot = $this->runtime->snapshot();
        if (null !== $snapshot) {
            $collector->addPanel(
                panel: new RuntimePanel(
                    snapshot: $snapshot,
                ),
            );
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
