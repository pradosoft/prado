# Web/UI/TClientScriptManager

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TClientScriptManager`**

## Class Info
**Location:** `framework/Web/UI/TClientScriptManager.php`
**Namespace:** `Prado\Web\UI`

## Overview
TClientScriptManager manages JavaScript and CSS stylesheets for a page. It supports registering PRADO script libraries, custom scripts, stylesheets, hidden fields, callback/postback controls, default buttons, and focus controls. Scripts can be rendered in the head, at the beginning of the form, or at the end of the form.

## Key Properties/Methods

- `RequiresHead` - Whether THead is required for CSS/JS rendering
- `registerPradoScript($name)` - Registers a PRADO JavaScript library by name
- `registerPradoStyle($name)` - Registers a PRADO CSS library by name
- `registerScriptFile($key, $url)` - Registers a JavaScript file within the form
- `registerHeadScriptFile($key, $url, $async)` - Registers a JavaScript file in the page head
- `registerStyleSheetFile($key, $url, $media)` - Registers a CSS file
- `registerBeginScript($key, $script)` - Registers JavaScript at the beginning of the form
- `registerEndScript($key, $script)` - Registers JavaScript at the end of the form
- `registerHiddenField($name, $value)` - Registers a hidden field; the `id` of the field is its name
- `registerDefaultButton($panel, $button)` - Registers a default button for a panel
- `registerFocusControl($target)` - Registers a control to receive default focus
- `getCallbackReference($callbackHandler, $options)` - Returns JavaScript for callback request

## Hidden Fields

`registerHiddenField($name, $value)` renders a `type="text"` element hidden with `display:none` and `autocomplete="off"` (browsers do not restore a hidden input, #642). The element `id` is the field name unchanged, so a `:` in a name stays in the `id`. An array value renders one `name[]` element per item; only the first carries the `id`, since an `id` is unique in a page.

## JavaScript Package System (@since 4.3.3)

Packages are defined in `PACKAGES_FILE` (`Web/Javascripts/packages.php`; CSS in `CSS_PACKAGES_FILE`). Each package specifies folders, named JS file collections, and a dependency map. The static accessors are:

- `getPradoPackages(): array`, `getPradoScripts(): array`: package definitions and dependencies.
- `getPradoScriptsFolders(): array` (@since 4.3.3): package base keys (such as `prado`, `jquery`) mapped to PRADO namespace paths.
- `ensurePradoJavascript(): void`: loads the definitions once and raises the global feed-forward event `fxLoadPradoJavascript`, so a behavior can add packages. `registerPradoScript()` calls it.
- `loadPradoJavascript(): array`: returns `[folders, scripts, dependencies]` from the packages file.

A package base that is the asset manager's base URL, or starts with it and a `/`, counts as already published; any other base is a folder and is published through the asset manager (`getPackagePathUrl()`).

## See Also

- [TPage](./TPage.md)
- [TJavaScript](../Javascripts/TJavaScript.md)
- [ICallbackEventHandler](./ActiveControls/ICallbackEventHandler.md)

## Change Log

- 4.3.3 — A hidden field array renders each value (the array itself was encoded, raising a `TypeError`) with a single `id` (#1617).
- 4.3.3 — A package folder counts as published only when it starts with the asset base URL; a folder that contained the URL anywhere matched (#1615).
