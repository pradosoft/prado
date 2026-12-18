# Web/UI/WebControls/TKeyboard

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TKeyboard`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TKeyboard.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
Renders a virtual on-screen keyboard attached to a text input control. When the user focuses the associated input, the keyboard widget appears. Clicking keys inserts characters into the input without requiring a physical keyboard.

JavaScript: `Web/Javascripts/source/prado/controls/keyboard.js`, registered with `registerPradoScript('keyboard')` (`Prado.WebUI.TKeyboard`). Default stylesheet: `assets/keyboard.css`, published via `TAssetManager`. `@since 3.1.1`.

Extends `[TWebControl](./TWebControl.md)`.

## Key Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `ForControl` | string | '' | **Required.** ID path of the `TTextBox` (or input control) this keyboard attaches to; resolved with `findControl()` |
| `AutoHide` | bool | true | Hide the keyboard when the input loses focus |
| `KeyboardCssClass` | string | `Keyboard` | CSS class name for the keyboard `<div>` element |
| `CssUrl` | string | '' | URL to a custom CSS stylesheet; when empty, the published `keyboard.css` is used |

## Key Methods

```php
$kb->getForControl(): string
$kb->setForControl(string $v): void   // required before rendering
$kb->getAutoHide(): bool
$kb->setAutoHide(bool $v): void
$kb->getKeyboardCssClass(): string
$kb->setKeyboardCssClass(string $v): void
$kb->getCssUrl(): string
$kb->setCssUrl(string $v): void
```

## Template Usage

```xml
<com:TTextBox ID="searchBox" />
<com:TKeyboard ForControl="searchBox" />
```

```xml
<!-- Custom CSS and no auto-hide: -->
<com:TKeyboard ForControl="nameInput"
               AutoHide="false"
               CssUrl="assets/custom-keyboard.css"
               KeyboardCssClass="MyKeyboard" />
```

## Client Script Registration

On `onPreRender`, when the page client supports JavaScript, the keyboard:
1. Registers the stylesheet: `CssUrl` if set, else the default `keyboard.css` published via `TAssetManager`.
2. Registers the `keyboard` Prado script and an end script:
   ```js
   new Prado.WebUI.TKeyboard(options);
   ```
   where `options` holds `ID` (the keyboard's client ID), `ForControl` (the target's client ID), `AutoHide`, and `CssClass` (from `KeyboardCssClass`).

The control also renders its client ID as the HTML `id` attribute when JavaScript is supported.

## Patterns & Gotchas

- **`ForControl` is required** — an empty value throws `TConfigurationException` (`keyboard_forcontrol_required`) and an ID that `findControl()` cannot resolve throws `keyboard_forcontrol_invalid`. Both are raised while the client script is registered during `onPreRender`.
- **Custom CSS** — set `CssUrl` and `KeyboardCssClass` together when changing the appearance. The JS receives the class name as `CssClass`.
- **Mobile devices** — native virtual keyboards are generally more appropriate on mobile. Consider hiding `TKeyboard` for mobile users (CSS media query or JS detection).
- **`AutoHide=false`** — keyboard stays visible until the user explicitly dismisses it. Useful for kiosk-style applications.
