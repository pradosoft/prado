# Web/Behaviors/INDEX.md

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / **`Behaviors`**

## Purpose

Behaviors that modify or extend objects in the `framework/Web/` layer.

## Classes

- **[TRequestConnectionUpgrade](TRequestConnectionUpgrade.md)** — Handles HTTP `Connection: Upgrade` requests (e.g., WebSocket handshake). Copies the `Upgrade` header protocols (e.g. `websocket`) into the request's URL parameters on `onResolveRequest`, so a service such as a WebSocket service is selected without URL parameters. Attach to `THttpRequest` with `AttachToClass`.
