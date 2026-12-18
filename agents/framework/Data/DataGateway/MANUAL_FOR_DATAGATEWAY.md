# Data.DataGateway Manual

This manual documents the complete Data.DataGateway components for the Prado framework. It provides comprehensive documentation of all classes, features, functionality, events, and integration patterns within the PRADO ecosystem. The Data.DataGateway layer provides a powerful abstraction for database operations including querying, inserting, updating, and deleting records without requiring the use of the Active Record pattern.

## Table of Contents

- [Chapter 1: Introduction](#chapter-1-introduction)
  - [1.1 What is Data.DataGateway?](#11-what-is-datadatagateway)
  - [1.2 Purpose and Scope](#12-purpose-and-scope)
  - [1.3 Key Concepts](#13-key-concepts)
- [Chapter 2: Architecture Overview](#chapter-2-architecture-overview)
  - [2.1 Component Hierarchy](#21-component-hierarchy)
  - [2.2 Class Relationships](#22-class-relationships)
  - [2.3 Integration with Data.Common](#23-integration-with-datacommon)
  - [2.4 Request Flow](#24-request-flow)
- [Chapter 3: TTableGateway Class](#chapter-3-ttablegateway-class)
  - [3.1 Overview and Construction](#31-overview-and-construction)
  - [3.2 Find Methods](#32-find-methods)
  - [3.3 Insert, Update, and Delete Methods](#33-insert-update-and-delete-methods)
  - [3.4 Count and Aggregate Methods](#34-count-and-aggregate-methods)
  - [3.5 Dynamic Finder Methods](#35-dynamic-finder-methods)
  - [3.6 SQL-Based Find Methods](#36-sql-based-find-methods)
- [Chapter 4: TDataGatewayCommand Class](#chapter-4-tdatagatewaycommand-class)
  - [4.1 Overview](#41-overview)
  - [4.2 Command Execution Methods](#42-command-execution-methods)
  - [4.3 Primary Key Operations](#43-primary-key-operations)
  - [4.4 Composite Key Handling](#44-composite-key-handling)
  - [4.5 Index-Based Find Operations](#45-index-based-find-operations)
- [Chapter 5: TSqlCriteria Class](#chapter-5-tsqlcriteria-class)
  - [5.1 Overview](#51-overview)
  - [5.2 Condition and Parameters](#52-condition-and-parameters)
  - [5.3 Ordering and Pagination](#53-ordering-and-pagination)
  - [5.4 Select Field Specification](#54-select-field-specification)
- [Chapter 6: Event System](#chapter-6-event-system)
  - [6.1 OnCreateCommand Event](#61-oncreatecommand-event)
  - [6.2 OnExecuteCommand Event](#62-onexecutecommand-event)
  - [6.3 Event Handler Signatures](#63-event-handler-signatures)
  - [6.4 Practical Event Usage](#64-practical-event-usage)
- [Chapter 7: Integration with PRADO](#chapter-7-integration-with-prado)
  - [7.1 Service Integration](#71-service-integration)
  - [7.2 Module Configuration](#72-module-configuration)
  - [7.3 Connection Management](#73-connection-management)
  - [7.4 Unit of Work Patterns](#74-unit-of-work-patterns)
- [Chapter 8: Complete Usage Examples](#chapter-8-complete-usage-examples)
  - [8.1 Basic CRUD Operations](#81-basic-crud-operations)
  - [8.2 Complex Querying](#82-complex-querying)
  - [8.3 Transaction Management](#83-transaction-management)
  - [8.4 Event-Driven Operations](#84-event-driven-operations)
  - [8.5 Dynamic Finder Patterns](#85-dynamic-finder-patterns)
- [Chapter 9: Best Practices](#chapter-9-best-practices)
  - [9.1 Performance Considerations](#91-performance-considerations)
  - [9.2 Security Guidelines](#92-security-guidelines)
  - [9.3 Error Handling](#93-error-handling)
  - [9.4 Code Organization](#94-code-organization)
- [Chapter 10: Troubleshooting](#chapter-10-troubleshooting)
  - [10.1 Common Issues](#101-common-issues)
  - [10.2 Debugging Techniques](#102-debugging-techniques)
  - [10.3 Error Messages](#103-error-messages)
- [Appendix A: Class Reference Summary](#appendix-a-class-reference-summary)
- [Appendix B: Change Log](#appendix-b-change-log)

---

## Chapter 1: Introduction

### 1.1 What is Data.DataGateway?

Data.DataGateway is a data access layer component within the Prado framework that provides a stateless gateway pattern for interacting with database tables. It allows developers to perform database operations including finding records by various criteria, inserting new records, updating existing records, and deleting records without requiring the overhead and complexity of the Active Record pattern.

The Data.DataGateway layer acts as an intermediary between the application and the database, translating method calls into appropriate SQL statements while handling parameter binding, result mapping, and event notification. Each method within the gateway maps input parameters into a SQL call and executes the SQL against a configured database connection.

Unlike Active Record where each record is an object that knows how to persist itself, the Table Gateway pattern treats the entire table as a single entity. This approach is particularly useful when you need to perform bulk operations, when you want to keep your domain objects separate from persistence logic, or when you prefer a more procedural style of data access.

### 1.2 Purpose and Scope

The primary purposes of Data.DataGateway are:

- **Simplified Data Access**: Provide a straightforward interface for common database operations without requiring the creation of individual record classes
- **Database Portability**: Leverage the underlying Data.Common layer to automatically generate database-specific SQL while maintaining a consistent API
- **Event-Driven Hooks**: Allow application code to intercept and modify database operations at key points during command creation and execution
- **Dynamic Query Building**: Support dynamic finder methods that automatically construct query conditions based on method names
- **Metadata Awareness**: Utilize table metadata to automatically handle primary keys, column types, and quoting conventions

The scope of Data.DataGateway encompasses:

- Single-table CRUD (Create, Read, Update, Delete) operations
- Complex query construction with flexible parameter binding
- Primary key and composite key operations
- Pagination with limit and offset
- Ordering and sorting
- Event notification for command logging and result manipulation
- Integration with the broader Prado Data layer including connections, commands, and metadata

### 1.3 Key Concepts

Understanding the following key concepts is essential for effective use of Data.DataGateway:

**Table Gateway Pattern**: A design pattern where a single object acts as an interface to all records in a database table. The gateway is responsible for all data access operations for that table, including queries, inserts, updates, and deletes.

**Stateless Operation**: The TTableGateway is designed to be stateless with respect to data and data objects. Its role is purely to push data back and forth between the application and the database. No state is maintained between method calls.

**Criteria Objects**: The TSqlCriteria class encapsulates all the parameters needed to construct a query, including conditions, parameters, ordering, limit, offset, and select fields. Criteria objects provide a clean, object-oriented way to specify query parameters.

**Command Builder**: The underlying TDataGatewayCommand uses a TDbCommandBuilder (from Data.Common) to generate actual SQL statements. This builder is selected automatically based on the database driver in use, ensuring database portability.

**Event System**: Two events, OnCreateCommand and OnExecuteCommand, allow application code to observe and modify database operations. These events fire at specific points in the command lifecycle, enabling logging, caching, and result manipulation.

**Dynamic Finders**: Magic methods like findByName() or findAllByAgeAndStatus() automatically construct appropriate WHERE clauses based on method name parsing.

---

## Chapter 2: Architecture Overview

### 2.1 Component Hierarchy

The Data.DataGateway layer consists of five primary classes and one interface, each with a distinct responsibility:

**TTableGateway** serves as the primary public interface for application code. It wraps a TDataGatewayCommand and exposes all the public find, insert, update, and delete methods. When a TTableGateway is constructed, it automatically determines the appropriate command builder based on the table name and database connection, then creates an internal TDataGatewayCommand instance.

**TDataGatewayCommand** is the internal command builder and executor. It receives criteria objects from TTableGateway and uses an underlying TDbCommandBuilder to construct and execute database commands. It also manages event raising for command creation and execution.

**IDataCriteria** (@since 4.4.0) is the driver-agnostic criteria contract: `getParameters()`, `getOrdersBy()`, `getLimit()`, `getOffset()`, and `getSelect()`. TTableGateway accepts any implementation wherever it accepts a criteria object, so a non-SQL driver can supply its own.

**TSqlCriteria** implements IDataCriteria for SQL drivers. It stores the SQL condition string, parameter values for binding, ordering specifications, pagination parameters (limit and offset), and select field specifications.

**TDataGatewayEventParameter** is passed to OnCreateCommand event handlers. It contains the command that will be executed (a TDbCommand for SQL drivers) and the criteria that was used to build it.

**TDataGatewayResultEventParameter** is passed to OnExecuteCommand event handlers. It contains the executed command and the result returned from the database. Event handlers can modify the result by calling setResult().

### 2.2 Class Relationships

The relationship between these classes forms a clear hierarchy:

```
TTableGateway
    |
    +-- Contains TDataGatewayCommand
    |       |
    |       +-- Uses TDbCommandBuilder (from Data.Common)
    |               |
    |               +-- Uses TDbMetaData (provider-specific)
    |
    +-- Raises OnCreateCommand (TDataGatewayEventParameter)
    +-- Raises OnExecuteCommand (TDataGatewayResultEventParameter)
```

When you call a method on TTableGateway, the following sequence occurs:

1. The method constructs or receives a TSqlCriteria object containing query parameters
2. The method delegates to the internal TDataGatewayCommand instance
3. TDataGatewayCommand uses the TDbCommandBuilder to create a TDbCommand with bound parameters
4. Before execution, TDataGatewayCommand raises the OnCreateCommand event, passing the command and criteria
5. The command is executed, and the result is passed to the OnExecuteCommand event handler
6. The result is returned to the original caller

### 2.3 Integration with Data.Common

Data.DataGateway builds upon the Data.Common infrastructure to achieve database portability and efficient command construction:

**TDbMetaData** provides the entry point for metadata retrieval. When TTableGateway is constructed with a table name string, it asks the connection for its metadata object (`TDbConnection::getDbMetaData()`, which calls TDbMetaData::getInstance() and activates the connection). The metadata class is determined by the database driver name: mysql, sqlite, pgsql, firebird, sqlsrv, oci, or ibm. A driver without a built-in handler can supply one through the `fxDataGetMetaDataClass` global event.

**TDbCommandBuilder** generates the actual SQL statements. Each provider has its own command builder class (TMysqlCommandBuilder, TPgsqlCommandBuilder, etc.) that extends the base TDbCommandBuilder class. The builder handles:

- SELECT statement construction with column quoting
- WHERE clause generation with parameter placeholders
- ORDER BY clause application
- LIMIT and OFFSET pagination
- INSERT, UPDATE, and DELETE statement generation
- Parameter binding using PDO

**TDbTableInfo and TDbTableColumn** provide schema information. These classes store metadata about table structure including column names, types, primary keys, foreign keys, default values, and nullability. This information is used by the command builder to generate correct SQL.

### 2.4 Request Flow

A complete request flow for a typical find operation:

```
Application Code
    |
    v
TTableGateway::find($criteria, $parameters)
    |
    v
TTableGateway::getCriteria() --> Creates TSqlCriteria from string + parameters
    |
    v
TDataGatewayCommand::find($criteria)
    |
    v
TDataGatewayCommand::getFindCommand($criteria)
    |
    +-- null criteria: createFindCommand() with defaults (no OnCreateCommand)
    |
    v
TDbCommandBuilder::createFindCommandFromCriteria($criteria)
    |
    +-- Reads condition, parameters, ordering, limit, offset, select from criteria
    +-- Calls createFindCommand($where, $params, $ordering, $limit, $offset, $select)
    +-- Uses TDbTableInfo for column quoting and table name
    +-- Uses getSelectFieldList() for column list
    +-- Uses applyOrdering() for ORDER BY clause
    +-- Uses applyLimitOffset() for pagination
    |
    v
Returns TDbCommand with SQL and bound parameters
    |
    v
TDataGatewayCommand::onCreateCommand($command, $criteria)
    |
    +-- Raises OnCreateCommand event
    +-- Event handlers should inspect but not modify the command
    |
    v
$command->queryRow() / query() / execute()
    |
    v
TDataGatewayCommand::onExecuteCommand($command, $result)
    |
    +-- Raises OnExecuteCommand event
    +-- Event handlers can replace the result; the replacement is returned
    |
    v
Return to Application Code
```

---

## Chapter 3: TTableGateway Class

### 3.1 Overview and Construction

TTableGateway is the primary entry point for using the Data.DataGateway layer. It provides a complete interface for all table-level database operations.

**Basic Construction**:

```php
use Prado\Data\DataGateway\TTableGateway;
use Prado\Data\TDbConnection;

// Create a database connection
$dsn = 'mysql:host=localhost;dbname=testdb';
$conn = new TDbConnection($dsn, 'username', 'password');
$conn->setActive(true);

// Create a table gateway for the 'users' table
$gateway = new TTableGateway('users', $conn);

// Now you can perform operations
$user = $gateway->findByPk(1);
```

**Construction with Table Info Object**:

```php
use Prado\Data\DataGateway\TTableGateway;
use Prado\Data\Common\TDbMetaData;
use Prado\Data\TDbConnection;

// Get metadata and table info
$conn = new TDbConnection($dsn, 'username', 'password');
$conn->setActive(true);
$metadata = TDbMetaData::getInstance($conn);
$tableInfo = $metadata->getTableInfo('users');

// Create gateway with table info object
$gateway = new TTableGateway($tableInfo, $conn);
```

**Constructor Details**:

The TTableGateway constructor accepts two parameters:

- **$table**: Either a string containing the table or view name, or an `IDataTableInfo` object (for SQL drivers a TDbTableInfo) containing pre-loaded table metadata. Anything else throws a TDbException (`dbtablegateway_invalid_table_info`).
- **$connection**: An `IDataConnection` instance for the database (TDbConnection for SQL drivers)

When constructed with a string table name, TTableGateway automatically:

1. Gets the connection's metadata object (`getDbMetaData()`), which activates the connection if it is not active
2. Creates a command builder for the specified table
3. Initializes the internal TDataGatewayCommand and attaches to its OnCreateCommand and OnExecuteCommand events

When constructed with a table info object, the table info creates the command builder (`createCommandBuilder($connection)`).

**Properties Available**:

```php
// Get the underlying table info
$tableInfo = $gateway->getTableInfo();

// Get the table name
$tableName = $gateway->getTableName();

// Get the database connection
$conn = $gateway->getDbConnection();

// Check that the table or view exists and is accessible (probe query; never throws)
$exists = $gateway->getTableExists();   // bool

// Last insert id of the most recent insert, null if none
$id = $gateway->getLastInsertId();
```

### 3.2 Find Methods

TTableGateway provides multiple methods for retrieving data from the database. All methods that return multiple rows return a TDbDataReader iterator, while methods that return a single row return an associative array, or `false` when no row matches (`findByPk()` returns `null` for `null` keys).

**find() - Single Record**:

The find() method returns a single record matching the specified criteria:

```php
// With named parameters
$user = $gateway->find(
    'username = :name AND status = :status',
    [':name' => 'admin', ':status' => 'active']
);

// With positional parameters
$user = $gateway->find(
    'username = ? AND status = ?',
    ['admin', 'active']
);

// With individual parameters as arguments
$user = $gateway->find('username = ? AND status = ?', 'admin', 'active');

// With a pre-built TSqlCriteria object
$criteria = new TSqlCriteria('username = ? AND status = ?', ['admin', 'active']);
$user = $gateway->find($criteria);
```

**findAll() - Multiple Records**:

Returns a TDbDataReader containing zero or more matching records:

```php
// Find all active users
$reader = $gateway->findAll('status = ?', ['active']);

// Iterate through results
while ($row = $reader->read()) {
    echo $row['username'] . "\n";
}

// Or fetch all at once
$reader = $gateway->findAll();
$allRows = $reader->readAll();
```

**findByPk() - Find by Primary Key**:

Finds a single record using the primary key value:

```php
// Single primary key
$user = $gateway->findByPk(1);

// Multiple arguments for composite keys
$record = $gateway->findByPk($key1, $key2, $key3);

// As an array
$record = $gateway->findByPk([$key1, $key2, $key3]);
```

**findAllByPks() - Find Multiple by Primary Keys**:

Returns a TDbDataReader with records matching the provided primary keys:

```php
// Multiple single-key records
$reader = $gateway->findAllByPks(1, 2, 3, 4);

// As an array of single keys
$reader = $gateway->findAllByPks([1, 2, 3, 4]);

// Composite keys - each sub-array is one record's key
$reader = $gateway->findAllByPks(
    [$key1, $key2],
    [$key3, $key4]
);

// As an array of composite key arrays
$reader = $gateway->findAllByPks([
    [$key1, $key2],
    [$key3, $key4]
]);
```

**findAll() with Pagination and Ordering**:

`findAll()` accepts only a condition and its parameters (`findAll($criteria = null, $parameters = [])`). Ordering, limit, and offset travel in a TSqlCriteria object, or in `ORDER BY`/`LIMIT`/`OFFSET` clauses at the end of the condition string, which TSqlCriteria moves into its OrdersBy, Limit, and Offset properties:

```php
// Find with ordering
$criteria = new TSqlCriteria('category = ?', ['electronics']);
$criteria->OrdersBy['created_date'] = 'desc';
$criteria->OrdersBy['name'] = 'asc';
$reader = $gateway->findAll($criteria);

// Find with limit and offset for pagination
$criteria = new TSqlCriteria('1=1');
$criteria->OrdersBy['name'] = 'asc';
$criteria->Limit = 10;
$criteria->Offset = 20;   // skip first 20
$reader = $gateway->findAll($criteria);

// The same through the condition string
$reader = $gateway->findAll('1=1 ORDER BY name ASC LIMIT 10 OFFSET 20');
```

### 3.3 Insert, Update, and Delete Methods

**insert() - Insert New Record**:

Inserts a new record into the table and returns the last insert ID if available:

```php
// Basic insert
$gateway->insert([
    'username' => 'newuser',
    'email' => 'newuser@example.com',
    'created_at' => date('Y-m-d H:i:s')
]);

// Insert and get the last insert ID
$id = $gateway->insert([
    'username' => 'newuser',
    'email' => 'newuser@example.com',
    'status' => 'active'
]);

// Insert with auto-increment primary key
$userId = $gateway->insert([
    'name' => 'Alice',
    'email' => 'alice@example.com'
]);
echo "New user ID: $userId";
```

The insert() method returns:

- The last insert ID if the table has an auto-increment column or sequence
- true if the insert was successful and no auto-generated ID is available
- false if no rows were affected

**insertOrIgnore() and upsert() - Insertion Conflicts** (@since 4.4.0):

```php
// Insert, silently ignoring a duplicate key conflict
$id = $gateway->insertOrIgnore(['email' => 'alice@example.com', 'name' => 'Alice']);

// Insert, or on a conflict on the primary key update all non-key columns of $data
$id = $gateway->upsert(['id' => 7, 'name' => 'Alice', 'status' => 'active']);

// Update only the listed columns from $data on a conflict
$gateway->upsert($data, ['status']);

// Explicit override values on a conflict, with a custom conflict target
$gateway->upsert($data, ['status' => 'seen'], ['email']);
```

`insertOrIgnore(array $data): mixed` returns the last insert ID, `true` on ignore, or `false` on failure. `upsert(array $data, ?array $updateData = null, ?array $conflictColumns = null): mixed` returns the last insert ID, `true` on update, or `false` on failure. `$updateData` of `null` updates every non-primary-key column of `$data`; integer-keyed names take those columns from `$data`; string-keyed column-to-value pairs are explicit override values. A `null` `$conflictColumns` targets the primary key.

**update() - Update Records**:

Updates records matching the specified condition:

```php
// Update with string condition
$affected = $gateway->update(
    ['status' => 'inactive', 'updated_at' => date('Y-m-d H:i:s')],
    'last_login < ?',
    ['2024-01-01']
);

// Update with named parameters
$affected = $gateway->update(
    ['status' => 'active'],
    'user_id = :id',
    [':id' => 42]
);

// Update all records (dangerous!)
$affected = $gateway->update(['status' => 'archived'], '1=1');
```

**Updating by primary key**:

[`TTableGateway`](TTableGateway.md) has no `updateByPk()`; update by key with a condition on the key column (`TDataGatewayCommand::updateByPk()` exists for code that holds the command):

```php
// Update a single record by primary key
$affected = $gateway->update(
    ['name' => 'Updated Name', 'status' => 'active'],
    'id = ?',
    1  // primary key value
);

// Update with a composite key
$affected = $gateway->update(
    ['name' => 'Updated Name'],
    'key1 = ? AND key2 = ?',
    $key1,
    $key2
);
```

**deleteAll() - Delete Records**:

Deletes records matching the specified condition:

```php
// Delete with string condition
$deleted = $gateway->deleteAll('status = ?', ['deleted']);

// Delete with named parameters
$deleted = $gateway->deleteAll('last_login < ? AND status = ?', ['2023-01-01', 'inactive']);

// Delete all records (dangerous!)
$deleted = $gateway->deleteAll('1=1');
```

**deleteByPk() - Delete by Primary Key**:

Deletes a single record identified by its primary key:

```php
// Delete by primary key
$deleted = $gateway->deleteByPk(1);

// Delete with multiple primary keys (deletes multiple records)
$deleted = $gateway->deleteByPk(1, 2, 3, 4);

// Delete with composite keys
$deleted = $gateway->deleteByPk([$key1, $key2]);

// Delete multiple composite key records
$deleted = $gateway->deleteByPk(
    [$key1, $key2],
    [$key3, $key4]
);
```

**deleteAllByPks() - Alias**:

An alias for deleteByPk() for semantic consistency:

```php
$deleted = $gateway->deleteAllByPks(1, 2, 3);
```

`deleteByPk()` with `null` or an empty list deletes nothing and returns `0`. Note that `deleteAll()` raises only OnCreateCommand, while `deleteByPk()` raises both events (see Chapter 6).

### 3.4 Count and Aggregate Methods

**count() - Count Matching Records**:

Returns the count of records matching the specified criteria:

```php
// Count all records
$total = $gateway->count();

// Count with condition
$activeCount = $gateway->count('status = ?', ['active']);

// Count with complex condition
$count = $gateway->count(
    'category = ? AND created > ?',
    ['electronics', '2024-01-01']
);

// Count with TSqlCriteria
$criteria = new TSqlCriteria();
$criteria->setCondition('status = ? AND level > ?');
$criteria->setParameters(['admin', 5]);
$count = $gateway->count($criteria);
```

### 3.5 Dynamic Finder Methods

TTableGateway supports dynamic finder methods through PHP's __call magic method. These methods automatically construct appropriate query conditions based on method names.

**Basic Dynamic Finders**:

Method names starting with "findBy" return a single record, while methods starting with "findAllBy" return a TDbDataReader:

```php
// findByName($name) becomes "WHERE name = ?"
$user = $gateway->findByName('Alice');

// findAllByStatus($status) becomes "WHERE status = ?"
$reader = $gateway->findAllByStatus('active');

// findByEmailAndStatus($email, $status) becomes "WHERE email = ? AND status = ?"
$user = $gateway->findByEmailAndStatus('alice@example.com', 'active');

// findAllByCategoryAndCreated($category, $date) becomes "WHERE category = ? AND created = ?"
$reader = $gateway->findAllByCategoryAndCreated('electronics', '2024-01-15');
```

**Using Underscores for AND/OR**:

The operators may be written `And`, `Or`, `_And_`, or `_Or_` (in any letter case), and a single leading underscore after the `findBy`, `findAllBy`, `deleteBy`, or `deleteAllBy` prefix is skipped. The underscore form is the way to separate column names that themselves contain `and` or `or`:

```php
// findBy_Name_Or_Status allows explicit control
$user = $gateway->findBy_Name_Or_Status('alice', 'active');
// Becomes: WHERE name = ? OR status = ?

// findAllBy_Category_And_Status explicitly specifies AND
$reader = $gateway->findAllBy_Category_And_Status('electronics', 'active');
// Becomes: WHERE category = ? AND status = ?
```

The whole condition must be column names joined by these operators; a trailing underscore or operator (`findBy_Name_Or_Status_`, `findByNameAnd`), two columns with no operator, or an unknown column throws. Column names match case-insensitively, and a longer column name is tried before a shorter one it begins with. Each column gets one argument, in order; the arguments may also be passed as a single array.

**Dynamic Delete Methods**:

Methods starting with "deleteBy" or "deleteAllBy" perform delete operations:

```php
// deleteByStatus($status) - delete all where status matches
$deleted = $gateway->deleteByStatus('inactive');

// deleteAllByCategory($category) - same behavior
$deleted = $gateway->deleteAllByCategory('archived');

// deleteByEmail($email) - deletes every row whose email matches
$deleted = $gateway->deleteByEmail('user@example.com');
```

Both prefixes delete all matching rows and return the number deleted.

**Error Handling for Dynamic Methods**:

Dynamic methods throw a TDbException when:

- There are fewer arguments than conditions in the method name (`dbtablegateway_mismatch_args_exception`)
- The condition is not column names of the table joined by And/Or (`dbtablegateway_mismatch_column_name`)

Method names with any other prefix fall through to `TComponent::__call()`, which calls behavior methods and throws for an unknown method.

```php
try {
    // This will throw if 'nonexistent_column' doesn't exist
    $user = $gateway->findByNonexistentColumn('value');
} catch (TDbException $e) {
    echo "Invalid column: " . $e->getMessage();
}
```

### 3.6 SQL-Based Find Methods

For complex queries that cannot be expressed through the standard finder methods, TTableGateway provides SQL-based finders that accept arbitrary SQL.

**findBySql() - Single Record with Custom SQL**:

```php
// Basic usage with positional parameters
$user = $gateway->findBySql(
    'SELECT * FROM users WHERE username = ? AND password = ?',
    [$username, $password]
);

// With named parameters
$user = $gateway->findBySql(
    'SELECT * FROM users WHERE id = :id AND status = :status',
    [':id' => 1, ':status' => 'active']
);

// Returns false if no matching record
if ($user) {
    echo $user['username'];
}
```

**findAllBySql() - Multiple Records with Custom SQL**:

```php
// Find all users with custom SQL
$reader = $gateway->findAllBySql(
    'SELECT * FROM users WHERE status = ? ORDER BY created DESC LIMIT 10',
    ['active']
);

// Process results
while ($row = $reader->read()) {
    echo $row['username'] . "\n";
}
```

**Important Note on SQL-Based Finders**:

When using SQL-based finders, the SQL text is used as the criteria's Condition, with one exception: a trailing `ORDER BY`, `LIMIT`, or `OFFSET` clause (outside quotes and parentheses) is moved into the criteria's OrdersBy, Limit, and Offset, and the command builder appends it again through `applyOrdering()` and `applyLimitOffset()`. The `ORDER BY` names must therefore be columns of the gateway's table or expressions containing parentheses. The rest of the query reaches the database unmodified. This means:

- Table and column names should use the actual database names
- The query should be compatible with the target database engine
- Parameter binding follows the same rules as other methods
- The SELECT should select all columns needed, as the gateway doesn't add columns automatically

---

## Chapter 4: TDataGatewayCommand Class

### 4.1 Overview

TDataGatewayCommand is the command builder and executor that sits between TTableGateway and the underlying TDbCommandBuilder (TActiveRecordGateway uses it the same way). While TTableGateway provides the public API and handles argument normalization, TDataGatewayCommand handles the actual command construction, parameter binding, and event raising.

**Direct Usage**:

While most users will interact only with TTableGateway, TDataGatewayCommand can be used directly when you need more control:

```php
use Prado\Data\DataGateway\TDataGatewayCommand;
use Prado\Data\Common\TDbMetaData;

// Get builder
$conn = new TDbConnection($dsn, $user, $pass);
$conn->setActive(true);
$metadata = TDbMetaData::getInstance($conn);
$builder = $metadata->createCommandBuilder('users');

// Create command
$cmd = new TDataGatewayCommand($builder);

// Use its methods directly
$cmd->delete(new TSqlCriteria('status = ?', ['deleted']));
```

**Key Properties**:

```php
// Get the underlying table info
$tableInfo = $cmd->getTableInfo();

// Get the database connection
$conn = $cmd->getDbConnection();

// Get the command builder
$builder = $cmd->getBuilder();
```

### 4.2 Command Execution Methods

TDataGatewayCommand provides the following execution methods:

**find() - Find Single Record**:

```php
public function find($criteria)
{
    $command = $this->getFindCommand($criteria);
    return $this->onExecuteCommand($command, $command->queryRow());
}
```

**findAll() - Find Multiple Records**:

```php
public function findAll($criteria)
{
    $command = $this->getFindCommand($criteria);
    return $this->onExecuteCommand($command, $command->query());
}
```

**findBySql() - Find with Custom SQL**:

```php
public function findBySql($criteria)
{
    $command = $this->getSqlCommand($criteria);
    return $this->onExecuteCommand($command, $command->queryRow());
}
```

**findAllBySql() - Find Multiple with Custom SQL**:

```php
public function findAllBySql($criteria)
{
    $command = $this->getSqlCommand($criteria);
    return $this->onExecuteCommand($command, $command->query());
}
```

**insert() - Insert Record**:

```php
public function insert($data)
{
    $command = $this->getBuilder()->createInsertCommand($data);
    $this->onCreateCommand($command, new TSqlCriteria(null, $data));
    $this->prepareCommand($command);
    if ($this->onExecuteCommand($command, $command->execute()) > 0) {
        $value = $this->getLastInsertID();
        return $value !== null ? $value : true;
    }
    return false;
}
```

`prepareCommand()` (@since 4.3.3) calls `prepare()` only when the command is an `IDbCommand`; the command of a non-SQL driver is left as it is. `insertOrIgnore()` and `upsert()` (@since 4.4.0) follow the same pattern with `createInsertOrIgnoreCommand()` and `createUpsertCommand()`.

**update() - Update Records**:

```php
public function update($data, $criteria)
{
    $command = $this->getBuilder()->createUpdateCommandFromCriteria($data, $criteria);
    $this->onCreateCommand($command, $criteria);
    return $this->onExecuteCommand($command, $command->execute());
}
```

**delete() - Delete Records**:

```php
public function delete($criteria)
{
    $command = $this->getBuilder()->createDeleteCommandFromCriteria($criteria);
    $this->onCreateCommand($command, $criteria);
    return $command->execute();   // OnExecuteCommand is not raised
}
```

**count() - Count Records**:

```php
public function count($criteria)
{
    if ($criteria === null) {
        return (int) $this->getBuilder()->createCountCommand()->queryScalar();
    }
    $command = $this->getBuilder()->createCountCommandFromCriteria($criteria);
    $this->onCreateCommand($command, $criteria);
    return $this->onExecuteCommand($command, (int) $command->queryScalar());
}
```

**getFindCommand()** (protected) builds the command used by `find()` and `findAll()`: a `null` criteria gives `createFindCommand()` with no event; otherwise `createFindCommandFromCriteria($criteria)` followed by OnCreateCommand. **getLastInsertID()** returns the builder's last insert ID, `null` if none. **createCriteriaFromString($method, $condition, $args)** builds the TSqlCriteria of a dynamic finder.

### 4.3 Primary Key Operations

TDataGatewayCommand provides convenience methods for primary key operations:

**findByPk()**:

```php
public function findByPk($keys)
{
    if ($keys === null) {
        return null;
    }
    $criteria = $this->getBuilder()->createPrimaryKeyCriteria($keys);
    $command = $this->getBuilder()->createFindCommandFromCriteria($criteria);
    $this->onCreateCommand($command, $criteria);
    return $this->onExecuteCommand($command, $command->queryRow());
}
```

**findAllByPk()**:

```php
public function findAllByPk($keys)
{
    $primary = $this->getTableInfo()->getPrimaryKeys();
    $keyValues = $this->normalizeCompositeKeyValues($primary, (array) $keys);
    $criteria = $this->getBuilder()->createIndexCriteria($primary, $keyValues);
    $command = $this->getBuilder()->createFindCommandFromCriteria($criteria);
    $this->onCreateCommand($command, $criteria);
    return $this->onExecuteCommand($command, $command->query());
}
```

**updateByPk()**:

```php
public function updateByPk($data, $keys)
{
    return $this->update($data, $this->getBuilder()->createPrimaryKeyCriteria($keys));
}
```

**deleteByPk()**:

```php
public function deleteByPk($keys)
{
    $keys = $keys === null ? [] : (array) $keys;
    if (count($keys) === 0) {
        return 0;
    }
    $primary = $this->getTableInfo()->getPrimaryKeys();
    $keyValues = $this->normalizeCompositeKeyValues($primary, $keys);
    $criteria = $this->getBuilder()->createIndexCriteria($primary, $keyValues);
    $command = $this->getBuilder()->createDeleteCommandFromCriteria($criteria);
    $this->onCreateCommand($command, $criteria);
    return $this->onExecuteCommand($command, $command->execute());
}
```

`createPrimaryKeyCriteria()` and `createIndexCriteria()` are `IDataCriteriaBuilder` methods (@since 4.4.0) that return a TSqlCriteria.

### 4.4 Composite Key Handling

TDataGatewayCommand handles composite (multi-column) primary keys by accepting arrays of values:

**normalizeCompositeKeyValues()** (protected, @since 4.4.0):

This method validates and normalizes the key values for `findAllByPk()` and `deleteByPk()`; the builder's `createIndexCriteria()` then forms the condition for the primary key columns:

```php
protected function normalizeCompositeKeyValues(array $primary, array $values): array
{
    $count = count($primary);
    $tableName = $this->getTableInfo()->getTableFullName();

    if ($count === 0) {
        throw new TDbException('dbtablegateway_no_primary_key_found', $tableName);
    }

    if (count($values) === 0) {
        throw new TDbException('dbtablegateway_missing_pk_values', $tableName);
    }

    // Handle single composite key passed as flat array
    if ($count > 1 && (!isset($values[0]) || !is_array($values[0]))) {
        $values = [$values];
    }

    // Validate key count
    if ($count > 1 && count($values[0]) !== $count) {
        throw new TDbException('dbtablegateway_pk_value_count_mismatch', $tableName);
    }

    return $values;
}
```

The former `getCompositeKeyCondition()`, `getPrimaryKeyCondition()`, and `quoteTuple()` helpers remain as protected methods deprecated since 4.3.3.

**Example Composite Key Usage**:

```php
// Table with composite key (table_id, user_id)
// Find by composite key
$record = $gateway->findByPk([$tableId, $userId]);

// Find all by composite keys
$reader = $gateway->findAllByPks(
    [$tableId1, $userId1],
    [$tableId2, $userId2]
);

// Update by composite key
$gateway->update(
    ['status' => 'completed'],
    'table_id = ? AND user_id = ?',
    $tableId,
    $userId
);

// Delete by composite key
$gateway->deleteByPk([$tableId, $userId]);
```

### 4.5 Index-Based Find Operations

TDataGatewayCommand supports finding records by arbitrary indexes (not just primary keys) through the findAllByIndex() method:

**findAllByIndex()**:

```php
public function findAllByIndex($criteria, $fields, $values)
{
    $command = $this->getBuilder()->createIndexedFindCommand($criteria, $fields, $values);
    $this->onCreateCommand($command, $criteria);
    return $this->onExecuteCommand($command, $command->query());
}
```

`createIndexedFindCommand()` joins the index condition and the criteria's own condition as `(index) AND (condition)` on a copy, so the caller's criteria is not modified; the criteria's parameters, ordering, limit, offset, and select carry over. The criteria must be an object; `null` is not accepted. `findAllByIndex()` is on TDataGatewayCommand only, not on TTableGateway.

**Using Index-Based Find**:

```php
// Find all users with specific email and status
$criteria = new TSqlCriteria();
// $cmd is a TDataGatewayCommand; $values holds one value array per row,
// paired with $fields by position
$reader = $cmd->findAllByIndex(
    $criteria,
    ['email', 'status'],                 // Fields to match
    [['user@example.com', 'active']]     // One row of values to match
);

// Find with additional condition
$criteria = new TSqlCriteria('level > ?', [5]);
$reader = $cmd->findAllByIndex(
    $criteria,
    ['department'],
    ['sales', 'support']                 // One column: department IN ('sales', 'support')
);
```

**getIndexKeyCondition() Helper**:

The helper, deprecated since 4.3.3 in favor of `createIndexCriteria()`, returns the WHERE condition for index-based operations. It delegates to `TDbCommandBuilder::getIndexCondition()`:

```php
public function getIndexKeyCondition($table, $fields, $values)
{
    return $this->getBuilder()->getIndexCondition($fields, $values, $table);
}
```

| Input | Condition |
|---|---|
| no values | `1=0` |
| one field | `t.a IN ('1', '2')` |
| several fields, one row | `(t.a = '1' AND t.b = 'x')` |
| several fields, several rows | `((t.a = '1' AND t.b = 'x') OR (t.a = '2' AND t.b = 'y'))` |

---

## Chapter 5: TSqlCriteria Class

### 5.1 Overview

TSqlCriteria encapsulates all parameters needed to construct a database query. It provides an object-oriented way to specify conditions, parameters, ordering, pagination, and select fields separately from the actual query execution.

**Basic Construction**:

```php
use Prado\Data\DataGateway\TSqlCriteria;

// Empty criteria (selects all)
$criteria = new TSqlCriteria();

// With condition only
$criteria = new TSqlCriteria('status = ?', ['active']);

// With condition and parameters
$criteria = new TSqlCriteria(
    'username = :name AND status = :status',
    [':name' => 'admin', ':status' => 'active']
);

// With multiple parameters as arguments
$criteria = new TSqlCriteria(
    'username = ? AND status = ?',
    'admin',
    'active'
);
```

### 5.2 Condition and Parameters

**getCondition() and setCondition()**:

```php
// Get the WHERE condition string
$condition = $criteria->getCondition();

// Set a condition
$criteria->setCondition('status = ? AND level > ?');
$criteria->setParameters(['admin', 5]);
```

**Auto-Parsing of LIMIT, OFFSET, and ORDER BY**:

The setCondition() method automatically extracts LIMIT, OFFSET, and ORDER BY clauses from a condition string:

```php
// Condition with ORDER BY
$criteria->setCondition('status = ? ORDER BY created DESC');
// Result: condition = 'status = ?', ordering handled separately

// Condition with LIMIT
$criteria->setCondition('status = ? LIMIT 10');
// Result: condition = 'status = ?', limit = 10

// Condition with OFFSET
$criteria->setCondition('status = ? OFFSET 20');
// Result: condition = 'status = ?', offset = 20

// Combined
$criteria->setCondition('status = ? ORDER BY name ASC LIMIT 10 OFFSET 20');
// Result: condition = 'status = ?', ordering = name ASC, limit = 10, offset = 20

// Also LIMIT offset, row_count
$criteria->setCondition('status = ? LIMIT 20, 10');
// Result: limit = 10, offset = 20
```

Only clauses outside quoted text (`'...'`, `"..."`, `` `...` ``) and outside parentheses are moved, so a string literal or a subquery that contains these words stays in the condition. A `null` or empty condition resets it; `'0'` and other numeric values are conditions. An `ORDER BY` string is split on commas into column and direction pairs (direction defaults to `asc`). Passing `null` as the parameters argument of the constructor binds `null` as the first parameter; omit the argument or pass `[]` for none.

**getParameters() and setParameters()**:

```php
// Get parameter collection
$params = $criteria->getParameters();
foreach ($params as $name => $value) {
    echo "$name = $value\n";
}

// Set parameters (an array or any ArrayAccess; anything else throws
// TInvalidDataTypeException, sqlcriteria_parameters_invalid)
$criteria->setParameters([':id' => 1, ':status' => 'active']);

// Modify parameters directly
$criteria->getParameters()[':name'] = 'Alice';
```

**getIsNamedParameters()**:

```php
// Check if parameters are named or positional
if ($criteria->getIsNamedParameters()) {
    // Use named parameters
    $command->bindValue(':id', 1);
} else {
    // Use positional parameters
    $command->bindValue(1, 1);
}
```

### 5.3 Ordering and Pagination

**getOrdersBy() and setOrdersBy()**:

```php
// Get ordering collection
$orders = $criteria->getOrdersBy();
foreach ($orders as $column => $direction) {
    echo "$column $direction\n";
}

// Set ordering as array
$criteria->setOrdersBy(['created' => 'DESC', 'name' => 'ASC']);

// Set ordering as string (comma-separated)
$criteria->setOrdersBy('created DESC, name ASC');

// Set ordering as single string
$criteria->setOrdersBy('created DESC');
```

**getLimit() and setLimit()**:

```php
// Get limit
$limit = $criteria->getLimit();

// Set limit
$criteria->setLimit(10);
```

**getOffset() and setOffset()**:

```php
// Get offset
$offset = $criteria->getOffset();

// Set offset
$criteria->setOffset(20);
```

**Pagination Example**:

```php
// First page (items 0-9)
$page1 = new TSqlCriteria();
$page1->setCondition('1=1');
$page1->setOrdersBy(['name' => 'ASC']);
$page1->setLimit(10);
$page1->setOffset(0);

// Second page (items 10-19)
$page2 = new TSqlCriteria();
$page2->setCondition('1=1');
$page2->setOrdersBy(['name' => 'ASC']);
$page2->setLimit(10);
$page2->setOffset(10);
```

### 5.4 Select Field Specification

TSqlCriteria allows you to specify which fields are selected, overriding the default SELECT * behavior:

**getSelect() and setSelect()**:

```php
// Get current select specification
$select = $criteria->getSelect(); // Default is '*'

// Set specific columns
$criteria->setSelect(['id', 'username', 'email']);

// Set with aliases
$criteria->setSelect(['user_id' => 'id', 'user_name' => 'username']);

// Set a string, used without modification
$criteria->setSelect('*');

// Set with aggregate functions
$criteria->setSelect(['count' => 'COUNT(*)', 'max_level' => 'MAX(level)']);

// Set NULL for custom expressions
$criteria->setSelect(['custom_value' => 'NULL']);
```

**Select Specification Rules**:

The Select value is stored as given and interpreted by `TDbCommandBuilder::getSelectFieldList()` (@since 3.1.7) when the find command is built:

- **String** (default `'*'`): used without modification
- **null**: `createFindCommandFromCriteria()` treats it as `'*'`
- **Array of column names**: those columns, quoted
- **Array with 'key => value' where value is a column name**: column AS key (aliasing)
- **Array with 'key => expression' where expression contains a function**: expression AS key
- **Array with 'NULL'**: NULL AS key
- **`*` as a key or value in an array**: adds the full list of quoted table column names

Only find commands (`find()`, `findAll()`, `findByPk()`, `findAllByPk()`, `findAllByIndex()`) use Select.

---

## Chapter 6: Event System

The Data.DataGateway event system allows application code to intercept and modify database operations at two key points: when a command is prepared, and when a command has executed. This enables powerful patterns for logging, caching, auditing, and result manipulation.

### 6.1 OnCreateCommand Event

The OnCreateCommand event is raised after a TDbCommand has been created and parameter binding is complete, but before the command is executed. Event handlers receive a TDataGatewayEventParameter object containing the command and criteria. TTableGateway re-raises the event raised by its TDataGatewayCommand, so handlers attach to the gateway.

**When It Fires**:

```php
// Inside TDataGatewayCommand::getFindCommand(), used by find() and findAll()
$command = $this->getBuilder()->createFindCommandFromCriteria($criteria);
$this->onCreateCommand($command, $criteria);  // Event fires here
return $command;
```

It does not fire for `find()`/`findAll()`/`count()` with a `null` criteria. For `insert()`, `insertOrIgnore()`, and `upsert()` the criteria is `new TSqlCriteria(null, $data)`, so the data are its parameters.

**Event Handler Example**:

```php
use Prado\Data\DataGateway\TDataGatewayEventParameter;

// Attach event handler
$gateway->OnCreateCommand[] = function($sender, $param) {
    /** @var TDataGatewayEventParameter $param */
    $command = $param->getCommand();
    $criteria = $param->getCriteria();
    
    // Log the SQL
    echo "Executing: " . $command->getText() . "\n";
    
    // Inspect criteria
    if ($criteria instanceof TSqlCriteria) {
        echo "Condition: " . $criteria->getCondition() . "\n";
    }
};
```

**What Event Handlers Can Do**:

- Inspect the SQL command text
- Inspect bound parameters
- Inspect the criteria object
- Add logging or tracing
- Implement query caching by storing the command

**What Event Handlers Should Not Do**:

- Modify the command (its text is built and its parameters are bound)
- Modify the criteria (it has already been used to build the command)
- Bind additional parameters (the command is ready to execute)

The event cannot cancel or replace the execution; to change a result, use OnExecuteCommand.

### 6.2 OnExecuteCommand Event

The OnExecuteCommand event is raised after a command has been executed and the result is available. Event handlers receive a TDataGatewayResultEventParameter object containing the command and the result. Unlike OnCreateCommand, handlers can modify the result.

**When It Fires**:

```php
public function find($criteria)
{
    $command = $this->getFindCommand($criteria);   // raises OnCreateCommand
    return $this->onExecuteCommand($command, $command->queryRow());
    //          ^^^^^^^^^^^^^^^^^ Event fires here with the result
}
```

`onExecuteCommand()` returns the parameter's Result after the handlers ran, and that value is what the operation returns. `TDataGatewayCommand::delete()` (so `TTableGateway::deleteAll()` and the `deleteBy...` dynamic methods) and `count(null)` do not raise OnExecuteCommand; `deleteByPk()` does. The return value of a handler is ignored; set the result with `setResult()`.

**Event Handler Example - Modifying Results**:

```php
// Transform results before returning
$gateway->OnExecuteCommand[] = function($sender, $param) {
    /** @var TDataGatewayResultEventParameter $param */
    $result = $param->getResult();
    
    if (is_array($result)) {
        // Add computed field
        $result['full_name'] = $result['first_name'] . ' ' . $result['last_name'];
        
        // Remove sensitive data
        unset($result['password_hash']);
        
        // Set modified result
        $param->setResult($result);
    }
    
    return $result;
};
```

**Event Handler Example - Logging Results**:

```php
// Log query results
$gateway->OnExecuteCommand[] = function($sender, $param) {
    $result = $param->getResult();
    $command = $param->getCommand();
    
    if ($result instanceof TDbDataReader) {
        // Do not iterate the reader here: it is forward-only, and the
        // caller would receive an exhausted reader.
        Prado::trace("Query returned a reader: " . $command->getText());
    } elseif (is_array($result)) {
        Prado::trace("Query returned 1 row: " . $command->getText());
    } else {
        Prado::trace("Query returned scalar: " . var_export($result, true));
    }
};
```

### 6.3 Event Handler Signatures

Event handlers must follow the PRADO event handler signature:

```php
function eventHandlerName($sender, $param)
{
    // $sender - the object that raised the event (TTableGateway)
    // $param - the event parameter object
}
```

**For OnCreateCommand**:

```php
use Prado\Data\DataGateway\TDataGatewayEventParameter;

function onCreateCommandHandler($sender, TDataGatewayEventParameter $param)
{
    $command = $param->getCommand();      // TDbCommand
    $criteria = $param->getCriteria();   // TSqlCriteria or mixed
}
```

**For OnExecuteCommand**:

```php
use Prado\Data\DataGateway\TDataGatewayResultEventParameter;

function onExecuteCommandHandler($sender, TDataGatewayResultEventParameter $param)
{
    $command = $param->getCommand();  // TDbCommand
    $result = $param->getResult();   // varies by method
    // Can call $param->setResult($newResult) to modify
}
```

### 6.4 Practical Event Usage

**Query Logging**:

```php
class QueryLogger
{
    private $logFile;
    
    public function __construct($logFile)
    {
        $this->logFile = $logFile;
    }
    
    public function logCommand($sender, $param)
    {
        $command = $param->getCommand();
        $sql = $command->getText();
        
        $message = sprintf(
            "[%s] SQL: %s\n",
            date('Y-m-d H:i:s'),
            $sql
        );
        
        file_put_contents($this->logFile, $message, FILE_APPEND);
    }
    
    public function logResult($sender, $param)
    {
        $result = $param->getResult();
        if (is_array($result)) {
            $count = count($result);
        } elseif ($result instanceof TDbDataReader) {
            $count = 'reader';
        } else {
            $count = var_export($result, true);
        }
        
        $message = sprintf(
            "[%s] Result: %s\n",
            date('Y-m-d H:i:s'),
            $count
        );
        
        file_put_contents($this->logFile, $message, FILE_APPEND);
    }
}

// Usage
$logger = new QueryLogger('/var/log/queries.log');
$gateway->OnCreateCommand[] = [$logger, 'logCommand'];
$gateway->OnExecuteCommand[] = [$logger, 'logResult'];
```

**Query Auditing**:

```php
class AuditTrail
{
    private $auditGateway;
    
    public function __construct($auditGateway)
    {
        $this->auditGateway = $auditGateway;
    }
    
    public function auditQuery($sender, $param)
    {
        $command = $param->getCommand();
        $userId = Prado::getApplication()->getUser()?->getName();
        
        $this->auditGateway->insert([
            'user_id' => $userId,
            'action' => 'SELECT',
            'sql' => $command->getText(),
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
}
```

**Result Post-Processing**:

The events cannot skip the database call: OnCreateCommand has no result to set, and OnExecuteCommand fires after the command ran. A result cache that avoids the query therefore cannot be built on these events; they can record or replace a result that was already fetched. A TDbDataReader is forward-only and not cacheable, so copy it with `readAll()` first:

```php
class RowCapture
{
    public $lastRows = [];

    public function capture($sender, $param)
    {
        $result = $param->getResult();
        if ($result instanceof TDbDataReader) {
            $rows = $result->readAll();
            $this->lastRows = $rows;
            // Hand the caller a replacement for the consumed reader
            $param->setResult(new \ArrayIterator($rows));
        }
    }
}

$capture = new RowCapture();
$gateway->OnExecuteCommand[] = [$capture, 'capture'];
```

The replacement is not a TDbDataReader, so code that calls reader methods such as `read()` on the result needs the same methods; weigh this before replacing a reader.

---

## Chapter 7: Integration with PRADO

### 7.1 Service Integration

Data.DataGateway integrates with the PRADO service architecture through the standard service and module patterns.

**Configuring a Shared Connection**:

A TDbConnection is not a module or service itself. Declare it with the `TDataSourceConfig` module, which builds the connection from a nested `<database>` element:

```xml
<!-- In application configuration (application.xml) -->
<modules>
    <module id="db" class="Prado\Data\TDataSourceConfig">
        <database ConnectionString="mysql:host=localhost;dbname=mydb"
                  Username="user"
                  Password="pass" />
    </module>
</modules>
```

**Accessing the Connection**:

```php
// In a page or service
class MyPage extends TPage
{
    protected function getDbConnection()
    {
        return $this->getApplication()->getModule('db')->getDbConnection();
    }
    
    protected function getUserGateway()
    {
        return new TTableGateway('users', $this->getDbConnection());
    }
}
```

### 7.2 Module Configuration

For more complex applications, you can create a dedicated module to manage data gateways:

```php
class DataGatewayModule extends TModule
{
    private $_connections = [];
    private $_gateways = [];
    
    public function init($config)
    {
        // Load connection configurations
        $this->loadConnections();
    }
    
    protected function loadConnections()
    {
        // From module configuration
    }
    
    public function getConnection($name = 'default')
    {
        if (!isset($this->_connections[$name])) {
            // Create connection based on configuration
            $this->_connections[$name] = $this->createConnection($name);
        }
        return $this->_connections[$name];
    }
    
    public function getTableGateway($table, $connectionName = 'default')
    {
        $key = $connectionName . '.' . $table;
        if (!isset($this->_gateways[$key])) {
            $this->_gateways[$key] = new TTableGateway(
                $table,
                $this->getConnection($connectionName)
            );
        }
        return $this->_gateways[$key];
    }
    
    protected function createConnection($name)
    {
        // Load config and create connection
        $conn = new TDbConnection($this->getConnectionString($name));
        $conn->setActive(true);
        return $conn;
    }
}
```

### 7.3 Connection Management

**Connection Pooling**:

While TDbConnection doesn't have built-in pooling, you can implement connection management at the application level:

```php
class ConnectionManager
{
    private static $_connections = [];
    
    public static function getConnection($key, $dsn, $username, $password)
    {
        if (!isset(self::$_connections[$key])) {
            $conn = new TDbConnection($dsn, $username, $password);
            $conn->setActive(true);
            self::$_connections[$key] = $conn;
        }
        return self::$_connections[$key];
    }
    
    public static function closeConnection($key)
    {
        if (isset(self::$_connections[$key])) {
            self::$_connections[$key]->setActive(false);
            unset(self::$_connections[$key]);
        }
    }
}
```

**Lazy Connection Activation**:

```php
$conn = new TDbConnection($dsn, $username, $password);   // Not yet open

$gateway = new TTableGateway('users', $conn);
// Constructing the gateway with a table name reads the table metadata,
// which activates the connection here.

$user = $gateway->findByPk(1);
```

### 7.4 Unit of Work Patterns

While Data.DataGateway doesn't implement the Unit of Work pattern directly, you can use it in combination with transactions for coordinated updates:

```php
class UnitOfWork
{
    private $connection;
    private $inserts = [];
    private $updates = [];
    private $deletes = [];
    
    public function __construct($connection)
    {
        $this->connection = $connection;
    }
    
    public function registerNew($table, $data)
    {
        $this->inserts[$table][] = $data;
    }
    
    public function registerDirty($table, $data, $condition, $params)
    {
        $this->updates[$table][] = [$data, $condition, $params];
    }
    
    public function registerDeleted($table, $condition, $params)
    {
        $this->deletes[$table][] = [$condition, $params];
    }
    
    public function commit()
    {
        $this->connection->beginTransaction();
        
        try {
            foreach ($this->inserts as $table => $records) {
                $gateway = new TTableGateway($table, $this->connection);
                foreach ($records as $data) {
                    $gateway->insert($data);
                }
            }
            
            foreach ($this->updates as $table => $operations) {
                $gateway = new TTableGateway($table, $this->connection);
                foreach ($operations as $op) {
                    [$data, $condition, $params] = $op;
                    $gateway->update($data, $condition, $params);
                }
            }
            
            foreach ($this->deletes as $table => $operations) {
                $gateway = new TTableGateway($table, $this->connection);
                foreach ($operations as $op) {
                    [$condition, $params] = $op;
                    $gateway->deleteAll($condition, $params);
                }
            }
            
            $this->connection->commit();
            
            // Clear registered operations
            $this->inserts = [];
            $this->updates = [];
            $this->deletes = [];
            
        } catch (Exception $e) {
            $this->connection->rollback();
            throw $e;
        }
    }
}
```

---

## Chapter 8: Complete Usage Examples

### 8.1 Basic CRUD Operations

**User Management Example**:

```php
class UserService
{
    private $gateway;
    
    public function __construct($connection)
    {
        $this->gateway = new TTableGateway('users', $connection);
    }
    
    public function createUser($username, $email, $password)
    {
        // Hash password (in real application)
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        return $this->gateway->insert([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function getUserById($id)
    {
        return $this->gateway->findByPk($id);
    }
    
    public function getUserByUsername($username)
    {
        return $this->gateway->find('username = ?', [$username]);
    }
    
    public function getActiveUsers($limit = 100, $offset = 0)
    {
        $criteria = new TSqlCriteria('status = ?', ['active']);
        $criteria->OrdersBy['created_at'] = 'desc';
        $criteria->Limit = $limit;
        $criteria->Offset = $offset;
        return $this->gateway->findAll($criteria);
    }
    
    public function updateUserStatus($userId, $status)
    {
        return $this->gateway->update(
            ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')],
            'id = ?',
            $userId
        );
    }
    
    public function updatePassword($userId, $newPasswordHash)
    {
        return $this->gateway->update(
            ['password_hash' => $newPasswordHash, 'updated_at' => date('Y-m-d H:i:s')],
            'id = ?',
            $userId
        );
    }
    
    public function deleteUser($userId)
    {
        return $this->gateway->deleteByPk($userId);
    }
    
    public function countActiveUsers()
    {
        return $this->gateway->count('status = ?', ['active']);
    }
}
```

### 8.2 Complex Querying

**Blog Post Searching**:

```php
class BlogService
{
    private $gateway;
    
    public function __construct($connection)
    {
        $this->gateway = new TTableGateway('posts', $connection);
    }
    
    public function searchPosts($criteria)
    {
        $sqlCriteria = new TSqlCriteria();
        $params = [];
        $conditions = [];
        
        if (!empty($criteria['keyword'])) {
            $conditions[] = '(title LIKE ? OR content LIKE ?)';
            $keyword = '%' . $criteria['keyword'] . '%';
            $params[] = $keyword;
            $params[] = $keyword;
        }
        
        if (!empty($criteria['category'])) {
            $conditions[] = 'category_id = ?';
            $params[] = $criteria['category'];
        }
        
        if (!empty($criteria['author_id'])) {
            $conditions[] = 'author_id = ?';
            $params[] = $criteria['author_id'];
        }
        
        if (!empty($criteria['status'])) {
            $conditions[] = 'status = ?';
            $params[] = $criteria['status'];
        }
        
        if (!empty($criteria['date_from'])) {
            $conditions[] = 'created_at >= ?';
            $params[] = $criteria['date_from'];
        }
        
        if (!empty($criteria['date_to'])) {
            $conditions[] = 'created_at <= ?';
            $params[] = $criteria['date_to'];
        }
        
        // Build condition
        $where = !empty($conditions) ? implode(' AND ', $conditions) : '1=1';
        
        // Set criteria properties
        $sqlCriteria->setCondition($where);
        $sqlCriteria->setParameters($params);
        
        // Ordering
        $orderBy = $criteria['order_by'] ?? 'created_at';
        $orderDir = $criteria['order_dir'] ?? 'DESC';
        $sqlCriteria->setOrdersBy([$orderBy => $orderDir]);
        
        // Pagination
        if (isset($criteria['limit'])) {
            $sqlCriteria->setLimit((int) $criteria['limit']);
        }
        if (isset($criteria['offset'])) {
            $sqlCriteria->setOffset((int) $criteria['offset']);
        }
        
        return $this->gateway->findAll($sqlCriteria);
    }
    
    public function getRelatedPosts($postId, $limit = 5)
    {
        // Get the original post to find category
        $post = $this->gateway->findByPk($postId);
        if (!$post) {
            return [];
        }
        
        // Find posts in same category, excluding current
        $criteria = new TSqlCriteria(
            'category_id = ? AND id != ? AND status = ?',
            [$post['category_id'], $postId, 'published']
        );
        $criteria->OrdersBy['view_count'] = 'desc';
        $criteria->Limit = $limit;
        return $this->gateway->findAll($criteria);
    }
}
```

### 8.3 Transaction Management

**Financial Transaction Example**:

```php
class AccountService
{
    private $connection;
    private $transactionLog;
    
    public function __construct($connection)
    {
        $this->connection = $connection;
        $this->transactionLog = new TTableGateway('transaction_log', $connection);
    }
    
    public function transfer($fromAccountId, $toAccountId, $amount, $description)
    {
        $this->connection->beginTransaction();
        
        try {
            // Get current balances with row locking
            $accounts = new TTableGateway('accounts', $this->connection);
            
            $fromAccount = $accounts->findBySql(
                'SELECT * FROM accounts WHERE id = ? FOR UPDATE',
                [$fromAccountId]
            );
            
            $toAccount = $accounts->findBySql(
                'SELECT * FROM accounts WHERE id = ? FOR UPDATE',
                [$toAccountId]
            );
            
            // Validate sufficient funds
            if ($fromAccount['balance'] < $amount) {
                throw new Exception('Insufficient funds');
            }
            
            // Debit from account
            $accounts->update(
                ['balance' => $fromAccount['balance'] - $amount],
                'id = ?',
                $fromAccountId
            );
            
            // Credit to account
            $accounts->update(
                ['balance' => $toAccount['balance'] + $amount],
                'id = ?',
                $toAccountId
            );
            
            // Log the transaction
            $this->transactionLog->insert([
                'from_account_id' => $fromAccountId,
                'to_account_id' => $toAccountId,
                'amount' => $amount,
                'description' => $description,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            $this->connection->commit();
            
        } catch (Exception $e) {
            $this->connection->rollback();
            throw $e;
        }
    }
}
```

### 8.4 Event-Driven Operations

**Audit Logging with Events**:

```php
class AuditedTableService
{
    private $gateway;
    private $auditGateway;
    private $userId;
    
    public function __construct($tableName, $connection, $userId = null)
    {
        $this->gateway = new TTableGateway($tableName, $connection);
        $this->auditGateway = new TTableGateway('audit_log', $connection);
        $this->userId = $userId ?? $this->getCurrentUserId();
        
        // Attach event handlers
        $this->gateway->OnCreateCommand[] = [$this, 'onCreateCommand'];
        $this->gateway->OnExecuteCommand[] = [$this, 'onExecuteCommand'];
    }
    
    public function onCreateCommand($sender, $param)
    {
        $command = $param->getCommand();
        $criteria = $param->getCriteria();
        
        // Log to audit trail
        $this->auditGateway->insert([
            'user_id' => $this->userId,
            'table_name' => $this->gateway->getTableName(),
            'action' => $this->detectAction($command->getText()),
            'sql_text' => $command->getText(),
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function onExecuteCommand($sender, $param)
    {
        // Can modify results if needed
        return $param->getResult();
    }
    
    protected function detectAction($sql)
    {
        $sql = strtoupper(trim($sql));
        if (strpos($sql, 'INSERT') === 0) {
            return 'INSERT';
        }
        if (strpos($sql, 'UPDATE') === 0) {
            return 'UPDATE';
        }
        if (strpos($sql, 'DELETE') === 0) {
            return 'DELETE';
        }
        if (strpos($sql, 'SELECT') === 0) {
            return 'SELECT';
        }
        return 'UNKNOWN';
    }
    
    protected function getCurrentUserId()
    {
        // IUser identifies a user by getName(); the application user may be null
        return Prado::getApplication()->getUser()?->getName();
    }
    
    // Delegate all other methods to the underlying gateway
    public function __call($method, $args)
    {
        return call_user_func_array([$this->gateway, $method], $args);
    }
}
```

### 8.5 Dynamic Finder Patterns

**Dynamic Finder Service**:

```php
class DynamicFinderService
{
    private $gateway;
    
    public function __construct($tableName, $connection)
    {
        $this->gateway = new TTableGateway($tableName, $connection);
    }
    
    // Forward every call to the gateway; its __call magic method
    // resolves the dynamic finders
    public function __call($method, $args)
    {
        return call_user_func_array([$this->gateway, $method], $args);
    }

    // Example: $service->findByEmailAndStatus($email, $status)
    // becomes: find('email = ? AND status = ?', [$email, $status])
    
    // Example: $service->findAllByCategory($category)
    // becomes: findAll('category = ?', [$category])
    
    // Example: $service->deleteByStatus($status)
    // becomes: deleteAll('status = ?', [$status])
}
```

**Usage Examples**:

```php
$service = new DynamicFinderService('products', $connection);

// These all work via dynamic finders; each name is column names joined by And/Or
$product = $service->findBySku('ABC123');
$products = $service->findAllByCategory('electronics');
$products = $service->findAllByCategoryAndStatus('electronics', 'active');
$service->deleteByDiscontinued(true);

// A comparison other than equality needs a condition
$cheapProducts = $service->findAll('price < ?', 100);
```

---

## Chapter 9: Best Practices

### 9.1 Performance Considerations

**Use Pagination for Large Datasets**:

```php
// Bad: Loading all records
$allUsers = $gateway->findAll();  // May timeout with large tables

// Good: Use pagination
$criteria = new TSqlCriteria('1=1');
$criteria->OrdersBy['name'] = 'asc';
$criteria->Limit = 100;
$criteria->Offset = $offset;
$page = $gateway->findAll($criteria);
```

**Index Your Queries**:

Ensure your database queries can use indexes effectively. The Data.DataGateway layer uses your table metadata to construct queries, but you must ensure appropriate indexes exist on your database columns.

**Use Appropriate Select Fields**:

```php
// Bad: Select all when you only need a few fields
$users = $gateway->findAllBySql('SELECT * FROM users');

// Good: Select only needed fields
$users = $gateway->findAllBySql(
    'SELECT id, username, email FROM users WHERE status = ?',
    ['active']
);
```

**Connection Management**:

```php
// Reuse connections where possible
$connection = $this->getConnection();
$gateway1 = new TTableGateway('table1', $connection);
$gateway2 = new TTableGateway('table2', $connection);

// Both gateways share the same connection
```

### 9.2 Security Guidelines

**Always Use Parameter Binding**:

```php
// Bad: SQL injection vulnerable
$user = $gateway->find("username = '$username'");

// Good: Parameterized query
$user = $gateway->find('username = ?', [$username]);
```

**Validate Input at Application Layer**:

```php
public function getUserByEmail($email)
{
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Invalid email format');
    }
    
    return $this->gateway->find('email = ?', [$email]);
}
```

**Limit Query Scope**:

```php
// Be specific with your conditions
$user = $gateway->find('id = ? AND status = ?', [$id, 'active']);

// Avoid selecting everything when you need one record
$user = $gateway->findByPk($id);  // Uses primary key - most efficient
```

**Never Pass User Input as an ORDER BY or Select Expression**:

`OrdersBy` keys that are not column names of the table throw, but a key containing parentheses is used as raw SQL, and the `Select` string is used without modification. Validate or whitelist such values.

### 9.3 Error Handling

**Try-Catch for Database Operations**:

```php
try {
    $gateway->insert([
        'username' => $username,
        'email' => $email
    ]);
} catch (TDbException $e) {
    // Handle duplicate key, constraint violation, etc. The message text is
    // driver specific ('Duplicate entry' is MySQL).
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        throw new Exception('Username already exists');
    }
    throw $e;
}

// Or avoid the exception for an expected conflict (@since 4.4.0)
$gateway->insertOrIgnore(['username' => $username, 'email' => $email]);
```

**Transaction Error Handling**:

```php
$conn->beginTransaction();   // returns a TDbTransaction
try {
    $gateway->update(['status' => 'active'], 'id = ?', [$id]);
    $logGateway->insert(['user_id' => $id, 'action' => 'activate']);
    $conn->commit();         // TDbConnection::commit(), @since 4.3.3
} catch (Exception $e) {
    $conn->rollback();       // TDbConnection::rollback(), @since 4.3.3
    // Log or re-throw
    throw $e;
}
```

`beginTransaction()` throws a TDbException when the connection is not active or a transaction is already open. Older code can use the returned object instead: `$tx = $conn->beginTransaction(); ... $tx->commit();` or `$tx->rollback();`.

### 9.4 Code Organization

**Service Layer Pattern**:

```php
// Data Access Layer - TTableGateway usage
class UserGateway
{
    private $gateway;
    
    public function __construct($connection)
    {
        $this->gateway = new TTableGateway('users', $connection);
    }
    
    public function findById($id) { /* ... */ }
    public function findByEmail($email) { /* ... */ }
    public function insert($data) { /* ... */ }
    public function update($id, $data) { /* ... */ }
    public function delete($id) { /* ... */ }
}

// Business Logic Layer
class UserService
{
    private $gateway;
    
    public function __construct($connection)
    {
        $this->gateway = new UserGateway($connection);
    }
    
    public function registerUser($username, $email, $password)
    {
        // Business logic
        if ($this->gateway->findByEmail($email)) {
            throw new Exception('Email already registered');
        }
        
        return $this->gateway->insert([
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT)
        ]);
    }
}
```

---

## Chapter 10: Troubleshooting

### 10.1 Common Issues

**"No primary key found" Error**:

This occurs when using primary key methods (findByPk, deleteByPk) on a table that has no defined primary key.

Solution: Either define a primary key in your table schema, or use alternative methods:

```php
// Instead of
$gateway->findByPk(1);

// Use
$gateway->find('id = ?', [1]);

// Or for updates
$gateway->update(['field' => 'value'], 'id = ?', [1]);
```

**"Mismatch args exception" Error**:

This occurs with dynamic finder methods when the number of conditions in the method name doesn't match the number of arguments provided.

```php
// Method name has 2 conditions (Email and Status)
// But only 1 argument provided
$gateway->findByEmailAndStatus($email);  // Throws exception

// Correct
$gateway->findByEmailAndStatus($email, $status);
```

**"Mismatch column name" Error**:

This occurs when a dynamic finder method references a column that doesn't exist in the table.

```php
// 'nonexistent' is not a column in the 'users' table
$gateway->findByNonexistentColumn('value');  // Throws exception
```

**Connection Inactive**:

`setActive(true)` on an active connection does nothing, so a shared connection can be activated safely. A `TDbException` from `setActive(true)` means the connection itself failed (DSN, credentials, or driver):

```php
if (!$conn->getActive()) {
    $conn->setActive(true);   // throws TDbException if the connection fails
}
```

Constructing a TTableGateway with a table name already activates the connection.

### 10.2 Debugging Techniques

**Inspect Generated SQL**:

```php
// Using OnCreateCommand event
$gateway->OnCreateCommand[] = function($sender, $param) {
    $command = $param->getCommand();
    Prado::trace('SQL: ' . $command->getText());
};
```

**Inspect Bound Parameters**:

```php
$gateway->OnCreateCommand[] = function($sender, $param) {
    $command = $param->getCommand();
    $criteria = $param->getCriteria();
    
    if ($criteria instanceof TSqlCriteria) {
        foreach ($criteria->getParameters() as $name => $value) {
            Prado::trace("$name = " . var_export($value, true));
        }
    }
};
```

**Check Criteria State**:

```php
$criteria = new TSqlCriteria('status = ?', ['active']);
$criteria->setOrdersBy(['name' => 'ASC']);
$criteria->setLimit(10);

echo $criteria;  // Uses __toString() for debugging
```

### 10.3 Error Messages

**Common TDbException Messages**:

| Error Code | Description | Solution |
|------------|-------------|----------|
| dbtablegateway_invalid_table_info | Invalid table parameter passed to constructor | Pass string table name or an IDataTableInfo (TDbTableInfo) object |
| dbtablegateway_invalid_criteria | Invalid criteria type | Use a string or an IDataCriteria such as TSqlCriteria |
| sqlcriteria_parameters_invalid | TSqlCriteria::setParameters() got a value that is not an array or ArrayAccess (TInvalidDataTypeException) | Pass an array |
| dbtablegateway_no_primary_key_found | Table has no primary key | Use alternative find/update/delete methods |
| dbtablegateway_missing_pk_values | Missing primary key values | Provide all key values for composite keys |
| dbtablegateway_pk_value_count_mismatch | Wrong number of key values | Match composite key column count |
| dbtablegateway_mismatch_args_exception | Dynamic finder has fewer arguments than conditions | Match number of method arguments to conditions |
| dbtablegateway_mismatch_column_name | Dynamic finder condition is not column names joined by And/Or | Use actual column names from table schema |

---

## Appendix A: Class Reference Summary

### TTableGateway

**Constructor**:

```php
public function __construct($table, $connection)  // IDataTableInfo|string, IDataConnection
```

`TTableGateway` extends `TComponent`. Its events are `onCreateCommand($sender, $param)` and `onExecuteCommand($sender, $param)`.

**Properties**:

```php
public function getTableInfo()  // IDataTableInfo
public function getTableName()  // string
public function getTableExists(): bool  // @since 4.4.0
public function getDbConnection()  // IDataConnection
```

There is no `updateByPk()`, `findCount()`, or `delete()` on TTableGateway; use `update()`, `count()`, and `deleteAll()`.

**Find Methods**:

```php
public function find($criteria, $parameters = [])
public function findAll($criteria = null, $parameters = [])
public function findByPk($keys)
public function findAllByPks($keys)
public function findBySql($sql, $parameters = [])
public function findAllBySql($sql, $parameters = [])
```

**Update Methods**:

```php
public function insert($data)
public function insertOrIgnore(array $data): mixed   // @since 4.4.0
public function upsert(array $data, ?array $updateData = null, ?array $conflictColumns = null): mixed   // @since 4.4.0
public function update($data, $criteria, $parameters = [])
```

**Delete Methods**:

```php
public function deleteAll($criteria, $parameters = [])
public function deleteByPk($keys)
public function deleteAllByPks($keys)
```

**Aggregate Methods**:

```php
public function count($criteria = null, $parameters = [])
public function getLastInsertId()
```

**Dynamic Finders**: Via `__call()` magic method

### TDataGatewayCommand

**Constructor**:

```php
public function __construct($builder)  // TDbCommandBuilder
```

**Properties**:

```php
public function getTableInfo()  // TDbTableInfo
public function getDbConnection()  // TDbConnection
public function getBuilder()  // TDbCommandBuilder
```

**Execution Methods**:

```php
public function find($criteria)
public function findAll($criteria)
public function findByPk($keys)
public function findAllByPk($keys)
public function findBySql($criteria)
public function findAllBySql($criteria)
public function insert($data)
public function insertOrIgnore(array $data): mixed   // @since 4.4.0
public function upsert(array $data, ?array $updateData = null, ?array $conflictColumns = null): mixed   // @since 4.4.0
public function update($data, $criteria)
public function updateByPk($data, $keys)
public function findAllByIndex($criteria, $fields, $values)
public function delete($criteria)   // raises OnCreateCommand only
public function deleteByPk($keys)
public function count($criteria)
public function getLastInsertID()
public function createCriteriaFromString($method, $condition, $args)  // dynamic finders
```

`getIndexKeyCondition()` is deprecated since 4.3.3.

**Events**:

```php
public function onCreateCommand($command, $criteria)  // Raises OnCreateCommand
public function onExecuteCommand($command, $result)  // Raises OnExecuteCommand
```

### IDataCriteria

@since 4.4.0. Interface in `Prado\Data\DataGateway`:

```php
public function getParameters()
public function getOrdersBy()
public function getLimit()
public function getOffset()
public function getSelect()
```

### TSqlCriteria

`TSqlCriteria extends TComponent implements IDataCriteria`.

**Constructor**:

```php
public function __construct($condition = null, $parameters = [])
```

**Properties**:

```php
public function getCondition()
public function setCondition($value)

public function getParameters()  // TAttributeCollection
public function setParameters($value)

public function getOrdersBy()  // TAttributeCollection
public function setOrdersBy($value)

public function getLimit()
public function setLimit($value)

public function getOffset()
public function setOffset($value)

public function getSelect()
public function setSelect($value)

public function getIsNamedParameters()  // bool
```

### TDataGatewayEventParameter

Extends `TEventParameter`.

**Constructor**:

```php
public function __construct($command, $criteria)
```

**Properties**:

```php
public function getCommand()  // IDataCommand (TDbCommand for SQL drivers)
public function getCriteria()  // mixed
```

### TDataGatewayResultEventParameter

Extends `TEventParameter` (not TDataGatewayEventParameter); it has no `getCriteria()`.

**Constructor**:

```php
public function __construct($command, $result)
```

**Properties**:

```php
public function getCommand()  // IDataCommand (TDbCommand for SQL drivers)
public function getResult()  // mixed
public function setResult($value)  // modify before returning
```

---

## Appendix B: Change Log

**Version 4.3.3**:
- `TTableGateway` accepts any `IDataCriteria`; `insertOrIgnore()`, `upsert()`, `getTableExists()` added; dynamic finders reject conditions that are not column names joined by And/Or
- Added comprehensive Data.DataGateway manual
- Expanded event system documentation
- Added complete usage examples

**Version 4.3.2**:
- Minor documentation updates and clarifications

**Version 4.3.1**:
- Initial Data.DataGateway documentation release

---

Notes:

- This manual assumes knowledge of PHP and Prado framework conventions
- Examples are illustrative; adapt code to your project conventions
- Always use parameterized queries to prevent SQL injection
- Connection management (opening/closing) is the developer's responsibility