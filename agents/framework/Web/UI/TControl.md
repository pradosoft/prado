# Web/UI/TControl

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TControl`**

## Class Info
**Location:** `framework/Web/UI/TControl.php`
**Namespace:** `Prado\Web\UI`

## Overview
Base class for all Prado UI components (~57KB). Manages the control tree, IDs, visibility, viewstate, databinding, the control lifecycle, and render-output filtering.

**Implements:** `IAdapterControl`, `IFilterRenderable`, `IBindable`
**Uses trait:** `TFilterRenderableTrait`

### Control Tree

```php
$parent->Controls->add($child);    // add child
$parent->Controls->remove($child);

$control->getParent();             // TControl or null
$control->getPage();               // TPage (root)
$control->getNamingContainer();    // nearest INamingContainer ancestor
$control->findControl($id);        // find descendant by ID
```

### IDs

```php
$control->setID('myId');           // logical ID (within naming container)
$control->getID();                 // 'myId'
$control->getClientID();           // 'container_myId' (HTML id attribute)
$control->getUniqueID();           // 'container$myId' (form field name)
```

`TControl::getIdSeparator()` is the character between the IDs of a UniqueID; `setIdSeparator()` sets it for every control (@since 4.3.3). The default is `$` (`DEFAULT_ID_SEPARATOR`, `ID_SEPARATOR`); 4.4 defaults to `:`. It is static because the renderer, `findControl()`, and every `loadPostData()` read the same separator, and a control caches its UniqueID, so it is set before a page is created: [TPageService](../Services/TPageService.md) `IdSeparator`. A separator is one ASCII punctuation character other than `_` (an ID character and `CLIENT_ID_SEPARATOR`), `.` and `[` (PHP rewrites them in a posted field name); another value throws `control_idseparator_invalid`. OWASP Core Rule Set rule 942290 rejects a field name where `$` precedes an ID such as `Note`, `Order` or `TextBox1` (#1612). Code that builds a field name beside a UniqueID, or parses one, calls `getIdSeparator()`; `findControl()` takes a path separated by `.` or by the separator. Client script receives the separator from the server: `TCheckBoxList::getPostBackOptions()` sends `IdSeparator`, and the check box, radio button and rating list scripts name the item at an index `ListName`, `IdSeparator`, `c` and the index.

If `ID` is not set, auto-assigned as `ctl0`, `ctl1`, … Don't rely on auto-IDs in JavaScript.

### Visibility & State

```php
$control->setVisible(false);       // hides and suppresses rendering
$control->setEnabled(false);       // sets disabled state
$control->getVisible();
$control->getEnabled();
```

### Viewstate

Viewstate persists property values across postbacks (serialized into the page's hidden field).

```php
// In TControl subclass — store in viewstate:
public function getText(): string
{
    return $this->getViewState('Text', '');
}
public function setText(string $v): void
{
    $this->setViewState('Text', $v, '');  // third arg = default
}

// Store in controlstate (always saved, even if viewstate disabled):
// Override onSaveState() / onLoadState()
```

### Databinding

```php
// In template:
// <com:TTextBox Text="<%# $this->Data->name %>"/>

// In code:
$control->dataBind();              // evaluates <%# %> expressions
$control->OnDataBinding->add([$this, 'handleBind']);  // event handler
```

### Init Bindings (`<%! %>` tags, since 4.3.3)

A template attribute containing a `<%! %>` tag registers a one-time init binding on a `TControl` through `initBindProperty($name, $expression)` (on other components the expression is evaluated at template instantiation). The expression is evaluated once at the start of `initRecursive()` (before `onInit()`, theme skins, viewstate, and posted data) and passed to the property setter, so the property holds its value before Init completes — for `ValidationGroup` or input defaults that posted data must override. The context of the expression is the template control (or the control itself if it is a page). Every control in the template is discoverable by ID when a `<%! %>` expression runs; a later sibling's own `<%! %>` values are not yet applied.

```php
// In template:
// <com:TButton ID="Save" ValidationGroup="<%! $this->FormName %>" Text="Save"/>

// Applied automatically; internally the binding is applied and discarded by:
protected function initDataBindProperties()  // runs first in initRecursive()
```

### Control Lifecycle States

```
CS_CONSTRUCTED (0) → CS_INITIALIZED (1) → CS_STATE_LOADED (2)
→ CS_LOADED (3) → CS_PRERENDERED (4)
```

### Lifecycle Events / Methods (override in subclasses)

```php
protected function onPreInit($param) {}     // before init
protected function onInit($param) {}        // control added to page tree
protected function onLoad($param) {}        // after state loaded
protected function onPreRender($param) {}   // before rendering
protected function onUnload($param) {}      // cleanup
public function render($writer) {}          // produce HTML output
```

### Adapter Support (`getAdapterControl`)

When `TControl::setAdapter($adapter)` is called, lifecycle dispatching routes through the adapter instead of calling the control's own methods. The `getAdapterControl()` helper returns `$this` when no adapter is set, or the attached [TControlAdapter](./TControlAdapter.md) otherwise. All lifecycle stages (`onInit`, `onLoad`, `onPreRender`, `onUnload`, `render`, `loadState`, `saveState`, `createChildControls`) are dispatched via this pointer.

Both `TControl` and `TControlAdapter` implement [IAdapterControl](./IAdapterControl.md).

### Render-Output Filtering (`onRenderFilter`)

After `renderControl` finishes rendering a control, it raises the `onRenderFilter` event and passes the captured HTML through registered handlers before writing to the page output. Implement [IFilterRenderable](./IFilterRenderable.md) (already done by `TControl` itself) and attach handlers:

```php
$control->onRenderFilter[] = function ($sender, \Prado\Web\UI\TRenderFilterParameter $param) {
    // String-based: modify HTML directly
    $param->setFilterText(strtoupper($param->getFilterText()));

    // Or DOM-based: parse into DOMDocument
    $dom = $param->getFilterDOM(); // DOMDocument|false
    if ($dom !== false) {
        $param->walkElements(function (\DOMElement $el, $p) {
            if ($el->tagName === 'img' && !$el->hasAttribute('alt')) {
                $el->setAttribute('alt', '');
            }
        });
    }
    // DOM → HTML serialisation is automatic
};
```

The filter lifecycle is zero-cost when no handlers are registered (no buffer allocation).

See [TRenderFilterParameter](./TRenderFilterParameter.md) and [TFilterRenderableTrait](./Traits/TFilterRenderableTrait.md).

---

## TPage

Root control and page container; see [TPage](./TPage.md). Accessed via `$this->getPage()` from any control.

- **Form postback processing** — coordinates `IPostBackDataHandler` and `IPostBackEventHandler` controls.
- **Validators** — `$page->getValidators($group)` returns the validator collection.
- **Theme/skin application** — [TThemeManager](./TThemeManager.md) supplies the [TTheme](./TTheme.md) whose skins apply to controls during Init.
- **Page state** — serialized, HMAC-signed (via [TSecurityManager](../../Security/TSecurityManager.md)), optionally encrypted and compressed; see [TPageStateFormatter](./TPageStateFormatter.md).
- **`TClientScriptManager`** — accessed via `$page->getClientScript()`.

| Property | Description |
|----------|-------------|
| `IsPostBack` | `true` if current request is a form postback |
| `IsCallback` | `true` if current request is an AJAX callback |
| `ClientScript` | [TClientScriptManager](./TClientScriptManager.md) instance |
| `Theme` | Applied [TTheme](./TTheme.md) object |
| `Title` | HTML `<title>` content |

```php
$this->Page->validate('myGroup');  // validates the group; validate() with no argument validates all validators
if ($this->Page->IsValid) {
    // all validators passed
}
```

---

## TTemplateControl

Base for controls with `.tpl` template files. Subclass for reusable portlet/widget components.

```php
class MyPortlet extends TTemplateControl
{
    // Template file: MyPortlet.tpl (same directory, same name)

    public function onLoad($param): void
    {
        parent::onLoad($param);
        // Access child controls declared in template:
        $this->MyTextBox->Text = 'Hello';
    }
}
```

Template syntax:
```xml
<com:TTextBox ID="MyTextBox" Text="Enter here" />
<com:TButton Text="Submit" OnClick="handleClick" />
```

**Master pages:** Set `MasterClass` on a page to inherit a shared layout. Use [TContentPlaceHolder](./WebControls/TContentPlaceHolder.md) / [TContent](./WebControls/TContent.md) pairs:

```xml
<!-- master template (layouts/MainLayout.tpl) -->
<com:TContentPlaceHolder ID="MainContent" />

<!-- page template -->
<%@ MasterClass="layouts.MainLayout" %>
<com:TContent ID="MainContent">
    Page-specific content here.
</com:TContent>
```

---

## TClientScriptManager

Manages all JS/CSS on the page. Access via `$this->Page->ClientScript`.

```php
$cs = $this->Page->ClientScript;

// Register a JS package (with dependency resolution):
$cs->registerPackage('prado');
$cs->registerPackage('validator');

// Register inline scripts:
$cs->registerEndScript('mykey', 'alert("ready");');
$cs->registerBeginScript('mykey', 'var x = 1;');

// Register a CSS file:
$cs->registerStyleSheetFile('mykey', '/path/to/style.css');

// Register a JS file:
$cs->registerScriptFile('mykey', '/path/to/script.js');
```

---

## Template Syntax Reference

| Syntax | Purpose |
|--------|---------|
| `<com:ClassName ID="..." Prop="value">` | Instantiate a control |
| `<prop:PropertyName>...</prop:PropertyName>` | Multi-line property value |
| `<%@ Directive="value" %>` | Template directive (MasterClass, etc.) |
| `<%= expression %>` | Output PHP expression (HTML-encoded) |
| `<%! expression %>` | Init expression — applied once at the start of the control's initRecursive() via `initBindProperty()` (since 4.3.3) |
| `<%# expression %>` | Databinding expression (evaluated on `dataBind()`) |
| `<%~ path %>` | Asset URL relative to the template/theme context |
| `<%$ Parameter %>` | Application parameter lookup |
| `<%[ localize ]%>` | Localized message |
| `<%/ path %>` | URL relative to the current application URL |
| `<%-- comment --%>` | Template comment (stripped at parse time) |

---

## Gotchas

- **Auto-generated IDs change** — adding/removing controls shifts `ctl0`/`ctl1` IDs. Always set explicit IDs for controls referenced in JS.
- **INamingContainer prefix** — client IDs include the naming container prefix: `container_childId`. Use `$control->ClientID` in templates.
- **Viewstate size** — set `EnableViewState=false` on read-only/static controls to reduce page weight.
- **Page state signing** — [TSecurityManager](../../Security/TSecurityManager.md) must be configured; set an explicit `ValidationKey` in production.
- **Template caching** — `.tpl` files parsed once and cached. In `Performance` mode, changes won't be picked up without clearing the runtime cache.

## Change Log

- 4.3.3 — `ensureChildControls()` catches `\Throwable`, so an `Error` from `createChildControls()` no longer leaves the control "creating".
- 4.3.3 — `getIsSkinApplied()` returns a `bool`.
