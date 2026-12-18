# Caching/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories
[framework](../INDEX.md) / **`Caching`**

## Purpose

Cache backends and dependency system providing unified `ICache` interface over multiple storage backends.

### Interfaces

- **[`ICache`](ICache.md)** — Core cache contract. Methods: `get($id)`, `set($id, $value, $expire, $dependency)`, `add($id, $value, $expire, $dependency)`, `delete($id)`, `flush()`. All implementations must honor the `$expire` TTL (seconds; `0` = never) and invalidate entries when a dependency changes.

- **[`ICacheDependency`](ICacheDependency.md)** — Marker interface for dependency objects. Single method: `getHasChanged()` → bool. Must be serialisable (stored alongside the cached value).

## Base Classes

- **[`TCache`](TCache.md)** — Abstract base implementing [`ICache`](ICache.md) and `ArrayAccess`. Provides:
  - Unified `get()`/`set()`/`add()`/`delete()` with dependency checking and key prefixing.
  - Keys are `md5($KeyPrefix . $id)`; `KeyPrefix` defaults to the application `UniqueID` (prevents collisions when multiple apps share one backend).
  - `PrimaryCache` property (default `false`) — when `true`, registers this cache as `TApplication`'s primary cache; a second primary cache throws.
  - `set()` with an empty value and `$expire = 0` deletes the key; `add()` of one returns `false`.
  - Subclasses implement four abstract methods: `getValue($key)`, `setValue($key, $value, $expire)`, `addValue($key, $value, $expire)`, `deleteValue($key)`.
  - `ArrayAccess` support: `$cache['key']` calls `get()`; `$cache['key'] = $value` calls `set()` with no TTL.

- **[`TCacheDependency`](TCacheDependency.md)** — Abstract base for all dependencies; extends [`TComponent`](../TComponent.md).

## Storage Backends

- **[`TAPCCache`](TAPCCache.md)** — APCu in-memory cache. Requires `apcu` PHP extension. Fast but single-server only; data lost on PHP-FPM restart. Wraps `apcu_fetch()`, `apcu_store()`, `apcu_add()`, `apcu_delete()`.

- **[`TMemCache`](TMemCache.md)** — Memcached distributed cache. Uses the `\Memcached` PHP extension. Supports multiple servers with `<server>` child elements in XML config (Host, Port, Weight). Property: `PersistentID` for cross-request connection pooling. An expiry over 30 days is converted to a timestamp, as Memcached requires.

- **[`TRedisCache`](TRedisCache.md)** — Redis distributed cache. Uses the `\Redis` PHP extension. Properties: `Host`, `Port` (default `6379`), `Socket` (Unix socket), `Index` (DB 0–15). Uses PHP serializer (`Redis::SERIALIZER_PHP`).

- **[`TDbCache`](TDbCache.md)** — PDO-backed persistent cache. Auto-creates a `pradocache` table if `AutoCreateCacheTable=true`. Upserts with `REPLACE` (MySQL, SQLite), `ON CONFLICT` (PostgreSQL) or `MERGE` (Oracle, SQL Server, IBM DB2). Properties: `ConnectionID`, `ConnectionString`, `CacheTableName` (validated SQL identifier), `FlushInterval`; the `expire` index is named after the table. Registers a cron task via `fxGetCronTaskInfos()` for periodic expired-entry cleanup.

- **[`TEtcdCache`](TEtcdCache.md)** — etcd distributed cache using the HTTP v2 API via cURL. Properties: `Host`, `Port` (default `2379`), `Dir` (etcd directory, default `'pradocache'`). Values stored as JSON with optional TTL.

## PSR Adapters

On Prado 4.3 these classes require the `psr/cache` and `psr/simple-cache` packages, version 2 or 3, which composer suggests. **Since 4.3.3.**

- **[`TPsrSimpleCache`](TPsrSimpleCache.md)** — PSR-16 `CacheInterface` module over a Prado [`ICache`](ICache.md). Properties: `BackingCacheId`, `BackingCache`, `KeyPrefix`, `DefaultExpire`.
- **[`TPsrCacheItemPool`](TPsrCacheItemPool.md)** — PSR-6 `CacheItemPoolInterface` module over a Prado `ICache`, with [`TPsrCacheItem`](TPsrCacheItem.md) items and deferred saves.
- **[`TPsrCacheBackingTrait`](TPsrCacheBackingTrait.md)** — Backing resolution, key validation, the value envelope, and TTL rules shared by the two adapters.
- **[`TPsrCache`](TPsrCache.md)** — The reverse adapter: a [`TCache`](TCache.md) stored in a PSR-16 or PSR-6 cache. Needs only the package of its backing's interface.
- **[`TPsrCacheException`](TPsrCacheException.md)** / **[`TPsrCacheInvalidArgumentException`](TPsrCacheInvalidArgumentException.md)** — Missing backing and illegal key; each implements the PSR-6 and PSR-16 exception interfaces.

## Cache Dependencies

- **[`TFileCacheDependency`](TFileCacheDependency.md)** — Invalidates when a file's `mtime` changes (the stat cache is cleared on every read).
- **[`TDirectoryCacheDependency`](TDirectoryCacheDependency.md)** — Invalidates when any file in a directory changes or the directory is removed. Properties: `RecursiveCheck`, `RecursiveLevel`. Override `validateFile()`/`validateDirectory()` for custom filtering.
- **[`TGlobalStateCacheDependency`](TGlobalStateCacheDependency.md)** — Invalidates when a named Prado global state variable changes.
- **[`TApplicationStateCacheDependency`](TApplicationStateCacheDependency.md)** — Invalidates unless the application is in `Performance` mode (useful for cache bypass in `Debug` mode).
- **[`TChainedCacheDependency`](TChainedCacheDependency.md)** — Composite dependency: invalidates if **any** child dependency reports changed (OR logic). Child list is a [`TCacheDependencyList`](TCacheDependencyList.md).
- **[`TCacheDependencyList`](TCacheDependencyList.md)** — Typed [`TList`](../Collections/TList.md) that enforces [`ICacheDependency`](ICacheDependency.md) on all items.

## Patterns & Gotchas

- **Template Method pattern** — [`TCache`](TCache.md) defines the public API flow; subclasses only implement the four backend-specific protected methods.
- **Serialization** — Values and dependencies are serialized together before storage. Ensure all objects stored in cache are serialisable.
- **`add()` vs `set()`** — `add()` is a conditional set (no-op if the key already exists); `set()` always overwrites.
- **Key prefix** — Two apps sharing the same Memcached/Redis instance are isolated by default via the key prefix. Override `KeyPrefix` if intentional sharing is needed.
- **`TDbCache` cleanup** — Expired entries are cleaned on a configurable interval (`FlushInterval`), not on every read. For aggressive cleanup, register the cron task explicitly.
