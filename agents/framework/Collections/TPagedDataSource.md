# Collections/TPagedDataSource

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TPagedDataSource`**

## Class Info
**Location:** `framework/Collections/TPagedDataSource.php`
**Namespace:** `Prado\Collections`
**Extends:** [`TComponent`](../TComponent.md); implements `IteratorAggregate`, `Countable`

## Overview
TPagedDataSource implements a paged data source for data-bound controls. It wraps a data source and provides pagination functionality for controls like [TDataGrid](../Web/UI/WebControls/TDataGrid.md) and [TDataList](../Web/UI/WebControls/TDataList.md).

## Key Features

- Paginates data from any iterable source
- Supports custom paging mode
- Implements Iterator and Countable

## Properties

### DataSource

```php
public function getDataSource(): mixed
public function setDataSource(mixed $value): void
```

The underlying data source (array, [TList](./TList.md), [TMap](./TMap.md), or Traversable).

### PageSize

```php
public function getPageSize(): int
public function setPageSize(int $value): void
```

Number of items per page. Default is 10.

### CurrentPageIndex

```php
public function getCurrentPageIndex(): int
public function setCurrentPageIndex(int $value): void
```

Zero-based index of the current page. A negative index is 0. There is no upper limit, because the data source may be set later; a page past the last page is empty (`TDataBoundControl::dataBind()` moves such an index to the last page once the data is attached).

### AllowPaging

```php
public function getAllowPaging(): bool
public function setAllowPaging(bool $value): void
```

Whether paging is enabled.

### Other Members

- `AllowCustomPaging` / `VirtualItemCount` — custom paging: the data source holds only the current page and `VirtualItemCount` is the total.
- `getCount()` — items on the current page: the data source count with paging off; with custom paging `min(PageSize, source count)`; otherwise `max(0, min(PageSize, sourceCount - FirstIndexInPage))`. A page past the last page has no items.
- `getIsLastPage()` — true for the last page and for a page past it; false when paging is on and there is no data source (no pages).
- `getPageCount()`, `getIsFirstPage()`, `getFirstIndexInPage()`, `getDataSourceCount()`, `getIterator()`.

## Usage

```php
$pagedSource = new TPagedDataSource();
$pagedSource->setDataSource($myArray);
$pagedSource->setAllowPaging(true);
$pagedSource->setPageSize(10);
$pagedSource->setCurrentPageIndex(2);

foreach ($pagedSource as $item) {
    // Iterates only items on page 3
}
```

## See Also

- [TPagedList](./TPagedList.md) - Self-paging list implementation
- [TPagedListIterator](./TPagedListIterator.md) - Iterator for paged lists
- [TPagedMapIterator](./TPagedMapIterator.md) - Iterator for paged maps

## Change Log

- 4.3.3 — `getCount()` and `getIsLastPage()` handle a page index past the last page and an absent data source (no negative count).
