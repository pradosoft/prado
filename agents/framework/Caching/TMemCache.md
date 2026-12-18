# Caching/TMemCache

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TMemCache`**

## Class Info
**Location:** `framework/Caching/TMemCache.php`
**Namespace:** `Prado\Caching`
**Extends:** [`TCache`](./TCache.md)

## Overview
[TMemCache](./TMemCache.md) provides distributed caching using the memcached server. Supports multiple servers with weighted distribution.

## Configuration

```xml
<modules>
    <!-- Single server -->
    <module id="cache" class="Prado\Caching\TMemCache" 
            Host="localhost" Port="11211" />

    <!-- Multiple servers -->
    <module id="cache" class="Prado\Caching\TMemCache">
        <server Host="192.168.1.100" Port="11211" Weight="1" />
        <server Host="192.168.1.101" Port="11211" Weight="2" />
    </module>
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'cache' => [
            'class' => 'Prado\Caching\TMemCache',
            'properties' => ['Host' => 'localhost', 'Port' => '11211'],
        ],
    ],
];
```

## Properties

- `Host` - Server hostname (default: `localhost`); must be set before `init()`
- `Port` - Server port (default: `11211`); must be set before `init()`
- `PersistentID` - Memcached persistent connection ID; all instances sharing the same ID share one connection pool
- `Options` - Memcached options array (see [Memcached constants](https://www.php.net/manual/en/memcached.constants.php)); **must be set after `init()`** — throws `TInvalidOperationException` if called before initialization

## Expiration (@since 4.3.3)

The `$expire` argument is a number of seconds, as for every [`ICache`](./ICache.md); `0` never expires. Memcached reads a time over 30 days as a Unix timestamp, so `toMemcachedExpire()` (protected) passes a longer time as the timestamp it ends at (`time() + $expire`). `MAX_RELATIVE_EXPIRE` (2592000) is the 30-day limit. A value that is already a Unix timestamp in the future is passed as is. `setValue()` and `addValue()` apply it.

## Persistent Connections

When `PersistentID` is set, the `Memcached` instance persists between requests. If the persistent instance already has servers in its list, `init()` skips re-adding them (logged via trace).

## Requirements

- PHP `memcached` extension (not the older `memcache`)
- `UseMemcached` property is deprecated since Prado 4.1 — only `memcached` is supported; setting it to `false` throws `TInvalidOperationException`

## See Also

- [TCache](./TCache.md) for full caching documentation

## Change Log

- 4.3.3 — An expiration time over 30 days is converted to a timestamp; Memcached read it as a 1970 timestamp and the value expired at once (#1578).
