# Util/TParameterModule

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TParameterModule`**

## Class Info
**Location:** `framework/Util/TParameterModule.php`
**Namespace:** `Prado\Util`
**Extends:** [`TModule`](../TModule.md)
**Uses trait:** [`TInitializedTrait`](./Traits/TInitializedTrait.md)
**Since:** 3.0

## Overview
`TParameterModule` loads application parameters from the content of its module tag and, optionally, from an external file, and adds them to `TApplication::getParameters()`. A parameter is a plain value or, when it has a class, a component created with its properties set. [`TDbParameterModule`](./TDbParameterModule.md) extends it with database storage.

## Configuration

XML, with the parameters inside the module tag:

```xml
<modules>
  <module id="params" class="Prado\Util\TParameterModule">
    <parameter id="siteName" value="My PRADO App" />
    <parameter id="maxItems" value="50" />
    <parameter id="mailer" Class="MyApp\TMailer" Host="localhost" Port="25" />
  </module>
</modules>
```

An external file in namespace format (extension is the application's configuration extension, `.xml` or `.php`):

```xml
<module id="params" class="Prado\Util\TParameterModule" ParameterFile="Application.Config.params" />
```

An XML file has `<parameters><parameter id=... /></parameters>`; a PHP application's file returns the `parameters` array:

```php
return [
    'siteName' => 'My PRADO App',                       // scalar or object: the value
    'choices' => ['value' => ['a', 'b']],               // 'value' entry, which can be an array
    'mailer' => ['class' => 'MyApp\TMailer', 'properties' => ['Host' => 'localhost']],
];
```

In a PHP application configuration, the module is `['class' => 'Prado\Util\TParameterModule', 'properties' => ['ParameterFile' => 'Application.Config.params']]`.

## Properties

| Property | Description |
|----------|-------------|
| `ParameterFile` | Namespace path of the external file. The setter calls `assertUninitialized('ParameterFile')` (`TInvalidOperationException` after `init()`) and throws `TConfigurationException` `parametermodule_parameterfile_invalid` when the path does not resolve to a file. |

## Loading (`init($config)` and `loadParameters($config)`)

1. The inline `$config` is loaded first, then the file, so a parameter in the file replaces one of the same ID in the module tag.
2. With XML configuration and an application cache, the parsed file is cached under `TParameterModule:<path>` with a `TFileCacheDependency`; with PHP configuration, the file is `include`d.
3. `loadParameters()` rules:

| Source | Result |
|--------|--------|
| XML `<parameter id value="v">` | the string `v` |
| XML `<parameter id>` without `value` or `Class` | the `TXmlElement` itself |
| XML `<parameter id Class="C" A="1">` | `Prado::createComponent('C')`, each remaining attribute applied with `setSubProperty()`, then `dyInit($node)` |
| PHP scalar or object | the value |
| PHP `['value' => x]` | `x`, which can be an array |
| PHP `['class' => 'C', 'properties' => [...]]` | the component, as above, `dyInit($array)` |
| any other PHP array | skipped |

A `<parameter>` without `id` throws `TConfigurationException` `parametermodule_parameterid_required`. `init()` ends with `markInitialized()`.

## Patterns & Gotchas

- **XML values are strings** — cast with `TPropertyValue`; use a PHP configuration file to keep integers, booleans, and arrays.
- **Order** — modules after `TParameterModule` in the configuration see its parameters; a [`TParameterizeBehavior`](./Behaviors/TParameterizeBehavior.md) reads the parameters to set module properties.
- **Object parameters** — the object is created once at `init()` and the same instance is returned from `$app->getParameters()['mailer']`.

## Change Log

- 4.3.3 — A PHP array parameter of the form `['value' => ...]` is read as its value, as the application configuration reads it; it threw `TPhpErrorException` (#1587).
