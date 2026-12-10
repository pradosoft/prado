# IO/Socket/INDEX.md

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / **`Socket`**

## Purpose

Socket streams and servers over PHP's stream transports (TCP, UDP, UNIX, UDG, with TLS and ALPN), the dependency-free `select()` event loop, and the module and shell action that run a socket server from the application or the CLI.

## Classes

- **`TSocketStream`** — A connected or datagram socket `TStream`: `connect()`, `bind()`, `pair()`, `recvFrom()`/`sendTo()`, local and remote `TSocketAddress`, TLS negotiation. `connectAsync()` and `enableCryptoAsync()` return a `TFuture` and wait on `TAsync::getLoop()`.
- **`TSocketServer`** — A listening socket: `bind()`, `accept()`, the connection registry, and the static `select()` over `IResource` objects or raw resources that every loop wait goes through. `select()` returns `false` for a wait a signal interrupts and throws `TSocketException` (`socketserver_select_failed`) for a refused one, such as a descriptor at or above `FD_SETSIZE`. The ready streams map back to the given sets by key with `array_intersect_key()`, since `stream_select()` keeps the keys.
- **`TSocketAddress`** — A parsed socket address (host, port, path, family).
- **`TTlsVersion`** — The TLS versions `1.0` to `1.3` and `DEFAULT_MINIMUM` (`1.2`). `ensure()` normalizes `1.2`, `'TLSv1.2'` and `1.3`; `getStreamProtocol()` returns the `STREAM_CRYPTO_PROTO_*` value of the `min_proto_version` context option; `getClientCryptoMethod()` returns the client method bits of a minimum and every later version.
- **[`TSocketReactor`](./TSocketReactor.md)** — The `select()` event loop: an [`IEventLoop`](../Async/IEventLoop.md) and [`ITickableEventLoop`](../Async/ITickableEventLoop.md) with the `register()` source API for servers.
- **`TSocketServerModule`** — Runs a `TSocketServer` as a daemon on an `IEventLoop` (`EventLoop`, `EventLoopClass`, default `TRevoltEventLoop`); raises `onClientConnect`, `onClientData`, `onClientDisconnect`. `MaxConnections` (default 512) and `IdleTimeout` (default 60 s) bound the clients. Seams: `createServer()`, `configureServer()`, `createEventLoop()`, `serveLoop()`, `acceptClient()`, `dispatchClient()`, `armIdleTimer()`, `forgetConnection()`, `disconnectClient()`. `stop()` cancels the accept callback, closes the server, and stops the loop while serving. `serve()` installs `EventLoop` as the `TAsync` loop while serving and restores the prior one on exit.
- **`ISocketLoopServer`** — A `TSocketServer` that accepts, reads, caps, and times out its own connections. `serveLoop()` calls `setConnectionLimits()` and `attachLoop()`, registers no accept, read, or idle callback, and calls `detachLoop()` once when the loop stops; a limit changed while serving reaches `setConnectionLimits()` at once. The server works only through loop callbacks (`onReadable`, `onWritable`, `delay`, `repeat`) and never ticks the loop; a self-rescheduling `defer()` spins, so periodic work uses `repeat()`.
- `SERVER_TYPE` and `EVENT_LOOP_TYPE` narrow the classes a subclass accepts. `serve()` closes and refuses a server from `createServer()` that is not a `SERVER_TYPE`. `configureServer()` runs after `createServer()`; an exception from it closes the server. `init()` attaches the shell action only with an application.
- **`TSocketServerAction`** — The `socket/serve` shell action paired with the module.

## Notes

- `TSocketServerModule::serveLoop()` registers the listener with `onReadable()`, a `repeat(SERVE_PUMP_INTERVAL)` timer that delivers sync-mode signals and stops the loop once the server no longer listens, and runs the loop; the `finally` cancels every callback it registered.
- `serveLoop()` attaches `onClose` and `onClientClose` handlers to the server, so a socket closed during `serve()` by any code stops being watched at once; Revolt's `stream_select()` driver fails on a closed resource. A closed connection is forgotten by `forgetConnection()`, which frees its `MaxConnections` slot. A server closed without `stop()` cancels the accept callback and stops the loop. A detached server ends at the next pump.
- A handler that starts a fiber with `TAsync::run()` waits on `TAsync::getLoop()`. `serve()` makes that the served loop, so a fiber suspended on a `TSocketReactor` resumes. A `serveLoop()` override that runs a loop other than `EventLoop` sets `TAsync::setLoop()` to it, or its handlers' fibers never resume.
- A connection closed by an `onClientData` handler is also forgotten by `dispatchClient()`, for a `ServerClass` whose connections are not in the server's registry.
- A connection the loop refuses to watch (`TSocketException` from `onReadable()`, as at `FD_SETSIZE` on `TSocketReactor`) is logged as a warning and goes to `disconnectClient()` after `onClientConnect`; the server keeps accepting.

## Connection limits

| Property | Default | At the limit | 0 |
|---|---|---|---|
| `MaxConnections` | 512 | the listener's callback is disabled; new clients wait in the listen backlog. `updateListener()` sets the callback from the open count and the cap after each accept, each forgotten connection, and each `setMaxConnections()` while serving, so a raised or lifted cap applies at once and a lowered one pauses the listener at once. | unlimited |
| `IdleTimeout` | 60.0 s | the connection's `delay()` timer calls `disconnectClient()`: `onClientDisconnect`, then close. Each `onClientData` restarts the timer (`armIdleTimer()`). | no timer |

- `TSocketReactor` and Revolt's `StreamSelectDriver` wait with `stream_select()`, which handles descriptors below `FD_SETSIZE` (1,024). Past it the Revolt driver throws out of `run()` and `serve()` ends; the reactor refuses the stream, and its `onReadable()` throws `TSocketException`. A cap above about 1,000 needs `TRevoltEventLoop` with the ev, event, or uv extension, and a `ulimit -n` above the cap.
- A server whose connections stay quiet, such as one that only pushes data, sets `IdleTimeout` to 0.
- The setters read the value strictly (`readLimit()`): an int, a float, or a numeric string, finite and zero or more, and whole for `MaxConnections`. Anything else (`"abc"`, `"10M"`, `"0x200"`, `"NAN"`, `INF`, a bool) throws `TInvalidDataValueException` and leaves the limit unchanged; `TPropertyValue` casts would make it 0, the value that turns the limit off. Null or a blank string restores the `DEFAULT_*` constant.

## Non-blocking connect and TLS

| Method | Waits on the loop for | Resolves with |
|---|---|---|
| `TSocketStream::connectAsync(string $uri, ?float $timeout = null, mixed $context = null, ?TCancellationToken $token = null): TFuture` | writability after `STREAM_CLIENT_ASYNC_CONNECT`; success when the socket has a peer | the connected socket (`static`), after `onConnect` |
| `enableCryptoAsync(bool $enable = true, ?int $method = null, ?float $timeout = null, ?TCancellationToken $token = null): TFuture` | readability while `stream_socket_enable_crypto()` returns 0 | `true` |

- Both leave the socket non-blocking; wrap it in a `TAsyncStream` for reads and writes.
- `$timeout` bounds the whole operation (null → `default_socket_timeout`). A timeout rejects with a `TSocketException` (`socketstream_connect_timeout`, `socketstream_crypto_timeout`) and closes the socket.
- A cancelled `$token` rejects with its `TCancelledException` and closes the socket. A token cancelled before the call rejects at once: no socket opens, and an existing socket is untouched.
- A refused connect rejects with a `TSocketException`: `socketstream_connect_failed` with the errno from `SO_ERROR` when ext-sockets is loaded, otherwise `socketstream_connect_no_peer`. A failed handshake rejects with `socketstream_crypto_failed` carrying the PHP/OpenSSL message, and closes the socket.
- `connectAsync()` throws `TInvalidDataValueException` (`socketstream_async_tls_scheme`) for `ssl://` and `tls://` URIs: PHP cannot finish the handshake after an asynchronous connect. Connect over `tcp://` with the `ssl` options (`peer_name`, `verify_peer`, `cafile`, `alpn_protocols`) in `$context`; `enableCryptoAsync()` applies them.
- A null `$method` with `$enable` true uses the context's `crypto_method`, or `TTlsVersion::getClientCryptoMethod()` when none is set: TLS 1.2 and 1.3 as a client. A client that must reach an older server passes a method or sets `crypto_method`. A server-side handshake passes `STREAM_CRYPTO_METHOD_TLS_SERVER`.
- The `min_proto_version` option of the `ssl` context, a `TTlsVersion::getStreamProtocol()` value, sets the floor of a handshake for the socket and the `https` wrapper. PHP streams have no client option for key exchange groups; OpenSSL 3.5 and later offers the post-quantum hybrid group `X25519MLKEM768` in a TLS 1.3 handshake by default.
- PHP does not report whether OpenSSL waits to read or to write, so the handshake retries on readability only; handshake messages fit the socket send buffer.
- Host-name resolution inside `stream_socket_client()` blocks the process; PHP has no asynchronous resolver. Pass an IP address, resolved by a non-blocking resolver such as `amphp/dns`, and set `peer_name` to the host name for certificate verification and SNI.
