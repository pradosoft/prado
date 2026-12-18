# Web/UI/INDEX.md

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / **`UI`**

## Purpose

Core UI component system for the Prado framework: the control hierarchy, template engine, page lifecycle, theming, and client-side script/style management.

## Key Classes

- **[`TControl`](TControl.md)** — Base class for all UI components (~57KB). Manages:
  - Control tree (parent/child relationships, `INamingContainer` for unique IDs)
  - ID management (auto-generated `ctl0`, `ctl1`, … if not set). The UniqueID separator is `TControl::getIdSeparator()` (default `$`, set by `TPageService` `IdSeparator`, @since 4.3.3); client IDs use `_`
  - Init bindings (`<%! %>` attribute tag, applied at the start of Init, @since 4.3.3)
  - Visibility and enabled state
  - Viewstate (serialized across postbacks) and Controlstate (always saved, even when viewstate disabled)
  - Databinding (`dataBind()`, `<%# %>` expressions)
  - Lifecycle states: `CS_CONSTRUCTED` → `CS_INITIALIZED` → `CS_STATE_LOADED` → `CS_LOADED` → `CS_PRERENDERED`
  - Implements `IAdapterControl`, `IFilterRenderable`, `IBindable`

- **[`TPage`](TPage.md)** — Root control and page container. Manages:
  - Form postback/callback request processing
  - Validator collection
  - Theme/skin application
  - Page state serialization (HMAC-signed, optionally encrypted and compressed; restore size capped by `MaxStateSize`, 4 MiB by default, @since 4.3.3)
  - `TClientScriptManager` for JS/CSS
  - `TForm` requirement (controls must be inside a form for postback)

- **[`TTemplateControl`](TTemplateControl.md)** — Base for controls using `.tpl` template files. Caches parsed templates per class. Supports master pages (template inheritance via `MasterClass` property) and `TContentPlaceHolder` / `TContent` pairs.

- **[`TTemplate`](TTemplate.md)** — Parses `.page` / `.tpl` syntax into an instantiable component list ([`ITemplate`](ITemplate.md)):
  - `<com:ClassName>` — control instantiation
  - `<prop:PropertyName>` — property value block
  - `<%@ %>` — template directive
  - `<%= %>` / `<%% %>` — expression output / statements
  - `<%# %>` — databinding expression
  - `<%! %>` — init expression, attribute-only (@since 4.3.3)
  - `<%~ %>`, `<%$ %>`, `<%[ ]%>`, `<%/ %>` — asset, parameter, localization, and application-URL tags; in attribute values they mix with literal text (@since 4.3.3)
  - `<!--- --->` — template comment (stripped at parse time)
  - [`TSkinTemplate`](TSkinTemplate.md) parses theme `.skin` files with attribute validation off; [`TTemplateManager`](TTemplateManager.md) loads and caches templates; [`TCompositeLiteral`](TCompositeLiteral.md) holds merged static/expression runs.

- **[`TForm`](TForm.md)** — Renders the HTML `<form>` tag. Integrates with `TClientScriptManager` for hidden fields, scripts, and stylesheets. `DefaultButton` property sets which button submits on Enter.

- **[`TClientScriptManager`](TClientScriptManager.md)** — Manages all page-level JavaScript and CSS. Script packages with dependency resolution. Separates `<head>` scripts from inline scripts. Manages client-side validation registration, default button behavior, and focus management.

- **[`TThemeManager`](TThemeManager.md)** / **[`TTheme`](TTheme.md)** — Theme management. `TTheme` applies property values (skins) to controls from `.skin` files. Supports per-theme CSS/JS file registration and RTL language variants. `TThemeManager::getTheme()` accepts only a single directory name (@since 4.3.3).

- **[`TControlAdapter`](TControlAdapter.md)** — Adapter pattern for customizing rendering or behavior of a control without subclassing. Implements [IAdapterControl](./IAdapterControl.md).

- **[`TCompositeControl`](TCompositeControl.md)** / **[`TTemplateControlInheritable`](TTemplateControlInheritable.md)** — Composite (naming container) base class, and a template control whose template is inherited from its parent class.

- **[`TControlCollection`](TControlCollection.md)** / **[`TEmptyControlCollection`](TEmptyControlCollection.md)** — Child-control lists; the empty one rejects controls.

- **[`TEventContent`](TEventContent.md)** — Loads child controls by raising a broadcast `fx` event ([`TBroadcastEventParameter`](TBroadcastEventParameter.md), [`IBroadcastEventReceiver`](IBroadcastEventReceiver.md)).

- **[`TCommandEventParameter`](TCommandEventParameter.md)** — Command name and parameter for button command events.

- **[`THtmlWriter`](THtmlWriter.md)** — Writes HTML tags and attributes with proper encoding. Updated void-element list matches HTML5 spec; legacy elements (`basefont`, `bgsound`, `frame`, `isindex`) deprecated.

- **[`TModuleView`](TModuleView.md)** — Conditionally shows child controls when a named application module is present and an optional condition expression is true. Falls back to a `FallbackTemplate` when inactive. @since 4.3.3

- **[`TRenderFilterParameter`](TRenderFilterParameter.md)** — Event parameter for the `onRenderFilter` event. Carries rendered HTML as both a raw string and a lazily-parsed `DOMDocument`. @since 4.3.3

- **[`TWebColor`](TWebColor.md)** — `TEnumerable` subclass defining all CSS named colors as `#RRGGBB` constants. Replaces [`TWebColors`](TWebColors.md), deprecated since 4.3.3. @since 4.3.0

## Subdirectories

| Directory | Purpose |
|---|---|
| [`ActiveControls/`](ActiveControls/INDEX.md) | AJAX-enabled controls with callback mechanism |
| [`JuiControls/`](JuiControls/INDEX.md) | jQuery UI widget wrappers |
| [`Traits/`](Traits/INDEX.md) | PHP traits for the UI layer (e.g., `TFilterRenderableTrait`) |
| [`WebControls/`](WebControls/INDEX.md) | Standard HTML input, layout, data display, and validation controls. Contains `assets/` subdirectory with published CSS, images, and the `captcha.php` server-side CAPTCHA generator |
| [`WebControls/assets/`](WebControls/assets/INDEX.md) | Static assets published to the web by `TAssetManager` |

## Interfaces

| Interface | Purpose |
|---|---|
| [`ITemplate`](ITemplate.md) | Template instantiation contract (`instantiateIn()`, `getIncludedFiles()`) |
| [`ITheme`](ITheme.md) | Theme contract |
| [`IRenderable`](IRenderable.md) | Controls that produce HTML output |
| [`ISurroundable`](ISurroundable.md) | Controls that may create a surrounding tag |
| [`IFilterRenderable`](IFilterRenderable.md) | Controls supporting `onRenderFilter` render-output filtering. @since 4.3.3 |
| [`IAdapterControl`](IAdapterControl.md) | Contract for objects returned by `TControl::getAdapterControl()`. @since 4.3.3 |
| [`IBindable`](IBindable.md) | Data binding support |
| [`IBroadcastEventReceiver`](IBroadcastEventReceiver.md) | Receives broadcast events |
| [`INamingContainer`](INamingContainer.md) | Uniquely names child controls (prefixes client IDs) |
| [`IButtonControl`](IButtonControl.md) | Common button properties and events |
| [`IValidatable`](IValidatable.md) / [`IValidator`](IValidator.md) | Validation contracts for input controls and validators |
| [`IPostBackEventHandler`](IPostBackEventHandler.md) | Receives postback events (buttons, links) |
| [`IPostBackDataHandler`](IPostBackDataHandler.md) | Processes postback data (inputs, checkboxes) |
| [`IPageStatePersister`](IPageStatePersister.md) | Pluggable page state storage strategy |

## Page State

[`TPageStateFormatter`](TPageStateFormatter.md) serializes, HMAC-signs, compresses, encrypts, and restores page state (limits restore to `MaxStateSize`; no objects without HMAC validation). Persisters: [`TPageStatePersister`](TPageStatePersister.md) (default; hidden `PRADO_PAGESTATE` field), [`TSessionPageStatePersister`](TSessionPageStatePersister.md) (PHP session, FIFO history, HMAC-prefixed), [`TCachePageStatePersister`](TCachePageStatePersister.md) (cache backend, token on the client).

## Render Filtering

[`IFilterRenderable`](IFilterRenderable.md), [`TFilterRenderableTrait`](Traits/TFilterRenderableTrait.md), and [`TRenderFilterParameter`](TRenderFilterParameter.md).

## Control Lifecycle (Page Request)

**GET:** `onPreInit` → `initRecursive` → `onInitComplete` → `onPreLoad` → `loadRecursive` → `onLoadComplete` → `preRenderRecursive` → `onPreRenderComplete` → `savePageState` → `onSaveStateComplete` → `renderControl` → `unloadRecursive`

**POST (Postback):** Same as GET, plus `loadPageState` and `processPostData` before `onPreLoad`, and after `loadRecursive`: `processPostData` → `raiseChangedEvents` → `raisePostBackEvent`

**Callback (AJAX):** Same as POST except: `processCallbackEvent` instead of `raisePostBackEvent`; renders via `renderCallbackResponse` (callback response, not full HTML).

## Gotchas

- **Auto-generated IDs** — Controls without explicit `ID` get `ctl0`, `ctl1`, … These change when controls are added/removed; never rely on auto-IDs in client-side JS.
- **`INamingContainer`** — Child control client IDs are prefixed: `parentId_childId`; UniqueIDs are joined with the configured separator (`$` by default). This affects jQuery selectors — use `$('#<%=$control->ClientID%>')` in templates.
- **Viewstate size** — Viewstate is serialized into the page. Disable it (`EnableViewState=false`) on controls that don't need it to reduce page weight.
- **Page state security** — Page state is HMAC-signed by `TSecurityManager`. Tampering causes a 400 `THttpException`. Encryption is optional but recommended.
- **`TTemplateControl` caching** — Templates are parsed once and cached per class. Changes to `.tpl` files require cache clearing in production.
