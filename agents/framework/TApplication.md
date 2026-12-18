# TApplication

### Directories
[framework](./INDEX.md) / **`TApplication`**

## Class Info
**Location:** `framework/TApplication.php`
**Namespace:** `Prado`
**Extends:** [`TComponent`](TComponent.md)
**Implements:** [`ISingleton`](ISingleton.md)

## Overview
The top-level service container for every Prado request. Loads `application.xml`, initializes all configured modules, determines which service handles the request, runs the request lifecycle, and flushes output. Entry point: `$app->run()`.

## Application Modes ([`TApplicationMode`](TApplicationMode.md))

| Mode | Behavior |
|------|----------|
| `Off` | Refuses all requests (`run()` throws `THttpException` 503 `application_unavailable` before each step) |
| `Debug` | Default (`DEFAULT_APPLICATION_MODE`). Cache always updated; verbose errors; debug info shown |
| `Normal` | Standard production mode; exceptions logged |
| `Performance` | Like Normal but skips cache freshness checks |

Set via `$app->setMode('Debug')` or in `application.xml`:
```xml
<application Mode="Debug">
```

## Lifecycle

```
new TApplication($basePath = 'protected', $cacheConfig = true, $configType = null)
  → resolvePaths() / resolveRuntimePath()   ← base path, config file, runtime path
  → registers the default page service (id 'page', TPageService)

run()
  initApplication()
    → load config (cached in runtime/config.cache) and applyConfiguration()
    → onConfiguration           ← config fully applied, no service started yet (@since 4.3.3)
    → initService()             ← resolves the service from the request and calls startService()
    → onInitComplete            ← service initialized
  steps (stopped early by completeRequest(); each preceded by a Mode=Off check):
    onBeginRequest → onLoadState → onLoadStateComplete → onAuthentication →
    onAuthenticationComplete → onAuthorization → onAuthorizationComplete →
    onPreRunService → runService → onSaveState → onSaveStateComplete →
    onPreFlushOutput → flushOutput
  → onEndRequest                ← always runs (cleanup, logging flush)
```

- `TExitException` thrown in a step runs `onEndRequest()` then `exit($e->getExitCode())` (the protected `exit()` wrapper, @since 4.3.3, can be overridden to intercept termination).
- Any other `\Exception` calls `onError($e)`, which logs, raises `OnError`, and calls `TErrorHandler::handleError()`; `onEndRequest` still runs.
- `getSteps()`/`getStep()` (protected, @since 4.3.3) expose the step list and index to subclasses.
- `TShellApplication` overrides `initService()` (no web service), `runService()` and `flushOutput()`.

## Key Properties

| Property | Description |
|----------|-------------|
| `Mode` | `TApplicationMode` value (default `Debug`) |
| `ID` | Application ID |
| `UniqueID` | Hash of the runtime path (`generateAppUniqueId()`, md5); used for cache key prefixes |
| `BasePath` / `RuntimePath` | Application root; writable runtime directory (`<base>/runtime[/<configfile>-<version>]`). `setRuntimePath()` rebuilds the cache file path and `UniqueID`; `setRuntimePathDirect()` does not |
| `ConfigurationFile` / `ConfigurationType` | Config file path; `CONFIG_TYPE_XML` (`application.xml`) or `CONFIG_TYPE_PHP` (`application.php`) |
| `PageServiceID` | ID of the default page service (default `page`); that service cannot be unregistered |
| `Parameters` | `TMap` of application-wide parameters |
| `Modules` | Map of all registered modules (a not-yet-loaded lazy module is `null`) |
| `Cache`, `User`, `Request`, `Response`, `Session`, `ErrorHandler`, `SecurityManager`, `AssetManager`, `TemplateManager`, `ThemeManager`, `Globalization`, `ApplicationStatePersister`, `AuthorizationRules` | Core module accessors |

## Key Methods / Accessors

```php
$app = Prado::getApplication();   // TApplication::singleton() returns the same

// Modules:
$app->getModule('cache');           // module by ID; null if unknown or $id is null; loads a lazy module
$app->setModule($id, ?IModule $m);  // duplicate ID throws TConfigurationException
$app->getModulesByType(ICache::class);                  // array<id, ?module>, @since 4.2.0
$app->getModulesByType(TDbCache::class, strict: true);  // exact class only
$app->hasLazyModule($id); $app->getLazyModuleCount();   // @since 4.3.3

// Core modules (each created on first use):
$app->getRequest(); $app->getResponse(); $app->getSession(); $app->getUser();
$app->getCache(); $app->getSecurityManager(); $app->getService();

// Global state (persisted between requests):
$app->getGlobalState($key, $default);
$app->setGlobalState($key, $value, $default, $forceSave = false);  // $value === $default clears the key
$app->clearGlobalState($key);

// Locale:
$app->getGlobalization($createIfNotExists = true);   // TGlobalization or null
```

### Service registry (@since 4.3.3)

```php
$app->registerService($id, $class, array $properties = [], $config = null); // replaces an existing id
$app->unregisterService($id);                 // throws for the page service id
$app->hasRegisteredService($id = null);       // null: any service registered?
$app->getRegisteredService($id);              // [class, properties, config] or null
$app->getRegisteredServices();                // [id => [class, properties, config]]
$app->getRegisteredServiceByClass(TPageService::class);        // first matching id or null (subclasses match)
$app->getRegisteredServicesByClass(TJsonService::class, true); // all matching ids; true = exact class only
$app->startService($id);
```

`registerService()` throws `TConfigurationException` (`application_service_class_required`, `application_service_class_not_found`, `application_service_class_not_service`) when the class is empty, unknown, or not an [`IService`](IService.md). `startService()` throws `THttpException` 500 for an unregistered service (`application_service_unknown`), a class that is not an `IService` (`application_service_invalid`) or not a `TComponent` (`application_service_not_component`), or a disabled service (`application_service_unavailable`). The RPC service is not a framework service; it ships in the external `pradosoft/prado-rpc` package and registers through `registerService()`.

### Events

`onConfiguration`, `onInitComplete`, `onBeginRequest`, `onLoadState`, `onLoadStateComplete`, `onAuthentication`, `onAuthenticationComplete`, `onAuthorization`, `onAuthorizationComplete`, `onPreRunService`, `onSaveState`, `onSaveStateComplete`, `onPreFlushOutput`, `onEndRequest`, `onError`, `onSetUser`, and `onGlobalStateChange` (@since 4.3.3).

`onGlobalStateChange` is raised after `setGlobalState()` actually changes a value or `clearGlobalState()` removes a present key. Its parameter is a read-only [`TCollectionItemChangeParameter`](Collections/TCollectionItemChangeParameter.md): `getKey()`, `getValue()`, `getIsDefault()`, `getIsNew()`, `getOldValue()`, `getIsUnset()` (true only for a clear), `getFlags()`.

## Configuration (application.xml)

```xml
<application id="MyApp" Mode="Debug">
    <paths>
        <using namespace="Application.Pages" />
    </paths>
    <modules>
        <module id="db" class="Prado\Data\TDataSourceConfig"
                ConnectionString="mysql:host=localhost;dbname=myapp"
                Username="root" Password="secret" />
        <module id="cache" class="Prado\Caching\TRedisCache" Host="localhost" />
        <module id="auth" class="Prado\Security\TAuthManager"
                UserManager="users" LoginPage="Login" />
    </modules>
    <services>
        <service id="page" class="Prado\Web\Services\TPageService" />
    </services>
    <parameters>
        <parameter id="AppVersion" value="1.0.0" />
    </parameters>
</application>
```

## Bootstrapping

```php
// index.php:
require 'vendor/autoload.php';
$app = new Prado\TApplication('/path/to/protected');
$app->run();
```

## Default Modules

Only the default page service is registered at construction. The request, response, session, error handler, security manager, asset manager, template manager, theme manager, globalization and application state persister are created on first access by `newXxx()` (`THttpRequest`, `THttpResponse`, `THttpSession`, `TErrorHandler`, `TSecurityManager`, `TAssetManager`, `TTemplateManager`, `TThemeManager`, `TGlobalization`, [`TApplicationStatePersister`](TApplicationStatePersister.md)), stored with `setXxx()`, and `init(null)` is called on a module. A module configured in `application.xml` that extends the matching class replaces the default by registering itself through `setXxx()` in its `init()`.

## Configuration Application

`initApplication()` loads the configuration through [`TApplicationConfiguration`](TApplicationConfiguration.md) (class from `getApplicationConfigurationClass()`), serialized to `runtime/config.cache` when caching is enabled. The cache is rebuilt when the config file or any Composer `installed.json` is newer than it. `applyConfiguration($config, $withinService = false)` applies, in order:

1. Path aliases and usings.
2. The extension class map (`Prado::registerClassMap()`) and extra exception message files (`TException::addMessageFile()`) (@since 4.3.3).
3. Application properties (skipped when `$withinService`).
4. Services (`registerService()`), then parameters (an array entry is a component created and `dyInit`-ed).
5. Modules: each is stored as a lazy-module tuple, then `internalLoadModule()` instantiates it unless its `lazy` property is true (read with `TPropertyValue::ensureBoolean()`); loaded modules are `init()`-ed after all are created. A module with no string ID gets `_module<N>`.
6. External configuration includes whose `when` expression is true, applied recursively.

`applyModuleProperties()` (@since 4.3.3) sets each module property with `setSubProperty()`; a module that is not a `TComponent` gets `setXxx()` calls and throws `TInvalidOperationException` (`component_property_undefined`) when a setter is missing. `startService()` applies a service's own `<service>` configuration with `$withinService = true`.

## Extensibility Hooks (@since 4.3.3)

Protected factory and accessor methods let subclasses substitute implementations:

- `getApplicationConfigurationClass(): string` — configuration parser class (default `TApplicationConfiguration::class`).
- `newRequest()`, `newResponse()`, `newSession()`, `newErrorHandler()`, `newSecurityManager()`, `newAssetManager()`, `newTemplateManager()`, `newThemeManager()`, `newGlobalization()`, `newApplicationStatePersister(): IStatePersister` (default `new TApplicationStatePersister()`) — create the default module for each core accessor; `getXxxDirect()` reads the stored module without creating it.
- `newParameters()`; `resolveRuntimePath(string $basePath, ?string $configFile)`; `generateAppUniqueId($token)`; `buildCacheFilePath($runtimePath)`; `getCacheFile()`/`setCacheFile()`; `initService()`; `exit($code)`; `setLazyModule()`/`setLazyModuleDirect()`/`getLazyModule()`.

## Patterns & Gotchas

- **Module init order matters** — modules initialize in declaration order. Dependencies (e.g., `TPermissionsManager` needs `TAuthManager`) must be declared after their dependencies.
- **`GlobalState`** — stored by the application state persister (default file `global.cache` in `RuntimePath`, via cache when enabled); loaded on `onLoadState`, saved on `onSaveState` only when changed. Don't store large data structures.
- **`onError` vs `onEndRequest`** — `onEndRequest` always runs; `onError` fires on exceptions. Both can be used for cleanup, but `onEndRequest` is safer for mandatory cleanup.
- **`Mode=Performance`** — templates and config are not recompiled even if changed. Only use in production with a proper deployment process.

## Change Log

- 4.3.3 — `getModule(null)` returns null instead of raising an undefined-key error.
- 4.3.3 — A lazy module's `lazy` property is read as a boolean (`"false"` no longer defers loading).
- 4.3.3 — `startService()` reports a non-`TComponent` service with `application_service_not_component`.
- 4.3.3 — The cached configuration is invalidated when a Composer `installed.json` changes.
