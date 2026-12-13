<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use PhpDb\Adapter\Profiler\Profiler;
use Tracy\IBarPanel;

/**
 * Everything one request contributes to the bar.
 *
 * A worker serves many requests, so panels and profiler belong to the request
 * rather than to the process. Nothing here is shared between requests.
 *
 * @api
 */
final class Collector
{
    /** @var list<IBarPanel> */
    private array $panels = [];

    private Profiler $profiler;

    public function __construct()
    {
        $this->profiler = new Profiler();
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
        return $this->profiler;
    }
}
