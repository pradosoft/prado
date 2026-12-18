# Collections/TAttributeCollection

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TAttributeCollection`**

## Class Info
**Location:** `framework/Collections/TAttributeCollection.php`
**Namespace:** `Prado\Collections`

## Overview
TAttributeCollection extends [TMap](./TMap.md) to provide a collection for storing attribute names and values. It allows accessing and setting attribute values like object properties.

## Key Features

- Case-insensitive attribute names (converted to lowercase)
- Property-style access: `$collection->Text` instead of `$collection->add('Text', 'value')`
- Extends TMap functionality
- `__get($name)` returns the item when the key exists (otherwise falls back to the normal property lookup); `__set($name, $value)` always calls `add()`
- `canSetProperty()` always returns true; `hasProperty()` and `canGetProperty()` are true for existing keys
- `itemAt()`, `add()`, `remove()`, and `contains()` lowercase the key unless `CaseSensitive` is true
- When `CaseSensitive` is false (the default), it is omitted from the serialized state

## Usage

```php
$attrs = new TAttributeCollection();
$attrs->add('class', 'my-class');
$attrs->add('id', 'main');

// Property-style access
$attrs->Text = 'Hello';  // Same as $attrs->add('Text', 'Hello')
echo $attrs->Text;        // Same as $attrs->itemAt('Text')

// Case-insensitive
$attrs->text = 'World';
echo $attrs->TEXT;  // 'World'
```

## Properties

### CaseSensitive

`getCaseSensitive()` / `setCaseSensitive(bool)`, default `false`: keys are lowercased. Set to `true` for case-sensitive behavior (set it before adding items; existing keys are not re-cased):

```php
$attrs->setCaseSensitive(true);
```

## Extends

[TMap](./TMap.md) - All TMap methods are available including `add()`, `remove()`, `itemAt()`, etc.

## See Also

- [TMap](./TMap.md) - Base key-value collection
