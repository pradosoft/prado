# Caching/SUMMARY.md

Cache backends and dependency system providing unified `ICache` interface over multiple storage backends.

## Classes

- **`ICache`** — Core cache contract; methods: `get($id)`, `set($id, $value, $expire, $dependency)`, `add($id, $value, $expire, $dependency)`, `delete($id)`, `flush()`.

- **`TCache`** — Abstract base implementing `ICache` and `ArrayAccess`; provides unified `get()`/`set()`/`add()`/`delete()` with dependency checking and key prefixing.

- **`ICacheDependency`** — Dependency contract; one method, `getHasChanged()`.

- **`TCacheDependency`** — Abstract base for all cache dependencies; extends `TComponent` and implements `ICacheDependency`; declares no members of its own.

- **`TAPCCache`** — APCu in-memory cache using `apcu_fetch()`, `apcu_store()`, `apcu_add()`, `apcu_delete()`.

- **`TMemCache`** — Memcached distributed cache using `\Memcached` PHP extension; supports multiple servers.

- **`TRedisCache`** — Redis distributed cache using `\Redis` PHP extension; properties: `Host`, `Port`, `Socket`, `Index`.

- **`TDbCache`** — PDO-backed persistent cache with auto-created table (default name `pradocache`, property `CacheTableName`).

- **`TEtcdCache`** — etcd distributed cache using HTTP v2 API via cURL.

- **`TPsrSimpleCache`**, **`TPsrCacheItemPool`** — PSR-16 and PSR-6 adapter modules over a Prado `ICache` (the application cache by default); `@since 4.3.3`; require `psr/cache` and `psr/simple-cache`.

- **`TPsrCache`** — `TCache` stored in a PSR-16 or PSR-6 cache (the reverse adapter); `@since 4.3.3`.

- **`TFileCacheDependency`** — Invalidates when a file's `mtime` changes.

- **`TDirectoryCacheDependency`** — Invalidates when any file in a directory changes; properties: `RecursiveCheck`, `RecursiveLevel`.

- **`TGlobalStateCacheDependency`** — Invalidates when a named Prado global state variable changes.

- **`TApplicationStateCacheDependency`** — Reports changed unless the application mode is `Performance`.

- **`TChainedCacheDependency`** — Composite dependency that invalidates if any child dependency reports changed.

- **`TCacheDependencyList`** — Typed `TList` enforcing `ICacheDependency` on all items.
