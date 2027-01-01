# Web/UI/TTemplateParseContext

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TTemplateParseContext`**

**Location:** `framework/Web/UI/TTemplateParseContext.php`
**Namespace:** `Prado\Web\UI`
**Since:** 4.4.0

## Overview
The position [TTemplate](./TTemplate.md) hands to its parser behaviors. `dyTagPrefixes`, `dyExpressionTypes`, `dyParseExpression`, `dyParseAttribute` and `dyValidateTag` receive it as their last parameter, so a behavior decides by file, directive, line, attribute, and enclosing tags.

| Property | Value |
|---|---|
| `Template`, `TemplateFile`, `ContextPath`, `IsSourceTemplate` | the template being parsed; `IsSourceTemplate` is `false` for the template of a `*Template` property |
| `Directive` | the `<%@ %>` values read so far, `[]` before the directive |
| `Line`, `Offset` | position of the current tag in the preprocessed text (`<%include %>` files expanded) |
| `IsAttribute`, `AttributeName` | whether the value is an attribute or a `<prop:>` body, and its name as written |
| `TagPrefix`, `TagType` | the tag whose attributes are being parsed (`com`, an added prefix, or `prop` for a grouped subproperty tag); `null` in the body and in a `<prop:Name>` body |
| `ContainerPrefix`, `ContainerType`, `ContainerAttributes` | the enclosing tag; `null`, `null`, `[]` at the root |
| `Ancestors` | every enclosing tag, nearest first, each `[TPL_PREFIX, TPL_TYPE, TPL_PROPS]` |

## Rules
- `TTemplate::parse()` creates the context only when the template has a behavior. A template without behaviors pays nothing.
- One context serves the whole parse and is updated per tag (`setPosition()`, `setTag()`, `setAttributeName()`, `setDirective()`). A behavior copies what it needs and does not keep the object.
- `dyTagPrefixes` and `dyExpressionTypes` run before the first tag, so `Directive` is `[]` and the container is the root there.
- A nested template (`<prop:ItemTemplate>`) is its own `TTemplate` with its own context; its `Ancestors` start at its own root.
- In `dyValidateTag`, `IsAttribute` is false for a tag and its grouped subproperties. For a `<prop:Name>` body it is true with `AttributeName` the property, `TagPrefix` is `null`, and `Line` is the line of the closing `</prop:Name>`.
- `ContainerType` of a `com` tag is the resolved class name. For an added prefix it is the string `dyValidateTag` returned.
