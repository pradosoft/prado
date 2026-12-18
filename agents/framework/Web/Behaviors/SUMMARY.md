# Web/Behaviors/SUMMARY.md

Behaviors that modify or extend objects in the `framework/Web/` layer.

## Classes

- **`TRequestConnectionUpgrade`** — Handles HTTP `Connection: Upgrade` requests (e.g., WebSocket handshake); copies the `Upgrade` header protocols into the request's URL parameters on `onResolveRequest` so a service can select on them; attach to `THttpRequest`.
