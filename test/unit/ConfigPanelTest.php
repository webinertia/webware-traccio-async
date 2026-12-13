<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tracy\Debugger;
use Webware\TraccioAsync\Debug\ConfigPanel;

use function str_contains;

#[CoversClass(ConfigPanel::class)]
final class ConfigPanelTest extends TestCase
{
    private ?bool $productionMode;

    #[Test]
    public function anEmptyConfigRendersNoPanel(): void
    {
        static::assertSame('', new ConfigPanel([])->getPanel());
    }

    #[Test]
    public function itReportsADetectSetting(): void
    {
        static::assertStringContainsString(
            'Debugger::Detect (null)',
            new ConfigPanel([
                Debugger::class => ['enable' => Debugger::Detect],
            ])->getPanel(),
        );
    }

    #[Test]
    public function itReportsAMissingDebuggerSection(): void
    {
        static::assertStringContainsString(
            'no Debugger entry in the config',
            new ConfigPanel(['debug' => false])->getPanel(),
        );
    }

    #[Test]
    public function itReportsASectionWithoutAMode(): void
    {
        static::assertStringContainsString(
            'not set',
            new ConfigPanel([
                Debugger::class => ['dumpTheme' => 'dark'],
            ])->getPanel(),
        );
    }

    #[Test]
    public function itReportsTheProductionSetting(): void
    {
        static::assertStringContainsString(
            'Debugger::Production (true)',
            new ConfigPanel([
                Debugger::class => ['enable' => Debugger::Production],
            ])->getPanel(),
        );
    }

    #[Test]
    public function itReportsTheResolvedModeOnceEnableRan(): void
    {
        Debugger::$productionMode = false;

        $panel = new ConfigPanel([
            Debugger::class => ['enable' => Debugger::Development],
        ])->getPanel();

        static::assertTrue(str_contains($panel, 'development'));
        static::assertStringContainsString('Debugger::enable() called', $panel);
    }

    #[Test]
    public function itSpellsOutWhatDevelopmentMeans(): void
    {
        $panel = new ConfigPanel([
            'debug'         => true,
            Debugger::class => ['enable' => Debugger::Development],
        ])->getPanel();

        static::assertStringContainsString('Debugger::Development (false)', $panel);
        static::assertStringContainsString('unresolved, Debugger::enable() was not called', $panel);
        static::assertStringContainsString('enable =&gt; false</code> is', $panel);
    }

    #[Test]
    public function theTabIsUnchanged(): void
    {
        $tab = new ConfigPanel([
            'debug' => true,
        ])->getTab();

        static::assertStringContainsString('config', $tab);
    }

    protected function setUp(): void
    {
        $this->productionMode     = Debugger::$productionMode;
        Debugger::$productionMode = null;
    }

    protected function tearDown(): void
    {
        Debugger::$productionMode = $this->productionMode;
    }
}
