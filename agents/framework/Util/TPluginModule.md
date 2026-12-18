# Util/TPluginModule

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TPluginModule`**

## Class Info
**Location:** `framework/Util/TPluginModule.php`
**Namespace:** `Prado\Util`
**Extends:** [`TModule`](../TModule.md)
**Implements:** [`IPluginModule`](./IPluginModule.md)
**Since:** 4.2.0

## Overview
`TPluginModule` is the base module of a Composer package that extends PRADO. In `init()` it finds the plugin's `Pages` directory and, when there is one, makes [`TPageService`](../Web/Services/TPageService.md) search it for pages; it also registers the plugin's `errorMessages.txt` with `TException::addMessageFile()`. The plugin path defaults to the directory of the subclass's file, so a subclass in the package root needs no configuration.

## Constants

| Constant | Value |
|----------|-------|
| `PAGES_DIRECTORY` | `'Pages'` |

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `PluginPath` | `string` | directory of the subclass file (reflection) | Root of the plugin package. |
| `PluginPagesPath` | `false\|string` | resolved | The resolved Pages directory: `PluginPath/Pages`, else `PluginPath/pages`; `false` when neither is a directory. Setting it clears `RelativePagesPath`. |
| `RelativePagesPath` | `string` | `'Pages'` | Pages directory relative to `PluginPath`; derived from `PluginPagesPath` when that was set explicitly. Setting it clears `PluginPagesPath` so it resolves again. |

## Methods

| Method | Description |
|--------|-------------|
| `init($config)` | When `getPluginPagesPath()` is truthy, attaches `attachPageServiceBehavior()` to `onBeginRequest`; adds `getErrorFile()` to the exception messages; calls the parent. |
| `attachPageServiceBehavior($sender, $param)` | `onBeginRequest` handler; for a `TPageService`, attaches `additionalPagePaths()` to its `onAdditionalPagePaths` event. |
| `additionalPagePaths($service, $pagePath)` | Returns `PluginPagesPath/<page path with dots as directory separators>`. |
| `getErrorFile(): ?string` | `PluginPath/errorMessages.txt`, or null when absent. |

## Plugin Pages

A plugin page lives under `Pages` and wraps its content in the application's layout slot named by the `PluginContentId` application parameter, so that the application chooses the master layout:

```xml
<com:TContent ID=<%$ PluginContentId %>> ... </com:TContent>
```

```xml
<parameters><parameter id="PluginContentId" value="Main" /></parameters>
```

## Configuration

```xml
<modules>
  <module id="myplugin" class="MyVendor\MyPlugin\MyPluginModule" />
</modules>
```

```php
return [
    'modules' => [
        'myplugin' => ['class' => 'MyVendor\MyPlugin\MyPluginModule', 'properties' => ['PluginPath' => '/path/to/plugin']],
    ],
];
```

A Composer extension (`type: prado4-extension`) can use its package name as the module ID; its bootstrap class comes from `extra.bootstrap` of `composer.json`.

## See Also

- [`TDbPluginModule`](./TDbPluginModule.md) — adds a database connection
- [`IPluginModule`](./IPluginModule.md) — interface defining `getPluginPath()`

## Change Log

- 4.3.3 — `init()` adds the Pages handler only when the plugin has a Pages directory; `getPluginPagesPath()` returns `false` for none, which passed a `!== null` test and gave a 403 instead of a 404 (#1587).
