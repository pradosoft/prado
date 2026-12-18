# Collections/TPagedListFetchDataEventParameter

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TPagedListFetchDataEventParameter`**

## Class Info
**Location:** `framework/Collections/TPagedListFetchDataEventParameter.php`
**Namespace:** `Prado\Collections`
**Extends:** [`TEventParameter`](../TEventParameter.md)

## Overview
Event parameter for the [TPagedList](./TPagedList.md)::OnFetchData event. Used in custom paging mode to request data from a handler. [TPagedList](./TPagedList.md) creates it with `new TPagedListFetchDataEventParameter($pageIndex, $offset, $limit)` and passes it to `onFetchData()`.

## Properties

### NewPageIndex

```php
public function getNewPageIndex()
```

The zero-based index of the new page being requested.

### Offset

```php
public function getOffset()
```

The offset (starting index) of the first item needed.

### Limit

```php
public function getLimit()
```

The maximum number of items requested (the page size).

### Data

```php
public function getData()
public function setData($value)
```

The data returned by the handler (default `null`); the handler sets it, and [TPagedList](./TPagedList.md) then loads it as the page's items.

## Usage

```php
$list->attachEventHandler('OnFetchData', function($sender, $param) {
    $offset = $param->Offset;    // e.g., 20
    $limit = $param->Limit;     // e.g., 10
    $param->Data = MyModel::find()
        ->offset($offset)
        ->limit($limit)
        ->all();
});
```

## See Also

- [TPagedList](./TPagedList.md) - The list using this event parameter
