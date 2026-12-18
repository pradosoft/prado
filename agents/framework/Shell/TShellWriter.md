# Shell/TShellWriter

### Directories
[framework](../INDEX.md) / [Shell](./INDEX.md) / **`TShellWriter`**

## Class Info
**Location:** `framework/Shell/TShellWriter.php`
**Namespace:** `Prado\Shell`

## Overview
Terminal output writer (extends `TComponent`, implements `ITextWriter`) with ANSI color formatting, cursor movement, and UI widgets. It wraps another `ITextWriter` (for example `TStdOutWriter`) passed to the constructor; color support is auto-detected at construction.

## Color Constants

**Text Colors:**
| Constant | Value |
|----------|-------|
| `BLACK` | 30 |
| `RED` | 31 |
| `GREEN` | 32 |
| `YELLOW` | 33 |
| `BLUE` | 34 |
| `MAGENTA` | 35 |
| `CYAN` | 36 |
| `LIGHT_GRAY` | 37 |
| `DARK_GRAY` | 90 |
| `LIGHT_RED` | 91 |
| `LIGHT_GREEN` | 92 |
| `LIGHT_YELLOW` | 93 |
| `LIGHT_BLUE` | 94 |
| `LIGHT_MAGENTA` | 95 |
| `LIGHT_CYAN` | 96 |
| `WHITE` | 97 |
| `DEFAULT` | 39 |

**Style Constants:**
`BOLD` (1), `DARK` (2), `ITALIC` (3), `UNDERLINE` (4), `BLINK` (5), `REVERSE` (7), `CONCEALED` (8), `CROSSED` (9), `FRAMED` (51), `ENCIRCLED` (52), `OVERLINED` (53)

**Background Colors:** `BG_BLACK`, `BG_RED`, `BG_GREEN`, `BG_YELLOW`, `BG_BLUE`, `BG_MAGENTA`, `BG_CYAN`, `BG_LIGHT_GRAY` (40-47), `BG_DEFAULT` (49), and `BG_DARK_GRAY`, `BG_LIGHT_RED`, `BG_LIGHT_GREEN`, `BG_LIGHT_YELLOW`, `BG_LIGHT_BLUE`, `BG_LIGHT_MAGENTA`, `BG_LIGHT_CYAN`, `BG_WHITE` (100-107)

## Usage

```php
$writer = new TShellWriter(new TStdOutWriter());

// Simple colored output
$writer->writeLine('Success!', [TShellWriter::GREEN, TShellWriter::BOLD]);

// Error block
$writer->writeError('Something went wrong');

// Table widget
$writer->writeLine($writer->tableWidget([
    'headers' => ['Name', 'Status'],
    'rows' => [['Alice', 'Active'], ['Bob', 'Inactive']]
]));
```

## Methods

### Output
- `getWriter()` / `setWriter($writer)` - The wrapped `ITextWriter`
- `write($str, $attr)` - Write with optional formatting
- `writeLine($str, $attr)` - Write with newline
- `writeError($text)` - White-on-red error block, 78 columns wide, word-wrapped
- `flush()` - Flush underlying writer

### Formatting
- `format($str, $attr)` - Apply ANSI formatting
- `unformat($str)` - Remove ANSI formatting
- `pad($str, $len, $pad, $place)` - Pad to `$len` ignoring ANSI codes in the length; only the first character of `$pad` is used

### Cursor Movement
- `moveCursorUp($rows)` - Move cursor up
- `moveCursorDown($rows)` - Move cursor down
- `moveCursorForward($steps)` - Move cursor right
- `moveCursorBackward($steps)` - Move cursor left
- `moveCursorNextLine($lines)` - Move to next line
- `moveCursorPrevLine($lines)` - Move to previous line
- `moveCursorTo($column, $row)` - Move to position
- `scrollUp($lines)` / `scrollDown($lines)` - Scroll the screen

### Screen Control
- `clearScreen()` - Clear entire screen
- `clearScreenBeforeCursor()` - Clear to beginning
- `clearScreenAfterCursor()` - Clear to end
- `clearLine()` - Clear current line
- `clearLineBeforeCursor()` / `clearLineAfterCursor()` - Clear part of the line
- `hideCursor()` / `showCursor()` - Cursor visibility
- `saveCursorPosition()` / `restoreCursorPosition()` - Save/restore

### Utilities
- `wrapText($text, $indent, $refresh)` - Word wrap
- `static getScreenSize($refresh)` - Terminal `[$width, $height]` (via `mode con`, `stty`, `tput`, then `COLUMNS`/`LINES`), cached; `false` when unknown
- `wrapText()` returns the text unwrapped when the size is unknown; the first line is not indented
- `tableWidget($table)` - Render a table string from `['headers' => [...], 'rows' => [[...], ['span' => 'text across all columns']]]`; the last column is word-wrapped
- `getColorSupported()` / `setColorSupported($color)` - ANSI colors; `format()` returns the text unchanged when color is off