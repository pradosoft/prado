# Framework/SUMMARY.md

Root source directory of the Prado PHP framework (PSR-4 namespace `Prado\`).

## Classes

- **`TComponent`** — Base class for nearly everything; provides property system (`getXxx()`/`setXxx()`), event system (`attachEventHandler()`/`raiseEvent()`), behavior attachment, dynamic events (`dy*` prefix), and serialization support.

- **`TApplication`** — Top-level service container managing modules, services (with a service registry, @since 4.3.3), configuration, global state, and the application lifecycle; entry point for every request.

- **`TApplicationComponent`** — Base for application-aware components; provides `getApplication()`, `getService()`, `getRequest()`, `getResponse()`, `getSession()`, `getUser()`.

- **`TApplicationConfiguration`** — Parses `application.xml` or `application.php`; loads module/service/parameter definitions, extra exception message files, and Composer extension manifests (`extra.prado`).

- **`TApplicationMode`** — Enumerable of the application modes `Off`, `Debug`, `Normal`, `Performance`.

- **`TApplicationStatePersister`** — Default `IStatePersister` for application global state.

- **`TModule`** — Base class for pluggable application modules registered in configuration.

- **`TService`** — Base class for application services (page, JSON, SOAP, feed); the RPC service is in the external `pradosoft/prado-rpc` package.

- **`IModule`**, **`IService`**, **`ISingleton`**, **`IStatePersister`**, **`IDataRenderer`** — Contracts for modules, services, singleton access, state stores, and data-rendering controls.

- **`TEventHandler`** — Invokable wrapper for event handlers; supports hierarchical invokable data.

- **`TEventSubscription`** — Temporarily subscribes a handler to an `on*` event; auto-removes on destruct.

- **`TEventParameter`** — Base event parameter (event name, payload, `ArrayAccess`); implements `IEventParameter`. `IEventCycleParameter` adds the pre-/post-raise hooks, and `TEventResults` defines the `raiseEvent()` response flags.

- **`TPropertyValue`** — Static type-conversion utilities: `ensureBoolean()`, `ensureInteger()`, `ensureFloat()`, `ensureString()`, `ensureArray()`, `ensureObject()`, `ensureEnum()`, `ensureNullIfEmpty()`, `ensureHexColor()`.

- **`TEnumerable`** — Base for enumerable constant sets.

- **`TComponentReflection`** — Property/event/method description of a `TComponent` class and the process-wide cache of reflection and attribute lookups.

- **`Prado`** — Static framework utility class: `Prado::getApplication()`, `Prado::getLogger()`, `Prado::log()`, `Prado::setPathOfAlias()`, `Prado::getPathOfAlias()`, `Prado::using()`.
