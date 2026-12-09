# Web/Javascripts/TStyleSheetInliner

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Javascripts](./INDEX.md) / **`TStyleSheetInliner`**

## Class Info
**Location:** `framework/Web/Javascripts/TStyleSheetInliner.php`
**Namespace:** `Prado\Web\Javascripts`
**Since:** 4.4.0

## Overview
Copies the rules of an HTML document's `<style>` elements into the style attributes of the elements they match, for readers that drop `<style>`, such as mail clients. The `<style>` elements stay. [TDocumentPage](../UI/TDocumentPage.md) `InlineStyles` calls `(new TStyleSheetInliner())->inline($html)`. HTML without `<style` returns unchanged.

## Rules

| Input | Result |
|---|---|
| type, `*`, `#id`, `.class`, `[a]`, `[a=v]`, `~=`, `\|=`, `^=`, `$=`, `*=` | inlined |
| descendant, `>`, `+`, `~` combinators | inlined |
| pseudo-classes, pseudo-elements | not inlined |
| rules inside at-rules (`@media`) | not inlined |
| `{{KEY}}` placeholders | preserved, including inside URLs |

Cascade order: style sheet declarations by specificity then source order, the element's own `style` attribute, then style sheet `!important` declarations.

Public helpers: `parseRules()`, `parseDeclarations()`, `selectorToXPath()` (null for an unsupported selector), `getSpecificity()` (`ids * 10000 + classes * 100 + types`).

PHP 8.5: an element with no matching rule reads `$matches[$node] ?? []`.

The patterns that cut values (`!important`, unquoted attribute values, type selectors) use the ASCII class `[\t\n\v\f\r ]`: a non-`u` `\s` under a UTF-8 `LC_CTYPE` matches the bytes `0x85` and `0xA0` inside multibyte characters.

## Tests
- `tests/unit/Web/Javascripts/TStyleSheetInlinerTest.php`
