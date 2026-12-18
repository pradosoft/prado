# Util/Behaviors/TTimeZoneParameterBehavior

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TTimeZoneParameterBehavior`**

## Class Info
**Location:** `framework/Util/Behaviors/TTimeZoneParameterBehavior.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
TTimeZoneParameterBehavior sets PHP's default timezone from an application parameter. It can be attached to [TApplication](../../TApplication.md) or any [TComponent](../../TComponent.md). The behavior routes changes to the TimeZoneParameter to `date_default_timezone_set()`. If no application parameter is set, the TimeZone property is used as a fallback.

## Properties and Methods

Extends [`TBehavior`](../TBehavior.md). Constants: `APP_PARAM_ROUTE_BEHAVIOR_NAME` (`'TimeZoneParameter'`, the name of the route behavior on the parameters) and `TIMEZONE_PARAMETER_NAME` (`'prop:TimeZone'`, the default parameter key).

- `attach($owner)` - when enabled and `TimeZoneParameter` is non-empty, applies the parameter's timezone (a non-empty value overrides the configured `TimeZone`) and installs a [`TMapRouteBehavior`](./TMapRouteBehavior.md) on the application parameters
- `detach($owner)` - removes the route behavior and releases it
- `setEnabled($enabled)` - disabling removes the route; enabling installs it only when the behavior has an owner and a non-empty `TimeZoneParameter` (otherwise `attach()` does). `Enabled` accepts `'true'`/`'false'` strings
- `getTimeZoneParameter()` / `setTimeZoneParameter($value)` - Gets/sets the application parameter key (default `prop:TimeZone`); `''` disables the parameter functionality and leaves the `TimeZone` attribute in force. Re-keys an installed route
- `getTimeZone()` - Gets the current timezone from `date_default_timezone_get()`
- `setTimeZone($value)` - Sets the timezone with `date_default_timezone_set()`; returns false (instead of throwing) for an invalid zone

## Change Log

- 4.3.3 — Re-enabling without a `TimeZoneParameter` installs no parameter route; that route sent every application parameter to `setTimeZone()`.
- 4.3.3 — Routes only with an owner and releases the route on detach; a disable no longer removes another instance's route.

## See Also

- [TParameterizeBehavior](./TParameterizeBehavior.md)
- [TMapRouteBehavior](./TMapRouteBehavior.md)
