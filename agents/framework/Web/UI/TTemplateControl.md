# Web/UI/TTemplateControl

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TTemplateControl`**

## Class Info
**Location:** `framework/Web/UI/TTemplateControl.php`
**Namespace:** `Prado\Web\UI`
**Extends:** [`TCompositeControl`](./TCompositeControl.md)

## Overview
TTemplateControl is the base class for all controls that use templates, including [TPage](./TPage.md). By default a control's template is the file next to the control class with the same name and the `.tpl` extension (`EXT_TEMPLATE`). `createChildControls()` loads the template, applies its directive properties, and instantiates it as child controls.

## Template Handling
- `getTemplate(): ?ITemplate` returns the template set on the instance with `setTemplate()`, else the template shared by the control class, loaded once per class through `loadTemplate()` (protected), which asks [TTemplateManager](./TTemplateManager.md) (`getService()->getTemplateManager()->getTemplateByClassName()`). The parsed template is cached in a static array keyed by class name. `setTemplate($value)` applies to this instance only.
- `getIsSourceTemplateControl(): bool` and `getTemplateDirectory(): string` read the template's `getIsSourceTemplate()` and `getContextPath()` (false and empty string without a template).
- `createChildControls()`: each directive name-value pair of the template is set as a property of the control (`setSubProperty`); a directive value that is not a string throws `templatecontrol_directive_invalid`. Then `instantiateIn($this)` runs and `parent::createChildControls()` chains through [TCompositeControl](./TCompositeControl.md).
- Template syntax and instantiation: [TTemplate](./TTemplate.md); [TTemplateControlInheritable](./TTemplateControlInheritable.md) lets a subclass inherit its parent class template.

## Master Pages
A page or control with `MasterClass` set (namespace form) becomes the content host for a master control.
- `getMasterClass()` / `setMasterClass($value)`, `getMaster(): ?TTemplateControl`.
- `registerContent($id, TContent $object)` and `registerContentPlaceHolder($id, TContentPlaceHolder $object)` record the [TContent](./WebControls/TContent.md) and [TContentPlaceHolder](./WebControls/TContentPlaceHolder.md) controls the template declares; a duplicate ID throws `templatecontrol_contentid_duplicated` / `templatecontrol_placeholderid_duplicated`.
- `injectContent($id, $content)`: replaces the placeholder with the content control; without a placeholder, a control that itself has a `MasterClass` keeps the content for its own master, otherwise it throws `templatecontrol_placeholder_inexistent`.
- `initRecursive()` (protected) first ensures child controls exist. With a `MasterClass` it creates the master (it must be a `TTemplateControl`, else `templatecontrol_mastercontrol_invalid`), makes it the only child of the control, ensures the master's children, and injects every content. Contents without a `MasterClass` throw `templatecontrol_mastercontrol_required`. Then the parent `initRecursive()` runs, which applies init bindings (see [TControl](./TControl.md)).

## Active Record Helpers
- `tryToUpdateView($arObj, $throwExceptions = false)`: copies the public attributes of a [`TActiveRecord`](../../Data/ActiveRecord/TActiveRecord.md) into the controls of the same ID ([TTextBox](./WebControls/TTextBox.md) text, [TCheckBox](./WebControls/TCheckBox.md) checked, [TDatePicker](./WebControls/TDatePicker.md) date), and the `RELATIONS` into controls (a `TListControl` is data-bound for `HAS_MANY`). Exceptions are swallowed unless `$throwExceptions`.
- `tryToUpdateAR($arObj, $throwExceptions = false)`: copies the same control values back into the record.

## Example
```php
class MyPortlet extends TTemplateControl
{
    // MyPortlet.tpl in the same directory

    public function onLoad($param)
    {
        parent::onLoad($param);
        $this->MyTextBox->Text = 'Hello';   // control declared in the template
    }
}
```

```xml
<!-- page template -->
<%@ MasterClass="Application.layouts.MainLayout" %>
<com:TContent ID="MainContent">Page-specific content.</com:TContent>
```
