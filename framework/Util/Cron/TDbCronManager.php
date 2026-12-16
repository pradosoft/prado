<?php

/**
 * TDbCronManager class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Util\Cron;

use Exception;
use Prado\Security\Permissions\TPermissionEvent;
use Prado\Security\Permissions\TUserOwnerRule;
use Prado\Data\TDataSourceConfig;
use Prado\Data\TDbConnection;
use Prado\Data\TDbDriver;
use Prado\Data\TDbDriverCapabilities;
use Prado\Data\TDbPropertiesTrait;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\TPropertyValue;
use Prado\Util\IDbModule;
use Prado\Util\TLogger;

/**
 * TDbCronManager class.
 *
 * TDbCronManager does everything that TCronModule does but stores the tasks and
 * persistent data in its own database table.
 *
 * The TDbCronManager allows for adding, updating, and removing tasks from the
 * application and shell.  It can log executing tasks to the table as well.
 *
 * There are log maintenance methods and {@see \Prado\Util\Cron\TDbCronCleanLogTask} for cleaning
 * the cron logs.
 *
 * Runtime Tasks can be added for execution onEndRequest.  Singleton tasks can
 * be added to TDbCronManager, and scheduled to execute during Runtime at
 * onEndRequest.  Then if it does not execute onEndRequest, then the next
 * shell cron will execute the task.  This could occur if the user presses stop
 * before the page completes.
 *
 * XML configuration style:
 * ```xml
 * <modules>
 *   <module id="db" class="Prado\Data\TDataSourceConfig">
 *     <database ConnectionString="mysql:host=localhost;dbname=mydb"
 *       Username="dbuser" Password="dbpass" />
 *   </module>
 *   <module id="cron" class="Prado\Util\Cron\TDbCronManager"
 *       ConnectionID="db" DefaultUserName="cron"
 *       EnableRequestCron="false" LogCronTasks="true">
 *     <job Name="dbcacheclean" Schedule="0 0 * * * *" Task="dbcache->flushCacheExpired(true)" />
 *   </module>
 * </modules>
 * ```
 * where {@see setConnectionID ConnectionID} refers to the ID of a
 * {@see \Prado\Data\TDataSourceConfig} module and tasks are specified as nested
 * `<job>` elements identical to those of {@see \Prado\Util\Cron\TCronModule}.
 *
 * PHP configuration style:
 * ```php
 * return [
 *     'modules' => [
 *         'db' => [
 *             'class' => 'Prado\Data\TDataSourceConfig',
 *             'database' => [
 *                 'ConnectionString' => 'mysql:host=localhost;dbname=mydb',
 *                 'Username' => 'dbuser',
 *                 'Password' => 'dbpass',
 *             ],
 *         ],
 *         'cron' => [
 *             'class' => 'Prado\Util\Cron\TDbCronManager',
 *             'properties' => [
 *                 'ConnectionID' => 'db',
 *                 'DefaultUserName' => 'cron',
 *                 'EnableRequestCron' => 'false',
 *                 'LogCronTasks' => 'true',
 *             ],
 *             'jobs' => [
 *                 [
 *                     'Name' => 'dbcacheclean',
 *                     'Schedule' => '0 0 * * * *',
 *                     'Task' => 'dbcache->flushCacheExpired(true)',
 *                 ],
 *             ],
 *         ],
 *     ],
 * ];
 * ```
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.3.3
 * @method bool dyClearCronLog(bool $return, int $seconds)
 * @method bool dyGetCronLog(bool $return, string $name, int $pageSize, int $offset, string $sortingDesc)
 * @method bool dyGetCronLogCount(bool $return, string $name)
 * @method bool dyRemoveCronLogItem(bool $return, int $taskUID)
 * @method bool dyAddTask(bool $return,\Prado\Util\Cron\TCronTask $task, bool $runtime)
 * @method bool dyUpdateTask(bool $return, \Prado\Util\Cron\TCronTask $task, array $extraData)
 * @method bool dyRemoveTask(bool $return, \Prado\Util\Cron\TCronTask|string $untask, array $extraData)
 */
class TDbCronManager extends TCronModule implements IDbModule
{
	use TDbPropertiesTrait {
		setConnectionID as setTraitConnectionID;
	}

	/** Name Regular Expression, no spaces, single or double quotes, less than or greater than, no percent, and cannot start with star */
	public const NAME_VALIDATOR_REGEX = '/^[^\s`\'\"\\*<>%][^\s`\'\"<>%]*$/i';

	public const PERM_CRON_LOG_READ = 'cron_log_read';

	public const PERM_CRON_LOG_DELETE = 'cron_log_delete';

	public const PERM_CRON_ADD_TASK = 'cron_add_task';

	public const PERM_CRON_UPDATE_TASK = 'cron_update_task';

	public const PERM_CRON_REMOVE_TASK = 'cron_remove_task';

	/** @var string name of the db table for cron tasks, default 'crontabs' */
	private $_tableName = 'crontabs';

	/** @var bool auto create the db table for cron, default true */
	private $_autoCreate = true;

	/** @var bool has the table been verified to be in the DB */
	private $_tableEnsured = false;

	/** @var bool log the cron tasks, in the table, as they run, default true  */
	private $_logCronTasks = true;

	/** @var null|array[]|TCronTask[] the tasks created from the (parent) application configuration */
	private $_configTasks;

	/** @var bool are the tasks Initialized */
	private $_tasksInitialized = false;

	/** @var array[]|TCronTask[] the tasks manually added to the database */
	private $_tasks = [];

	/** @var array[] the row data from the database */
	private $_taskRows;

	/** @var ?TCronTask[] */
	private $_runtimeTasks;

	/**
	 * constructs the instances, sets the _shellClass.
	 */
	public function __construct()
	{
		$this->_shellClass = \Prado\Util\Cron\TShellDbCronAction::class;
		parent::__construct();
	}

	/**
	 * Initializes the module. Keeps track of the configured tasks different than db tasks.
	 * @param array|\Prado\Xml\TXmlElement $config
	 */
	public function init($config)
	{
		parent::init($config);

		$this->_configTasks = parent::getRawTasks();
	}

	/**
	 * the global event handling requests for cron task info
	 * @param TDbCronManager $cron
	 * @param null $param
	 */
	public function fxGetCronTaskInfos($cron, $param)
	{
		return new TCronTaskInfo('cronclean', \Prado\Util\Cron\TDbCronCleanLogTask::class, $this->getId(), Prado::localize('DbCron Clean Log Task'), Prado::localize('Clears the database of cron log items before the specified time period.'));
	}

	/**
	 * @param \Prado\Security\Permissions\TPermissionsManager $manager
	 * @return \Prado\Security\Permissions\TPermissionEvent[]
	 */
	public function getPermissions($manager)
	{
		$userIsOwnerAllowedRule = new TUserOwnerRule();
		return array_merge([
			new TPermissionEvent(static::PERM_CRON_LOG_READ, 'Cron read Db log.', ['dyGetCronLog', 'dyGetCronLogCount']),
			new TPermissionEvent(static::PERM_CRON_LOG_DELETE, 'Cron delete Db log.', ['dyClearCronLog', 'dyRemoveCronLogItem']),
			new TPermissionEvent(static::PERM_CRON_ADD_TASK, 'Cron add Db Task.', ['dyAddTask']),
			new TPermissionEvent(static::PERM_CRON_UPDATE_TASK, 'Cron update Db task.', ['dyUpdateTask'], $userIsOwnerAllowedRule),
			new TPermissionEvent(static::PERM_CRON_REMOVE_TASK, 'Cron remove Db task.', ['dyRemoveTask'], $userIsOwnerAllowedRule),
		], parent::getPermissions($manager));
	}

	/**
	 * This checks for "name".  The name cannot by '*' or have spaces, `, ', ", <, or >t characters.
	 * @param array $properties the task as an array of properties
	 * @throws TConfigurationException when the name is invalid.
	 */
	public function validateTask($properties)
	{
		$name = $properties[parent::NAME_KEY] ?? '';
		if (!preg_match(static::NAME_VALIDATOR_REGEX, $name)) {
			throw new TConfigurationException('dbcron_invalid_name', $name);
		}
		parent::validateTask($properties);
	}

	/**
	 * Sets the lastExecTime and processCount for a task from the DB.
	 * Also resets the lastExecTime when not in the DB
	 * @param string $name name of the task to get Persistent Data from
	 * @param object $task
	 * @return bool is the persistent data set or not
	 */
	protected function setPersistentData($name, $task)
	{
		if (isset($this->_taskRows[$name])) {
			$task->setLastExecTime($this->_taskRows[$name]['lastexectime']);
			$task->setProcessCount((int) $this->_taskRows[$name]['processcount']);
			if ($this->serializeTask($task) !== $this->_taskRows[$name]['options']) {
				$this->updateTaskInternal($task);
				return false;
			}
			return true;
		} else {
			$this->addTaskInternal($task);
		}
		return false;
	}

	/**
	 * reads in all the tasks from the db, instances them if they are active db tasks.
	 * otherwise the rows are kept for persistent data.
	 * @param bool $initConfigTasks initialize the configuration
	 * @return \Prado\Util\Cron\TCronTask[]
	 */
	protected function ensureTasks($initConfigTasks = true)
	{
		if ($this->_tasksInitialized !== true) {
			$this->ensureTable();
			$this->_taskRows = $this->_tasks = [];
			$cmd = $this->getDbConnection()->createCommand(
				"SELECT * FROM {$this->_tableName} WHERE active IS NOT NULL ORDER BY tabuid"
			);
			$results = $cmd->query();

			Prado::log('Reading DB Cron Configuration', TLogger::NOTICE, TDbCronManager::class);
			foreach ($results->readAll() as $data) {
				if ($data['active'] && ($task = $this->unserializeTask($data['options'], $data['name'])) !== null) {
					$this->_tasks[$data['name']] = $task;
				}
				$this->_taskRows[$data['name']] = $data;
			}
			$this->_tasksInitialized = true;
		}
		if ($initConfigTasks) {
			$this->_configTasks = parent::ensureTasks();
		}
		return array_merge($this->_tasks, $this->_configTasks ?? []);
	}

	/**
	 * Unserializes a task from the `options` column.  A row that holds no task, such as one
	 * of a task class that no longer exists, is a WARNING log entry and null, so the other
	 * tasks still load and run.
	 * @param ?string $options the `options` column value
	 * @param ?string $name the task name, for the log entry
	 * @return ?TCronTask the task, or null when the row holds no task
	 * @since 4.3.3
	 */
	protected function unserializeTask(?string $options, ?string $name = null): ?TCronTask
	{
		$task = @unserialize((string) $this->decodeTaskOptions($options));
		if (!($task instanceof TCronTask)) {
			Prado::log('Cron task (' . $name . ') row holds no task and is skipped', TLogger::WARNING, TDbCronManager::class);
			return null;
		}
		return $task;
	}

	/**
	 * Serializes a task for the `options` column.  A serialized object holds NUL bytes, and PostgreSQL
	 * `TEXT` ends a value at its first NUL byte, so the value is base64 encoded on PostgreSQL
	 * ({@see getEncodesTaskOptions}).
	 * @param mixed $task the task
	 * @return string the column value
	 * @since 4.3.3
	 */
	protected function serializeTask(mixed $task): string
	{
		$serial = serialize($task);
		return $this->getEncodesTaskOptions() ? base64_encode($serial) : $serial;
	}

	/**
	 * Returns the serialized task of an `options` column value, decoding it on PostgreSQL ({@see serializeTask}).
	 * @param ?string $options the column value
	 * @return ?string the serialized task, or the value itself when it is not base64
	 * @since 4.3.3
	 */
	protected function decodeTaskOptions(?string $options): ?string
	{
		if ($options === null || !$this->getEncodesTaskOptions()) {
			return $options;
		}
		$decoded = base64_decode($options, true);
		return $decoded === false ? $options : $decoded;
	}

	/**
	 * @return bool whether the `options` column holds base64 encoded tasks: true on PostgreSQL
	 * @since 4.3.3
	 */
	protected function getEncodesTaskOptions(): bool
	{
		return TDbDriverCapabilities::normalizeDriver($this->getDbConnection()->getDriverName()) === TDbDriver::DRIVER_PGSQL;
	}

	/**
	 * @throws TConfigurationException when the configuration task names interfere with the db tasks names.
	 * @return \Prado\Util\Cron\TCronTask[] combines the active configuration and db cron tasks
	 */
	public function getTasks()
	{
		$this->ensureTasks();
		if ($colliding = array_intersect_key($this->_tasks, $this->_configTasks)) {
			throw new TConfigurationException('dbcron_conflicting_task_names', implode(', ', array_keys($colliding)));
		}
		return array_merge($this->_tasks, $this->_configTasks);
	}

	/**
	 * checks for the table, and if not there and autoCreate, then creates the table else throw error.
	 * @throws TConfigurationException if the table does not exist and cannot autoCreate
	 */
	protected function ensureTable()
	{
		if ($this->_tableEnsured) {
			return;
		}
		$db = $this->getDbConnection();
		$sql = 'SELECT * FROM ' . $this->_tableName . ' WHERE 0=1';
		try {
			$db->createCommand($sql)->query()->close();
		} catch (Exception $e) {
			// DB table not exists
			if ($this->_autoCreate) {
				$this->createDbTable();
			} else {
				throw new TConfigurationException('dbcron_table_nonexistent', $this->_tableName);
			}
		}
		$this->_tableEnsured = true;
	}


	/**
	 * Creates the cron table and its indexes, one statement per command.  The column types follow the driver:
	 *
	 * | Driver | `tabuid` | `options` | `active` |
	 * |---|---|---|---|
	 * | MySQL | `INTEGER PRIMARY KEY AUTO_INCREMENT` | `MEDIUMTEXT` | `BOOLEAN` |
	 * | SQLite | `INTEGER PRIMARY KEY AUTOINCREMENT` | `MEDIUMTEXT` | `BOOLEAN` |
	 * | PostgreSQL | `SERIAL PRIMARY KEY` | `TEXT` | `SMALLINT` |
	 * | Others | `INTEGER PRIMARY KEY` | `MEDIUMTEXT` | `BOOLEAN` |
	 *
	 * PostgreSQL has no `MEDIUMTEXT`, and its `BOOLEAN` does not compare with the integers the queries use.
	 */
	protected function createDbTable()
	{
		$db = $this->getDbConnection();
		$driver = TDbDriverCapabilities::normalizeDriver($db->getDriverName());
		$table = $this->_tableName;
		$idColumn = 'INTEGER PRIMARY KEY';
		$textType = 'MEDIUMTEXT';
		$activeType = 'BOOLEAN';
		if ($driver === TDbDriver::DRIVER_MYSQL) {
			$idColumn .= ' AUTO_INCREMENT';
		} elseif ($driver === TDbDriver::DRIVER_SQLITE) {
			$idColumn .= ' AUTOINCREMENT';
		} elseif ($driver === TDbDriver::DRIVER_PGSQL) {
			$idColumn = 'SERIAL PRIMARY KEY';
			$textType = 'TEXT';
			$activeType = 'SMALLINT';
		}

		$db->createCommand('CREATE TABLE IF NOT EXISTS ' . $table . ' (
			tabuid ' . $idColumn . ',
			name VARCHAR (127) NOT NULL,
			schedule VARCHAR (127) NOT NULL,
			task VARCHAR (256) NOT NULL,
			moduleid VARCHAR (127) NULL,
			username VARCHAR (127) NULL,
			options ' . $textType . ' NULL,
			processcount INT NOT NULL DEFAULT 0,
			lastexectime VARCHAR (20) NULL DEFAULT NULL,
			active ' . $activeType . ' NULL
			)')->execute();
		foreach (['tname' => 'name', 'tclass' => 'task', 'tactive' => 'active'] as $suffix => $column) {
			$db->createCommand('CREATE INDEX ' . $this->getIndexName($suffix) . ' ON ' . $table . ' (' . $column . ')')->execute();
		}
	}

	/**
	 * Names an index of the cron table after the table.  SQLite and PostgreSQL scope index
	 * names to the schema, so two cron tables in one database need distinct index names.
	 * @param string $suffix the index suffix, such as `tname`.
	 * @return string the table name with each run of non-word characters as `_`, `_`, and the suffix.
	 * @since 4.3.3
	 */
	protected function getIndexName(string $suffix): string
	{
		return preg_replace('/\W+/', '_', $this->_tableName) . '_' . $suffix;
	}

	/**
	 * logCronTask adds a task log to the table.
	 * @param TCronTask $task
	 * @param string $username
	 */
	protected function logCronTask($task, $username)
	{
		parent::logCronTask($task, $username);

		$app = $this->getApplication();

		$logid = null;
		if ($this->getLogCronTasks()) {
			$this->ensureTable();

			$cmd = $this->getDbConnection()->createCommand(
				"INSERT INTO {$this->_tableName} " .
					"(name, schedule, task, moduleid, username, options, processcount, lastexectime, active)" .
					" VALUES (:name, :schedule, :task, :mid, :username, :options, :count, :time, NULL)"
			);
			$connection = $cmd->getConnection();
			$cmd->bindValue(":name", $task->getName(), $connection::PARAM_STR);
			$cmd->bindValue(":task", $task->getTask(), $connection::PARAM_STR);
			$cmd->bindValue(":schedule", $task->getSchedule(), $connection::PARAM_STR);
			$cmd->bindValue(":mid", $task->getModuleId(), $connection::PARAM_STR);
			$cmd->bindValue(":username", $username, $connection::PARAM_STR);
			$cmd->bindValue(":options", $this->serializeTask($task), $connection::PARAM_STR);
			$cmd->bindValue(":count", $task->getProcessCount(), $connection::PARAM_INT);
			$cmd->bindValue(":time", (int) microtime(true), $connection::PARAM_STR);
			$cmd->execute();
			$logid = $this->getDbConnection()->getLastInsertID();
		}
		return $logid;
	}

	/**
	 * This updates the LastExecTime and ProcessCount in the database
	 * @param TCronTask $task
	 */
	protected function updateTaskInfo($task)
	{
		$task->setLastExecTime($time = (int) microtime(true));
		$task->setProcessCount($count = ($task->getProcessCount() + 1));

		$cmd = $this->getDbConnection()->createCommand(
			"UPDATE {$this->_tableName} SET processcount=:count, lastexectime=:time, options=:task WHERE name=:name AND active IS NOT NULL"
		);
		$cmd->bindValue(":count", $count, $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":time", $time, $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":task", $this->serializeTask($task), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":name", $task->getName(), $cmd->getConnection()::PARAM_STR);
		$cmd->execute();
	}

	/**
	 * this removes any stale database rows from changing configTasks
	 */
	protected function filterStaleTasks()
	{
		$this->ensureTasks();
		$configTasks = $this->_taskRows;

		//remove non-configuration tasks
		foreach ($this->_taskRows as $name => $data) {
			if ($data['active']) {
				unset($configTasks[$name]);
			}
		}

		//remove configuration tasks
		foreach ($this->_configTasks as $name => $data) {
			unset($configTasks[$name]);
		}

		//remaining are stale
		if (count($configTasks)) {
			foreach ($configTasks as $name => $task) {
				$this->removeTaskInternal($name);
			}
		}
	}

	/**
	 * This executes the Run Time Tasks, this method is automatically added
	 * to TApplication::onEndRequest when there are RuntimeTasks via {@see addRuntimeTask}.
	 * @param null|\Prado\TApplication $sender
	 * @param null|mixed $param
	 * @return int number of tasks run
	 */
	public function executeRuntimeTasks($sender = null, $param = null)
	{
		$runtimeTasks = $this->getRuntimeTasks();
		if (!$runtimeTasks) {
			return;
		}
		$numtasks = count($runtimeTasks);
		$cronlogger = $this->asa(TShellCronLogBehavior::class);
		if ($cronlogger) {
			$enabled = $cronlogger->getEnabled();
			$cronlogger->setEnabled(false);
		}
		foreach ($runtimeTasks as $key => $task) {
			$this->runTask($task);
		}
		if ($cronlogger) {
			$cronlogger->setEnabled($enabled);
		}
		return $numtasks;
	}

	/**
	 * Adds a task to being run time.  If this is the first runtime task this
	 * method adds {@see executeRuntimeTasks} to TApplication::onEndRequest.
	 * @param TCronTask $task
	 */
	public function addRuntimeTask($task)
	{
		if ($this->_runtimeTasks === null) {
			Prado::getApplication()->attachEventHandler('onEndRequest', [$this, 'executeRuntimeTasks']);
			$this->_runtimeTasks = [];
		}
		$this->_runtimeTasks[$task->getName()] = $task;
	}

	/**
	 * Gets the runtime tasks.
	 * @return null|\Prado\Util\Cron\TCronTask[] the tasks to run on {@see executeRuntimeTasks}
	 */
	public function getRuntimeTasks()
	{
		return $this->_runtimeTasks;
	}

	/**
	 * Removes a task from being run time.  If there are no runtime tasks left
	 * then it removes {@see executeRuntimeTasks} from TApplication::onEndRequest.
	 * @param TCronTask $untask
	 */
	public function removeRuntimeTask($untask)
	{
		if ($this->_runtimeTasks === null) {
			return;
		}
		$name = is_string($untask) ? $untask : $untask->getName();
		unset($this->_runtimeTasks[$name]);
		if (!$this->_runtimeTasks) {
			$this->_runtimeTasks = null;
			Prado::getApplication()->detachEventHandler('onEndRequest', [$this, 'executeRuntimeTasks']);
		}
	}

	/**
	 * Clears all tasks from being run time, and removes the handler from onEndRequest.
	 */
	public function clearRuntimeTasks()
	{
		if ($this->_runtimeTasks === null) {
			return;
		}
		$this->_runtimeTasks = null;
		Prado::getApplication()->detachEventHandler('onEndRequest', [$this, 'executeRuntimeTasks']);
	}

	/**
	 *
	 * @param string $taskName
	 * @param bool $checkExisting
	 * @param bool $asObject returns the database row if false.
	 * @return null|array|TCronTask the task object, database row, or null when absent.
	 */
	public function getTask($taskName, $checkExisting = true, $asObject = true)
	{
		$this->ensureTable();

		if ($checkExisting) {
			$this->ensureTasks();
			if ($asObject) {
				if (isset($this->_tasks[$taskName])) {
					return $this->_tasks[$taskName];
				}
				if (isset($this->_configTasks[$taskName])) {
					return $this->_configTasks[$taskName];
				}
			} else {
				if (isset($this->_taskRows[$taskName])) {
					return $this->_taskRows[$taskName];
				}
			}
		}


		$cmd = $this->getDbConnection()->createCommand(
			"SELECT * FROM {$this->_tableName} WHERE name=:name AND active IS NOT NULL LIMIT 1"
		);
		$cmd->bindValue(":name", $taskName, $cmd->getConnection()::PARAM_STR);

		$result = $cmd->queryRow();

		if (!$result) {
			return null;
		}

		if ($asObject) {
			return $this->unserializeTask($result['options'], $taskName);
		}

		return $result;
	}

	/**
	 * Adds a task to the database.  Validates the name and cannot add a task with an existing name.
	 * This updates the table row data as well.
	 * @param TCronTask $task
	 * @param bool $runtime should the task be added to the Run Time Task after being added
	 * @return bool was the task added
	 */
	public function addTask($task, $runtime = false)
	{
		if ($this->dyAddTask(false, $task, $runtime) === true) {
			return false;
		}
		return $this->addTaskInternal($task, $runtime);
	}

	/**
	 * Adds a task to the database.  Validates the name and cannot add a task with an existing name.
	 * This updates the table row data as well.
	 * @param \Prado\Util\Cron\TCronTask $task
	 * @param bool $runtime should the task be added to the Run Time Task after being added
	 * @return bool was the task added
	 */
	protected function addTaskInternal($task, $runtime = false)
	{
		$this->ensureTable();
		$this->ensureTasks(false);
		$name = $task->getName();
		if (!preg_match(static::NAME_VALIDATOR_REGEX, $name)) {
			return false;
		}
		if (isset($this->_tasks[$name])) {
			return false;
		}
		try {
			$task->getScheduler();
		} catch (TInvalidDataValueException $e) {
			return false;
		}
		$task->resetTaskLastExecTime();

		$cmd = $this->getDbConnection()->createCommand(
			"INSERT INTO {$this->_tableName} " .
				"(name, schedule, task, moduleid, username, options, lastexectime, processcount, active)" .
				" VALUES (:name, :schedule, :task, :mid, :username, :options, :time, :count, :active)"
		);
		$cmd->bindValue(":name", $name, $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":schedule", $schedule = $task->getSchedule(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":task", $taskExec = $task->getTask(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":mid", $mid = $task->getModuleId(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":username", $username = $task->getUserName(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":options", $serial = $this->serializeTask($task), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":time", $time = $task->getLastExecTime(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":count", $count = $task->getProcessCount(), $cmd->getConnection()::PARAM_INT);
		$cmd->bindValue(":active", $active = (isset($this->_configTasks[$name]) ? '0' : '1'), $cmd->getConnection()::PARAM_INT);
		$cmd->execute();

		if ($this->_tasks !== null && !isset($this->_configTasks[$name])) {
			$this->_tasks[$name] = $task;
			$this->_taskRows[$name] = [];
			$this->_taskRows[$name]['name'] = $name;
			$this->_taskRows[$name]['schedule'] = $schedule;
			$this->_taskRows[$name]['task'] = $taskExec;
			$this->_taskRows[$name]['moduleid'] = $mid;
			$this->_taskRows[$name]['username'] = $username;
			$this->_taskRows[$name]['options'] = $serial;
			$this->_taskRows[$name]['processcount'] = $count;
			$this->_taskRows[$name]['lastexectime'] = $time;
			$this->_taskRows[$name]['active'] = $active;
		}
		if ($runtime) {
			$this->addRuntimeTask($task);
		}
		return true;
	}

	/**
	 * Updates a task from its unique name.  If the Task is not in the DB it returns false
	 * @param TCronTask $task
	 * @return bool was the task updated
	 */
	public function updateTask($task)
	{
		if ($this->dyUpdateTask(false, $task, ['extra' => ['username' => $task->getUserName()]]) === true) {
			return false;
		}
		return $this->updateTaskInternal($task);
	}

	/**
	 * Updates a task from its unique name.  If the Task is not in the DB it returns false
	 * @param \Prado\Util\Cron\TCronTask $task
	 * @return bool was the task updated
	 */
	protected function updateTaskInternal($task)
	{
		$this->ensureTable();
		$this->ensureTasks(false);
		$name = $task->getName();
		if (!$this->taskExists($name)) {
			return false;
		}
		try {
			$task->getScheduler();
		} catch (TInvalidDataValueException $e) {
			return false;
		}
		$schedule = $task->getSchedule();
		if ($schedule != $this->_taskRows[$name]['schedule']) {
			$task->resetTaskLastExecTime();
		}

		$cmd = $this->getDbConnection()->createCommand(
			"UPDATE {$this->_tableName} SET schedule=:schedule, task=:task, moduleid=:mid, username=:username, options=:options, processcount=:count, lastexectime=:time WHERE name=:name AND active IS NOT NULL"
		);
		$cmd->bindValue(":schedule", $schedule, $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":task", $taskExec = $task->getTask(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":mid", $mid = $task->getModuleId(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":username", $username = $task->getUserName(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":options", $serial = $this->serializeTask($task), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":count", $count = $task->getProcessCount(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":time", $time = $task->getLastExecTime(), $cmd->getConnection()::PARAM_STR);
		$cmd->bindValue(":name", $name, $cmd->getConnection()::PARAM_STR);
		$cmd->execute();

		if ($this->_tasks !== null) {
			$this->_taskRows[$name]['schedule'] = $schedule;
			$this->_taskRows[$name]['task'] = $taskExec;
			$this->_taskRows[$name]['moduleid'] = $mid;
			$this->_taskRows[$name]['username'] = $username;
			$this->_taskRows[$name]['options'] = $serial;
			$this->_taskRows[$name]['processcount'] = $count;
			$this->_taskRows[$name]['lastexectime'] = $time;
		}
		return true;
	}

	/**
	 * Removes a task from the database table.
	 * This also removes the task from the current tasks, the taskRow, and runtime Tasks.
	 *
	 * This cannot remove tasks that are current configuration tasks.  Only tasks
	 * that exist can be removed.
	 * @param string|TCronTask $untask the task to remove from the DB
	 * @return bool was the task removed
	 */
	public function removeTask($untask)
	{
		$task = null;
		if (is_string($untask)) {
			$task = $this->getTask($untask);
			if (!$task) {
				return false;
			}
		}
		if ($this->dyRemoveTask(false, $untask, ['extra' => ['username' => ($task ?? $untask)->getUserName()]]) === true) {
			return false;
		}
		return $this->removeTaskInternal($untask);
	}

	/**
	 * Removes a task from the database table.
	 * This also removes the task from the current tasks, the taskRow, and runtime Tasks.
	 *
	 * This cannot remove tasks that are current configuration tasks.  Only tasks
	 * that exist can be removed.
	 * @param \Prado\Util\Cron\TCronTask|string $untask the task to remove from the DB
	 * @return bool was the task removed
	 */
	protected function removeTaskInternal($untask)
	{
		$this->ensureTable();
		$this->ensureTasks(false);
		$name = is_subclass_of($untask, \Prado\Util\Cron\TCronTask::class) ? $untask->getName() : $untask;
		if (isset($this->_configTasks[$name])) {
			return false;
		}
		if (!$this->taskExists($name)) {
			return false;
		}

		$cmd = $this->getDbConnection()->createCommand(
			"DELETE FROM {$this->_tableName} WHERE name=:name AND active IS NOT NULL"
		);
		$cmd->bindValue(":name", $name, $cmd->getConnection()::PARAM_STR);
		$cmd->execute();

		// Remove task to list of tasks
		unset($this->_tasks[$name]);
		unset($this->_taskRows[$name]);
		$this->removeRuntimeTask($name);
		return true;
	}

	/**
	 * taskExists checks for a task or task name in the database
	 * @param string $name task to check in the database
	 * @throws \Prado\Exceptions\TDbException if the Fields and table is not correct
	 * @return bool whether the task name exists in the database table
	 */
	public function taskExists($name)
	{
		$this->ensureTable();

		$db = $this->getDbConnection();
		$cmd = $db->createCommand(
			"SELECT COUNT(*) AS count FROM {$this->_tableName} WHERE name=:name AND active IS NOT NULL"
		);
		$cmd->bindParameter(":name", $name, $cmd->getConnection()::PARAM_STR);
		return $cmd->queryScalar() > 0;
	}

	/**
	 * deletes the cron log items before time minus $seconds.
	 * @param int $seconds the number of seconds before Now
	 */
	public function clearCronLog($seconds)
	{
		if ($this->dyClearCronLog(false, $seconds) === true) {
			return false;
		}
		$this->ensureTable();

		$seconds = (int) $seconds;
		$cmd = $this->getDbConnection()->createCommand(
			"SELECT COUNT(*) FROM {$this->_tableName} WHERE active IS NULL AND lastexectime <= :time"
		);
		$time = time() - $seconds;
		$cmd->bindParameter(":time", $time, $cmd->getConnection()::PARAM_STR);
		$count = $cmd->queryScalar();
		$cmd = $this->getDbConnection()->createCommand(
			"DELETE FROM {$this->_tableName} WHERE active IS NULL AND lastexectime <= :time"
		);
		$cmd->bindParameter(":time", $time, $cmd->getConnection()::PARAM_STR);
		$cmd->execute();

		return $count;
	}

	/**
	 * Deletes one cron log item from the database
	 * @param int $taskUID
	 */
	public function removeCronLogItem($taskUID)
	{
		if ($this->dyRemoveCronLogItem(false, $taskUID) === true) {
			return false;
		}
		$this->ensureTable();
		$taskUID = (int) $taskUID;

		$cmd = $this->getDbConnection()->createCommand(
			"DELETE FROM {$this->_tableName} WHERE active IS NULL AND tabuid = :uid"
		);
		$cmd->bindParameter(":uid", $taskUID, $cmd->getConnection()::PARAM_INT);
		$cmd->execute();
	}

	/**
	 * @param null|string $name name of the logs to look for, or null for all
	 * @return false|int the number of log items of all or of $name
	 */
	public function getCronLogCount($name = null)
	{
		if ($this->dyGetCronLogCount(false, $name) === true) {
			return false;
		}
		$this->ensureTable();

		$db = $this->getDbConnection();
		$where = '';
		if (is_string($name)) {
			$where = 'name=:name AND ';
		}
		$cmd = $db->createCommand(
			"SELECT COUNT(*) AS count FROM {$this->_tableName} WHERE {$where}active IS NULL"
		);
		if (is_string($name)) {
			$cmd->bindParameter(":name", $name, $cmd->getConnection()::PARAM_STR);
		}
		return (int) $cmd->queryScalar();
	}

	/**
	 * Gets the cron log table of specific named or all tasks.
	 * @param null|string $name name of the tasks to get from the log, or null for all
	 * @param int $pageSize
	 * @param int $offset
	 * @param null|bool $sortingDesc sort by descending execution time.
	 */
	public function getCronLog($name, $pageSize, $offset, $sortingDesc = null)
	{
		if ($this->dyGetCronLog(false, $name, $pageSize, $offset, $sortingDesc) === true) {
			return false;
		}
		$this->ensureTable();

		$db = $this->getDbConnection();

		$limit = $orderby = $where = '';
		if (is_string($name)) {
			$where = 'name=:name AND ';
		}
		$pageSize = (int) $pageSize;
		$offset = (int) $offset;
		if ($pageSize !== 0) {
			$limit = " LIMIT {$pageSize}" . ($offset !== 0 ? " OFFSET {$offset}" : '');
			$sortingDesc ??= true;
		}
		if ($sortingDesc !== null) {
			$sortingDesc = TPropertyValue::ensureBoolean($sortingDesc) ? 'DESC' : 'ASC';
			$orderby = " ORDER BY lastExecTime $sortingDesc, tabuid $sortingDesc, processCount $sortingDesc";
		}
		$cmd = $db->createCommand(
			"SELECT * FROM {$this->_tableName} WHERE {$where}active IS NULL{$orderby}{$limit}"
		);
		if (is_string($name)) {
			$cmd->bindParameter(":name", $name, $cmd->getConnection()::PARAM_STR);
		}
		$rows = $cmd->query()->readAll();
		if ($this->getEncodesTaskOptions()) {
			foreach ($rows as &$row) {
				$row['options'] = $this->decodeTaskOptions($row['options']);
			}
		}
		return $rows;
	}

	/**
	 * Sets the ID of a TDataSourceConfig module.
	 * The datasource module will be used to establish the DB connection for this cron module.
	 * @param string $value ID of the {@see \Prado\Data\TDataSourceConfig} module
	 * @throws TInvalidOperationException when trying to set this property but the module is already initialized.
	 */
	public function setConnectionID($value)
	{
		$this->assertUninitialized('ConnectionID');
		$this->setTraitConnectionID($value);
	}

	/**
	 * @return string the error message key when createDbConnection could not find the ConnectionID.
	 * @since 4.3.3
	 */
	protected function getConnectionInvalidExceptionKey(): string
	{
		return 'dbcron_connectionid_invalid';
	}

	/**
	 * @return string the SQLite database filename within the PRADO runtime path.
	 * @since 4.3.3
	 */
	protected function getSqliteDatabaseName(): string
	{
		return 'cron.jobs';
	}

	/**
	 * @return bool should tasks that run be logged, default true
	 */
	public function getLogCronTasks()
	{
		return $this->_logCronTasks;
	}

	/**
	 * @param bool $log should tasks that run be logged
	 */
	public function setLogCronTasks($log)
	{
		$this->_logCronTasks = TPropertyValue::ensureBoolean($log);
	}

	/**
	 * @return string table in the database for cron tasks and logs. Defaults to 'crontabs'
	 */
	public function getTableName()
	{
		return $this->_tableName;
	}

	/**
	 * @param string $table table in the database for cron tasks and logs, an SQL identifier
	 * @throws TInvalidOperationException when trying to set this property but the module is already initialized.
	 * @throws \Prado\Exceptions\TInvalidDataValueException if the name is not an SQL identifier
	 */
	public function setTableName($table)
	{
		$this->assertUninitialized('TableName');
		$this->_tableName = $this->ensureSqlIdentifier(TPropertyValue::ensureString($table), 'TableName');
	}

	/**
	 * @return bool whether the cron DB table should be automatically created if not exists. Defaults to true.
	 * @see setTableName
	 */
	public function getAutoCreateCronTable()
	{
		return $this->_autoCreate;
	}

	/**
	 * @param bool $value whether the cron DB table should be automatically created if not exists.
	 * @throws TInvalidOperationException when trying to set this property but the module is already initialized.
	 * @see setTableName
	 */
	public function setAutoCreateCronTable($value)
	{
		$this->assertUninitialized('AutoCreateCronTable');
		$this->_autoCreate = TPropertyValue::ensureBoolean($value);
	}
}
