# Caching/TCache

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TCache`**

## Class Info
**Location:** `framework/Caching/TCache.php`
**Namespace:** `Prado\Caching`
**Extends:** [`TModule`](../TModule.md)
**Implements:** [`ICache`](./ICache.md), `ArrayAccess`

## Overview
Abstract base [TCache](./TCache.md) defines a unified key-value cache API over multiple storage backends. Implements [ICache](./ICache.md) and `ArrayAccess`. Registered as a module in `application.xml`; accessed via `Prado::getApplication()->getCache()`.

## ICache Interface

```php
interface ICache {
    public function get($id);
    public function set($id, $value, $expire = 0, $dependency = null);
    public function add($id, $value, $expire = 0, $dependency = null);
    public function delete($id);
    public function flush();
}
```

- `$expire` — seconds; `0` = never expires
- `$dependency` — [ICacheDependency](./ICacheDependency.md) object; value is invalidated when dependency changes
- `get()` returns `false` for a missing, expired, or dependency-changed value
- `add()` — stores only when the key is absent; returns `false` if present

## TCache Base Class

**Template Method Pattern** — subclasses implement four abstract protected methods:
```php
abstract protected function getValue($key);               // false when absent
abstract protected function setValue($key, $value, $expire);
abstract protected function addValue($key, $value, $expire);
abstract protected function deleteValue($key);
```
Subclasses also implement `flush()` themselves. `get()`, `set()` and `add()` store `[$value, $dependency]` (serialized by the backend) under `generateUniqueKey($id)` = `md5($KeyPrefix . $id)`, and `get()` checks the dependency's `getHasChanged()` before it returns the value.

**Key properties:**
- `KeyPrefix` — prefixed to every key before hashing to isolate apps sharing a backend. Defaults to the application's `UniqueID`.
- `PrimaryCache` — default `false`. When `true`, `init()` registers the module as [TApplication](../TApplication.md)'s primary cache (used by the framework for parsed templates, themes, and so on); a second primary cache throws `TConfigurationException` (`cache_primary_duplicated`).

**Empty values:** `set()` with an empty value (`empty($value)`: `null`, `false`, `0`, `''`, `[]`) and `$expire === 0` deletes the key instead of storing it, and `add()` of such a value returns `false`. `NAN` is not empty. `isEmptyValue()` (protected, @since 4.3.3) makes the test without PHP 8.5's bool-coercion warning for `NAN`.

## Storage Backends

| Class | Backing store | Notes |
|---|---|---|
| [TAPCCache](./TAPCCache.md) | APCu | Single-server shared memory; lost on PHP-FPM restart |
| [TMemCache](./TMemCache.md) | Memcached | `PersistentID`, multiple `<server>` elements; expiry over 30 days is converted to a timestamp |
| [TRedisCache](./TRedisCache.md) | Redis | `Host`, `Port`, `Socket`, `Index`; PHP serializer |
| [TDbCache](./TDbCache.md) | PDO table | `ConnectionID`/`ConnectionString`, `CacheTableName`, `AutoCreateCacheTable`, `FlushInterval`; cron task via `fxGetCronTaskInfos()` |
| [TEtcdCache](./TEtcdCache.md) | etcd v2 over cURL | `Host`, `Port`, `Dir` |
| [TPsrCache](./TPsrCache.md) | A PSR-16 or PSR-6 cache | The reverse adapter (@since 4.3.3) |

[TPsrSimpleCache](./TPsrSimpleCache.md) and [TPsrCacheItemPool](./TPsrCacheItemPool.md) expose any `ICache` to PSR-16 and PSR-6 consumers (@since 4.3.3).

## Cache Dependencies

| Class | Invalidates when... |
|-------|---------------------|
| [TFileCacheDependency](./TFileCacheDependency.md) | File mtime changes |
| [TDirectoryCacheDependency](./TDirectoryCacheDependency.md) | Any file in directory changes; `RecursiveCheck`, `RecursiveLevel` properties |
| [TGlobalStateCacheDependency](./TGlobalStateCacheDependency.md) | Named Prado global state changes |
| [TApplicationStateCacheDependency](./TApplicationStateCacheDependency.md) | App is NOT in `Performance` mode |
| [TChainedCacheDependency](./TChainedCacheDependency.md) | **Any** child dependency reports changed (OR logic) |
| [TCacheDependencyList](./TCacheDependencyList.md) | Typed [TList](../Collections/TList.md) of [ICacheDependency](./ICacheDependency.md) objects |

## Configuration (application.xml)

```xml
<modules>
    <!-- Primary cache using Redis: -->
    <module id="cache" class="Prado\Caching\TRedisCache" Host="localhost" Port="6379" PrimaryCache="true"/>

    <!-- Database cache: -->
    <module id="dbcache" class="Prado\Caching\TDbCache" ConnectionID="db" AutoCreateCacheTable="true"/>
</modules>
```

## ArrayAccess Usage

```php
$cache = $app->getCache();
$cache['mykey'] = $value;          // set with no TTL
$value = $cache['mykey'];          // get
unset($cache['mykey']);            // delete
isset($cache['mykey']);            // check existence
```

## Patterns & Gotchas

- **Only one primary cache** — `PrimaryCache=true` on two modules throws `TConfigurationException`. The default is `false`; set it explicitly (`<module id="cache" ... PrimaryCache="true"/>`) for the framework to use the cache.
- **`add()` vs `set()`** — `add()` is a conditional insert; `set()` always overwrites.
- **Dependency serialization** — dependency objects are serialized alongside the cached value. Keep them small and serializable.
- **`TDbCache` cleanup** — expired entries are NOT purged on every read; cleanup runs on configurable `FlushInterval` or via cron task.
- **Key prefix** — two Prado apps sharing the same Redis/Memcached are isolated by default (the prefix is the application `UniqueID`). Override `KeyPrefix` for intentional sharing.
- **Falsy values** — storing `0`, `''`, `false`, `null` or `[]` with `$expire = 0` removes the key; pass a positive `$expire` to cache such a value.

## Change Log

- 4.3.3 — `set()` and `add()` test `NAN` without bool coercion, which PHP 8.5 warns on (#1578).
