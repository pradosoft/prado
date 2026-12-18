# Util/TBehaviorsModule

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TBehaviorsModule`**

## Class Info
**Location:** `framework/Util/TBehaviorsModule.php`
**Namespace:** `Prado\Util`

## Overview
[`TModule`](../TModule.md) (@since 4.2.0) that loads behavior configuration from `application.xml` (or `config.php`) and attaches behaviors to application components.

```xml
<modules>
    <module id="behaviors" class="Prado\Util\TBehaviorsModule">
        <!-- Attach behavior to a specific component: -->
        <behavior name="noCache"
                  class="Prado\Util\Behaviors\TPageNoCacheBehavior"
                  AttachTo="Page" />

        <!-- Attach class-wide behavior: -->
        <behavior name="audit"
                  class="MyApp\AuditBehavior"
                  AttachToClass="MyApp\Models\PostRecord" />

        <!-- Priority (lower = earlier): -->
        <behavior name="signals"
                  class="Prado\Util\Behaviors\TApplicationSignals"
                  AttachTo="Application"
                  Priority="5" />
    </module>
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'behaviors' => [
            'class' => 'Prado\Util\TBehaviorsModule',
            'behaviors' => [
                ['name' => 'myBehavior', 'class' => 'MyApp\MyBehavior', 'attachto' => 'Application'],
            ],
        ],
    ],
];
```

### Targets

Exactly one of `AttachTo` and `AttachToClass` is required (`behaviormodule_attachto_class_required`, `behaviormodule_attachto_and_class_only_one`). An unresolved owner throws `behaviormodule_behaviorowner_required`.

| `AttachTo` | Owner |
|---|---|
| `Application` (or any sub-property path of this module's application) | resolved with `getSubProperty()` |
| `Page` | the `TPage`; queued and attached at `TPageService::onPreRunPage` (ignored for other services) |
| `module:<id>` | the application module with that ID |
| `behavior:<name>` | a behavior already loaded under that name; attached after all behaviors load. The target is held by `WeakReference`, and a garbage-collected target throws `TConfigurationException` |
| `AttachToClass="Class"` | `TComponent::attachClassBehavior()` for every instance of the class (parents, interfaces, and first-level traits included) |

A behavior without a name (empty or numeric `Name`) is anonymous: it is attached under an integer key and cannot be a `behavior:<name>` target. Extra attributes become behavior properties; the original configuration is passed to the behavior's `init()` under `IBaseBehavior::CONFIG_KEY`. Multiple `TBehaviorsModule`s can coexist; a later one can attach to behaviors of an earlier one.

`AdditionalBehaviors` takes extra definitions as a PHP array, a `serialize()`d or JSON string, or an XML string (`behaviormodule_additional_behaviors_invalid` for other types); with it a [`TParameterizeBehavior`](Behaviors/TParameterizeBehavior.md) can supply behaviors from parameters.

Behaviors can also be attached programmatically:
```php
$component->attachBehavior('myBehavior', new MyBehavior());
TComponent::attachClassBehavior('audit', new AuditBehavior(), PostRecord::class);
```

---

## Pre-built Behaviors (Util/Behaviors/)

| Class | Attach To | Purpose |
|-------|-----------|---------|
| [`TApplicationSignals`](Behaviors/TApplicationSignals.md) | [`TApplication`](../TApplication.md) | Routes POSIX signals (SIGTERM/SIGINT/SIGHUP) to application lifecycle events for graceful shutdown |
| [`TBehaviorParameterLoader`](Behaviors/TBehaviorParameterLoader.md) | Any component | Loads behavior config from a parameter module; allows dynamic behavior configuration |
| [`TCaptureForkLog`](Behaviors/TCaptureForkLog.md) | [`TApplication`](../TApplication.md) | Sends the logs of forked child processes to the parent process |
| [`TForkable`](Behaviors/TForkable.md) | Any component | Wires the owner's `fxPrepareForFork`/`fxRestoreAfterFork` methods to `TProcessHelper::fork()` |
| [`TGlobalClassAware`](Behaviors/TGlobalClassAware.md) | Any component | Keeps the owner informed of global class-behavior attach/detach events |
| [`TMapLazyLoadBehavior`](Behaviors/TMapLazyLoadBehavior.md) | [`TMap`](../Collections/TMap.md) | Supplies a value from a handler when a key is missing |
| [`TMapRouteBehavior`](Behaviors/TMapRouteBehavior.md) | [`TMap`](../Collections/TMap.md) | Routes changes of a key to a handler |
| [`TPageGlobalizationCharsetBehavior`](Behaviors/TPageGlobalizationCharsetBehavior.md) | [`TPage`](../Web/UI/TPage.md) | Sets page charset from [`TGlobalization`](../I18N/TGlobalization.md) settings |
| [`TPageNoCacheBehavior`](Behaviors/TPageNoCacheBehavior.md) | [`TPage`](../Web/UI/TPage.md) | Adds no-cache meta tags (Expires, Pragma, Cache-Control) |
| [`TPageTopAnchorBehavior`](Behaviors/TPageTopAnchorBehavior.md) | [`TPage`](../Web/UI/TPage.md) | Injects a `<a name="top">` anchor before the form |
| [`TParameterizeBehavior`](Behaviors/TParameterizeBehavior.md) | Any component | Sets an owner property from an application parameter, optionally following later changes |
| [`TTimeZoneParameterBehavior`](Behaviors/TTimeZoneParameterBehavior.md) | [`TApplication`](../TApplication.md) | Sets PHP default timezone from an application parameter |

### Traits

[`TNoUnserializeBehaviorTrait`](Behaviors/TNoUnserializeBehaviorTrait.md) (for `TBehavior` classes) and [`TNoUnserializeClassBehaviorTrait`](Behaviors/TNoUnserializeClassBehaviorTrait.md) (for `TClassBehavior` classes) remove the behavior from its owner when the owner is unserialized:
```php
class MyDeprecatedBehavior extends TBehavior
{
    use TNoUnserializeBehaviorTrait;
    // ...
}
```

---

## Patterns & Gotchas

- **[`TApplicationSignals`](Behaviors/TApplicationSignals.md)** — Enables graceful SIGTERM/SIGINT handling. Attach to [`TApplication`](../TApplication.md) for long-running processes (CLI workers, daemons).
- **[`TParameterizeBehavior`](Behaviors/TParameterizeBehavior.md)** — Useful for loading secrets (API keys, credentials) from parameters without hardcoding them in XML. Attach to any module.
- **Behavior priority** — lower numbers run first. Default is `10`. Use `Priority="1"` for behaviors that must run before others.

## Change Log

- 4.3.3 — A `behavior:<name>` target that was garbage-collected throws `TConfigurationException` (the dead `WeakReference` raised an `Error`).
- 4.3.3 — Anonymous behaviors no longer use a null array key for page behaviors (PHP 8.4/8.5).
