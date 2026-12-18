# Exceptions/TNotSupportedException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TNotSupportedException`**

## Class Info
**Location:** `framework/Exceptions/TNotSupportedException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception caused by using an unsupported PRADO feature. Extends [TSystemException](./TSystemException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TNotSupportedException
└── [TSystemException](./TSystemException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Usage

```php
throw new TNotSupportedException('processhelper_no_forking');
```

## Typical Causes

- Missing PHP extension
- Feature disabled in configuration
- Platform/environment limitation

## See Also

- `[TSystemException](./TSystemException.md)` - System-level exceptions
