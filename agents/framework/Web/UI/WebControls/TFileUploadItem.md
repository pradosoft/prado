# Web/UI/WebControls/TFileUploadItem

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TFileUploadItem`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TFileUploadItem.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TFileUploadItem extends `TComponent` (since 4.0). It describes one uploaded file of `TFileUpload` (especially with `Multiple` enabled). It is constructed with `($fileName, $fileSize, $fileType, $errorCode, $localName)`.

## Properties

- `FileName` (read-only) - Original full path name of the file on the client.
- `FileSize` (read-only, int) - Size in bytes.
- `FileType` (read-only) - MIME type reported by the client.
- `LocalName` (read/write) - Temporary file name on the server.
- `ErrorCode` (read/write, int) - `UPLOAD_ERR_*` code; defaults to `UPLOAD_ERR_NO_FILE`.
- `HasFile` (read-only) - `true` when `ErrorCode` is `UPLOAD_ERR_OK`.

## Methods

- `saveAs($fileName, $deleteTempFile = true)` - Returns `false` unless the upload succeeded. With `$deleteTempFile` it uses `move_uploaded_file()` (the file cannot be saved again); otherwise it copies the contents when the temp file is a valid upload.
- `toArray()` - Returns `fileName`, `fileSize`, `fileType`, `errorCode` and `localName`.

## See Also

- [TFileUpload](./TFileUpload.md)
