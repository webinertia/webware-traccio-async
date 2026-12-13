<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tracy\IBarPanel;
use Webware\TraccioAsync\Debug\BarRenderer;
use Webware\TraccioAsync\Debug\Collector;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\PhpDb\RequestProfiler;

use function str_contains;
use function substr_count;

#[CoversClass(Collector::class)]
#[CoversClass(RequestCollector::class)]
#[CoversClass(RequestProfiler::class)]
#[CoversClass(BarRenderer::class)]
final class RequestScopingTest extends TestCase
{
    #[Test]
    public function aCollectorStartsEmptyWithItsOwnProfiler(): void
    {
        $first  = new Collector();
        $second = new Collector();

        static::assertSame([], $first->getPanels());
        static::assertNotSame($first->getProfiler(), $second->getProfiler());
    }

    #[Test]
    public function aPanelBelongsToTheCollectorItWasAddedTo(): void
    {
        $panel     = $this->createStub(IBarPanel::class);
        $collected = new Collector();
        $untouched = new Collector();

        $collected->addPanel($panel);

        static::assertCount(1, $collected->getPanels());
        static::assertSame([], $untouched->getPanels());
    }

    #[Test]
    public function aProfileLandsOnTheCollectorThatIsCurrent(): void
    {
        $collector = new RequestCollector();
        $profiler  = new RequestProfiler($collector);
        $pushed    = new Collector();
        $collector->push($pushed);

        $profiler->profilerStart('SELECT 1');
        $profiler->profilerFinish();

        static::assertCount(1, $pushed->getProfiles());
    }

    #[Test]
    public function eachCoroutineGetsItsOwnProfilerAndThePanelReadsAllOfThem(): void
    {
        $collector = new Collector();
        $first     = $collector->profilerFor(
            coroutineId: 1,
        );
        $second = $collector->profilerFor(
            coroutineId: 2,
        );

        static::assertSame($first, $collector->profilerFor(
            coroutineId: 1,
        ));
        static::assertNotSame($first, $second);

        $first->profilerStart('SELECT 1');
        $first->profilerFinish();
        $second->profilerStart('SELECT 2');
        $second->profilerFinish();

        static::assertCount(2, $collector->getProfiles());
    }

    #[Test]
    public function theRendererWritesNothingWithoutPanels(): void
    {
        static::assertSame('', new BarRenderer('test')->render([]));
    }

    #[Test]
    public function theRendererWritesOneTabAndOnePanelPerPanel(): void
    {
        $panel = $this->createStub(IBarPanel::class);
        $panel->method('getTab')->willReturn('TAB');
        $panel->method('getPanel')->willReturn('BODY');

        $html = new BarRenderer('test')->render([$panel, $panel]);

        static::assertStringContainsString('tracy-debug-bar', $html);
        static::assertStringContainsString('data-tracy-group', $html);
        static::assertSame(2, substr_count(
            haystack: $html,
            needle  : 'TAB',
        ));
        static::assertSame(2, substr_count(
            haystack: $html,
            needle  : 'BODY',
        ));
        static::assertTrue(str_contains($html, 'tracy-debug-panel-traccio-0'));
    }

    #[Test]
    public function withoutARequestContextEachPushGetsItsOwnCollector(): void
    {
        $collector = new RequestCollector();

        $first = $collector->current();
        static::assertSame($first, $collector->current(), 'Without a push the collector is stable.');

        $second = new Collector();
        $collector->push($second);
        static::assertSame($second, $collector->current(), 'A pushed collector takes precedence.');
        $collector->pop();

        static::assertSame($first, $collector->current(), 'Popping returns to the earlier collector.');
    }
}
