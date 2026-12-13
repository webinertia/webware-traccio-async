<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\TraccioAsync\Debug\Collector;
use Webware\TraccioAsync\Debug\SqlPanel;

use function str_contains;

#[CoversClass(Collector::class)]
#[CoversClass(SqlPanel::class)]
final class SqlPanelTest extends TestCase
{
    #[Test]
    public function anEmptyCollectorReportsNoQuery(): void
    {
        $panel = new SqlPanel(new Collector());

        static::assertStringContainsString('Database: 0', $panel->getTab());
        static::assertStringContainsString('No queries recorded.', $panel->getPanel());
    }

    #[Test]
    public function aQueryThatNeverFinishedIsNotCounted(): void
    {
        $collector = new Collector();
        $collector->getProfiler()->profilerStart('SELECT 1');

        $panel = new SqlPanel($collector);

        static::assertStringContainsString('Database: 0', $panel->getTab());
        static::assertStringContainsString('No queries recorded.', $panel->getPanel());
    }

    #[Test]
    public function aRecordedQueryAppearsInTheTabAndThePanel(): void
    {
        $collector = new Collector();
        $collector->getProfiler()->profilerStart('SELECT 1');
        $collector->getProfiler()->profilerFinish();

        $panel = new SqlPanel($collector);

        static::assertStringContainsString('Database: 1', $panel->getTab());
        static::assertTrue(str_contains($panel->getPanel(), 'SELECT 1'));
        static::assertStringContainsString('Total queries', $panel->getPanel());
    }

    #[Test]
    public function thePanelReadsOnlyItsOwnCollector(): void
    {
        $first  = new Collector();
        $second = new Collector();
        $first->getProfiler()->profilerStart('SELECT 1');
        $first->getProfiler()->profilerFinish();

        static::assertStringContainsString('Database: 1', new SqlPanel($first)->getTab());
        static::assertStringContainsString('Database: 0', new SqlPanel($second)->getTab());
    }
}
