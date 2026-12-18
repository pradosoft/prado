# Data/ActiveRecord/Exceptions/TActiveRecordException

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / [Exceptions](./INDEX.md) / **`TActiveRecordException`**

## Class Info
**Location:** `framework/Data/ActiveRecord/Exceptions/TActiveRecordException.php`
**Namespace:** `Prado\Data\ActiveRecord\Exceptions`

## Overview
`Prado\Data\ActiveRecord\Exceptions\TActiveRecordException`

Base exception class for Active Records.

Inherits from `Prado\Exceptions\TDbException`.

## Description

`TActiveRecordException` is the base exception class for all Active Record errors. It extends the framework's standard exception hierarchy via `TDbException`. Accepts a message key (followed by optional message parameters) as `TDbException` does, but the key is looked up in the Active Record catalog `framework/Data/ActiveRecord/Exceptions/messages.txt`, not in `framework/Exceptions/messages/messages.txt`.

The protected `getErrorMessageFile()` override resolves the catalog from `Prado::getPreferredLanguage()`: it uses `messages-<lang>.txt` in the `Exceptions` directory when that file exists, and falls back to `messages.txt` otherwise. New Active Record error codes are added to that catalog.

## See Also

- [TActiveRecordConfigurationException](./TActiveRecordConfigurationException.md)
- `Prado\Exceptions\TDbException`
- `Prado\Prado::getPreferredLanguage()`

## Category

ActiveRecord Exceptions
