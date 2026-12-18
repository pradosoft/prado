# TApplicationMode

### Directories
[framework](./INDEX.md) / **`TApplicationMode`**

## Class Info
**Location:** `framework/TApplicationMode.php`
**Namespace:** `Prado`
**Extends:** [`TEnumerable`](TEnumerable.md)
**Since:** 3.0.4

## Overview
Enumerable of the values `TApplication::setMode()` accepts. The constant name equals its value, so `TPropertyValue::ensureEnum($mode, TApplicationMode::class)` validates a configured mode string.

| Constant | Value | Effect |
|---|---|---|
| `TApplicationMode::Off` | `'Off'` | The application refuses requests: `TApplication::run()` throws `THttpException` 503 (`application_unavailable`) before each lifecycle step. |
| `TApplicationMode::Debug` | `'Debug'` | Development mode and the default (`TApplication::DEFAULT_APPLICATION_MODE`): caches are checked for staleness, verbose error pages, `Prado::trace()` logs at DEBUG level with file and line. |
| `TApplicationMode::Normal` | `'Normal'` | Production mode: caches checked, exceptions logged, `Prado::trace()` logs at INFO level. |
| `TApplicationMode::Performance` | `'Performance'` | Production mode without cache freshness checks; `Prado::trace()` is a no-op, and [`TApplicationComponent`](TApplicationComponent.md) keeps class `fx*` event lists in the `fxevent.cache` runtime file. |

The class declares only these four constants.

## Usage

```php
$app->setMode(TApplicationMode::Performance);
if ($app->getMode() === TApplicationMode::Debug) { ... }
```

```xml
<application Mode="Performance">
```
