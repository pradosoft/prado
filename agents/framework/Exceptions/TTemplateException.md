# Exceptions/TTemplateException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TTemplateException`**

## Class Info
**Location:** `framework/Exceptions/TTemplateException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception caused by invalid template syntax. Extends [TConfigurationException](./TConfigurationException.md). `@since 3.1`. The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception. `TTemplate` raises it with `template_format_invalid` and then calls the setters below.

## Hierarchy

```
TTemplateException
└── [TConfigurationException](./TConfigurationException.md)
    └── [TSystemException](./TSystemException.md)
        └── [TException](./TException.md)
            └── Exception
```

## Key Features

- Stores template source or file
- Tracks line number of error
- Used for .page and .tpl templates

## Properties

### TemplateSource / TemplateFile

```php
public function getTemplateSource()
public function setTemplateSource($value)
```

The inline template source code (default `''`), set when the template has no file.

```php
public function getTemplateFile()
public function setTemplateFile($value)
```

The template file path (default `''`).

### LineNumber

```php
public function getLineNumber()
public function setLineNumber($value)
```

The line number where the error occurred (default `0`; `setLineNumber()` converts the value to an integer).

## Usage

```php
$ex = new TTemplateException('template_format_invalid', 'unexpected closing tag');
$ex->setTemplateFile('/path/to/template.page');
$ex->setLineNumber(42);
throw $ex;
```

## See Also

- `[TConfigurationException](./TConfigurationException.md)` - Parent exception
- `TTemplate` - Template class
