# Framework (Last Updated: commit #c975a9611)

### Directories
[framework](./INDEX.md) / **`framework`**

| Directory | Purpose |
|---|---|
| [Caching/](Caching/INDEX.md) | Cache backends: [`TAPCCache`](Caching/TAPCCache.md), [`TMemCache`](Caching/TMemCache.md), [`TRedisCache`](Caching/TRedisCache.md), [`TEtcdCache`](Caching/TEtcdCache.md), [`TDbCache`](Caching/TDbCache.md); the [`TCache`](Caching/TCache.md) abstraction with dependency invalidation ([`TFileCacheDependency`](Caching/TFileCacheDependency.md), [`TDirectoryCacheDependency`](Caching/TDirectoryCacheDependency.md), [`TChainedCacheDependency`](Caching/TChainedCacheDependency.md), etc.); PSR-6/PSR-16 adapters ([`TPsrCacheItemPool`](Caching/TPsrCacheItemPool.md), [`TPsrSimpleCache`](Caching/TPsrSimpleCache.md), [`TPsrCache`](Caching/TPsrCache.md)) @since 4.3.3 |
| [Collections/](Collections/INDEX.md) | [`TList`](Collections/TList.md), [`TMap`](Collections/TMap.md), [`TPriorityList`](Collections/TPriorityList.md), [`TPriorityMap`](Collections/TPriorityMap.md), [`TQueue`](Collections/TQueue.md), [`TStack`](Collections/TStack.md), [`TWeakList`](Collections/TWeakList.md), [`TWeakMap`](Collections/TWeakMap.md), [`TCollectionItemChangeParameter`](Collections/TCollectionItemChangeParameter.md) and interfaces |
| [Data/](Data/INDEX.md) | Database: [`TDbConnection`](Data/TDbConnection.md) (PDO wrapper), [`TDbCommand`](Data/TDbCommand.md), [`TDbDataReader`](Data/TDbDataReader.md), [`TDbTransaction`](Data/TDbTransaction.md); the `IData*`/`IDb*` contracts that let driver plugins replace PDO; [`TDbDriverCapabilities`](Data/TDbDriverCapabilities.md) (per-driver feature and class lookup) @since 4.3.3; `Common/` metadata and command builders for MySQL, PostgreSQL, SQLite, Oracle, SQL Server, Firebird and IBM DB2; ActiveRecord ORM, DataGateway, SqlMap |
| [Exceptions/](Exceptions/INDEX.md) | Exception hierarchy, [`TErrorHandler`](Exceptions/TErrorHandler.md), multilingual error messages formatted as ICU MessageFormat patterns (@since 4.3.3), [`TCancelledException`](Exceptions/TCancelledException.md), [`TPhpFatalErrorException`](Exceptions/TPhpFatalErrorException.md) |
| [I18N/](I18N/INDEX.md) | [`TGlobalization`](I18N/TGlobalization.md), message translation, CultureInfo, date/number formatting |
| [IO/](IO/INDEX.md) | Streams and resources ([`TStream`](IO/TStream.md), [`TResource`](IO/TResource.md), [`TResourceUri`](IO/TResourceUri.md), stream filters and decorators), PSR-7/17 messages ([`IO/Http`](IO/Http/INDEX.md)) and the synchronous PSR-18 [`THttpClient`](IO/HttpClient/THttpClient.md) ([`IO/HttpClient`](IO/HttpClient/INDEX.md)) @since 4.3.3; [`TCancellationToken`](IO/Async/TCancellationToken.md); text writers, [`TTarFileExtractor`](IO/TTarFileExtractor.md), stream notifications |
| [PHPStan/](PHPStan/INDEX.md) | Static analysis extensions: property reflection ([`TComponentPropertiesReflectionExtension`](PHPStan/TComponentPropertiesReflectionExtension.md), [`TComponentPropertyReflection`](PHPStan/TComponentPropertyReflection.md)), type-narrowing for `canGetProperty`, `canSetProperty`, `hasMethod`, `isa()`, and `method_visible()` |
| [Security/](Security/INDEX.md) | [`TAuthManager`](Security/TAuthManager.md), [`TUserManager`](Security/TUserManager.md), [`TSecurityManager`](Security/TSecurityManager.md), RBAC ([`TPermissionsManager`](Security/Permissions/TPermissionsManager.md)) |
| [Shell/](Shell/INDEX.md) | [`TShellApplication`](Shell/TShellApplication.md), [`TShellAction`](Shell/TShellAction.md), [`TShellWriter`](Shell/TShellWriter.md) — CLI application support |
| [Util/](Util/INDEX.md) | Logging (including the PSR-3 [`TPsrLogger`](Util/Log/TPsrLogger.md)/[`TPsrLogRoute`](Util/Log/TPsrLogRoute.md)), behaviors, cron ([`TDbCronManager`](Util/Cron/TDbCronManager.md)), helpers, [`TVarDumper`](Util/TVarDumper.md), [`TCallChain`](Util/TCallChain.md), [`TDbModule`](Util/TDbModule.md), [`TComposerReflection`](Util/TComposerReflection.md), traits ([`TConstantReflectionTrait`](Util/Traits/TConstantReflectionTrait.md), [`TInitializedTrait`](Util/Traits/TInitializedTrait.md)); the RPC clients have moved to `pradosoft/prado-rpc` |
| [Web/](Web/INDEX.md) | HTTP layer, URL routing, asset management ([`TAssetManager`](Web/TAssetManager.md) with symlink/timestamp support and virtual assets through [`IPublishable`](Web/IPublishable.md)), UI controls, services (page, JSON, SOAP, feed; the RPC service has moved to `pradosoft/prado-rpc`), templates, javascript, active controls, jui, skins, themes; semantic HTML5 controls (`TArticle`, `TAside`, `TFooter`, `THeader`, `TMain`, `TMark`, `TNav`, `TSection`), [`TDot`](Web/UI/WebControls/TDot.md), [`TModuleView`](Web/UI/TModuleView.md), [`TWebColor`](Web/UI/TWebColor.md), render-filter pipeline ([`IFilterRenderable`](Web/UI/IFilterRenderable.md), [`TRenderFilterParameter`](Web/UI/TRenderFilterParameter.md)) |
| [Xml/](Xml/INDEX.md) | [`TXmlDocument`](Xml/TXmlDocument.md), [`TXmlElement`](Xml/TXmlElement.md) — DOM-compatible XML with XPath, ArrayAccess |

## Purpose

This is the root source directory of the **Prado** PHP framework (PSR-4 namespace `Prado\`). All framework classes live here and are registered in `framework/classes.php`.

> **Rule:** Every new class added to any subdirectory must also be added to `framework/classes.php`.

## Top-Level Files

### Core classes

- **[`TComponent.php`](TComponent.md)** — Base class for nearly everything. Implements:
  - Property system via `getXxx()`/`setXxx()` magic (`__get`, `__set`, `__isset`, `__unset`), `getjs*`/`setjs*` variants and `getSubProperty()`/`setSubProperty()` dot paths
  - Event system: `attachEventHandler()`, `raiseEvent()`, `detachEventHandler()` (a missing handler returns `false`)
  - Behavior attachment: `attachBehavior()`, `detachBehavior()`, `enableBehavior()`; class behaviors
  - Dynamic events: `__call()` dispatches `dy*` (attached behavior events); `callBehaviorsFilter()` raises a filter event that keeps its value on a null result (@since 4.3.3)
  - Serialization: `__sleep()`, `__wakeup()`, `_getZappableSleepProps()`
  - Cloning: `__clone()` with `dyClone` dynamic event

- **[`TApplication.php`](TApplication.md)** — Top-level service container. Manages modules, services (service registry, @since 4.3.3), configuration, global state and the application lifecycle. Entry point for every request.

- **[`TApplicationConfiguration.php`](TApplicationConfiguration.md)** — Parses `application.xml` (or `application.php`); loads module/service/parameter definitions, extra exception message files and Composer extension manifests (`extra.prado`).

- **[`TApplicationComponent.php`](TApplicationComponent.md)** — Base for application-aware components; provides `getApplication()`, `getService()`, `getRequest()`, `getResponse()`, `getSession()`, `getUser()`; caches class `fx*` event lists in Performance mode.

- **[`TApplicationMode.php`](TApplicationMode.md)** — Enumerable of the application modes `Off`, `Debug`, `Normal`, `Performance`.

- **[`TApplicationStatePersister.php`](TApplicationStatePersister.md)** — Default `IStatePersister` for application global state (`runtime/global.cache`, plus the cache module when present).

- **[`TModule.php`](TModule.md)** — Base for pluggable application modules registered in configuration.

- **[`TService.php`](TService.md)** — Base for application services (page, JSON, SOAP, feed). The RPC service is no longer part of the framework; it lives in the external `pradosoft/prado-rpc` package.

- **[`Prado.php`](Prado.md)** — Static framework utility class: `Prado::getApplication()`, `Prado::getLogger()`, `Prado::log()`, `Prado::setPathOfAlias()`, `Prado::getPathOfAlias()`, `Prado::using()`/`usingClass()`, `Prado::registerClassMap()`.

- **`classes.php`** — PHP array listing every framework class and its namespace path. **Must be updated for every new class.**

### Events and parameters

- **[`TEventHandler.php`](TEventHandler.md)** — Invokable wrapper for event handlers; supports hierarchical invokable data and ArrayAccess to its handler and data.

- **[`TEventSubscription.php`](TEventSubscription.md)** — Temporarily subscribes a handler to an `on*` event; auto-removes on destruct.

- **[`TEventParameter.php`](TEventParameter.md)** — Base event parameter: event name, payload, change tracking, read-only mode, `ArrayAccess` over the payload. Implements `IEventParameter`.

- **[`IEventParameter.php`](IEventParameter.md)** — Interface that `TEventParameter` implements. Defines `getEventName()` / `setEventName()` for tagging parameters with the event that raised them.

- **[`IEventCycleParameter.php`](IEventCycleParameter.md)** — Extends `IEventParameter` for parameters that participate in the raise-event lifecycle. `TComponent::raiseEvent` calls `preRaiseEvent(...)` before invoking handlers and `postRaiseEvent(...)` after, only for a parameter that implements it; `TEventParameter` has stub methods to override. @since 4.3.3

- **[`TEventResults.php`](TEventResults.md)** — Enumerable of the bit flags for the `$responsetype` argument of `raiseEvent()`: `EVENT_RESULT_FEED_FORWARD`, `EVENT_RESULT_FILTER`, `EVENT_RESULT_ALL`, `EVENT_REVERSE`.

### Interfaces

- **[`IModule.php`](IModule.md)** — Contract for application modules (`init()`, `getID()`, `setID()`).

- **[`IService.php`](IService.md)** — Contract for application services (`init()`, `getID()`/`setID()`, `getEnabled()`/`setEnabled()`, `run()`).

- **[`ISingleton.php`](ISingleton.md)** — Static `singleton(bool $create = true)` accessor; implemented by `TApplication`. @since 4.3.0

- **[`IStatePersister.php`](IStatePersister.md)** — `load()` / `save($state)` contract for state stores.

- **[`IDataRenderer.php`](IDataRenderer.md)** — Interface for controls acting as data renderers. Defines `getData()` / `setData()`. @since 3.1

### Utilities

- **[`TPropertyValue.php`](TPropertyValue.md)** — Static type-conversion utilities used in property setters:
  - `ensureBoolean()`, `ensureInteger()`, `ensureFloat()`, `ensureString()`, `ensureArray()`, `ensureObject()`, `ensureEnum()`, `ensureNullIfEmpty()`, `ensureHexColor()`

- **[`TEnumerable.php`](TEnumerable.md)** — Base for enumerable constant sets; `hasConstant()`/`valueOfConstant()`/`constantOfValue()` lookups.

- **[`TComponentReflection.php`](TComponentReflection.md)** — Per-class property/event/method/attribute description of a `TComponent`, and the process-wide cache of `ReflectionClass`/`ReflectionMethod`/`ReflectionProperty` and attribute instances (`...ByType` static methods).

## Key Conventions

- **`on` prefix** — standard events (e.g., `onInit`, `onLoad`, `onLogin`).
- **`dy` prefix** — dynamic events dispatched to attached behaviors (e.g., `dyShouldContinue`, `dyValidate`).
- **`fx` prefix** — global events auto-registered based on `getAutoGlobalListen()` (e.g., `fxAttachClassBehavior`).
- **`@method` PHPDoc** — used on classes to document dynamic `dy*` events that aren't explicitly defined.
- **@since 4.3.3** — tag all new files, classes, and methods with the next release version.
- **`if` blocks** — always use `{}`, never single-line bodies.
- **Property setters** — use `TPropertyValue::ensureXxx()` for type coercion in Configuration and templates setters.
