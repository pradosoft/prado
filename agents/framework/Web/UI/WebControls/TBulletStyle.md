# Web/UI/WebControls/TBulletStyle

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TBulletStyle`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TBulletStyle.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TBulletStyle extends `\Prado\TEnumerable` (since 3.0.4). It defines the values of `TBulletedList::BulletStyle` (default `NotSet`). `Numbered`, `LowerAlpha`, `UpperAlpha`, `LowerRoman` and `UpperRoman` render an `ol`; all others render a `ul`. Each value other than `NotSet` is emitted as a CSS `list-style-type` (`Numbered` is `decimal`); `CustomImage` emits `list-style-image` from `BulletImageUrl`.

## Constants

- `NotSet` - Style not specified; no style is emitted
- `None` - No bullets
- `Numbered` - Numeric ordering (1, 2, 3...)
- `LowerAlpha` - Lowercase letters (a, b, c...)
- `UpperAlpha` - Uppercase letters (A, B, C...)
- `LowerRoman` - Lowercase roman numerals (i, ii, iii...)
- `UpperRoman` - Uppercase roman numerals (I, II, III...)
- `Disc` - Filled circle
- `Circle` - Empty circle
- `Square` - Square marker
- `CustomImage` - Custom image for bullet (`BulletImageUrl`)

## See Also

- [TBulletedList](./TBulletedList.md)
