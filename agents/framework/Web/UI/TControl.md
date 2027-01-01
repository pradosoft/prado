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
$control->ensureChildControls();   // createChildControls() once; a throw still marks the children created
```

`publishFilePath($fullPath, $checkTimestamp)` (@since 4.4.0) publishes through the page: when `getPage()` is set and is not the control itself, the page's `publishFilePath()` answers; otherwise `TApplicationComponent::publishFilePath()` (the asset manager). `publishAsset()` and the `<%~ file %>` content tag call it, so a page that overrides it, such as [TDocumentPage](./TDocumentPage.md), decides how every control's files are published. A control not yet attached to a page publishes through the asset manager.

### IDs

```php
$control->setID('myId');           // logical ID (within naming container)
$control->getID();                 // 'myId'
$control->getClientID();           // 'container_myId' (HTML id attribute)
$control->getUniqueID();           // 'container:myId' (form field name)
```

`TControl::getIdSeparator()` is the character between the IDs of a UniqueID; `setIdSeparator()` sets it for every control (@since 4.4.0). The default is `:` (`DEFAULT_ID_SEPARATOR`). It is static because the renderer, `findControl()`, and every `loadPostData()` read the same separator, and a control caches its UniqueID, so it is set before a page is created: [TPageService](../Services/TPageService.md) `IdSeparator`. A separator is one ASCII punctuation character other than `_` (an ID character and `CLIENT_ID_SEPARATOR`), `.` and `[` (PHP rewrites them in a posted field name); another value throws `control_idseparator_invalid`. `ID_SEPARATOR` (`$`) is the deprecated separator of 4.3: OWASP Core Rule Set rule 942290 rejects a field name where `$` precedes an ID such as `Note`, `Order` or `TextBox1` (#1612). Code that builds a field name beside a UniqueID, or parses one, calls `getIdSeparator()`; `findControl()` takes a path separated by `.` or by the separator. Client script receives the separator from the server: `TCheckBoxList::getPostBackOptions()` sends `IdSeparator`, and the check box, radio button and rating list scripts name the item at an index `ListName`, `IdSeparator`, `c` and the index.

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

### Template Attribute Bindings (`_rf` slots)
| Tag | Method | Slot | Applied |
|---|---|---|---|
| `<%# %>` | `bindProperty()` | `RF_DATA_BINDINGS` | `dataBind()` → `dataBindProperties()` |
| `<%! %>` | `initBindProperty()` (4.4.0) | `RF_INIT_BINDINGS` | first line of `initRecursive()` → `initDataBindProperties()`, once, then discarded |
| `<%= %>` | `autoBindProperty()` | `RF_AUTO_BINDINGS` | `preRenderRecursive()` → `autoDataBindProperties()` |

All three slots are applied by `evaluateBoundProperties()` (4.4.0). The expression context is the template control (`getTemplateControl()`), or the control itself when it has none. Each expression is evaluated immediately before its own write, and the paths are written in the order of `TComponent::sortPropertyPaths()`, so a parent path resolves before any path nested beneath it.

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

**Exemption (@since 4.4.0).** `RenderFilterExempt` (`?bool`, viewstate, default `null`) exempts the control's output from its ancestors' filters (`true`) or re-enables it inside an exempt ancestor (`false`). `renderControl()` wraps the filter lifecycle in `preRenderFilterExempt()` / `processRenderFilterExempt()`, so the control's own handlers see its output. `preRenderFilter()` creates the writer's [TRenderFilterContext](./TRenderFilterContext.md) on the first capture and counts the capture; `processRenderFilter()` ends it, and the outermost capture restores exempt output. The exempt hooks return early when the writer has no context, so pages without filters read no viewstate for them. Markup uses `data-prado-filter-exempt` ([TRenderFilterParameter](./TRenderFilterParameter.md)).

**Callback fragments (@since 4.4.0).** A control re-rendered alone during a callback (`TActivePanel` and others registered with `TActivePageAdapter::registerControlToRender()`) runs its own filters in `TActivePageAdapter::renderDeferredControl()`. `RenderFilterFragments` (`bool`, viewstate, default `false`) has an ancestor's filters also see that re-render, with `TRenderFilterParameter::getIsFragment()` true, inside the elements that enclose it in the ancestor's output (`TActivePageAdapter::getFragmentContext()`); the first `RenderFilterExempt` walking up from the re-rendered control decides for the ancestors above it. Off by default because a filter that wraps, restructures, or counts its output would see only a fragment.

**Depth (@since 4.4.0).** `RenderFilterDepth` (`int`, viewstate, default `0` = all; negative → `control_renderfilterdepth_invalid`) limits a control's filters to the output of the controls at most that many levels below it; each child control is one level. `renderControl()` wraps the exempt and filter hooks in `preRenderFilterDepth()` / `processRenderFilterDepth()`, which write the context's depth markers (`TRenderFilterContext::beginControl()` / `endControl()`). `processRenderFilter()` passes the output through `TRenderFilterContext::filterOutput()`: with a depth limit it raises the event on a parameter that hides the deeper output (`TRenderFilterParameter::getDepthLimit()`), bypassing an `onRenderFilter()` override; without one it calls `onRenderFilter($output)`. The deeper controls' filters and the ancestors' filters see the hidden output.

See [TRenderFilterParameter](./TRenderFilterParameter.md) and [TFilterRenderableTrait](./Traits/TFilterRenderableTrait.md).

---

## TPage

Root control and page container. Accessed via `$this->getPage()` from any control.

### Key Features

- **Form postback processing** — coordinates `IPostBackDataHandler` and `IPostBackEventHandler` controls.
- **Validators** — `$page->getValidators($group)` returns the validator collection.
- **Theme/skin application** — `TThemeManager` applies skin files to controls on `onPreInit`.
- **Page state** — serialized, HMAC-signed (via [TSecurityManager](../../Security/TSecurityManager.md)), optionally encrypted and compressed.
- **`TClientScriptManager`** — accessed via `$page->getClientScript()`.

### Key Properties

| Property | Description |
|----------|-------------|
| `IsPostBack` | `true` if current request is a form postback |
| `IsCallback` | `true` if current request is an AJAX callback |
| `ClientScript` | [TClientScriptManager](./TClientScriptManager.md) instance |
| `Theme` | Applied [TTheme](./TTheme.md) object |
| `Title` | HTML `<title>` content |
| `DefaultButton` | Control ID that submits on Enter |
| `EnableViewState` | Enable/disable page viewstate |
| `ViewStateMode` | [TViewStateMode](./TViewStateMode.md) `Inherit`, `Enabled`, `Disabled`; on every control. `Disabled` on the page keeps view state only for controls set to `Enabled` (4.4.0) |

### Validation

```php
if ($this->Page->Validate('myGroup')) {
    // all validators in 'myGroup' passed
}
$this->Page->Validate();  // validates the default (empty-string) group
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
| `<%= expression %>` | PHP expression; in attributes, applied at PreRender via `autoBindProperty()` |
| `<%! expression %>` | Attribute-only; applied at the start of the control's `initRecursive()` (4.4.0) |
| `<%# expression %>` | Databinding expression (evaluated on `dataBind()`) |
| `<!--- comment --->` | Template comment (stripped at parse time) |

---

## Gotchas

- **Auto-generated IDs change** — adding/removing controls shifts `ctl0`/`ctl1` IDs. Always set explicit IDs for controls referenced in JS.
- **INamingContainer prefix** — client IDs include the naming container prefix: `container_childId`. Use `$control->ClientID` in templates.
- **Viewstate size** — set `EnableViewState=false` on read-only/static controls to reduce page weight. `EnableViewState=false` also turns off the descendants set to `Inherit`; a descendant with `ViewStateMode="Enabled"` keeps view state. For a page that is mostly static, set `ViewStateMode="Disabled"` on the page and `Enabled` on the controls that need state.
- **`getEnableViewState(true)`** — the nearest of the control and its ancestors with `EnableViewState` off or a `ViewStateMode` other than `Inherit` decides. `addedControl()` passes this value when a late-added control catches up on state loading, so a control added under a disabled ancestor keeps the view-state values set in code (4.4.0; before, only the direct parent's `EnableViewState` was read).
- **Page state signing** — [TSecurityManager](../../Security/TSecurityManager.md) must be configured; set an explicit `ValidationKey` in production.
- **Template caching** — `.tpl` files parsed once and cached. In `Performance` mode, changes won't be picked up without clearing the runtime cache.

(End of file - total 209 lines)
