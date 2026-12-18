# Web/UI/Traits/INDEX.md

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / **`Traits`**

## Purpose

PHP traits used by the UI layer to mix in reusable behavior without inheritance.

## Traits

| Trait | Description |
|---|---|
| [`TFilterRenderableTrait`](TFilterRenderableTrait.md) | Provides the `onRenderFilter` event method required by [IFilterRenderable](../IFilterRenderable.md). Mix into any `TComponent` subclass that needs render-output filtering support. **@since 4.3.3** The method is declared without native types (`onRenderFilter($renderedText)`); the types exist only in its doc block. It is the only trait in this directory. |
