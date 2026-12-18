# Web/UI/WebControls/TDatePicker

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDatePicker`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDatePicker.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
Date picker control with popup calendar. Extends [`TTextBox`](./TTextBox.md) (and implements `IDataRenderer`), adding a calendar that opens from the text box or from a button. The selected date is stored in the text box in a configurable format. With `DateInputMode=DropDownList` the text box is replaced by day/month/year drop-down lists and a hidden input that carries the formatted date.

JavaScript: `datepicker/datepicker.js` (published via `TAssetManager`).

## Constants

```php
TDatePicker::SCRIPT_PATH = 'datepicker'
```

## Enums

### TDatePickerMode (`Mode`)
```php
TDatePickerMode::Basic       // Popup opens when the text box is focused (default)
TDatePickerMode::Clickable   // Popup opens when the text box is clicked
TDatePickerMode::Button      // A button next to the text box opens the popup
TDatePickerMode::ImageButton // An image next to the text box opens the popup
```

In drop-down input mode a `Basic` mode is switched to `ImageButton` at render time, since there is no text box to focus.

### TDatePickerInputMode (`DateInputMode`)
```php
TDatePickerInputMode::TextBox      // Text input (default)
TDatePickerInputMode::DropDownList // Day/month/year <select> lists, plus the popup buttons when the format has a day
```

### TDatePickerPositionMode
```php
TDatePickerPositionMode::Bottom  // Popup opens below input (default)
TDatePickerPositionMode::Top     // Popup opens above input
```

## Key Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `DateFormat` | string | `dd-MM-yyyy` | Format string for date display and parsing |
| `Mode` | TDatePickerMode | Basic | Calendar trigger |
| `DateInputMode` | TDatePickerInputMode | TextBox | Input style (@since 4.3.3). `InputMode` is its deprecated name; 4.4 removes it because `TWebControl::InputMode` takes the name there |
| `PositionMode` | TDatePickerPositionMode | Bottom | Popup position |
| `ShowCalendar` | bool | true | Render the popup buttons |
| `Culture` | string | '' | Locale for month/day names (defaults to the current culture) |
| `CalendarStyle` | string | `default` | CSS theme for the calendar widget |
| `DropDownCssClass` | string | null | Extra CSS class for the drop-down lists |
| `ButtonImageUrl` | string | '' | Image of the `ImageButton` mode |
| `ButtonText` | string | `...` | Text of the `Button` mode |
| `FirstDayOfWeek` | int | 1 | First day of week (0=Sunday, 1=Monday, ...) |
| `FromYear` | int | current year - 5 | First selectable year |
| `UpToYear` | int | current year + 10 | Last selectable year |

## Date Format Tokens

| Token | Meaning |
|-------|---------|
| `d` | Day without leading zero |
| `dd` | Day with leading zero |
| `M` | Month without leading zero |
| `MM` | Month with leading zero |
| `MMM` | Abbreviated month name |
| `MMMM` | Full month name |
| `yy` | Two-digit year |
| `yyyy` | Four-digit year |

Example: `'MM/dd/yyyy'` → `03/15/2024`

## Key Methods

```php
$dp->getDate(): string         // the text, as formatted by DateFormat
$dp->setDate(string $v): void
$dp->getTimeStamp(): ?int      // Unix timestamp of selected date
$dp->setTimeStamp(null|int|float|string $v): void   // null or '' clears the text
$dp->getData(): mixed          // raw text value (inherited from TTextBox)
$dp->getValidationPropertyValue(): string  // for validators
```

## AutoPostBack Restriction

```php
$dp->setAutoPostBack(true);   // throws TNotSupportedException
```

`TDatePicker` does not support `AutoPostBack`; the setter throws `TNotSupportedException` (`tdatepicker_autopostback_unsupported`). Use the client-side `OnDateChanged` event (`getClientSide()`) or submit the form instead.

## Template Usage

```xml
<com:TDatePicker ID="birthDate"
                 DateFormat="MM/dd/yyyy"
                 Mode="Button"
                 Culture="en_US"
                 FromYear="1900"
                 UpToYear="2030"
                 ShowCalendar="true" />
```

Drop-down mode:

```xml
<com:TDatePicker ID="expiry"
                 DateInputMode="DropDownList"
                 DateFormat="MM/yyyy"
                 FromYear="2024"
                 UpToYear="2030" />
```

## Patterns & Gotchas

- **`AutoPostBack` throws** — if you need server-side response on date change, use a Submit button or a hidden field + JavaScript instead.
- **DateFormat case-sensitive** — `M` and `m` are different tokens. `MM` = month; `mm` = minutes (not used in date-only picker).
- **Culture** — if not set, uses `TGlobalization` culture. Month/day names are localized when `Culture` is set.
- **`DropDownList` input mode** — renders `<select>` elements only for the day, month, and year tokens the `DateFormat` contains (inside a `<span>` with the control's ID), and the hidden input `<UniqueID>`. The lists post as `<UniqueID><IdSeparator>day|month|year`, where the separator is the configurable control ID separator (default `$`); `loadPostData()` recombines them into the text. A text that does not parse selects today.
- **Timestamp vs formatted string** — `getTimeStamp()` returns a Unix timestamp, or `null` for empty text; `getDate()` returns the formatted string. Prefer `getTimeStamp()` for database storage.
- **Year range** — without `FromYear`/`UpToYear`, the calendar spans 5 years back to 10 years ahead. Set explicit ranges for registration forms.

## Change Log

- 4.3.3 — The drop-down input mode posts and reads its `day`/`month`/`year` fields with the configured control ID separator instead of a hard-coded `$`.
- 4.3.3 — The drop-down input mode no longer fails when `Text` does not parse to a date.
