# Web/Behaviors/TRequestConnectionUpgrade

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Behaviors](./INDEX.md) / **`TRequestConnectionUpgrade`**

## Class Info
**Location:** `framework/Web/Behaviors/TRequestConnectionUpgrade.php`
**Namespace:** `Prado\Web\Behaviors`

## Overview
A behavior for `THttpRequest` that injects HTTP "Connection: Upgrade" and "Upgrade" headers into URL parameters. This enables service selection (e.g., WebSocket) via HTTP upgrade headers without requiring explicit URL parameters. Attaches to the `onResolveRequest` event via the `events()` method.

## Key Properties/Methods

- **`events()`** - Returns `['onResolveRequest' => 'processHeaders']` to attach the handler
- **`processHeaders($request, $param)`** - Applies when the `Connection` header lists `upgrade`. Splits the `Upgrade` header on commas, skips empty entries, and merges each protocol into the URL parameters as a key (existing parameters win), so a service can claim `websocket`. Logs a NOTICE, with the client address from `THttpRequest::getUserHostAddress()`, if "Connection: Upgrade" exists without an "Upgrade" header. It does not send a response; the selected service performs the handshake (HTTP 101).

Attach with `<behavior name="httpUpgrader" Class="Prado\Web\Behaviors\TRequestConnectionUpgrade" AttachToClass="Prado\Web\THttpRequest" />` (@since 4.3.0).

## Change Log
- 4.3.3 — Empty entries of the `Upgrade` header are skipped, and the client address comes from the request rather than `$_SERVER['REMOTE_ADDR']`.

## See Also

- `Prado\Web\THttpRequest` - The HTTP request class this behavior attaches to
- `Prado\Util\TBehavior` - Base behavior class
