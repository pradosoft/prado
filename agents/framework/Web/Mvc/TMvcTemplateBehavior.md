# Web/Mvc/TMvcTemplateBehavior

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TMvcTemplateBehavior`**

## Class Info
**Location:** `framework/Web/Mvc/TMvcTemplateBehavior.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TBehavior` of `TTemplate`, attached as a class behavior
**Since:** 4.4.0

## Overview
Implements `dyTagPrefixes` (adds `TagPrefix`, default `x`), `dyValidateTag` (class must extend `TElement`; each attribute must pass `TElement::acceptsAttribute()`; `<%# %>` is refused), `dyInstantiateTag` (creates and configures the element; returns a `TElementHost` for an item marked `TPL_HAS_COMPONENTS` or enclosing the `<x:TViewContent />` of a content view with controls, else `TElement::getTemplateObject()`), and `dyParseAttribute` (an event attribute of a `<com:>` tag whose value starts with `@` becomes `Page.Controller.<method>`).

Static `attachToTemplates($prefix)`, `detachFromTemplates()`, `getAttachedTagPrefix()` manage the single class behavior named `mvc`.

## Gotchas
- Every method passes values of other prefixes through to the chain, so other parser behaviors coexist.
- Attached state is process-wide and static; a test that attaches must detach.
- An element class is resolved with `Prado::usingClass()`, so short names come from `framework/classes.php` or `Prado::using()`.
