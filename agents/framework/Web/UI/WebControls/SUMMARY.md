# Web/UI/WebControls/SUMMARY.md

Standard HTML input, layout, data display, and validation controls for the Prado framework.

## Classes

- **[`TWebControl`](TWebControl.md)** — Base for all WebControls; adds HTML attribute management (style, CSS class, AccessKey, TabIndex, ToolTip).

- **[`TWebControlDecorator`](TWebControlDecorator.md)** — Injects additional HTML before/after a WebControl's rendered output without subclassing.

- **[`TContent`](TContent.md)** / **[`TContentPlaceHolder`](TContentPlaceHolder.md)** — Master page content injection; `TContent` blocks injected into matching `TContentPlaceHolder`.

### Input Controls

- **[`TButton`](TButton.md)** — `<input type="submit">` or `<button>`; properties: `ButtonType`, `ButtonTag`, `CausesValidation`, `ValidationGroup`.

- **[`TLinkButton`](TLinkButton.md)** — `<a>` with postback; same properties as TButton.

- **[`TImageButton`](TImageButton.md)** — `<input type="image">`; sends x,y coordinates.

- **[`TTextBox`](TTextBox.md)** — `<input>` or `<textarea>`; properties: `TextMode`, `MaxLength`, `ReadOnly`, `AutoPostBack`.

- **[`TCheckBox`](TCheckBox.md)** / **[`TRadioButton`](TRadioButton.md)** — properties: `Checked`, `TextAlign`, `AutoPostBack`, `OnCheckedChanged`.

- **[`TDropDownList`](TDropDownList.md)** / **[`TListBox`](TListBox.md)** — properties: `SelectedIndex`, `SelectedValue`, `Items`.

- **[`TCheckBoxList`](TCheckBoxList.md)** / **[`TRadioButtonList`](TRadioButtonList.md)** — properties: `RepeatLayout`, `RepeatColumns`, `RepeatDirection`.

- **[`TFileUpload`](TFileUpload.md)** — methods: `HasFile`, `FileName`, `FileSize`, `SaveAs($path)`.

- **[`THiddenField`](THiddenField.md)** — properties: `Value`, `OnValueChanged`.

### Display Controls

- **[`TLabel`](TLabel.md)** — `<label>` or `<span>`; properties: `Text`, `ForControl`.

- **[`TImage`](TImage.md)** — `<img>`; properties: `ImageUrl`, `AlternateText`.

- **[`TDot`](TDot.md)** — SVG status dot as `<img>` or inline `<svg>`; properties: `Color`, `Size`, `Flat`, `PublishStyle`, `AlternateText` (@since 4.3.3).

- **[`THyperLink`](THyperLink.md)** — `<a>`; properties: `NavigateUrl`, `Text`, `Target`.

- **[`TLiteral`](TLiteral.md)** — raw text; property: `Text` (not HTML-encoded).

- **[`TPanel`](TPanel.md)** — `<div>` or `<span>`; properties: `DefaultButton`, `GroupingText`.

- **[`TPlaceHolder`](TPlaceHolder.md)** — invisible container for dynamic child controls.

- **[`TBulletedList`](TBulletedList.md)** — `<ul>` or `<ol>`; properties: `BulletStyle`, `DisplayMode`.

- **[`TTable`](TTable.md)** — `<table>`; `Rows` collection with `TTableRow` → `TTableCell` hierarchy.

- **[`TConditional`](TConditional.md)** — conditional rendering based on PHP expression.

- **[`THead`](THead.md)** / **[`TMetaTag`](TMetaTag.md)** / **[`TStyleSheet`](TStyleSheet.md)** — page head, meta tags, and stylesheet link.

### Semantic HTML5 Controls (@since 4.3.3)

- **[`TArticle`](TArticle.md)** / **[`TAside`](TAside.md)** / **[`TFooter`](TFooter.md)** / **[`THeader`](THeader.md)** / **[`TMain`](TMain.md)** / **[`TMark`](TMark.md)** / **[`TNav`](TNav.md)** / **[`TSection`](TSection.md)** — Each wraps its HTML5 element through [`THtmlElement`](THtmlElement.md); `THeader1`–`THeader6` render `h1`–`h6`. [`TI18NWebControl`](TI18NWebControl.md) is the I18N-aware base (`Culture`, `Charset`).

### Layout & Multi-View Controls

- **[`TMultiView`](TMultiView.md)** / **[`TView`](TView.md)** — Shows one child `TView` at a time; `ActiveViewIndex`.

- **[`TAccordion`](TAccordion.md)** / **[`TTabPanel`](TTabPanel.md)** / **[`TSlider`](TSlider.md)** / **[`TColorPicker`](TColorPicker.md)** / **[`TDatePicker`](TDatePicker.md)** / **[`TKeyboard`](TKeyboard.md)** / **[`TRatingList`](TRatingList.md)** — Widget controls with JS implementations.

### Data Controls

- **[`TDataGrid`](TDataGrid.md)** — Tabular display with paging/sorting/editing; column types: `TBoundColumn`, `TButtonColumn`, `TCheckBoxColumn`, `TDropDownListColumn`, `TEditCommandColumn`, `THyperLinkColumn`, `TLiteralColumn`, `TTemplateColumn`.

- **[`TDataList`](TDataList.md)** — Repeating item list with templates; `EditItemIndex` for inline editing.

- **[`TRepeater`](TRepeater.md)** — Flexible repeating container; template-driven, no built-in editing or paging.

- **[`TPager`](TPager.md)** — Paging UI for data-bound controls.

### Validation Controls

- **[`TBaseValidator`](TBaseValidator.md)** — Base class for all validators; properties: `ControlToValidate`, `ErrorMessage`, `Display`, `ValidationGroup`.

- **[`TRequiredFieldValidator`](TRequiredFieldValidator.md)** / **[`TCompareValidator`](TCompareValidator.md)** / **[`TRangeValidator`](TRangeValidator.md)** / **[`TRegularExpressionValidator`](TRegularExpressionValidator.md)** / **[`TCustomValidator`](TCustomValidator.md)** / **[`TEmailAddressValidator`](TEmailAddressValidator.md)** / **[`TDataTypeValidator`](TDataTypeValidator.md)** / **[`TListControlValidator`](TListControlValidator.md)** — Specific validation logic.

- **[`TCaptchaValidator`](TCaptchaValidator.md)** / **[`TReCaptcha2Validator`](TReCaptcha2Validator.md)** — CAPTCHA validation; [`TReCaptcha2`](TReCaptcha2.md) verifies the response with Google. [`TReCaptcha`](TReCaptcha.md) and `TReCaptchaValidator` (reCAPTCHA v1) are deprecated.

- **[`TValidationSummary`](TValidationSummary.md)** — Displays all errors in a group; `DisplayMode`: `List`, `BulletList`, `SingleParagraph`.

### Rich Text & Special Controls

- **[`THtmlArea`](THtmlArea.md)** / **[`THtmlArea5`](THtmlArea5.md)** — TinyMCE rich text editors (v3/v4 and v5+).

- **[`TMarkdown`](TMarkdown.md)** — Renders Markdown content as HTML.

- **[`TSafeHtml`](TSafeHtml.md)** — Sanitizes HTML input.

- **[`TXmlTransform`](TXmlTransform.md)** — Applies XSLT transformation to XML.

- **[`TGravatar`](TGravatar.md)** — Renders Gravatar image from email hash.

- **[`TInlineFrame`](TInlineFrame.md)** — `<iframe>` wrapper.

- **[`TWizard`](TWizard.md)** — Multi-step wizard with `TWizardStep` navigation.

- **[`TOutputCache`](TOutputCache.md)** — Caches rendered output of child controls.

- **[`TJavascriptLogger`](TJavascriptLogger.md)** — Client-side log console.

### Style Classes

- **[`TStyle`](TStyle.md)** and its subclasses **[`TPanelStyle`](TPanelStyle.md)** / **[`TTableStyle`](TTableStyle.md)** / **[`TTableItemStyle`](TTableItemStyle.md)** — CSS property objects applied via `getStyle()`.
