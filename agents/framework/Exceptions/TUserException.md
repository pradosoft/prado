# Exceptions/TUserException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TUserException`**

## Class Info
**Location:** `framework/Exceptions/TUserException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Base class for exceptions designed for display to end users. These are typically caused by user mistakes (invalid input, wrong permissions, etc.). Extends [TApplicationException](./TApplicationException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TUserException
└── [TApplicationException](./TApplicationException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Usage

```php
throw new TUserException('some_message_key');  // a key of messages.txt
```

## Design Principle

- Messages should be user-friendly and in the user's language
- [TErrorHandler](./TErrorHandler.md) does not treat it specially; `TSoapServer` returns the message of a `TUserException` (or `THttpException`) to the client outside Debug mode and hides the message of any other exception
- Not for system/programming errors

## See Also

- `[TApplicationException](./TApplicationException.md)` - Application-level exceptions
- [TErrorHandler](./TErrorHandler.md) - Error display
