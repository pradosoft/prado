# TApplicationStatePersister

### Directories
[framework](./INDEX.md) / **`TApplicationStatePersister`**

## Class Info
**Location:** `framework/TApplicationStatePersister.php`
**Namespace:** `Prado`
**Extends:** [`TModule`](TModule.md)
**Implements:** [`IStatePersister`](IStatePersister.md)
**Since:** 3.0

## Overview
Default store for the application's global state (`TApplication::getGlobalState()`/`setGlobalState()`). `TApplication` creates one on first use (`newApplicationStatePersister()`), loads it on `onLoadState` (`loadGlobals()`) and saves it on `onSaveState` (`saveGlobals()`, only when the state changed). The serialized state is kept in `<RuntimePath>/global.cache` and, when the application has a cache module, also in the cache.

## Constants and Methods

| Member | Description |
|---|---|
| `CACHE_NAME` | `'prado:appstate'`: the cache key holding the serialized state. |
| `init($config)` | Registers itself with `TApplication::setApplicationStatePersister($this)`, then `parent::init()`. Lets a configured module replace the default. |
| `getStateFilePath()` (protected) | `<RuntimePath>/global.cache`. |
| `load()` | Returns the unserialized state. The cache takes precedence over the file; a missing, empty or unreadable file is no state (`null`). |
| `save($state)` | Serializes the state. With a cache, a state identical to the cached one is not saved again; otherwise the cache is set and the file written. |
| `writeStateFile(string $content)` (protected) | Writes to a random-suffixed temporary file and renames it over the state file, so a concurrent reader sees the old or the new content and never a partial file; the temporary file is removed on failure. @since 4.3.3 |

## Configuration

```xml
<modules>
	<module id="state" class="Prado\TApplicationStatePersister" />
</modules>
```

```php
return ['modules' => ['state' => ['class' => 'Prado\TApplicationStatePersister']]];
```

## Patterns & Gotchas

- To use another backend, implement [`IStatePersister`](IStatePersister.md) (optionally as a module that calls `setApplicationStatePersister()` in `init()`), or override `TApplication::newApplicationStatePersister()`.
- State is serialized with `serialize()`; values stored in global state must be serializable and unserializable.
- With a cache module, the state file is rewritten only when the cached value differs, so a cache flush while the file is stale can resurrect the file's older state.

## Change Log

- 4.3.3 — The state file is written atomically (temporary file and rename), so a concurrent request no longer reads a partial file.
