# Util/TLogRouter

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TLogRouter`**

## Class Info
**Location:** `framework/Util/TLogRouter.php`
**Namespace:** `Prado\Util`
**Extends:** [`TModule`](../TModule.md)
**Since:** 3.0

## Overview
`TLogRouter` is the module that connects the application's [`TLogger`](./TLogger.md) (`Prado::getLogger()`) to one or more [`TLogRoute`](./TLogRoute.md) instances. In `init()` it reads the `<route>` elements (or the `routes` array of a PHP configuration), builds and initializes each route, and attaches `collectLogs()` to the logger's `onFlushLogs` event. On every flush, each route whose `Enabled` is true receives the logger and the `$final` flag through `TLogRoute::collectLogs()`.

Several routes of the same class are allowed, each with its own `Levels` and `Categories`. `FlushCount` and `TraceLevel` are pass-throughs to the logger, so they are configured here.

## Configuration

```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter" FlushCount="500" TraceLevel="3">
    <route class="Prado\Util\TFileLogRoute" Levels="Warning, Error, Fatal" />
    <route class="Prado\Util\TEmailLogRoute" Levels="Fatal" Emails="admin@example.com" SentFrom="app@example.com" />
    <route class="Prado\Util\TBrowserLogRoute" Levels="Debug, Info" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TFileLogRoute', 'properties' => ['Levels' => 'Warning, Error, Fatal']],
            ],
        ],
    ],
];
```

Routes can come from an external file in namespace format, in the application's configuration format (XML or PHP); they are loaded before the inline routes:

```xml
<module id="log" class="Prado\Util\TLogRouter" ConfigFile="Application.Config.LogRoutes" />
```

A route's attributes (XML) or `properties` (PHP) are applied with `setSubproperty()`; the `class` attribute is required.

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `ConfigFile` | `string` | `null` | Namespace path of the external routes file, resolved with the application's configuration file extension. The setter throws `TConfigurationException` `logrouter_configfile_invalid` when the path does not resolve, and keeps the old value; `init()` throws the same when the file does not exist. |
| `FlushCount` | `int` | `1000` | (@since 4.3.0) Pass-through to `TLogger::FlushCount`; the logger flushes when it holds this many entries; `0` disables the automatic flush. |
| `TraceLevel` | `int` | `0` | (@since 4.3.0) Pass-through to `TLogger::TraceLevel`; the number of non-framework backtrace frames stored with each entry. |
| `RoutesCount` | `int` | — | (@since 4.3.0) Read-only number of routes. |
| `Routes` | `TLogRoute[]` | `[]` | (@since 4.3.0) Read-only list of the routes. |

## Methods

```php
$router->addRoute(TLogRoute $route, $config = null): void  // appends and calls $route->init($config); TInvalidDataTypeException 'logrouter_routetype_invalid' for a non-route
$router->removeRoute($route): ?TLogRoute                    // by route object or by integer index; reindexes; null when not found (@since 4.3.0)
$router->collectLogs($logger, bool $final): void            // onFlushLogs handler; a non-TLogger first argument falls back to Prado::getLogger()
```

## Patterns & Gotchas

- **Handler attachment** — the module attaches to `onFlushLogs` of the logger that exists when `init()` runs, and the logger flushes at `onEndRequest` (priority 20) and from a shutdown function, as well as at `FlushCount`.
- **Disabled routes** — `collectLogs()` skips a route with `Enabled` false; the route keeps no entries for that flush.
- **Route class errors** — a missing `class` throws `logrouter_routeclass_required`; a class that is not a `TLogRoute` throws `logrouter_routetype_invalid`.
- **Output routes** — [`IOutputLogRoute`](./IOutputLogRoute.md) routes write into the response and are processed as final on every flush.
- **PSR-3** — a [`TPsrLogRoute`](./Log/TPsrLogRoute.md) forwards entries to another PSR logger; [`TPsrLogger`](./Log/TPsrLogger.md) is the opposite direction and sends PSR-3 calls into the `TLogger`.

## Change Log

- 4.3.3 — `setConfigFile()` stores the path only after it validates.
