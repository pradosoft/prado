<?php

/**
 * ISocketLoopServer interface file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Socket;

use Prado\IO\Async\IEventLoop;

/**
 * ISocketLoopServer interface.
 *
 * A {@see TSocketServer} that accepts, reads, caps, and times out its own connections on an
 * {@see IEventLoop}.  {@see TSocketServerModule} hosts such a server on the loop it runs:
 * {@see TSocketServerModule::serveLoop()} hands it the connection limits and the loop, and
 * registers no accept, read, or idle callback of its own.  The module keeps the signal pump,
 * the stop check, the close handling, and the cleanup.
 *
 * The server does all of its work through the loop's callbacks, so it runs the same on
 * {@see TSocketReactor} and {@see \Prado\IO\Async\TRevoltEventLoop}:
 *  - {@see IEventLoop::onReadable()} for the listener and each connection;
 *  - {@see IEventLoop::onWritable()} for queued output, cancelled once the queue is empty;
 *  - {@see IEventLoop::delay()} and {@see IEventLoop::repeat()} for deadlines and periodic work.
 * The server does not tick the loop.  A callback that schedules itself again with
 * {@see IEventLoop::defer()} runs on every iteration without waiting, so periodic work uses
 * {@see IEventLoop::repeat()}.
 *
 * At {@see TSocketServerModule::getMaxConnections() MaxConnections} and
 * {@see TSocketServerModule::getIdleTimeout() IdleTimeout} the action is the server's, such as
 * answering a connection past the cap or pinging an idle one before it closes.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
interface ISocketLoopServer
{
	/**
	 * Receives the module's connection limits.  Called before {@see attachLoop()} and again when
	 * a limit changes while the server serves.
	 * @param int $maxConnections The maximum number of open connections; 0 is unlimited.
	 * @param float $idleTimeout The seconds a connection may send no data; 0 disables the timeout.
	 */
	public function setConnectionLimits(int $maxConnections, float $idleTimeout): void;

	/**
	 * Registers the listener, the connections, and the timers of the server on the loop.
	 * @param IEventLoop $loop The loop the module runs.
	 */
	public function attachLoop(IEventLoop $loop): void;

	/**
	 * Ends the connections and cancels everything the server registered on the loop.  Called once
	 * when the loop stops.
	 */
	public function detachLoop(): void;
}
