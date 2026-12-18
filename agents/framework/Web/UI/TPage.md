# Web/UI/TPage

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TPage`**

## Class Info
**Location:** `framework/Web/UI/TPage.php`
**Namespace:** `Prado\Web\UI`
**Extends:** [`TTemplateControl`](./TTemplateControl.md)

## Overview
TPage is the base class for all web pages. [TPageService](../Services/TPageService.md) creates the page and calls `run($writer)`, which drives the page lifecycle for a normal GET, a postback, or a callback. The page owns the `TForm`, the validator list, the theme and style sheet theme, the [TClientScriptManager](./TClientScriptManager.md), the page state persister, and post data processing. `getAutoGlobalListen()` returns `true`, so `fx` events declared on a page are heard.

## Request Modes
`run()` detects the mode and dispatches:
- **Normal request** (`processNormalRequest()`): `onPreInit` → `initRecursive` → `onInitComplete` → `onPreLoad` → `loadRecursive` → `onLoadComplete` → `preRenderRecursive` → `onPreRenderComplete` → `savePageState` → `onSaveStateComplete` → `renderControl` → `unloadRecursive`.
- **Postback** (`processPostBackRequest()`): the request carries `PRADO_PAGESTATE` or `PRADO_POSTBACK_TARGET`. After `onInitComplete` it runs `loadPageState`, `processPostData` (before load), `onPreLoad`, `loadRecursive`, `processPostData` (rest), `raiseChangedEvents`, `raisePostBackEvent`, then the same tail as a normal request.
- **Callback** (`processCallbackRequest()`): a postback that also carries `PRADO_CALLBACK_TARGET`. It installs a [TActivePageAdapter](./ActiveControls/TActivePageAdapter.md), decodes the JSON callback parameter and (when the charset is not UTF-8) the posted data, then runs like a postback but calls the adapter's `processCallbackEvent()` instead of `raisePostBackEvent()` and `renderCallbackResponse()` instead of `renderControl()`.

`getIsPostBack()` and `getIsCallback()` report the mode.

## Constants
- `FIELD_POSTBACK_TARGET` (`PRADO_POSTBACK_TARGET`), `FIELD_POSTBACK_PARAMETER`, `FIELD_PAGESTATE` (`PRADO_PAGESTATE`), `FIELD_CALLBACK_TARGET`, `FIELD_CALLBACK_PARAMETER`: system post fields, skipped when posted data is distributed to controls.
- `FIELD_LASTFOCUS` (`PRADO_LASTFOCUS`): deprecated since 4.3.3; no client script posts it and the page ignores it.
- `DEFAULT_MAX_STATE_SIZE` = 4194304 (4 MiB) (@since 4.3.3).

## Properties

| Property | Description |
|---|---|
| `Form` ([TForm](./TForm.md)) | The page form; a second `setForm()` throws `page_form_duplicated` |
| `Head` ([THead](./WebControls/THead.md)) | Page head; a second `setHead()` throws `page_head_duplicated`. A title set earlier moves to the head |
| `Title` | Page title; stored on the head, or held until a head is set |
| `Theme` / `StyleSheetTheme` ([TTheme](./TTheme.md)) | Set by name (resolved through [TThemeManager](./TThemeManager.md) on first read) or as a theme object |
| `ClientScript` ([TClientScriptManager](./TClientScriptManager.md)) | Lazily created from the service's `ClientScriptManagerClass`; a class that is not a `TClientScriptManager` (aliases are resolved) throws `THttpException(404, 'page_csmanagerclass_invalid')` |
| `ClientSupportsJavaScript` (bool, true) | When false, controls generate no JavaScript |
| `PagePath` | The requested page path |
| `StatePersisterClass` / `StatePersister` | [TPageStatePersister](./TPageStatePersister.md) by default; must implement [IPageStatePersister](./IPageStatePersister.md) (`page_statepersister_invalid`) |
| `EnableStateValidation` (true) | HMAC validation of the page state. Unvalidated state is restored without its objects, since the client controls it |
| `EnableStateEncryption` (false) | Encrypt the page state |
| `EnableStateCompression` (true) | Compress the page state |
| `EnableStateIGBinary` (true) | Use igbinary when available; igbinary serializes only HMAC-validated state |
| `MaxStateSize` (int, 4 MiB) | @since 4.3.3: the largest page state, in bytes, restored; 0 or less for no limit |
| `ClientState` / `RequestClientState` | State string kept on the client; the state posted back |
| `CallbackClient`, `CallbackEventTarget`, `CallbackEventParameter` | Callback helpers; they delegate to the page adapter |
| `PostBackEventTarget`, `PostBackEventParameter` | The control and parameter of the postback event |
| `IsValid` | Result of `validate()`; throws `page_isvalid_unknown` when `validate()` has not run |
| `InFormRender` | Whether rendering is inside the form |

`MaxStateSize` is measured after decryption and decompression and before the HMAC check. [TPageStateFormatter](./TPageStateFormatter.md) stops decompressing at the limit and rejects the state as corrupted, which blocks a decompression bomb in the state field. A page with a large state raises the limit, or its next postback fails. A numeric string is accepted.

## Methods

### Validation
- `getValidators($validationGroup = null): TList`: all registered validators, or the validators of a group (an empty group name returns all).
- `validate($validationGroup = null)`: validates all validators, or only the group's. It returns nothing; read `getIsValid()` afterwards.

### Focus
- `setFocus($value)`: a control or an element ID. `endFormRender()` registers the focus with the client script manager: a [TControl](./TControl.md) registers its client ID only when it is visible, an ID string is registered as is. The page no longer registers focus from the posted `PRADO_LASTFOCUS` field.

### Post data and rendering
- `registerRequiresPostData($control)`: registers a control (or its unique ID) that must load post data in the next postback even without a posted value, such as an unchecked check box.
- `beginFormRender($writer)`, `endFormRender($writer)`, `ensureRenderInForm($control)`: called by `TForm`.
- `applyControlSkin($control)`, `applyControlStyleSheet($control)`: apply the theme and style sheet theme skins to a control.
- `registerCachingAction()`, `getCachingStack()`: used by `TOutputCache`.
- `flushWriter()`: writes the buffered output to the response.

### Page state
- `loadPageState()` and `savePageState()` (protected) load and save through the state persister; `saveState()` and `loadState()` keep the list of controls that require post data in the view state.

### Events
`onPreInit`, `onInitComplete`, `onPreLoad`, `onLoadComplete`, `onPreRenderComplete`, `onSaveStateComplete`. `onPreRenderComplete` registers the style sheet and JavaScript files of the theme and the style sheet theme with the client script manager (the CSS media type comes from the `xxx.media.css` file name or the `dyCssMediaType` behavior event), and throws `page_head_required` when the client scripts need a head and the page has none.

## Usage
```php
class Home extends TPage
{
    public function onLoad($param)
    {
        parent::onLoad($param);
        if (!$this->IsPostBack) {
            $this->Title = 'Home';
            $this->setFocus($this->Username);
        }
    }

    public function save($sender, $param)
    {
        $this->validate('Account');
        if ($this->IsValid) {
            // ...
        }
    }
}
```

## Change Log

- 4.3.3 — `endFormRender()` no longer registers focus from the posted `PRADO_LASTFOCUS` field, which it wrote unencoded into page JavaScript (#1368); it registers no focus for an invisible control.
- 4.3.3 — `getClientScript()` accepts an aliased short `ClientScriptManagerClass` name.
- 4.3.3 — Page state decompression stops at `MaxStateSize` (#1701).
