# Util/TSysLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TSysLogRoute`**

## Class Info
**Location:** `framework/Util/TSysLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TLogRoute`](./TLogRoute.md)
**Since:** 4.3.0

## Overview
`TSysLogRoute` writes each entry to the operating system's syslog: `processLogs()` calls `openlog(SysLogPrefix, SysLogFlags, Facility)`, `syslog(priority, formatLogMessage())` per entry, and `closelog()`. A failing `syslog()` throws `TLogException` `syslogroute_log_failed`. `formatLogMessage()` is `<prefix>[Level][category] message`, with no timestamp (syslog adds it) and no trace lines; the message goes through `formatMessageText()`, so control characters are escaped while `EscapeControlCharacters` is true (@since 4.3.3).

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `SysLogPrefix` | `string\|false` | `false` | The ident for `openlog()`; `''` is stored as `false`. |
| `SysLogFlags` | `int` | `LOG_ODELAY \| LOG_PID` | An int, null (the default), or `\|`/`,` separated string or array of `LOG_CONS`, `LOG_NDELAY`, `LOG_ODELAY`, `LOG_PERROR`, `LOG_PID` (case-insensitive; unknown names are ignored). An int with other bits throws `TConfigurationException` `syslogroute_bad_flags`. |
| `Facility` | `int` | `LOG_USER` | An int or a `LOG_*` name from `LOG_AUTH`, `LOG_CRON`, `LOG_DAEMON`, `LOG_KERN`, `LOG_LOCAL0`..`LOG_LOCAL7`, `LOG_LPR`, `LOG_MAIL`, `LOG_NEWS`, `LOG_SYSLOG`, `LOG_USER`, `LOG_UUCP`. Only the constants PHP defines are valid (Windows has no `LOG_LOCALn`); an unknown name or value throws `TConfigurationException` `syslogroute_bad_facility`. Where `LOG_AUTHPRIV` exists, `LOG_AUTH` maps to it. |

## Level Mapping

| Prado level | Syslog priority |
|-------------|-----------------|
| Debug, Profile entries | `LOG_DEBUG` |
| Info | `LOG_INFO` |
| Notice | `LOG_NOTICE` |
| Warning | `LOG_WARNING` |
| Error | `LOG_ERR` |
| Alert | `LOG_ALERT` |
| Fatal | `LOG_CRIT` |

## Configuration

Configured as a `<route>` element of a [`TLogRouter`](./TLogRouter.md), not as a standalone module.

```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TSysLogRoute" SysLogPrefix="myapp" Facility="LOG_LOCAL0" Levels="Error, Alert, Fatal" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TSysLogRoute', 'properties' => ['SysLogPrefix' => 'myapp', 'Levels' => 'Error, Alert, Fatal']],
            ],
        ],
    ],
];
```

## See Also

- [`TStdOutLogRoute`](./TStdOutLogRoute.md) — standard output route
- [`TLogRoute`](./TLogRoute.md) — abstract base class, filters, and message formatting
- [`TLogRouter`](./TLogRouter.md) — module that manages the routes

## Change Log

- 4.3.3 — `setFacility()` throws `TConfigurationException` for an unknown name; `dechex()` of the string threw `TypeError` (#1591).
- 4.3.3 — `setFacility()` lists only the facilities PHP defines, so Windows no longer fails on `LOG_LOCAL0`..`LOG_LOCAL7` (#1591).
- 4.3.3 — The message is escaped by `EscapeControlCharacters` (#1728).
