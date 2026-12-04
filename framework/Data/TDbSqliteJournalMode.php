<?php

/**
 * TDbSqliteJournalMode class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Data;

/**
 * TDbSqliteJournalMode class
 *
 * TDbSqliteJournalMode lists the SQLite journal modes of {@see TDbConnection::setSqliteJournalMode()}.
 * Each name is the `PRAGMA journal_mode` value in upper case.  The database file stores `Wal`
 * for every later connection.  The other modes last for the connection that sets them, and a new
 * connection to a database that is not in WAL starts in `Delete`.
 *
 * | Mode | Journal | Needs a writable directory |
 * |---|---|---|
 * | `Wal` | `-wal` and `-shm` files beside the database; readers and one writer run at once | yes, until both files exist |
 * | `Delete` | a `-journal` file, deleted at each commit; the SQLite default | yes |
 * | `Truncate` | a `-journal` file, truncated at each commit | yes, until the file exists |
 * | `Persist` | a `-journal` file, kept and invalidated at each commit | yes, until the file exists |
 * | `Memory` | memory; a crash during a write transaction can corrupt the database | no |
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TDbSqliteJournalMode extends \Prado\TEnumerable
{
	public const Wal = 'Wal';
	public const Delete = 'Delete';
	public const Truncate = 'Truncate';
	public const Persist = 'Persist';
	public const Memory = 'Memory';
}
