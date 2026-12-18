# Web/UI/TForm

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TForm`**

## Class Info
**Location:** `framework/Web/UI/TForm.php`
**Namespace:** `Prado\Web\UI`

## Overview
`class TForm extends TControl`, since 3.0. TForm displays the HTML `<form>` of a page. Besides regular body content it renders the hidden fields, JavaScript blocks and script files registered through [TClientScriptManager](./TClientScriptManager.md). A TForm is required for a page that needs postback. Each page can contain at most one TForm (`TPage::setForm()` throws `page_form_duplicated` otherwise); use plain HTML `<form>` tags for forms that post to other URLs.

## Properties
All are stored in view state.

- `DefaultButton` (string, default `''`): ID path of the button control that is clicked when the user presses Enter in the form. It is resolved with `findControl()` at render time and registered with `TClientScriptManager::registerDefaultButton()`; an unresolvable ID throws `TInvalidDataValueException` with code `form_defaultbutton_invalid`.
- `Method` (string, default `'post'`): `'post'` or `'get'`; the setter uses `TPropertyValue::ensureEnum()` so any other value throws.
- `Enctype` (string, default `''`): the `enctype` attribute, rendered only when not empty. Common values are `application/x-www-form-urlencoded`, `multipart/form-data` (file uploads) and `text/plain`; the setter does not validate it.
- `Name` (read-only): `getName()` returns `getUniqueID()`.

## Methods

- `onInit($param)`: calls the parent, then `getPage()->setForm($this)` to register the form with the page.
- `addAttributesToRender($writer)` (protected): adds `id` (client ID), `method`, `action` (the request URI, with `&` normalized to `&amp;`), `enctype` when set, and the control's `Attributes` (a user-supplied `action` attribute is removed first). It also registers the default button.
- `render($writer)`: renders the `<form>` tag and its content. When the client supports JavaScript the order is hidden fields begin, script files begin, begin scripts, `TPage::beginFormRender()`, the children, hidden fields end, `TPage::endFormRender()`, script files end, end scripts. Without JavaScript support only the hidden fields and the page's form render hooks are emitted around the children.
- `renderChildren($writer)` is inherited from [TControl](./TControl.md).

## Usage

A form is normally declared once in the page template:

```xml
<com:TForm DefaultButton="SubmitButton" Enctype="multipart/form-data">
	<com:TButton ID="SubmitButton" Text="Save" OnClick="save" />
</com:TForm>
```

Setting the properties in PHP before render is equivalent:

```php
$form->setMethod('post');
$form->setEnctype('multipart/form-data');
$form->setDefaultButton('SubmitButton');
```

## See Also

- [TPage](./TPage.md)
- [TClientScriptManager](./TClientScriptManager.md)
- [TControl](./TControl.md)
