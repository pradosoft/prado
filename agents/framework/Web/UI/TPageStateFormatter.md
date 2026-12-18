# Web/UI/TPageStateFormatter

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TPageStateFormatter`**

## Class Info
**Location:** `framework/Web/UI/TPageStateFormatter.php`
**Namespace:** `Prado\Web\UI`

## Overview
TPageStateFormatter is a utility class that serializes and unserializes page state for persistent storage. It handles optional HMAC validation, encryption, and compression based on TPage settings. State data is serialized, optionally HMAC-signed with hashData, optionally encrypted and compressed, then base64-encoded for transmission.

State without HMAC validation is client controlled, so it is restored with `unserialize()` and `allowed_classes` false: objects in it are not instantiated. igbinary has no class filter, so igbinary applies only to validated state (see `getUseIGBinary()`). A page that disables validation either keeps objects out of its state or uses a server-side persister such as [TSessionPageStatePersister](./TSessionPageStatePersister.md).

The state is decompressed before its HMAC is checked, so a client controls what is decompressed. The page's [`MaxStateSize`](./TPage.md) (4 MiB by default; 0 for no limit) caps it: decompression stops once the state passes the size and the state is rejected as corrupted; an uncompressed state longer than the size is rejected the same way.

## Key Properties/Methods

```php
public static function serialize($page, $data)
public static function unserialize($page, ?string $data)
protected static function decompress($page, string $str): false|string // @since 4.3.3
protected static function getUseIGBinary($page): bool // @since 4.3.3
```

- `serialize($page, $data)` - Serializes state data, applies HMAC signing when validation is enabled, then optional compression (zlib) and encryption, then base64. igbinary is used only when the state is validated.
- `unserialize($page, $data)` - Unserializes state data, returning null when the data is missing, empty, or corrupted (a missing or empty state, a state that fails to decrypt or decompress, and a state over `MaxStateSize` are all corrupted). Non-validated state is restored with `unserialize($str, ['allowed_classes' => false])`; validated state is restored with HMAC verification and, when igbinary is enabled and loaded, `igbinary_unserialize()`.
- `decompress($page, $str)` - Decompresses the state when the page compresses it, within `MaxStateSize`; returns `false` for a state that cannot be decoded or is too large.
- `getUseIGBinary($page)` - Whether the state is serialized with igbinary. Only validated state uses igbinary, since `igbinary_unserialize()` cannot exclude classes from client-controlled state.

## Integrity

The inner `hashData()` HMAC covers the serialized state; it is what makes tampered state come back null. The encryption layer (`aes-256-cbc` by default, with `UseEncryptionHmac` off) adds no integrity of its own, so some ciphertext changes leave the state intact:

- When the compressed state is a multiple of 16 bytes, PKCS7 appends a block of padding only.
- Changing the final cipher block garbles only that padding block. About 1 time in 256, the garbage ends in `0x01`, which is valid padding, so `decrypt()` succeeds.
- The decrypted state is the real compressed bytes followed by 15 garbage bytes. `gzuncompress()` stops at the end of the zlib stream and ignores the rest.
- The result is the original state, and the inner HMAC passes.

No state content changes, so this is not a forgery. A test that tampers with encrypted state must change a byte inside the state's cipher blocks, such as the middle byte. A change to the last byte is not rejected every time, because whether the state fills whole blocks depends on the `ValidationKey`, through the HMAC's compressibility.

## See Also

- [TPage](./TPage.md)
- [TCachePageStatePersister](./TCachePageStatePersister.md)
- [TSessionPageStatePersister](./TSessionPageStatePersister.md)
- [TSecurityManager](../../Security/TSecurityManager.md)

## Change Log

- 4.3.3 — Page state is restored without objects when HMAC validation is off, and igbinary serializes only validated state.
- 4.3.3 — Decompression stops at `TPage::MaxStateSize` before the HMAC check (#1701).
- 4.3.3 — `unserialize()` returns null for a missing or empty state without a PHP deprecation, and for a state that fails to decrypt.
