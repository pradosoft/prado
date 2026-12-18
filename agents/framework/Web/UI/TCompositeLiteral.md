# Web/UI/TCompositeLiteral

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TCompositeLiteral`**

## Class Info
**Location:** `framework/Web/UI/TCompositeLiteral.php`
**Namespace:** `Prado\Web\UI`

## Overview
`class TCompositeLiteral extends \Prado\TComponent implements IRenderable, IBindable`, since 3.0. It is used internally by TTemplate to represent consecutive static strings, expressions, and statements. It maintains separate collections for expressions, statements, and databindings, evaluating them in the context of a container component during rendering.

## Key Properties/Methods

- `__construct($items)` - `$items` maps an ID to either a static string or an array `[type, code]`; typed items are stored in the matching collection and their text is empty until evaluated
- `Container` (`getContainer()` / `setContainer(TComponent $value)`) - The evaluation context for expressions and statements (the literal itself when unset)
- `TYPE_EXPRESSION = 0`, `TYPE_STATEMENTS = 1`, `TYPE_DATABINDING = 2` - Item type constants
- `evaluateDynamicContent()` - Evaluates expressions (`evaluateExpression()`) and statements (`evaluateStatements()`) in the container
- `dataBind()` - `IBindable`; evaluates the databinding expressions in the container
- `render($writer)` - `IRenderable`; writes the concatenated items

## See Also

- [TTemplate](./TTemplate.md)
- [IBindable](./IBindable.md)
- [IRenderable](./IRenderable.md)
