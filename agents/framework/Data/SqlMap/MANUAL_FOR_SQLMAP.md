# Data.SqlMap Manual

This manual documents the complete Data.SqlMap component for the Prado framework. It provides comprehensive documentation of all classes, configuration options, statement types, result mapping, parameter mapping, caching, and integration patterns within the PRADO ecosystem. SqlMap implements the DataMapper pattern to separate database operations from object-oriented business logic, providing a powerful abstraction for managing SQL statements and their results.

## Table of Contents

- [Chapter 1: Introduction](#chapter-1-introduction)
  - [1.1 What is SqlMap?](#11-what-is-sqlmap)
  - [1.2 Purpose and Scope](#12-purpose-and-scope)
  - [1.3 Key Concepts](#13-key-concepts)
- [Chapter 2: Architecture Overview](#chapter-2-architecture-overview)
  - [2.1 Component Hierarchy](#21-component-hierarchy)
  - [2.2 Configuration Files](#22-configuration-files)
  - [2.3 Request Flow](#23-request-flow)
- [Chapter 3: TSqlMapManager Class](#chapter-3-tsqlmapmanager-class)
  - [3.1 Overview](#31-overview)
  - [3.2 Connection Management](#32-connection-management)
  - [3.3 Statement Management](#33-statement-management)
  - [3.4 Result Map Management](#34-result-map-management)
  - [3.5 Type Handler Registry](#35-type-handler-registry)
  - [3.6 Cache Management](#36-cache-management)
- [Chapter 4: TSqlMapGateway Class](#chapter-4-tsqlmapgateway-class)
  - [4.1 Overview](#41-overview)
  - [4.2 Query Methods](#42-query-methods)
  - [4.3 Update Methods](#43-update-methods)
  - [4.4 Transaction Support](#44-transaction-support)
  - [4.5 Cache Management](#45-cache-management)
- [Chapter 5: TSqlMapConfig Class](#chapter-5-tsqlmapconfig-class)
  - [5.1 Overview](#51-overview)
  - [5.2 Configuration File Loading](#52-configuration-file-loading)
  - [5.3 Cache Configuration](#53-cache-configuration)
- [Chapter 6: XML Configuration](#chapter-6-xml-configuration)
  - [6.1 SqlMap Configuration File Structure](#61-sqlmap-configuration-file-structure)
  - [6.2 Statement Types](#62-statement-types)
  - [6.3 Result Maps](#63-result-maps)
  - [6.4 Parameter Maps](#64-parameter-maps)
  - [6.5 Cache Models](#65-cache-models)
  - [6.6 Type Handlers](#66-type-handlers)
- [Chapter 7: Statement Classes](#chapter-7-statement-classes)
  - [7.1 TMappedStatement](#71-tmappedstatement)
  - [7.2 TSelectMappedStatement](#72-tselectmappedstatement)
  - [7.3 TInsertMappedStatement](#73-tinsertmappedstatement)
  - [7.4 TUpdateMappedStatement](#74-tupdatemappedstatement)
  - [7.5 TDeleteMappedStatement](#75-tdeletemappedstatement)
  - [7.6 TStaticSql](#76-tstaticsql)
  - [7.7 TPreparedStatement](#77-tpreparedstatement)
- [Chapter 8: Result Mapping](#chapter-8-result-mapping)
  - [8.1 Basic Result Mapping](#81-basic-result-mapping)
  - [8.2 Column Aliasing](#82-column-aliasing)
  - [8.3 Nested Result Maps](#83-nested-result-maps)
  - [8.4 Discriminators](#84-discriminators)
- [Chapter 9: Parameter Mapping](#chapter-9-parameter-mapping)
  - [9.1 Basic Parameter Mapping](#91-basic-parameter-mapping)
  - [9.2 Inline Parameters](#92-inline-parameters)
  - [9.3 Property Access](#93-property-access)
- [Chapter 10: Caching](#chapter-10-caching)
  - [10.1 Cache Models](#101-cache-models)
  - [10.2 Cache Configuration](#102-cache-configuration)
  - [10.3 Cache Implementation](#103-cache-implementation)
- [Chapter 11: Type Handlers](#chapter-11-type-handlers)
  - [11.1 Overview](#111-overview)
  - [11.2 Custom Type Handlers](#112-custom-type-handlers)
- [Chapter 12: Integration with PRADO](#chapter-12-integration-with-prado)
  - [12.1 Module Configuration](#121-module-configuration)
  - [12.2 Service Integration](#122-service-integration)
- [Chapter 13: Complete Usage Examples](#chapter-13-complete-usage-examples)
  - [13.1 Basic CRUD Operations](#131-basic-crud-operations)
  - [13.2 Complex Result Mapping](#132-complex-result-mapping)
  - [13.3 Transaction Management](#133-transaction-management)
  - [13.4 Caching Strategies](#134-caching-strategies)
- [Chapter 14: Best Practices](#chapter-14-best-practices)
  - [14.1 Performance Considerations](#141-performance-considerations)
  - [14.2 Security Guidelines](#142-security-guidelines)
  - [14.3 Code Organization](#143-code-organization)
- [Chapter 15: Troubleshooting](#chapter-15-troubleshooting)
  - [15.1 Common Issues](#151-common-issues)
  - [15.2 Debugging Techniques](#152-debugging-techniques)
- [Appendix A: Class Reference Summary](#appendix-a-class-reference-summary)
- [Appendix B: XML Schema Reference](#appendix-b-xml-schema-reference)
- [Appendix C: Change Log](#appendix-c-change-log)

---

## Chapter 1: Introduction

### 1.1 What is SqlMap?

Data.SqlMap implements the DataMapper pattern where a layer of Mappers moves data between domain objects and the database. Unlike ActiveRecord where objects carry persistence logic, SqlMap separates SQL statement management into external XML configuration files, keeping your domain objects clean and focused on business logic. It is a port of the iBATIS SQL Maps (the same family as the ADO.NET `IBatisNet.DataMapper`).

SqlMap provides:

- **Externalized SQL**: SQL statements are stored in XML configuration files, not in PHP code
- **Result Mapping**: Automatic mapping of database rows to objects, arrays, scalars, and collections
- **Parameter Mapping**: Automatic mapping of object properties (or array keys) to SQL statement parameters
- **Caching**: Per-statement caching of query results through cache models
- **Type Handling**: Custom type conversion between PHP and database values

All classes live in `Prado\Data\SqlMap` (manager, gateway, config module) and its sub-namespaces `Configuration`, `DataMapper` and `Statements`.

### 1.2 Purpose and Scope

The primary purposes of Data.SqlMap are:

- **Separation of Concerns**: Keep SQL out of domain objects
- **SQL Reuse**: Define SQL once and reuse across multiple calls
- **Portability**: Database-specific SQL can be managed centrally
- **Automated Mapping**: Reduce boilerplate code for result population
- **Performance Optimization**: Statements are prepared once at configuration time and results can be cached

The scope encompasses:

- XML-based SQL statement configuration
- Multiple statement types (statement, select, insert, update, delete)
- Complex result mapping with nested objects, collections (`groupBy`), sub-selects, lazy loading and discriminators
- Parameter mapping with explicit parameter maps or inline `#property#` parameters
- Cache models (`Basic`, `LRU`, `FIFO`)
- Paging and row delegates

SqlMap has no transaction API of its own (use the `TDbConnection`), no dynamic SQL tags (such as `<isNotNull>`), and the `<procedure>` element is parsed but ignored.

### 1.3 Key Concepts

**Mapped Statement**: A named SQL statement with associated processing logic, defined in XML configuration.

**Result Map**: A configuration that describes how to map database result columns to object properties, including nested results and discriminators.

**Parameter Map**: A configuration that describes how to map object properties to the `?` placeholders of a SQL statement.

**Cache Model**: A configuration that defines caching behavior for specific statements.

**Type Handler**: Custom conversion logic between PHP values and database values.

---

## Chapter 2: Architecture Overview

### 2.1 Component Hierarchy

The Data.SqlMap layer consists of these primary components:

**TSqlMapManager** serves as the central configuration registry:

- Holds all mapped statements, result maps, parameter maps, and cache models (each in a `TMap` keyed by ID)
- Holds the `TDbConnection` and the type handler registry
- Loads XML configuration (`configureXml()`)
- Creates (once) and returns the `TSqlMapGateway` for executing statements

**TSqlMapGateway** provides the client interface:

- Methods for executing queries (`queryForObject`, `queryForList`, `queryForMap`, `queryForPagedList`, and the `...WithRowDelegate` variants)
- Methods for executing updates (`insert`, `update`, `delete`)
- Cache flushing (`flushCaches`) and type handler registration (`registerTypeHandler`)

**TSqlMapConfig** is the application module (`TDataSourceConfig` subclass) that owns the connection, builds the manager from a configuration file, and optionally caches it.

**Statement Classes** (`Statements/`) execute statements; they implement `IMappedStatement`:

- `TMappedStatement`: full implementation. The loader uses it for `<statement>`, `<select>` and `<selectKey>`
- `TInsertMappedStatement`: `<insert>`; refuses queries and updates
- `TUpdateMappedStatement`: `<update>`; refuses queries and inserts
- `TDeleteMappedStatement`: `<delete>`; extends `TUpdateMappedStatement`
- `TSelectMappedStatement`: refuses inserts and updates (the XML loader does not instantiate it; `<select>` yields a `TMappedStatement`)
- `TCachingStatement`: wraps the `TMappedStatement` of a `<select>` that names a `cacheModel`

**Configuration Classes** (`Configuration/`) parse and store configuration:

- `TSqlMapXmlConfiguration`: reads the main (`<sqlMapConfig>`) file
- `TSqlMapXmlMappingConfiguration`: reads a mapping (`<sqlMap>`) file
- `TSqlMapStatement`, `TSqlMapSelect`, `TSqlMapInsert`, `TSqlMapUpdate`, `TSqlMapDelete`, `TSqlMapSelectKey`: the statement definitions
- `TResultMap`, `TResultProperty`, `TDiscriminator`, `TSubMap`: result mapping
- `TParameterMap`, `TParameterProperty`: parameter mapping
- `TSqlMapCacheModel`: cache configuration

See the [SqlMap INDEX](./INDEX.md) and the class documents in the sub-directories for per-class detail.

### 2.2 Configuration Files

SqlMap uses two kinds of XML files.

The **main configuration file** (root `<sqlMapConfig>`) lists global properties, type handlers, an optional connection, and the mapping files:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sqlMapConfig>
    <!-- Global properties: ${name} is replaced in the raw text of every file -->
    <properties>
        <property name="table" value="users"/>
    </properties>

    <!-- Type handlers -->
    <typeHandlers>
        <typeHandler class="Application\Data\MyDateTimeHandler"/>
    </typeHandlers>

    <!-- Mapping files; resource is relative to this file -->
    <sqlMaps>
        <sqlMap resource="maps/users.xml"/>
    </sqlMaps>
</sqlMapConfig>
```

A **mapping file** (root `<sqlMap>`) holds result maps, parameter maps, cache models and statements (Chapter 6):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sqlMap>
    <resultMap id="UserResult" class="array">
        <result property="id" column="user_id"/>
        <result property="username" column="username"/>
    </resultMap>

    <select id="getUser" resultMap="UserResult">
        SELECT * FROM ${table} WHERE user_id = #value#
    </select>
</sqlMap>
```

The main file is also read as a mapping file, so a single `<sqlMapConfig>` file may contain statements directly.

### 2.3 Request Flow

**Query Execution Flow**:

```
$sqlmap->queryForObject('getUser', $id)
    |
    v
TSqlMapGateway::queryForObject()
    |
    v
TSqlMapManager::getMappedStatement('getUser')      (throws TSqlMapUndefinedException if unknown)
    |
    v
TMappedStatement::executeQueryForObject()          (TCachingStatement first, for a cached <select>)
    |
    v
TPreparedCommand::create()                         (prepared SQL, $name$ replacement, limit/offset)
    |
    v
TDbConnection::createCommand(); parameters bound   (TParameterMap::getPropertyValue() per "?")
    |
    v
TDbCommand::query(); each row goes through TMappedStatement::applyResultMap()
    |
    v
Return the mapped object (null when no row)
```

**Update Execution Flow**:

```
$sqlmap->insert('insertUser', $userObject)
    |
    v
TSqlMapGateway::insert()
    |
    v
TInsertMappedStatement::executeInsert()            (inherited from TMappedStatement)
    |
    v
Run a "pre" <selectKey>, if any
    |
    v
TPreparedCommand::create() and TDbCommand::execute()
    |
    v
Run a "post" <selectKey>, if any
    |
    v
Return the select key value (null without a <selectKey>)
```

---

## Chapter 3: TSqlMapManager Class

### 3.1 Overview

`TSqlMapManager` is the central component that holds all SqlMap configuration and provides access to the gateway for statement execution. Its constructor takes the optional `TDbConnection`.

```php
// Basic instantiation
$conn = new TDbConnection($dsn, $user, $pass);
$manager = new TSqlMapManager($conn);
$manager->configureXml('/path/to/sqlmap.xml');
$sqlmap = $manager->getSqlmapGateway();
```

`getSqlmapGateway()` creates the gateway once and returns the same instance afterwards.

### 3.2 Connection Management

```php
public function setDbConnection($conn)
public function getDbConnection()
```

```php
$dsn = 'mysql:host=localhost;dbname=testdb';
$conn = new TDbConnection($dsn, 'username', 'password');

$manager = new TSqlMapManager($conn);
// Or set later
$manager->setDbConnection($conn);
```

A `<connection class="...">` element in the main configuration file replaces the connection with a new instance of that class; the element's other attributes are set as properties of the instance (for example `ConnectionString`).

### 3.3 Statement Management

**Get a Statement**:

```php
$statement = $manager->getMappedStatement('getUserById');   // an IMappedStatement
```

An unknown name throws `TSqlMapUndefinedException`.

**Add a Statement Programmatically**:

The XML loader is the usual way. To build a statement in PHP, create the statement definition, the parameter map and the prepared SQL, then wrap them in a mapped statement:

```php
// TResultMap, TResultProperty, TParameterMap, TParameterProperty and TSqlMapSelect are in
// Prado\Data\SqlMap\Configuration; TMappedStatement and TStaticSql are in Prado\Data\SqlMap\Statements.
$resultMap = new TResultMap();
$resultMap->setID('UserResult');
$resultMap->setClass('array');
$property = new TResultProperty($resultMap);
$property->setProperty('id');
$property->setColumn('user_id');
$resultMap->addResultProperty($property);
$manager->addResultMap($resultMap);

$parameterMap = new TParameterMap();
$parameterMap->setID('getUserById-map');
$parameter = new TParameterProperty();
$parameter->setProperty('id');
$parameterMap->addProperty($parameter);
$manager->addParameterMap($parameterMap);

$select = new TSqlMapSelect();
$select->setID('getUserById');
$select->setResultMap('UserResult');
$select->setParameterMap('getUserById-map');
$select->initialize($manager);                       // resolves the maps by name

$sql = new TStaticSql();
$sql->buildPreparedStatement($select, 'SELECT * FROM users WHERE user_id = ?');
$select->setSqlText($sql);

$manager->addMappedStatement(new TMappedStatement($manager, $select));
```

`addMappedStatement()` throws `TSqlMapDuplicateException` when the ID already exists. The same holds for `addResultMap()` and `addParameterMap()`.

**Check if Statement Exists**:

```php
if ($manager->getMappedStatements()->contains('getUser')) {
    // Statement exists
}
```

### 3.4 Result Map Management

**Get a Result Map**:

```php
$resultMap = $manager->getResultMap('UserResult');    // TSqlMapUndefinedException if unknown
```

**Add a Result Map Programmatically**: see the example in 3.3 (`addResultMap()`). Parameter maps work the same way (`getParameterMap()`, `addParameterMap()`, `getParameterMaps()`).

### 3.5 Type Handler Registry

```php
$registry = $manager->getTypeHandlers();      // TSqlMapTypeHandlerRegistry, created on first use

// Register custom handler (indexed by the handler's Type)
$registry->registerTypeHandler(new MyCustomTypeHandler());

// Look up handlers
$handler = $registry->getTypeHandler('date');       // by Type; null when none is registered
$handler = $registry->getDbTypeHandler('Varchar');  // by DbType; null when none is registered
```

The registry has no built-in handlers. Plain conversions (`integer`/`int`, `float`/`double`/`decimal`, `boolean`/`bool`, `string`) are done by `convertToType()` when a result or parameter has a `type` and no handler is found for it.

### 3.6 Cache Management

**Flush All Caches**:

```php
$manager->flushCacheModels();
```

**Cache Models**:

```php
$cacheModel = $manager->getCacheModel('userCache');   // TSqlMapConfigurationException if unknown
$manager->addCacheModel($cacheModel);                  // exception if the ID exists
```

**Get Cache Dependencies**:

```php
$dependencies = $manager->getCacheDependencies();     // TChainedCacheDependency
```

The dependencies hold a `TFileCacheDependency` for every XML file that has been loaded. `TSqlMapConfig` uses them when it stores the manager in the application cache (Chapter 5).

---

## Chapter 4: TSqlMapGateway Class

### 4.1 Overview

`TSqlMapGateway` is the client interface for executing SqlMap statements. It provides methods for queries and updates.

```php
$sqlmap = $manager->getSqlmapGateway();

// Query for single object
$user = $sqlmap->queryForObject('getUser', 1);

// Query for list
$users = $sqlmap->queryForList('getAllUsers');

// Insert (returns the <selectKey> value, or null)
$newId = $sqlmap->insert('insertUser', $userData);

// Update (returns the number of affected rows)
$affected = $sqlmap->update('updateUser', $userData);

// Delete (returns the number of affected rows)
$affected = $sqlmap->delete('deleteUser', 1);
```

`getSqlMapManager()` and `getDbConnection()` return the manager and its connection.

The `$parameter` may be a scalar (for a statement with a single `#anything#` parameter), an array, or an object. Property paths use `TPropertyAccess` (dot notation for sub-properties; array keys, `ArrayAccess` keys, getters, and public properties).

### 4.2 Query Methods

**queryForObject() - Single Result**:

```php
public function queryForObject($statementName, $parameter = null, $result = null)
```

```php
// With a scalar parameter
$user = $sqlmap->queryForObject('getUser', 1);

// With parameter object
$criteria = new stdClass();
$criteria->id = 1;
$criteria->active = true;
$user = $sqlmap->queryForObject('getUser', $criteria);

// With existing result object (filled instead of creating a new one)
$existingUser = new User();
$user = $sqlmap->queryForObject('getUser', 1, $existingUser);
```

It returns `null` when the query yields no row. When it yields several rows, the last one is returned.

**queryForList() - Multiple Results**:

```php
public function queryForList($statementName, $parameter = null, $result = null, $skip = -1, $max = -1)
```

```php
// Get all users
$users = $sqlmap->queryForList('getAllUsers');

// With parameter
$users = $sqlmap->queryForList('getUsersByStatus', 'active');

// With paging: skip 0 rows, return at most 10
$users = $sqlmap->queryForList('getAllUsers', null, null, 0, 10);

// Fill an existing list (an \ArrayAccess)
$list = new TList();
$sqlmap->queryForList('getAllUsers', null, $list);
```

The result is an array, or an instance of the statement's `listClass` (an `\ArrayAccess`), or `$result` when it is an `\ArrayAccess`. `$skip` and `$max` are applied by the connection's command builder (`applyLimitOffset($sql, $max, $skip)`, for example `LIMIT ... OFFSET ...`); `-1` disables each.

**queryWithRowDelegate() - Custom Row Processing**:

```php
public function queryWithRowDelegate($statementName, $delegate, $parameter = null, $result = null, $skip = -1, $max = -1)
```

The delegate is a callable that receives `($sender, $param)` for each row, where `$sender` is the mapped statement and `$param` is a `TResultSetListItemParameter`. The delegate must add the item to the list itself:

```php
$sqlmap->queryWithRowDelegate(
    'getAllUsers',
    function ($sender, $param) {
        $list = &$param->getList();      // by reference
        $list[] = $param->getResult();   // the mapped row
    }
);
```

`TResultSetListItemParameter` offers `getResult()`, `getParameter()` and `getList()`. The return value is the list the delegate has filled.

**queryForPagedList() - Paginated Results**:

```php
public function queryForPagedList($statementName, $parameter = null, $pageSize = 10, $page = 0)
public function queryForPagedListWithRowDelegate($statementName, $delegate, $parameter = null, $pageSize = 10, $page = 0)
```

```php
// Get paginated results
$pagedList = $sqlmap->queryForPagedList('getAllUsers', null, 10, 0);

// Access page data (TSqlMapPagedList extends TPagedList)
$page = $pagedList->getCurrentPageIndex();
$users = $pagedList->toArray();
$pagedList->nextPage();               // false when there is no next page
```

`TSqlMapPagedList` runs the query with custom paging and reads one page ahead and one page behind, so `getIsNextPageAvailable()` and `getIsPreviousPageAvailable()` are accurate. `getPageCount()` returns `-1` because no virtual count is known.

**queryForMap() - Key-Value Results**:

```php
public function queryForMap($statementName, $parameter = null, $keyProperty = null, $valueProperty = null, $skip = -1, $max = -1)
public function queryForMapWithRowDelegate($statementName, $delegate, $parameter = null, $keyProperty = null, $valueProperty = null, $skip = -1, $max = -1)
```

```php
// Key by id, value by username
$userMap = $sqlmap->queryForMap(
    'getAllUsers',
    null,
    'id',       // key property of the mapped row
    'username'  // value property
);

// Result: [1 => 'alice', 2 => 'bob', 3 => 'charlie']

// Key by id, full mapped row as value
$userMap = $sqlmap->queryForMap('getAllUsers', null, 'id', null);
```

The key and value properties name properties of the mapped result (a result map property, an object property, or an array key). The map delegate receives a `TResultSetMapItemParameter` (`getKey()`, `getValue()`, `getParameter()`, `getMap()`) and must store the item in the map itself, as the list delegate does.

### 4.3 Update Methods

**insert() - Insert Record**:

```php
public function insert($statementName, $parameter = null)
```

```php
// Insert with parameter object
$userData = new stdClass();
$userData->username = 'alice';
$userData->email = 'alice@example.com';
$newId = $sqlmap->insert('insertUser', $userData);

// Insert with array
$newId = $sqlmap->insert('insertUser', [
    'username' => 'alice',
    'email' => 'alice@example.com'
]);
```

`insert()` returns the value produced by the statement's `<selectKey>` (`type="pre"` runs before the INSERT, `type="post"` after it), and stores it in the parameter property named by the select key's `property` attribute when the parameter is an object (the caller's array is not changed). Without a `<selectKey>` it returns `null`; SqlMap does not read the connection's last insert ID by itself.

**update() - Update Records**:

```php
public function update($statementName, $parameter = null)
```

```php
// Update with parameter object
$userData = new stdClass();
$userData->id = 1;
$userData->email = 'newemail@example.com';
$affected = $sqlmap->update('updateUser', $userData);

// Update with array
$affected = $sqlmap->update('updateUser', [
    'id' => 1,
    'email' => 'newemail@example.com'
]);
```

**delete() - Delete Records**:

```php
public function delete($statementName, $parameter = null)
```

`delete()` calls `update()`; it returns the number of affected rows.

```php
// Delete by ID
$affected = $sqlmap->delete('deleteUser', 1);

// Delete with complex parameter
$criteria = new stdClass();
$criteria->status = 'inactive';
$criteria->deleted_before = '2024-01-01';
$affected = $sqlmap->delete('deleteInactiveUsers', $criteria);
```

A statement element restricts the calls it accepts: an `<insert>` statement refuses `update()` and the queries, an `<update>`/`<delete>` refuses `insert()` and the queries, each with a `TSqlMapExecutionException`. The generic `<statement>` and `<select>` elements are not restricted.

### 4.4 Transaction Support

The gateway has no transaction methods; SqlMap leverages the underlying `TDbConnection`:

```php
$conn = $sqlmap->getDbConnection();

try {
    $conn->beginTransaction();

    // Perform multiple operations
    $sqlmap->update('debitAccount', $debitData);
    $sqlmap->update('creditAccount', $creditData);
    $sqlmap->insert('logTransaction', $logData);

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    throw $e;
}
```

### 4.5 Cache Management

**flushCaches() - Clear All Caches**:

```php
$sqlmap->flushCaches();
```

This flushes every cache model of the manager.

---

## Chapter 5: TSqlMapConfig Class

### 5.1 Overview

`TSqlMapConfig` extends `TDataSourceConfig` (so it also accepts `ConnectionID`, `ConnectionClass` and a nested `<database>` element for the connection) to provide module-level configuration for SqlMap. It integrates with the PRADO module system and can cache the configured manager.

```xml
<!-- application.xml -->
<modules>
    <module id="db" class="Prado\Data\TDataSourceConfig">
        <database ConnectionString="mysql:host=localhost;dbname=testdb" Username="user" Password="pass" />
    </module>
    <module id="sqlmap" class="Prado\Data\SqlMap\TSqlMapConfig"
            ConnectionID="db"
            ConfigFile="Application.Config.sqlmap"
            EnableCache="true" />
</modules>
```

### 5.2 Configuration File Loading

```php
// Set via property: a file path, or a namespace path that gets the ".xml" extension
$config->setConfigFile('Application.Config.sqlmap');   // TConfigurationException when the file is missing

// Get the gateway (the same instance on every call)
$sqlmap = $config->getClient();

// Or build the manager
$manager = $config->getSqlMapManager();
```

`getSqlMapManager()` builds a new `TSqlMapManager` and parses the XML on every call unless `EnableCache` supplies one from the cache. Application code should use `getClient()`, which creates the gateway once per module instance.

### 5.3 Cache Configuration

Enable caching of the SqlMap manager instance:

```php
$config->setEnableCache(true);     // default false

// Delete the cached manager (for example after the XML changed)
$config->clearCache();
```

The manager is stored in the application cache (`getApplication()->getCache()`) under the module ID plus the configuration file name. Unless the application runs in `Performance` mode, the stored entry depends on the manager's cache dependencies, so editing a loaded XML file invalidates it. Without an application cache module `EnableCache` has no effect.

---

## Chapter 6: XML Configuration

### 6.1 SqlMap Configuration File Structure

**Main configuration file**:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sqlMapConfig>
    <properties>
        <property name="table" value="users"/>
    </properties>

    <typeHandlers>
        <typeHandler class="Application\Data\MyDateTimeHandler" type="datetime"/>
    </typeHandlers>

    <!-- Optional: replaces the manager's connection -->
    <connection class="Prado\Data\TDbConnection" ConnectionString="sqlite:/path/db.sqlite"/>

    <sqlMaps>
        <sqlMap resource="maps/users.xml"/>
        <sqlMap resource="maps/orders.xml"/>
    </sqlMaps>
</sqlMapConfig>
```

- `<property name value>`: every `${name}` in the text of each mapping file is replaced before the XML is parsed (the main file counts as a mapping file when it is read for statements). It also applies to `resource` paths.
- `<typeHandler class=...>`: creates the class (through `Prado::createComponent`), sets the other attributes as properties (`Type`, `DbType`), and registers it. Attribute names are case-insensitive; an attribute that is not a property throws `TSqlMapConfigurationException`.
- `<sqlMap resource=...>`: the path of a mapping file relative to the main file.

**Mapping file**:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sqlMap>

    <!-- Result maps -->
    <resultMap id="UserResult" class="User">
        <result property="id" column="user_id"/>
        <result property="username" column="username"/>
        <result property="email" column="email"/>
    </resultMap>

    <!-- Parameter maps -->
    <parameterMap id="UserParameter">
        <parameter property="username"/>
        <parameter property="email"/>
    </parameterMap>

    <!-- Cache models -->
    <cacheModel id="userCache" implementation="LRU">
        <flushOnExecute statement="insertUser"/>
        <property name="cacheSize" value="1000"/>
    </cacheModel>

    <!-- Statements -->
    <select id="getUser" resultMap="UserResult" cacheModel="userCache">
        SELECT * FROM users WHERE user_id = #value#
    </select>

    <insert id="insertUser" parameterMap="UserParameter">
        INSERT INTO users (username, email) VALUES (?, ?)
    </insert>

</sqlMap>
```

The loader finds each element by XPath (`//resultMap`, `//select`, ...), so the nesting of the elements is free. Within a file it loads result maps, parameter maps, `<statement>`, `<select>`, `<insert>`, `<update>`, `<delete>`, `<procedure>` (ignored), and cache models, in that order. A statement's `resultMap` and `parameterMap` must already exist when the statement loads: define them in the same file or in a file listed earlier. A nested `resultMapping` and a discriminator `subMap` are resolved after all files have loaded.

Every attribute is set through the matching property setter of the element's class (case-insensitive). An unknown attribute throws `TSqlMapConfigurationException`.

### 6.2 Statement Types

All statement elements accept these attributes: `id`, `parameterMap`, `parameterClass`, `resultMap`, `resultClass`, `cacheModel`, `listClass`, `extends`. `parameterClass` is stored but not used at run time; `<select>` also accepts `generate`, which is likewise unused.

**select Statement**:

```xml
<select id="getUser" resultMap="UserResult">
    SELECT * FROM users WHERE user_id = #id#
</select>

<select id="getUsersByStatus" parameterClass="string" resultMap="UserResult">
    SELECT * FROM users WHERE status = #value#
</select>
```

A `<select>` that names a `cacheModel` is wrapped in a `TCachingStatement`.

**insert Statement**:

```xml
<insert id="insertUser" parameterMap="UserParameter">
    INSERT INTO users (username, email) VALUES (?, ?)
</insert>

<insert id="insertUserAutoKey" parameterClass="User">
    <selectKey property="id" type="post" resultClass="int">
        SELECT LAST_INSERT_ID()
    </selectKey>
    INSERT INTO users (username) VALUES (#username#)
</insert>
```

`<selectKey>` takes `type` (`post`, the default, or `pre`), `property` (the parameter property that receives the key) and `resultClass`; it cannot use `extends`. The loader registers it as the mapped statement `<insert id>.SelectKey`.

**update Statement**:

```xml
<update id="updateUser" parameterClass="User">
    UPDATE users SET username = #username#, email = #email# WHERE user_id = #id#
</update>
```

**delete Statement**:

```xml
<delete id="deleteUser" parameterClass="int">
    DELETE FROM users WHERE user_id = #value#
</delete>
```

**statement (generic)**: any SQL, usable with every gateway method; loaded as a plain `TMappedStatement`.

**extends**: `extends="otherId"` prepends the SQL text of the element with that `id` (any element type, in the same file) to this statement's text. The SQL text is concatenated; nothing else is inherited:

```xml
<select id="getUsers" resultMap="UserResult">SELECT * FROM users </select>
<select id="getUser1" extends="getUsers" resultMap="UserResult">WHERE user_id = 1</select>
```

**listClass**: the `\ArrayAccess` class (for example a `TList` subclass) that `queryForList()` instantiates instead of an array.

**resultClass**: when no `resultMap` is named, rows map by column name to the properties of this class. The names `array`, `string`, `int`/`integer`, `float`/`double`/`decimal`, `bool`/`boolean` yield the row as an array, or a scalar of that type when the row has one column.

### 6.3 Result Maps

**Basic Result Map** (attributes `id`, `class`, `extends`, `groupBy`):

```xml
<resultMap id="UserResult" class="User">
    <result property="id" column="user_id"/>
    <result property="username" column="username"/>
    <result property="email" column="email"/>
    <result property="createdAt" column="created_at"/>
</resultMap>
```

`<result>` attributes: `property`, `column`, `columnIndex`, `type`, `typeHandler`, `nullValue`, `resultMapping`, `select`, `lazyLoad`. A column is matched exactly first, then case-insensitively (for drivers that fold column-name case).

**Result with Type Conversion or Handler**:

```xml
<resultMap id="UserResult" class="User">
    <result property="id" column="user_id" type="integer"/>
    <result property="createdAt" column="created_at" type="date"/>      <!-- handler registered with Type "date" -->
    <result property="flag" column="flag" typeHandler="Application\Data\YesNoHandler"/>
    <result property="email" column="email" nullValue="no_email@example.com"/>
</resultMap>
```

`nullValue` is the value used when the column is `null`. `typeHandler` names a handler class (the registered instance, or a new one).

**Extending a Result Map**:

```xml
<resultMap id="BookResult" class="Book" extends="DocumentResult">
    <result property="pageNumber" column="page_number"/>
</resultMap>
```

**Nested Result Map** (the attribute is `resultMapping`, naming another `<resultMap>`):

```xml
<resultMap id="OrderResult" class="Order">
    <result property="id" column="order_id"/>
    <result property="customer" resultMapping="CustomerResult"/>
</resultMap>
```

**Sub-select** (`select` names another statement; `column` is its parameter, either one column or `param1=column1,param2=column2`; `lazyLoad="true"` defers a list property until it is read):

```xml
<resultMap id="OrderResult" class="Order">
    <result property="id" column="order_id"/>
    <result property="items" column="order_id" select="getItemsForOrder" lazyLoad="true"/>
</resultMap>
```

### 6.4 Parameter Maps

**Basic Parameter Map**: the order of the `<parameter>` elements is the order of the `?` placeholders:

```xml
<parameterMap id="UserParameter">
    <parameter property="username"/>
    <parameter property="email"/>
</parameterMap>
```

`<parameter>` attributes: `property`, `type`, `typeHandler`, `dbType`, `column`, `nullValue`. `<parameterMap>` takes `id` and `extends` (the parent's parameters come first).

**With Type Specification**:

```xml
<parameterMap id="UserParameter">
    <parameter property="username" type="string"/>
    <parameter property="age" type="integer" nullValue="0"/>
    <parameter property="flag" dbType="PDO::PARAM_INT"/>
</parameterMap>
```

`type` converts the value (`integer`, `float`, `boolean`, `string`) when no handler matches. `dbType` is used as the PDO bind type only when it is the name of a `PDO::PARAM_*` constant; any other value binds the value without a type. `nullValue` turns a value equal to it into `null`.

**Inline Parameters** (no `parameterMap`): each `#property#` becomes a `?` and an inline parameter map:

```xml
<update id="updateUser">
    UPDATE users SET username = #username#, email = #email# WHERE id = #id#
</update>
```

An inline parameter may carry options after the property name, as `name=value` pairs named after the `<parameter>` attributes:

```xml
#email,type=string,dbType=PDO::PARAM_STR,nullValue=n/a#
```

Write `##` for a literal `#`.

**Dynamic text with `$name$`**: `$property$` is replaced by the property value as raw text at execution time (not bound). It never escapes the value, so use it only for trusted values such as a column name; write `$$` for a literal `$`.

### 6.5 Cache Models

`<cacheModel>` attributes are `id` and `implementation` (`Basic`, the default; `LRU`; `FIFO`; or a type added with `TSqlMapCacheModel::registerCacheType()`). Child elements:

- `<flushInterval seconds minutes hours days duration>`: the lifetime in seconds; the unit attributes add up, and `duration` is seconds. Only the `Basic` (application cache) implementation honors it
- `<flushOnExecute statement="id">`: executing that statement flushes this cache (may be repeated)
- `<property name="..." value="..."/>`: sets a property of the cache object (an unknown property is ignored)

**LRU (Least Recently Used) Cache**:

```xml
<cacheModel id="userCache" implementation="LRU">
    <flushOnExecute statement="insertUser"/>
    <flushOnExecute statement="updateUser"/>
    <flushOnExecute statement="deleteUser"/>
    <property name="cacheSize" value="1000"/>
</cacheModel>
```

**FIFO (First In, First Out) Cache**:

```xml
<cacheModel id="statusCache" implementation="FIFO">
    <property name="cacheSize" value="100"/>
</cacheModel>
```

**Basic (application cache)**:

```xml
<cacheModel id="refCache" implementation="Basic">
    <flushInterval hours="1"/>
</cacheModel>
```

`cacheSize` defaults to 100 for `LRU` and `FIFO`. A statement with `cacheModel="id"` that is an `<insert>`, `<update>` or `<delete>` flushes that cache when it runs (4.3.3).

### 6.6 Type Handlers

**Custom Type Handler** (main configuration file):

```xml
<typeHandlers>
    <typeHandler class="Application\Data\MyDateTimeHandler" type="datetime" dbType="Varchar"/>
</typeHandlers>
```

The handler is registered under its `Type` (default: its class name). A `type="datetime"` on a `<result>` or `<parameter>`, or a `typeHandler="Class"` attribute, selects it.

---

## Chapter 7: Statement Classes

### 7.1 TMappedStatement

Base statement class (`Prado\Data\SqlMap\Statements`); it implements `IMappedStatement` and is created with the manager and the statement definition.

```php
public function __construct(TSqlMapManager $sqlMap, TSqlMapStatement $statement)

public function executeQueryForObject($connection, $parameter, $result = null)
public function executeQueryForList($connection, $parameter, $result = null, $skip = -1, $max = -1, $delegate = null)
public function executeQueryForMap($connection, $parameter, $keyProperty, $valueProperty = null, $skip = -1, $max = -1, $delegate = null)
public function executeUpdate($connection, $parameter)
public function executeInsert($connection, $parameter)

public function getID()
public function getStatement()      // the TSqlMapStatement definition
public function getManager()
public function getSqlString()      // the prepared SQL, with "?" placeholders
public function onExecuteQuery($sql)   // raises OnExecuteQuery
```

`OnExecuteQuery` is raised after every execution with the `TDbCommand` as the parameter; cache models attach to it for `flushOnExecute`. After a query it also runs the queued sub-selects (`select` result properties).

### 7.2 TSelectMappedStatement

Extends `TMappedStatement`; `executeInsert()` and `executeUpdate()` throw `TSqlMapExecutionException`. The XML loader does not create it: `<select>` produces a `TMappedStatement`.

### 7.3 TInsertMappedStatement

Extends `TMappedStatement`; the queries (`executeQueryForObject`, `executeQueryForList`, `executeQueryForMap`) and `executeUpdate()` throw `TSqlMapExecutionException`. `executeInsert()` is inherited: it runs a `pre` select key, the INSERT, then a `post` select key, and returns the key (or `null`).

**With Auto-Generated Key**:

```xml
<insert id="insertUser">
    INSERT INTO users (username) VALUES (#username#)
    <selectKey property="id" type="post" resultClass="int">SELECT LAST_INSERT_ID()</selectKey>
</insert>
```

### 7.4 TUpdateMappedStatement

Extends `TMappedStatement`; `executeInsert()` and the queries throw `TSqlMapExecutionException`. `executeUpdate()` returns the number of affected rows.

### 7.5 TDeleteMappedStatement

Extends `TUpdateMappedStatement` and adds nothing; `executeUpdate()` runs the DELETE and returns the number of affected rows.

### 7.6 TStaticSql

Holds the prepared SQL of a statement (`Prado\Data\SqlMap\Statements\TStaticSql`, a `TComponent`; it is not a statement class).

```php
public function buildPreparedStatement($statement, $sqlString)   // builds the TPreparedStatement
public function getPreparedStatement($parameter = null)
```

`TSimpleDynamicSql` extends it and replaces each `$property$` placeholder in the SQL at execution time. The loader picks `TSimpleDynamicSql` when the SQL contains `$...$` placeholders and `TStaticSql` otherwise.

### 7.7 TPreparedStatement

A data holder (`TComponent`) for one prepared statement: `getPreparedSql()` (the SQL with `?` placeholders), `getParameterNames()` (a `TList` of property names from the parameter map) and `getParameterValues()` (a `TMap`). `TPreparedStatementFactory` creates it, and `TPreparedCommand::create()` turns it into a `TDbCommand`, binding each parameter with `TParameterMap::getPropertyValue()`.

---

## Chapter 8: Result Mapping

### 8.1 Basic Result Mapping

**Property to Column Mapping**:

```xml
<resultMap id="UserResult" class="User">
    <result property="id" column="user_id"/>
    <result property="username" column="username"/>
    <result property="email" column="email_address"/>
</resultMap>
```

The result map creates an instance of `class` (an array for `array`) and fills each mapped property from the row. Without a `resultMap`, `resultClass` maps columns to properties of the same name.

### 8.2 Column Aliasing

**Using SQL Aliases**:

```xml
<select id="getUser" resultClass="User">
    SELECT user_id AS id, user_name AS username FROM users WHERE user_id = #value#
</select>
```

Alternatively map a differing column name to a property with `<result column>`. Rows are fetched as associative arrays, so name the `column`; the `columnIndex` attribute is accepted but has no effect on such rows.

### 8.3 Nested Result Maps

**Nested Objects** (one object per row):

```xml
<resultMap id="OrderResult" class="Order">
    <result property="id" column="order_id"/>
    <result property="customer" resultMapping="CustomerResult"/>
</resultMap>

<resultMap id="CustomerResult" class="Customer">
    <result property="id" column="customer_id"/>
    <result property="name" column="customer_name"/>
</resultMap>
```

The nested object is `null` when every one of its columns is `null` in the row.

**Collections with groupBy**: a nested result map assigned to a list-valued property needs `groupBy` on the parent map (a column name). Rows with the same value of that column become one parent object; the property (an array, `TList` or other `\ArrayAccess`) collects one nested object per row. Without `groupBy`, SqlMap throws `TSqlMapExecutionException`.

```xml
<resultMap id="AccountResult" class="Account" groupBy="Account_Id">
    <result property="id" column="Account_Id"/>
    <result property="orders" resultMapping="OrderResult"/>
</resultMap>
```

### 8.4 Discriminators

**Conditional Mapping**: the `<discriminator>` element names the column, and the sibling `<subMap>` elements (inside the `<resultMap>`) pick another result map by value (the attribute is `resultMapping`):

```xml
<resultMap id="VehicleResult" class="Vehicle">
    <result property="id" column="vehicle_id"/>
    <result property="type" column="vehicle_type"/>
    <discriminator column="vehicle_type" type="string"/>
    <subMap value="Car" resultMapping="CarResult"/>
    <subMap value="Truck" resultMapping="TruckResult"/>
</resultMap>

<resultMap id="CarResult" class="Car" extends="VehicleResult">
    <result property="doors" column="doors"/>
</resultMap>
```

`<discriminator>` accepts `column`, `columnIndex`, `type`, `typeHandler` and `nullValue`. A `subMap` without a `<discriminator>` throws `TSqlMapConfigurationException`. A row whose value matches no `subMap` uses the parent map.

---

## Chapter 9: Parameter Mapping

### 9.1 Basic Parameter Mapping

**Using Parameter Map**:

```xml
<parameterMap id="UserInsert">
    <parameter property="username"/>
    <parameter property="email"/>
</parameterMap>

<insert id="insertUser" parameterMap="UserInsert">
    INSERT INTO users (username, email) VALUES (?, ?)
</insert>
```

The `?` placeholders must match the parameters in number and order.

### 9.2 Inline Parameters

**Hash Notation (#)**:

```xml
<select id="getUser" resultMap="UserResult">
    SELECT * FROM users WHERE id = #id#
</select>

<update id="updateUser">
    UPDATE users SET username = #username# WHERE id = #id#
</update>
```

Inline parameters and a `parameterMap` are exclusive: when the statement names a `parameterMap`, `#...#` text is left untouched. With a scalar parameter, every inline name receives the scalar (`#value#` by convention).

**Question Mark (?) for Positional**: a bare `?` is only meaningful together with a `parameterMap`:

```xml
<insert id="insertUser" parameterMap="UserInsert">
    INSERT INTO users (username, email) VALUES (?, ?)
</insert>
```

### 9.3 Property Access

Paths are resolved by `TPropertyAccess::get()`: for an array its key, for an `\ArrayAccess` its offset, for an object `getXxx()`, then a public property, then `__get()`. A missing property throws `TSqlMapException` (`sqlmap_unable_to_get_property_for_parameter`). A scalar parameter is returned unchanged.

**Simple Properties**:

```xml
<parameter property="username"/>
```

**Nested Properties** (dot notation):

```xml
<parameter property="address.city"/>
```

The path is split on dots only; there is no `items[0]` index notation. Use a key name (`items.0`) on an array.

---

## Chapter 10: Caching

### 10.1 Cache Models

SqlMap supports these cache implementations (`TSqlMapCacheTypes`):

| Implementation | Class | Storage |
|---|---|---|
| `Basic` (default) | `TSqlMapApplicationCache` | the application cache module; honors `flushInterval` |
| `LRU` | `TSqlMapLruCache` | in memory (`cacheSize` entries, default 100); the least recently used entry is dropped |
| `FIFO` | `TSqlMapFifoCache` | in memory (`cacheSize` entries, default 100); the oldest entry is dropped |

```xml
<cacheModel id="userCache" implementation="LRU">
    <property name="cacheSize" value="1000"/>
</cacheModel>

<cacheModel id="refCache" implementation="Basic">
    <flushInterval hours="1"/>
</cacheModel>
```

The `LRU` and `FIFO` caches ignore `flushInterval` (they keep entries until evicted or flushed) and live as long as the manager object, that is, one request unless the manager is cached with `EnableCache`.

### 10.2 Cache Configuration

**Flush on Execute**:

```xml
<cacheModel id="userCache" implementation="LRU">
    <flushOnExecute statement="insertUser"/>
    <flushOnExecute statement="updateUser"/>
    <flushOnExecute statement="deleteUser"/>
</cacheModel>
```

**Timed Flush** (`Basic` only):

```xml
<cacheModel id="userCache" implementation="Basic">
    <flushInterval minutes="30"/>  <!-- entries expire after 30 minutes -->
</cacheModel>
```

### 10.3 Cache Implementation

**Enabling Cache for Statement**:

```xml
<select id="getUser" resultMap="UserResult" cacheModel="userCache">
    SELECT * FROM users WHERE id = #value#
</select>
```

The cache key is a hash of the prepared command, the parameter, `skip` and `max`. A statement that names a `cacheModel` shares that cache; insert, update and delete statements that name it flush it when they run. `queryForObject`, `queryForList` and `queryForMap` consult the cache; a `null` result is not stored.

**Manual Cache Flush**:

```php
$sqlmap->flushCaches();  // Flush all caches
$sqlmap->getSqlMapManager()->getCacheModel('userCache')->flush();   // One cache model
```

`TSqlMapCacheModel::getHitRatio()` reports hits over requests.

---

## Chapter 11: Type Handlers

### 11.1 Overview

Type handlers provide custom conversion between PHP values and database values. They extend `Prado\Data\SqlMap\DataMapper\TSqlMapTypeHandler`.

There are no built-in handler classes. When a result or parameter has a `type` of `integer`/`int`, `float`/`double`/`decimal`, `boolean`/`bool` or `string` and no handler is registered for that type, `TSqlMapTypeHandlerRegistry::convertToType()` casts the value.

### 11.2 Custom Type Handlers

A handler implements three abstract methods: `getParameter($object)` (PHP value to database value), `getResult($string)` (database value to PHP value) and `createNewInstance($row = null)` (create the object for a result class registered with this handler; throw if the type cannot create instances).

```php
use Prado\Data\SqlMap\DataMapper\TSqlMapTypeHandler;

class MyDateTimeHandler extends TSqlMapTypeHandler
{
    public function getType()
    {
        return 'datetime';      // the name used by type="datetime"; default: the class name
    }

    public function getParameter($value)
    {
        if ($value instanceof DateTime) {
            return $value->format('Y-m-d H:i:s');
        }
        return $value;
    }

    public function getResult($value)
    {
        if ($value !== null) {
            return new DateTime($value);
        }
        return null;
    }

    public function createNewInstance($row = null)
    {
        return new DateTime();
    }
}
```

The `Type` and `DbType` properties (`setType()`, `setDbType()`) may be set instead of overriding `getType()`.

**Registering Custom Handler**:

```php
$sqlmap->registerTypeHandler(new MyDateTimeHandler());
// or
$manager->getTypeHandlers()->registerTypeHandler(new MyDateTimeHandler());
```

**Using in XML**: register it in the main configuration file (`<typeHandler class="Application\Data\MyDateTimeHandler"/>`) and refer to it from a result or parameter:

```xml
<result property="createdAt" column="created_at" type="datetime"/>
<result property="updatedAt" column="updated_at" typeHandler="Application\Data\MyDateTimeHandler"/>
```

---

## Chapter 12: Integration with PRADO

### 12.1 Module Configuration

Register `TSqlMapConfig` (or a subclass) as a module; the module does not need a subclass:

```xml
<modules>
    <module id="db" class="Prado\Data\TDataSourceConfig">
        <database ConnectionString="mysql:host=localhost;dbname=app" Username="user" Password="pass" />
    </module>
    <module id="sqlmap" class="Prado\Data\SqlMap\TSqlMapConfig"
            ConnectionID="db" ConfigFile="Application.Config.sqlmap" EnableCache="true"/>
</modules>
```

PHP configuration style:

```php
return [
    'modules' => [
        'sqlmap' => [
            'class' => 'Prado\Data\SqlMap\TSqlMapConfig',
            'properties' => [
                'ConnectionID' => 'db',
                'ConfigFile' => 'Application.Config.sqlmap',
                'EnableCache' => 'true',
            ],
        ],
    ],
];
```

### 12.2 Service Integration

**SqlMap Service Class**:

```php
class SqlMapService extends \Prado\TComponent
{
    private $sqlmap;

    public function __construct()
    {
        parent::__construct();
        $config = Prado::getApplication()->getModule('sqlmap');
        $this->sqlmap = $config->getClient();     // the TSqlMapGateway
    }

    public function getUserById($id)
    {
        return $this->sqlmap->queryForObject('getUser', $id);
    }

    public function getAllUsers()
    {
        return $this->sqlmap->queryForList('getAllUsers');
    }

    public function insertUser($data)
    {
        return $this->sqlmap->insert('insertUser', $data);
    }
}
```

---

## Chapter 13: Complete Usage Examples

### 13.1 Basic CRUD Operations

**SqlMap.xml Configuration** (mapping file):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sqlMap>
    <resultMap id="UserResult" class="User">
        <result property="id" column="user_id"/>
        <result property="username" column="username"/>
        <result property="email" column="email"/>
        <result property="createdAt" column="created_at"/>
    </resultMap>

    <select id="getUser" parameterClass="int" resultMap="UserResult">
        SELECT * FROM users WHERE user_id = #value#
    </select>

    <select id="getAllUsers" resultMap="UserResult">
        SELECT * FROM users ORDER BY username
    </select>

    <insert id="insertUser" parameterClass="User">
        <selectKey property="id" type="post" resultClass="int">SELECT LAST_INSERT_ID()</selectKey>
        INSERT INTO users (username, email, created_at)
        VALUES (#username#, #email#, #createdAt#)
    </insert>

    <update id="updateUser" parameterClass="User">
        UPDATE users SET
            username = #username#,
            email = #email#
        WHERE user_id = #id#
    </update>

    <delete id="deleteUser" parameterClass="int">
        DELETE FROM users WHERE user_id = #value#
    </delete>
</sqlMap>
```

**User Class**:

```php
class User
{
    public $id;
    public $username;
    public $email;
    public $createdAt;
}
```

**Service Usage**:

```php
class UserService extends \Prado\TComponent
{
    private $sqlmap;

    public function __construct()
    {
        parent::__construct();
        $this->sqlmap = Prado::getApplication()->getModule('sqlmap')->getClient();
    }

    public function getById($id)
    {
        return $this->sqlmap->queryForObject('getUser', $id);
    }

    public function getAll()
    {
        return $this->sqlmap->queryForList('getAllUsers');
    }

    public function create($data)
    {
        $user = new User();
        $user->username = $data['username'];
        $user->email = $data['email'];
        $user->createdAt = date('Y-m-d H:i:s');

        return $this->sqlmap->insert('insertUser', $user);   // the new id; also set on $user->id
    }

    public function update($user)
    {
        return $this->sqlmap->update('updateUser', $user);
    }

    public function delete($id)
    {
        return $this->sqlmap->delete('deleteUser', $id);
    }
}
```

### 13.2 Complex Result Mapping

**Objects with a Collection**: the collection (`items`) needs `groupBy` on the parent map, and its property must already hold an array or `TList` (initialize it in the class):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sqlMap>
    <resultMap id="OrderResult" class="Order" groupBy="order_id">
        <result property="id" column="order_id"/>
        <result property="orderDate" column="order_date"/>
        <result property="customerName" column="customer_name"/>
        <result property="items" resultMapping="OrderItemResult"/>
    </resultMap>

    <resultMap id="OrderItemResult" class="OrderItem">
        <result property="id" column="item_id"/>
        <result property="productName" column="product_name"/>
        <result property="quantity" column="quantity"/>
        <result property="price" column="price"/>
    </resultMap>

    <select id="getOrderWithDetails" parameterClass="int" resultMap="OrderResult">
        SELECT o.order_id, o.order_date, c.customer_name,
               i.item_id, i.product_name, i.quantity, i.price
        FROM orders o
        INNER JOIN customers c ON o.customer_id = c.customer_id
        INNER JOIN order_items i ON o.order_id = i.order_id
        WHERE o.order_id = #value#
    </select>
</sqlMap>
```

```php
class Order
{
    public $id;
    public $orderDate;
    public $customerName;
    public $items = [];     // array (or TList): the collection of OrderItem
}
```

With `groupBy`, `queryForList()` returns one `Order` per distinct `order_id`; use `queryForObject()` only when the query yields a single parent.

### 13.3 Transaction Management

**Bank Transfer Example**:

```php
class AccountService extends \Prado\TComponent
{
    private $sqlmap;
    private $conn;

    public function __construct()
    {
        parent::__construct();
        $this->sqlmap = Prado::getApplication()->getModule('sqlmap')->getClient();
        $this->conn = $this->sqlmap->getDbConnection();
    }

    public function transfer($fromId, $toId, $amount)
    {
        $this->conn->beginTransaction();

        try {
            // Debit source account
            $debitData = new stdClass();
            $debitData->id = $fromId;
            $debitData->amount = $amount;
            $this->sqlmap->update('debitAccount', $debitData);

            // Credit destination account
            $creditData = new stdClass();
            $creditData->id = $toId;
            $creditData->amount = $amount;
            $this->sqlmap->update('creditAccount', $creditData);

            // Log transaction
            $logData = new stdClass();
            $logData->from_id = $fromId;
            $logData->to_id = $toId;
            $logData->amount = $amount;
            $logData->created_at = date('Y-m-d H:i:s');
            $this->sqlmap->insert('insertTransactionLog', $logData);

            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}
```

### 13.4 Caching Strategies

**Read-Heavy Caching**:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sqlMap>
    <!-- Application cache for reference data: survives requests, expires after 12 hours -->
    <cacheModel id="countryCache" implementation="Basic">
        <flushInterval hours="12"/>
        <flushOnExecute statement="insertCountry"/>
        <flushOnExecute statement="updateCountry"/>
        <flushOnExecute statement="deleteCountry"/>
    </cacheModel>

    <!-- In-memory FIFO cache for lookup tables -->
    <cacheModel id="statusCache" implementation="FIFO">
        <property name="cacheSize" value="50"/>
    </cacheModel>

    <select id="getAllCountries" resultClass="array" cacheModel="countryCache">
        SELECT * FROM countries
    </select>

    <select id="getStatuses" resultClass="array" cacheModel="statusCache">
        SELECT * FROM statuses
    </select>

    <insert id="insertCountry" parameterClass="array">
        INSERT INTO countries (name) VALUES (#name#)
    </insert>
</sqlMap>
```

A cache model ID may be defined only once; a second `<cacheModel>` with the same `id` throws `TSqlMapConfigurationException`.

---

## Chapter 14: Best Practices

### 14.1 Performance Considerations

**Statements Are Prepared Once**: the SQL text, the inline parameter map and the prepared statement are built when the XML loads, so keep statements static and parameterized:

```xml
<select id="getUser" resultMap="UserResult">
    SELECT * FROM users WHERE id = #value#
</select>
```

SqlMap has no conditional (dynamic) SQL tags. Build variable filters with several statements, or with `$name$` for trusted fragments only.

**Enable Caching for Read Operations**:

```xml
<select id="getReferenceData" resultClass="array" cacheModel="refCache">
    SELECT * FROM reference_table
</select>
```

**Cache the Manager**: set `EnableCache="true"` on `TSqlMapConfig` (with an application cache module), and call `getClient()` once per request.

**Use Appropriate Fetch Sizes**:

```php
// Pagination
$users = $sqlmap->queryForList('getAllUsers', null, null, 0, 100);
```

### 14.2 Security Guidelines

**Always Use Parameter Binding**:

```xml
<!-- Good: Parameter binding -->
<select id="getUser" resultMap="UserResult">
    SELECT * FROM users WHERE id = #value# AND status = #status#
</select>

<!-- Bad: raw text substitution (SQL injection risk) -->
<select id="getUser" resultMap="UserResult">
    SELECT * FROM users WHERE id = $value$
</select>
```

`#name#` is bound as a `?` parameter. `$name$` is pasted into the SQL text without escaping.

**Validate Input at Application Layer**:

```php
public function getUserById($id)
{
    if (!is_numeric($id)) {
        throw new InvalidArgumentException('ID must be numeric');
    }
    return $this->sqlmap->queryForObject('getUser', (int) $id);
}
```

### 14.3 Code Organization

**Separate Configuration Files**:

```
protected/
  config/
    sqlmap.xml          (main file: <sqlMapConfig>)
    sqlmap/
      UserMap.xml
      OrderMap.xml
      ProductMap.xml
```

**Organize by Domain**:

```xml
<!-- UserMap.xml -->
<sqlMap>
    <resultMap id="UserResult" class="User">...</resultMap>
    <select id="getUser">...</select>
    <insert id="insertUser">...</insert>
</sqlMap>
```

Statement, result map, parameter map and cache model IDs are global to the manager; prefix them (for example `User.getUser`) to avoid `TSqlMapDuplicateException`.

---

## Chapter 15: Troubleshooting

### 15.1 Common Issues

**Statement Not Found**:

```
TSqlMapUndefinedException: Unable to find SQLMap statement 'getUser'.
```

Solution: Ensure the statement is defined in your XML configuration and the configuration file is listed in a `<sqlMap resource>` of the main file.

**Result Map Error**:

```
TSqlMapUndefinedException: Unable to find SQLMap result map 'UserResult'.
TSqlMapConfigurationException: Unable to resolve SQLMap result mapping 'CustomerResult' in Result Map 'OrderResult' ...
```

Solution: Ensure the resultMap ID matches exactly. A statement's `resultMap` must be defined in the same file or in a file loaded earlier; a nested `resultMapping` may be defined anywhere, as long as it exists after every file has loaded.

**Invalid Attribute**:

```
TSqlMapConfigurationException: Invalid property 'resultMap' for class 'TResultProperty' ...
```

Solution: use the attribute names of Chapter 6 (a nested map is `resultMapping`, not `resultMap`).

**Parameter Property Not Found**:

```
TSqlMapException: Unable to find property 'email' in object 'User' for parameter map 'updateUser-InLineParameterMap'.
```

Solution: ensure the parameter has the property, key or getter named in the `#...#` or `<parameter property>`; with a `parameterMap`, ensure the `?` count and order match.

### 15.2 Debugging Techniques

**Trace the SQL**: every mapped statement raises `OnExecuteQuery` with the `TDbCommand`:

```php
$statement = $manager->getMappedStatement('getAllUsers');
$statement->attachEventHandler('OnExecuteQuery', function ($sender, $command) {
    Prado::trace('SQL: ' . $command->getText());
});
```

(A cached `<select>` is a `TCachingStatement`, which does not expose the event of its inner statement; cache hits run no SQL anyway.)

**Check Statement Configuration**:

```php
$statement = $manager->getMappedStatement('getUser');
echo $statement->getSqlString();      // prepared SQL with "?" placeholders
```

---

## Appendix A: Class Reference Summary

### TSqlMapManager

**Constructor**:

```php
public function __construct($connection = null)
```

**Methods**:

```php
public function setDbConnection($conn)
public function getDbConnection()
public function getSqlmapGateway()
public function configureXml($file)
public function getMappedStatements()
public function getMappedStatement($name)
public function addMappedStatement(IMappedStatement $statement)
public function getResultMaps()
public function getResultMap($name)
public function addResultMap(TResultMap $result)
public function getParameterMaps()
public function getParameterMap($name)
public function addParameterMap(TParameterMap $parameter)
public function getTypeHandlers()
public function addCacheModel(TSqlMapCacheModel $cacheModel)
public function getCacheModel($name)
public function flushCacheModels()
public function getCacheDependencies()
protected function createSqlMapGateway()
```

### TSqlMapGateway

**Methods**:

```php
public function getSqlMapManager()
public function getDbConnection()
public function queryForObject($statementName, $parameter = null, $result = null)
public function queryForList($statementName, $parameter = null, $result = null, $skip = -1, $max = -1)
public function queryWithRowDelegate($statementName, $delegate, $parameter = null, $result = null, $skip = -1, $max = -1)
public function queryForPagedList($statementName, $parameter = null, $pageSize = 10, $page = 0)
public function queryForPagedListWithRowDelegate($statementName, $delegate, $parameter = null, $pageSize = 10, $page = 0)
public function queryForMap($statementName, $parameter = null, $keyProperty = null, $valueProperty = null, $skip = -1, $max = -1)
public function queryForMapWithRowDelegate($statementName, $delegate, $parameter = null, $keyProperty = null, $valueProperty = null, $skip = -1, $max = -1)
public function insert($statementName, $parameter = null)
public function update($statementName, $parameter = null)
public function delete($statementName, $parameter = null)
public function flushCaches()
public function registerTypeHandler($typeHandler)
```

### TSqlMapConfig

**Properties** (extends `TDataSourceConfig`; `CONFIG_FILE_EXT` is `'.xml'`):

```php
public function getConfigFile()
public function setConfigFile($value)
public function setEnableCache($value)
public function getEnableCache()
public function clearCache()
public function getSqlMapManager()
public function getClient()              // the TSqlMapGateway
```

### Statement Classes

**IMappedStatement**:

```php
public function getID()
public function getStatement()
public function getManager()
public function executeQueryForObject($connection, $parameter, $result = null)
public function executeQueryForList($connection, $parameter, $result = null, $skip = -1, $max = -1, $delegate = null)
public function executeQueryForMap($connection, $parameter, $keyProperty, $valueProperty = null, $skip = -1, $max = -1, $delegate = null)
public function executeUpdate($connection, $parameter)
public function executeInsert($connection, $parameter)
```

**TMappedStatement**: Base implementation; used for `<statement>`, `<select>`, `<selectKey>`

**TSelectMappedStatement**: Refuses insert and update (not created by the XML loader)

**TInsertMappedStatement**: INSERT statements; refuses queries and update

**TUpdateMappedStatement**: UPDATE statements; refuses queries and insert

**TDeleteMappedStatement**: DELETE statements (extends `TUpdateMappedStatement`)

**TCachingStatement**: Cache wrapper for a `<select>` with a `cacheModel`

---

## Appendix B: XML Schema Reference

### Main Elements

| Element | Description |
|----------|-------------|
| `<sqlMapConfig>` | Root element of the main configuration file |
| `<sqlMap>` | Root element of a mapping file; in the main file `<sqlMap resource="...">` lists a mapping file |
| `<property name value>` | Global property; `${name}` is replaced in file text |
| `<typeHandler class>` | Type handler registration (other attributes set properties such as `type`, `dbType`) |
| `<connection class>` | Replaces the manager's connection with a new instance (main file) |
| `<resultMap>` | Result mapping configuration |
| `<parameterMap>` | Parameter mapping configuration |
| `<cacheModel>` | Cache configuration |
| `<statement>` | Generic SQL statement |
| `<select>` | SELECT statement definition |
| `<insert>` | INSERT statement definition |
| `<update>` | UPDATE statement definition |
| `<delete>` | DELETE statement definition |
| `<procedure>` | Parsed but ignored |

### Statement Attributes

| Attribute | Description |
|-----------|-------------|
| `id` | Unique statement name |
| `parameterMap` / `parameterClass` | Explicit parameter map name / parameter class name (stored, not used at run time) |
| `resultMap` / `resultClass` | Result map name / result class or primitive |
| `cacheModel` | Cache model name |
| `listClass` | `\ArrayAccess` class returned by `queryForList()` |
| `extends` | `id` of a statement whose SQL text is prepended |
| `generate` | `<select>` only; not used at run time |

### Result Map Elements

| Element | Attributes |
|---------|-----------|
| `<resultMap>` | `id`, `class`, `extends`, `groupBy` |
| `<result>` | `property`, `column`, `columnIndex`, `type`, `typeHandler`, `nullValue`, `resultMapping`, `select`, `lazyLoad` |
| `<discriminator>` | `column`, `columnIndex`, `type`, `typeHandler`, `nullValue` |
| `<subMap>` | `value`, `resultMapping` |

### Parameter Map Elements

| Element | Attributes |
|---------|-----------|
| `<parameterMap>` | `id`, `extends` |
| `<parameter>` | `property`, `type`, `typeHandler`, `dbType`, `column`, `nullValue` |
| `<selectKey>` (inside `<insert>`) | `type` (`pre` or `post`), `property`, plus the statement attributes except `extends` |

### Cache Model Attributes

| Attribute | Description |
|----------|-------------|
| `id` | Unique identifier for the cache |
| `implementation` | Cache implementation: `Basic`, `LRU`, `FIFO` (or a type added with `TSqlMapCacheModel::registerCacheType()`) |
| `<flushInterval>` | `seconds`, `minutes`, `hours`, `days` (summed) or `duration` (seconds); `Basic` only |
| `<flushOnExecute statement>` | Statement that triggers a cache flush |
| `<property name value>` | Cache-specific property such as `cacheSize` |

---

## Appendix C: Change Log

- 4.3.3 — Insert and update statements with a cache model flush that cache when they run.
- 4.3.3 — Column-to-property and `groupBy` key matching falls back to case-insensitive names for drivers that fold column case.
- 4.3.3 — A nested result map with no row data (an unmatched LEFT JOIN) adds no element, and equal `groupBy` values under different parents stay separate.
- 4.3.3 — Row delegates may be invokable objects.
- 4.3.3 — The `PRADO_ROWNUM` paging column of the IBM driver is removed from result rows; an incompatible command builder throws `TDbException`.
- 4.3.3 — `TPropertyAccess` reads an `ArrayAccess` object with `offsetExists()`/`offsetGet()`.

Notes:

- This manual assumes knowledge of PHP and Prado framework conventions
- Examples are illustrative; adapt code to your project conventions
- Always use parameter binding to prevent SQL injection
- Cache configuration should be tuned based on application-specific patterns
