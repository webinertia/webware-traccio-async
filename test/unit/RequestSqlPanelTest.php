<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Traccio\Debug\Collector;
use Webware\Traccio\Debug\RequestSqlPanel;

use function str_contains;

#[CoversClass(Collector::class)]
#[CoversClass(RequestSqlPanel::class)]
final class RequestSqlPanelTest extends TestCase
{
    #[Test]
    public function anEmptyCollectorReportsNoQuery(): void
    {
        $panel = new RequestSqlPanel(new Collector());

        static::assertStringContainsString('SQL 0', $panel->getTab());
        static::assertStringContainsString('No query ran', $panel->getPanel());
    }

    #[Test]
    public function aRecordedQueryAppearsInTheTabAndThePanel(): void
    {
        $collector = new Collector();
        $collector->getProfiler()->profilerStart('SELECT 1');
        $collector->getProfiler()->profilerFinish();

        $panel = new RequestSqlPanel($collector);

        static::assertStringContainsString('SQL 1', $panel->getTab());
        static::assertTrue(str_contains($panel->getPanel(), 'SELECT 1'));
        static::assertStringContainsString('Total', $panel->getPanel());
    }

    #[Test]
    public function thePanelReadsOnlyItsOwnCollector(): void
    {
        $first  = new Collector();
        $second = new Collector();
        $first->getProfiler()->profilerStart('SELECT 1');
        $first->getProfiler()->profilerFinish();

        static::assertStringContainsString('SQL 1', new RequestSqlPanel($first)->getTab());
        static::assertStringContainsString('SQL 0', new RequestSqlPanel($second)->getTab());
    }
}
