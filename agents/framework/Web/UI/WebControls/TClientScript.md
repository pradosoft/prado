# Web/UI/WebControls/TClientScript

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TClientScript`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TClientScript.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TClientScript extends `TControl` (since 3.0). It registers PRADO client scripts and renders custom JavaScript from a template. The control body is rendered as a `<script>` block wrapped in CDATA.

## Properties

- `PradoScripts` (string, default `''`) - Comma- or whitespace-delimited list of PRADO script libraries; each is registered with `registerPradoScript()` in `onPreRender()`.
- `ScriptUrl` (string, default `''`) - URL of a custom script file rendered as `<script src>`.
- `FlushScriptFiles` (bool, default `true`) - Whether pending script files are flushed (via `flushScriptFiles()`) before the custom script is rendered.

## Rendering

`render()` flushes script files if `FlushScriptFiles` is set, then renders the `ScriptUrl` tag, then the body block (only when the control has child controls).

## See Also

- TClientScriptManager
