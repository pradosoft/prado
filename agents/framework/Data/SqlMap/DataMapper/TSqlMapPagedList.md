# Data/SqlMap/DataMapper/TSqlMapPagedList

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapPagedList`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapPagedList.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapPagedList`

Paged result list for SqlMap queries.

Inherits from `TPagedList`.

## Description

`TSqlMapPagedList` is a `TPagedList` with custom paging that retrieves each page from a mapped statement. The constructor is `__construct(IMappedStatement $statement, $parameter, $pageSize, $delegate = null, $page = 0)`; it attaches a handler to `OnFetchData` and loads page `$page`. Each fetch reads the previous, current and next page in one query (the first page reads two pages), so the list knows whether neighbor pages exist. Use `TSqlMapGateway::queryForPagedList($statementName, $parameter = null, $pageSize = 10, $page = 0)` or `queryForPagedListWithRowDelegate($statementName, $delegate, $parameter = null, $pageSize = 10, $page = 0)` to create one.

## Key Properties

Inherited from `TPagedList`: `PageSize`, `CurrentPageIndex` (0-based) and `IsFirstPage`. The total row count is unknown, so `VirtualCount` is not set and `PageCount` is `-1`.

| Added property | Description |
|----------|-------------|
| `IsNextPageAvailable` (read-only) | `true` when the lookahead found a next page |
| `IsPreviousPageAvailable` (read-only) | `true` when the lookbehind found a previous page |
| `IsLastPage` (read-only) | Overrides `TPagedList`; `true` when no next page is available |
| `IsMiddlePage` (read-only) | `true` when the page is neither first nor last |

`nextPage()` and `previousPage()` return `false` when that page is not available. `setCustomPaging()` is disabled and throws `TSqlMapException` (`sqlmap_must_enable_custom_paging`).

## Usage

```php
$pagedProducts = $sqlmap->queryForPagedList('GetProducts', null, 10, 0);

foreach ($pagedProducts as $product) {
    // ...
}

// Navigate pages
$pagedProducts->nextPage();
$pagedProducts->gotoPage(2);
```

## See Also

- [TSqlMapGateway](../TSqlMapGateway.md)
- `Prado\Collections\TPagedList`

## Category

SqlMap DataMapper

## Change Log

- 4.3.3 — `getIsLastPage()` counts the next-page array; it called `getCount()` on an array.
