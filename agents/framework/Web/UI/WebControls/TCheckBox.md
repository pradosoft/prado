# Web/UI/WebControls/TCheckBox

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TCheckBox`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TCheckBox.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TCheckBox displays a check box (`<input type="checkbox">`) with an optional label. It extends [`TWebControl`](./TWebControl.md) and implements `IPostBackDataHandler`, `IValidatable`, `IDataRenderer` (`Data` aliases `Checked`), and `ISurroundable`. [`TRadioButton`](./TRadioButton.md) extends it.

## Properties
| Property | Default | Notes |
|---|---|---|
| `Checked` | `false` | Whether the box is checked |
| `Text` | `''` | Label text; a non-empty text renders a `<label>` |
| `TextAlign` | `Right` | `TTextAlign`: label `Left` or `Right` of the box |
| `Value` | `''` | The `value` attribute posted when checked; falls back to the `value` entry of `InputAttributes` or `Attributes` |
| `AutoPostBack` | `false` | Posts back on click |
| `CausesValidation` | `true` | Validates `ValidationGroup` on an auto-postback change |
| `ValidationGroup` | `''` | |
| `EnableClientScript` | `true` | Registers the `Prado.WebUI.TCheckBox` postback script |
| `LabelAttributes` / `InputAttributes` | empty | `TAttributeCollection`s rendered on the `<label>` / `<input>` |
| `IsValid` | `true` | Written by validators |

## Events
- `OnCheckedChanged` (`onCheckedChanged($param)`): raised from `raisePostDataChangedEvent()` when `Checked` differs from the previous postback. With `AutoPostBack` and `CausesValidation`, the page validates `ValidationGroup` first.

## Postback and Rendering
- `loadPostData($key, $values)` sets `Checked` and `Value` from the posted key and reports a change; a non-scalar posted value (an array from `name[]`) changes nothing.
- `getValidationPropertyValue()` returns `Checked`.
- The control wraps itself in a `<span id="<ClientID>_parent">` (`getSurroundingTag()`, `getSurroundingTagID()`) when `getSpanNeeded()` is true, that is when `Text` is non-empty. The control's `Attributes` render on the span, except `value` and `onclick`, which render on the `<input>`.
- `renderLabel()` and `renderInputTag()` are the protected rendering hooks.

## Usage Example
```xml
<com:TCheckBox ID="agree" Text="I agree to the terms" AutoPostBack="true"
    OnCheckedChanged="agreeChanged" ValidationGroup="Terms" />
```

## Change Log

- 4.3.3 — `loadPostData()` ignores non-scalar posted values.
- 4.3.3 — A custom `onclick` attribute stays in `Attributes` after rendering (it was removed), so it renders again on re-render.
