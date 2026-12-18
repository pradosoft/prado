# Util/Behaviors/TParameterizeBehavior

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TParameterizeBehavior`**

## Class Info
**Location:** `framework/Util/Behaviors/TParameterizeBehavior.php`
**Namespace:** `Prado\Util\Behaviors`
**Extends:** [`TBehavior`](../TBehavior.md)

## Overview
`TParameterizeBehavior` sets a specific property on its owner object to the value of an application parameter. Optionally, it can install a [`TMapRouteBehavior`](TMapRouteBehavior.md) on the application parameter map so that runtime changes to the parameter are automatically forwarded to the property.

Supports localization of values (`Localize=true`) and a `DefaultValue` for when the parameter is not set.

## Configuration Examples

```xml
<!-- Set the page theme from an application parameter -->
<behavior name="PageTheme" Class="Prado\Util\Behaviors\TParameterizeBehavior"
          AttachTo="Page" Parameter="ThemeName" Property="Theme" DefaultValue="Basic" />

<!-- Localize the page title from a parameter -->
<behavior name="PageTitle" Class="Prado\Util\Behaviors\TParameterizeBehavior"
          AttachTo="Page" Parameter="TPageTitle" Property="Title" Localize="true" />

<!-- Route runtime parameter changes to module property -->
<behavior name="AuthExpireParam" Class="Prado\Util\Behaviors\TParameterizeBehavior"
          AttachTo="module:auth" Parameter="prop:TAuthManager.AuthExpire"
          Property="AuthExpire" RouteBehaviorName="TAuthManagerAuthExpireRouter" />

<!-- Class-wide: apply to all TSecurityManager instances -->
<behavior name="SecurityValidationKey" Class="Prado\Util\Behaviors\TParameterizeBehavior"
          AttachToClass="TSecurityManager"
          Parameter="prop:TSecurityManager.ValidationKey" Property="ValidationKey" />
```

## Properties

| Property | Description |
|----------|-------------|
| `Parameter` | Application parameter key to read the value from. May change after attach (re-keys the route) but cannot become blank once routing is installed |
| `Property` | Owner property name to set (read-only after attach) |
| `DefaultValue` | String used when the parameter is null and `ValidNullValue` is false |
| `ValidNullValue` | Whether to set the property when the parameter value is null (default: false) |
| `Localize` | Whether to pass a string value (or the `DefaultValue`) through `Prado::localize()` before setting (default: false) |
| `RouteBehaviorName` | When set, installs a [`TMapRouteBehavior`](TMapRouteBehavior.md) on the application parameters under this name so runtime changes propagate to the property |

`Property`, `DefaultValue`, `ValidNullValue`, `Localize`, and `RouteBehaviorName` can only be set while the behavior has no owner (`assertWithoutOwner`). `Enabled` accepts `'true'`/`'false'` strings.

## Methods

- `attach($owner)` - when enabled, validates `Parameter` and `Property`, reads the parameter, applies localization and defaulting, sets the property with `setSubProperty()`, then installs the route behavior if `RouteBehaviorName` is set
- `detach($owner)` - removes the route behavior from the parameter map and releases it
- `setEnabled($enabled)` - disabling removes the route behavior; enabling installs it only when the behavior already has an owner (otherwise `attach()` installs it). Note that enabling does not re-apply the current parameter value to the owner
- `setParameter($value)` - stores the key after it is validated; a blank key after attach throws `TInvalidOperationException` (`parameterizebehavior_cannot_set_parameter_to_blank_after_attach`) and a null counts as blank

## Patterns & Gotchas

- **`Parameter` and `Property` are required** — `attach()` throws `TConfigurationException` if either is missing, or if the property is read-only or does not exist on the owner (checked only when enabled).
- **`RouteBehaviorName` is optional but recommended for dynamic configs** — without it, only the initial value is applied at attach time; subsequent parameter changes are not propagated.
- **`prop:ClassName.Property` convention** — allows using a dot-notation key into the parameter map that maps to a specific class property name (used for security keys and similar module-level parameters).
- **Class behaviors** — `AttachToClass` applies the behavior to every instance of that class; each owner has its own state, but a `RouteBehaviorName` names a single behavior on the shared parameter map, so use it where one owner is expected.

## Change Log

- 4.3.3 — `Enabled` before attach no longer throws `TInvalidDataTypeException`; detach releases the route (it lost the route name and kept the route); a null `Parameter` is blank; setters store the value after validation.

## See Also

- [`TMapRouteBehavior`](TMapRouteBehavior.md)
- [`TMapLazyLoadBehavior`](TMapLazyLoadBehavior.md)
- [`TDbParameterModule`](../TDbParameterModule.md)
