# Util/Behaviors/TBehaviorParameterLoader

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TBehaviorParameterLoader`**

## Class Info
**Location:** `framework/Util/Behaviors/TBehaviorParameterLoader.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
TBehaviorParameterLoader implements attaching Behaviors from Parameters before any work has been done. It allows behaviors to be loaded through application configuration parameters and can attach behaviors to specific classes, pages, modules, or the application itself.

## Configuration

Declared as a `class` parameter in the application configuration's `<parameters>` (see [`TParameterModule`](../TParameterModule.md)) or in a directory `config.xml`/`config.php`; the loader runs through `dyInit` when the parameter object is created, before the init phase.

```xml
<parameter id="TimeZoneBehavior" class="Prado\Util\Behaviors\TBehaviorParameterLoader"
    BehaviorName="tz" BehaviorClass="Prado\Util\Behaviors\TTimeZoneParameterBehavior"
    AttachTo="Application" Priority="10" TimeZone="America/New_York" />
```

Exactly one of `AttachTo` and `AttachToClass` is required (`behaviorparameterloader_attachto_class_required`, `behaviorparameterloader_attachto_and_class_only_one`), and `BehaviorClass` is required (`behaviorparameterloader_no_behavior_class`). Unknown properties are collected by `__set()` into the properties handed to the behavior. `BehaviorName` is optional: an empty or numeric name makes the behavior anonymous (name null), which is attached under an integer key.

`AttachTo` targets:

| Value | Behavior |
|---|---|
| `AttachToClass="Class"` | `TComponent::attachClassBehavior()` immediately, with the loader's `Priority` |
| `Application` | attached to the application immediately |
| `Page` | queued; attached to the `TPage` through `TPageService::onPreRunPage` (priority -20 handler added at `onBeginRequest`), only for a `TPageService` |
| `module:<id>` | queued; attached at `onInitComplete` (priority -20) to the module found by id (`behaviorparameterloader_moduleid_required`, `behaviorparameterloader_behaviormodule_not_found`) |
| any other path | resolved with `TApplication::getSubProperty()`; `behaviorparameterloader_behaviorowner_required` when it is empty |

Queued page and module behaviors are held in static arrays together with their `Priority` and are attached (then cleared) with that priority.

## Properties and Methods

The class extends [`TComponent`](../../TComponent.md) and uses `TPriorityPropertyTrait` (`Priority`).

- `dyInit($config)` - Dynamic event raised after a parameter class loads; validates the configuration and attaches or queues the behavior
- `attachTPageServiceHandler($sender, $param)` - `onBeginRequest` handler that hooks `attachTPageBehaviors` to `TPageService::onPreRunPage`
- `attachTPageBehaviors($sender, $page)` - Attaches the queued page behaviors to the [TPage](../../Web/UI/TPage.md)
- `attachModuleBehaviors($sender, $page)` - `onInitComplete` handler that attaches the queued behaviors to their modules
- `reset()` - Detaches the named `AttachToClass` behavior (an anonymous one has no name to detach), removes both handlers, clears the static queues and the loader's own properties
- `getBehaviorName()` / `setBehaviorName($name)`, `getBehaviorClass()` / `setBehaviorClass($className)`, `getAttachTo()` / `setAttachTo($attachto)`, `getAttachToClass()` / `setAttachToClass($attachto)` - Configuration properties
- `getProperties()` - Additional properties for the behavior

## Change Log

- 4.3.3 — Module behaviors attach at `onInitComplete` (the handler name `attachModulesBehaviors` did not exist).
- 4.3.3 — Page and module behaviors attach with the loader's `Priority`.
- 4.3.3 — `reset()` skips detaching an anonymous `AttachToClass` behavior instead of throwing; anonymous page and module behaviors are supported (PHP 8.4/8.5 null keys).

## See Also

- [TBehaviorsModule](../TBehaviorsModule.md)
- [TParameterModule](../TParameterModule.md)
- [TParameterizeBehavior](./TParameterizeBehavior.md)
