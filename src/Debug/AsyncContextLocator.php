<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use Async\Context;
use Async\ContextException;

use function Async\request_context;
use function function_exists;

/**
 * The extension boundary.
 *
 * Every line here needs `ext-true_async`, so it cannot run on a generic PHP image.
 * It is isolated in this one file, which `codecov.yml` excludes, so coverage measures
 * the code that can actually execute on the runner.
 *
 * `Async\Context::get()` walks up to ancestor contexts, which would hand a later
 * request the collector an earlier one stored, so lookups stay local.
 *
 * @internal
 */
final class AsyncContextLocator
{
    private const string KEY = 'webware.traccio-async.collector';

    public function current(): ?Collector
    {
        $context = $this->context();
        if (null === $context) {
            return null;
        }

        try {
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
            return null;
        }
    }

    private function context(): ?Context
    {
        return function_exists('Async\request_context') ? request_context() : null;
    }
}
