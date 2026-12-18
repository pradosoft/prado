# IModule

### Directories
[framework](./INDEX.md) / **`IModule`**

## Class Info
**Location:** `framework/IModule.php`
**Namespace:** `Prado`
**Type:** interface
**Since:** 3.0

## Overview
Contract for application modules: persistent components that `TApplication` creates from the `<modules>` configuration (or `setModule()`), names with an ID, and initializes once per request. [`TModule`](TModule.md) is the standard abstract implementation.

## Methods

| Method | Description |
|---|---|
| `init($config)` | Initializes the module. `$config` is the module's `TXmlElement` (or PHP-array) configuration, or `null` when the module is created by the application on first use. |
| `getID()` | Returns the module ID (the key in `TApplication::getModules()`). |
| `setID($id)` | Sets the module ID. |

## Notes

- `TApplication::setModule($id, ?IModule $module)` and `getModulesByType()` are typed on `IModule`, so a module need not extend `TComponent`; `TApplication::applyModuleProperties()` then sets configured properties through `setXxx()` methods and throws `component_property_undefined` for a missing setter.
- Sub-interfaces in `Util/`: [`IDbModule`](Util/IDbModule.md) and [`IPluginModule`](Util/IPluginModule.md).
- [`IStatePersister`](IStatePersister.md) implementations that are modules (such as [`TApplicationStatePersister`](TApplicationStatePersister.md)) are initialized with `init(null)` when created by the application.
