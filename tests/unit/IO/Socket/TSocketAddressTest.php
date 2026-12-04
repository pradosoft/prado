<?php

namespace Prado\Test\Unit\IO\Socket;

use Prado\IO\Socket\TSocketAddress;
use Prado\IO\TResourceUri;

class TSocketAddressTest extends \PHPUnit\Framework\TestCase
{
	public function testParseHostPort()
	{
		$a = TSocketAddress::parse('tcp://127.0.0.1:8080');
		self::assertSame('tcp', $a->getScheme());
		self::assertSame('127.0.0.1', $a->getHost());
		self::assertSame(8080, $a->getPort());
		self::assertSame('tcp://127.0.0.1:8080', (string) $a);
	}

	public function testParseBareHostPort()
	{
		$a = TSocketAddress::parse('192.168.0.5:443');
		self::assertNull($a->getScheme());
		self::assertSame('192.168.0.5', $a->getHost());
		self::assertSame(443, $a->getPort());
	}

	public function testParseUnix()
	{
		$a = TSocketAddress::parse('unix:///tmp/app.sock');
		self::assertSame('unix', $a->getScheme());
		self::assertSame('/tmp/app.sock', $a->getPath());
		self::assertSame('unix:///tmp/app.sock', (string) $a);
	}

	public function testParseUdg()
	{
		$a = TSocketAddress::parse('udg:///tmp/dg.sock');
		self::assertSame('udg', $a->getScheme());
		self::assertSame('/tmp/dg.sock', $a->getPath());
		self::assertNull($a->getPort());
		self::assertSame('udg:///tmp/dg.sock', (string) $a);
	}

	public function testParseTlsComponents()
	{
		$a = TSocketAddress::parse('tls://example.com:8443');
		self::assertSame('tls', $a->getScheme());
		self::assertSame('example.com', $a->getHost());
		self::assertSame(8443, $a->getPort());
		self::assertNull($a->getPath());
	}

	public function testParseIPv6()
	{
		$a = TSocketAddress::parse('tcp://[::1]:9000');
		self::assertSame('[::1]', $a->getHost());
		self::assertSame(9000, $a->getPort());
		self::assertSame('tcp://[::1]:9000', (string) $a);
	}

	public function testToStringRoundTrips()
	{
		foreach (['tcp://127.0.0.1:8080', 'udp://host:53', 'unix:///tmp/app.sock'] as $uri) {
			self::assertSame($uri, (string) TSocketAddress::parse($uri), "round-trip: {$uri}");
		}
	}

	public function testUriBridgeRoundTrips()
	{
		foreach (['tcp://127.0.0.1:8080', 'unix:///tmp/app.sock', 'udp://[::1]:53', '192.168.0.5:443'] as $s) {
			$address = TSocketAddress::parse($s);
			$uri = $address->getUri();
			self::assertInstanceOf(TResourceUri::class, $uri);
			$back = TSocketAddress::fromUri($uri);
			self::assertSame((string) $address, (string) $back, "URI bridge round-trip: {$s}");
		}
	}

	public function testFromUriReadsComponents()
	{
		$a = TSocketAddress::fromUri(new TResourceUri('tcp://example.com:1234'));
		self::assertSame('tcp', $a->getScheme());
		self::assertSame('example.com', $a->getHost());
		self::assertSame(1234, $a->getPort());
		self::assertNull($a->getPath());

		foreach (['tcp://example.com/p' => 'tcp', '//example.com/p' => null] as $text => $scheme) {
			$both = TSocketAddress::fromUri(new TResourceUri($text));
			self::assertSame($scheme, $both->getScheme());
			self::assertSame('example.com', $both->getHost(), 'A URI with a host and a path keeps both.');
			self::assertSame('/p', $both->getPath());
		}
	}

	public function testParseOfAnAddressParseUrlRefuses()
	{
		$a = TSocketAddress::parse('tcp://:80');
		self::assertSame('tcp', $a->getScheme());
		self::assertSame(':80', $a->getHost(), 'An address parse_url() refuses is kept as the host.');
		self::assertNull($a->getPort());
		self::assertNull(TSocketAddress::parse('tcp://')->getHost(), 'An empty address has no host.');
	}

	public function testParseWithoutAPort()
	{
		$a = TSocketAddress::parse('tcp://example.com');
		self::assertSame('example.com', $a->getHost());
		self::assertNull($a->getPort());
	}

	public static function componentProvider(): array
	{
		$cases = [];
		foreach ([null, 'tcp'] as $scheme) {
			foreach ([null, 'example.com'] as $host) {
				foreach ([null, 80] as $port) {
					foreach ([null, '/run/app.sock'] as $path) {
						$cases[implode(',', array_map(fn ($v) => var_export($v, true), [$scheme, $host, $port, $path]))] = [$scheme, $host, $port, $path];
					}
				}
			}
		}
		return $cases;
	}

	/**
	 * @dataProvider componentProvider
	 */
	public function testEveryComponentCombinationRendersAndBridges(?string $scheme, ?string $host, ?int $port, ?string $path)
	{
		$address = new TSocketAddress($scheme, $host, $port, $path);
		$prefix = $scheme === null ? '' : $scheme . '://';
		$expected = $prefix . ($path ?? ((string) $host . ($port === null ? '' : ':' . $port)));
		self::assertSame($expected, (string) $address, 'A path wins over the host and port.');

		$uri = $address->getUri();
		self::assertSame((string) $scheme, $uri->getScheme());
		self::assertSame($path === null ? (string) $host : '', $uri->getHost(), 'A path address has no URI host.');
		self::assertSame($path === null ? $port : null, $uri->getPort());
		self::assertSame((string) $path, $uri->getPath());

		$back = TSocketAddress::fromUri($uri);
		self::assertSame($scheme, $back->getScheme(), 'An empty URI component becomes null.');
		self::assertSame($path === null ? $host : null, $back->getHost());
		self::assertSame($path, $back->getPath());
	}
}
