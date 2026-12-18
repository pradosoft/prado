# Util/Cron/TDbCronModule

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Cron](./INDEX.md) / **`TDbCronModule`**

## Class Info
**Location:** `framework/Util/Cron/TDbCronModule.php`
**Namespace:** `Prado\Util\Cron`
**Extends:** [`TDbCronManager`](TDbCronManager.md)
**Since:** 4.2.0
**Deprecated:** since 4.3.3 — use [`TDbCronManager`](TDbCronManager.md) instead. Removed in 4.4.

## Overview
`TDbCronModule` is a **backwards-compatible subclass** of [`TDbCronManager`](TDbCronManager.md); all functionality lives there. Its only addition is `init($config)`, which, when the application runs in `TApplicationMode::Debug`, logs a notice (`Prado::notice()`) that the class is deprecated and removed in PRADO 4.4, then calls the parent. Existing `application.xml` configurations that reference `Prado\Util\Cron\TDbCronModule` continue to work without modification.

## Migration

Replace `TDbCronModule` with `TDbCronManager` in your configuration:

```xml
<modules>
    <!-- Before (deprecated) -->
    <module id="cron" class="Prado\Util\Cron\TDbCronModule" ConnectionID="db" />

    <!-- After -->
    <module id="cron" class="Prado\Util\Cron\TDbCronManager" ConnectionID="db" />
</modules>
```

**PHP equivalent (change the `class` the same way):**
```php
return [
    'modules' => [
        'cron' => [
            'class' => 'Prado\Util\Cron\TDbCronManager',
            'properties' => ['ConnectionID' => 'db'],
        ],
    ],
];
```

## See Also

- [`TDbCronManager`](TDbCronManager.md) — the primary class (full documentation here)
- [`TCronModule`](TCronModule.md)
