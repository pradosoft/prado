# IO/HttpClient/TCurlTransfer

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`TCurlTransfer`**

## Class Info
**Location:** `framework/IO/HttpClient/TCurlTransfer.php`
**Namespace:** `Prado\IO\HttpClient`
**Since:** 4.3.3

## Overview
State object of one cURL transfer of a [`TCurlHttpHandler`](./TCurlHttpHandler.md) (and PRADO 4.4's multi-cURL handler). The cURL callbacks write to it while the transfer runs; the handler reads it to build the response or the failure. Not a component.

`new TCurlTransfer(RequestInterface $request, array $options, StreamInterface $sink)`

| Accessor | Notes |
|---|---|
| `getRequest()`, `getOptions()` (resolved), `getSink()` | Constructor values. |
| `getHandle()`/`setHandle(\CurlHandle)` | The easy handle. |
| `getHeaderLines()`, `addHeaderLine()`, `clearHeaderLines()` | Lines of the current header block; cleared at each new status line. |
| `getDecoder()`, `getContentEncoding()`, `setDecoder($decoder, $encoding = '')` | `inflate_init()` context of the body, or null; encoding is '' without a decoder. |
| `getError()`/`setError(\Throwable)` | The first callback exception; a later one does not replace it. |
