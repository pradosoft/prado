# Collections/TPagedList

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TPagedList`**

## Class Info
**Location:** `framework/Collections/TPagedList.php`
**Namespace:** `Prado\Collections`
**Extends:** [TList](./TList.md)
**Since:** 3.0

## Overview
A read-only list with built-in paging. Only the items of the current page are visible through `Count`, `itemAt()`, `ArrayAccess`, iteration and `toArray()`, with indices 0-based within the page. The constructor ignores its `$readOnly` argument: a paged list is always read-only (`parent::__construct($data, true)`).

Two modes, selected by `CustomPaging`:

| | Managed paging (`CustomPaging = false`, default) | Custom paging (`CustomPaging = true`) |
|---|---|---|
| Content | The list holds all data and exposes one page of it | The list holds only the current page |
| Page change | Moves the index; raises `OnPageIndexChanged` | Raises `OnFetchData`; a handler supplies the page; then raises `OnPageIndexChanged` |
| `PageCount` | `ceil(count / PageSize)` | From `VirtualCount`; `-1` when `VirtualCount` is not set |

## Properties

| Property | Description |
|---|---|
| `PageSize` | Items per page, default 10; a value below 1 throws `TInvalidDataValueException` (`pagedlist_pagesize_invalid`) |
| `CurrentPageIndex` | Zero-based page. Managed paging reports 0 until a page is selected; custom paging reports -1 until the first page is fetched. The setter calls `gotoPage()` and throws `TInvalidDataValueException` (`pagedlist_currentpageindex_invalid`) when it fails |
| `CustomPaging` | Whether the list holds only one page of data |
| `VirtualCount` | Custom paging: the total item count of the data source (default -1 = unknown; a negative value is stored as -1) |
| `PageCount` (read-only) | See the table above |
| `IsFirstPage`, `IsLastPage` (read-only) | `IsLastPage` in managed paging is `CurrentPageIndex >= PageCount - 1`, so an empty list is on its first and last page; custom paging compares for equality |

## Navigation

- `gotoPage($pageIndex): bool|int` returns the new index, or `false` when out of range (custom paging also fails when no handler supplied data). Going to the current page returns the index without an event or fetch.
- `nextPage()`, `previousPage()` call `gotoPage()` from `getCurrentPageIndex()` +/- 1.

## Custom Paging

```php
$list = new TPagedList();
$list->setCustomPaging(true);
$list->setVirtualCount(1000);
$list->attachEventHandler('OnFetchData', function ($sender, $param) {
	$param->Data = fetchRows($param->Offset, $param->Limit);   // required, else the page change fails
});
$list->gotoPage(0);
```

## Events

- `OnFetchData` ([`TPagedListFetchDataEventParameter`](./TPagedListFetchDataEventParameter.md): `PageIndex`, `Offset`, `Limit`, `Data`) — custom paging only, before the page changes.
- `OnPageIndexChanged` ([`TPagedListPageChangedEventParameter`](./TPagedListPageChangedEventParameter.md)) — every page change. `OldPageIndex` is the index before the change; the first page fetched under custom paging has an `OldPageIndex` of -1.

## Counts and Items

`getCount()` is the item count of the current page: managed paging returns `max(0, min(PageSize, total - PageSize * CurrentPageIndex))`; custom paging returns the list's own count. `itemAt($i)` in managed paging reads the underlying item at `PageSize * CurrentPageIndex + $i`. `indexOf()` searches the current page only.

## See Also

- [TPagedDataSource](./TPagedDataSource.md) - Data source with paging
- [TPagedListFetchDataEventParameter](./TPagedListFetchDataEventParameter.md) - Event parameter for OnFetchData
- [TPagedListPageChangedEventParameter](./TPagedListPageChangedEventParameter.md) - Event parameter for OnPageIndexChanged

## Change Log

- 4.3.3 — `OnPageIndexChanged` in managed paging carries a `TPagedListPageChangedEventParameter` (it was raised with `null`).
- 4.3.3 — Managed paging reports page 0 until a page is selected, `getCount()` on a page past the end is 0, and an empty list is on its last page.
