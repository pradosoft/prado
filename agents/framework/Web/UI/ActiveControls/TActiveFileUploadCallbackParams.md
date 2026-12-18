# Web/UI/ActiveControls/TActiveFileUploadCallbackParams

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveFileUploadCallbackParams`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveFileUploadCallbackParams.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Internal class used by [TActiveFileUpload](./TActiveFileUpload.md) to store file upload callback parameters. It has a single public property `$files` (default `[]`), which `TActiveFileUpload` fills with one `TFileUploadItem::toArray()` result per file (keys `fileName`, `fileSize`, `fileType`, `errorCode`, `localName`). The class has no parent and no `@since` tag.

## Key Properties/Methods

- `$files` - Array of uploaded file data arrays

## See Also

- [TActiveFileUpload](./TActiveFileUpload.md)
