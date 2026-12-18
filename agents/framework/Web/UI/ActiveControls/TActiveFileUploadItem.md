# Web/UI/ActiveControls/TActiveFileUploadItem

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveFileUploadItem`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveFileUploadItem.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Represents a single uploaded file from TActiveFileUpload. Needed especially when Multiple file upload is enabled. Provides saveAs method to save the uploaded file to a permanent location.

## Key Properties/Methods

- `saveAs($fileName, $deleteTempFile = true): bool` - Saves the uploaded file; returns false unless the error code is `UPLOAD_ERR_OK` and the local file exists. With `$deleteTempFile` true the file is moved with `rename()` (so it cannot be saved again), otherwise copied with `copy()`

Declaration: `class TActiveFileUploadItem extends TFileUploadItem`, since 4.0.

## See Also

- `TFileUploadItem`, [TActiveFileUpload](./TActiveFileUpload.md)
