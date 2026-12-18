# Data/ActiveRecord/SUMMARY.md

Active Record ORM where each AR class maps to one database table; instances represent rows and encapsulate data and persistence logic.

## Classes

- **[`TActiveRecord`](TActiveRecord.md)** — Abstract base class for AR domain objects; optional `const TABLE` / `table()`, `$COLUMN_MAPPING`, `$RELATIONS`; static `finder()` with `find*()`, `count()`, dynamic finders and `withRelation()`; `save()` (insert or update by record state) and `delete()`; events `OnInsert`, `OnUpdate`, `OnDelete`.

- **`TActiveRecordManager`** — Singleton registry providing shared `TDbConnection` and `TDbMetaData` cache.

- **`TActiveRecordConfig`** — `TDataSourceConfig` module registered in `application.xml`; properties: `ConnectionID`, `EnableCache`, `ManagerClass`, `GatewayClass`, `InvalidFinderResult`.

- **`TActiveRecordGateway`** — Internal bridge between `TActiveRecord` and `TDbCommandBuilder`; generates INSERT/UPDATE/DELETE/SELECT commands.

- **`TActiveRecordCriteria`** — Extends `TSqlCriteria` with AR-specific options.

- **`TActiveRecordChangeEventParameter`** — Parameter of `OnInsert`/`OnUpdate`/`OnDelete`; `IsValid` cancels the operation.

- **`TActiveRecordInvalidFinderResult`** — Enum-like; what an unknown dynamic finder does (`Null` or `Exception`).
