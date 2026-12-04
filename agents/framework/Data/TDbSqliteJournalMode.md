# Data/TDbSqliteJournalMode

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDbSqliteJournalMode`**

## Class Info
**Location:** `framework/Data/TDbSqliteJournalMode.php`
**Namespace:** `Prado\Data`
**Since:** 4.4.0

## Overview
`TDbSqliteJournalMode` is the enumerable of [`TDbConnection`](./TDbConnection.md)`.SqliteJournalMode` and [`TDbPropertiesTrait`](./TDbPropertiesTrait.md)`.SqliteJournalMode`. Each name is the `PRAGMA journal_mode` value in upper case.

| Mode | Journal | Needs a writable directory |
|---|---|---|
| `Wal` | `-wal` and `-shm` beside the database; readers and one writer run at once | yes, until both files exist |
| `Delete` | `-journal`, deleted at each commit; the SQLite default | yes |
| `Truncate` | `-journal`, truncated at each commit | yes, until the file exists |
| `Persist` | `-journal`, kept and invalidated at each commit | yes, until the file exists |
| `Memory` | memory; a crash during a write transaction can corrupt the database | no |

`OFF` is not listed: it disables `ROLLBACK`.

## Persistence
The database file stores `Wal` for every later connection. The other modes last for the connection that sets them, and a new connection to a database that is not in WAL starts in `Delete`.

## See Also
- [TDbConnection](./TDbConnection.md) — `SqliteJournalMode`, `getDatabaseSqliteJournalMode()`, and the read-only directory fallback.
