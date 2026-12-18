# Web/THttpUtility

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`THttpUtility`**

## Class Info
**Location:** `framework/Web/THttpUtility.php`
**Namespace:** `Prado\Web`

## Overview
THttpUtility provides static utility methods for HTML encoding and decoding. Unlike `htmlspecialchars`, the `htmlEncode` method does not translate `&` characters. All three methods are static, take a string, return a string, and use `strtr()` with a fixed table. The class has no parent and exists since 3.0.

## Key Properties/Methods

- `htmlEncode($s)` - HTML-encodes a string, translating `<`, `>`, and `"` to their entity equivalents
- `htmlDecode($s)` - Inverse of `htmlEncode`: decodes only `&lt;`, `&gt;` and `&quot;`
- `htmlStrip($s)` - Removes the entity strings `&lt;`, `&gt;` and `&quot;` from the input (it does not remove literal `<`, `>` or `"` characters)

## See Also

- [THttpResponse](./THttpResponse.md)
