# IO/Async/TCancellationToken

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Async](./INDEX.md) / **`TCancellationToken`**

## Class Info
**Location:** `framework/IO/Async/TCancellationToken.php`
**Namespace:** `Prado\IO\Async`
**Extends:** [`Prado\TComponent`](../../TComponent.md)
**Since:** 4.3.3

## Overview
Cooperative cancellation. A token is cancelled once: by the holder (`cancel()`) or by a parent token it was constructed with. Waiting code calls `throwIfCancelled()` at checkpoints or subscribes; the [HTTP client](../HttpClient/INDEX.md) handlers check the `THttpClientOption::TOKEN` token as a transfer progresses, so a `progress` callback can cancel a transfer.

```php
$token = new TCancellationToken();
$child = new TCancellationToken(null, $token); // cancels when $token does
$token->cancel();                              // $child->isCancelled() is now true
```

PRADO 4.3 has no event loop, so a token cannot time out: a non-null `$timeout` throws `TNotSupportedException('async_timeout_unsupported')` and `getTimeout()` returns null. PRADO 4.4 adds the timeout and `TFuture::await($token)`.

## Methods

| Method | Description |
|---|---|
| `__construct(?float $timeout = null, TCancellationToken ...$parents)` | The timeout must be null on 4.3 (`TNotSupportedException`, `async_timeout_unsupported`); each parent is linked. A cancelled parent cancels this token at once. |
| `getTimeout(): ?float` | Null on 4.3. |
| `isCancelled(): bool` / `getReason(): ?TCancelledException` / `throwIfCancelled(): void` | State. The reason is a [`TCancelledException`](../../Exceptions/TCancelledException.md) (`async_cancelled`); `throwIfCancelled()` throws it, and is a no-op while live. |
| `cancel(?\Throwable $reason = null): void` | Idempotent. A `TCancelledException` is the reason as is; another exception becomes the previous of `TCancelledException('async_cancelled')`; null gives the plain reason. Unsubscribes from the parents, raises `onCancel`, then calls the subscribers. |
| `onCancel(mixed $param)` | Event, raised once with the reason. |
| `subscribe(callable $cb): string` / `unsubscribe(string $id)` | `$cb(TCancelledException $reason)`; a cancelled token calls it at once and registers nothing. An unknown id is ignored. |

## Internals
- `linkTo()` is the protected hook that subscribes this token to a parent.
- The parent subscription holds a `WeakReference` to the token, so a dropped token is collected; `__destruct` unsubscribes from the parents.
