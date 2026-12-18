# Util/Traits/TInitializedTrait

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Traits](./INDEX.md) / **`TInitializedTrait`**

## Class Info
**Location:** `framework/Util/Traits/TInitializedTrait.php`
**Namespace:** `Prado\Util\Traits`
**Since:** 4.3.3

## Overview
`TInitializedTrait` manages three-phase initialization state (`null` → `false` → `true`) for modules and other classes. It lets configuration-phase property setters be frozen after `init()` finishes, and lets runtime methods guard themselves against being called too early.

The three states:

| `$_initialized` | Meaning | Query method |
|-----------------|---------|--------------|
| `null` | Not yet started | `getIsUninitialized()` |
| `false` | Currently initializing | `getIsInitializing()` |
| `true` | Fully initialized | `getIsInitialized()` |

## Standard Usage

```php
use Prado\Util\Traits\TInitializedTrait;

class MyModule extends TModule
{
    use TInitializedTrait;

    private string $_tableName = 'mytable';

    public function setTableName(string $value): void
    {
        $this->assertUninitialized('TableName');
        $this->_tableName = $value;
    }

    public function init($config): void
    {
        // … setup …
        parent::init($config);
        $this->markInitialized();
    }
}
```

## Safe Initialization (with error handling)

```php
public function init($config): void
{
    try {
        $this->markStartInitialize();
        // … setup …
        parent::init($config);
        $this->markInitialized();
    } catch (\Exception $e) {
        $this->resetInitialized();
        throw $e;
    }
}
```

## State Methods

```php
$obj->getIsUninitialized(): bool    // true while $_initialized === null
$obj->getIsInitializing(): bool     // true while $_initialized === false
$obj->getIsInitialized(): bool      // true once markInitialized() is called
```

## Lifecycle Methods (protected)

```php
$this->markStartInitialize(): void  // null → false; idempotent
$this->markInitialized(): void      // * → true; idempotent
$this->resetInitialized(): void     // * → null (use in catch block)
```

## Guard Methods (protected)

```php
// Throw if already initialized — use in setters:
$this->assertUninitialized(string $property, ?string $exceptionKey = null): void

// Throw if NOT yet initialized — use in runtime methods:
$this->assertInitialized(string $property, ?string $exceptionKey = null): void
```

Both throw `TInvalidOperationException` with the property name (`{0}`) and the short class name (`{1}`). `assertUninitialized()` throws in both the initializing and initialized states, so `markStartInitialize()` also freezes the setters during `init()`; `assertInitialized()` throws until `markInitialized()` is called.

## Overridable Exception Keys

Override to supply module-specific catalogue keys for error messages:

```php
protected function getIsInitializedExceptionKey(): string
{
    return 'mymodule_property_unchangeable';  // default: 'initialized_property_unchangeable' ({1}.{0} cannot be set because it is already initialized.)
}

protected function getIsNotInitializedExceptionKey(): string
{
    return 'mymodule_requires_initialization';  // default: 'initialized_requires_initialization' ({1}.{0} requires initialization before processing.)
}
```

## Users in Prado

[`TParameterModule`](../TParameterModule.md), [`TDbParameterModule`](../TDbParameterModule.md), [`TCronModule`](../Cron/TCronModule.md) (and so [`TDbCronManager`](../Cron/TDbCronManager.md)), [`TAuthManager`](../../Security/TAuthManager.md), [`TDbUserManager`](../../Security/TDbUserManager.md), [`TPermissionsManager`](../../Security/Permissions/TPermissionsManager.md), [`THttpSession`](../../Web/THttpSession.md), [`THttpResponse`](../../Web/THttpResponse.md), [`TAssetManager`](../../Web/TAssetManager.md), [`TThemeManager`](../../Web/UI/TThemeManager.md), [`TPageService`](../../Web/Services/TPageService.md), [`TMemCache`](../../Caching/TMemCache.md), and [`TRedisCache`](../../Caching/TRedisCache.md).

## Patterns & Gotchas

- **`markInitialized()` after `parent::init()`** — call it last so that parent setup (which may also call setters) is not blocked by the guard.
- **`markStartInitialize()` is optional** — use it only when you need to prevent property mutation during the init phase itself (in addition to after).
- **`resetInitialized()` in catch** — restores the uninitialized state so that a module can be re-configured and re-initialized after a failure.
- **`assertUninitialized` via `hasMethod`** — `TDbModule::setConnectionID()` and `TDbPluginModule::setConnectionID()` call `$this->hasMethod('assertUninitialized')` to detect whether the concrete subclass mixes in this trait without requiring it.
