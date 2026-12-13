<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tracy\Debugger;
use Webware\TraccioAsync\Debug\DebuggerSetup;

#[CoversClass(DebuggerSetup::class)]
final class DebuggerSetupTest extends TestCase
{
    private string $theme;

    private ?bool $location;

    /** @var array<mixed> */
    private array $keys;

    private int $depth;

    #[Test]
    public function configurationIsAppliedOncePerWorker(): void
    {
        DebuggerSetup::apply(['dumpTheme' => 'dark']);
        DebuggerSetup::apply(['dumpTheme' => 'light']);

        static::assertSame('dark', Debugger::$dumpTheme);
    }

    #[Test]
    public function enablingTracyIsLeftToTheHost(): void
    {
        $production = Debugger::$productionMode;

        DebuggerSetup::apply(['enable' => Debugger::Production]);

        static::assertSame($production, Debugger::$productionMode);
    }

    #[Test]
    public function theHostConfigurationReachesTheDumper(): void
    {
        DebuggerSetup::apply([
            'dumpTheme'    => 'dark',
            'showLocation' => true,
            'keysToHide'   => ['password', 42],
            'maxDepth'     => 3,
        ]);

        static::assertSame('dark', Debugger::$dumpTheme);
        static::assertTrue(Debugger::$showLocation);
        static::assertSame(['password'], Debugger::$keysToHide);
        static::assertSame(3, Debugger::$maxDepth);
    }

    protected function setUp(): void
    {
        $this->theme    = Debugger::$dumpTheme;
        $this->location = Debugger::$showLocation;
        $this->keys     = Debugger::$keysToHide;
        $this->depth    = Debugger::$maxDepth;

        DebuggerSetup::reset();
    }

    protected function tearDown(): void
    {
        Debugger::$dumpTheme    = $this->theme;
        Debugger::$showLocation = $this->location;
        Debugger::$keysToHide   = $this->keys;
        Debugger::$maxDepth     = $this->depth;

        DebuggerSetup::reset();
    }
}
