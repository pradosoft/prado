# Web/Mvc/TElement

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TElement`**

## Class Info
**Location:** `framework/Web/Mvc/TElement.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** abstract `TComponent`, `IRenderable`
**Since:** 4.4.0

## Overview
Base class of a `<x:Type>` element. Subclasses add properties and override `renderElement($writer)`; `renderBody($writer)` writes the body. `render()` applies the bound expressions first. Hooks: static `acceptsAttribute($name)`, `getAllowControls()`, `setElementProperty($name, $value)`, `getTemplateObject()`. `acceptsAttribute()` takes a name whose `set` method (or, for a subproperty path, whose first-segment `get` method) is declared by a subclass; the methods of `TElement` and `TComponent`, such as `setHost()` and `setTemplateControl()`, are not attributes.

## Gotchas
- Body expression tags are evaluated by `renderBody()` on each call, on the template control, so a loop element can change template variables between calls.
- A hosted body is rendered by `TElementHost::renderChildren()`; its top-level expression tags were evaluated at PreRender.
- A `TMvcView` in the body, the object of a `<x:TViewContent />`, is rendered with `renderStateless()`; when that view holds controls the element is hosted instead.
- Attribute keys are lowercase in the template item; `PROP_NAME` keeps the written case and is what the element receives.
