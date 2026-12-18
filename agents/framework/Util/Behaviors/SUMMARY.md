# Util/Behaviors/SUMMARY.md

Pre-built installable behaviors for common Prado application concerns; each behavior extends `TBehavior` or `TClassBehavior`.

## Classes

- **[`TApplicationSignals`](./TApplicationSignals.md)** — Attaches to `TApplication`; connects POSIX signals (`SIGTERM`, `SIGINT`, `SIGHUP`) to application lifecycle events.

- **[`TBehaviorParameterLoader`](./TBehaviorParameterLoader.md)** — Attaches to any `TComponent`; attaches behaviors declared as configuration parameters, before the init phase.

- **[`TCaptureForkLog`](./TCaptureForkLog.md)** — Attaches to `TApplication`; sends the logs of forked child processes to the parent process.

- **[`TForkable`](./TForkable.md)** — Attaches to a component; wires its `fxPrepareForFork`/`fxRestoreAfterFork` methods to `TProcessHelper::fork()`.

- **[`TGlobalClassAware`](./TGlobalClassAware.md)** — Attaches to any component; keeps it informed of global class-behavior attach/detach events.

- **[`TMapLazyLoadBehavior`](./TMapLazyLoadBehavior.md)** — Attaches to a `TMap`; supplies missing keys from a handler.

- **[`TMapRouteBehavior`](./TMapRouteBehavior.md)** — Attaches to a `TMap`; routes changes of a key to a handler.

- **[`TNoUnserializeBehaviorTrait`](./TNoUnserializeBehaviorTrait.md)** — Trait that removes a behavior from its owner when the owner is unserialized.

- **[`TNoUnserializeClassBehaviorTrait`](./TNoUnserializeClassBehaviorTrait.md)** — Trait that removes a class behavior from an owner when the owner is unserialized.

- **[`TPageGlobalizationCharsetBehavior`](./TPageGlobalizationCharsetBehavior.md)** — Attaches to `TPage`; sets page charset from `TGlobalization` settings.

- **[`TPageNoCacheBehavior`](./TPageNoCacheBehavior.md)** — Attaches to `TPage`; adds HTTP no-cache headers to page responses.

- **[`TPageTopAnchorBehavior`](./TPageTopAnchorBehavior.md)** — Attaches to `TPage`; injects a `#top` anchor element at top of page.

- **[`TParameterizeBehavior`](./TParameterizeBehavior.md)** — Attaches to any `TComponent`; sets an owner property from an application parameter.

- **[`TTimeZoneParameterBehavior`](./TTimeZoneParameterBehavior.md)** — Attaches to `TApplication`; sets PHP's default timezone from behavior property or parameter.
