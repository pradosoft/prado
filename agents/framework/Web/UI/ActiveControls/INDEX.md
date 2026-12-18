# Web/UI/ActiveControls/INDEX.md

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / **`ActiveControls`**

## Purpose

AJAX-enabled controls for the Prado framework. ActiveControls trigger server-side processing via XMLHttpRequest callbacks instead of full-page form postbacks. The browser DOM is updated in place from the server's response.

## How Callbacks Work

1. User interacts with an ActiveControl (click, change, timer, etc.).
2. JavaScript (`ajax3.js`) sends an `XMLHttpRequest` to the server with `X-PRADO-CALLBACK` headers identifying the target control and parameters.
3. [`TActivePageAdapter`](TActivePageAdapter.md) intercepts the request: runs the normal page lifecycle but routes to `raiseCallbackEvent()` instead of `raisePostBackEvent()`.
4. The control's `raiseCallbackEvent()` handler executes server logic and optionally calls [`TCallbackClientScript`](TCallbackClientScript.md) methods to push DOM updates.
5. Response is sent via `X-PRADO-*` headers (not HTML body):
   - `X-PRADO-ACTIONS` — JSON array of client-side DOM commands
   - `X-PRADO-DATA` — arbitrary return data
   - `X-PRADO-PAGESTATE` — updated page state token
   - `X-PRADO-SCRIPTLIST` / `X-PRADO-STYLESHEET` — dynamic asset loading
6. JavaScript processes the response and applies updates without a page reload.

## Core Classes

- **[`IActiveControl`](IActiveControl.md)** — Interface: `getActiveControl()` returns a `TBaseActiveControl` or `TBaseActiveCallbackControl`.

- **[`ICallbackEventHandler`](ICallbackEventHandler.md)** — Extends `IActiveControl`. Interface: `raiseCallbackEvent(TCallbackEventParameter $param)`. Implement this on any control that should respond to AJAX callbacks.

- **[`TActiveControlAdapter`](TActiveControlAdapter.md)** — Wraps any control to add active/callback support. Instantiates `TBaseActiveControl` (or `TBaseActiveCallbackControl` for `ICallbackEventHandler` controls). Publishes the `ajax` script package. Tracks viewstate changes via `TCallbackPageStateTracker` to send only changed properties.

- **[`TBaseActiveControl`](TBaseActiveControl.md)** — Options holder (`TMap`). `setOption($name, $value)` / `getOption($name)`. `canUpdateClientSide()` returns `true` when: control initialized, not loading post data, is a callback request, `EnableUpdate=true`, and control is visible.

- **[`TBaseActiveCallbackControl`](TBaseActiveCallbackControl.md)** — Extends `TBaseActiveControl`. Adds `TCallbackClientSide` options and `CausesValidation`, `ValidationGroup`, `CallbackParameter`, and `CallbackOptions` (a [`TCallbackOptions`](TCallbackOptions.md) ID, found in the control's naming container and then each enclosing one) properties.

- **[`TActivePageAdapter`](TActivePageAdapter.md)** — `TPage` adapter. Intercepts callback requests. Handles `X-PRADO-*` response headers. Manages deferred control rendering. Traps errors into the callback error handler. Sends `X-PRADO-PAGESTATE` unless the target's `EnablePageStateUpdate` is false.

- **[`TCallbackClientScript`](TCallbackClientScript.md)** — Server-side API for client DOM updates, reached through `$page->getCallbackClient()`. Key methods:
  - `update($element, $html)` — Replace innerHTML; `replaceContent($element, $html)` — Replace element; `appendContent()` / `prependContent()` / `insertContentAfter()` / `insertContentBefore()` — Insert HTML; `remove($element)`
  - `setAttribute($control, $name, $value)` / `removeAttribute($control, $name)` (@since 4.3.3) — Set or remove an attribute
  - `setValue()`, `select()`, `check()`, `click()`, `setListItems()` — Input values and selections
  - `show()` / `hide()` / `toggle($element, $effect = null)` — Visibility; `addCssClass()` / `removeCssClass()` / `setStyle()`
  - `focus()` / `scrollTo()` — Focus and scroll
  - `jQuery()`, `callClientFunction()`, `evaluateScript()`, `appendScriptBlock()`, `raiseClientEvent()` — Run client code
  - `visualEffect()`, `fadeIn()`, `fadeOut()`, `slideDown()`, `juiEffect()`, and other effect methods
  - A redirect during a callback goes through [`TCallbackResponseAdapter`](TCallbackResponseAdapter.md), which delays it; [`TActivePageAdapter`](TActivePageAdapter.md) sends it as the `X-PRADO-REDIRECT` header.

- **[`TCallbackResponseAdapter`](TCallbackResponseAdapter.md)** — Overrides `THttpResponse` to send callback-specific headers instead of normal HTML.

- **[`TCallbackClientSide`](TCallbackClientSide.md)** — Stores client-side options: `OnSuccess`, `OnFailure`, `OnLoading`, `OnComplete` JavaScript handlers; `PostState`, `EnablePageStateUpdate`.

## Active Controls

| Class | Base Control | Notes |
|---|---|---|
| [`TActiveButton`](TActiveButton.md) | TButton | Callback on click |
| [`TActiveLinkButton`](TActiveLinkButton.md) | TLinkButton | Callback on click |
| [`TActiveImageButton`](TActiveImageButton.md) | TImageButton | Callback with x,y coordinates |
| [`TActiveCheckBox`](TActiveCheckBox.md) | TCheckBox | Callback on check/uncheck |
| [`TActiveRadioButton`](TActiveRadioButton.md) | TRadioButton | Callback on selection |
| [`TActiveCheckBoxList`](TActiveCheckBoxList.md) | TCheckBoxList | Callback on any item check change; items are [`TActiveCheckBoxListItem`](TActiveCheckBoxListItem.md) |
| [`TActiveRadioButtonList`](TActiveRadioButtonList.md) | TRadioButtonList | Callback on selection change; items are [`TActiveRadioButtonItem`](TActiveRadioButtonItem.md) |
| [`TActiveRatingList`](TActiveRatingList.md) | TRatingList | Star rating with callback |
| [`TActiveTextBox`](TActiveTextBox.md) | TTextBox | Callback on text change (with `AutoPostBack`) |
| [`TActiveHiddenField`](TActiveHiddenField.md) | THiddenField | Value updates during callback |
| [`TActiveDropDownList`](TActiveDropDownList.md) | TDropDownList | Callback on selection change |
| [`TActiveListBox`](TActiveListBox.md) | TListBox | Callback on selection change |
| [`TActiveLabel`](TActiveLabel.md), [`TActiveHyperLink`](TActiveHyperLink.md), [`TActiveImage`](TActiveImage.md) | TLabel, THyperLink, TImage | Properties update on the client during a callback |
| [`TActiveTableRow`](TActiveTableRow.md), [`TActiveTableCell`](TActiveTableCell.md) | TTableRow, TTableCell | With [`TActiveTableRowEventParameter`](TActiveTableRowEventParameter.md), [`TActiveTableCellEventParameter`](TActiveTableCellEventParameter.md) |
| [`TActivePanel`](TActivePanel.md) | TPanel | Container whose `render()` during a callback updates its HTML on the client |
| [`TActiveMultiView`](TActiveMultiView.md) | TMultiView | Active view switching |
| [`TActiveDataGrid`](TActiveDataGrid.md) | TDataGrid | Data grid with callback paging/sorting/editing; columns [`TActiveBoundColumn`](TActiveBoundColumn.md), [`TActiveButtonColumn`](TActiveButtonColumn.md), [`TActiveCheckBoxColumn`](TActiveCheckBoxColumn.md), [`TActiveDropDownListColumn`](TActiveDropDownListColumn.md), [`TActiveEditCommandColumn`](TActiveEditCommandColumn.md), [`TActiveHyperLinkColumn`](TActiveHyperLinkColumn.md), [`TActiveLiteralColumn`](TActiveLiteralColumn.md), [`TActiveTemplateColumn`](TActiveTemplateColumn.md); pager [`TActiveDataGridPager`](TActiveDataGridPager.md) with [`TActiveDataGridPagerEventParameter`](TActiveDataGridPagerEventParameter.md) |
| [`TActiveDataList`](TActiveDataList.md) | TDataList | Data list with callback editing |
| [`TActiveRepeater`](TActiveRepeater.md) | TRepeater | Repeater with callback support |
| [`TActivePager`](TActivePager.md) | TPager | Callback paging |
| [`TActiveFileUpload`](TActiveFileUpload.md) | TFileUpload | Async upload via hidden iframe; `OnFileUpload` event; token carried in [`TActiveFileUploadCallbackParams`](TActiveFileUploadCallbackParams.md); files are [`TActiveFileUploadItem`](TActiveFileUploadItem.md) |
| [`TActiveDatePicker`](TActiveDatePicker.md) | TDatePicker | Date picker with `OnCallback`; client script [`TActiveDatePickerClientScript`](TActiveDatePickerClientScript.md) |
| [`TActiveHtmlArea`](TActiveHtmlArea.md), [`TActiveHtmlArea5`](TActiveHtmlArea5.md) | THtmlArea, THtmlArea5 | TinyMCE editors with callback content updates |
| [`TInPlaceTextBox`](TInPlaceTextBox.md) | TActiveTextBox | Click-to-edit label; `LoadTextOnEdit` option |
| [`TActiveCustomValidator`](TActiveCustomValidator.md) | TCustomValidator | Server-side validation via callback; client side [`TActiveCustomValidatorClientSide`](TActiveCustomValidatorClientSide.md) |
| [`TCallback`](TCallback.md) | (no UI) | Basic callback handler invoked from client script; raises `OnCallback`; shared options in [`TCallbackOptions`](TCallbackOptions.md) |
| [`TTriggeredCallback`](TTriggeredCallback.md) | (no UI) | Base for triggered callbacks |
| [`TTimeTriggeredCallback`](TTimeTriggeredCallback.md) | (no UI) | Timer-based callback; `Interval`, `StartTimerOnLoad` |
| [`TValueTriggeredCallback`](TValueTriggeredCallback.md) | (no UI) | Polls a JS expression; fires callback when value changes |
| [`TEventTriggeredCallback`](TEventTriggeredCallback.md) | (no UI) | Fires callback on arbitrary DOM event |

## Support Classes

- **Client options / script:** [`TActiveClientScript`](TActiveClientScript.md), [`TCallbackClientSide`](TCallbackClientSide.md), [`TCallbackOptions`](TCallbackOptions.md), [`TActiveListItemCollection`](TActiveListItemCollection.md), [`TActiveListControlAdapter`](TActiveListControlAdapter.md).
- **Callback plumbing:** [`TCallbackEventParameter`](TCallbackEventParameter.md), [`TCallbackResponseAdapter`](TCallbackResponseAdapter.md), [`TCallbackResponseWriter`](TCallbackResponseWriter.md), [`TCallbackErrorHandler`](TCallbackErrorHandler.md), [`TInvalidCallbackException`](TInvalidCallbackException.md).
- **State diffing (sent to the client by `TCallbackPageStateTracker`):** [`TCallbackPageStateTracker`](TCallbackPageStateTracker.md), [`TViewStateDiff`](TViewStateDiff.md) (base), [`TScalarDiff`](TScalarDiff.md), [`TStyleDiff`](TStyleDiff.md), [`TMapCollectionDiff`](TMapCollectionDiff.md). `TMapCollectionDiff` reports a removed attribute as a null value, which the tracker turns into a client-side attribute removal (@since 4.3.3).

## Conventions

- **Implement `ICallbackEventHandler`** on any new active control. The `raiseCallbackEvent()` method is the server-side callback handler.
- **Use `TActiveControlAdapter`** (not subclassing) to add active behavior to existing controls. The adapter pattern keeps controls decoupled from the callback mechanism.
- **`canUpdateClientSide()`** — always check this before calling `TCallbackClientScript` methods to avoid updating the DOM during non-callback requests.
- **`TCallbackPageStateTracker`** — tracks which viewstate properties changed during a callback. Only changed properties are sent to the client, minimizing payload.
- **Client-side class** — the JavaScript counterpart lives in `framework/Web/Javascripts/source/prado/activecontrols/activecontrols3.js` under `Prado.WebUI.<ClassName>`.

## Gotchas

- Callbacks run the **full page lifecycle** (init, load, etc.) — ensure event handlers are idempotent.
- `TActivePageAdapter` suppresses normal HTML rendering; only `X-PRADO-*` headers are sent. Do not `echo` from callback handlers.
- `TTimeTriggeredCallback` keeps firing while the page is open — always implement server-side guards against runaway callbacks.
- `TActiveFileUpload` uses a hidden iframe (not XHR) for upload; progress tracking is limited.
