<?php

namespace Prado\Test\Unit\IO\Socket;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TSocketException;
use Prado\IO\Async\IEventLoop;
use Prado\IO\Async\TAsync;
use Prado\IO\Async\TRevoltEventLoop;
use Prado\IO\Socket\ISocketLoopServer;
use Prado\IO\Socket\TSocketReactor;
use Prado\IO\Socket\TSocketServer;
use Prado\IO\Socket\TSocketServerAction;
use Prado\IO\Socket\TSocketServerModule;
use Prado\IO\Socket\TSocketStream;
use Prado\IO\TUriScheme;
use Prado\Security\Permissions\TPermissionEvent;
use Prado\Test\Unit\PradoUnit;
use Prado\Util\Helpers\TProcessHelper;
use Prado\Util\TBehavior;
use Prado\Util\TSignalParameter;
use Prado\Util\TSignalsDispatcher;

/** A reactor that refuses to watch any stream for reading. */
class RefusingReadSocketReactor extends TSocketReactor
{
	public function onReadable(mixed $stream, callable $callback): string
	{
		throw new TSocketException(0, 'socketserver_select_failed', 'refused');
	}
}

/** Exposes the protected serve seams for direct testing. */
class TestableSocketServerModule extends TSocketServerModule
{
	public function publicCreateServer(): TSocketServer
	{
		return $this->createServer();
	}

	public function publicAcceptClient(TSocketServer $server, IEventLoop $loop): void
	{
		$this->acceptClient($server, $loop);
	}

	public function publicDispatchClient(TSocketStream $connection, IEventLoop $loop): void
	{
		$this->dispatchClient($connection, $loop);
	}
}

/** A subclass that tunes a default through its constant, exercising the static:: lookup. */
class TlsDefaultSocketServerModule extends TSocketServerModule
{
	public const DEFAULT_SCHEME = TUriScheme::TLS;
}

/** A behavior that denies the serve permission, exercising the dyServe gate. */
class DenyServeBehavior extends TBehavior
{
	public function dyServe($value, $callchain)
	{
		return true;   // the permission is denied
	}
}

/**
 * Runs serve()'s setup and teardown around an immediate stop, so the finally-block cleanup is
 * exercised in-process.  serveLoop() accepts one real connection, then stops the server.
 */
class StopWithinLoopSocketServerModule extends TSocketServerModule
{
	public bool $loopRan = false;
	public ?TSocketServer $loopServer = null;
	public ?TSocketStream $accepted = null;
	public ?TSocketStream $clientRef = null;

	protected function serveLoop(TSocketServer $server): void
	{
		$this->loopRan = true;
		$this->loopServer = $server;
		$this->clientRef = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$this->accepted = $server->accept(1.0);
		$this->stop();   // close the listening server and end the loop
	}
}

/** A server that serves its own connections on the module's loop and records the contract calls. */
class LoopOwningSocketServer extends TSocketServer implements ISocketLoopServer
{
	public array $calls = [];
	public array $limits = [];
	public ?IEventLoop $loop = null;
	public int $accepted = 0;
	public int $detached = 0;
	private ?string $acceptId = null;

	public function setConnectionLimits(int $maxConnections, float $idleTimeout): void
	{
		$this->calls[] = 'limits';
		$this->limits[] = [$maxConnections, $idleTimeout];
	}

	public function attachLoop(IEventLoop $loop): void
	{
		$this->calls[] = 'attach';
		$this->loop = $loop;
		$this->acceptId = $loop->onReadable($this, function (): void {
			if ($this->accept(0.0) !== null) {
				$this->accepted++;
			}
		});
	}

	public function detachLoop(): void
	{
		$this->calls[] = 'detach';
		$this->detached++;
		if ($this->acceptId !== null) {
			$this->loop?->cancel($this->acceptId);
			$this->acceptId = null;
		}
	}
}

/** Records configureServer() calls in the server's contract log. */
class ConfiguringSocketServerModule extends TSocketServerModule
{
	public array $configured = [];

	protected function configureServer(TSocketServer $server): void
	{
		$this->configured[] = $server;
		if ($server instanceof LoopOwningSocketServer) {
			$server->calls[] = 'configure';
		}
	}
}

/** Narrows the server type to a loop-owning server. */
class LoopServerOnlySocketServerModule extends TSocketServerModule
{
	public const SERVER_TYPE = LoopOwningSocketServer::class;
}

/** Narrows the server type, and binds a plain TSocketServer anyway. */
class WrongServerSocketServerModule extends TSocketServerModule
{
	public const SERVER_TYPE = LoopOwningSocketServer::class;
	public ?TSocketServer $bound = null;

	protected function createServer(): TSocketServer
	{
		return $this->bound = TSocketServer::bind('tcp://127.0.0.1:0');
	}
}

/** Fails while configuring the bound server. */
class FailingConfigureSocketServerModule extends TSocketServerModule
{
	public ?TSocketServer $configuredServer = null;

	protected function configureServer(TSocketServer $server): void
	{
		$this->configuredServer = $server;
		throw new \RuntimeException('configure failed');
	}
}

/** Narrows the loop type to TSocketReactor. */
class ReactorOnlySocketServerModule extends TSocketServerModule
{
	public const EVENT_LOOP_TYPE = TSocketReactor::class;
}

/** A module with no application, as in a script. */
class NoApplicationSocketServerModule extends TSocketServerModule
{
	public function getApplication()
	{
		return null;
	}
}

class TSocketServerModuleTest extends \PHPUnit\Framework\TestCase
{
	public function testSetSchemeRejectsDatagramSchemes()
	{
		$module = new TSocketServerModule();
		$module->setScheme('tcp');
		self::assertSame('tcp', $module->getScheme(), 'A stream scheme is accepted.');

		$this->expectException(TConfigurationException::class);
		$module->setScheme('udp');
	}

	public function testCreateServerRejectsDatagramEndpoint()
	{
		$module = new TestableSocketServerModule();
		$module->setEndpoint('udp://127.0.0.1:0');   // bypasses setScheme via an explicit endpoint
		$this->expectException(TConfigurationException::class);
		$module->publicCreateServer();
	}

	public function testCreateServerBindsAStreamEndpoint()
	{
		$module = new TestableSocketServerModule();
		$module->setEndpoint('tcp://127.0.0.1:0');
		$server = $module->publicCreateServer();
		self::assertInstanceOf(TSocketServer::class, $server);
		self::assertTrue($server->isListening());
		$server->close();
	}

	/**
	 * Binds a listener, connects a client, and accepts it through the module so the module watches
	 * the connection on the loop.
	 * @param TestableSocketServerModule $module The module under test.
	 * @param IEventLoop $loop The loop the module watches the connection on.
	 * @return array{0: TSocketServer, 1: TSocketStream, 2: TSocketStream} The server, the client, and the accepted connection.
	 */
	private function acceptOne(TestableSocketServerModule $module, IEventLoop $loop): array
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$accepted = null;
		$module->attachEventHandler('onClientConnect', function ($sender, $param) use (&$accepted) {
			$accepted = $param;
		});
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$deadline = microtime(true) + 2.0;
		while ($accepted === null && microtime(true) < $deadline) {
			$module->publicAcceptClient($server, $loop);
			if ($accepted === null) {
				usleep(10000);
			}
		}
		self::assertInstanceOf(TSocketStream::class, $accepted, 'The module accepts the connection.');
		return [$server, $client, $accepted];
	}

	public function testDispatchRaisesClientDataWhenReadable()
	{
		$loop = new TSocketReactor();
		$module = new TestableSocketServerModule();
		[$server, $client, $conn] = $this->acceptOne($module, $loop);
		$data = null;
		$disconnected = false;
		$module->attachEventHandler('onClientData', function ($sender, $param) use (&$data) {
			$data = $param;
		});
		$module->attachEventHandler('onClientDisconnect', function () use (&$disconnected) {
			$disconnected = true;
		});

		$client->write('hi');
		$loop->tick(1.0);   // the loop dispatches the readable connection through dispatchClient()
		self::assertSame($conn, $data, 'A readable connection with data raises onClientData.');
		self::assertFalse($disconnected, 'Data does not raise onClientDisconnect.');
		self::assertCount(2, $loop->getIdentifiers(), 'The connection stays watched for data and idleness after data.');

		$conn->close();
		$client->close();
		$server->close();
	}

	public function testDispatchDetectsHalfCloseThroughPeek()
	{
		$loop = new TSocketReactor();
		$module = new TestableSocketServerModule();
		[$server, $client, $conn] = $this->acceptOne($module, $loop);
		$dataRaised = false;
		$closed = null;
		$module->attachEventHandler('onClientData', function () use (&$dataRaised) {
			$dataRaised = true;
		});
		$module->attachEventHandler('onClientDisconnect', function ($sender, $param) use (&$closed) {
			$closed = $param;
		});

		$client->close();   // the connection is now readable at end of stream
		$module->publicDispatchClient($conn, $loop);

		self::assertSame($conn, $closed, 'A readable connection at end of stream raises onClientDisconnect.');
		self::assertFalse($dataRaised, 'A half-close does not raise onClientData.');
		self::assertFalse($conn->isOpen(), 'The disconnected connection is closed.');
		self::assertSame([], $loop->getIdentifiers(), 'The disconnected connection is no longer watched.');
		$server->close();
	}

	public function testDispatchStopsWatchingAConnectionClosedByAHandler()
	{
		$loop = new TSocketReactor();
		$module = new TestableSocketServerModule();
		[$server, $client, $conn] = $this->acceptOne($module, $loop);
		$module->attachEventHandler('onClientData', function ($sender, $param) {
			$param->close();   // the handler closes the connection itself
		});

		$client->write('bye');
		$module->publicDispatchClient($conn, $loop);

		self::assertFalse($conn->isOpen());
		self::assertSame([], $loop->getIdentifiers(), 'A connection closed by a handler is no longer watched.');
		$client->close();
		$server->close();
	}

	public function testEventLoopDefaultsToTheRevoltLoopAndAcceptsALoop()
	{
		$module = new TSocketServerModule();
		self::assertSame(TRevoltEventLoop::class, $module->getEventLoopClass());
		self::assertInstanceOf(TRevoltEventLoop::class, $module->getEventLoop(), 'The default loop is created from EventLoopClass.');

		$reactor = new TSocketReactor();
		$module->setEventLoop($reactor);
		self::assertSame($reactor, $module->getEventLoop(), 'An injected loop is used as is.');

		$module->setEventLoop(null)->setEventLoopClass(TSocketReactor::class);
		self::assertInstanceOf(TSocketReactor::class, $module->getEventLoop(), 'EventLoopClass selects the default loop.');

		$this->expectException(TConfigurationException::class);
		$module->setEventLoopClass(TSocketServer::class);
	}

	public function testConstructorAppliesTheDefaultConstants()
	{
		$module = new TSocketServerModule();
		self::assertSame(TUriScheme::TCP, $module->getScheme());
		self::assertSame('0.0.0.0', $module->getAddress());
		self::assertSame(0, $module->getPort());
		self::assertSame(TSocketServer::class, $module->getServerClass());
	}

	public function testSubclassDefaultConstantIsHonored()
	{
		$module = new TlsDefaultSocketServerModule();
		self::assertSame(TUriScheme::TLS, $module->getScheme(), 'static:: picks up the subclass default constant.');
	}

	public function testEndpointComposesFromSchemeAddressPort()
	{
		$module = new TSocketServerModule();
		$module->setScheme('tcp')->setAddress('127.0.0.1')->setPort(8080);
		self::assertSame('tcp://127.0.0.1:8080', $module->getEndpoint());
	}

	public function testEndpointRequiresAPositivePortOrExplicitUri()
	{
		$module = new TSocketServerModule();   // port 0, no explicit endpoint
		$this->expectException(TConfigurationException::class);
		$module->getEndpoint();
	}

	public function testExplicitEndpointOverridesCompositionAndClears()
	{
		$module = new TSocketServerModule();
		$module->setEndpoint('unix:///tmp/app.sock');
		self::assertSame('unix:///tmp/app.sock', $module->getEndpoint());

		$module->setEndpoint('')->setPort(9000);   // cleared, so it composes again
		self::assertSame('tcp://0.0.0.0:9000', $module->getEndpoint());

		$module->setEndpoint('unix:///tmp/app.sock')->setEndpoint(null);
		self::assertSame('tcp://0.0.0.0:9000', $module->getEndpoint(), 'Null clears the endpoint as well.');
	}

	public function testAZeroIdleTimeoutCancelsTheTimerWithoutArmingAnother()
	{
		$loop = new TSocketReactor();
		$module = new TSocketServerModule();
		[$a, $b] = TSocketStream::pair();
		$module->setIdleTimeout(10);
		PradoUnit::invoke($module, 'armIdleTimer', $a, $loop);
		self::assertCount(1, $loop->getIdentifiers());
		$module->setIdleTimeout(0);
		PradoUnit::invoke($module, 'armIdleTimer', $a, $loop);
		self::assertSame([], $loop->getIdentifiers(), 'The earlier timer is cancelled and none is armed.');
		$a->close();
		$b->close();
	}

	public function testServerClassDefaultsAndAcceptsAServerClass()
	{
		$module = new TSocketServerModule();
		self::assertSame(TSocketServer::class, $module->getServerClass());
		$module->setServerClass(TSocketServer::class);
		self::assertSame(TSocketServer::class, $module->getServerClass());
	}

	public function testSetServerClassRejectsANonServerClass()
	{
		$module = new TSocketServerModule();
		$this->expectException(TConfigurationException::class);
		$module->setServerClass(\stdClass::class);
	}

	public function testSignalHandlersClearTheExitAndRequestStop()
	{
		$module = new TSocketServerModule();
		$terminate = new TSignalParameter(0, true);   // would exit the process by default
		$module->fxSignalTerminate($module, $terminate);
		self::assertFalse($terminate->getIsExiting(), 'SIGTERM clears the exit so serve() unwinds.');

		$interrupt = new TSignalParameter(0, true);
		$module->fxSignalInterrupt($module, $interrupt);
		self::assertFalse($interrupt->getIsExiting(), 'SIGINT clears the exit so serve() unwinds.');
	}

	public function testForkedServeAcceptsAConnectionAndStopsOnSignal()
	{
		if (!TProcessHelper::isForkable()) {
			$this->markTestSkipped('pcntl forking is not available.');
		}

		// Reserve a likely-free port the forked child binds after the fork.
		$probe = TSocketServer::bind('tcp://127.0.0.1:0');
		$port = $probe->getPort();
		$probe->close();

		$pid = TProcessHelper::fork();
		if ($pid === 0) {
			// Child: run the daemon, echoing each client's bytes, until a signal stops it.
			// The child always exits; a throw (e.g. the port was taken before bind) must never
			// return into PHPUnit, which would run the rest of the suite as a duplicate process.
			try {
				$module = new TSocketServerModule();
				$module->setEndpoint("tcp://127.0.0.1:{$port}");
				$module->attachEventHandler('onClientData', function ($sender, $conn) {
					$conn->write((string) $conn->read(65536));
				});
				$module->serve();
				exit(0);
			} catch (\Throwable $e) {
				fwrite(STDERR, 'Forked server child failed: ' . $e->getMessage() . PHP_EOL);
				exit(1);
			}
		}

		self::assertGreaterThan(0, $pid, 'The server was forked.');
		try {
			$client = null;
			$deadline = microtime(true) + 3.0;
			while ($client === null && microtime(true) < $deadline) {
				try {
					$client = TSocketStream::connect("tcp://127.0.0.1:{$port}", 1.0);
				} catch (\Throwable $e) {
					usleep(20000);   // the child has not bound yet; retry
				}
			}
			self::assertNotNull($client, 'Connected to the forked server.');

			$client->write('ping');
			$client->setBlocking(false);
			$echo = '';
			$deadline = microtime(true) + 3.0;
			while ($echo !== 'ping' && microtime(true) < $deadline) {
				$chunk = $client->read(16);
				$echo .= $chunk;
				if ($chunk === '') {
					usleep(20000);
				}
			}
			self::assertSame('ping', $echo, 'The forked daemon accepted the connection and echoed the data.');
			$client->close();
		} finally {
			// Reap the child without hanging the suite: poll for a graceful exit, then escalate to
			// SIGKILL so a wedged child never zombies the test run.
			TProcessHelper::sendSignal(SIGTERM, $pid);
			$status = 0;
			$waited = 0;
			$deadline = microtime(true) + 5.0;
			do {
				$waited = pcntl_waitpid($pid, $status, WNOHANG);
				if ($waited === $pid) {
					break;
				}
				usleep(20000);
			} while (microtime(true) < $deadline);
			if ($waited !== $pid) {
				TProcessHelper::sendSignal(SIGKILL, $pid);
				pcntl_waitpid($pid, $status);
			}
		}

		self::assertTrue(pcntl_wifexited($status), 'The daemon exited cleanly rather than being signal-killed.');
		self::assertSame(0, pcntl_wexitstatus($status), 'SIGTERM was handled gracefully (clean exit).');
	}

	public function testAddressAndPortRoundTripWithCoercion()
	{
		$module = new TSocketServerModule();
		$module->setAddress('1.2.3.4');
		self::assertSame('1.2.3.4', $module->getAddress());
		$module->setPort('8080');
		self::assertSame(8080, $module->getPort(), 'A numeric string port becomes an int.');
	}

	public function testGetServerIsNullBeforeServing()
	{
		self::assertNull((new TSocketServerModule())->getServer());
	}

	public function testStopWithoutAServerIsSafe()
	{
		$module = new TSocketServerModule();
		$module->stop();   // no running server: requests stop without error
		self::assertNull($module->getServer());
	}

	public function testSocketOptionsIsALazyReusedMap()
	{
		$module = new TSocketServerModule();
		$options = $module->getSocketOptions();
		self::assertInstanceOf(\Prado\Collections\TMap::class, $options);
		self::assertSame($options, $module->getSocketOptions(), 'The options map is created once and reused.');
		self::assertSame(0, $options->getCount());
	}

	public function testCreateServerAppliesSocketContextOptions()
	{
		$module = new TestableSocketServerModule();
		$module->setEndpoint('tcp://127.0.0.1:0');
		$module->getSocketOptions()->add('socket', ['backlog' => 128]);   // a non-empty context branch
		$server = $module->publicCreateServer();
		self::assertTrue($server->isListening(), 'The server binds with stream context options applied.');
		$server->close();
	}

	public function testGetPermissionsDeclaresTheSocketServerPermission()
	{
		$permissions = (new TSocketServerModule())->getPermissions(null);
		self::assertCount(1, $permissions);
		self::assertInstanceOf(TPermissionEvent::class, $permissions[0]);
		self::assertSame(TSocketServerModule::PERM_SOCKET_SERVER, $permissions[0]->getName());
		self::assertContains('dyserve', (array) $permissions[0]->getEvents(), 'The permission is tied to dyServe (stored lower case).');
	}

	public function testInitRegistersTheShellActionOnAuthenticationComplete()
	{
		$module = new TSocketServerModule();
		$app = $module->getApplication();
		$handler = [$module, 'registerShellAction'];
		try {
			$module->init(null);
			self::assertTrue(
				$app->getEventHandlers('onAuthenticationComplete')->contains($handler),
				'init() registers the shell action for the authentication-complete event.'
			);
		} finally {
			$app->detachEventHandler('onAuthenticationComplete', $handler);   // keep the shared app clean
		}
	}

	public function testServeIsDeniedWhenThePermissionIsDenied()
	{
		$module = new TSocketServerModule();
		$module->setEndpoint('tcp://127.0.0.1:0');
		$module->attachBehavior('deny', new DenyServeBehavior());

		self::assertFalse($module->serve(), 'A denied permission stops serve() before it binds.');
		self::assertNull($module->getServer(), 'A denied serve() binds no server.');
	}

	public function testAcceptClientRaisesConnectAndWatchesTheConnection()
	{
		$loop = new TSocketReactor();
		$module = new TestableSocketServerModule();
		[$server, $client, $connected] = $this->acceptOne($module, $loop);

		self::assertInstanceOf(TSocketStream::class, $connected, 'acceptClient raises onClientConnect with the connection.');
		self::assertCount(2, $loop->getIdentifiers(), 'The accepted connection is watched on the loop for data and idleness.');

		$connected->close();
		$client->close();
		$server->close();
	}

	public function testAcceptClientClosesAConnectionTheLoopRefuses()
	{
		$loop = new RefusingReadSocketReactor();
		$module = new TestableSocketServerModule();
		$disconnected = null;
		$module->attachEventHandler('onClientDisconnect', function ($sender, $param) use (&$disconnected) {
			$disconnected = $param;
		});
		[$server, $client, $connected] = $this->acceptOne($module, $loop);

		self::assertSame($connected, $disconnected, 'A refused connection raises onClientDisconnect after onClientConnect.');
		self::assertFalse($connected->isOpen(), 'A refused connection is closed.');
		self::assertSame([], $loop->getIdentifiers(), 'A refused connection leaves nothing on the loop.');

		$client->close();
		$server->close();
	}

	public function testAcceptClientIgnoresAReadableServerWithNoConnection()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$loop = new TSocketReactor();
		$module = new TestableSocketServerModule();
		$raised = false;
		$module->attachEventHandler('onClientConnect', function () use (&$raised) {
			$raised = true;
		});

		$module->publicAcceptClient($server, $loop);   // no pending connection: the early return
		self::assertFalse($raised, 'No pending connection raises no onClientConnect.');
		self::assertSame([], $loop->getIdentifiers(), 'Nothing is watched without a connection.');

		$server->close();
	}

	public function testDispatchTreatsABrokenConnectionAsDisconnect()
	{
		$loop = new TSocketReactor();
		$module = new TestableSocketServerModule();
		[$server, $client, $conn] = $this->acceptOne($module, $loop);
		$dataRaised = false;
		$closed = null;
		$module->attachEventHandler('onClientData', function () use (&$dataRaised) {
			$dataRaised = true;
		});
		$module->attachEventHandler('onClientDisconnect', function ($sender, $param) use (&$closed) {
			$closed = $param;
		});

		$conn->close();   // the resource is gone, so a peek returns false (a broken connection)
		$module->publicDispatchClient($conn, $loop);

		self::assertSame($conn, $closed, 'A broken connection (peek false) raises onClientDisconnect.');
		self::assertFalse($dataRaised, 'A broken connection does not raise onClientData.');
		self::assertSame([], $loop->getIdentifiers(), 'The broken connection is no longer watched.');

		$client->close();
		$server->close();
	}

	public function testServeClosesTheServerAndConnectionsOnExit()
	{
		// serve() lazily creates the signals dispatcher singleton; restore the global state afterward
		// only when this test was the one that created it.
		$createdSignals = TSignalsDispatcher::singleton(false) === null;
		$module = new StopWithinLoopSocketServerModule();
		$module->setEndpoint('tcp://127.0.0.1:0');
		$wasListening = $module->getListeningToGlobalEvents();   // a module auto-listens to global events

		try {
			self::assertTrue($module->serve(), 'serve() ran.');
			self::assertTrue($module->loopRan, 'serveLoop ran.');
			self::assertInstanceOf(TSocketStream::class, $module->accepted, 'A connection was accepted in the loop.');
			self::assertFalse($module->accepted->isOpen(), 'serve() closed the open connection on exit.');
			self::assertFalse($module->loopServer->isListening(), 'serve() closed the listening server on exit.');
			self::assertNull($module->getServer(), 'serve() clears the running server on exit.');
			self::assertSame($wasListening, $module->getListeningToGlobalEvents(), 'serve() restores the prior global-event listening state on exit.');
		} finally {
			$module->clientRef?->close();
			$module->unlisten();
			if ($createdSignals) {
				TSignalsDispatcher::singleton(false)?->detach();
			}
		}
	}

	public function testServeRestoresAModuleThatWasNotListening()
	{
		$createdSignals = TSignalsDispatcher::singleton(false) === null;
		$module = new StopWithinLoopSocketServerModule();
		$module->setEndpoint('tcp://127.0.0.1:0');
		$module->unlisten();   // opt out of global events before serving
		self::assertFalse($module->getListeningToGlobalEvents(), 'The module no longer listens.');

		try {
			self::assertTrue($module->serve(), 'serve() ran.');
			self::assertFalse($module->getListeningToGlobalEvents(), 'serve() restores the not-listening state on exit.');
		} finally {
			$module->clientRef?->close();
			$module->unlisten();
			if ($createdSignals) {
				TSignalsDispatcher::singleton(false)?->detach();
			}
		}
	}

	public function testServeMakesTheServedLoopTheAsyncLoop()
	{
		$createdSignals = TSignalsDispatcher::singleton(false) === null;
		$priorLoop = TAsync::getLoop();
		$reactor = new TSocketReactor();
		$module = new TSocketServerModule();
		$module->setEndpoint('tcp://127.0.0.1:0')->setEventLoop($reactor);
		$client = null;
		$handlerLoop = null;
		$resumed = false;
		$reactor->defer(function () use ($module, &$client): void {
			$client = TSocketStream::connect('tcp://127.0.0.1:' . $module->getServer()->getPort(), 1.0);
			$client->write('x');
		});
		$module->attachEventHandler('onClientData', function ($sender, $connection) use ($module, &$handlerLoop, &$resumed): void {
			$connection->read(1);
			$handlerLoop = TAsync::getLoop();
			TAsync::run(function () use ($module, &$resumed): void {
				TAsync::sleep(0.01);
				$resumed = true;
				$module->stop();
			});
		});
		$guardId = $reactor->delay(5.0, fn () => $module->stop());

		try {
			self::assertTrue($module->serve(), 'serve() ran.');
			self::assertSame($reactor, $handlerLoop, 'A handler sees the served loop as the TAsync loop.');
			self::assertTrue($resumed, 'A fiber a handler starts resumes on the served loop.');
			self::assertSame($priorLoop, TAsync::getLoop(), 'serve() restores the prior TAsync loop on exit.');
		} finally {
			$reactor->cancel($guardId);
			TAsync::setLoop($priorLoop);
			$client?->close();
			$module->unlisten();
			if ($createdSignals) {
				TSignalsDispatcher::singleton(false)?->detach();
			}
		}
	}

	public function testConnectionLimitsDefaultAndValidate()
	{
		$module = new TSocketServerModule();
		self::assertSame(TSocketServerModule::DEFAULT_MAX_CONNECTIONS, $module->getMaxConnections());
		self::assertSame(512, $module->getMaxConnections(), 'The default cap is below the 1,024 descriptors select() handles.');
		self::assertSame(60.0, $module->getIdleTimeout());

		self::assertSame(0, $module->setMaxConnections('0')->getMaxConnections(), 'Zero, unlimited, is accepted.');
		self::assertSame(0.25, $module->setIdleTimeout('0.25')->getIdleTimeout());
		self::assertSame(0.0, $module->setIdleTimeout(0)->getIdleTimeout(), 'Zero disables the idle timeout.');

		try {
			$module->setMaxConnections(-1);
			self::fail('A negative MaxConnections is rejected.');
		} catch (TInvalidDataValueException $e) {
			self::assertSame(0, $module->getMaxConnections(), 'A rejected value leaves the cap unchanged.');
		}
		$this->expectException(TInvalidDataValueException::class);
		$module->setIdleTimeout(-0.5);
	}

	public static function refusedLimitProvider(): array
	{
		return [
			'MaxConnections abc' => ['MaxConnections', 'abc'],
			'MaxConnections true' => ['MaxConnections', 'true'],
			'MaxConnections hex' => ['MaxConnections', '0x200'],
			'MaxConnections unit' => ['MaxConnections', '10M'],
			'MaxConnections fraction' => ['MaxConnections', '1.5'],
			'MaxConnections past PHP_INT_MAX' => ['MaxConnections', '1e30'],
			'MaxConnections bool' => ['MaxConnections', true],
			'MaxConnections NAN' => ['MaxConnections', NAN],
			'IdleTimeout abc' => ['IdleTimeout', 'abc'],
			'IdleTimeout unit' => ['IdleTimeout', '1m'],
			'IdleTimeout NAN text' => ['IdleTimeout', 'NAN'],
			'IdleTimeout INF text' => ['IdleTimeout', 'INF'],
			'IdleTimeout NAN' => ['IdleTimeout', NAN],
			'IdleTimeout INF' => ['IdleTimeout', INF],
			'IdleTimeout array' => ['IdleTimeout', [5]],
		];
	}

	/**
	 * @dataProvider refusedLimitProvider
	 * @param string $property The limit property.
	 * @param mixed $value A value that is not a number of zero or more.
	 */
	public function testALimitThatIsNotANumberIsRefused(string $property, mixed $value)
	{
		$module = new TSocketServerModule();
		$module->{'set' . $property}(7);
		try {
			$module->{'set' . $property}($value);
			self::fail("{$property} refuses " . var_export($value, true) . '.');
		} catch (TInvalidDataValueException $e) {
			self::assertEquals(7, $module->{'get' . $property}(), 'A refused value leaves the limit as it was, never 0 (off).');
		}
	}

	public function testLimitsAcceptNumbersAndRestoreTheDefaultForBlank()
	{
		$module = new TSocketServerModule();
		foreach ([[512, 512], ['512', 512], [' 512 ', 512], ['1e3', 1000], [0, 0], [64.0, 64]] as [$value, $expected]) {
			self::assertSame($expected, $module->setMaxConnections($value)->getMaxConnections(), var_export($value, true));
		}
		foreach ([[30, 30.0], ['2.5', 2.5], [0.25, 0.25], [0, 0.0], [' 1e1 ', 10.0]] as [$value, $expected]) {
			self::assertSame($expected, $module->setIdleTimeout($value)->getIdleTimeout(), var_export($value, true));
		}
		self::assertSame(TSocketServerModule::DEFAULT_MAX_CONNECTIONS, $module->setMaxConnections('')->getMaxConnections(), 'A blank value restores the default cap, not unlimited.');
		self::assertSame(TSocketServerModule::DEFAULT_MAX_CONNECTIONS, $module->setMaxConnections(0)->setMaxConnections(null)->getMaxConnections());
		self::assertSame(TSocketServerModule::DEFAULT_IDLE_TIMEOUT, $module->setIdleTimeout(' ')->getIdleTimeout(), 'A blank value restores the default timeout, not none.');
	}

	public function testARefusedLimitIsNamedInTheMessage()
	{
		try {
			(new TSocketServerModule())->setMaxConnections('10M');
			self::fail('10M is refused.');
		} catch (TInvalidDataValueException $e) {
			self::assertStringContainsString("'10M'", $e->getMessage());
		}
		$this->expectExceptionMessage("'array'");
		(new TSocketServerModule())->setIdleTimeout([]);
	}

	/**
	 * The loops a module serves on, for the connection-limit tests.
	 * @return array<string, array{0: \Closure(): IEventLoop}> The loop factories.
	 */
	public static function servedLoopProvider(): array
	{
		return [
			'TSocketReactor' => [fn () => new TSocketReactor()],
			'TRevoltEventLoop' => [fn () => new TRevoltEventLoop()],
		];
	}

	/**
	 * Serves the module on a loopback endpoint and the loop until the scenario stops it, or a 5 s
	 * guard does.  The scenario runs deferred with the bound port; the timers it lists in $timers
	 * are cancelled afterward, as the Revolt driver is process-wide.
	 * @param TSocketServerModule $module The module to serve.
	 * @param IEventLoop $loop The loop to serve on.
	 * @param callable $scenario Called as `(int $port, array &$timers)` once the server listens.
	 */
	private function serveScenario(TSocketServerModule $module, IEventLoop $loop, callable $scenario): void
	{
		$createdSignals = TSignalsDispatcher::singleton(false) === null;
		$priorLoop = TAsync::getLoop();
		$module->setEndpoint('tcp://127.0.0.1:0')->setEventLoop($loop);
		$timers = [];
		$timers[] = $loop->defer(function () use ($module, $scenario, &$timers): void {
			$scenario($module->getServer()->getPort(), $timers);
		});
		$timers[] = $loop->delay(5.0, fn () => $module->stop());
		try {
			self::assertTrue($module->serve(), 'serve() ran.');
		} finally {
			foreach ($timers as $id) {
				$loop->cancel($id);
			}
			TAsync::setLoop($priorLoop);
			$module->unlisten();
			if ($createdSignals) {
				TSignalsDispatcher::singleton(false)?->detach();
			}
		}
	}

	/**
	 * @dataProvider servedLoopProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 */
	public function testMaxConnectionsStopsAcceptingUntilAConnectionCloses(\Closure $createLoop)
	{
		$loop = $createLoop();
		$module = new TSocketServerModule();
		$module->setMaxConnections(2)->setIdleTimeout(0);
		$connected = 0;
		$countAtCap = null;
		$clients = [];
		$module->attachEventHandler('onClientConnect', function () use (&$connected, $module): void {
			if (++$connected === 3) {
				$module->stop();
			}
		});

		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($loop, &$clients, &$connected, &$countAtCap): void {
			for ($i = 0; $i < 3; $i++) {
				$clients[] = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			}
			$timers[] = $loop->delay(0.3, function () use (&$clients, &$connected, &$countAtCap): void {
				$countAtCap = $connected;
				$clients[0]->close();   // frees a slot, so the listener is watched again
			});
		});
		foreach ($clients as $client) {
			$client->close();
		}

		self::assertSame(2, $countAtCap, 'The server holds no more than MaxConnections open connections.');
		self::assertSame(3, $connected, 'A closed connection lets the waiting client in.');
	}

	public function testMaxConnectionsSetToZeroAtTheCapResumesAccepting()
	{
		$loop = new TSocketReactor();
		$module = new TSocketServerModule();
		$module->setMaxConnections(1)->setIdleTimeout(0);
		$connected = 0;
		$countAtCap = null;
		$clients = [];
		$module->attachEventHandler('onClientConnect', function () use (&$connected, $module): void {
			if (++$connected === 2) {
				$module->stop();
			}
		});

		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($loop, $module, &$clients, &$connected, &$countAtCap): void {
			for ($i = 0; $i < 3; $i++) {
				$clients[] = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			}
			$timers[] = $loop->delay(0.3, function () use ($module, &$clients, &$connected, &$countAtCap): void {
				$countAtCap = $connected;
				$module->setMaxConnections(0);
				$clients[0]->close();
			});
		});
		foreach ($clients as $client) {
			$client->close();
		}

		self::assertSame(1, $countAtCap, 'The server holds one connection at a cap of one.');
		self::assertSame(2, $connected, 'An unlimited cap watches the listener again once a connection closes.');
	}

	/**
	 * The loops and the raised caps for the paused-listener tests.
	 * @return array<string, array{0: \Closure(): IEventLoop, 1: int}> The loop factories and caps.
	 */
	public static function raisedCapProvider(): array
	{
		$cases = [];
		foreach (self::servedLoopProvider() as $name => [$createLoop]) {
			$cases["{$name}, raised to 5"] = [$createLoop, 5];
			$cases["{$name}, lifted with 0"] = [$createLoop, 0];
		}
		return $cases;
	}

	/**
	 * @dataProvider raisedCapProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 * @param int $cap The cap set while the listener is paused.
	 */
	public function testACapRaisedWhileTheListenerIsPausedAcceptsAWaitingClient(\Closure $createLoop, int $cap)
	{
		$loop = $createLoop();
		$module = new TSocketServerModule();
		$module->setMaxConnections(1)->setIdleTimeout(0);
		$connected = 0;
		$countAtCap = null;
		$clients = [];
		$module->attachEventHandler('onClientConnect', function () use (&$connected, $module): void {
			if (++$connected === 2) {
				$module->stop();
			}
		});

		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($loop, $module, $cap, &$clients, &$connected, &$countAtCap): void {
			$clients[] = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			$timers[] = $loop->delay(0.2, function () use ($port, &$clients): void {
				$clients[] = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			});
			$timers[] = $loop->delay(0.4, function () use ($module, $cap, &$connected, &$countAtCap): void {
				$countAtCap = $connected;
				$module->setMaxConnections($cap);
			});
		});
		foreach ($clients as $client) {
			$client->close();
		}

		self::assertSame(1, $countAtCap, 'The second client waits in the backlog at a cap of one.');
		self::assertSame(2, $connected, 'The new cap watches the listener again with no connection closed.');
	}

	/**
	 * @dataProvider servedLoopProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 */
	public function testACapLoweredBelowTheOpenConnectionsPausesTheListener(\Closure $createLoop)
	{
		$loop = $createLoop();
		$module = new TSocketServerModule();
		$module->setMaxConnections(5)->setIdleTimeout(0);
		$connected = 0;
		$counts = [];
		$clients = [];
		$module->attachEventHandler('onClientConnect', function () use (&$connected, $module): void {
			if (++$connected === 3) {
				$module->stop();
			}
		});

		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($loop, $module, &$clients, &$connected, &$counts): void {
			$clients[] = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			$clients[] = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			$timers[] = $loop->delay(0.2, function () use ($module, $port, &$clients): void {
				$module->setMaxConnections(1);
				$clients[] = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			});
			$timers[] = $loop->delay(0.5, function () use (&$clients, &$connected, &$counts): void {
				$counts[] = $connected;
				$clients[0]->close();
			});
			$timers[] = $loop->delay(0.8, function () use (&$clients, &$connected, &$counts): void {
				$counts[] = $connected;
				$clients[1]->close();
			});
		});
		foreach ($clients as $client) {
			$client->close();
		}

		self::assertSame([2, 2], $counts, 'The third client waits while one or more connections are open at a cap of one.');
		self::assertSame(3, $connected, 'The third client is accepted once both connections closed.');
	}

	/**
	 * @dataProvider servedLoopProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 */
	public function testIdleTimeoutClosesAQuietConnection(\Closure $createLoop)
	{
		$loop = $createLoop();
		$module = new TSocketServerModule();
		$module->setIdleTimeout(0.2);
		$accepted = null;
		$disconnected = null;
		$client = null;
		$module->attachEventHandler('onClientConnect', function ($sender, $connection) use (&$accepted): void {
			$accepted = $connection;
		});
		$module->attachEventHandler('onClientDisconnect', function ($sender, $connection) use (&$disconnected, $module): void {
			$disconnected = $connection;
			$module->stop();
		});

		$this->serveScenario($module, $loop, function (int $port) use (&$client): void {
			$client = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
		});

		self::assertInstanceOf(TSocketStream::class, $accepted, 'The connection was accepted.');
		self::assertSame($accepted, $disconnected, 'A connection that sends nothing is disconnected at IdleTimeout.');
		self::assertFalse($accepted->isOpen(), 'The idle connection is closed.');
		self::assertSame('', $client->read(16), 'The client reads end of stream.');
		$client->close();
	}

	public function testClientDataRestartsTheIdleTimer()
	{
		$loop = new TSocketReactor();
		$module = new TSocketServerModule();
		$module->setIdleTimeout(0.5);
		$accepted = null;
		$openAfterTimeout = null;
		$disconnected = false;
		$client = null;
		$module->attachEventHandler('onClientConnect', function ($sender, $connection) use (&$accepted): void {
			$accepted = $connection;
		});
		$module->attachEventHandler('onClientData', function ($sender, $connection): void {
			$connection->read(16);
		});
		$module->attachEventHandler('onClientDisconnect', function () use (&$disconnected): void {
			$disconnected = true;
		});

		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($loop, $module, &$client, &$accepted, &$openAfterTimeout): void {
			$client = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			foreach ([0.2, 0.4, 0.6, 0.8] as $at) {
				$timers[] = $loop->delay($at, fn () => $client->write('x'));
			}
			$timers[] = $loop->delay(0.9, function () use ($module, &$accepted, &$openAfterTimeout): void {
				$openAfterTimeout = $accepted?->isOpen();
				$module->stop();
			});
		});
		$client->close();

		self::assertTrue($openAfterTimeout, 'A connection that keeps sending stays open past IdleTimeout.');
		self::assertFalse($disconnected, 'An active connection is not disconnected.');
	}

	public function testRegisterShellActionAddsTheActionInAShell()
	{
		$shell = new \Prado\Test\Unit\Harness\TTestShellApplication();
		try {
			$module = new TSocketServerModule();
			$module->registerShellAction(null, null);
			$actions = $shell->getShellActions();
			self::assertArrayHasKey(TSocketServerAction::class, $actions);
			self::assertSame($module, $actions[TSocketServerAction::class]->getSocketServerModule(), 'The action drives the registering module.');
		} finally {
			$shell->restoreApplication();
		}
	}

	public function testRegisterShellActionOutsideAShellOrWhenDenied()
	{
		$module = new TSocketServerModule();
		$module->registerShellAction(null, null);
		self::assertNotInstanceOf(\Prado\Shell\TShellApplication::class, \Prado::getApplication(), 'Outside a shell nothing is registered.');

		$shell = new \Prado\Test\Unit\Harness\TTestShellApplication();
		try {
			$module = new TSocketServerModule();
			$module->attachBehavior('deny', new DenyServeBehavior());
			$module->registerShellAction(null, null);
			self::assertArrayNotHasKey(TSocketServerAction::class, $shell->getShellActions(), 'A denied permission registers no action.');
		} finally {
			$shell->restoreApplication();
		}
	}

	/**
	 * @dataProvider servedLoopProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 */
	public function testServeEndsWhenTheServerClosesWithoutStop(\Closure $createLoop)
	{
		$loop = $createLoop();
		$module = new TSocketServerModule();
		$start = microtime(true);
		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($module): void {
			$module->getServer()->close();   // closed directly, without stop()
		});
		self::assertLessThan(4.0, microtime(true) - $start, 'serve() ended at the close, before the guard timer.');
		self::assertNull($module->getServer(), 'serve() returned after the server closed.');
	}

	/**
	 * @dataProvider servedLoopProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 */
	public function testAConnectionClosedByOtherCodeIsForgotten(\Closure $createLoop)
	{
		$loop = $createLoop();
		$module = new TSocketServerModule();
		$module->setMaxConnections(2)->setIdleTimeout(0);
		$connections = [];
		$clients = [];
		$module->attachEventHandler('onClientConnect', function ($sender, $connection) use (&$connections, $module): void {
			$connections[] = $connection;
			if (count($connections) === 2) {
				$connections[0]->close();   // closed by another client's handler, not its own
			} elseif (count($connections) === 3) {
				$module->stop();
			}
		});

		$this->serveScenario($module, $loop, function (int $port, array &$timers) use (&$clients): void {
			for ($i = 0; $i < 3; $i++) {
				$clients[] = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			}
		});
		foreach ($clients as $client) {
			$client->close();
		}

		self::assertCount(3, $connections, 'The closed connection freed its slot below MaxConnections, so the third client was accepted.');
	}

	/**
	 * @dataProvider servedLoopProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 */
	public function testServeEndsWhenTheServerIsDetached(\Closure $createLoop)
	{
		$loop = $createLoop();
		$module = new TSocketServerModule();
		$resource = null;
		$start = microtime(true);
		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($module, &$resource): void {
			$resource = $module->getServer()->detach();   // the pump stops the loop once the server no longer listens
		});
		self::assertLessThan(4.0, microtime(true) - $start, 'serve() ended at the next pump, before the guard timer.');
		self::assertIsResource($resource, 'The detached listener stays open.');
		fclose($resource);
	}

	/**
	 * @dataProvider servedLoopProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 */
	public function testALoopServerServesItsOwnConnections(\Closure $createLoop)
	{
		$loop = $createLoop();
		$module = new ConfiguringSocketServerModule();
		$module->setServerClass(LoopOwningSocketServer::class)->setMaxConnections(7)->setIdleTimeout(3);
		$raised = 0;
		foreach (['onClientConnect', 'onClientData', 'onClientDisconnect'] as $event) {
			$module->attachEventHandler($event, function () use (&$raised): void {
				$raised++;
			});
		}
		$server = null;
		$client = null;
		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($loop, $module, &$server, &$client): void {
			$server = $module->getServer();
			$client = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
			$client->write('x');
			$timers[] = $loop->delay(0.3, fn () => $module->stop());
		});
		$client?->close();

		self::assertInstanceOf(LoopOwningSocketServer::class, $server);
		self::assertSame($loop, $server->loop, 'attachLoop() receives the loop the module runs.');
		self::assertSame(['configure', 'limits', 'attach', 'detach'], $server->calls, 'configureServer() runs before the loop; detachLoop() runs once.');
		self::assertSame([[7, 3.0]], $server->limits, 'The module hands its limits to the server.');
		self::assertSame(1, $server->accepted, 'The server accepts its own connection.');
		self::assertSame(0, $raised, 'The module raises no client event for a server that holds its own connections.');
		self::assertSame([$server], $module->configured);
	}

	/**
	 * The loops and the ways serve() ends, for the detach test.
	 * @return array<string, array{0: \Closure(): IEventLoop, 1: string}> The loop factories and endings.
	 */
	public static function loopServerEndingProvider(): array
	{
		$cases = [];
		foreach (self::servedLoopProvider() as $name => [$createLoop]) {
			foreach (['stop()', 'SIGTERM', 'the server closed'] as $ending) {
				$cases["{$name}, {$ending}"] = [$createLoop, $ending];
			}
		}
		return $cases;
	}

	/**
	 * @dataProvider loopServerEndingProvider
	 * @param \Closure $createLoop Creates the loop to serve on.
	 * @param string $ending How serve() is ended.
	 */
	public function testEachEndOfServeDetachesTheLoopServerOnce(\Closure $createLoop, string $ending)
	{
		$loop = $createLoop();
		$module = new TSocketServerModule();
		$module->setServerClass(LoopOwningSocketServer::class);
		$server = null;
		$start = microtime(true);
		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($loop, $module, $ending, &$server): void {
			$server = $module->getServer();
			$timers[] = $loop->delay(0.1, function () use ($module, $ending, $server): void {
				match ($ending) {
					'stop()' => $module->stop(),
					'SIGTERM' => $module->fxSignalTerminate($module, new TSignalParameter(0, true)),
					'the server closed' => $server->close(),
				};
			});
		});

		self::assertLessThan(4.0, microtime(true) - $start, 'serve() ends without the 5 s guard.');
		self::assertSame(1, $server->detached, 'detachLoop() runs once.');
		self::assertFalse($server->isListening());
	}

	public function testALimitChangedWhileServingReachesTheLoopServer()
	{
		$loop = new TSocketReactor();
		$module = new TSocketServerModule();
		$module->setServerClass(LoopOwningSocketServer::class);
		$server = null;
		$this->serveScenario($module, $loop, function (int $port, array &$timers) use ($module, &$server): void {
			$server = $module->getServer();
			$module->setMaxConnections(9)->setIdleTimeout('1.5');
			$module->stop();
		});

		self::assertSame([[512, 60.0], [9, 60.0], [9, 1.5]], $server->limits);
		$module->setMaxConnections(3);
		self::assertCount(3, $server->limits, 'A module that no longer serves hands no limits over.');
	}

	public function testANarrowedServerTypeIsRefused()
	{
		$module = new LoopServerOnlySocketServerModule();
		self::assertSame(LoopOwningSocketServer::class, $module->setServerClass(LoopOwningSocketServer::class)->getServerClass());
		try {
			$module->setServerClass(TSocketServer::class);
			self::fail('A TSocketServer is not the narrowed SERVER_TYPE.');
		} catch (TConfigurationException $e) {
			self::assertStringContainsString(LoopOwningSocketServer::class, $e->getMessage());
			self::assertSame(LoopOwningSocketServer::class, $module->getServerClass(), 'A refused class leaves the property unchanged.');
		}

		$default = new LoopServerOnlySocketServerModule();
		$default->setEndpoint('tcp://127.0.0.1:0');
		$this->expectException(TConfigurationException::class);
		$default->serve();   // DEFAULT_SERVER_CLASS is a plain TSocketServer
	}

	public function testAServerOfAnotherTypeFromCreateServerIsClosedAndRefused()
	{
		$module = new WrongServerSocketServerModule();
		try {
			$module->serve();
			self::fail('A plain TSocketServer from createServer() is refused.');
		} catch (TConfigurationException $e) {
			self::assertStringContainsString(TSocketServer::class, $e->getMessage());
		}
		self::assertFalse($module->bound->isListening(), 'The refused server is closed.');
		self::assertNull($module->getServer());
	}

	public function testAFailedConfigureServerClosesTheServer()
	{
		$module = new FailingConfigureSocketServerModule();
		$module->setEndpoint('tcp://127.0.0.1:0');
		try {
			$module->serve();
			self::fail('The configure failure propagates.');
		} catch (\RuntimeException $e) {
			self::assertSame('configure failed', $e->getMessage());
		}
		self::assertFalse($module->configuredServer->isListening(), 'The server is closed.');
		self::assertNull($module->getServer());
	}

	public function testANarrowedLoopTypeIsRefused()
	{
		$module = new ReactorOnlySocketServerModule();
		$reactor = new TSocketReactor();
		self::assertSame($reactor, $module->setEventLoop($reactor)->getEventLoop());
		self::assertSame(TSocketReactor::class, $module->setEventLoopClass(TSocketReactor::class)->getEventLoopClass());
		foreach ([
			'setEventLoopClass()' => fn () => $module->setEventLoopClass(TRevoltEventLoop::class),
			'setEventLoop()' => fn () => $module->setEventLoop(new TRevoltEventLoop()),
			'the default loop' => fn () => (new ReactorOnlySocketServerModule())->getEventLoop(),
		] as $what => $call) {
			try {
				$call();
				self::fail("{$what} refuses a TRevoltEventLoop.");
			} catch (TConfigurationException $e) {
				self::assertStringContainsString(TSocketReactor::class, $e->getMessage(), $what);
			}
		}
		self::assertSame($reactor, $module->getEventLoop(), 'A refused loop leaves the loop unchanged.');
	}

	public function testInitWithoutAnApplication()
	{
		$module = new NoApplicationSocketServerModule();
		$module->init(null);
		self::assertNull($module->getApplication(), 'init() runs without an application.');
	}
}
