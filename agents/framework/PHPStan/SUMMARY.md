# PHPStan/SUMMARY.md

PHPStan static analysis extensions teaching PHPStan about Prado's dynamic method system (`dy*`/`fx*` methods) and `TComponent::isa()`.

## Classes

- **`DynamicMethodsClassReflectionExtension`** — PHPStan `MethodsClassReflectionExtension`; recognizes any method starting with `dy` or `fx` (case-insensitive) on a `TComponent` subclass as a valid public method with `MixedType` return and variadic parameters.

- **`DynamicMethodReflection`** — Implements PHPStan's `MethodReflection`; returns public, non-static visibility with `MixedType` return and variadic parameters.

- **`TComponentIsaTypeSpecifyingExtension`** — PHPStan type-specifying extension for `TComponent::isa()`; narrows type when `isa()` returns `true`. Only subjects with one object class name reach it; intersection subjects are narrowed by the `@phpstan-assert-if-true` tag on `TComponent::isa()`.

- **`TComponentPropertiesReflectionExtension`** / **`TComponentPropertyReflection`** — `PropertiesClassReflectionExtension` and `PropertyReflection` that expose `get{X}()`/`set{X}()` (and `getjs{X}()`/`setjs{X}()`) pairs as virtual property `X` (`@since 4.3.3`).

- **`TComponentHasMethodTypeSpecifyingExtension`**, **`TComponentCanGetPropertyTypeSpecifyingExtension`**, **`TComponentCanSetPropertyTypeSpecifyingExtension`** — narrow the subject after `hasMethod()`, `canGetProperty()`, and `canSetProperty()` guards. The `hasMethod()` extension skips `fx*` names so a global event is not treated as an installed handler (`@since 4.3.3`).

- **`PradoMethodVisibleStaticMethodTypeSpecifyingExtension`** — narrows the subject after a `Prado::method_visible()` guard (`@since 4.3.3`).

See [INDEX.md](./INDEX.md) for details, configuration, and gotchas.
