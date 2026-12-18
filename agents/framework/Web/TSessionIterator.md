# Web/TSessionIterator

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`TSessionIterator`**

## Class Info
**Location:** `framework/Web/TSessionIterator.php`
**Namespace:** `Prado\Web`

## Overview
TSessionIterator implements the `\Iterator` interface and is used by [THttpSession](./THttpSession.md) to enable iteration over session variables. It allows THttpSession to return a new iterator for traversing session data.

## Key Properties/Methods

- `rewind()` - Rewinds the internal array pointer to the first key that is still in the session
- `key()` - Returns the key of the current array element
- `current()` - Returns the current array element
- `next()` - Moves the internal pointer to the next key that is still in the session; keys removed from `$_SESSION` since the iterator was constructed are skipped, while a key whose value is `null` remains
- `valid()` - Returns whether there is an element at the current position

## Change Log
- 4.3.3 — Iteration skips removed keys by key existence, so a `null` session value is no longer skipped and a trailing removed key no longer yields a stale position.

## See Also

- [THttpSession](./THttpSession.md)
