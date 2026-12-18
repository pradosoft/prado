# Web/UI/WebControls/INDEX.md

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / **`WebControls`**

## Purpose

Standard HTML input, layout, data display, and validation controls for the Prado framework. These are the non-AJAX controls; see `ActiveControls/` for AJAX variants and `JuiControls/` for jQuery UI wrappers.

## Base Classes

- **[`TWebControl`](TWebControl.md)** — Base for all WebControls. Adds HTML attribute management (style, CSS class, AccessKey, TabIndex, ToolTip, `Attributes`) and standard HTML rendering helpers. Extends `TControl`.
- **[`TI18NWebControl`](TI18NWebControl.md)** — `TWebControl` plus `TI18NControlTrait`: `Culture` and `Charset` properties. @since 4.3.3
- **[`THtmlElement`](THtmlElement.md)** — `TWebControl` with a configurable `TagName` (see Semantic HTML5 Controls).
- **[`TWebControlDecorator`](TWebControlDecorator.md)** / **[`TWebControlAdapter`](TWebControlAdapter.md)** — Inject HTML around a control's output, or adapt its rendering, without subclassing.
- **[`TContent`](TContent.md)** / **[`TContentPlaceHolder`](TContentPlaceHolder.md)** — Master page content injection. `TContent` blocks are injected into matching `TContentPlaceHolder` elements in the master template.
- **Styles** — [`TStyle`](TStyle.md) (implements [`IStyleable`](IStyleable.md); see Style Classes) and [`TFont`](TFont.md).

## Subdirectories

| Directory | Purpose |
|---|---|
| [`assets/`](assets/INDEX.md) | Static assets published to the web by `TAssetManager` |

## Input Controls

| Class | HTML | Key Properties / Events |
|---|---|---|
| [`TButton`](TButton.md) | `<input type="submit">` or `<button>` | `ButtonType`, `ButtonTag`, `CausesValidation`, `ValidationGroup`, `OnClick`, `OnCommand` |
| [`TLinkButton`](TLinkButton.md) | `<a>` with postback | Same as TButton |
| [`TImageButton`](TImageButton.md) | `<input type="image">` | Sends x,y coordinates; `OnClick` with [`TImageClickEventParameter`](TImageClickEventParameter.md) |
| [`TTextBox`](TTextBox.md) | `<input>` / `<textarea>` | `TextMode` ([`TTextBoxMode`](TTextBoxMode.md)), `MaxLength`, `ReadOnly`, `AutoPostBack`, `SafeText` |
| [`TCheckBox`](TCheckBox.md) | `<input type="checkbox">` | `Checked`, `TextAlign`, `AutoPostBack`, `OnCheckedChanged` |
| [`TRadioButton`](TRadioButton.md) | `<input type="radio">` | `GroupName`, `Checked`, `AutoPostBack`, `OnCheckedChanged` |
| [`TDropDownList`](TDropDownList.md) | `<select>` | `SelectedIndex`, `SelectedValue`, `Items` ([`TListItemCollection`](TListControl.md)), `AutoPostBack` |
| [`TListBox`](TListBox.md) | `<select multiple>` | `SelectionMode` ([`TListSelectionMode`](TListSelectionMode.md)), `Rows` |
| [`TCheckBoxList`](TCheckBoxList.md) | multiple checkboxes ([`TCheckBoxItem`](TCheckBoxItem.md)) | `RepeatLayout`, `RepeatColumns`, `RepeatDirection` |
| [`TRadioButtonList`](TRadioButtonList.md) | multiple radios ([`TRadioButtonItem`](TRadioButtonItem.md)) | Same as TCheckBoxList; single selection |
| [`TBulletedList`](TBulletedList.md) | `<ul>` / `<ol>` | `BulletStyle` ([`TBulletStyle`](TBulletStyle.md)), `DisplayMode` ([`TBulletedListDisplayMode`](TBulletedListDisplayMode.md)), `OnClick` |
| [`TFileUpload`](TFileUpload.md) | `<input type="file">` | `Multiple`, `HasFile`, `FileName`, `FileSize`, `FileType`, `LocalName`; `saveAs()`; items are [`TFileUploadItem`](TFileUploadItem.md) |
| [`THiddenField`](THiddenField.md) | `<input type="hidden">` | `Value`, `OnValueChanged` |
| [`TSlider`](TSlider.md) | track + handle | `MinValue`, `MaxValue`, `StepSize`, `Value`; client events via [`TSliderClientScript`](TSliderClientScript.md); [`TSliderDirection`](TSliderDirection.md) |
| [`TColorPicker`](TColorPicker.md) | text box + HSB picker | `Mode` ([`TColorPickerMode`](TColorPickerMode.md)); [`TColorPickerClientSide`](TColorPickerClientSide.md) |
| [`TDatePicker`](TDatePicker.md) | text box or drop-downs + popup calendar | `DateFormat`, `Mode`, `DateInputMode`; [`TDatePickerMode`](TDatePickerMode.md), [`TDatePickerInputMode`](TDatePickerInputMode.md), [`TDatePickerPositionMode`](TDatePickerPositionMode.md), [`TDatePickerClientScript`](TDatePickerClientScript.md) |
| [`TKeyboard`](TKeyboard.md) | on-screen keyboard | Virtual keyboard bound to a control |
| [`TRatingList`](TRatingList.md) | star/block rating | Radio list with JS rating |
| [`THtmlArea`](THtmlArea.md) / [`THtmlArea5`](THtmlArea5.md) | TinyMCE editor | `TTextBox` subclasses; `THtmlArea5` wraps TinyMCE 5 |

## Display Controls

| Class | HTML | Key Properties |
|---|---|---|
| [`TLabel`](TLabel.md) | `<label>` or `<span>` | `Text`, `ForControl` |
| [`TImage`](TImage.md) | `<img>` | `ImageUrl`, `AlternateText`, `ImageAlign` |
| [`TDot`](TDot.md) | `<img>` or inline `<svg>` | SVG status dot; `Color`, `Size`, `Flat`, `PublishStyle`; `AlternateText` names an inline dot (@since 4.3.3) |
| [`TImageMap`](TImageMap.md) | `<img>` + `<map>` | `HotSpots` ([`THotSpotCollection`](THotSpotCollection.md) of [`TRectangleHotSpot`](TRectangleHotSpot.md), [`TCircleHotSpot`](TCircleHotSpot.md), [`TPolygonHotSpot`](TPolygonHotSpot.md)); [`THotSpot`](THotSpot.md), [`THotSpotMode`](THotSpotMode.md), [`TImageMapEventParameter`](TImageMapEventParameter.md) |
| [`TGravatar`](TGravatar.md) | `<img>` | Gravatar image from an e-mail address |
| [`TCaptcha`](TCaptcha.md) | `<img>` | Server-generated CAPTCHA image; validated by [`TCaptchaValidator`](TCaptchaValidator.md) |
| [`THyperLink`](THyperLink.md) | `<a>` | `NavigateUrl`, `Text`, `ImageUrl`, `Target` |
| [`TLiteral`](TLiteral.md) | raw text | `Text` (not HTML-encoded by default), `Encode` |
| [`TExpression`](TExpression.md) / [`TStatements`](TStatements.md) | evaluated PHP | Inline expression / statements |
| [`TPanel`](TPanel.md) | `<div>` or `<span>` | `DefaultButton`, `GroupingText`, `Direction`, `ScrollBars` |
| [`TPlaceHolder`](TPlaceHolder.md) | (none) | Invisible container for dynamic child controls |
| [`TTable`](TTable.md) | `<table>` | `Rows` ([`TTableRowCollection`](TTableRowCollection.md)); [`TTableRow`](TTableRow.md) → [`TTableCell`](TTableCell.md) / [`TTableHeaderCell`](TTableHeaderCell.md) ([`TTableCellCollection`](TTableCellCollection.md)); [`TTableHeaderRow`](TTableHeaderRow.md), [`TTableFooterRow`](TTableFooterRow.md); [`TTableRowSection`](TTableRowSection.md), [`TTableGridLines`](TTableGridLines.md), [`TTableCaptionAlign`](TTableCaptionAlign.md), [`TTableHeaderScope`](TTableHeaderScope.md) |
| [`TInlineFrame`](TInlineFrame.md) | `<iframe>` | `FrameUrl`; [`TInlineFrameAlign`](TInlineFrameAlign.md), [`TInlineFrameScrollBars`](TInlineFrameScrollBars.md) |
| [`TDataSize`](TDataSize.md) | label | Human-readable byte size |
| [`TPageLoadTime`](TPageLoadTime.md) | label | Page generation time |
| [`TConditional`](TConditional.md) | (conditional) | `Condition` PHP expression; renders `TrueTemplate` or `FalseTemplate` |
| [`TTextHighlighter`](TTextHighlighter.md) / [`TMarkdown`](TMarkdown.md) / [`TSafeHtml`](TSafeHtml.md) | text processors | Syntax-highlighted code, Markdown to HTML, sanitized HTML ([`TTextProcessor`](TTextProcessor.md) base) |
| [`TJavascriptLogger`](TJavascriptLogger.md) | `<div>` | Client-side log console toggled with ALT+`ToggleKey` |
| [`TXmlTransform`](TXmlTransform.md) | XSLT output | Applies an XSL stylesheet to XML |
| [`TOutputCache`](TOutputCache.md) | cached output | Caches rendered children; [`TOutputCacheCalculateKeyEventParameter`](TOutputCacheCalculateKeyEventParameter.md), [`TOutputCacheCheckDependencyEventParameter`](TOutputCacheCheckDependencyEventParameter.md), [`TOutputCacheTextWriterMulti`](TOutputCacheTextWriterMulti.md) |
| [`TFlushOutput`](TFlushOutput.md) | (none) | Flushes the output buffer when rendered |

## Page Head Controls

| Class | Purpose |
|---|---|
| [`THead`](THead.md) | `<head>`: `Title`, `BaseUrl`, `ShortcutIcon`, `MetaTags` ([`TMetaTagCollection`](TMetaTagCollection.md) of [`TMetaTag`](TMetaTag.md)) |
| [`TStyleSheet`](TStyleSheet.md) | Stylesheet link and inline CSS |
| [`TClientScript`](TClientScript.md) | Registers bundled Prado client scripts |

## Layout & Multi-View Controls

| Class | Purpose |
|---|---|
| [`TMultiView`](TMultiView.md) / [`TView`](TView.md) | Shows one child `TView` at a time; `ActiveViewIndex` ([`TViewCollection`](TViewCollection.md)) |
| [`TWizard`](TWizard.md) | Multi-step wizard; steps are [`TWizardStep`](TWizardStep.md), [`TCompleteWizardStep`](TCompleteWizardStep.md), [`TTemplatedWizardStep`](TTemplatedWizardStep.md) in a [`TWizardStepCollection`](TWizardStepCollection.md); [`TWizardStepType`](TWizardStepType.md), [`TWizardNavigationButtonType`](TWizardNavigationButtonType.md), [`TWizardNavigationButtonStyle`](TWizardNavigationButtonStyle.md), [`TWizardNavigationEventParameter`](TWizardNavigationEventParameter.md); templates [`TWizardNavigationTemplate`](TWizardNavigationTemplate.md), [`TWizardStartNavigationTemplate`](TWizardStartNavigationTemplate.md), [`TWizardStepNavigationTemplate`](TWizardStepNavigationTemplate.md), [`TWizardFinishNavigationTemplate`](TWizardFinishNavigationTemplate.md), [`TWizardSideBarTemplate`](TWizardSideBarTemplate.md), [`TWizardSideBarListItemTemplate`](TWizardSideBarListItemTemplate.md); container [`TWizardNavigationContainer`](TWizardNavigationContainer.md) |
| [`TAccordion`](TAccordion.md) | Animated expand/collapse panels of [`TAccordionView`](TAccordionView.md) ([`TAccordionViewCollection`](TAccordionViewCollection.md)); JS `accordion` |
| [`TTabPanel`](TTabPanel.md) | Tabbed views of [`TTabView`](TTabView.md) ([`TTabViewCollection`](TTabViewCollection.md)); JS `tabpanel` |

## Data Controls

| Class | Purpose |
|---|---|
| [`TDataBoundControl`](TDataBoundControl.md) → [`TBaseDataList`](TBaseDataList.md) | Data source binding and paging base classes; sources implement [`IDataSource`](IDataSource.md) ([`TDataSourceControl`](TDataSourceControl.md), [`TDataSourceView`](TDataSourceView.md), [`TDataSourceSelectParameters`](TDataSourceSelectParameters.md), [`TReadOnlyDataSource`](TReadOnlyDataSource.md), [`TReadOnlyDataSourceView`](TReadOnlyDataSourceView.md)) |
| [`TDataGrid`](TDataGrid.md) | Tabular display with paging/sorting/editing. Columns: [`TBoundColumn`](TBoundColumn.md), [`TButtonColumn`](TButtonColumn.md), [`TCheckBoxColumn`](TCheckBoxColumn.md), [`TDropDownListColumn`](TDropDownListColumn.md), [`TEditCommandColumn`](TEditCommandColumn.md), [`THyperLinkColumn`](THyperLinkColumn.md), [`TLiteralColumn`](TLiteralColumn.md), [`TTemplateColumn`](TTemplateColumn.md) (base [`TDataGridColumn`](TDataGridColumn.md), [`TDataGridColumnCollection`](TDataGridColumnCollection.md)). Items: [`TDataGridItem`](TDataGridItem.md), [`TDataGridItemCollection`](TDataGridItemCollection.md), [`TDataGridItemRenderer`](TDataGridItemRenderer.md), [`TDataGridPager`](TDataGridPager.md) with [`TDataGridPagerStyle`](TDataGridPagerStyle.md), [`TDataGridPagerMode`](TDataGridPagerMode.md), [`TDataGridPagerButtonType`](TDataGridPagerButtonType.md), [`TDataGridPagerPosition`](TDataGridPagerPosition.md). Event parameters: [`TDataGridCommandEventParameter`](TDataGridCommandEventParameter.md), [`TDataGridItemEventParameter`](TDataGridItemEventParameter.md), [`TDataGridPageChangedEventParameter`](TDataGridPageChangedEventParameter.md), [`TDataGridPagerEventParameter`](TDataGridPagerEventParameter.md), [`TDataGridSortCommandEventParameter`](TDataGridSortCommandEventParameter.md) |
| [`TDataList`](TDataList.md) | Repeating item list with templates and `EditItemIndex`/`SelectedItemIndex`; [`TDataListItem`](TDataListItem.md), [`TDataListItemCollection`](TDataListItemCollection.md), [`TDataListItemRenderer`](TDataListItemRenderer.md), [`TDataListCommandEventParameter`](TDataListCommandEventParameter.md), [`TDataListItemEventParameter`](TDataListItemEventParameter.md) |
| [`TRepeater`](TRepeater.md) | Lightest-weight repeating container; no built-in editing or paging; [`TRepeaterItem`](TRepeaterItem.md), [`TRepeaterItemCollection`](TRepeaterItemCollection.md), [`TRepeaterItemRenderer`](TRepeaterItemRenderer.md), [`TRepeaterCommandEventParameter`](TRepeaterCommandEventParameter.md), [`TRepeaterItemEventParameter`](TRepeaterItemEventParameter.md) |
| [`TPager`](TPager.md) | Pager UI for a data-bound control; [`TPagerMode`](TPagerMode.md), [`TPagerButtonType`](TPagerButtonType.md), [`TPagerPageChangedEventParameter`](TPagerPageChangedEventParameter.md) |
| Item renderers | [`IItemDataRenderer`](IItemDataRenderer.md), [`TDataRenderer`](TDataRenderer.md), [`TItemDataRenderer`](TItemDataRenderer.md), [`TListItemType`](TListItemType.md) |
| List controls | [`TListControl`](TListControl.md) base of `TDropDownList`, `TListBox`, `TCheckBoxList`, `TBulletedList`; [`TListItem`](TListItem.md), [`IListControlAdapter`](IListControlAdapter.md) |
| Repeat layout | [`TRepeatInfo`](TRepeatInfo.md), [`IRepeatInfoUser`](IRepeatInfoUser.md), [`TRepeatLayout`](TRepeatLayout.md), [`TRepeatDirection`](TRepeatDirection.md) |

## Validation Controls

All validators extend [`TBaseValidator`](TBaseValidator.md) (a `TLabel`). Shared properties: `ControlToValidate`, `ErrorMessage`, `Display` ([`TValidatorDisplayStyle`](TValidatorDisplayStyle.md)), `ValidationGroup`, `EnableClientScript`; client events through [`TValidatorClientSide`](TValidatorClientSide.md).

| Class | Validates |
|---|---|
| [`TRequiredFieldValidator`](TRequiredFieldValidator.md) | Field differs from `InitialValue` |
| [`TCompareValidator`](TCompareValidator.md) | Value matches another control or constant ([`TValidationCompareOperator`](TValidationCompareOperator.md), [`TValidationDataType`](TValidationDataType.md)) |
| [`TRangeValidator`](TRangeValidator.md) | Value within min/max ([`TRangeValidationDataType`](TRangeValidationDataType.md)) |
| [`TRegularExpressionValidator`](TRegularExpressionValidator.md) | Whole value matches a regex |
| [`TEmailAddressValidator`](TEmailAddressValidator.md) | Valid e-mail format |
| [`TCustomValidator`](TCustomValidator.md) | Custom server (and optional client) logic ([`TServerValidateEventParameter`](TServerValidateEventParameter.md)) |
| [`TDataTypeValidator`](TDataTypeValidator.md) | Value is an integer, float, date, or string |
| [`TListControlValidator`](TListControlValidator.md) | Selection count and required values of a list control |
| [`TCaptchaValidator`](TCaptchaValidator.md) | Input matches a `TCaptcha` |
| [`TReCaptcha2Validator`](TReCaptcha2Validator.md) | A `TReCaptcha2` response verified with Google |
| [`TReCaptchaValidator`](TReCaptchaValidator.md) | Deprecated; reCAPTCHA v1 |
| [`TValidationSummary`](TValidationSummary.md) | Displays all errors of a group; `DisplayMode` ([`TValidationSummaryDisplayMode`](TValidationSummaryDisplayMode.md)), `DisplayStyle` ([`TValidationSummaryDisplayStyle`](TValidationSummaryDisplayStyle.md)); [`TClientSideValidationSummaryOptions`](TClientSideValidationSummaryOptions.md) |

CAPTCHA controls: [`TReCaptcha2`](TReCaptcha2.md) (Google reCAPTCHA v2, an active panel) replaces the deprecated [`TReCaptcha`](TReCaptcha.md) (v1, retired by Google).

## Semantic HTML5 Controls (@since 4.3.3)

All extend [`THtmlElement`](THtmlElement.md). Each wraps the named HTML5 element with full `TWebControl` attribute support. The `TagName` property can be overridden via a theme or template.

| Class | Default Tag | HTML5 Semantic Meaning |
|---|---|---|
| [`TArticle`](TArticle.md) | `article` | Self-contained composition (blog post, news article) |
| [`TAside`](TAside.md) | `aside` | Tangentially related content; sidebar |
| [`TFooter`](TFooter.md) | `footer` | Footer of nearest sectioning ancestor |
| [`THeader`](THeader.md) | `header` | Introductory content or navigational links |
| [`THeader1`](THeader1.md), [`THeader2`](THeader2.md), [`THeader3`](THeader3.md), [`THeader4`](THeader4.md), [`THeader5`](THeader5.md), [`THeader6`](THeader6.md) | `h1` – `h6` | Section headings |
| [`TMain`](TMain.md) | `main` | Dominant page content; one per document |
| [`TMark`](TMark.md) | `mark` | Highlighted or marked text |
| [`TNav`](TNav.md) | `nav` | Navigation links section |
| [`TSection`](TSection.md) | `section` | Generic thematic document section |

## Style Classes

[`TStyle`](TStyle.md) and its subclasses are CSS property objects applied through `getStyle()`: [`TPanelStyle`](TPanelStyle.md) (background image, scroll bars, direction, box shadow; [`TScrollBars`](TScrollBars.md), [`TContentDirection`](TContentDirection.md)), [`TTableStyle`](TTableStyle.md), [`TTableItemStyle`](TTableItemStyle.md), [`TDataGridPagerStyle`](TDataGridPagerStyle.md), [`TWizardNavigationButtonStyle`](TWizardNavigationButtonStyle.md). Supporting enumerations: [`THorizontalAlign`](THorizontalAlign.md), [`TVerticalAlign`](TVerticalAlign.md), [`TTextAlign`](TTextAlign.md), [`TDisplayStyle`](TDisplayStyle.md), [`TButtonType`](TButtonType.md), [`TButtonTag`](TButtonTag.md), [`TButtonColumnType`](TButtonColumnType.md), [`TTextBoxAutoCompleteType`](TTextBoxAutoCompleteType.md), [`TBulletedListEventParameter`](TBulletedListEventParameter.md).

## Conventions

- **`IPostBackEventHandler`** — Implement on controls that raise events from postback (buttons, links). `raisePostBackEvent($param)` is the handler.
- **`IPostBackDataHandler`** — Implement on input controls that receive posted values. `loadPostData()` reads the value; `raisePostDataChangedEvent()` fires if it changed. Since 4.3.3 the built-in handlers ignore non-scalar posted values (`name[]=x`) and out-of-range indexes instead of failing.
- **`AutoPostBack`** — Input controls with `AutoPostBack=true` submit the form via JavaScript on change. A corresponding JavaScript observer is registered by `TClientScriptManager`.
- **`ValidationGroup`** — Empty string validates all validators on the page. Non-empty groups are validated independently — useful for multiple forms on one page.
- **Control ID separator** — Names of composite controls (`TCheckBoxList`, `TRadioButton` groups, the `TDatePicker` drop-downs) use the configurable `TControl::getIdSeparator()` (default `$`) rather than a hard-coded `$`.
- **Output encoding** — URLs written into attributes by `THead`, `TTabView`, and `TAccordionView` are HTML-encoded. `TButton`, `TTabView`, and `TAccordionView` captions are written as HTML.
- **Style rendering** — `TStyle::getRenderStyleFields()` derives the CSS to render; a style's own fields are never changed by rendering.
- **`TDataGrid` columns** — Always define columns explicitly for production; `AutoGenerateColumns=true` is for prototyping only (no control over rendering, sorting, or editing).
- **Templates in data controls** — Must be set programmatically in `createColumnGroup()` / `createItemTemplate()` or via `.tpl` syntax. Templates cannot be changed after `initRecursive()`.
- **Deprecated in 4.3.3** — `TReCaptcha` and `TReCaptchaValidator` (reCAPTCHA v1 is retired), `TTextBoxMode::Datetime` (use `DatetimeLocal`), `TDatePicker::InputMode` (use `DateInputMode`), `TReCaptcha2::Response` (use `CaptchaResponse`), and the table/data-list alignment properties in favor of CSS.

## Subdirectory: `assets/`

Static assets published to the web by `TAssetManager`:

- **CSS:** `accordion.css`, `tabpanel.css`, `keyboard.css`, `TSlider/TSlider.css` — default styles for the corresponding controls.
- **Images:** `TSlider/TSliderHandleHorizontal.png`, `TSlider/TSliderHandleVertical.png`.
- **`captcha.php`** — Server-side CAPTCHA image generator for `TCaptcha`. Supports themes: `opaque_bubble`, `noisy`, `grid`, `scribble`, `morph`, `shadowed`. Requires `verase.ttf` (bundled). Validates a private key before rendering.
- **`verase.ttf`** — TrueType font for CAPTCHA rendering.

Override default control styles by setting the control's `CssUrl` property to a custom stylesheet; `'default'` selects the bundled one and `''` registers none (`TAccordion`, `TTabPanel`).

## Gotchas

- `TFileUpload` requires `enctype="multipart/form-data"` on the `TForm`; the control sets it during `onPreRender`.
- `TDataGrid` postback with sorting/paging raises `OnPageIndexChanged` / `OnSortCommand` — you must re-bind data in those handlers.
- `TValidationSummary` with `ShowMessageBox=true` uses a JavaScript `alert()` — avoid this in modern UIs.
- `TOutputCache` caches the rendered HTML; dynamic controls inside it will not update until the cache expires.
- `TConditional` evaluates the `Condition` PHP expression on every render; keep it lightweight.
- `TDatePicker` does not support `AutoPostBack` (it throws).
- `TReCaptcha2::validate()` contacts Google (`siteverify`) and consumes the token: call it once per submission.
