# Exceptions/TCancelledException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TCancelledException`**

## Class Info
**Location:** `framework/Exceptions/TCancelledException.php`
**Namespace:** `Prado\Exceptions`
**Extends:** [`TSystemException`](TSystemException.md)
**Since:** 4.3.3

## Overview
Thrown from a wait that a [`TCancellationToken`](../IO/Async/TCancellationToken.md) cancels, such as an HTTP client transfer with a cancelled `THttpClientOption::TOKEN`. `getPrevious()` carries the reason given to `cancel()` when one is. PRADO 4.4 also throws it from `TFuture::await()` and `TAsync::timeout()`.

| Code | Meaning |
|---|---|
| `async_cancelled` | `cancel()` with no reason or a non-cancellation reason (as previous). |
