<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use PhpDb\Adapter\Profiler\Profiler;
use Tracy\IBarPanel;

use function array_push;

/**
 * Everything one request contributes to the bar.
 *
 * A worker serves many requests, so panels and profiler belong to the request rather
 * than to the process. A request can also fan out into coroutines that each run their
 * own query, and PhpDb's Profiler keeps a single "current index", so one profiler shared
 * by concurrent coroutines corrupts itself. Each coroutine therefore gets its own, and
 * the panel reads the merged set.
 *
 * @api
 *
 * @import-type ProfilesShape from Profiler
 */
final class Collector
{
    /** @var list<IBarPanel> */
    private array $panels = [];

    /** @var array<int, Profiler> */
    private array $profiler = [];

    private Profiler $default;

    public function __construct()
    {
        $this->default = new Profiler();
    }

    public function addPanel(IBarPanel $panel): void
    {
        $this->panels[] = $panel;
    }

    /** @return list<IBarPanel> */
    public function getPanels(): array
    {
        return $this->panels;
    }

    public function getProfiler(): Profiler
    {
        return $this->default;
    }

    /** @return ProfilesShape */
    public function getProfiles(): array
    {
        $profiles = $this->default->getProfiles();

        foreach ($this->profiler as $profiler) {
            array_push($profiles, ...$profiler->getProfiles());
        }

        return $profiles;
    }

    public function profilerFor(int $coroutineId): Profiler
    {
        return $this->profiler[$coroutineId] ??= new Profiler();
    }
}
