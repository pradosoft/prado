# Web/UI/WebControls/TGravatar

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TGravatar`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TGravatar.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TGravatar extends `TImage` (since 4.2.0) to display a Gravatar image based on an email address. It supports configurable size (1-512px), rating levels (g, pg, r, x), and default image styles including mp, identicon, monsterid, wavatar, retro, robohash, blank, 404, or custom URL.

## Key Properties/Methods

- `getImageUrl()` - Returns the complete URL (`HTTP_URL` or `HTTPS_URL` constant, the MD5 of the lowercased, trimmed email, and `s`, `r`, `d` query parameters)
- `getDefaultImageStyle()` / `setDefaultImageStyle()` - Gets or sets default image style (mp, identicon, monsterid, wavatar, retro, robohash, blank, 404, or an http(s) URL); defaults to null, and an invalid value throws `TInvalidDataValueException` (`gravatar_bad_default`)
- `getSize()` / `setSize()` - Gets or sets pixel size (1-512); defaults to null (Gravatar uses 80); out of range throws `gravatar_bad_size`
- `getRating()` / `setRating()` - Gets or sets rating (g, pg, r, x or empty); defaults to null
- `getEmail()` / `setEmail()` - Gets or sets associated email address
- `getUseSecureUrl()` / `setUseSecureUrl()` - Gets or sets whether to use the HTTPS URL; defaults to whether the current request is secure

## See Also

- [TImage](./TImage.md)
