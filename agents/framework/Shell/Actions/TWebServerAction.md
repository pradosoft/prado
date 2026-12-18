# Shell/Actions/TWebServerAction

### Directories
[framework](../../INDEX.md) / [Shell](../INDEX.md) / [Actions](./INDEX.md) / **`TWebServerAction`**

## Class Info
**Location:** `framework/Shell/Actions/TWebServerAction.php`
**Namespace:** `Prado\Shell\Actions`

## Overview
Starts PHP's built-in development web server to serve the PRADO application.

## Usage

```bash
# Start on default 127.0.0.1:8080
php prado-cli.php http/serve

# Specify address
php prado-cli.php http/serve --address=localhost:8777

# Listen on all interfaces
php prado-cli.php http/serve --all

# IPv6
php prado-cli.php http/serve --ipv6

# Multiple workers
php prado-cli.php http/serve --workers=4
```

## Options

| Option | Alias | Default | Description |
|--------|-------|---------|-------------|
| `--address` | `-a` | `127.0.0.1` | Network address |
| `--port` | `-p` | `8080` | Port number |
| `--ipv6` | `-6` | `false` | Use IPv6 |
| `--all` | `-i` | `false` | Listen on all addresses |
| `--workers` | `-w` | `1` | Number of workers |

## Action Definition

| Property | Value |
|----------|-------|
| `action` | `'http'` |
| `methods` | `['serve']` |

## Address Handling

`--address` accepts a host with an optional port (`localhost:8777`). A numeric port after the last colon sets `Port`. A bracketed IPv6 address takes a port after the bracket (`[::1]:8777`); a bare IPv6 address (`::1`, more than one colon) has no port and is stored bracketed (`[::1]`). `--ipv6` and `--all` apply only when no address is given.

## Notes

- An optional first argument after `http/serve` is a router script (resolved with `realpath`; missing file is an error). The document root is the directory of `$_SERVER['SCRIPT_FILENAME']`.
- An address already in use writes `http://<address>:<port> is taken by another process.`
- Quiet mode 2 and above redirects the server's output to `/dev/null` (`NUL` on Windows); 3 also suppresses these errors.

- Only available in Debug mode or when `Prado:PhpWebServer` parameter is `true`
- Uses PHP's built-in web server via `proc_open()`
- Supports router scripts

## See Also

- [TShellAction](../TShellAction.md) - Base class
- PHP Manual: Built-in web server

## Change Log

- 4.3.3 — A bare IPv6 address is bracketed and not split at its last colon; the "address taken" error names the port; null-device handles are no longer closed twice.
