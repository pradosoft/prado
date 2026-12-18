# IO/TResourceType

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TResourceType`**

## Class Info
**Location:** `framework/IO/TResourceType.php`
**Namespace:** `Prado\IO`
**Extends:** [`Prado\TEnumerable`](../TEnumerable.md)
**Since:** 4.3.3

## Overview
Enumerates the `get_resource_type()` names the IO layer tells apart, so code compares `get_resource_type($r) === TResourceType::Process` instead of a bare string. [`TResource`](./TResource.md) uses `Process` to flag a `proc_open()` handle.

| Constant | Value | Produced by |
|---|---|---|
| `Stream` | `'stream'` | `fopen()`, `popen()`, sockets |
| `Process` | `'process'` | `proc_open()` |
| `Curl` | `'curl'` | legacy cURL handles (objects since PHP 8) |
