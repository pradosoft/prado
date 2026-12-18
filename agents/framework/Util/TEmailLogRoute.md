# Util/TEmailLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TEmailLogRoute`**

## Class Info
**Location:** `framework/Util/TEmailLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TLogRoute`](./TLogRoute.md)
**Since:** 3.0

## Overview
`TEmailLogRoute` mails the entries of a batch as one plain-text message (entries from `formatLogMessage()`, one per line, wrapped at 70 characters) to each address in `Emails` with PHP's `mail()`. The sender is `SentFrom`, or the `sendmail_from` php.ini value when `SentFrom` is empty; `init()` throws `TConfigurationException` `emaillogroute_sentfrom_required` when both are empty. When `sendmail_path` is set, a `Return-Path` header is added. A failed `mail()` throws `TLogException` `emaillogroute_mail_failed`.

## Constants

| Constant | Value |
|----------|-------|
| `EMAIL_PATTERN` | Regex an address in the `Emails` string must match |
| `DEFAULT_SUBJECT` | `'Prado Application Log'` |

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `Emails` | `array` | `[]` | Recipients. A string is split on `,` and each item is trimmed and kept only if it matches `EMAIL_PATTERN`; an array is stored as is. |
| `Subject` | `?string` | `null` | The getter returns `DEFAULT_SUBJECT` while the value is null. |
| `SentFrom` | `string` | `''` | Sender address. |

## Configuration

Configured as a `<route>` element of a [`TLogRouter`](./TLogRouter.md), not as a standalone module.

```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TEmailLogRoute" Levels="Fatal" Emails="admin@example.com, ops@example.com" Subject="Application Error" SentFrom="app@example.com" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TEmailLogRoute', 'properties' => ['Levels' => 'Fatal', 'Emails' => 'admin@example.com', 'SentFrom' => 'app@example.com']],
            ],
        ],
    ],
];
```

## Patterns & Gotchas

- `init()` does not call `parent::init()`.
- Each flush sends one mail per recipient, so use narrow `Levels` and a large `ProcessInterval`; with the default 1000, a mail is sent when 1000 entries are buffered or at the end of the request.

## See Also

- [`TLogRoute`](./TLogRoute.md) — abstract base class, filters, and message formatting
- [`TLogRouter`](./TLogRouter.md) — module that manages the routes

## Change Log

- 4.3.3 — A route without a `Subject` sends `DEFAULT_SUBJECT`; the subject defaulted to the empty string (#1591).
