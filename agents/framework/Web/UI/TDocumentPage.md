# Web/UI/TDocumentPage

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TDocumentPage`**

## Class Info
**Location:** `framework/Web/UI/TDocumentPage.php`
**Namespace:** `Prado\Web\UI`
**Since:** 4.4.0

## Overview
A [TPage](./TPage.md) that renders an HTML document from a template outside a page service: in a web request, a cron task, or the shell. `renderDocument()` runs `processNormalRequest()` once into a `TTextWriter` and returns `processDocument()` of the HTML. The template comes from the class's `.tpl` file ([TTemplateControl](./TTemplateControl.md) `resolveTemplateManager()`), or from `setTemplate()` with `TTemplateManager::getTemplateByFileName()`. MasterClass, template controls, themes, repeaters, and `TForm` work as on a web page.

## API

| Member | Behavior |
|---|---|
| constructor | view state, client JavaScript, and state validation off |
| `renderDocument(): string` | pushes the page on the current-document stack, runs the life cycle, pops in `finally`; a second call throws `documentpage_rendered` (`TInvalidOperationException`) |
| `protected processDocument(string $html): string` | applies `InlineStyles` with [TStyleSheetInliner](../Javascripts/TStyleSheetInliner.md); the hook for a subclass |
| `publishFilePath($fullPath, $checkTimestamp)` | calls `publishDocumentFile($this->getPublishStyle(), ...)` |
| `protected publishDocumentFile(string $style, $fullPath, $checkTimestamp)` | `Embed`: `data:` URI, a directory throws `documentpage_embed_invalid`; `Url` and others: `TApplicationComponent::publishFilePath()` joined to `AbsoluteUrl`, an absolute URL kept; no `AbsoluteUrl` throws `documentpage_absoluteurl_required` |
| `PublishStyle` | default `Url`; `TPropertyValue::ensureEnum()` against `getPublishStyleClass()` |
| `protected getPublishStyleClass(): string` | [TDocumentPublishStyle](./TDocumentPublishStyle.md); a subclass returns a subclass to add styles |
| `AbsoluteUrl` | `?string`, trailing `/` trimmed, `''` is null |
| `InlineStyles` | `bool`, default false |
| `static getCurrentDocument(): ?TDocumentPage` | the innermost document in `renderDocument()`; null outside |
| `onPreRenderComplete()` | `ensureDocumentControls()`, raises `OnPreRenderComplete`, then writes the Theme and StyleSheetTheme CSS into `THead` as one `<style>` per media type (`media` from `TPage::getCssMediaType()`); registers no `<link>` or script |
| `protected ensureDocumentControls(TControl)` | `IActiveControl`, `ICallbackEventHandler`, `IPostBackEventHandler`, `IPostBackDataHandler` throw `documentpage_control_unsupported` |

Neutralized: `getAutoGlobalListen()` (false), `run()` (no-op), `getIsPostBack()`, `getIsCallback()`, `getPostBackEventTarget()`, `getPostBackEventParameter()`, `validate()`, `getIsValid()` (true), `saveState()`, `loadState()`, `loadPageState()`, `savePageState()`, `processPostData()`, `ensureRenderInForm()`. `beginFormRender()` and `endFormRender()` only track `getInFormRender()`, so a `TForm` renders without `PRADO_PAGESTATE` or the CSRF field.

## Publish routing

Every file reaches `publishFilePath()` of the page:

| Origin | Route |
|---|---|
| a control, `publishAsset()`, content or mixed `<%~ %>` | [TControl::publishFilePath()](./TControl.md) delegates to the page |
| attribute-only `Prop=<%~ f %>` | [TTemplate](./TTemplate.md) `configureProperty()` uses the page resolved in `instantiateIn()` |
| an item template instantiated before it is attached (`TRepeater::createItem()`) | `instantiateIn()` falls back to `getCurrentDocument()` |

## Without a web request

These read request data or need configuration:
- `TThemeManager` and `TAssetManager` need an explicit `BasePath` and `BaseUrl`.
- `<%/ %>` reads the URL of the request.
- The `action` of a `TForm` reads the request URI.
- A registered style sheet renders as a relative `<link>` with the request's CSP nonce.
- Embedded theme CSS keeps its relative `url()` references.
- `TOutputCache` vary-by keys read the request and session.

## Accessibility

Audited once (4.4.0). The page adds only `<style>` elements in the head. It changes no markup, role, label, or attribute of the rendered controls, and keeps `THead`'s `<title>`. The accessibility of a document is that of its template and controls. `InlineStyles` copies declarations only; a template that hides content with CSS stays hidden for screen readers as in a browser.

## Subclasses

A subclass such as a mail body adds its own directives in a `TTemplate` subclass, turns `InlineStyles` on, transforms the HTML in `processDocument()`, and adds a publish style, such as `Attachment` (`cid:`), through `getPublishStyleClass()` and `publishDocumentFile()`.

## Tests
- `tests/unit/Web/UI/TDocumentPageTest.php` with fixtures in `tests/unit/Web/UI/Fixtures/`
- Routing: `TControlTest`, `TTemplateInstantiateInTest`
