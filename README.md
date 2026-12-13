# webware/webware-traccio-async

Traccio's debug bar for applications served by the TrueAsync extension.

Tracy renders its bar from a shutdown handler into PHP's output stream. A server that
frames a PSR-7 response never writes that stream, so the bar is discarded. This package
renders Tracy's own bar into the response instead, and keeps each request's panels and
SQL profiles separate on a worker that serves many requests.

## Requirements

| Requirement | Version |
| --- | --- |
| PHP | `~8.4.1 \|\| ~8.5.0 \|\| ~8.6.0` |
| `ext-true_async` | required |
| `webware/traccio` | `^1.1.6` |

## Install

```bash
composer require webware/webware-traccio-async
```

## Wire

Register the provider after traccio's in `config/config.php`. Both providers are named
`ConfigProvider`, so alias the imports:

```php
use Webware\Traccio\ConfigProvider as TraccioConfigProvider;
use Webware\TraccioAsync\ConfigProvider as TraccioAsyncConfigProvider;

$aggregator = new ConfigAggregator([
    // ...
    TraccioConfigProvider::class,
    TraccioAsyncConfigProvider::class,
]);
```

Pipe the asset route and the bar where traccio's middleware would go:

```php
use Webware\Traccio\Http\Middleware\TracyAssetsMiddleware;
use Webware\Traccio\Http\Middleware\TracyBarMiddleware;

$app->pipe(TracyAssetsMiddleware::class);
$app->pipe(TracyBarMiddleware::class);
```

`TracyBarMiddleware` does nothing unless `config['debug']` is true, and only writes the bar
into responses whose content type is `text/html`.

## How it works

- Each request gets a `Collector` holding its panels and its own `Profiler`, stored in
  `Async\request_context()`. `Async\Context::get()` walks up to ancestor contexts, so
  lookups use `hasLocal()` and `getLocal()`.
- `RequestProfilerDelegator` installs a profiler on the adapter that resolves the running
  request at record time, so concurrent requests do not mix queries.
- `/_traccio/assets.js` serves the bundle Tracy would serve from `?_tracy_bar=js`, and the
  bar arrives as `Tracy.Debug.init(...)`, the loader pair Tracy itself emits.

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