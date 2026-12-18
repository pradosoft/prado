# Exceptions/TConfigurationException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TConfigurationException`**

## Class Info
**Location:** `framework/Exceptions/TConfigurationException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception caused by invalid configurations, such as errors in application configuration files or control template files. Extends [TSystemException](./TSystemException.md); [TTemplateException](./TTemplateException.md) is a subclass. The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TConfigurationException
└── [TSystemException](./TSystemException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Usage

```php
throw new TConfigurationException('psrcache_backing_cache_required');
```

## Typical Causes

- Invalid application.xml structure
- Missing required module properties
- Invalid template syntax

## See Also

- `[TException](./TException.md)` - Base exception class
- `[TSystemException](./TSystemException.md)` - System-level exceptions
