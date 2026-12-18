# Web/Services/TPageConfiguration

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Services](./INDEX.md) / **`TPageConfiguration`**

## Class Info
**Location:** `framework/Web/Services/TPageConfiguration.php`
**Namespace:** `Prado\Web\Services`

## Overview
TPageConfiguration represents the merged configuration for a page, loaded from per-directory `config.xml` or `config.php` files along the page path. It aggregates application configurations, authorization rules, page properties, and external configuration includes. Configurations are merged bottom-up from parent directories to the specific page.

## Key Properties/Methods

- **`__construct($pagePath)`** - Creates a configuration for a page specified by dot-connected path.
- **`getProperties()`** - Returns merged page initial property values.
- **`getRules()`** - Returns the aggregated authorization rules for the page: a `TAuthorizationRuleCollection`, or an empty array when no configuration declared rules.
- **`getApplicationConfigurations()`** - Returns list of application configurations.
- **`getExternalConfigurations()`** - Returns external configuration files and their conditions.
- **`loadFromFiles($basePath)`** - Loads configuration from files along the page path.
- **`loadFromFile($fname, $configPagePath)`** - Loads a specific configuration file.
- **`loadFromPhp($config, $configPath, $configPagePath)`** - Loads PHP configuration format.
- **`loadFromXml($dom, $configPath, $configPagePath)`** - Loads XML configuration format.
- **`loadApplicationConfigurationFromPhp()` / `loadApplicationConfigurationFromXml()`** - Collect the application-level configuration of a page directory file (modules, parameters, aliases, using).
- **`loadPageConfigurationFromPhp()`** - Loads page-specific properties, authorization rules, and `includes` from PHP config. A `pages` entry's key is its page ID (a numeric key is cast to a string); an empty ID raises `pageserviceconf_page_invalid`. An include without a `when` key always applies.
- **`loadPageConfigurationFromXml()`** - Loads page-specific properties, authorization rules, and includes from XML config.

## Change Log
- 4.3.3 — A PHP `includes` entry without `when` now applies (it was disabled); a numeric `pages` key is accepted and an empty page ID raises `pageserviceconf_page_invalid`.

## See Also

- [TPageService](TPageService.md) - Uses TPageConfiguration for page setup
- [TAuthorizationRule](../../Security/TAuthorizationRule.md) - Authorization rules
