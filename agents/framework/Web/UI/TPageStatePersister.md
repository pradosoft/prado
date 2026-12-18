# Web/UI/TPageStatePersister

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](INDEX.md) / **`TPageStatePersister`**

## Class Info
**Location:** `framework/Web/UI/TPageStatePersister.php`
**Namespace:** `Prado\Web\UI`
**Extends:** [`TComponent`](../../TComponent.md)
**Implements:** `IPageStatePersister`
**Since:** 3.0

## Overview
`TPageStatePersister` is the default page-state persister. It serializes the view-state into a hidden form field (`PRADO_PAGESTATE`, `TPage::FIELD_PAGESTATE`) on save and deserializes it from the same field on load. Because the state travels with the form submission, it requires no server-side storage but does increase the page payload size.

## Properties

| Property | Type | Description |
|----------|------|-------------|
| `Page` | [`TPage`](./TPage.md) | The page instance this persister works for. |

## Key Methods

| Method | Description |
|--------|-------------|
| `save(mixed $state): void` | Serializes and encodes `$state` with [TPageStateFormatter](./TPageStateFormatter.md), then writes it into the page's hidden `PRADO_PAGESTATE` field. |
| `load(): mixed` | Reads the posted page state, restores it through [TPageStateFormatter](./TPageStateFormatter.md), and returns it. Throws `THttpException` (400, `pagestatepersister_pagestate_corrupted`) if the state is missing or corrupted. |

## See Also

- [`TSessionPageStatePersister`](./TSessionPageStatePersister.md) — alternative persister that stores state in the PHP session
- `IPageStatePersister` — interface defining `save()` and `load()`
- [`TPage`](./TPage.md) — owner of the persister
