<?php

namespace Prado\Test\Unit\IO;

use Prado\IO\TResourceUri;

/**
 * Unit tests for the normalizers and validators of {@see \Prado\IO\TResourceUri}: the
 * scheme, the port, the user information, and the path a string form joins to the
 * authority.
 */
class TResourceUriNormalizeTest extends \PHPUnit\Framework\TestCase
{
	public function testInvalidSchemeThrows()
	{
		$uri = new TResourceUri('http://example.com');
		self::assertSame('', $uri->withScheme('')->getScheme());
		self::assertSame('https', $uri->withScheme('HTTPS://')->getScheme());
		self::expectException(\InvalidArgumentException::class);
		$uri->withScheme('1http');
	}

	public static function invalidPortProvider(): array
	{
		return [
			'negative' => [-1],
			'above range' => [65536],
		];
	}

	/**
	 * @dataProvider invalidPortProvider
	 */
	public function testPortOutOfRangeThrows(int $port)
	{
		self::expectException(\InvalidArgumentException::class);
		(new TResourceUri('http://example.com'))->withPort($port);
	}

	public function testWithPortOfTheSamePortReturnsTheSameInstance()
	{
		$uri = new TResourceUri('http://example.com');
		self::assertSame($uri, $uri->withPort(null));
		$withPort = $uri->withPort(65535);
		self::assertSame(65535, $withPort->getPort());
		self::assertSame($withPort, $withPort->withPort(65535));
		self::assertNull($withPort->withPort(null)->getPort());
	}

	public function testUserInfoOfEachPasswordForm()
	{
		$uri = new TResourceUri('http://example.com');
		self::assertSame('', $uri->withUserInfo('')->getUserInfo());
		self::assertSame('', $uri->withUserInfo('', 'secret')->getUserInfo(), 'A password without a user is dropped.');
		self::assertSame('user', $uri->withUserInfo('user')->getUserInfo());
		self::assertSame('user', $uri->withUserInfo('user', '')->getUserInfo());
		self::assertSame('us%20er:p%40ss', $uri->withUserInfo('us er', 'p@ss')->getUserInfo());
	}

	public function testPathStartingWithTwoSlashesWithoutAuthorityKeepsOneSlash()
	{
		$uri = (new TResourceUri())->withPath('//etc/hosts');
		self::assertSame('//etc/hosts', $uri->getPath());
		self::assertSame('/etc/hosts', (string) $uri);
		self::assertSame('mailto:/etc/hosts', (string) $uri->withScheme('mailto'));
	}

	public function testRelativePathWithAnAuthorityGainsASlash()
	{
		$uri = (new TResourceUri('http://example.com'))->withPath('relative/path');
		self::assertSame('relative/path', $uri->getPath());
		self::assertSame('http://example.com/relative/path', (string) $uri);
	}
}
