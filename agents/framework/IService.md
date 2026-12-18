# IService

### Directories
[framework](./INDEX.md) / **`IService`**

## Class Info
**Location:** `framework/IService.php`
**Namespace:** `Prado`
**Type:** interface
**Since:** 3.0

## Overview
Contract for application services. One service handles each request: `TApplication::startService()` creates it, sets its ID, applies properties, and calls `init($config)`; the application later calls `run()` from `runService()`. [`TService`](TService.md) is the standard abstract implementation.

## Methods

| Method | Description |
|---|---|
| `init($config)` | Initializes the service with its `<service>` configuration (`TXmlElement`/array, or null). |
| `getID()` / `setID($id)` | The service ID (the registry key). |
| `getEnabled()` / `setEnabled($value)` | Whether the service may handle requests; a disabled service makes `startService()` throw `THttpException` 500 (`application_service_unavailable`). |
| `run()` | Handles the request. |

## Notes

- `TApplication::registerService()` rejects a class that does not implement `IService` (`application_service_class_not_service`); `startService()` additionally requires a `TComponent` (`application_service_not_component`) because it applies properties with `setSubProperty()`.
- Framework services: `TPageService`, `TJsonService`, `TSoapService`, `TFeedService` (see [`TService`](TService.md)). The RPC service is no longer a framework service; it lives in the external `pradosoft/prado-rpc` package.
