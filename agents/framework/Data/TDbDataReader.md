# Data/TDbDataReader

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDbDataReader`**

## Class Info
**Location:** `framework/Data/TDbDataReader.php`
**Namespace:** `Prado\Data`
**Extends:** [`TComponent`](../TComponent.md)
**Implements:** [`IDataReader`](./IDataReader.md) (which extends `\Iterator`)

## Overview
`TDbDataReader` is a **forward-only** stream of rows from a query result. [`TDbCommand::query()`](./TDbCommand.md) creates it from the command's `PDOStatement` and sets the fetch mode to `PDO::FETCH_ASSOC`. Rows are consumed with `read()`/`readAll()` or with `foreach`. It does not implement `Countable`.

## Methods

| Method | Description |
|--------|-------------|
| `read()` | Fetches the next row (associative by default) or `false` when exhausted. |
| `readAll()` | Fetches all remaining rows; `[]` when none remain. |
| `readColumn($columnIndex)` | Fetches one column (0-based) of the next row, or `false`. |
| `readObject($className, $fields)` | Fetches the next row as an instance of `$className`; `$fields` are constructor arguments. |
| `nextResult()` | Advances to the next result set of a multi-statement batch; `false` when none (driver-dependent). |
| `bindColumn($column, &$value, $dataType = null)` | Binds a column (1-based index or name) to a variable; needs a fetch mode including `PDO::FETCH_BOUND`. |
| `setFetchMode(...$args)` | Forwards to `PDOStatement::setFetchMode()`; write-only (there is no `FetchMode` getter). |
| `close()` | Closes the cursor and marks the reader closed. |
| `getIsClosed()` | Whether `close()` was called. |
| `getRowCount()` | `PDOStatement::rowCount()`; reliable for DML, not for SELECT on most drivers. Use `SELECT COUNT(*)`. |
| `getColumnCount()` | Number of result columns; valid before any fetch. |
| `getStatement(): PDOStatement` | The wrapped statement (@since 4.3.3). |

Iterator support: `rewind()` fetches the first row and may run **once**; a second `rewind()` (a second `foreach`) throws `TDbException` `dbdatareader_rewind_invalid`. `key()` is the 0-based row index, `current()` the row (`false` at the end), `valid()` is `current() !== false`. The statement is excluded from serialization (@since 4.3.3).

## Usage

```php
$reader = $connection->createCommand('SELECT * FROM users')->query();
foreach ($reader as $index => $row) {
    echo $row['username'];
}
// or: while ($row = $reader->read()) { ... }   /   $rows = $reader->readAll();
```

## See Also

- [IDataReader](./IDataReader.md) - Interface this class implements
- [TDbCommand](./TDbCommand.md) - SQL command execution
- [TDbConnection](./TDbConnection.md) - Database connection
