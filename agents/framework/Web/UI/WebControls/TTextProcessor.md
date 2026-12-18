# Web/UI/WebControls/TTextProcessor

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTextProcessor`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTextProcessor.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TTextProcessor is the abstract base class for controls (extends `TWebControl`) that process or transform text content. The text to be processed can be specified via the Text property or enclosed within the control. Subclasses must implement the processText method.

## Key Properties/Methods

- `getText()` / `setText($value)` - Text to be processed
- `processText($text)` - Abstract public method to process text and return the result (must be implemented by subclasses)
- `addParsedObject($object)` - HTML-decodes static template strings (`html_entity_decode`, `ENT_QUOTES`, UTF-8) before adding them as body content
- `renderContents($writer)` - Renders `processText()` of `Text`; when `Text` is empty and the control has child controls, the rendered body is processed instead. Nothing is written for empty text

## See Also

- [TWebControl](./TWebControl.md)
- [TTextHighlighter](./TTextHighlighter.md)
- [TMarkdown](./TMarkdown.md)
