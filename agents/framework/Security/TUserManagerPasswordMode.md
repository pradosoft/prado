# Security/TUserManagerPasswordMode

### Directories
[framework](../INDEX.md) / [Security](./INDEX.md) / **`TUserManagerPasswordMode`**

## Class Info
**Location:** `framework/Security/TUserManagerPasswordMode.php`
**Namespace:** `Prado\Security`

## Overview
Enumerable type (extends `TEnumerable`) defining how passwords are stored for [TUserManager](./TUserManager.md).

## Constants

| Constant | Value | Description |
|----------|-------|-------------|
| `Clear` | `'Clear'` | Plain text password |
| `MD5` | `'MD5'` | MD5 hash of password |
| `SHA1` | `'SHA1'` | SHA1 hash of password |

The `TUserManager` default is `MD5`; the mode is set through `PasswordMode` and validated with `TPropertyValue::ensureEnum()`.

## See Also

- [TUserManager](./TUserManager.md) - Uses this enum for password mode
