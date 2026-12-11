# Web/UI/TDocumentPublishStyle

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TDocumentPublishStyle`**

## Class Info
**Location:** `framework/Web/UI/TDocumentPublishStyle.php`
**Namespace:** `Prado\Web\UI`
**Since:** 4.4.0

## Overview
`TEnumerable` of [TDocumentPage](./TDocumentPage.md) `PublishStyle`: how a document references the files its controls publish.

| Value | Reference |
|---|---|
| `Url` | the asset manager URL under `AbsoluteUrl`; `documentpage_absoluteurl_required` without it |
| `Embed` | a `data:` URI with the media type from `TMediaType`; a directory throws `documentpage_embed_invalid` |

A subclass adds values. A `TDocumentPage` subclass returns the subclass from `getPublishStyleClass()` and handles the new values in `publishDocumentFile()`, for example a mail package's `Attachment` (`cid:`).
