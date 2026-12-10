<?php

namespace Prado\Test\Unit\IO\HttpClient;

use Prado\Caching\TCache;
use Prado\IO\Http\TRequest;
use Prado\IO\Http\TResponse;
use Prado\IO\HttpClient\TCachedHttpClient;
use Prado\IO\Stream\TPumpStream;
use Prado\Test\Unit\Harness\IO\TTestHttpClient;
use Prado\Test\Unit\PradoUnit;
use Psr\Http\Client\ClientInterface;

/**
 * An in-memory cache that records each stored time to live.
 */
class TCachedHttpClientTestCache extends TCache
{
	public array $store = [];

	public array $ttls = [];

	protected function getValue($key)
	{
		return $this->store[$key] ?? false;
	}

	protected function setValue($key, $value, $expire)
	{
		$this->store[$key] = $value;
		$this->ttls[$key] = $expire;
		return true;
	}

	protected function addValue($key, $value, $expire)
	{
		return isset($this->store[$key]) ? false : $this->setValue($key, $value, $expire);
	}

	protected function deleteValue($key)
	{
		unset($this->store[$key]);
		return true;
	}

	protected function flushValues()
	{
		$this->store = [];
		return true;
	}
}

/**
 * A caching client whose cache key includes no request header unless a response varies on it.
 */
class TCachedHttpClientTestNoKeyHeaders extends TCachedHttpClient
{
	public const KEY_HEADERS = [];
}

class TCachedHttpClientTest extends \PHPUnit\Framework\TestCase
{
	private TTestHttpClient $inner;

	private TCachedHttpClientTestCache $cache;

	private TCachedHttpClient $client;

	protected function setUp(): void
	{
		$this->inner = new TTestHttpClient();
		$this->cache = new TCachedHttpClientTestCache();
		$this->client = new TCachedHttpClient($this->inner, $this->cache, 300);
	}

	private function get(string $uri = 'http://a.test/r', array $headers = []): string
	{
		return (string) $this->client->sendRequest(new TRequest('GET', $uri, $headers))->getBody();
	}

	public function testImplementsPsr18AndExposesItsParts(): void
	{
		self::assertInstanceOf(ClientInterface::class, $this->client);
		self::assertSame($this->inner, $this->client->getInner());
		self::assertSame($this->cache, $this->client->getCache());
		self::assertSame(300, $this->client->getTtl());
	}

	public function testCachesASuccessfulGet(): void
	{
		$this->inner->responses[] = new TResponse(200, ['X-A' => 'a'], 'first');
		self::assertSame('first', $this->get());
		$cached = $this->client->sendRequest(new TRequest('GET', 'http://a.test/r'));
		self::assertSame('first', (string) $cached->getBody());
		self::assertSame(['a'], $cached->getHeader('X-A'));
		self::assertCount(1, $this->inner->calls);
		self::assertNotSame($cached->getBody(), $this->client->sendRequest(new TRequest('GET', 'http://a.test/r'))->getBody(), 'Each hit has its own body stream');
	}

	public function testOtherMethodsPassThrough(): void
	{
		$this->client->sendRequest(new TRequest('POST', 'http://a.test/r', [], 'x'));
		$this->client->sendRequest(new TRequest('POST', 'http://a.test/r', [], 'x'));
		self::assertCount(2, $this->inner->calls);
		self::assertSame([], $this->cache->store);
	}

	public function testErrorResponsesAreNotStored(): void
	{
		$this->inner->responses = [new TResponse(500, [], 'err'), new TResponse(200, [], 'ok')];
		self::assertSame('err', $this->get());
		self::assertSame('ok', $this->get());
	}

	public static function provideUncacheableResponses(): array
	{
		return [
			'no-store' => [['Cache-Control' => 'no-store']],
			'no-cache' => [['Cache-Control' => 'public, no-cache']],
			'max-age 0' => [['Cache-Control' => 'max-age=0']],
			'vary star' => [['Vary' => '*']],
		];
	}

	/**
	 * @dataProvider provideUncacheableResponses
	 */
	public function testUncacheableResponsesAreNotStored(array $headers): void
	{
		$this->inner->responses = [new TResponse(200, $headers, 'one'), new TResponse(200, [], 'two')];
		self::assertSame('one', $this->get());
		self::assertSame('two', $this->get());
	}

	public function testRequestNoCacheBypassesTheCache(): void
	{
		$this->inner->responses = [new TResponse(200, [], 'one'), new TResponse(200, [], 'two')];
		$this->get();
		self::assertSame('two', $this->get('http://a.test/r', ['Cache-Control' => 'no-cache']));
	}

	public function testMaxAgeShortensTheTtl(): void
	{
		$this->inner->responses[] = new TResponse(200, ['Cache-Control' => 'public, max-age=60'], 'x');
		$this->get();
		self::assertContains(60, $this->cache->ttls);
		$this->inner->responses[] = new TResponse(200, ['Cache-Control' => 'max-age=9999'], 'y');
		$this->get('http://a.test/other');
		self::assertContains(300, $this->cache->ttls);
	}

	public function testVaryHeadersSeparateVariants(): void
	{
		$this->inner->responses = [
			new TResponse(200, ['Vary' => 'Accept-Language'], 'english'),
			new TResponse(200, ['Vary' => 'Accept-Language'], 'french'),
		];
		self::assertSame('english', $this->get('http://a.test/r', ['Accept-Language' => 'en']));
		self::assertSame('french', $this->get('http://a.test/r', ['Accept-Language' => 'fr']));
		self::assertSame('english', $this->get('http://a.test/r', ['Accept-Language' => 'en']));
		self::assertCount(2, $this->inner->calls);
	}

	public function testCredentialsAlwaysSeparateVariants(): void
	{
		$this->inner->responses = [new TResponse(200, [], 'alice'), new TResponse(200, [], 'bob')];
		self::assertSame('alice', $this->get('http://a.test/me', ['Authorization' => 'Bearer a']));
		self::assertSame('bob', $this->get('http://a.test/me', ['Authorization' => 'Bearer b']));
		self::assertSame('alice', $this->get('http://a.test/me', ['Authorization' => 'Bearer a']));
	}

	public function testInvalidate(): void
	{
		$this->inner->responses = [new TResponse(200, [], 'one'), new TResponse(200, [], 'two')];
		$this->get();
		$this->client->invalidate('get', 'http://a.test/r');
		self::assertSame('two', $this->get());
	}

	public function testPartialContentIsNotStored(): void
	{
		$this->inner->responses = [new TResponse(206, ['Cache-Control' => 'max-age=60'], 'part'), new TResponse(200, [], 'full body')];
		self::assertSame('part', $this->get());
		self::assertSame([], $this->cache->store);
		self::assertSame('full body', $this->get());
	}

	public function testRangeRequestBypassesTheCache(): void
	{
		$this->inner->responses = [new TResponse(200, [], 'full body'), new TResponse(200, [], 'whole')];
		self::assertSame('full body', $this->get());
		self::assertSame('whole', $this->get('http://a.test/r', ['Range' => 'bytes=0-3']));
		self::assertCount(2, $this->inner->calls);
		self::assertSame('full body', $this->get(), 'The stored response is not replaced');
	}

	public function testMaxBodySizeDefaultsAndClamps(): void
	{
		self::assertSame(TCachedHttpClient::DEFAULT_MAX_BODY_SIZE, $this->client->getMaxBodySize());
		self::assertSame($this->client, $this->client->setMaxBodySize('10'));
		self::assertSame(10, $this->client->getMaxBodySize());
		$this->client->setMaxBodySize(-5);
		self::assertSame(0, $this->client->getMaxBodySize());
	}

	public function testBodyAtMaxBodySizeIsStored(): void
	{
		$this->client->setMaxBodySize(4);
		$this->inner->responses = [new TResponse(200, [], 'abcd'), new TResponse(200, [], 'other')];
		self::assertSame('abcd', $this->get());
		self::assertSame('abcd', $this->get());
		self::assertCount(1, $this->inner->calls);
	}

	public function testBodyOverMaxBodySizeIsReturnedWholeAndNotStored(): void
	{
		$this->client->setMaxBodySize(4);
		$this->inner->responses = [new TResponse(200, [], 'abcde'), new TResponse(200, [], 'other')];
		self::assertSame('abcde', $this->get());
		self::assertSame([], $this->cache->store);
		self::assertSame('other', $this->get());
	}

	public function testUnseekableBodyOverMaxBodySizeIsReturnedWhole(): void
	{
		$this->client->setMaxBodySize(4);
		$parts = ['ab', 'cd', 'ef', 'gh'];
		$body = new TPumpStream(static function () use (&$parts) {
			return array_shift($parts) ?? false;
		});
		$this->inner->responses = [new TResponse(200, [], $body)];
		self::assertSame('abcdefgh', $this->get());
		self::assertSame([], $this->cache->store);
	}

	public function testUnseekableBodyWithinMaxBodySizeIsStored(): void
	{
		$parts = ['ab', 'cd'];
		$body = new TPumpStream(static function () use (&$parts) {
			return array_shift($parts) ?? false;
		});
		$this->inner->responses = [new TResponse(200, [], $body)];
		self::assertSame('abcd', $this->get());
		self::assertSame('abcd', $this->get());
		self::assertCount(1, $this->inner->calls);
	}

	public function testMaxBodySizeZeroStoresAnyBody(): void
	{
		$this->client->setMaxBodySize(0);
		$this->inner->responses = [new TResponse(200, [], str_repeat('x', 100))];
		$this->get();
		self::assertSame(str_repeat('x', 100), $this->get());
		self::assertCount(1, $this->inner->calls);
	}

	public function testNoCredentialHeadersSharesResponsesAcrossCredentials(): void
	{
		$this->client->setCredentialHeaders([]);
		$this->inner->responses = [new TResponse(200, [], 'shared')];
		$this->get('http://a.test/r', ['Authorization' => 'Bearer a']);
		self::assertSame('shared', $this->get('http://a.test/r', ['Authorization' => 'Bearer b']));
		self::assertCount(1, $this->inner->calls);
	}

	public function testProxyAuthorizationSeparatesVariants(): void
	{
		$this->inner->responses = [new TResponse(200, [], 'alice'), new TResponse(200, [], 'anonymous')];
		self::assertSame('alice', $this->get('http://a.test/p', ['Proxy-Authorization' => 'Basic YTpw']));
		self::assertSame('anonymous', $this->get('http://a.test/p'));
		self::assertSame('alice', $this->get('http://a.test/p', ['Proxy-Authorization' => 'Basic YTpw']));
		self::assertCount(2, $this->inner->calls);
	}

	public function testAddedCredentialHeaderSeparatesVariants(): void
	{
		$this->client->setCredentialHeaders([...TCachedHttpClient::DEFAULT_CREDENTIAL_HEADERS, 'X-API-KEY']);
		$this->inner->responses = [new TResponse(200, [], 'alice'), new TResponse(200, [], 'bob'), new TResponse(200, [], 'anonymous')];
		self::assertSame('alice', $this->get('http://a.test/me', ['X-Api-Key' => 'k-alice']));
		self::assertSame('bob', $this->get('http://a.test/me', ['X-Api-Key' => 'k-bob']));
		self::assertSame('anonymous', $this->get('http://a.test/me'));
		self::assertSame('alice', $this->get('http://a.test/me', ['x-api-key' => 'k-alice']));
		self::assertCount(3, $this->inner->calls);
	}

	public function testCredentialHeadersDefaultAndForms(): void
	{
		self::assertSame(['Authorization', 'Cookie', 'Proxy-Authorization'], $this->client->getCredentialHeaders());
		self::assertSame($this->client, $this->client->setCredentialHeaders(' Authorization , X-Api-Key,,'));
		self::assertSame(['Authorization', 'X-Api-Key'], $this->client->getCredentialHeaders());
		self::assertSame(['Cookie'], $this->client->setCredentialHeaders([' Cookie ', ''])->getCredentialHeaders());
		self::assertSame([], $this->client->setCredentialHeaders('')->getCredentialHeaders());
	}

	public function testNoKeyHeadersSharesResponsesAcrossCredentials(): void
	{
		$client = new TCachedHttpClientTestNoKeyHeaders($this->inner, $this->cache, 300);
		$this->inner->responses = [new TResponse(200, [], 'shared')];
		$client->sendRequest(new TRequest('GET', 'http://a.test/r', ['Authorization' => 'Bearer a']));
		self::assertSame('shared', (string) $client->sendRequest(new TRequest('GET', 'http://a.test/r', ['Authorization' => 'Bearer b']))->getBody());
		self::assertCount(1, $this->inner->calls);
	}

	public function testVaryWithAnEmptyNameIsIgnored(): void
	{
		$this->inner->responses = [new TResponse(200, ['Vary' => ', Accept'], 'v')];
		$this->get('http://a.test/r', ['Accept' => 'text/plain']);
		self::assertSame('v', $this->get('http://a.test/r', ['Accept' => 'text/plain']));
		self::assertCount(1, $this->inner->calls);
		self::assertSame([], PradoUnit::invoke($this->client, 'getVaryNames', new TResponse(200, ['Vary' => ''])));
	}
}
