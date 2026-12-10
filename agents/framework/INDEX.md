# Framework (Last Updated: commit #a16d37964)

### Directories
[framework](./INDEX.md) / **`framework`**

| Directory | Purpose |
|---|---|
| [Caching/](Caching/INDEX.md) | Cache backends: [`TAPCCache`](Caching/TAPCCache.md), [`TMemCache`](Caching/TMemCache.md), [`TDbCache`](Caching/TDbCache.md), [`TCache`](Caching/TCache.md) abstraction with dependency invalidation ([`TFileCacheDependency`](Caching/TFileCacheDependency.md), [`TDirectoryCacheDependency`](Caching/TDirectoryCacheDependency.md), [`TChainedCacheDependency`](Caching/TChainedCacheDependency.md), etc.), PSR-16/PSR-6 adapters [`TPsrSimpleCache`](Caching/TPsrSimpleCache.md) / [`TPsrCacheItemPool`](Caching/TPsrCacheItemPool.md) and the PSR-backed [`TPsrCache`](Caching/TPsrCache.md) |
| [Collections/](Collections/INDEX.md) | [`TList`](Collections/TList.md), [`TMap`](Collections/TMap.md), [`TPriorityList`](Collections/TPriorityList.md), [`TPriorityMap`](Collections/TPriorityMap.md), [`TQueue`](Collections/TQueue.md), [`TStack`](Collections/TStack.md), [`TWeakList`](Collections/TWeakList.md), [`TWeakMap`](Collections/TWeakMap.md), [`TCollectionItemChangeParameter`](Collections/TCollectionItemChangeParameter.md) and interfaces |
| [Data/](Data/INDEX.md) | Database: [`TDbConnection`](Data/TDbConnection.md) (PDO wrapper), `IDataConnection`/`IDataCommand`/`IDataReader`/`IDataTransaction` interfaces, `TDbPropertiesTrait`, DataGateway; drivers include Firebird and IBM DB2 |
| [Email/](Email/INDEX.md) | Email subsystem: `TEmailModule`, `TEmail`, `TEmailBody` templates, SMTP/mail/file transports, `TDbEmailStore` (log, queue, suppression), `TEmailService` (view, open, click, unsubscribe), bounce parsing, email controls |
| [Exceptions/](Exceptions/INDEX.md) | Exception hierarchy, [`TErrorHandler`](Exceptions/TErrorHandler.md), English error-message catalog with visitor-facing translations and override files |
| [I18N/](I18N/INDEX.md) | [`TGlobalization`](I18N/TGlobalization.md), message translation, CultureInfo, date/number formatting |
| [IO/](IO/INDEX.md) | Text writers, [`TTarFileExtractor`](IO/TTarFileExtractor.md) with `Throwable`-safe extraction and manifest cleanup, stream notifications; the async API [`IEventLoop`](IO/Async/IEventLoop.md) / [`ITickableEventLoop`](IO/Async/ITickableEventLoop.md) with [`TRevoltEventLoop`](IO/Async/TRevoltEventLoop.md) (default, `revolt/event-loop`) and [`TSocketReactor`](IO/Socket/TSocketReactor.md) (fallback), [`TLoopSuspension`](IO/Async/TLoopSuspension.md), [`TFuture`](IO/Async/TFuture.md)/[`TDeferred`](IO/Async/TDeferred.md), [`TCancellationToken`](IO/Async/TCancellationToken.md), [`TFiberContext`](IO/Async/TFiberContext.md), the [`TAsync`](IO/Async/TAsync.md) facade, [`TAsyncStream`](IO/Async/TAsyncStream.md), and [`TChannel`](IO/Async/TChannel.md); PSR-7 messages and PSR-17 factories in [Http/](IO/Http/INDEX.md); the PSR-18 client and its cURL, socket, and stream handlers in [HttpClient/](IO/HttpClient/INDEX.md) |
| [PHPStan/](PHPStan/INDEX.md) | Static analysis extensions: property reflection ([`TComponentPropertiesReflectionExtension`](PHPStan/TComponentPropertiesReflectionExtension.md), [`TComponentPropertyReflection`](PHPStan/TComponentPropertyReflection.md)), type-narrowing for `canGetProperty`, `canSetProperty`, `hasMethod`, `isa()`, and `method_visible()` |
| [Security/](Security/INDEX.md) | [`TAuthManager`](Security/TAuthManager.md), [`TUserManager`](Security/TUserManager.md), [`TSecurityManager`](Security/TSecurityManager.md), RBAC ([`TPermissionsManager`](Security/Permissions/TPermissionsManager.md)) |
| [Shell/](Shell/INDEX.md) | [`TShellApplication`](Shell/TShellApplication.md), [`TShellAction`](Shell/TShellAction.md), [`TShellWriter`](Shell/TShellWriter.md) — CLI application support |
| [Util/](Util/INDEX.md) | Logging, behaviors, cron ([`TDbCronManager`](Util/Cron/TDbCronManager.md)), mutexes ([`TMutex`](Util/Mutex/TMutex.md)), helpers, [`TVarDumper`](Util/TVarDumper.md), [`TCallChain`](Util/TCallChain.md), [`TDbModule`](Util/TDbModule.md), traits ([`TConstantReflectionTrait`](Util/Traits/TConstantReflectionTrait.md), [`TInitializedTrait`](Util/Traits/TInitializedTrait.md)) |
| [Web/](Web/INDEX.md) | HTTP layer, URL routing, asset management ([`TAssetManager`](Web/TAssetManager.md) with symlink/timestamp support), UI controls, services, templates, javascript, active controls, jui, skins, themes; new semantic HTML5 controls (`TArticle`, `TAside`, `TFooter`, `THeader`, `TMain`, `TMark`, `TNav`, `TOutput`, `TSearch`, `TSection`; term controls `TAbbr`, `TDfn`, `TVar` that mark their terms through the render filter), [`TModuleView`](Web/UI/TModuleView.md), [`TWebColor`](Web/UI/TWebColor.md), render-filter pipeline ([`IFilterRenderable`](Web/UI/IFilterRenderable.md), [`TRenderFilterParameter`](Web/UI/TRenderFilterParameter.md)) |
| [Xml/](Xml/INDEX.md) | [`TXmlDocument`](Xml/TXmlDocument.md), [`TXmlElement`](Xml/TXmlElement.md) — DOM-compatible XML with XPath, ArrayAccess |

## Purpose

This is the root source directory of the **Prado** PHP framework (PSR-4 namespace `Prado\`). All framework classes live here and are registered in `framework/classes.php`.

> **Rule:** Every new class added to any subdirectory must also be added to `framework/classes.php`.

## Top-Level Files

- **[`TComponent.php`](TComponent.md)** — Base class for nearly everything (~89KB). Implements:
  - Property system via `getXxx()`/`setXxx()` magic (`__get`, `__set`, `__isset`, `__unset`)
  - Event system: `attachEventHandler()`, `raiseEvent()`, `detachEventHandler()`
  - Behavior attachment: `attachBehavior()`, `detachBehavior()`, `enableBehavior()`
  - Dynamic events: `__call()` dispatches `dy*` (attached behavior events)
  - Serialization: `__sleep()`, `__wakeup()`, `_getZappableSleepProps()`
  - Cloning: `__clone()` with `dyClone` dynamic event

- **[`TApplication.php`](TApplication.md)** — Top-level service container. Manages modules, services, configuration, and the application lifecycle. Entry point for every request.

- **[`TApplicationComponent.php`](TApplicationComponent.md)** — Base for application-aware components; provides `getApplication()`, `getService()`, `getRequest()`, `getResponse()`, `getSession()`, `getUser()`.

- **[`TApplicationConfiguration.php`](TApplicationConfiguration.md)** — Parses `application.xml` (or `application.php`); loads module/service/parameter definitions and the `final` parameter flag.

- **[`TApplicationParameters.php`](TApplicationParameters.md)** — `TMap` of application parameters; a finalized key cannot be added, set, or removed again (issue #296). @since 4.4.0

- **[`TModule.php`](TModule.md)** — Base for pluggable application modules registered in configuration.

- **[`TService.php`](TService.md)** — Base for application services (page, JSON, SOAP, feed).

- **[`TEventHandler.php`](TEventHandler.md)** — Invokable wrapper for event handlers; supports hierarchical invokable data.

- **[`TEventSubscription.php`](TEventSubscription.md)** — Temporarily subscribes a handler to an `on*` event; auto-removes on destruct.

- **[`IEventCycleParameter.php`](IEventCycleParameter.md)** — Interface for event parameters that participate in the raise-event lifecycle. When implemented, `TComponent::raiseEvent` calls `preRaiseEvent($sender)` before invoking handlers and `postRaiseEvent($sender)` after. `TEventParameter` implements this interface with stub methods; override for custom lifecycle behavior. @since 4.3.3

- **[`IEventParameter.php`](IEventParameter.md)** — Interface that `TEventParameter` implements. Defines `getEventName()` / `setEventName()` for tagging parameters with the event that raised them.

- **[`IDataRenderer.php`](IDataRenderer.md)** — Interface for controls acting as data renderers. Defines `getData()` / `setData()`. @since 3.1

- **[`TEventResults.php`](TEventResults.md)** — Enumerable defining the bit-flag constants used by `TCallChain` and feed-forward events: `EVENT_RESULT_FEED_FORWARD`, `EVENT_RESULT_FILTER`, `EVENT_RESULT_ALL`, `EVENT_REVERSE`.

- **`TPropertyValue.php`** — Static type-conversion utilities used in property setters:
  - `ensureBoolean()`, `ensureInteger()`, `ensureFloat()`, `ensureString()`, `ensureArray()`, `ensureEnum()`
  - `ensureString()` throws `TInvalidDataTypeException` (`propertyvalue_invalid_string_type`) for an array or an object without `__toString()`.
  - `applyProperty()` and `coerceToType()` coerce a value toward a setter's declared type. A value the type cannot hold is passed through unchanged, so the typed setter raises PHP's `TypeError`: an array or an object without `__toString()` for `string`, and for a union with no member that holds it.

- **[`TComponentReflection.php`](TComponentReflection.md)** — Describes a class's properties, events, methods and attributes, and holds the framework's reflection cache: `getReflectionClassByType()`, `getReflectionMethodByType()`, `getReflectionPropertyByType()`, and the attribute lookups `getClassAttributesByType()`, `getMethodAttributesByType()`, `getPropertyAttributesByType()`, `getMethodsWithAttributeByType()`, `getPropertiesWithAttributeByType()`.

- **[`Prado.php`](Prado.md)** — Static framework utility class: `Prado::getApplication()`, `Prado::getLogger()`, `Prado::getUser()`, `Prado::log()`, `Prado::setPathOfAlias()`, `Prado::getPathOfAlias()`, `Prado::using()`.

- **`classes.php`** — PHP array listing every framework class and its namespace path. **Must be updated for every new class.**

## Key Conventions

- **`on` prefix** — standard events (e.g., `onInit`, `onLoad`, `onLogin`).
- **`dy` prefix** — dynamic events dispatched to attached behaviors (e.g., `dyShouldContinue`, `dyValidate`).
- **`fx` prefix** — global events auto-registered based on `getAutoGlobalListen()` (e.g., `fxAttachClassBehavior`).
- **`@method` PHPDoc** — used on classes to document dynamic `dy*` events that aren't explicitly defined.
- **@since 4.3.3** — tag all new files, classes, and methods with the next release version.
- **`if` blocks** — always use `{}`, never single-line bodies.
- **Property setters** — use `TPropertyValue::ensureXxx()` for type coercion in Configuration and templates setters.
- **Optional extensions** — only `ctype`, `dom`, `intl`, `json`, `pcre` and `spl` are required by `composer.json`; `mbstring` and `iconv` are suggested. Character-based `length()`, `substr()`, `upper()` and `lower()`, and `cut()` to a byte limit on a character boundary, go through [`TMultibyteString`](Util/TMultibyteString.md), which uses mbstring when loaded and `pcre` and `intl` otherwise; no `mb_*` call sits outside it. Tests force its `_mbstring` flag to `false` to cover the fallback. Conversion between encodings goes through [`TUtf8Converter`](Util/TUtf8Converter.md), which uses iconv when loaded and the intl `\UConverter` otherwise; no `iconv` call sits outside it, and tests force its `_iconv` flag to `false` the same way. Byte-level work (`TSecurityManager` HMAC splitting) uses `strlen()` and `substr()`, which are always bytes since PHP 8 removed `mbstring.func_overload`.
