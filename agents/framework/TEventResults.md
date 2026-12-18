# TEventResults

### Directories
[framework](./INDEX.md) / **`TEventResults`**

## Class Info
**Location:** `framework/TEventResults.php`
**Namespace:** `Prado`
**Extends:** [`TEnumerable`](./TEnumerable.md)

## Overview
`TEventResults` is an enumeration of bit flags for the `$responsetype` argument of `TComponent::raiseEvent()`. They control how the handlers' return values are collected, whether each response feeds the next handler, and the handler order. `raiseEvent()` defaults to `EVENT_RESULT_FILTER`. Flags can be combined with `|`.

## Constants

| Constant | Value | Description |
|----------|-------|-------------|
| `EVENT_RESULT_FEED_FORWARD` | `1` | A non-null response replaces the `$param` passed to the next handler (feed-forward chain). |
| `EVENT_RESULT_FILTER` | `2` | The collected responses are passed through `array_filter()` before they are returned, dropping empty (null, false, 0, `''`, `[]`) responses. |
| `EVENT_RESULT_ALL` | `4` | Each collected response is `['sender' => ..., 'param' => ..., 'response' => ...]`, so a handler's null response is kept. |
| `EVENT_REVERSE` | `8` | Calls handlers in reverse order. |

Examples: `THttpRequest::resolveRequest()` raises `onResolveRequest` with `EVENT_REVERSE`; `TClientScriptManager` raises `fxLoadPradoJavascript` with `EVENT_RESULT_FEED_FORWARD`.

## See Also

- [`TComponent`](./TComponent.md) — `raiseEvent()` uses these flags
- [`TEnumerable`](./TEnumerable.md) — base class
