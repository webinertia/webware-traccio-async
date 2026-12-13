<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use function array_pop;
use function end;

/**
 * Finds the collector of the request being handled.
 *
 * The extension lookup lives in AsyncContextLocator. When it yields nothing, which is
 * every run on a generic PHP image, a stack of one serves the same purpose.
 *
 * @api
 */
final class RequestCollector
{
    /** @var list<Collector> */
    private array $fallback = [];

    private readonly AsyncContextLocator $locator;

    public function __construct(?AsyncContextLocator $locator = null)
    {
        $this->locator = $locator ?? new AsyncContextLocator();
    }

    public function current(): Collector
    {
        return $this->locator->current() ?? $this->fromStack();
    }

    public function pop(): void
    {
        array_pop(
            array: $this->fallback,
        );
    }

    public function push(Collector $collector): void
    {
        $this->fallback[] = $collector;
    }

    private function fromStack(): Collector
    {
        $last = end(
            array: $this->fallback,
        );
        if ($last instanceof Collector) {
            return $last;
        }

        $collector        = new Collector();
        $this->fallback[] = $collector;

        return $collector;
    }
}
