# Web/UI/ActiveControls/TCallbackResponseWriter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TCallbackResponseWriter`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TCallbackResponseWriter.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Wraps content within HTML comment boundaries for multiple chunk delivery in callback responses. Each chunk gets a unique boundary identifier, allowing the client to update multiple HTML elements from a single response.

## Key Properties/Methods

- `__construct()` - Generates the default boundary as `sprintf('%x', crc32(uniqid('', true)))`
- `getBoundary()` / `setBoundary($value)` - Boundary identifier
- `flush()` - Returns the buffered content wrapped as `<!--ID-->content<!--//ID-->`, or an empty string when the content is empty

Declaration: `class TCallbackResponseWriter extends \Prado\IO\TTextWriter`, since 3.1.

## See Also

- [TCallbackResponseAdapter](./TCallbackResponseAdapter.md), [TActivePageAdapter](./TActivePageAdapter.md)
