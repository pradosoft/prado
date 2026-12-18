# Web/UI/JuiControls/TJuiAutoCompleteEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiAutoCompleteEventParameter`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiAutoCompleteEventParameter.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Event parameter for TJuiAutoComplete OnSuggest and OnSuggestionSelected events. `class TJuiAutoCompleteEventParameter extends TCallbackEventParameter`, since 3.1. Contains the token (partial word) for matching and the selected suggestion index. `OnSuggest` receives the token (`SelectedIndex` is `-1`); `OnSuggestionSelected` receives the index (the token is `null`).

## Key Properties/Methods

- `__construct($response, $parameter, $index = -1)` - Passes `$response` and `$parameter` to the parent and stores the index
- `getToken()` - Returns the callback parameter, the token/partial word for matching suggestions
- `getSelectedIndex()` - Returns zero-based index of selected suggestion, -1 if not selected

The response writer and response data methods are inherited from [TCallbackEventParameter](../ActiveControls/TCallbackEventParameter.md).

## See Also

- [TJuiAutoComplete](TJuiAutoComplete.md)
