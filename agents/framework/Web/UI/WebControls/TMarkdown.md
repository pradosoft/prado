# Web/UI/WebControls/TMarkdown

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TMarkdown`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TMarkdown.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
Renders Markdown text as HTML. Extends `TTextHighlighter`, which in turn handles syntax highlighting of fenced code blocks. `TMarkdown` post-processes the Markdown output to apply syntax highlighting to `<pre><code class="language-X">` blocks.

Markdown is parsed with `Parsedown::instance()->parse()` (`erusev/parsedown` `^1`, a Composer requirement of the framework). `@since 3.0.1`.

Extends `[TTextHighlighter](./TTextHighlighter.md)`.

## Key Method

```php
public function processText($text)
// Called by TTextProcessor::renderContents() to transform the raw text.
// 1. Renders Markdown → HTML via Parsedown
// 2. Applies syntax highlighting to fenced code blocks matching:
//    <pre><code class="language-{lang}">...</code></pre>
//    Each match is HTML-decoded, then `setLanguage({lang})` is called on the control
//    and the text goes through `TTextHighlighter::processText()`; this is done by the protected `highlightCode()` callback.
```

The regex used:
```
/<pre><code class="language-(\w+)">((.|\n)*?)<\/code><\/pre>/im
```

## Key Properties (inherited from TTextHighlighter)

| Property | Description |
|----------|-------------|
| `Text` | Markdown text to render (from `TTextProcessor`); when empty, the rendered body is used |
| `Language` | Language of the highlighter (default `php`); `highlightCode()` overwrites it with each fenced block's language |
| `ShowLineNumbers` | Show line numbers in highlighted blocks (default `false`) |
| `TabSize` | Tab width for code blocks (default `4`) |
| `EnableCopyCode`, `SyntaxStyle`, `EncodeHtml` | Other `TTextHighlighter` options |

## Usage

```xml
<com:TMarkdown>
# Hello World

This is **markdown** text.

```php
echo "Hello!";
```
</com:TMarkdown>
```

Or programmatically:

```php
$md = new TMarkdown();
$md->Text = '# Hello World';
```

## Patterns & Gotchas

- **Parser** — `TMarkdown` always uses Parsedown 1.x. To use a different parser, extend `TMarkdown` and override `processText()`.
- **Fenced code block syntax highlighting** — only blocks with an explicit language class (`language-php`, `language-js`, etc.) are highlighted. Plain `<pre><code>` blocks are not.
- **`processText()` override** — if you need to customize Markdown rendering (e.g., configure the parser), extend `TMarkdown` and override `processText()`.
- **XSS** — Parsedown passes raw HTML through by default (safe mode is off). Do not render untrusted input without extending `TMarkdown` to enable safe mode (`Parsedown::setSafeMode(true)`) or sanitizing the output, e.g. with `TSafeHtml`.
