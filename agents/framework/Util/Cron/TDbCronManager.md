# Util/Cron/TDbCronManager

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Cron](./INDEX.md) / **`TDbCronManager`**

## Class Info
**Location:** `framework/Util/Cron/TDbCronManager.php`
**Namespace:** `Prado\Util\Cron`
**Extends:** [`TCronModule`](TCronModule.md)
**Implements:** [`IDbModule`](../IDbModule.md), `IPermissions`
**Since:** 4.3.3

> **Note:** `TDbCronModule` (since 4.2.0) was a deprecated alias that extended `TDbCronManager`; it is removed in 4.4.0. Use `TDbCronManager`.

## Overview
`TDbCronManager` does everything [`TCronModule`](TCronModule.md) does, but stores all tasks and execution logs in a database table (`crontabs` by default). It adds:

- Dynamic task CRUD (`addTask`, `updateTask`, `removeTask`) and filtered, paged reads (`getTasks`, `getUserTasks`, counts)
- Execution logging to the DB (`LogCronTasks`), with name and user filters on the log reads and flush
- Runtime task queue: tasks that run at `onEndRequest`, and `deferTask()` for a closure with a cron fallback (4.4.0)
- A per-row next execution time (`nextexectime`), so `getPendingTasks()` is one query, a crontab tick runs the tasks due within its minute at their trigger second, and a run is claimed against the row so one of several hosts runs each trigger (4.4.0)
- Permission-gated CLI management via [`TShellDbCronAction`](TShellDbCronAction.md)
- Auto-creates the DB table if needed, and adds the `nextexectime` column and the run columns (`RUN_COLUMNS`) to a table created before 4.4.0

## Configuration

```xml
<modules>
  <module id="db" class="Prado\Data\TDataSourceConfig">
    <database ConnectionString="mysql:host=localhost;dbname=mydb"
      Username="dbuser" Password="dbpass" />
  </module>
  <module id="cron" class="Prado\Util\Cron\TDbCronManager"
      ConnectionID="db" DefaultUserName="cron"
      EnableRequestCron="false" LogCronTasks="true">
    <job Name="dbcacheclean" Schedule="0 0 * * *" Task="dbcache->flushCacheExpired(true)" />
  </module>
</modules>
```

PHP style:

```php
'cron' => [
    'class' => 'Prado\Util\Cron\TDbCronManager',
    'properties' => [
        'ConnectionID' => 'db',
        'LogCronTasks' => 'true',
    ],
    'jobs' => [
        ['name' => 'dbcacheclean', 'schedule' => '0 0 * * *', 'task' => 'dbcache->flushCacheExpired(true)'],
    ],
],
```

## DB Table Schema

Auto-created as `crontabs` (configurable via `TableName`):

| Column | Type | Notes |
|--------|------|-------|
| `tabuid` | INTEGER PK AUTOINCREMENT (identity on Oracle, SQL Server, IBM DB2, and Firebird) | Row ID |
| `name` | VARCHAR(127) | Task name (unique for active tasks) |
| `schedule` | VARCHAR(127) | Cron expression |
| `task` | VARCHAR(256) | Class or `module->method(args)` |
| `moduleid` | VARCHAR(127) | Optional module context |
| `username` | VARCHAR(127) | Run-as user; `NULL` is the `DefaultUserName` |
| `options` | MEDIUMTEXT (`TEXT` on PostgreSQL, `CLOB` on Oracle, `NVARCHAR(MAX)` on SQL Server, `CLOB(1M)` on IBM DB2, `BLOB SUB_TYPE TEXT` on Firebird) | Serialized `TCronTask` object; base64 encoded on every driver but MySQL and SQLite, since PostgreSQL `TEXT` and pdo_oci quoting end a value at a NUL byte and the others convert it to their character set (`serializeTask()`, `decodeTaskOptions()`, `getEncodesTaskOptions()`). `getCronLog()` returns it decoded |
| `processcount` | INT | Times task has run |
| `lastexectime` | VARCHAR(20) | Unix timestamp of last run |
| `nextexectime` | BIGINT (`NUMBER(19)` on Oracle) | Unix timestamp of the next trigger after `lastexectime` (4.4.0); `getPendingTasks()` selects `nextexectime <= now` |
| `lastresult` | VARCHAR(16) | Result of the last finished run: `ok`, `error`, `denied`, `timeout`, or `missed` (4.4.0); on a log row, the result of that run |
| `lastduration` | VARCHAR(20) | Seconds the last finished run took (4.4.0); on a log row, the seconds of that run |
| `paused` | INT | `1` while the task is paused (`pauseTask()`), else `NULL` (4.4.0) |
| `okcount`, `failcount` | INT | Finished runs that succeeded, and that failed (`error`, `timeout`) (4.4.0) |
| `totalduration`, `maxduration` | DOUBLE PRECISION | Total and longest seconds of the finished runs (4.4.0) |
| `active` | BOOLEAN (`SMALLINT` on PostgreSQL, SQL Server, IBM DB2, and Firebird; `NUMBER(1)` on Oracle) | `1` = DB task, `0` = config task shadow, `NULL` = log entry |

Active rows (`active IS NOT NULL`) are task definitions; rows with `active IS NULL` are execution log entries. `ensureTable()` adds the `nextexectime` column, its index, and the values for the active rows, and the run columns of `RUN_COLUMNS` (`ensureRunColumns()`, each when missing), to a table created before 4.4.0. `migrateTable()` does the same on demand, creates a missing table whatever `AutoCreateCronTable` says, and returns what it did (`created`, `column`, `run`); `cron/migrate` calls it at deployment. The indexes are named `<table>_tname`, `<table>_tclass`, `<table>_tnext`, `<table>_tuser`, and `<table>_tactive`, so several cron tables share a SQLite, PostgreSQL, Oracle, IBM DB2, or Firebird schema (4.4.0; earlier tables keep `tname`, `tclass`, `tactive`). `createDbTable()` runs the table and each index as its own command, with unquoted column names.

**Oracle, SQL Server, IBM DB2, and Firebird** (4.4.0) take their own column definitions (`getColumnDefinitions()`: `ORACLE_COLUMNS`, `SQLSRV_COLUMNS`, `IBM_COLUMNS`, `FIREBIRD_COLUMNS`) in a `CREATE TABLE` without `IF NOT EXISTS`, which they reject (Oracle before 23ai). On these drivers:

| Concern | Oracle 12c+ | SQL Server 2012+ | IBM DB2 11.1+ | Firebird 3+ |
|---|---|---|---|---|
| Add a column (`getAddColumnSql()`) | `ADD (column definition)` | `ADD column definition` | `ADD COLUMN column definition` | `ADD column definition` |
| Paging (`limitClause()`) | `OFFSET m ROWS FETCH NEXT n ROWS ONLY` | the same, after `ORDER BY (SELECT NULL)` when unordered | the same | the same |
| Inserted `tabuid` (`getLastInsertTaskUID()`, `executeInsert()`) | `CURRVAL` of the identity sequence in `user_tab_identity_cols` | `lastInsertId()` | `IDENTITY_VAL_LOCAL()` | `INSERT ... RETURNING tabuid` |
| New maximum seconds (`updateTaskResult()`) | `TO_NUMBER(:newmax)` | `CAST(:newmax AS FLOAT)` | `CAST(:newmax AS DOUBLE)` | `CAST(:newmax AS DOUBLE PRECISION)` |

The run seconds are bound as a fixed-point string on these drivers. IBM DB2 binds integers untyped (`getIntParamType()`). `readRows()` and `readRow()` lower-case the column names that Oracle, IBM DB2, and Firebird report in upper case, and read each stream as its row is fetched (`normalizeRow()`), since IBM DB2 ends a LOB stream at the next fetch or when the cursor closes. `TOracleDbCommand` writes bound values into the SQL as literals, so a serialized task on Oracle is limited to the 4,000-byte literal; before Oracle 12.2, a table name has at most 22 bytes, so its index names fit 30 bytes.

## Key Properties

| Property | Default | Description |
|----------|---------|-------------|
| `ConnectionID` | — | ID of `TDataSourceConfig` module; frozen after `init()` |
| `TableName` | `'crontabs'` | DB table for tasks and logs; an SQL identifier (4.4.0); frozen after `init()` |
| `AutoCreateCronTable` | `true` | Create table automatically if absent; frozen after `init()` |
| `LogCronTasks` | `true` | Insert a log row per task execution |

## Task CRUD

```php
$cron->addTask(TCronTask $task, bool $runtime = false): ?bool
$cron->updateTask(TCronTask $task): ?bool
$cron->removeTask(string|TCronTask $untask): ?bool
$cron->getTask(string $name, bool $checkExisting = true, bool $asObject = true): null|array|TCronTask
$cron->getTasks(?string $name = null, int $pageSize = 0, int $offset = 0, ?bool $sortingAsc = true): ?TCronTask[]   // DB tasks + config tasks
$cron->getTasksCount(?string $name = null): ?int
$cron->getUserTasks(string $username, ?string $name = null, int $pageSize = 0, int $offset = 0, ?bool $sortingAsc = true): ?TCronTask[]
$cron->getUserTasksCount(string $username, ?string $name = null): ?int
$cron->taskExists(string $name): ?bool
```

Name and user filters are SQL `LIKE` patterns: `_` is a wild card and `%` a wild string. A user filter that matches `DefaultUserName` also selects the tasks without a user. A permission denial returns `null` (and `dyLogPermissionFailed` is raised); a plain miss returns `false`/`[]`.

`NAME_VALIDATOR_REGEX` enforces that names contain no whitespace, backticks, quotes, `<>`, `%`, and do not start with `*`.

`addTask()`/`updateTask()` call `signalWakeIfEarliest()`: when the task is due within the current minute and is the earliest pending task, `signalWake()` kicks a sleeping second-resolution cron process (see [INDEX](INDEX.md#second-resolution-wake)).

## Log Management

```php
$cron->getCronLog(?string $name = null, int $pageSize = 0, int $offset = 0, ?bool $sortingDesc = null, ?string $username = null): ?array
$cron->getCronLogCount(?string $name = null, ?string $username = null): ?int
$cron->clearCronLog(null|\DateInterval|int|string $period = null, ?string $name = null, ?string $username = null): ?int
$cron->removeCronLogItem(int $taskUID): ?bool
```

`$period` is seconds, a `\DateInterval`, or a `\DateInterval` specification (`P1Y6M3DT12H20M30S` or `"1 year 6 months"`); `null` clears regardless of time. `parsePeriod()` (static) reads a period and returns null for one that does not reach back in time: a negative period (`"-1 week"`, `"yesterday"`) or one that names a day (`"last week"`), which `clearCronLog()` rejects with `dbcron_period_invalid`. Paging is `LIMIT n OFFSET m`, and `OFFSET m ROWS FETCH NEXT n ROWS ONLY` on Oracle, SQL Server, IBM DB2, and Firebird.

## Runtime Tasks

```php
$cron->addRuntimeTask(TCronTask $task): void       // queues task for onEndRequest; AutoRemove defaults to true
$cron->removeRuntimeTask(string|TCronTask): void
$cron->getRuntimeTasks(): ?TCronTask[]
$cron->clearRuntimeTasks(): void
$cron->executeRuntimeTasks($sender, $param): int   // handler called by onEndRequest
$cron->deferTask(\Closure $closure, ?string $name = null): TClosureCronTask   // 4.4.0
$cron->addSystemTask(TCronTask $task): bool        // 4.4.0
```

`addSystemTask()` adds a self-removing task for the application's own code, such as a module that leaves work for cron. It sets `AutoRemove`, adds the row without the `dyAddTask` permission check, as `deferTask()` does, and signals the wake when the task is the earliest due. It returns false for an invalid name or Schedule and for a name in use. The task runs as its `UserName`, else the default user.

The first call to `addRuntimeTask()` automatically attaches `executeRuntimeTasks` to `TApplication::onEndRequest`. `addRuntimeTask()` alone does not persist the task, so it has no cron fallback; `addTask($task, true)` or `deferTask()` persists it as well, so a missed `onEndRequest` is run by the next shell cron. A task with `AutoRemove` is deleted from the table once it runs (`updateTaskInfo()`), so it does not run twice.

## Multi-host and daemon

- **Results.** `updateTaskResult()` writes `lastresult` and `lastduration` of the task's active row and of the run's log row (the ID `logCronTask()` returns) after each run, and adds a finished run to the row's `okcount` or `failcount`, `totalduration`, and `maxduration` in the same statement, so concurrent processes lose no count; `getTaskResults()` and `getNextTriggers()` read the rows, so `cron/top` on any host shows the current state. A skipped trigger (`updateTaskInfo($task, false)`) claims the row without counting a run or removing an `AutoRemove` task.
- **Pending.** `getPendingTasks()` sets each returned task's `LastExecTime` and `ProcessCount` from its row, so a run by another process (an overlapping crontab tick, another host) since this one loaded the task is seen and the trigger it ran is not taken as due again.
- **Claim.** `updateTaskInfo()` updates `processcount`, `lastexectime`, `nextexectime`, and `options` with `WHERE name=:name AND active IS NOT NULL AND nextexectime = :seen`, where `:seen` is the value this process read; when no row is affected another process ran the trigger first, the task's count and time are restored, and `runTask()` skips it with an INFO log entry. A runtime task without a row is always claimed. `logCronTask()` runs after the claim, so a log row records the run's count and time.
- **Daemon.** See [TCronModule](TCronModule.md#daemon-mode-440). `getNextPendingTime()` is `MIN(nextexectime)` of the active rows; `onDaemonIdle()` calls `deactivateDbConnection()` and `getDbConnectionActivationType()` is `true`, so the connection reopens on the next query. Hosts that do not share a wake transport see each other's new tasks within `DaemonIdle`.

## Permissions (IPermissions)

| Constant | Value | Controls |
|----------|-------|---------|
| `PERM_CRON_ADD_TASK` | `'cron_add_task'` | `dyAddTask` (own tasks, `TUserOwnerRule`) |
| `PERM_CRON_ADD_TASK_GLOBAL` | `'cron_add_task_global'` | `dyAddTaskGlobal` (tasks for any user), 4.4.0 |
| `PERM_CRON_UPDATE_TASK` | `'cron_update_task'` | `dyUpdateTask` (own tasks) |
| `PERM_CRON_REMOVE_TASK` | `'cron_remove_task'` | `dyRemoveTask` (own tasks) |
| `PERM_CRON_LOG_READ` | `'cron_log_read'` | `dyGetCronLog`, `dyGetCronLogCount` (own log rows) |
| `PERM_CRON_LOG_DELETE` | `'cron_log_delete'` | `dyClearCronLog`, `dyRemoveCronLogItem` (own log rows) |

Plus the [`TCronModule`](TCronModule.md) permissions `cron_shell`, `cron_read_tasks`, `cron_run_pending`, and `cron_run_task`.

## Dynamic Events

| Event | Signature | Purpose |
|-------|-----------|---------|
| `dyClearCronLog` | `(bool $return, ?\DateInterval $period, array $extraData)` | Guard/alter log deletion |
| `dyGetCronLog` | `(bool $return, ?string $name, int $pageSize, int $offset, ?bool $sortingDesc, ?string $username, array $extraData)` | Guard/alter log retrieval |
| `dyGetCronLogCount` | `(bool $return, ?string $name, ?string $username, array $extraData)` | Guard/alter count |
| `dyRemoveCronLogItem` | `(bool $return, int $taskUID, array $extraData)` | Guard removal |
| `dyAddTask` | `(bool $return, TCronTask $task, bool $runtime, array $extraData)` | Guard/short-circuit add of an own task |
| `dyAddTaskGlobal` | `(bool $return, TCronTask $task, bool $runtime, array $extraData)` | Guard/short-circuit add of any user's task |
| `dyUpdateTask` | `(bool $return, TCronTask $task, array $extraData)` | Guard/short-circuit update |
| `dyRemoveTask` | `(bool $return, TCronTask\|string $untask, array $extraData)` | Guard/short-circuit remove |

`$extraData` carries `['extra' => ['username' => ...]]` for the owner rule.

## fxGetCronTaskInfos

`TDbCronManager` auto-registers its own cleanup task (`TDbCronCleanLogTask`) via this global event:

```php
public function fxGetCronTaskInfos($cron, $param): TCronTaskInfo
{
    return new TCronTaskInfo('cronclean', TDbCronCleanLogTask::class, $this->getId(), ...);
}
```

## CLI

```bash
php prado-cli.php /app cron [name] [@user]   # list tasks (the default action, 4.4.0)
php prado-cli.php /app cron/run              # run pending tasks; the system crontab entry
php prado-cli.php /app cron/add <name> <task-id> <schedule> [properties...]
php prado-cli.php /app cron/update <name> [properties...]
php prado-cli.php /app cron/remove <name>
php prado-cli.php /app cron/log [name] [@user]
php prado-cli.php /app cron/flush [period] [name] [@user]
php prado-cli.php /app cron/migrate          # create the table when missing; add the 4.4.0 columns to an older one
```


## Patterns & Gotchas

- **A row that holds no task is skipped** — `unserializeTask()` returns null for an `options` value that does not unserialize to a `TCronTask`, such as one of a task class removed in a deployment; the task lists, `getTask()`, and `getPendingTasks()` skip the row with a WARNING log entry, so the other tasks run.
- **Config tasks vs DB tasks** — tasks declared in `application.xml` (config tasks) coexist with DB tasks. Their names must not collide; loading the tasks throws `TConfigurationException` if they do.
- **Stale config-task rows** — `setPersistentData()` removes the shadow rows (`active = 0`) of config tasks whose config entry has since been removed, on its first load.
- **`active` field semantics** — `NULL` = log row (not a task), `0` = config-task shadow row, `1` = active DB task.
- **Singleton recommendation** — unlike `TCronModule`, only one `TDbCronManager` should be registered per application (hence the rename from `TDbCronModule`).
- **Default SQLite** — if `ConnectionID` is omitted, a SQLite file named `cron.jobs` in the runtime path is used, in WAL mode by default (`SqliteJournalMode`, 4.4.0; see [TDbPropertiesTrait](../../Data/TDbPropertiesTrait.md)), so the crontab ticks' reads do not wait on another tick's commit.
- **Test harness** — `tests/unit/Harness/Util/Cron/TTestDbCronManager` pins the clock (`fakeNow`, `fakeMicrotime`) and records wake signals and sleeps instead of performing them.

## See Also

- [`TCronModule`](TCronModule.md) — base cron scheduler
- [`TDbCronCleanLogTask`](TDbCronCleanLogTask.md) — built-in log cleanup task
- [`TClosureCronTask`](TClosureCronTask.md) — the task `deferTask()` creates
- [`TShellDbCronAction`](TShellDbCronAction.md) — CLI management
