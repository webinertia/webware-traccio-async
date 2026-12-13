<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\ServerRequest;
use Mezzio\Router\RouteCollectorInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tracy\IBarPanel;
use Webware\TraccioAsync\Debug\BarRenderer;
use Webware\TraccioAsync\Debug\Collector;
use Webware\TraccioAsync\Debug\ConfigPanel;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\Debug\RequestPanel;
use Webware\TraccioAsync\Debug\RoutesPanel;
use Webware\TraccioAsync\Debug\RuntimePanel;
use Webware\TraccioAsync\Debug\RuntimeStatsInterface;
use Webware\TraccioAsync\Debug\SqlPanel;
use Webware\TraccioAsync\Http\Middleware\TracyBarMiddleware;

use function array_map;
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

    private static function middleware(
        bool $debug,
        ?RuntimeStatsInterface $runtime = null,
    ): TracyBarMiddleware {
        return new TracyBarMiddleware(
            collector: new RequestCollector(),
            renderer : new BarRenderer('test-request'),
            debug    : $debug,
            runtime  : $runtime ?? self::runtime(),
        );
    }

    private static function page(): HtmlResponse
    {
        return new HtmlResponse('<html><body>page</body></html>');
    }

    /** @return list<class-string<IBarPanel>> */
    private static function panelTypes(Collector $collector): array
    {
        return array_map(
            callback: static fn(IBarPanel $panel): string => $panel::class,
            array   : $collector->getPanels(),
        );
    }

    private static function runtime(?array $snapshot = null): RuntimeStatsInterface
    {
        $runtime = self::createStub(RuntimeStatsInterface::class);
        $runtime->method('snapshot')->willReturn($snapshot);

        return $runtime;
    }

    /** @return array<string, mixed> */
    private static function telemetry(): array
    {
        return [
            'process'    => ['pid' => 1, 'memory_bytes' => 1024, 'peak_memory_bytes' => 2048],
            'cpu'        => [
                'count'           => 1,
                'parallelism'     => 1,
                'process_percent' => 1.0,
                'system_percent'  => 2.0,
                'interval_sec'    => 0.0,
                'load'            => [],
            ],
            'coroutines' => [
                'total'      => 1,
                'active'     => 1,
                'running'    => 1,
                'suspended'  => 0,
                'queued'     => 0,
                'completed'  => 0,
                'microtasks' => 0,
                'resumed'    => 0,
            ],
            'fibers'     => [
                'pool'          => 0,
                'capacity'      => 1,
                'min'           => 1,
                'stack_bytes'   => 1024,
                'virtual_bytes' => 0,
            ],
            'live'       => [],
        ];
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
    public function eachRequestGetsItsOwnRequestPanel(): void
    {
        $collector  = new RequestCollector();
        $pending    = $collector->current();
        $middleware = new TracyBarMiddleware(
            collector: $collector,
            renderer : new BarRenderer('test-request'),
            debug    : true,
            runtime  : self::runtime(),
        );

        $middleware->process(new ServerRequest(), self::handler(self::page()));
        $middleware->process(new ServerRequest(), self::handler(self::page()));

        $panels = $pending->getPanels();
        $first  = $panels[1] ?? null;
        $second = $panels[3] ?? null;

        static::assertInstanceOf(RequestPanel::class, $first);
        static::assertInstanceOf(RequestPanel::class, $second);
        static::assertNotSame(
            $first,
            $second,
            'A later request must not overwrite an earlier request\'s panel.',
        );
    }

    #[Test]
    public function panelsWhoseDependenciesAreAbsentAreOmitted(): void
    {
        $collector  = new RequestCollector();
        $pending    = $collector->current();
        $middleware = new TracyBarMiddleware(
            collector: $collector,
            renderer : new BarRenderer('test-request'),
            debug    : true,
            runtime  : self::runtime(),
        );

        $middleware->process(new ServerRequest(), self::handler(self::page()));

        static::assertSame(
            [SqlPanel::class, RequestPanel::class],
            self::panelTypes($pending),
        );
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

    #[Test]
    public function theRequestCollectsThePanelsTraccioShows(): void
    {
        $collector  = new RequestCollector();
        $pending    = $collector->current();
        $middleware = new TracyBarMiddleware(
            collector: $collector,
            renderer : new BarRenderer('test-request'),
            debug    : true,
            panels   : [
                new ConfigPanel([]),
                new RoutesPanel($this->createStub(RouteCollectorInterface::class)),
            ],
            runtime  : self::runtime(),
        );

        $middleware->process(new ServerRequest(), self::handler(self::page()));

        static::assertSame(
            [
                SqlPanel::class,
                ConfigPanel::class,
                RoutesPanel::class,
                RequestPanel::class,
            ],
            self::panelTypes($pending),
        );
    }

    #[Test]
    public function theRuntimePanelIsAddedWhenTheHostReportsTelemetry(): void
    {
        $collector  = new RequestCollector();
        $pending    = $collector->current();
        $middleware = new TracyBarMiddleware(
            collector: $collector,
            renderer : new BarRenderer('test-request'),
            debug    : true,
            runtime  : self::runtime(self::telemetry()),
        );

        $body = (string) $middleware
            ->process(new ServerRequest(), self::handler(self::page()))
            ->getBody();

        static::assertSame(
            [SqlPanel::class, RequestPanel::class, RuntimePanel::class],
            self::panelTypes($pending),
        );
        static::assertStringContainsString('Async Runtime', $body);
    }

    #[Test]
    public function theRuntimePanelIsOmittedWhenTheHostCannotReportTelemetry(): void
    {
        $collector  = new RequestCollector();
        $pending    = $collector->current();
        $middleware = new TracyBarMiddleware(
            collector: $collector,
            renderer : new BarRenderer('test-request'),
            debug    : true,
            runtime  : self::runtime(),
        );

        $body = (string) $middleware
            ->process(new ServerRequest(), self::handler(self::page()))
            ->getBody();

        static::assertSame(
            [SqlPanel::class, RequestPanel::class],
            self::panelTypes($pending),
        );
        static::assertStringNotContainsString('Async Runtime', $body);
    }
}
