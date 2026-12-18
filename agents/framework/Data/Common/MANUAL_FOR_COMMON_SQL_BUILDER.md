# Data.Common Manual for Database Command Building

This manual documents the complete Data.Common components used for building and executing database commands within the Prado framework. It provides comprehensive architecture context, detailed functionality descriptions, and practical examples for all components including the core classes, provider-specific implementations, and database selection mechanisms.

## Table of Contents
- [Chapter 1: Introduction](#chapter-1-introduction)
- [Chapter 2: Architecture Overview](#chapter-2-architecture-overview)
- [Chapter 3: Core Interfaces and Classes](#chapter-3-core-interfaces-and-classes)
- [Chapter 4: Building Commands](#chapter-4-building-commands)
- [Chapter 5: Parameter Handling](#chapter-5-parameter-handling)
- [Chapter 6: Command Builders](#chapter-6-command-builders)
- [Chapter 7: Data Adapters and Execution](#chapter-7-data-adapters-and-execution)
- [Chapter 8: Transactions and Batching](#chapter-8-transactions-and-batching)
- [Chapter 9: Database Selection and Provider Routing](#chapter-9-database-selection-and-provider-routing)
- [Chapter 10: Testing, Debugging, and Quality](#chapter-10-testing-debugging-and-quality)
- [Chapter 11: Practical Examples](#chapter-11-practical-examples)
- [Chapter 12: Extending Data.Common](#chapter-12-extending-datacommon)
- [Chapter 13: Best Practices](#chapter-13-best-practices)
- [Chapter 14: Troubleshooting](#chapter-14-troubleshooting)
- [Appendix A: Glossary](#appendix-a-glossary)
- [Appendix B: Change Log](#appendix-b-change-log)
- [Appendix C: Provider Overview](#appendix-c-provider-overview)

---

## Chapter 1: Introduction

This chapter provides purpose, scope, and intended audience for Data.Common command building components.

### Purpose
The Data.Common library supplies a consistent, testable path to **create database commands that are portable across supported providers** (MySQL, PostgreSQL, SQLite, SQL Server, Oracle, IBM DB2, Firebird).

### Scope
The scope focuses on command text generation, parameter binding, and execution orchestration, independent of UI or business logic and database providers.

### Audience
This manual targets framework developers implementing new providers or consumers building on top of Data.Common.

### Key Concepts
- Command: a structured representation of a database operation (text, parameters, type).
- Parameter: a value passed to a command to customize behavior without string concatenation.
- Provider: a database-specific implementation (MySQL, PostgreSQL, SQLite, SQL Server, Oracle, IBM DB2, Firebird).
- Metadata: information about database schema and structure that allows for provider-specific command building.

---

## Chapter 2: Architecture Overview

The Data.Common command system is designed with clear separation of concerns:

- Command text generation is provider-agnostic where possible.
- Parameters are typed and escaped according to provider rules.
- Execution is mediated through a data connection abstraction, enabling unit testing with mocks.

### Core Components
- `TDbCommandBuilder`: Base class (not abstract) for building database commands; implements `IDbCommandBuilder`
- `TDbTableInfo`/`TDbTableColumn`: Metadata containers for database schemas
- `TDbMetaData`: Abstract base for retrieving database-specific metadata; implements `IDbMetaData`
- `TDbCommand` and `TDbDataReader` (namespace `Prado\Data`, not `Prado\Data\Common`): the command with parameter bindings and its result reader
- Provider-specific implementations: `TMysqlCommandBuilder`, `TPgsqlCommandBuilder`, etc.

The classes in this manual live in `Prado\Data\Common` (and `Prado\Data\Common\<Driver>`) unless noted. Portable code should depend on the interfaces (`IDataMetaData`, `IDataCommandBuilder`, `IDataTableInfo`, `IDataColumn`) described in [INDEX](./INDEX.md).

### Integration Flow
1. A `TDbConnection` is created from a DSN (or from a `TDataSourceConfig` in a module configuration)
2. The connection is activated
3. `TDbMetaData::getInstance($connection)` selects provider-specific metadata class
4. `TDbMetaData::createCommandBuilder($table)` loads the table's `TDbTableInfo` (cached) and returns `TDbTableInfo::createCommandBuilder($connection)`; each driver's table info class overrides that method to return its own builder
5. Builders generate appropriate SQL text using metadata information and return a `TDbCommand`
6. `TDbCommand` handles parameter binding and execution via PDO

---

## Chapter 3: Core Interfaces and Classes

### Main Abstract Classes

- `TDbCommandBuilder` — Concrete base class for constructing database commands for one table, with common operations like limit/offset, ordering, and parameter handling
- `TDbTableInfo` — Container for table metadata including columns, primary keys, and foreign keys
- `TDbTableColumn` — Container for column-specific metadata including type, nullability, and constraints
- `TDbMetaData` — Abstract base for database metadata retrieval

### Command Objects
- `TDbCommand` (`Prado\Data`) — Encapsulates command text, parameters, and execution details with methods for binding and execution.

### Core Functionalities

#### TDbCommandBuilder Methods
```php
// Basic operations
public function createFindCommand($where = '1=1', $parameters = [], $ordering = [], $limit = -1, $offset = -1, $select = '*')
public function createCountCommand($where = '1=1', $parameters = [], $ordering = [], $limit = -1, $offset = -1)
public function createDeleteCommand($where, $parameters = [])
public function createInsertCommand($data)
public function createUpdateCommand($data, $where, $parameters = [])
```

#### TDbTableInfo Properties
```php
public function getTableName()        // Table name
public function getTableFullName()     // Full table name; driver dependent (drivers add schema and quoting)
public function getColumns()           // TMap of column id => TDbTableColumn
public function getColumn($name)       // One column
public function getPrimaryKeys()       // Primary key column names
public function getForeignKeys()       // Foreign key details (tuples of foreign table and column name)
```

#### TDbMetaData Methods
```php
public static function getInstance($connection): ?IDataMetaData  // Factory to get provider-specific meta
public function getTableInfo($tableName = null)  // Get (cached) table metadata
public function clearTableInfo(?string $tableName = null): void  // Evict one or all cached table infos (@since 4.3.3)
public function createCommandBuilder($tableName = null)  // Create builder for table
public function quoteTableName($name)           // Also quoteColumnName(), quoteColumnAlias(); drivers override
abstract public function findTableNames($schema = '')
```

`getTableInfo(null)` does not read the schema; it returns an empty table info keyed by the connection string. Pass a table name to introspect a table.

---

## Chapter 4: Building Commands

Patterns for building commands reliably and safely:
- Always use parameterized queries; never concatenate user input into command text.
- Abstract provider differences behind a common interface.
- Compose complex statements with modular builders or templates.
- Leverage metadata for accurate schema-aware SQL generation.

### Step-by-Step Guide
1. Identify operation type (SELECT/INSERT/UPDATE/DELETE)
2. Create metadata instance with TDbMetaData::getInstance()
3. Get appropriate command builder for table
4. Use builder methods to construct the command
5. Bind parameters via TDbCommand methods
6. Validate command before execution

### Example: Basic Command Construction
```php
// Establish the connection
$connection = new TDbConnection('mysql:host=localhost;dbname=testdb', 'user', 'password');
$connection->setActive(true);

// Get metadata and builder for a table
$metadata = TDbMetaData::getInstance($connection);
$builder = $metadata->createCommandBuilder('users');

// Create a SELECT command using the builder
$command = $builder->createFindCommand(
    'active = :active', 
    ['active' => true], 
    ['name' => 'ASC'],
    10,
    0
);
// Parameters are bound to the TDbCommand using standard bindValue method
```

Further `TDbCommandBuilder` methods: `createCommand($sql)`, `applyCriterias()`, `getSearchExpression($fields, $keywords)`, `createInsertOrIgnoreCommand()` and `createUpsertCommand()` (@since 4.4.0; the base class throws a `TDbException`, and the driver builders override them), `tableExists()`, and the criteria-based factories `createFindCommandFromCriteria()`, `createCountCommandFromCriteria()`, `createUpdateCommandFromCriteria()`, `createDeleteCommandFromCriteria()`, `createPrimaryKeyCriteria()`, `createIndexCriteria()` and `createIndexedFindCommand()` (@since 4.4.0).

An empty `$where` string selects, updates, or deletes every row (no `WHERE` is emitted); the default `'1=1'` of the find and count commands is equivalent.

### Command Building Methods
```php
// Create commands for different operations
// Find command - typically builds SELECT statements
$findCommand = $builder->createFindCommand(
    'status = :status AND created > :date', 
    ['status' => 'active', 'date' => '2024-01-01'],
    ['created' => 'DESC']
);

// Count command - builds COUNT(*) statements
$countCommand = $builder->createCountCommand(
    'region = :region', 
    ['region' => 'north']
);

// Delete command
$deleteCommand = $builder->createDeleteCommand(
    'last_login < :cutoff', 
    ['cutoff' => '2023-01-01']
);

// Insert command
$insertCommand = $builder->createInsertCommand([
    'name' => 'Alice',
    'email' => 'alice@example.com',
    'created' => date('Y-m-d H:i:s')
]);

// Update command
$updateCommand = $builder->createUpdateCommand(
    ['name' => 'Alice Smith', 'updated' => date('Y-m-d H:i:s')],
    'id = :id',
    ['id' => 42]
);
```

---

## Chapter 5: Parameter Handling

Parameters are integral to safe command execution. The Data.Common system supports both named and positional binding while leveraging PDO's native type handling.

### Binding Methods
- `TDbCommand::bindValue($name, $value, $dataType = null)` - Binds a value; with a null type the PDO default (`PARAM_STR`) applies
- `TDbCommand::bindParameter($name, &$value, $dataType = null, $length = null)` - Binds a variable by reference
- Named parameters use `:name`; positional parameters are 1-indexed. `TDbCommandBuilder::bindArrayValues()` accepts either an integer-keyed or a name-keyed array (a leading `:` on the name is optional).

### Parameter Types Mapping
```php
// TDbConnection::PARAM_* constants (equal to the PDO::PARAM_* values) used by Data.Common
TDbConnection::PARAM_BOOL    // Boolean values
TDbConnection::PARAM_NULL    // NULL values
TDbConnection::PARAM_INT     // Integer values
TDbConnection::PARAM_STR     // String values
TDbConnection::PARAM_LOB     // Blob values
```

### Type Resolution Functions
```php
// TDbCommandBuilder::getParamType() - static type resolution (@since 4.3.3;
// getPdoType() is deprecated and forwards to it)
public static function getParamType($value)
{
    switch (gettype($value)) {
        case 'boolean': return TDbConnection::PARAM_BOOL;
        case 'integer': return TDbConnection::PARAM_INT;
        case 'string': return TDbConnection::PARAM_STR;
        case 'NULL': return TDbConnection::PARAM_NULL;
    }
    return null; // floats, arrays and objects have no mapping
}
```

`TDbCommand::getColumnTypeFromValue($value)` (@since 4.4.0) supersedes the static helper: it applies the same mapping, but returns `null` for drivers that do not accept typed parameters (`TDbDriverCapabilities::requiresUntypedParameters()`, for example pdo_ibm). When the result is `null`, omit the type argument of `bindValue()`. `TDbCommandBuilder::bindArrayValues()` does this automatically, and `bindColumnValues()` binds with each column's `getParamType()`.

### Parameter Binding Examples
```php
// Using TDbCommand with standard binding
$command = new TDbCommand($connection, "SELECT * FROM users WHERE id = :id");

// Direct parameter binding (standard PDO approach)
$command->bindValue(':id', 42, PDO::PARAM_INT);
$command->bindValue(':name', 'Alice', PDO::PARAM_STR);

// No type: PDO's default applies (PARAM_STR)
$command->bindValue(':score', 95.5);

// Infer the type from the value (driver aware)
$command->bindValue(':active', true, $command->getColumnTypeFromValue(true));
```

---

## Chapter 6: Command Builders

The Command Builder system is the core of how Data.Common translates abstract commands into database-specific SQL statements. Each database provider has its own implementation to handle dialect-specific requirements.

### Abstract Builder Interface
```php
class TDbCommandBuilder extends \Prado\TComponent implements IDbCommandBuilder {
    // Base methods
    public function createFindCommand($where = '1=1', $parameters = [], $ordering = [], $limit = -1, $offset = -1, $select = '*')
    public function createCountCommand($where = '1=1', $parameters = [], $ordering = [], $limit = -1, $offset = -1)
    public function createDeleteCommand($where, $parameters = [])
    public function createInsertCommand($data)
    public function createUpdateCommand($data, $where, $parameters = [])

    // Utility methods
    public function applyLimitOffset($sql, $limit = -1, $offset = -1)   // drivers override the paging syntax
    public function applyOrdering($sql, $ordering)
    public function bindColumnValues($command, $values)
    public function bindArrayValues($command, $values)
    public function getSelectFieldList($data = '*')                     // returns an array of field expressions
}
```

### Provider-Specific Builders
- `TMysqlCommandBuilder` - MySQL dialect and parameter conventions
- `TSqlSrvCommandBuilder` - T-SQL nuances and parameter syntax
- `TPgsqlCommandBuilder` - PostgreSQL specifics
- `TOracleCommandBuilder` - Oracle quirks and bind variables
- `TSqliteCommandBuilder` - SQLite specifics
- `TIbmCommandBuilder` - IBM DB2; `TFirebirdCommandBuilder` - Firebird

---

## Chapter 7: Data Adapters and Execution

The execution flow requires a data connection abstraction that can run commands and return results.

### Core Objects
- `TDbConnection` — Manages connection lifecycle and the PDO instance
- `TDbCommand` — Carries SQL text and parameters for execution
- `TDbDataReader` — Traverses a result set; rows are associative arrays by default (`PDO::FETCH_ASSOC`; change with `setFetchMode()`)

### Execution Flow
```php
// 1. Open connection via TDbConnection
$connection->setActive(true);

// 2. Prepare TDbCommand with text and parameters
$command = new TDbCommand($connection, "SELECT * FROM users WHERE active = :active");
$command->bindValue(':active', true, PDO::PARAM_BOOL);

// 3. Execute and fetch results
$reader = $command->query();  // Returns TDbDataReader for result sets
// $count = $command->execute(); // Non-query statements: returns the number of affected rows

// 4. Process results
while ($row = $reader->read()) {   // read() returns false when exhausted
    // Process each row...
}

// 5. Cleanup
$reader->close();
```

### Result Handling
```php
// Query result reading
$command = new TDbCommand($connection, "SELECT id, name FROM users");
$reader = $command->query();

// Read single row
$row = $reader->read(); // Single row as associative array, false when no row remains

// Get all remaining rows
$rows = $reader->readAll();

// Close after use
$reader->close();

// Shortcuts on TDbCommand that return data directly:
$all = $command->queryAll();                  // every row
$one = $command->queryRow();                  // first row
$ids = $command->queryColumn();               // first column of every row
$count = (new TDbCommand($connection, 'SELECT COUNT(*) FROM users'))->queryScalar(); // first column of first row; false if no row
```

---

## Chapter 8: Transactions and Batching

Transactions ensure data integrity and batch operations reduce database round trips.

### Transaction Support
```php
// Basic transaction pattern
try {
    $connection->beginTransaction();
    
    $command1 = new TDbCommand($connection, "UPDATE users SET last_login = NOW() WHERE id = :id");
    $command1->bindValue(':id', 42);
    $command1->execute();
    
    $command2 = $connection->createCommand("INSERT INTO log (msg) VALUES (:msg)");
    $command2->bindValue(':msg', 'User logged in');
    $command2->execute();
    
    $connection->commit();
} catch (Exception $e) {
    $connection->rollback();
    throw $e;
}
```

### Batch Operations
```php
// Batch inserting records: one transaction, one builder.
// The builder creates one single-row INSERT per call; it does not emit multi-row INSERTs.
$builder = $metadata->createCommandBuilder('users');
$connection->beginTransaction();
try {
    for ($i = 0; $i < 5000; $i++) {
        $builder->createInsertCommand([
            'name' => 'User ' . $i,
            'email' => 'user' . $i . '@example.com'
        ])->execute();
    }
    $connection->commit();
} catch (Exception $e) {
    $connection->rollback();
    throw $e;
}
```

---

## Chapter 9: Database Selection and Provider Routing

The system automatically selects and routes to the correct database provider based on configuration.

### Connection Based Routing
```php
// Configuration example
$connection = new TDbConnection('mysql:host=localhost;dbname=testdb', 'user', 'password');
$connection->setActive(true);

// TDbMetaData::getInstance selects the correct provider
$metadata = TDbMetaData::getInstance($connection);
// Returns TMysqlMetaData for MySQL connections
```

### Provider Selection Logic
1. The DSN names the driver
2. `TDbMetaData::getInstance($connection)` activates the connection and asks `TDbDriverCapabilities::getMetaDataClass()` for the class of the driver name (`getDriverName()`, lower case)
3. Driver name mapping:
   - 'mysql' → `TMysqlMetaData`
   - 'pgsql' → `TPgsqlMetaData`
   - 'sqlite', 'sqlite2' → `TSqliteMetaData`
   - 'sqlsrv', 'dblib' → `TSqlSrvMetaData`
   - 'oci' → `TOracleMetaData`
   - 'ibm' → `TIbmMetaData`
   - 'firebird', 'interbase' → `TFirebirdMetaData`
4. For a `TDbConnection` the built-in mapping is consulted first and then the `fxDataGetMetaDataClass` event; for any other `IDataConnection` (a Prado Data plugin) the event is consulted first. A driver that neither answers raises a `TDbException` (`dbmetadata_invalid_database_driver`)
5. Factory creates the metadata object (an `IDataMetaData`; a `TDbMetaData` subclass for the built-in drivers)
6. Metadata object's `createCommandBuilder()` creates builder for specific dialect

### Complete Integration Example
```php
// Setup data source
$connection = new TDbConnection('mysql:host=localhost;dbname=testdb', 'user', 'password');
$connection->setActive(true);

// Get database-specific metadata  
$metadata = TDbMetaData::getInstance($connection);

// Create builder for specific table
$builder = $metadata->createCommandBuilder('users');

// Generate commands using correct dialect
$findCommand = $builder->createFindCommand('active = :active', ['active' => true]);
$insertCommand = $builder->createInsertCommand([
    'name' => 'Alice',
    'email' => 'alice@example.com'
]);

// Execute with proper parameter handling
$findCommand->query();   // SELECT returns a reader
$insertCommand->execute();
```

---

## Chapter 10: Testing, Debugging, and Quality

Tests ensure command builders produce correct SQL and parameters across providers.

### Testing Components
1. Unit tests for builders validate SQL generation
2. Integration tests with real databases validate execution
3. Mock connection tests validate parameter handling
4. Performance tests validate efficiency

### Debugging Helpers
```php
// Debug SQL generation
$command = $builder->createFindCommand('id = :id', ['id' => 42]);
echo $command->getText(); // View generated SQL

// The prepared statement text, once the command has been prepared
echo $command->getDebugStatementText();
```

### Quality Metrics
- SQL syntax validation using database engine
- Parameter consistency checking
- Performance benchmarking
- Cross-database compatibility verification

---

## Chapter 11: Practical Examples

### Example A: Complete User Management System
```php
class UserManager {
    private $connection;
    private $builder;

    public function __construct($connection) {
        $this->connection = $connection;
        $metadata = TDbMetaData::getInstance($connection);
        $this->builder = $metadata->createCommandBuilder('users');
    }
    
    public function findActiveUsers($limit = 10) {
        return $this->builder->createFindCommand(
            'active = :active', 
            ['active' => true],
            ['created' => 'DESC'], 
            $limit
        );
    }
    
    public function updateUserStatus($userId, $status) {
        return $this->builder->createUpdateCommand(
            ['status' => $status, 'updated' => date('Y-m-d H:i:s')],
            'id = :id',
            ['id' => $userId]
        );
    }
    
    public function createUser($data) {
        $data['created'] = date('Y-m-d H:i:s');
        return $this->builder->createInsertCommand($data);
    }
}
```

### Example B: Complex Search with Multiple Conditions
```php
function advancedSearch($criteria) {
    $connection = new TDbConnection($dsn, $username, $password);
    $connection->setActive(true);
    
    $metadata = TDbMetaData::getInstance($connection);
    $builder = $metadata->createCommandBuilder('products');
    
    $conditions = [];
    $parameters = [];
    
    if (!empty($criteria['category'])) {
        $conditions[] = 'category = :category';
        $parameters['category'] = $criteria['category'];
    }
    
    if (!empty($criteria['min_price'])) {
        $conditions[] = 'price >= :min_price';
        $parameters['min_price'] = $criteria['min_price'];
    }
    
    if (!empty($criteria['created_after'])) {
        $conditions[] = 'created >= :created_after';
        $parameters['created_after'] = $criteria['created_after'];
    }
    
    $where = implode(' AND ', $conditions);
    
    return $builder->createFindCommand(
        $where,
        $parameters,
        ['created' => 'DESC'],
        $criteria['limit'] ?? 20,
        $criteria['offset'] ?? 0
    );
}
```

### Example C: Data Migration Pattern
```php
function migrateData($sourceTable, $targetTable) {
    $connection = new TDbConnection($dsn, $username, $password);
    $connection->setActive(true);
    
    // One metadata object serves both tables
    $metadata = TDbMetaData::getInstance($connection);
    $sourceBuilder = $metadata->createCommandBuilder($sourceTable);
    
    // Get all records from source
    $selectCommand = $sourceBuilder->createFindCommand('1=1');
    $reader = $selectCommand->query();
    
    // Create target builder for destination
    $targetBuilder = $metadata->createCommandBuilder($targetTable);
    
    // Insert each source row into the target (column names must exist in the target table)
    while ($row = $reader->read()) {
        $insertCommand = $targetBuilder->createInsertCommand($row);
        $insertCommand->execute();
    }
    
    $reader->close();
}
```

---

## Chapter 12: Extending Data.Common

### Creating New Providers
To add a new database provider:

1. Create metadata class extending `TDbMetaData` (or implementing `IDataMetaData` for a non-SQL plugin)
2. Create table info class extending `TDbTableInfo`; override `createCommandBuilder($connection)` to return your builder
3. Create table column class extending `TDbTableColumn`
4. Create command builder class extending `TDbCommandBuilder` (override `applyLimitOffset()`, `createInsertOrIgnoreCommand()`, `createUpsertCommand()` as the dialect needs)
5. Return the class from an `fxDataGetMetaDataClass` handler (or add a built-in mapping in `TDbDriverCapabilities::getBuiltInMetaDataClass()`)

### Code Implementation Example
```php
class TNewDatabaseMetaData extends TDbMetaData {
    // Fully qualified so that the Composer autoloader resolves it
    protected function getTableInfoClass() {
        return \MyPackage\TNewDatabaseTableInfo::class;
    }

    // Convention of the built-in drivers (not declared by TDbMetaData): the column class
    protected function getTableColumnClass() {
        return \MyPackage\TNewDatabaseTableColumn::class;
    }

    // Required: build and return the populated table info for $table
    protected function createTableInfo($table) {
        // Implementation specific to new database
    }

    // Required
    public function findTableNames($schema = '') {
        // Implementation specific to new database
    }
}
```

### Provider Registration
Attach a handler for the global `fxDataGetMetaDataClass` event (a `TComponent` with `getAutoGlobalListen()` true, or a handler attached with `attachEventHandler`); it receives the connection and the lower-case driver name, and returns the class name of an `IDataMetaData` (the last non-null answer wins; a non-conforming class raises a `TDbException`):
```php
public function fxDataGetMetaDataClass($connection, $driver)
{
    return $driver === 'newdb' ? TNewDatabaseMetaData::class : null;
}
```

---

## Chapter 13: Best Practices

Key recommendations for maintainable and secure command-building:
1. Always use parameterized queries
2. Keep command text provider-agnostic when possible
3. Validate parameter presence before execution
4. Prefer explicit types for parameters
5. Centralize provider-specific logic to facilitate maintenance
6. Use the built-in metadata and builder system rather than custom SQL
7. Handle transactions appropriately for data integrity
8. Leverage the framework's abstraction to support multiple database backends

### Code Style Recommendations
```php
// Good - use the framework builders
$builder = $metadata->createCommandBuilder('users');
$command = $builder->createFindCommand('active = :active', ['active' => true]);

// Avoid - direct SQL construction  
$command = new TDbCommand($connection, "SELECT * FROM users WHERE active = " . $active);
```

---

## Chapter 14: Troubleshooting

### Common Issues
- **Mismatched parameter names**: Check that parameter names match exactly between binding and SQL
- **Incorrect type binding**: Ensure parameter types match database expectations
- **Provider-specific syntax errors**: Use appropriate builder classes for each provider
- **Connection lifecycle mismanagement**: Always set connection as active before use

### Quick Diagnostics
- Inspect generated SQL against expected templates using `TDbCommand->getText()`
- Verify parameter collections contain all required values by debugging output
- Enable verbose SQL logging in the data layer
- Check database-specific requirements like schema quoting in different providers

### Performance Issues
- For large result sets, use limit/offset
- Consider batch operations for bulk inserts/updates
- Profile SQL generation and execution times
- Avoid SELECT * in favor of specific column selections

---

## Appendix A: Glossary

- Command: A representation of a database operation with text and parameters.
- Parameter: A value bound to a command to customize behavior safely.
- Provider: A database-specific library that understands dialects and binding.
- Builder: A component that translates an abstract command into provider-specific SQL.
- Metadata: Schema information about database tables, columns, and constraints.
- Connection: An abstraction managing database connections through PDO.
- TableInfo: Container holding metadata about a database table structure.
- TableColumn: Container for column-specific metadata including type and constraints.

---

## Appendix B: Change Log

- 4.3.3 — Added comprehensive Data.Common command-building manual; examples use `TDbConnection($dsn, $user, $password)`; the removed `Mssql` classes and the `mssql`/`mysqli` driver aliases are no longer listed.

---

## Appendix C: Provider Overview

### Provider-Specific Implementations

The Data.Common framework ships with provider-specific implementations under the Data.Common namespace.

#### Core Provider Components

- **MySQL Provider** (`Mysql/`)
  - `TMysqlCommandBuilder`: Extends `TDbCommandBuilder` to handle MySQL dialect
  - `TMysqlTableInfo`: Manages MySQL table metadata with quoted names and schema support 
  - `TMysqlTableColumn`: Maps MySQL column types to PHP types, handles auto-increment detection
  - `TMysqlMetaData`: Retrieves MySQL metadata using SHOW statements and INFORMATION_SCHEMA

- **PostgreSQL Provider**
  - `TPgsqlCommandBuilder`: Extends `TDbCommandBuilder` for PostgreSQL dialect
  - `TPgsqlTableInfo`: Manages PostgreSQL table metadata 
  - `TPgsqlTableColumn`: Maps PostgreSQL column types to PHP types
  - `TPgsqlMetaData`: Retrieves PostgreSQL metadata

- **SQLite Provider**
  - `TSqliteCommandBuilder`: Extends `TDbCommandBuilder` for SQLite dialect
  - `TSqliteTableInfo`: Manages SQLite table metadata
  - `TSqliteTableColumn`: Maps SQLite column types to PHP types
  - `TSqliteMetaData`: Retrieves SQLite metadata

- **SQL Server Provider** (replaces the removed `Mssql` classes)
  - `TSqlSrvCommandBuilder`: Extends `TDbCommandBuilder` for T-SQL dialect
  - `TSqlSrvTableInfo`: Manages MSSQL table metadata
  - `TSqlSrvTableColumn`: Maps MSSQL column types to PHP types
  - `TSqlSrvMetaData`: Retrieves MSSQL metadata

- **IBM DB2 Provider** (`Ibm/`) and **Firebird Provider** (`Firebird/`) follow the same four-class layout.

- **Oracle Provider**
  - `TOracleCommandBuilder`: Extends `TDbCommandBuilder` for Oracle dialect
  - `TOracleTableInfo`: Manages Oracle table metadata  
  - `TOracleTableColumn`: Maps Oracle column types to PHP types
  - `TOracleMetaData`: Retrieves Oracle metadata

### Provider Selection Logic

The system automatically selects and maps to the correct provider based on the database driver in the connection string:

1. Driver name read with `getDriverName()` (the PDO `ATTR_DRIVER_NAME`)
2. `TDbDriverCapabilities::getMetaDataClass()` maps the driver to a metadata class; an unknown driver (and any non-PDO `IDataConnection`) raises `fxDataGetMetaDataClass` for a plugin to answer:
   - 'mysql' → `TMysqlMetaData`
   - 'pgsql' → `TPgsqlMetaData`
   - 'sqlite', 'sqlite2' → `TSqliteMetaData`
   - 'sqlsrv', 'dblib' → `TSqlSrvMetaData`
   - 'oci' → `TOracleMetaData`
   - 'ibm' → `TIbmMetaData`
   - 'firebird', 'interbase' → `TFirebirdMetaData`
3. Factory class `TDbMetaData::getInstance()` returns appropriate instance
4. `createCommandBuilder()` creates specific provider builder

### Integration and Usage

The framework completely abstracts provider differences:

```php
// Configuration example
$connection = new TDbConnection('mysql:host=localhost;dbname=testdb', 'user', 'password');
$connection->setActive(true);

// Framework automatically selects correct builder
$metadata = TDbMetaData::getInstance($connection);
$builder = $metadata->createCommandBuilder('my_table');

// Generated SQL will be MySQL-specific
$command = $builder->createFindCommand('id = :id', ['id' => 1]);
```

---

Notes:
- This manual assumes knowledge of PHP and the Prado Data layer conventions.
- The examples are illustrative; adapt code to your project conventions and version of PHP.