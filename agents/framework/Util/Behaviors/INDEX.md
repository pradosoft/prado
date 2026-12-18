# Util/Behaviors/INDEX.md

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / **`Behaviors`**

## Purpose

Pre-built installable behaviors for common Prado application concerns. Each behavior extends [`TBehavior`](../TBehavior.md) or [`TClassBehavior`](../TClassBehavior.md) and can be attached via configuration or code.

## Behaviors

| Class | Attach To | Purpose |
|---|---|---|
| [`TApplicationSignals`](./TApplicationSignals.md) | [`TApplication`](../../TApplication.md) | Connects POSIX signals (`SIGTERM`, `SIGINT`, `SIGHUP`) to application lifecycle events |
| [`TBehaviorParameterLoader`](./TBehaviorParameterLoader.md) | Any [`TComponent`](../../TComponent.md) | Attaches behaviors from `class` parameters in the configuration, before the init phase |
| [`TCaptureForkLog`](./TCaptureForkLog.md) | [`TApplication`](../../TApplication.md) | Sends the logs of forked child processes to the parent process (socket pair plus spool file) |
| [`TForkable`](./TForkable.md) | Any [`TComponent`](../../TComponent.md) | Attaches the owner's `fxPrepareForFork`/`fxRestoreAfterFork` methods to the fork global events of [`TProcessHelper::fork()`](../Helpers/TProcessHelper.md) |
| [`TGlobalClassAware`](./TGlobalClassAware.md) | Any [`TComponent`](../../TComponent.md) | Registers the owner for `fxAttachClassBehavior`/`fxDetachClassBehavior` so it follows later class-behavior changes |
| [`TMapLazyLoadBehavior`](./TMapLazyLoadBehavior.md) | [`TMap`](../../Collections/TMap.md) (application parameters) | Supplies a value from a handler when a key is missing (`dyNoItem`) |
| [`TMapRouteBehavior`](./TMapRouteBehavior.md) | [`TMap`](../../Collections/TMap.md) (application parameters) | Routes changes of a `TMap` key (`dyAddItem`/`dyRemoveItem`) to a handler |
| [`TNoUnserializeBehaviorTrait`](./TNoUnserializeBehaviorTrait.md) | `TBehavior` classes | Trait that removes the behavior from its owner when the owner is unserialized |
| [`TNoUnserializeClassBehaviorTrait`](./TNoUnserializeClassBehaviorTrait.md) | `TClassBehavior` classes | Trait that removes the class behavior from an owner when the owner is unserialized |
| [`TPageGlobalizationCharsetBehavior`](./TPageGlobalizationCharsetBehavior.md) | [`TPage`](../../Web/UI/TPage.md) | Sets the page charset from [`TGlobalization`](../../I18N/TGlobalization.md) settings |
| [`TPageNoCacheBehavior`](./TPageNoCacheBehavior.md) | [`TPage`](../../Web/UI/TPage.md) | Adds HTTP no-cache headers to page responses |
| [`TPageTopAnchorBehavior`](./TPageTopAnchorBehavior.md) | [`TPage`](../../Web/UI/TPage.md) | Injects a `#top` anchor element at the top of the page |
| [`TParameterizeBehavior`](./TParameterizeBehavior.md) | Any [`TComponent`](../../TComponent.md) | Sets an owner property from an application parameter, optionally following later changes |
| [`TTimeZoneParameterBehavior`](./TTimeZoneParameterBehavior.md) | [`TApplication`](../../TApplication.md) | Sets PHP's default timezone from the `TimeZone` property or an application parameter |

## Conventions

- Behaviors in this directory are designed to be attached via `application.xml` using [`TBehaviorsModule`](../TBehaviorsModule.md) or attached programmatically with `attachBehavior()`.
- Behaviors that must not survive serialization of their owner use `TNoUnserializeBehaviorTrait` or `TNoUnserializeClassBehaviorTrait`.
- `TForkable` is a `TBehavior`, not a trait; attach it to a component that defines `fxPrepareForFork`/`fxRestoreAfterFork` so it takes part in `TProcessHelper::fork()`.
