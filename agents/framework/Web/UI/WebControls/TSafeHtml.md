# Web/UI/WebControls/TSafeHtml

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TSafeHtml`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TSafeHtml.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TSafeHtml is a control (extends `TControl`) that strips potentially dangerous HTML content using HTMLPurifier. It sanitizes body content by removing malicious code while preserving safe HTML tags and attributes.

## Key Properties/Methods

- `getConfig()` / `setConfig(\HTMLPurifier_Config)` - HTMLPurifier configuration, stored in viewstate. When none is set, `getConfig()` creates the default configuration with `Cache.SerializerPath` set to an `htmlpurifier` directory under the application runtime path (created if missing; throws `TConfigurationException` `htmlpurifier_source_path_failed` if it cannot be created)
- `render($writer)` - Renders the body into a buffer, purifies it, and writes the result
- `parseSafeHtml($text)` - Protected. Sanitizes HTML content using HTMLPurifier

## See Also

- HTMLPurifier library
