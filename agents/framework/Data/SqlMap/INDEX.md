# Data/SqlMap/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../INDEX.md) / [Data](../INDEX.md) / **`SqlMap`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Directory |
| [`Configuration/`](Configuration/INDEX.md) | XML parsing: statements, parameter maps, result maps, cache models |
| [`DataMapper/`](DataMapper/INDEX.md) | Runtime: type handlers, caches, lazy loading, exceptions |
| [`Statements/`](Statements/INDEX.md) | Statement execution: SQL preparation, binding, result mapping |

## Purpose

Top-level entry points for the SqlMap (iBATIS-style) SQL mapping framework. Separates SQL from PHP code using external XML mapping files.

## Classes

- **`TSqlMapManager`** — Central registry and runtime engine. Holds all parsed statements, parameter maps, result maps, cache models, and the database connection. Obtain an instance via `TSqlMapConfig` or construct directly:
  ```php
  $manager = new TSqlMapManager($connection);
  $manager->configureXml('/path/to/sqlmap.xml');
  $gateway = $manager->getSqlmapGateway(); // returns TSqlMapGateway
  ```
  Key methods: `configureXml($file)`, `getSqlmapGateway()`, `getDbConnection()`, `getMappedStatement($id)`, `getParameterMap($id)`, `getResultMap($id)`, `getCacheModel($id)`.

- **`TSqlMapGateway`** — Facade for executing mapped statements. All application code should use this class, not `TSqlMapManager` directly. Key methods:
  - `queryForObject($statement, $parameter)` — returns a single object or `null`
  - `queryForList($statement, $parameter, $result, $skip, $max)` — returns an array or an `ArrayAccess` list (the statement's `ListClass`)
  - `queryForMap($statement, $parameter, $keyProperty, $valueProperty)` — returns assoc array keyed by a result property
  - `queryForPagedList($statement, $parameter, $pageSize)` — returns `TSqlMapPagedList`
  - `insert($statement, $parameter)` — returns generated key (if `<selectKey>` defined)
  - `update($statement, $parameter)` — returns affected row count
  - `delete($statement, $parameter)` — returns affected row count
  - `queryWithRowDelegate()`, `queryForPagedListWithRowDelegate()`, `queryForMapWithRowDelegate()`, `flushCaches()`, `registerTypeHandler()`
  - Transactions are on the connection: `$gateway->getDbConnection()->beginTransaction()` (the gateway has no transaction methods).

- **`TSqlMapConfig`** — Module configuration class extending `TDataSourceConfig`, registered in `application.xml`. Properties: `ConfigFile` (path to `sqlmap.xml`), `ConnectionID` (reference to a `TDataSourceConfig` module), `EnableCache`. Loads and configures the `TSqlMapManager` from the config file; with `EnableCache` the configured manager is stored in the application cache.

## Patterns & Gotchas

- **Always use `TSqlMapGateway`** for query execution — it provides transaction support, cache integration, and a clean API.
- **`TSqlMapConfig`** auto-creates and caches the `TSqlMapManager`; retrieve the gateway with `Prado::getApplication()->getModule('sqlmap')->getClient()`.
- Statement IDs are global within a `TSqlMapManager` instance; prefix IDs by convention (`account.findById`) in large projects; the `<sqlMap namespace>` attribute is not read by the code.
- Transactions wrap multiple gateway calls; begin one on `getDbConnection()` and always `commit()` or `rollback()` it in a `try`/`finally` block.
