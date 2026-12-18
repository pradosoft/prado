# Util/Cron/TCronMethodTask

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Cron](./INDEX.md) / **`TCronMethodTask`**

## Class Info
**Location:** `framework/Util/Cron/TCronMethodTask.php`
**Namespace:** `Prado\Util\Cron`

## Overview
TCronMethodTask is a concrete cron task that evaluates and executes a specific method with parameters on a module when the task is triggered. It extends TCronTask and allows configuring tasks via module ID and method strings, with optional parameters.

## Key Properties/Methods

- `getModuleId()` / `setModuleId($moduleId)` - The module or module ID to call the method on
- `getMethod()` / `setMethod($method)` - The method and parameters to call on the module
- `getTask()` - Returns the task string (module ID + method separator + method)
- `execute($cron)` - Evaluates `$this->getModule()->method(args)` (`()` is added when the method has no parentheses)
- `validateTask()` - Returns whether the method (name before any `(`) exists on the module
- `getModule()` - Gets the module instance by module ID; throws `TConfigurationException` (`cronmethodtask_no_module`) if not found
- `__construct($moduleId = null, $method = null)` - Sets the module ID and method; `TCronModule::instanceTask()` builds one from a `module->method(args)` task string

## See Also

- [TCronTask](TCronTask.md)
- [TCronModule](TCronModule.md)
