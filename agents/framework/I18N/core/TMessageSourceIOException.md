# I18N/core/TMessageSourceIOException

### Directories
[framework](../../INDEX.md) / [I18N](../INDEX.md) / [core](./INDEX.md) / **`TMessageSourceIOException`**

## Class Info
**Location:** `framework/I18N/core/TMessageSourceIOException.php`
**Namespace:** `Prado\I18N\core`

## Overview
Exception class for failures to read or write message source data. It extends `TException` (not `TIOException`) and declares no members of its own; the error message is supplied by the thrower. No framework class throws it currently; it is available to custom [IMessageSource](./IMessageSource.md) implementations.

## Example

```php
try {
    // custom message source that cannot write its translation file
    throw new TMessageSourceIOException('Unable to write translation file.');
} catch (TMessageSourceIOException $e) {
    echo "Error: " . $e->getMessage();
}
```

## See Also

- [TException](../../Exceptions/TException.md) - Base exception
- [MessageSource](./MessageSource.md) - Message source base class
