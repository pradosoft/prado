# Web/UI/SUMMARY.md

Core UI component system: control hierarchy, template engine, page lifecycle, page state, theming, render filtering, and client-side script/style management. Subdirectories: `ActiveControls/` (callbacks), `JuiControls/` (jQuery UI), `Traits/`, `WebControls/`.

## Classes

- **`TControl`** — Base class for all UI components; manages control tree, ID management (configurable UniqueID separator, `$` default), visibility, enabled state, viewstate/controlstate, databinding, init bindings (`<%! %>`), and lifecycle states.

- **`TPage`** — Root control and page container; manages form postback/callback processing, validator collection, theme/skin application, page state serialization (`MaxStateSize` cap), `TClientScriptManager`.

- **`TTemplateControl`** / **`TTemplateControlInheritable`** — Base for controls using `.tpl` template files; support master pages and `TContentPlaceHolder`/`TContent` pairs.

- **`TTemplate`** / **`TSkinTemplate`** / **`TTemplateManager`** — Parse `.page`/`.tpl`/`.skin` syntax: `<com:ClassName>`, `<prop:PropertyName>`, `<%@ %>`, `<%= %>`, `<%# %>`, `<%! %>`, `<%~ %>`, `<%$ %>`, `<%[ ]%>`, `<%/ %>`, `<!--- --->`; load and cache templates.

- **`TForm`** — Renders HTML `<form>` tag; integrates with `TClientScriptManager`; property: `DefaultButton`.

- **`TClientScriptManager`** — Manages all page-level JavaScript and CSS; provides script package dependency resolution.

- **`TThemeManager`** / **`TTheme`** — Theme management; `TTheme` applies property values (skins) from `.skin` files.

- **`TPageStateFormatter`**, **`TPageStatePersister`**, **`TSessionPageStatePersister`**, **`TCachePageStatePersister`** — Page state formatting and storage.

- **`TControlAdapter`** — Adapter pattern for customizing rendering or behavior of a control without subclassing.

- **`THtmlWriter`** — Writes HTML tags and attributes with proper encoding.

- **`TRenderFilterParameter`**, **`TModuleView`**, **`TWebColor`** — Render-output filtering parameter, conditional module view, CSS color constants (all @since 4.3.x; `TWebColors` is deprecated).

- Smaller classes: `TCompositeControl`, `TCompositeLiteral`, `TControlCollection`, `TEmptyControlCollection`, `TEventContent`, `TBroadcastEventParameter`, `TCommandEventParameter`, `TClientSideOptions`.
