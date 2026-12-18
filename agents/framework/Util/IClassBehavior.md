# Util/IClassBehavior

### Directories
[framework](../INDEX.md) / [Util](INDEX.md) / **`IClassBehavior`**

**Location:** `framework/Util/IClassBehavior.php`
**Namespace:** `Prado\Util`
**Since:** 3.2.3

## Overview
Interface for stateless class-wide behaviors. Each instance can attach to multiple owners. Implements [`IBaseBehavior`](IBaseBehavior.md).

## Extends

- `IBaseBehavior`

## Key Characteristics

- **Stateless**: One instance serves multiple owners
- **Owner injection**: Methods receive owner as first parameter
- **Dynamic events**: `dy*` methods receive `(owner, defaultReturn, ..., TCallChain)`; the chain continuation is called without the owner and the `$chain` (`$chain->dyFoo($defaultReturn, ...)`)
- Put the behavior logic before the chain continuation; logic after it reverses the processing order from the behavior priority

## Example

```php
public function dyFilteringBehavior($owner, $defaultReturnData, $secondParam, ?TCallChain $chain = null)
{
    $defaultReturnData = $owner->processText($defaultReturnData, $secondParam);
    if ($chain) {
        return $chain->dyFilteringBehavior($defaultReturnData, $secondParam);
    }
    return $defaultReturnData;
}
```

## See Also

- [`TClassBehavior`](TClassBehavior.md) - Implementation
- [`IBehavior`](IBehavior.md) - Stateful per-instance behavior
- [`IBaseBehavior`](IBaseBehavior.md) - Base interface
