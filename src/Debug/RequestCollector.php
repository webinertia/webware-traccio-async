<?php

declare(strict_types=1);

namespace Webware\Traccio\Debug;

use Async\Context;
use Async\ContextException;

use function array_pop;
use function Async\request_context;
use function end;
use function function_exists;

/**
 * Finds the collector of the request being handled.
 *
 * Async\request_context() is the per-request context the server maintains, and it is
 * isolated between concurrent requests. Outside that environment a stack of one
 * serves the same purpose.
 *
 * @api
 */
final class RequestCollector
{
    private const string KEY = 'webware.traccio-async.collector';

    /** @var list<Collector> */
    private array $fallback = [];

    public function current(): Collector
    {
        $context = $this->context();

        return null === $context
            ? $this->fromStack()
            : $this->fromContext(
                context: $context,
            );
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

    private function context(): ?Context
    {
        return function_exists('Async\request_context') ? request_context() : null;
    }

    private function fromContext(Context $context): Collector
    {
        try {
            // Local only: get() walks up to ancestor contexts, which hands a later
            // request the collector an earlier one stored.
            /** @var mixed $collector */
            $collector = $context->hasLocal(
                key: self::KEY,
            )
                ? $context->getLocal(
                    key: self::KEY,
                )
                : null;
            if ($collector instanceof Collector) {
                return $collector;
            }

            $fresh = new Collector();
            $context->set(
                key    : self::KEY,
                value  : $fresh,
                replace: true,
            );

            return $fresh;
        } catch (ContextException) {
            // A context that refuses the key is no context at all; the stack keeps
            // the bar working instead of failing the request.
            return $this->fromStack();
        }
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
