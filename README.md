# webware/webware-traccio-async

A Tracy debug bar for applications served by the TrueAsync extension.

Tracy renders its bar from a shutdown handler into PHP's output stream. A server that
frames a PSR-7 response never writes that stream, so the bar is discarded. This package
renders Tracy's bar into the response instead, and keeps each request's panels and SQL
profiles separate on a worker that serves many requests.

The package is self contained. Its panels, templates and profiler formatter live under
`Webware\TraccioAsync`, and it requires only Tracy. It does not require `webware/traccio`.
An application that also serves PHP-FPM installs both packages and pipes whichever
middleware matches the runtime.

## Requirements

| Requirement | Version |
| --- | --- |
| PHP | `~8.6.0` |
| `ext-true_async` | required |
| `tracy/tracy` | `^2.12` |

The routes panel appears when the application provides `mezzio/mezzio-router`. Without
that interface the panel is omitted and the rest of the bar is unaffected.

## Install

```bash
composer require webware/webware-traccio-async
```

## Wire

Register the provider in `config/config.php`:

```php
use Webware\TraccioAsync\ConfigProvider as TraccioAsyncConfigProvider;

$aggregator = new ConfigAggregator([
    // ...
    TraccioAsyncConfigProvider::class,
]);
```

Pipe the asset route and the bar where a host would otherwise pipe its error handler:

```php
use Webware\TraccioAsync\Http\Middleware\TracyAssetsMiddleware;
use Webware\TraccioAsync\Http\Middleware\TracyBarMiddleware;

$app->pipe(TracyAssetsMiddleware::class);
$app->pipe(TracyBarMiddleware::class);
```

`TracyBarMiddleware` does nothing unless `config['debug']` is true, and only writes the bar
into responses whose content type is `text/html`.

## Panels

| Panel | Bar label | Requires |
| --- | --- | --- |
| `Debug\SqlPanel` | Database | `php-db/phpdb`, and the adapter this provider delegates |
| `Debug\ConfigPanel` | config | nothing |
| `Debug\RoutesPanel` | routes | `Mezzio\Router\RouteCollectorInterface` |
| `Debug\RequestPanel` | request | nothing |
| `Debug\RuntimePanel` | Async | `ext-true_async`, omitted on a host without it |

## How it works

- Each request gets a `Collector` holding its panels and its own `Profiler`, stored in
  `Async\request_context()`. `Async\Context::get()` walks up to ancestor contexts, so
  lookups use `hasLocal()` and `getLocal()`.
- `RequestProfilerDelegator` installs a profiler on the adapter that resolves the running
  request at record time, so concurrent requests do not mix queries.
- Panels render values with `Dumper::toHtml()`. `Dumper::dump()` writes to STDOUT whenever
  `PHP_SAPI` is `cli`, which is the SAPI a TrueAsync worker runs under, so a panel that
  used it would arrive empty however correct its data was.
- `/_traccio/assets.js` serves the bundle Tracy would serve from `?_tracy_bar=js`, and the
  bar arrives as `Tracy.Debug.init(...)`, the loader pair Tracy itself emits.
- `RuntimePanel` reads the extension's own telemetry (`Async\runtime_stats()`,
  `Async\cpu_usage()`, `Async\get_coroutines()`, `Async\available_parallelism()`) after the
  handler has run, so the numbers describe the worker at the end of the request: live
  coroutines and their states, the scheduler queues, the fiber pool and process CPU. This
  is what a long-lived worker cannot get from Tracy's own process-wide panel.

## Database

The SQL panel needs `php-db/phpdb` and an adapter with profiling attached, which the
provider does by delegating `PhpDb\Adapter\Adapter`. Concurrent requests need PDO pooling,
set by the host, for example:

```php
'driver_options' => [
    PDO::ATTR_POOL_ENABLED => true,
    PDO::ATTR_POOL_MIN     => 0,
    PDO::ATTR_POOL_MAX     => 10,
],
```

## Mutation testing

`enable_infection` is false in `webware-ci.json`. The org workflow drives coverage with
pcov, which is not patched for the TrueAsync runtime, so a pcov mutation run measures
something other than this package's behaviour. The shipped xdebug in the TrueAsync
tooling image is the supported instrument, so the gate runs there:

```bash
XDEBUG_MODE=coverage php vendor/bin/infection --min-msi=95 --min-covered-msi=95
```