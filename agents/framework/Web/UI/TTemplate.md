# Web/UI/TTemplate

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TTemplate`**

## Class Info
**Location:** `framework/Web/UI/TTemplate.php`
**Namespace:** `Prado\Web\UI`
**Extends:** `TApplicationComponent`; **Implements:** [`ITemplate`](./ITemplate.md)

## Overview
TTemplate implements PRADO template parsing logic. It represents a parsed PRADO control template and can instantiate the template as child controls of a specified control. The constructor parses the template immediately; [TTemplateManager](./TTemplateManager.md) creates and caches instances.

```php
$template = new TTemplate('<com:TButton ID="button1" Text="Click Me" />', '/path/to', '/path/to/file.tpl');
$template->instantiateIn($tplControl);   // button1 becomes a child of $tplControl
```

## Key Features
- **Template Parsing**: parses PRADO templates with special tags and syntax into a flat list of component tags and strings, each with a parent index.
- **Component Instantiation**: `instantiateIn()` creates and configures the components the template names.
- **Template Directives**: `<%@ %>` sets properties of the template owner.
- **Expression Handling**: expressions, statements, databindings, asset/parameter/localization/URL tags.
- **Subproperty Support**: group subproperty tags configure nested properties.
- **Attribute Validation**: each attribute is checked against the component class by reflection (unknown or read-only property, undefined event, databinding on a plain component, ...). [TSkinTemplate](./TSkinTemplate.md) disables it; `TTheme` passes `TSkinTemplate::class` as the template class when it parses skins. Property names match case-insensitively and a setter keeps the case of the attribute.
- **Attribute Name Transformation** (@since 4.3.3): hyphens in attribute names become underscores for the PHP method lookup (`data-toggle="modal"` calls `setData_toggle("modal")`).
- **Class Behavior Methods**: an attribute is valid when a class behavior attached to the component's class, a parent class, or an interface supplies its setter (`isClassBehaviorMethod()`).

## Template Syntax

### Component Tags
- `<com:ComponentType attributes>`; the type is a class name or namespace path (e.g. `com:TButton`).
- Attributes are property initial values, event handlers (`On*`), or regular attributes.

### Property Tags
- `<prop:AttributeName>...</prop:AttributeName>` sets a large attribute value.

### Group Subproperty Tags
- `<prop:MainProperty SubProperty1="Value1" SubProperty2="Value2" />` configures subproperties of one property.

### Directive
- `<%@ name="value" ... %>` sets properties of the template owner.

### Expressions

| Tag | Meaning |
|---|---|
| `<%= expr %>` | outputs the expression; as an attribute, evaluated at PreRender on a `TControl` (`autoBindProperty()`) |
| `<%% statements %>` | executes PHP statements (content only, not in attributes) |
| `<%# expr %>` | databinding expression, evaluated on `dataBind()` |
| `<%! expr %>` | init expression, attribute-only (@since 4.3.3) |
| `<%~ path %>` | published asset URL relative to the template's context path |
| `<%$ name %>` | application parameter |
| `<%[ text ]%>` | localized message |
| `<%/ path %>` | URL relative to the application URL |

`<%! %>`: on a `TControl` it registers an init binding applied once at the start of the control's `initRecursive()` through [`TControl::initBindProperty()`](./TControl.md); on other components it is evaluated at template instantiation. It is for properties that must hold their value before Init completes, such as `ValidationGroup` or input defaults that posted data must override. Every control in the template is discoverable by ID when a `<%! %>` expression runs; a later sibling's own `<%! %>` values are not yet applied.

Attribute values accept `<%= %>`, `<%! %>`, `<%# %>`, `<%~ %>`, `<%$ %>`, `<%[ ]%>` and `<%/ %>` tags, alone or mixed with literal text (the `~ $ [ /` tags and the `<%! %>` tag mixed with text are @since 4.3.3). `parseAttribute()` decides the result:

| Attribute value | Result |
|---|---|
| plain text | `CONFIG_VALUE` |
| exactly one `<%~ %>`, `<%$ %>`, `<%[ ]%>` or `<%/ %>` tag | the matching `CONFIG_*` type holding the tag body |
| text mixed with tags | `CONFIG_DATABIND` if any `<%# %>`; else `CONFIG_INIT_EXPRESSION` if any `<%! %>`; else `CONFIG_EXPRESSION` (text and tag results concatenated) |

A property whose name starts with `js` receives its string value as a `TJavaScriptLiteral`. An attribute `id` or `skinid` whose value is a single expression is evaluated at instantiation and then normalized to `CONFIG_VALUE` before the component is registered by ID. `<%include Namespace.Path %>` pastes another template file (`preprocess()`).

### Comments
- `<!--- comments --->` (three dashes) is a template comment, stripped entirely.
- A regular `<!-- -->` HTML comment is plain text.

## Public API
- `__construct(string $template, string $contextPath, ?string $tplFile = null, int $startingLine = 0, bool $sourceTemplate = true)`: parses `$template`.
- `getTemplateFile(): ?string`, `getContextPath(): string`, `getIsSourceTemplate(): bool`, `getHashCode(): string` (md5 of the source), `getIncludedFiles(): array`.
- `getDirective(): array`: name-value pairs of the directive (empty when none).
- `&getItems(): array`: the parsed template, a list of `[TPL_PARENT_INDEX, TPL_TYPE, TPL_PROPS]` items or strings.
- `getAttributeValidation(): bool` / `setAttributeValidation(bool)` (@since 4.2.0).
- `instantiateIn(TControl $tplControl, ?TControl $parentControl = null)`: creates the components and adds them under `$parentControl` (default `$tplControl`). Without a page on `$tplControl` the `TPageService` supplies the requested page, for stylesheet application.

## Constants
- Configuration types: `CONFIG_VALUE` (1), `CONFIG_DATABIND` (2), `CONFIG_EXPRESSION` (3), `CONFIG_ASSET` (4), `CONFIG_PARAMETER` (5), `CONFIG_LOCALIZATION` (6), `CONFIG_TEMPLATE` (7), `CONFIG_INIT_EXPRESSION` (8, @since 4.3.3; applied at the start of a control's Init, or at instantiation for non-control components).
- Template info keys: `TPL_PARENT_INDEX`, `TPL_TYPE`, `TPL_PROPS`. Property info keys: `PROP_TYPE`, `PROP_NAME`, `PROP_VALUE`.
- `REGEX_RULES`: the tokenizer regex.

## Protected Parsing Pipeline
Subclasses (e.g. [TSkinTemplate](./TSkinTemplate.md)) may override these.

- `parse($input)`: tokenizes the preprocessed input into `$_tpl` and the directive; throws `TConfigurationException` on a parse error.
- `preprocess($input)`: expands `<%include %>` files.
- `configureControl()`, `configureComponent()`, `configureEvent()`, `configureProperty()`: apply a parsed attribute to a component; `configureProperty()` switches on the `CONFIG_*` type (value, databind, expression, init expression, asset, parameter, localization, template).
- `attributeToMethodName(string $propName): string`: converts dashes to underscores.
- `packTemplate(int $parentIndex, string|array|TTemplate $type, ?array $attributes = null): array`; `packProperty($type, string $propName, mixed $value): array`.
- `parseAttributes()`, `parseTemplateProperty()`, `parseAttribute(string $propName, string $value): array`.
- `parseAttributeTag(string $token): string` (@since 4.3.3): converts one tag inside a mixed attribute value to a PHP expression; `<%= %>`, `<%! %>` and `<%# %>` contribute their body verbatim, the others via `parseExpression()`.
- `propertyExpressionCharToType(string $strValue, string $propName): int`: maps the tag character (`=`, `!`, `#`, `~`, `[`, `$`, `/`) to a `CONFIG_*` constant.
- `parseExpression(string $tplType, string $literal): array`: returns `[TCompositeLiteral::TYPE_*, expression]`.
- `validateAttributes($type, $attributes)`: the reflection check; returns the class name.
- `optimizeTemplate(): array`: merges consecutive strings, expressions, statements and bindings with the same parent into [`TCompositeLiteral`](./TCompositeLiteral.md) objects.
- `handleException($e, $line, $input = null)`: rethrows a template error with file and line.

## Change Log

- 4.3.3 — `isClassBehaviorMethod()` finds class behaviors attached to the component's own class, a parent class, or an interface.
- 4.3.3 — `preprocess()` reports a missing `<%include %>` that follows an included one as a template error at the right line.
- 4.3.3 — a `js`-prefixed property receives its value wrapped as a `TJavaScriptLiteral`; the wrapped value was computed but not passed to the setter.
