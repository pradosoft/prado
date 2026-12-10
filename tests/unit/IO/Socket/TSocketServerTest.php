<?php

namespace Prado\Test\Unit\IO\Socket;

use Prado\Exceptions\TSocketException;
use Prado\IO\Socket\TSocketAddress;
use Prado\IO\Socket\TSocketServer;
use Prado\IO\Socket\TSocketStream;
use Prado\Test\Unit\Harness\Traits\THighDescriptorTrait;

/** A server that accepts one connection, then closes on the next accept and finds none. */
class OneConnectionSocketServer extends TSocketServer
{
	private int $_accepts = 0;

	public function accept(?float $timeout = null, ?string &$peerName = null): ?TSocketStream
	{
		if (++$this->_accepts === 1) {
			return parent::accept(1.0, $peerName);
		}
		$this->close();
		return null;
	}
}

/** A stream that counts the reads of its resource. */
class ResourceCountingSocketStream extends TSocketStream
{
	public int $resourceReads = 0;

	public function getResource(): mixed
	{
		$this->resourceReads++;
		return parent::getResource();
	}
}

class TSocketServerTest extends \PHPUnit\Framework\TestCase
{
	use THighDescriptorTrait;

	protected function tearDown(): void
	{
		$this->releaseDescriptors();
	}

	public function testBindAndLocalAddressShortcuts()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');   // ephemeral port
		self::assertTrue($server->isListening());
		self::assertInstanceOf(TSocketAddress::class, $server->getLocalAddress());
		self::assertGreaterThan(0, $server->getPort());
		self::assertSame('127.0.0.1', $server->getHost());

		$server->close();
		self::assertFalse($server->isListening());
		self::assertNull($server->getLocalAddress());
		self::assertNull($server->getPort());
		self::assertNull($server->closeStream(), 'closeStream() is null after close (idempotent).');
	}

	public function testAcceptYieldsConnectedStream()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$port = $server->getPort();
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);

		$conn = $server->accept(1.0);
		self::assertInstanceOf(TSocketStream::class, $conn);
		$client->write('ping');
		self::assertSame('ping', $conn->read(4));

		$conn->close();
		$client->close();
		$server->close();
	}

	public function testAcceptTimesOutToNull()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		self::assertNull($server->accept(0.1), 'accept() returns null when nothing connects.');
		$server->close();
		self::assertNull($server->accept(0.1), 'accept() on a closed server returns null.');
	}

	public function testIterationYieldsConnections()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$port = $server->getPort();
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
		$client->write('hi');

		$received = null;
		foreach ($server as $connection) {            // \IteratorAggregate accept loop
			self::assertInstanceOf(TSocketStream::class, $connection);
			$received = $connection->read(2);
			$connection->close();
			break;                                    // handle one connection then stop
		}
		self::assertSame('hi', $received);

		$client->close();
		$server->close();
	}

	public function testSelectWithObjects()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$port = $server->getPort();
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
		$conn = $server->accept(1.0);
		$client->write('data');

		$read = [$conn];                              // IResource objects
		$write = null;
		$except = null;
		self::assertSame(1, TSocketServer::select($read, $write, $except, 1));
		self::assertCount(1, $read);
		self::assertSame($conn, $read[0], 'select() rebuilds with the original objects.');
		self::assertSame('data', $conn->read(4));

		$conn->close();
		$client->close();
		$server->close();
	}

	public function testTracksAndUntracksConnections()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$port = $server->getPort();
		self::assertSame(0, $server->getConnectionCount());

		$c1 = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
		$conn1 = $server->accept(1.0);
		$c2 = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
		$conn2 = $server->accept(1.0);
		self::assertSame(2, $server->getConnectionCount());
		self::assertSame([$conn1, $conn2], $server->getConnections());

		$conn1->close();
		self::assertSame(1, $server->getConnectionCount(), 'A closed connection leaves the registry.');
		self::assertSame([$conn2], $server->getConnections());

		$conn2->close();
		self::assertSame(0, $server->getConnectionCount());

		$c1->close();
		$c2->close();
		$server->close();
	}

	public function testAddConnectionTracksAppHeldConnection()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$accepted = 0;
		$server->attachEventHandler('onAccept', function () use (&$accepted): void {
			$accepted++;
		});

		// A connection the server did not accept (here a socket pair stands in for an outbound dial).
		[$appHeld, $peer] = TSocketStream::pair();
		$server->addConnection($appHeld);
		self::assertSame([$appHeld], $server->getConnections(), 'An app-held connection joins the registry.');
		self::assertSame(0, $accepted, 'Adding a connection does not raise onAccept.');

		$server->addConnection($appHeld);
		self::assertSame(1, $server->getConnectionCount(), 'Tracking the same connection twice is a no-op.');

		$appHeld->close();
		self::assertSame(0, $server->getConnectionCount(), 'A closed app-held connection leaves the registry.');

		$peer->close();
		$server->close();
	}

	public function testAddConnectionDoesNotPinTheServer()
	{
		[$stream, $peer] = TSocketStream::pair();
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$server->addConnection($stream);
		self::assertSame(1, $server->getConnectionCount());

		// The stream (held here and conceivably by another server) holds only a weak reference back.
		$serverRef = \WeakReference::create($server);
		$server->close();
		unset($server);
		gc_collect_cycles();
		self::assertNull($serverRef->get(), 'A registered connection does not keep the server alive.');

		// The orphaned connection still closes cleanly; its teardown handlers no-op now the server is gone.
		$stream->close();
		self::assertFalse($stream->isOpen());
		$peer->close();
	}

	public function testRaisesClientLifecycleEvents()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$port = $server->getPort();
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
		$conn = $server->accept(1.0);

		$finalized = null;
		$closed = null;
		$server->attachEventHandler('onClientFinalize', function ($sender, $param) use (&$finalized) {
			$finalized = $param;
		});
		$server->attachEventHandler('onClientClose', function ($sender, $param) use (&$closed) {
			$closed = $param;
		});

		$conn->close();
		self::assertSame($conn, $finalized, 'onClientFinalize carries the closing connection.');
		self::assertSame($conn, $closed, 'onClientClose carries the closed connection.');

		$client->close();
		$server->close();
	}

	public function testSelectWithRawResources()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$port = $server->getPort();
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $port, 1.0);
		$conn = $server->accept(1.0);
		$client->write('z');

		$raw = $conn->getResource();                  // a raw PHP resource, not an IResource
		$read = [$raw];
		$write = null;
		$except = null;
		self::assertSame(1, TSocketServer::select($read, $write, $except, 1));
		self::assertCount(1, $read);
		self::assertSame($raw, $read[0], 'select() preserves raw resources too.');

		$conn->close();
		$client->close();
		$server->close();
	}

	public function testBindFailureThrows()
	{
		$this->expectException(TSocketException::class);
		TSocketServer::bind('bogus://127.0.0.1:0');
	}

	public function testBindFailureWithoutAnErrorStringNamesTheUri()
	{
		$errno = 0;
		$errstr = '';
		if (@stream_socket_server('udp://127.0.0.1:0', $errno, $errstr, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN) !== false || $errstr !== '') {
			self::markTestSkipped('This system reports why a datagram socket cannot listen.');
		}
		$this->expectException(TSocketException::class);
		$this->expectExceptionMessage('Unable to listen on udp://127.0.0.1:0');
		TSocketServer::bind('udp://127.0.0.1:0');   // a datagram socket cannot listen
	}

	public function testIterationEndsWhenTheServerStopsListening()
	{
		$server = new OneConnectionSocketServer();
		$server->attachResource(stream_socket_server('tcp://127.0.0.1:0'));
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$connections = iterator_to_array($server);
		self::assertCount(1, $connections, 'An accept that finds no connection loops until the server closes.');
		self::assertFalse($server->isListening());
		$connections[0]->close();
		$client->close();
	}

	public function testLocalAddressOfAnUnnamedSocketIsNull()
	{
		if (PHP_OS_FAMILY === 'Windows') {
			$this->markTestSkipped('Windows has no Unix socket pairs; its pairs are bound to loopback addresses.');
		}
		[$a, $b] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
		$server = new TSocketServer();
		$server->attachResource($a);
		self::assertNull($server->getLocalAddress(), 'A socket without a name has no local address.');
		$server->close();
		fclose($b);
	}

	public function testSelectSkipsAClosedStream()
	{
		[$a, $b] = TSocketStream::pair();
		$b->write('x');
		$closed = TSocketStream::pair()[0];
		$closed->close();
		$read = ['open' => $a, 'closed' => $closed];
		$write = null;
		$except = null;
		self::assertSame(1, TSocketServer::select($read, $write, $except, 0));
		self::assertSame(['open' => $a], $read, 'A closed stream is left out of the wait and the result.');
		$a->close();
		$b->close();
	}

	public function testSelectInterruptedByASignalReturnsFalse()
	{
		if (!function_exists('pcntl_alarm')) {
			self::markTestSkipped('pcntl is required to interrupt the wait.');
		}
		$prior = pcntl_signal_get_handler(SIGALRM);
		pcntl_signal(SIGALRM, static function (): void {
		}, false);
		[$a, $b] = TSocketStream::pair();
		try {
			pcntl_alarm(1);
			$read = [$a];
			$write = null;
			$except = null;
			self::assertFalse(TSocketServer::select($read, $write, $except, 5), 'A signal ends the wait with an error.');
			self::assertSame([$a], $read, 'The sets are left as given.');
		} finally {
			pcntl_alarm(0);
			pcntl_signal_dispatch();
			pcntl_signal(SIGALRM, $prior);
			$a->close();
			$b->close();
		}
	}

	public function testSelectMapsTheReadyStreamsBackByKey()
	{
		$streams = $peers = [];
		for ($i = 0; $i < 4; $i++) {
			[$a, $peers[$i]] = TSocketStream::pair();
			$streams['s' . $i] = $stream = new ResourceCountingSocketStream();
			$stream->attachResource($a->detach(), true);
		}
		$peers[1]->write('x');
		$peers[3]->write('x');
		$read = $streams;
		$write = null;
		$except = null;
		self::assertSame(2, TSocketServer::select($read, $write, $except, 1));
		self::assertSame(['s1' => $streams['s1'], 's3' => $streams['s3']], $read, 'The ready originals keep their keys and order.');
		foreach ($streams as $key => $stream) {
			self::assertSame(1, $stream->resourceReads, "select() reads the resource of $key once.");
			$stream->close();
		}
		foreach ($peers as $peer) {
			$peer->close();
		}
	}

	public function testSelectRefusingADescriptorAboveFdSetSizeThrows()
	{
		[$low, $lowPeer] = TSocketStream::pair();
		$this->padDescriptors();
		[$high, $highPeer] = TSocketStream::pair();
		$lowPeer->write('x');
		$read = ['low' => $low, 'high' => $high];
		$write = null;
		$except = null;
		try {
			TSocketServer::select($read, $write, $except, 0);
			self::fail('select() refuses a descriptor at or above FD_SETSIZE.');
		} catch (TSocketException $e) {
			self::assertStringContainsString('FD_SETSIZE', $e->getMessage(), 'The exception carries the warning of stream_select().');
			self::assertSame('socketserver_select_failed', $e->getErrorCode());
		}
		self::assertSame(['low' => $low, 'high' => $high], $read, 'The sets are left as given.');
		$high->close();
		$highPeer->close();
		$low->close();
		$lowPeer->close();
	}

	public function testSerializeExcludesTheConnections()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$copy = unserialize(serialize($server));
		self::assertInstanceOf(TSocketServer::class, $copy);
		self::assertSame([], $copy->getConnections(), 'The connection registry is not serialized.');
		$server->close();
	}
}
