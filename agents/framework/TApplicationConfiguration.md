# TApplicationConfiguration

### Directories
[framework](./INDEX.md) / **`TApplicationConfiguration`**

## Class Info
**Location:** `framework/TApplicationConfiguration.php`
**Namespace:** `Prado`
**Extends:** [`TComponent`](TComponent.md)

## Overview
Used internally by `TApplication` to parse and represent the `application.xml` (or `application.php`) configuration file. Holds the parsed result as structured arrays for properties, aliases, modules, services, and parameters.

Not typically used directly by application code — `TApplication` uses it during `initApplication()`.

## Constants

```php
TApplicationConfiguration::COMPOSER_EXTRA_CLASS         // 'bootstrap'      extra.prado field (and legacy extra field) naming the bootstrap module class
TApplicationConfiguration::COMPOSER_EXTRA_ERRORMESSAGES // 'error-messages' extra.prado field, @since 4.3.3
TApplicationConfiguration::COMPOSER_EXTRA_CLASSMAP      // 'class-map'      extra.prado field, @since 4.3.3
TApplicationConfiguration::COMPOSER_INSTALLED_CACHE     // 'prado:composer:installedcache' — @deprecated 4.3.3, no longer used
```

## Internal Data Structures

After parsing, the following private arrays are populated:

| Property | Content |
|----------|---------|
| `$_properties` | Application-level properties (from XML root attributes) |
| `$_aliases` | Path aliases: `['alias' => '/absolute/path']` |
| `$_usings` | Namespaces to import |
| `$_modules` | Module configs: `[id => [class, properties, raw_element]]` |
| `$_services` | Service configs: `[id => [class, properties, raw_element]]` |
| `$_parameters` | Parameters: `[id => value_or_[class, properties, raw_element]]` |
| `$_includes` | External config includes: `[file => when expression]` |
| `$_errorMessages` | Absolute paths of extra exception message files (@since 4.3.3) |
| `$_classMap` | Merged Prado3 class name => PHP FQN map from Composer extensions (@since 4.3.3) |
| `$_empty` | `false` once any meaningful configuration (properties, aliases, usings, modules, services, parameters, includes, message files, class map) has been parsed |

The object is serialized into the application cache file, so the captured extension data is cached with the rest of the configuration.

## Key Methods

```php
$config->loadFromFile(string $fname): void       // include()s a PHP file or parses XML, per TApplication::getConfigurationType()
$config->loadFromXml(TXmlElement $dom, string $path): void
$config->loadFromPhp(array $config, string $path): void
$config->getIsEmpty(): bool                       // true if no config was parsed
$config->captureComposerExtensions(): void        // @since 4.3.3
```

Access the parsed data via getter methods called by `TApplication`:

```php
$config->getProperties()
$config->getAliases()
$config->getUsings()
$config->getModules()
$config->getServices()
$config->getParameters()
$config->getExternalConfigurations()
$config->getErrorMessages()   // string[] absolute message-file paths, @since 4.3.3
$config->getClassMap()        // array<string,string> class name => FQN, @since 4.3.3
```

`TApplication::initApplication()` builds the configuration with `captureComposerExtensions()` before `loadFromFile()`, so extension message files and class maps precede the application's own declarations; `applyConfiguration()` then registers the class map through `Prado::registerClassMap()` and each message file through `TException::addMessageFile()` before any module initializes. The cached configuration is rebuilt when the config file or any Composer `installed.json` is newer than the cache file.

## Error Message Files (@since 4.3.3)

An application declares extra exception message files in XML with `<errorMessage file="..."/>` (a Prado namespace or a path relative to the config file; absolute paths are kept) or in PHP with an `'errormessages'` key (string or array of strings). `addErrorMessageFile()` resolves the namespace first, falls back to the path, and de-duplicates.

## PHP Config Format

Alternative to XML: return an associative array from a `.php` config file.

```php
return [
    'application' => ['Mode' => 'Debug'],
    'paths' => [
        'aliases' => ['App' => 'protected/'],
        'using'   => ['System.Web'],
    ],
    'modules' => [
        'db' => ['class' => 'Prado\Data\TDbConnection',
                 'properties' => ['ConnectionString' => 'sqlite:...']],
    ],
    'services' => [
        'page' => ['class' => 'Prado\Web\Services\TPageService',
                   'properties' => ['BasePath' => 'App.Pages']],
    ],
    'parameters' => [
        'siteName' => 'My Site',
    ],
    'includes' => [
        ['file' => 'protected/config/extra.xml', 'when' => ''],
    ],
];
```

## Composer Extension Discovery

Package metadata comes from `Prado\Util\TComposerReflection` (the installed `installed.json` manifests); the configuration no longer reads or caches them itself. A package that declares an `extra.prado` section is a Prado extension (forward compatible with 4.4 extensions):

| `extra.prado` field | Value | Effect |
|---|---|---|
| `bootstrap` | `TModule` class name | Opt-in bootstrap module, enabled by `<module id="vendor/package"/>` |
| `error-messages` | package-relative path or array of paths | System-wide message files (@since 4.3.3) |
| `class-map` | `class => FQN` map, package-relative JSON file path, or an array mixing both | System-wide Prado3 class map, data only (@since 4.3.3) |

- `getComposerExtensionClass($name)` returns the bootstrap class from `extra.prado.bootstrap`, falling back to the legacy top-level `extra.bootstrap` (`getComposerExtensionClassLegacy()`, @since 4.3.3). `getComposerExtensionBootStraps()` is `@deprecated 4.3.3`.
- A module whose `id` contains `/` and resolves to a package bootstrap takes its class from the package; giving it an explicit `class` throws `appconfig_moduletype_inapplicable`.
- `error-messages` and `class-map` are captured for every installed extension, whether or not its bootstrap module is configured (`captureComposerExtensions()` calls `captureComposerExtensionExtras($name)` per package; an uninstalled package is skipped).
- A `class-map` is never executed: a non-numeric key is a class name mapped to its FQN, and a numeric key is a package-relative JSON file (`readClassMapFile()`, reading through the overridable `getFileContents()`). `mergeClassMap()` keeps only non-empty string pairs, and the first declaration of a class name wins.

```json
{ "extra": { "prado": {
    "bootstrap": "Acme\\PradoExtension\\TBootstrapModule",
    "error-messages": "messages/acme-messages.txt",
    "class-map": { "TAcmeWidget": "Acme\\Widget\\TAcmeWidget", "0": "config/more-classes.json" }
} } }
```

## Patterns & Gotchas

- **Module triples** — modules, services, and parameters are stored as `[class, properties_array, raw_element]`. `TApplication` uses the triple to instantiate and configure each module.
- **Conditional includes** — `<include file="..." when="PHP_expression" />` (PHP: `'includes' => [['file' => ..., 'when' => ...]]`) includes are only loaded when the `when` expression evaluates to true; a missing `when` means always. Repeating a file ORs the expressions together.
- **Config type** — determined by `TApplication::getConfigurationType()` (returns `CONFIG_TYPE_XML` or `CONFIG_TYPE_PHP`). The type is set based on the config file extension.
- **Path resolution** — relative paths in aliases are resolved relative to the config file's directory (`$configPath`).
- **`getIsEmpty()`** — returns `true` if no meaningful config was found (e.g., an empty XML file). `TApplication` uses this to skip unnecessary processing.

## Change Log

- 4.3.3 — PHP-format `includes` are loaded by `loadExternalPhp()` and honor `when` (it previously reduced `when` to a boolean and used the XML loader).
- 4.3.3 — Aliases, usings and parameters now mark the configuration non-empty.
- 4.3.3 — `appconfig_servicetype_required` now reports the service id.
