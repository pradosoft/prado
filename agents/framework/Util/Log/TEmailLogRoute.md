# Util/Log/TEmailLogRoute

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Log](./INDEX.md) / **`TEmailLogRoute`**

## Class Info
**Location:** `framework/Util/Log/TEmailLogRoute.php`
**Namespace:** `Prado\Util\Log`
**Extends:** [`TLogRoute`](./TLogRoute.md)

## Overview
`TEmailLogRoute` sends accumulated log messages as a single plain-text email to one or more recipients using PHP's `mail()` function. It validates email addresses on assignment and requires a sender address either via the `SentFrom` property or the `sendmail_from` PHP INI setting. A behavior sends the mail in place of `mail()` through two dynamic events (4.4.0); the `pradosoft/prado-email` package provides one.

## Constants

| Constant | Value |
|----------|-------|
| `DEFAULT_SUBJECT` | `'Prado Application Log'` |

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `Emails` | `array` | `[]` | Destination addresses; accepts a comma-separated string or array. An address that does not match `EMAIL_PATTERN` is dropped. |
| `Subject` | `?string` | `DEFAULT_SUBJECT` | Email subject line; null restores `DEFAULT_SUBJECT`. |
| `SentFrom` | `string` | `''` | Sender address; falls back to `sendmail_from` INI setting if empty. |
| `EmailModuleID` | `string` | `''` | ID of a [`TEmailModule`](../../Email/INDEX.md) that sends the messages through its transport; empty sends with `mail()`. With it, an empty `SentFrom` is filled by the module's `From`. |

## Delivery

`processLogs()` builds the message text. With an `EmailModuleID` the module sends it. Otherwise it raises `dySendLogMessage(false, $message)`, and when no behavior returns true it sends one mail per address through the protected `sendMail()`, which calls `mail()`; a test subclass overrides it. A refused mail throws `TLogException` (`emaillogroute_mail_failed`).

## Dynamic Events

| Event | Raised in | Behavior returns | Result |
|-------|-----------|------------------|--------|
| `dySendLogMessage(bool $sent, string $message)` | `processLogs()` | true | The behavior sent the message; the route sends nothing. |
| | | false, or no behavior | The route sends with `mail()` through `sendMail()`. |
| `dyRequireSentFrom(bool $required)` | `init()` | false | An empty `SentFrom` and `sendmail_from` is accepted. |
| | | true, or no behavior | An empty sender throws `TConfigurationException` (`emaillogroute_sentfrom_required`). |

A behavior that fails to send throws `TLogException('emaillogroute_mail_failed', $address)`. A class behavior attaches at construction, before `init()`, so `dyRequireSentFrom` reaches it.

## Configuration

Configured as a `<route>` sub-element inside a `TLogRouter` module, not as a standalone module.

**application.xml:**
```xml
<modules>
  <module id="log" class="Prado\Util\Log\TLogRouter">
    <route class="Prado\Util\Log\TEmailLogRoute" Emails="admin@example.com" Subject="Application Error" SentFrom="app@example.com" Levels="Error|Fatal" />
  </module>
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\Log\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\Log\TEmailLogRoute', 'properties' => ['Emails' => 'admin@example.com', 'Subject' => 'Application Error', 'SentFrom' => 'app@example.com']],
            ],
        ],
    ],
];
```

## See Also

- [`TLogRoute`](./TLogRoute.md) — abstract base class
- [`TLogRouter`](./TLogRouter.md) — module that manages all log routes
