# Web/UI/WebControls/TJavascriptLogger

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TJavascriptLogger`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TJavascriptLogger.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
Embeds a client-side JavaScript logging console into the page. Client code logs with `Logger.warn('...')`, `Logger.info('...')`, and so on, and the console toggles with ALT+key (CTRL+key on OS X). Intended for debugging client-side behavior.

Extends [`TWebControl`](./TWebControl.md) and renders a `<div>`.

## Key Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `ToggleKey` | string | `'j'` | One letter (a-z) or digit that toggles the console with ALT. Unknown keys fall back to key code 74 (`J`). The case is ignored. |

## Rendering

`onPreRender()` calls the parent, registers the Prado `logger` script, and registers a begin script that creates the console with the toggle key's code:

```js
var logConsole; jQuery(function() { logConsole = new LogConsole(74)});
```

`renderContents()` writes a usage hint with the uppercase key, a link calling `logConsole.toggle()`, and a link to the logger's project page.

## Patterns & Gotchas

- **Requires jQuery**, which PRADO registers through the client script manager.
- **Development tool** — remove it from production pages or hide it by application mode:
  ```php
  $this->jsLogger->Visible = ($this->getApplication()->getMode() === TApplicationMode::Debug);
  ```
- **`logConsole` global** — the console is a page-level variable, so other client code can call `logConsole.toggle()`.

## Change Log

- 4.3.3 — `onPreRender()` calls the parent implementation, so `OnPreRender` handlers run.
