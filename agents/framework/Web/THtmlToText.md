# Web/THtmlToText

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`THtmlToText`**

## Class Info
**Location:** `framework/Web/THtmlToText.php`
**Namespace:** `Prado\Web`
**Since:** 4.4.0

## Overview
Static `convert(string $html): string` turns HTML, a document or fragment in UTF-8, into readable plain text, such as the plain-text alternative of an HTML message. [THttpUtility](THttpUtility.md) `htmlStrip()` removes the tags only.

| HTML | Text |
|---|---|
| `head`, `style`, `script`, `title`, `template`, `object`, `iframe` | removed |
| `aria-hidden="true"`, `hidden`, `display:none` | removed |
| `<a href="https://x">label</a>` | `label (https://x)`; `mailto:` drops the scheme; `#` and `javascript:` links keep the label only |
| `<img alt="logo">` | `logo` |
| `<li>` | `- item` on its own line |
| `<br>` | a line break |
| headings, paragraphs, lists, tables | separated by a blank line |
| other block elements, table rows | on their own line |

Whitespace runs collapse; entities decode; the whitespace classes are ASCII (`[\t\n\v\f\r ]`), since a non-`u` `\s` under a UTF-8 `LC_CTYPE` matches the bytes `0x85` and `0xA0` inside multibyte characters; `{{KEY}}` placeholders pass through. Subclasses override the protected static `nodeText()`, `isHidden()`, and `linkText()`.

## Tests
- `tests/unit/Web/THtmlToTextTest.php`
