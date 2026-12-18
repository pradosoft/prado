# IStatePersister

### Directories
[framework](./INDEX.md) / **`IStatePersister`**

## Class Info
**Location:** `framework/IStatePersister.php`
**Namespace:** `Prado`
**Type:** interface
**Since:** 3.0

## Overview
Contract for classes that persist state between requests. The only framework implementation is [`TApplicationStatePersister`](TApplicationStatePersister.md) (application global state). Page state persisters implement the separate [`IPageStatePersister`](Web/UI/IPageStatePersister.md) contract in `Web/UI`.

## Methods

| Method | Description |
|---|---|
| `load()` | Loads and returns the state from persistent storage (`mixed`; `null` when none). |
| `save($state)` | Saves the state into persistent storage. |

## Notes

- `TApplication::getApplicationStatePersister()` / `setApplicationStatePersister(IStatePersister $persister)` hold the application's persister; the default is created by `newApplicationStatePersister()`.
