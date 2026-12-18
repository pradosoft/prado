# Caching/TEtcdCache

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TEtcdCache`**

## Class Info
**Location:** `framework/Caching/TEtcdCache.php`
**Namespace:** `Prado\Caching`
**Extends:** [`TCache`](./TCache.md)
**Since:** 4.0

## Overview
[TEtcdCache](./TEtcdCache.md) provides caching using the etcd distributed key-value store via HTTP API v2.

## Configuration

```xml
<modules>
    <module id="cache" class="Prado\Caching\TEtcdCache" 
            Host="localhost" Port="2379" Dir="pradocache" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'cache' => [
            'class' => 'Prado\Caching\TEtcdCache',
            'properties' => ['Host' => 'localhost', 'Port' => '2379', 'Dir' => 'pradocache'],
        ],
    ],
];
```

## Properties

- `Host` - etcd server host (default: `localhost`)
- `Port` - etcd server port (default: `2379`)
- `Dir` - Key prefix directory (default: `pradocache`)

## Requirements

- PHP cURL extension (`init()` throws `TConfigurationException` `curl_extension_required` without it)
- etcd v2 server running

## See Also

- [TCache](./TCache.md) for full caching documentation