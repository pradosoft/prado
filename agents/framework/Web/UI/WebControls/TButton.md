# Web/UI/WebControls/TButton

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TButton`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TButton.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TButton renders a clickable button (`<input>` or `<button>`) that posts the form back and raises `OnClick` and `OnCommand`. It extends [`TWebControl`](./TWebControl.md) and implements `IPostBackEventHandler`, `IButtonControl`, and `IDataRenderer` (`Data` is an alias of `Text`).

## Properties
| Property | Default | Notes |
|---|---|---|
| `ButtonTag` | `Input` | `TButtonTag`: `Input` renders `<input value="Text">`; `Button` renders `<button>` with children and `Text` as its body |
| `ButtonType` | `Submit` | `TButtonType`: `Submit`, `Reset`, `Button`; rendered as the `type` attribute |
| `Text` | `''` | Caption. The `value` attribute for `Input`; body content for `Button` |
| `CommandName` / `CommandParameter` | `''` | Passed in the `TCommandEventParameter` of `OnCommand` |
| `CausesValidation` | `true` | Validates `ValidationGroup` before the events are raised |
| `ValidationGroup` | `''` | Restricts validation to one group |
| `EnableClientScript` | `true` | Registers the `Prado.WebUI.TButton` postback script |
| `IsDefaultButton` | `false` | Set by a `TPanel` that names this button as its `DefaultButton` |

## Events
- `OnClick` (`onClick($param)`): raised with a `null` parameter.
- `OnCommand` (`onCommand($param)`): raised with a `TCommandEventParameter`, then bubbled to ancestor controls (for example `TRepeater`, `TDataGrid`).

`raisePostBackEvent($param)` validates when `CausesValidation` is set, then raises `OnClick` and `OnCommand`.

## Rendering
- The client script is registered only when the button needs it: validators exist for the group, a non-`Submit` type has an `OnClick`/`OnCommand` handler, or it is a panel's default button.
- `renderContents()` writes nothing for an `Input` tag. For a `Button` tag it renders the child controls, then the `Text`.
- `name` is the control's `UniqueID`; a disabled button renders `disabled`.

## Usage Example
```xml
<com:TButton Text="Save" CommandName="Save" CommandParameter="Document"
    ValidationGroup="FormValidation" OnClick="saveClicked" />
```

## Change Log

- 4.3.3 — A `Button` tag renders its `Text` after its child controls instead of adding the text as a parsed child.
