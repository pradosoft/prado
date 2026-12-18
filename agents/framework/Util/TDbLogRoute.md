# Util/TDbLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TDbLogRoute`**

## Class Info
**Location:** `framework/Util/TDbLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TLogRoute`](./TLogRoute.md)
**Uses trait:** [`TDbPropertiesTrait`](../Data/TDbPropertiesTrait.md)
**Since:** 3.1.2

## Overview
`TDbLogRoute` inserts each log entry as a row of a database table and offers helpers to count, read, and delete the stored rows. The connection comes from `ConnectionID` (a [`TDataSourceConfig`](../Data/TDataSourceConfig.md) module); without one, the trait creates an SQLite3 database `sqlite3.log` in the runtime path. `init()` opens the connection and probes the table with `SELECT * ... WHERE 0=1`; when the probe fails, it creates the table if `AutoCreateLogTable` is true, otherwise throws `TConfigurationException` `dblogroute_table_nonexistent`.

## Table Schema

```sql
CREATE TABLE pradolog (
	log_id INTEGER NOT NULL PRIMARY KEY,   -- AUTO_INCREMENT on MySQL, SERIAL on PostgreSQL
	level INTEGER,
	category VARCHAR(128),
	prefix VARCHAR(128),                   -- @since 4.3.0
	logtime VARCHAR(20),                   -- sprintf('%F', microtime)
	message VARCHAR(255)
);
```

A table from before 4.3.0 needs `ALTER TABLE pradolog ADD COLUMN prefix VARCHAR(128) AFTER category;`. `processLogs()` stores the message as a string (a non-string message that is not a `Throwable` is stored as a `TVarDumper` dump), the unescaped level, category, `getLogPrefix()`, and the time; it throws `TLogException` `dblogroute_insert_failed` when an insert affects no row, then purges rows older than `RetainPeriod`.

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `ConnectionID` | `string` | `''` | `TDataSourceConfig` module ID (from the trait); an unknown ID throws `TConfigurationException` `dblogroute_connectionid_invalid`. |
| `LogTableName` | `string` | `'pradolog'` | Table name; validated as an SQL identifier (one to three parts, plain or quoted) and otherwise `TInvalidDataValueException` @since 4.3.3. |
| `AutoCreateLogTable` | `bool` | `true` | Creates the table in `init()` when the probe fails. |
| `RetainPeriod` | `?float` | `null` | (@since 4.3.0) Seconds to keep rows; a number, or an ISO 8601 duration such as `PT1H` or `P1D`. `0`, `''`, and null keep every row. A value that is neither numeric nor a valid ISO 8601 duration throws `TConfigurationException` `dblogroute_bad_retain_period`. Each batch deletes rows older than it. |

## Query Helpers (@since 4.3.0)

All take `?int $level` (bitmask, rows where `level & $level`), `null|string|array $categories`, `?float $minTime` (`logtime >=`), and `?float $maxTime` (`logtime <`); the filters combine with AND.

| Method | Returns |
|--------|---------|
| `getDBLogCount(...)` | Row count (`queryScalar()`). |
| `getDBLogs(..., string $order = '', string $limit = '')` | `IDataReader` of rows. `$order` is a column list with optional `ASC`/`DESC` (`'logtime DESC, log_id'`); `$limit` is `count`, `count OFFSET offset`, or `offset, count`. Any other text throws `TInvalidDataValueException` `dblogroute_order_invalid` / `dblogroute_limit_invalid`. |
| `deleteDBLog(...)` | Number of deleted rows. |
| `static timespanToSeconds(string $timespan): ?int` | Seconds in an ISO 8601 duration. |

A string `$categories` is split on `,`. An item with `*` is a SQL `LIKE` pattern (`*` becomes `%`); an item prefixed `!` or `~` becomes `NOT LIKE` and the rest are OR-ed. Unlike `TLogger`, the match is `LIKE` on the whole value, so `Prado\Web` is exact unless it ends with `*`.

## Configuration

Configured as a `<route>` element of a [`TLogRouter`](./TLogRouter.md), not as a standalone module.

```xml
<modules>
  <module id="db" class="Prado\Data\TDataSourceConfig">
    <database ConnectionString="mysql:host=localhost;dbname=mydb" Username="dbuser" Password="dbpass" />
  </module>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TDbLogRoute" ConnectionID="db" LogTableName="pradolog" RetainPeriod="P7D" Levels="Warning, Error, Fatal" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TDbLogRoute', 'properties' => ['ConnectionID' => 'db', 'LogTableName' => 'pradolog', 'RetainPeriod' => 'P7D']],
            ],
        ],
    ],
];
```

## Patterns & Gotchas

- `logtime` is a `VARCHAR`, so the time comparisons are string comparisons of `%F` formatted floats; this works while the timestamps keep the same number of integer digits.
- `message` is `VARCHAR(255)`, and the route does not shorten it. Use a wider column (and `AutoCreateLogTable="false"`) to keep long messages.
- The route stores `(string) $message` rather than `messageToString()`, so an array message is stored as `Array`; log strings or `Throwable`s to this route.
- The connection is not auto-activated by `getDbConnection()` (`getDbConnectionActivationType()` is null); `init()` activates it.

## See Also

- [`TLogRoute`](./TLogRoute.md) — abstract base class, filters, and message formatting
- [`TLogRouter`](./TLogRouter.md) — module that manages the routes

## Change Log

- 4.3.3 — `getDBLogs()` builds a valid `ORDER BY` and `LIMIT` (the argument text was repeated) and validates `$order` and `$limit`.
- 4.3.3 — `LogTableName` is validated as an SQL identifier before it is written into SQL.
- 4.3.3 — The connection comes from `TDbPropertiesTrait`, with the table name and fields validated.
- 4.3.3 — `setRetainPeriod()` throws `dblogroute_bad_retain_period` for an invalid time span, and a message that is not a string is stored as a dump; they threw a plain `\Exception` and an "Array to string conversion" error.
