# IO/Async/INDEX.md

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / **`Async`**

## Purpose

On PRADO 4.3.3, `Prado\IO\Async` holds only [`TCancellationToken`](TCancellationToken.md), the cooperative cancellation that the [HTTP client](../HttpClient/INDEX.md) handlers check through `THttpClientOption::TOKEN`. **Since 4.3.3.**

PRADO 4.4 adds the fiber-based layer around it: `TAsync`, `TFuture`, `TDeferred`, the Revolt event loop, and token timeouts.

## Classes

- **[`TCancellationToken`](TCancellationToken.md)** — Cancelled once, by `cancel()` or by a linked parent token; the reason is a [`TCancelledException`](../../Exceptions/TCancelledException.md). `throwIfCancelled()`, `subscribe()`, `onCancel`. No timeout on 4.3.
