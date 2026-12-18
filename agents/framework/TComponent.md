# TComponent

### Directories
[framework](./INDEX.md) / **`TComponent`**

## Class Info
**Location:** `framework/TComponent.php`
**Namespace:** `Prado`

## Overview
Base class for nearly all Prado objects. Implements three orthogonal systems: **properties** (getter/setter via magic), **events** (listener lists, three prefixes), and **behaviors** (mixins with AOP-style interception). Also handles serialization, cloning, and weak-reference lifetime management.

## Property System

Properties are defined by public `getXxx()`/`setXxx()` pairs. Magic `__get`/`__set`/`__isset`/`__unset` dispatch to these. Read-only = has getter only. Write-only = has setter only.

```php
// In subclass:
public function getName(): string { return $this->_name; }
public function setName(string $v): void { $this->_name = $v; }

// Usage (via magic):
$obj->Name = 'foo';
echo $obj->Name;
```

- `hasProperty($name)` — true if a getter or setter exists (`getjs*` included).
- `canGetProperty($name)` / `canSetProperty($name)` — checks read/write capability.
- `hasMethod($name)`, `hasEvent($name)`, `hasEventHandler($name)` — introspection of methods (behaviors included), `on*`/`fx*` events, and attached handlers.
- `js*` prefix — a property named `jsXxx` is a JavaScript-oriented variant: `__get`/`__set` fall back to `getjsXxx`/`setjsXxx`, and `__set` wraps a non-empty value for a `js`-prefixed name in a `TJavaScriptLiteral`.
- Dot-path properties: `getSubProperty('Parent.Page.Title')` / `setSubProperty($path, $value)` walk the path property by property.

## Event System — Three Prefixes

### `on*` — Object Events (listener lists)
Raised with `$this->raiseEvent('OnEventName', $this, $param)`. Handlers stored per-instance in `$_e`.

```php
$component->attachEventHandler('OnClick', [$this, 'handleClick']);
$component->detachEventHandler('OnClick', [$this, 'handleClick']);   // false, with no exception, when not attached
```

`raiseEvent($name, $sender, $param, $responsetype = null, $postfunction = null)` collects the handlers' responses according to `$responsetype`, a [`TEventResults`](./TEventResults.md) flag (default `EVENT_RESULT_FILTER`); a callable passed as `$responsetype` is taken as `$postfunction`, a per-handler response filter. An `fx*` event also reaches the `GLOBAL_RAISE_EVENT_LISTENER` (`fxGlobalListener`) handlers, so `__dycall` objects see every global event. A handler held by a `WeakReference` whose object has been freed (possibly during the raise) is skipped.

`detachEventHandler()` checks `indexOf()` before removing and returns `false` for a handler that is not attached, so a destructor (`unlisten()` from `__destruct`) never throws internally.

**Event parameter lifecycle** — if `$param` implements [`IEventCycleParameter`](./IEventCycleParameter.md) (or `isa(IEventCycleParameter::class)` for behavior-wrapped objects), `raiseEvent` automatically:
1. Calls `$param->setEventName($name)` (resets `ParameterChanged`).
2. Calls `$param->preRaiseEvent(...)` before any handlers run.
3. Calls `$param->postRaiseEvent(...)` after all handlers complete.

**Dynamic events dispatched by `raiseEvent`:**
- `dyPreRaiseEvent($name, $sender, $param, $responsetype, $postfunction)` — before handlers; filters the event name (null keeps it).
- `dyIntraRaiseEventTestHandler($handler, $sender, $param, $name)` — return `false` to skip a handler.
- `dyIntraRaiseEventPostHandler($name, $sender, $param, $handler, $response)` — after each handler.
- `dyPostRaiseEvent($responses, $name, $sender, $param, $responsetype, $postfunction)` — after all handlers; filters the responses (null keeps them).

### `fx*` — Global Events (static, application-wide)
Handlers stored in static `$_ue` per event name. Any listening object receives them.

```php
// Listen:
$this->listen();          // auto-registers all public fxXxx methods
$this->unlisten();        // removes them

// Check auto-listen:
public function getAutoGlobalListen(): bool { return true; }
```

### `dy*` — Dynamic Events (behavior dispatch)
Called on the owner; dispatched to attached behaviors that implement the method. Returns value from TCallChain. Used for AOP-style interception.

```php
// In component code:
$result = $this->dyValidate($value, $chain);  // dispatched via __call

// In behavior:
public function dyValidate($value, TCallChain $chain) {
    // validate, modify $value...
    return $chain->dyValidate($newValue); // continue chain
}
```

**Filter events** — a dynamic event whose result replaces its first parameter is raised with `callBehaviorsFilter($method, $value, ...$args)` (@since 4.3.3), which keeps the parameter when the result is null. A behavior or component implementing [`IDynamicMethods`](./Util/IDynamicMethods.md) often returns null from `__dycall()` for the events it ignores; `$value = $this->dyFilter($value)` would take that null. `raiseEvent()` (`dyPreRaiseEvent`, `dyPostRaiseEvent`), `evaluateExpression()`, `evaluateStatements()`, and `createdOnTemplate()` raise their filter events this way.

```php
// In component code that filters a value through its behaviors:
$value = $this->callBehaviorsFilter('dyFilterValue', $value, $context);
```

| Call | Result when every handler returns null |
|---|---|
| `$this->dyFoo($value)` or `callBehaviorsMethod('dyFoo', $return, $value)` | null |
| `$this->callBehaviorsFilter('dyFoo', $value)` | `$value` |

## Behavior System

Behaviors are mixins attached to a component instance or to an entire class.

### Instance Behaviors

```php
$component->attachBehavior('myBehavior', new MyBehavior());
$component->detachBehavior('myBehavior');
$component->enableBehavior('myBehavior');
$component->disableBehavior('myBehavior');
$component->getBehaviors();                      // array<string, IBaseBehavior> of all behaviors
$component->getBehaviors(MyBehavior::class);     // array filtered by class
$component->asa('myBehavior');       // behavior by name, else first behavior instanceof that class/interface; ?object
$component->attachBehaviors($list); $component->detachBehaviors($list); $component->clearBehaviors();
$component->enableBehaviors(); $component->disableBehaviors(); $component->getBehaviorsEnabled();
$component->isa('MyBehavior');       // true if class is or has behavior of that class
```

- `attachBehavior()` registers the behavior, then calls `$behavior->attach($this)`. If `attach` throws, the behavior is removed from the component and, if it had gained the component as an owner, detached before the exception propagates.
- The name argument of `detachBehavior()`, `enableBehavior()`, `disableBehavior()` and `detachClassBehavior()` is `?string`; null names no behavior and returns null/false.

### Class Behaviors
```php
TComponent::attachClassBehavior('sharedBehavior', new MyClassBehavior(), MyClass::class);
TComponent::detachClassBehavior('sharedBehavior', MyClass::class);
```
All existing + future instances of `MyClass` receive the behavior. Cannot attach to `TComponent` itself.

### IBehavior vs IClassBehavior
- `IBehavior` / `TBehavior` — one owner, stateful. Owner stored as `WeakReference`.
- `IClassBehavior` / `TClassBehavior` — many owners, stateless. `TComponent` injects the owner as the first parameter to all method calls.

## Lifecycle / Serialization

- `__clone()` — re-attaches behaviors; fires `dyClone` dynamic event. Always call `parent::__clone()`. Handlers of the original's behaviors are scrubbed from the clone's events: any handler whose object (`[object, method]` array, [`TEventHandler`](./TEventHandler.md) handler object, a Closure's bound `$this`, or invokable object; resolved by the private `getCallableObject()`, @since 4.3.3) is one of those behaviors. Function, static-method and static-Closure handlers have no object and are kept.
- `__wakeup()` also reattaches class behaviors (global class behaviors replace their unserialized copies) and, when the component was listening to global events at serialization, calls `listen()` again, then raises `dyWakeUp`.
- `__sleep()` / `__wakeup()` — `_getZappableSleepProps()` returns an array of private property names (mangled format: `"\0ClassName\0_prop"`) that should be excluded from serialization. Every class adds its own zappable props by overriding and calling `parent::_getZappableSleepProps($exprops)`.
- `__destruct()` — removes all global event (`fx*`) listeners; detaches behaviors.

## Key Static Methods / Constants

```php
TComponent::GLOBAL_RAISE_EVENT_LISTENER   // 'fxGlobalListener': handlers on it receive every raised fx event
```

## Other Notable Methods

- **`getClassHierarchy(bool $lowercase = false): string[]`** — returns class name + all parent class, trait, and interface names. Result is cached statically per class/lowercase combination; the lowercase and non-lowercase variants are cached independently.
- **`evaluateExpression()` / `evaluateStatements(string $statements): string`** — eval PHP code (statements are output-captured). A failure throws `TInvalidOperationException` (`component_expression_invalid` / `component_statements_invalid`) chaining the original `Throwable` as previous. `evaluateStatements()` calls `ob_end_clean()` in both the success and exception paths.
- **`__isset($name)`** / **`__call`** — both check `isset($this->_e[...])` and `isset($this->_m)` before accessing them, guarding against uninitialized state during construction or deserialization.

## Patterns & Gotchas

- **`isa()` is not `instanceof`** — `isa()` returns true if the object IS the class OR has an attached behavior of that class. Use it for duck-typing with behaviors.
- **`isa()` narrows for static analysis** — `isa()` declares `@template T of object`, `@param class-string<T>|T $class` and `@phpstan-assert-if-true T $this`, so PHPStan narrows the subject inside the guard exactly as `instanceof` does. The tag covers intersection subjects such as `IService&TComponent`, which never reach [TComponentIsaTypeSpecifyingExtension](./PHPStan/TComponentIsaTypeSpecifyingExtension.md). Never add an inline `@var` after an `isa()` guard.
- **`dy*` must always accept `TCallChain` as last parameter** — even if the behavior doesn't continue the chain.
- **`_getZappableSleepProps()` must call parent** — accumulated across the entire class hierarchy.
- **`$_e` vs `$_ue`** — instance events use `$_e`, global events use static `$_ue`. Never access these directly; use the API.
- **Behavior event handlers** — behaviors should attach/detach their handlers in `attach()`/`detach()`, tracking via `eventsLog`.

## Change Log

- 4.3.3 — `detachEventHandler()` no longer throws and catches an internal exception for a handler that is not attached (crashed PHP under Xdebug develop mode in destructors) (#1613).
- 4.3.3 — `__clone()` scrubs behavior handlers that are `TEventHandler` objects or bound Closures, not just `[object, method]` arrays.
- 4.3.3 — `__wakeup()` restores global-event listening.
- 4.3.3 — `attachBehavior()` rolls back when the behavior's `attach()` throws.
- 4.3.3 — `dyPreRaiseEvent`/`dyPostRaiseEvent` and the expression/template filter events keep their value when a handler returns null.
