# Web/UI/WebControls/TClientScript

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TClientScript`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TClientScript.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TClientScript allows importing PRADO client scripts and custom JavaScript from templates. Multiple scripts can be specified via the PradoScripts property.

## Key Properties/Methods

- `PradoScripts` - Comma-delimited list of JS libraries (prado, effects, ajax, validator, etc.)
- `Bundles` - Comma-delimited list of asset bundle IDs; each is registered with the bundles it requires (4.4.0). See [asset-bundles](../../asset-bundles.md)
- `ScriptUrl` - Custom JavaScript file URL
- `FlushScriptFiles` - Whether to flush script files before rendering script block
- `onPreRender()` - Registers the requested client scripts, then the requested bundles

## See Also

- TClientScriptManager
