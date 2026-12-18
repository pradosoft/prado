# TService

### Directories
[framework](./INDEX.md) / **`TService`**

## Class Info
**Location:** `framework/TService.php`
**Namespace:** `Prado`
**Extends:** [`TApplicationComponent`](TApplicationComponent.md)
**Implements:** [`IService`](IService.md)

## Overview
Abstract base class for all application services. Services handle actual response generation; only one service runs per request. `TApplication` resolves which service to use from the request, then calls `init($config)` followed by `run()`.

## Core Properties

| Property | Description |
|----------|-------------|
| `ID` | Unique service identifier (set from `id` attribute in `application.xml`) |
| `Enabled` | Whether the service may handle requests; default `true` |

## Core Methods

| Method | Description |
|--------|-------------|
| `init($config)` | Initializes the service; raises `dyInit($config)` for behaviors. Always call `parent::init($config)` in subclasses. |
| `run()` | Handles the request. Override in subclasses to generate the response. Default implementation is empty. |
| `getID()` / `setID()` | Service identifier |
| `getEnabled()` / `setEnabled()` | Enable/disable the service |
| `getInstance(?TApplication $app = null): ?static` | Returns the currently active service if it is an instance of the called class, or `null` otherwise. Accepts an optional `TApplication` argument; defaults to `Prado::getApplication()`. @since 4.3.3 |

## Static Factory

`TService::getInstance()` provides a type-safe way to access the active service from anywhere in the application. Because the return type is `?static`, calling `TPageService::getInstance()` returns `?TPageService` — no cast required.

```php
// Available from onInitComplete onwards:
$app->onInitComplete[] = function () {
    TPageService::getInstance()?->onPreRunPage[] = function (TPageService $sender, TPage $page) {
        $page->onLoad[] = [$this, 'pageHandlerInModule'];
    };
};

// Or from within a module's init():
$service = TPageService::getInstance();
if ($service !== null) {
    // Only runs when the page service is active
}
```

## Dynamic Events

| Event | Signature | Description |
|-------|-----------|-------------|
| `dyInit` | `dyInit(mixed $config)` | Raised inside `init()`, allowing attached behaviors to hook into service initialization. @since 4.3.3 |

## Creating a Custom Service

```php
use Prado\TService;

class MyApiService extends TService
{
	public function run()
	{
		$response = $this->getResponse();
		$response->setContentType('application/json');
		$response->write(json_encode(['ok' => true]));
	}
}
```

```xml
<!-- application.xml -->
<services>
    <service id="api" class="MyApiService" />
</services>
```

## Built-in Services

| Class | Default ID | Purpose |
|-------|-----------|---------|
| [`TPageService`](Web/Services/TPageService.md) | `page` | Template-based web pages (registered by default) |
| [`TJsonService`](Web/Services/TJsonService.md) | `json` | JSON responses |
| [`TSoapService`](Web/Services/TSoapService.md) | `soap` | SOAP / WSDL |
| [`TFeedService`](Web/Services/TFeedService.md) | `feed` | RSS / Atom feeds |

The JSON-RPC / XML-RPC service (`TRpcService`) is not part of the framework; it has moved to the external package `pradosoft/prado-rpc`, which provides a `TService` subclass registered like any custom service.

## See Also
- [`IService`](./IService.md) — the contract this class implements
- [`TModule`](./TModule.md) — sibling base class for modules
- [`TApplication`](./TApplication.md) — manages service lifecycle