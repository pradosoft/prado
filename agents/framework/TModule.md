# TModule

### Directories
[framework](./INDEX.md) / **`TModule`**

## Class Info
**Location:** `framework/TModule.php`
**Namespace:** `Prado`
**Extends:** [`TApplicationComponent`](TApplicationComponent.md)
**Implements:** [`IModule`](IModule.md)

## Overview
Abstract base class for all application modules. Modules are persistent services registered in `application.xml` and initialized once per request.

### Interface ([`IModule`](IModule.md))

`init($config)` (called once during application init), `getID()`, `setID($id)`. `TModule` implements `getID()`/`setID()` over a private ID and `init()` as a call to `dyInit($config)`.

### Lifecycle

1. `TApplication` reads `application.xml`, registers each module as a lazy-module tuple, and creates the instance (immediately, unless `lazy="true"`, in which case on first `getModule($id)`).
2. Sets module `ID` and the other configured properties (`setSubProperty()`).
3. Raises `dyPreInit($configElement)`, then calls `init($configElement)` passing the XML config element.
4. Module becomes available via `$app->getModule($id)`.

### Creating a Module

```php
use Prado\TModule;

class MyModule extends TModule
{
    private string $_apiKey = '';

    public function init($config)
    {
        // $config is TXmlElement or null
        parent::init($config);  // raises dyInit — always call parent
        // Connect to external service, set up DB tables, etc.
    }

    public function getApiKey(): string { return $this->_apiKey; }
    public function setApiKey(string $v): void { $this->_apiKey = $v; }
}
```

```xml
<modules>
    <!-- application.xml -->
    <module id="mymodule" class="MyModule" ApiKey="abc123" />
</modules>
```

Access at runtime:
```php
$module = Prado::getApplication()->getModule('mymodule');
```

### Dynamic Events

| Event | Signature | When |
|-------|-----------|------|
| `dyPreInit` | `dyPreInit(mixed $config)` | Fired by `TApplication` after loading the module but **before** calling `init()`. Behaviors can intercept to modify `$config` or perform setup. |
| `dyInit` | `dyInit(mixed $config)` | Fired inside `TModule::init()`. Behaviors hook here to participate in module initialization. Always call `parent::init($config)` to trigger this. |

Both events are declared in the class doc-block PHPDoc so IDEs and static analysis see them.

### IDbModule

[`IDbModule`](Util/IDbModule.md) is a marker interface for modules that own a database connection. Consumed by `TDbParameterModule` and `TPermissionsManager` when locating a DB-capable module.

### IPluginModule / TDbPluginModule

- [`IPluginModule`](Util/IPluginModule.md) — marker for Composer-installable extension modules.
- [`TDbPluginModule`](Util/TDbPluginModule.md) — extends `TModule` with a `TDbConnection` via `ConnectionID` property.

---

## TService

Base for application services. Services handle the actual response generation; only one service runs per request.

See [`TService`](TService.md) and [`IService`](IService.md) for the full contract.

### Built-in Services

| Class | ID | Purpose |
|-------|----|---------|
| `TPageService` | `page` | Template-based web pages |
| `TJsonService` | `json` | JSON responses |
| `TSoapService` | `soap` | SOAP / WSDL |
| `TFeedService` | `feed` | RSS / Atom feeds |

### Service Activation

`THttpRequest` examines the URL/query-string to determine which service should run. The service `ID` appears as a URL parameter (e.g., `?page=Home`). Services not matched are not initialized.

---

## TApplicationComponent

Both `TModule` and `TService` extend `TApplicationComponent`. It provides:

```php
$this->getApplication();    // TApplication
$this->getService();        // current IService
$this->getRequest();        // THttpRequest
$this->getResponse();       // THttpResponse
$this->getSession();        // THttpSession
$this->getUser();           // IUser
```

Also provides `publishAsset()` / `publishFilePath()` for publishing assets and global event listening via `listen()`/`unlisten()`.
