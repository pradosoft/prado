<?php

namespace Prado\Test\Unit\IO\HttpClient;

use Prado\Exceptions\TConfigurationException;
use Prado\IO\Async\TAsync;
use Prado\IO\Http\TRequest;
use Prado\IO\Http\TResponse;
use Prado\IO\HttpClient\IHttpHandler;
use Prado\IO\HttpClient\TCurlHttpHandler;
use Prado\IO\HttpClient\TCurlMultiHttpHandler;
use Prado\IO\HttpClient\THttpClient;
use Prado\IO\HttpClient\THttpClientEventParameter;
use Prado\IO\HttpClient\THttpClientException;
use Prado\IO\HttpClient\THttpClientOption;
use Prado\IO\HttpClient\THttpNetworkException;
use Prado\IO\HttpClient\THttpRequestException;
use Prado\IO\HttpClient\THttpResponseException;
use Prado\IO\HttpClient\TSocketHttpHandler;
use Prado\IO\Stream\TNoSeekStream;
use Prado\IO\Stream\TPumpStream;
use Prado\IO\TResourceUri;
use Prado\IO\Socket\TSocketStream;
use Prado\IO\TStream;
use Prado\Prado;
use Prado\Test\Unit\PradoUnit;
use Prado\TComponent;
use Prado\Util\TBehavior;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * A handler that records requests and answers from a queue.
 */
class THttpClientTestHandler extends TComponent implements IHttpHandler
{
	/** @var RequestInterface[] */
	public array $requests = [];

	/** @var array<int, array<string, mixed>> */
	public array $options = [];

	/** @var array<ResponseInterface|\Throwable> */
	public array $queue = [];

	public static function getIsAvailable(): bool
	{
		return true;
	}

	public function handle(RequestInterface $request, array $options = []): ResponseInterface
	{
		$this->requests[] = $request;
		$this->options[] = $options;
		$next = array_shift($this->queue) ?? new TResponse(200);
		if ($next instanceof \Throwable) {
			throw $next;
		}
		return $next;
	}
}

/**
 * Exposes the URI resolution of THttpClient.
 */
class THttpClientTestResolver extends THttpClient
{
	public function pubResolveUri(string $base, string $reference): string
	{
		return (string) $this->resolveUri(new TResourceUri($base), $reference);
	}
}

/**
 * A behavior that adds a header before sending and one to the response.
 */
class THttpClientTestBehavior extends TBehavior
{
	public function dyBeforeSend(RequestInterface $request, array $options, $chain)
	{
		return $chain->dyBeforeSend($request->withHeader('X-Behavior', 'before'), $options);
	}

	public function dyAfterResponse(ResponseInterface $response, RequestInterface $request, array $options, $chain)
	{
		return $chain->dyAfterResponse($response->withHeader('X-Behavior', 'after'), $request, $options);
	}
}

/**
 * A handler that cannot run on this PHP.
 */
class THttpClientTestUnavailableHandler extends THttpClientTestHandler
{
	public static function getIsAvailable(): bool
	{
		return false;
	}
}

/**
 * A client whose handler lists hold only an unavailable handler.
 */
class THttpClientTestNoHandlerClient extends THttpClient
{
	public const HANDLERS = [THttpClientTestUnavailableHandler::class];

	public const ASYNC_HANDLERS = [THttpClientTestUnavailableHandler::class];
}

/**
 * A client with no handler class to choose from.
 */
class THttpClientTestEmptyHandlerClient extends THttpClient
{
	public const HANDLERS = [];

	public const ASYNC_HANDLERS = [];
}

class THttpClientTest extends \PHPUnit\Framework\TestCase
{
	use HttpServerTestTrait;

	public static function setUpBeforeClass(): void
	{
		self::startHttpServer();
	}

	public static function tearDownAfterClass(): void
	{
		self::stopHttpServer();
	}

	private function client(array $queue = []): array
	{
		$handler = new THttpClientTestHandler();
		$handler->queue = $queue;
		$client = new THttpClient();
		$client->setHandler($handler);
		return [$client, $handler];
	}

	private function redirect(int $status, string $location): TResponse
	{
		return new TResponse($status, ['Location' => $location]);
	}

	public function testImplementsPsr18(): void
	{
		self::assertInstanceOf(ClientInterface::class, new THttpClient());
		self::assertTrue(THttpClient::getHasAvailableHandler());
	}

	public function testDefaults(): void
	{
		$client = new THttpClient();
		self::assertNull($client->getHandler());
		self::assertSame(30.0, $client->getTimeout());
		self::assertSame(10.0, $client->getConnectTimeout());
		self::assertTrue($client->getFollowRedirects());
		self::assertSame(5, $client->getMaxRedirects());
		self::assertTrue($client->getVerify());
		self::assertSame('1.2', $client->getMinTlsVersion());
		self::assertTrue($client->getDecodeContent());
		self::assertFalse($client->getHttpErrors());
		self::assertSame(['User-Agent' => 'Prado/' . Prado::getVersion()], $client->getHeaders());
		self::assertNull($client->getBaseUri());
		self::assertSame(['Authorization', 'Cookie', 'Proxy-Authorization'], $client->getCredentialHeaders());
	}

	public function testPropertySetters(): void
	{
		$client = (new THttpClient())
			->setTimeout('2.5')->setConnectTimeout(-1)->setFollowRedirects('false')
			->setMaxRedirects(-3)->setVerify('false')->setDecodeContent('off')->setHttpErrors('true')
			->setHeaders([])->setBaseUri('https://api.test/v1/');
		self::assertSame(2.5, $client->getTimeout());
		self::assertSame(0.0, $client->getConnectTimeout());
		self::assertFalse($client->getFollowRedirects());
		self::assertSame(0, $client->getMaxRedirects());
		self::assertFalse($client->getVerify());
		self::assertFalse($client->getDecodeContent());
		self::assertTrue($client->getHttpErrors());
		self::assertSame([], $client->getHeaders());
		self::assertSame('https://api.test/v1/', (string) $client->getBaseUri());
		self::assertSame('/etc/ca.pem', $client->setVerify('/etc/ca.pem')->getVerify());
	}

	public function testSetHandlerByClassName(): void
	{
		$client = new THttpClient();
		$client->setHandler(TSocketHttpHandler::class);
		self::assertInstanceOf(TSocketHttpHandler::class, $client->getHandler());
		$this->expectException(TConfigurationException::class);
		$client->setHandler(\stdClass::class);
	}

	public function testMinTlsVersionReachesTheHandler(): void
	{
		[$client, $handler] = $this->client();
		self::assertSame($client, $client->setMinTlsVersion('TLSv1.3'));
		self::assertSame('1.3', $client->getMinTlsVersion());
		$client->sendRequest(new TRequest('GET', 'https://a.test/'));
		self::assertSame('1.3', $handler->options[0][THttpClientOption::MIN_TLS_VERSION]);
		$client->send(new TRequest('GET', 'https://a.test/'), [THttpClientOption::MIN_TLS_VERSION => '1.2']);
		self::assertSame('1.2', $handler->options[1][THttpClientOption::MIN_TLS_VERSION]);
		try {
			$client->setMinTlsVersion('1.4');
			self::fail('An unknown TLS version must throw');
		} catch (\Prado\Exceptions\TInvalidDataValueException $e) {
			self::assertSame('tlsversion_invalid', $e->getErrorCode());
		}
		self::assertSame('1.3', $client->getMinTlsVersion());
	}

	public function testOptionsReachTheHandler(): void
	{
		[$client, $handler] = $this->client();
		$client->setTimeout(3)->setVerify(false);
		$client->sendRequest(new TRequest('GET', 'http://a.test/'));
		self::assertSame(3.0, $handler->options[0][THttpClientOption::TIMEOUT]);
		self::assertFalse($handler->options[0][THttpClientOption::VERIFY]);
		self::assertSame('1.2', $handler->options[0][THttpClientOption::MIN_TLS_VERSION]);
		$client->send(new TRequest('GET', 'http://a.test/'), [THttpClientOption::TIMEOUT => 1.0]);
		self::assertSame(1.0, $handler->options[1][THttpClientOption::TIMEOUT]);
	}

	public function testDefaultHeadersAreAddedWhenAbsent(): void
	{
		[$client, $handler] = $this->client();
		$client->setHeaders(['User-Agent' => 'Test/1', 'X-Default' => 'd']);
		$client->sendRequest(new TRequest('GET', 'http://a.test/', ['x-default' => 'mine']));
		self::assertSame('Test/1', $handler->requests[0]->getHeaderLine('User-Agent'));
		self::assertSame('mine', $handler->requests[0]->getHeaderLine('X-Default'));
	}

	public function testSendRequestNeverThrowsForErrorStatus(): void
	{
		[$client] = $this->client([new TResponse(500)]);
		$client->setHttpErrors(true);
		self::assertSame(500, $client->sendRequest(new TRequest('GET', 'http://a.test/'))->getStatusCode());
	}

	public function testHttpErrorsThrowResponseException(): void
	{
		[$client] = $this->client([new TResponse(404)]);
		try {
			$client->send(new TRequest('GET', 'http://a.test/x'), [THttpClientOption::HTTP_ERRORS => true]);
			self::fail('An error response throws.');
		} catch (THttpResponseException $e) {
			self::assertSame(404, $e->getStatusCode());
			self::assertSame(404, $e->getCode());
			self::assertSame('http://a.test/x', (string) $e->getRequest()->getUri());
		}
	}

	public function testFollowsRedirectWithGet(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, '/next'), new TResponse(200, [], 'done')]);
		$response = $client->sendRequest(new TRequest('GET', 'http://a.test/start'));
		self::assertSame('done', (string) $response->getBody());
		self::assertSame('http://a.test/next', (string) $handler->requests[1]->getUri());
		self::assertSame('a.test', $handler->requests[1]->getHeaderLine('Host'));
	}

	public function testSeeOtherTurnsPostIntoGetWithoutBody(): void
	{
		[$client, $handler] = $this->client([$this->redirect(303, '/result'), new TResponse(200)]);
		$client->sendRequest(new TRequest('POST', 'http://a.test/form', ['Content-Type' => 'text/plain'], 'data'));
		self::assertSame('GET', $handler->requests[1]->getMethod());
		self::assertSame('', (string) $handler->requests[1]->getBody());
		self::assertFalse($handler->requests[1]->hasHeader('Content-Type'));
	}

	public function testFoundTurnsPostIntoGet(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, '/x'), new TResponse(200)]);
		$client->sendRequest(new TRequest('POST', 'http://a.test/', [], 'data'));
		self::assertSame('GET', $handler->requests[1]->getMethod());
	}

	public function testHeadStaysHeadOnSeeOther(): void
	{
		[$client, $handler] = $this->client([$this->redirect(303, '/x'), new TResponse(200)]);
		$client->sendRequest(new TRequest('HEAD', 'http://a.test/'));
		self::assertSame('HEAD', $handler->requests[1]->getMethod());
	}

	public static function providePreservingRedirects(): array
	{
		return [[307], [308]];
	}

	/**
	 * @dataProvider providePreservingRedirects
	 */
	public function testTemporaryAndPermanentRedirectsResendMethodAndBody(int $status): void
	{
		$handler = new THttpClientTestHandler();
		$handler->queue = [$this->redirect($status, '/again'), new TResponse(200)];
		$client = (new THttpClient())->setHandler($handler);
		$request = new TRequest('PUT', 'http://a.test/', [], 'payload');
		$request->getBody()->getContents();
		$client->sendRequest($request);
		self::assertSame('PUT', $handler->requests[1]->getMethod());
		self::assertSame('payload', $handler->requests[1]->getBody()->getContents());
	}

	public function testUnrewindableBodyCannotBeResent(): void
	{
		$parts = ['sent once'];
		$body = new TPumpStream(static function () use (&$parts) {
			return array_shift($parts) ?? false;
		});
		$body->getContents();
		[$client] = $this->client([$this->redirect(307, '/again')]);
		$this->expectException(THttpRequestException::class);
		$client->sendRequest(new TRequest('POST', 'http://a.test/', [], $body));
	}

	public function testCrossHostRedirectDropsCredentials(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, 'https://other.test/landing'), new TResponse(200)]);
		$client->sendRequest(new TRequest('GET', 'http://a.test/', ['Authorization' => 'Bearer s', 'Cookie' => 'c=1', 'Proxy-Authorization' => 'Basic cDpw', 'X-Keep' => 'k']));
		$next = $handler->requests[1];
		self::assertSame('https://other.test/landing', (string) $next->getUri());
		self::assertFalse($next->hasHeader('Authorization'));
		self::assertFalse($next->hasHeader('Cookie'));
		self::assertFalse($next->hasHeader('Proxy-Authorization'));
		self::assertSame('k', $next->getHeaderLine('X-Keep'));
		self::assertSame('other.test', $next->getHeaderLine('Host'));
	}

	public function testSameOriginRedirectKeepsCredentials(): void
	{
		[$client, $handler] = $this->client([$this->redirect(301, '/moved'), new TResponse(200)]);
		$client->sendRequest(new TRequest('GET', 'http://a.test/', ['Authorization' => 'Bearer s', 'Proxy-Authorization' => 'Basic cDpw']));
		self::assertSame('Bearer s', $handler->requests[1]->getHeaderLine('Authorization'));
		self::assertSame('Basic cDpw', $handler->requests[1]->getHeaderLine('Proxy-Authorization'));
	}

	public function testCrossHostRedirectDropsAddedCredentialHeaders(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, '/same'), $this->redirect(302, 'https://other.test/'), new TResponse(200)]);
		$client->setCredentialHeaders([...THttpClient::DEFAULT_CREDENTIAL_HEADERS, 'X-Api-Key']);
		$client->sendRequest(new TRequest('GET', 'http://a.test/', ['X-Api-Key' => 'k1', 'Authorization' => 'Bearer s']));
		self::assertSame('k1', $handler->requests[1]->getHeaderLine('X-Api-Key'));
		self::assertFalse($handler->requests[2]->hasHeader('X-Api-Key'));
		self::assertFalse($handler->requests[2]->hasHeader('Authorization'));
	}

	public function testCredentialHeadersReplaceTheDefault(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, 'https://other.test/'), new TResponse(200)]);
		$client->setCredentialHeaders('x-api-key');
		$client->sendRequest(new TRequest('GET', 'http://a.test/', ['X-Api-Key' => 'k1', 'Authorization' => 'Bearer s']));
		self::assertFalse($handler->requests[1]->hasHeader('X-Api-Key'));
		self::assertSame('Bearer s', $handler->requests[1]->getHeaderLine('Authorization'));
	}

	public function testSetCredentialHeadersForms(): void
	{
		$client = new THttpClient();
		self::assertSame($client, $client->setCredentialHeaders(' Authorization , X-Api-Key,,'));
		self::assertSame(['Authorization', 'X-Api-Key'], $client->getCredentialHeaders());
		self::assertSame(['Cookie'], $client->setCredentialHeaders([' Cookie ', ''])->getCredentialHeaders());
		self::assertSame([], $client->setCredentialHeaders('')->getCredentialHeaders());
		self::assertSame([], $client->setCredentialHeaders([])->getCredentialHeaders());
	}

	public function testRedirectToUnsupportedSchemeIsNotFollowed(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, 'file:///etc/passwd')]);
		$response = $client->sendRequest(new TRequest('GET', 'http://a.test/'));
		self::assertSame(302, $response->getStatusCode());
		self::assertCount(1, $handler->requests);
	}

	public function testRedirectWithoutLocationIsReturned(): void
	{
		[$client, $handler] = $this->client([new TResponse(302)]);
		self::assertSame(302, $client->sendRequest(new TRequest('GET', 'http://a.test/'))->getStatusCode());
		self::assertCount(1, $handler->requests);
	}

	public function testFollowRedirectsOff(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, '/x')]);
		$client->setFollowRedirects(false);
		self::assertSame(302, $client->sendRequest(new TRequest('GET', 'http://a.test/'))->getStatusCode());
		self::assertCount(1, $handler->requests);
	}

	public function testTooManyRedirects(): void
	{
		[$client, $handler] = $this->client(array_fill(0, 10, $this->redirect(302, '/loop')));
		$client->setMaxRedirects(2);
		try {
			$client->sendRequest(new TRequest('GET', 'http://a.test/'));
			self::fail('The chain is too long.');
		} catch (THttpRequestException $e) {
			self::assertCount(3, $handler->requests);
		}
	}

	public function testRequestBuildsJsonBody(): void
	{
		[$client, $handler] = $this->client();
		$client->request('POST', 'http://a.test/items', [THttpClientOption::JSON => ['a' => 1, 'path' => '/x']]);
		$request = $handler->requests[0];
		self::assertSame('{"a":1,"path":"/x"}', (string) $request->getBody());
		self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
	}

	public function testRequestBuildsFormBodyAndQuery(): void
	{
		[$client, $handler] = $this->client();
		$client->request('POST', 'http://a.test/form?old=1', [
			THttpClientOption::FORM_PARAMS => ['a' => 'b c'],
			THttpClientOption::QUERY => ['q' => 'x y'],
			THttpClientOption::HEADERS => ['content-type' => 'application/x-custom'],
		]);
		$request = $handler->requests[0];
		self::assertSame('a=b+c', (string) $request->getBody());
		self::assertSame('application/x-custom', $request->getHeaderLine('Content-Type'));
		self::assertSame('q=x%20y', $request->getUri()->getQuery());
	}

	public function testRequestResolvesAgainstBaseUri(): void
	{
		[$client, $handler] = $this->client();
		$client->setBaseUri('https://api.test/v1/');
		$client->request('GET', 'users/7', [THttpClientOption::BODY => 'raw']);
		self::assertSame('https://api.test/v1/users/7', (string) $handler->requests[0]->getUri());
		self::assertSame('raw', (string) $handler->requests[0]->getBody());
		$client->request('GET', 'http://other.test/x');
		self::assertSame('http://other.test/x', (string) $handler->requests[1]->getUri());
	}

	public static function provideRfc3986Resolution(): array
	{
		// RFC 3986 section 5.4, base http://a/b/c/d;p?q
		return [
			['g', 'http://a/b/c/g'], ['./g', 'http://a/b/c/g'], ['g/', 'http://a/b/c/g/'], ['/g', 'http://a/g'],
			['//g', 'http://g'], ['?y', 'http://a/b/c/d;p?y'], ['g?y', 'http://a/b/c/g?y'], ['#s', 'http://a/b/c/d;p?q#s'],
			['g#s', 'http://a/b/c/g#s'], [';x', 'http://a/b/c/;x'], ['', 'http://a/b/c/d;p?q'], ['.', 'http://a/b/c/'],
			['./', 'http://a/b/c/'], ['..', 'http://a/b/'], ['../', 'http://a/b/'], ['../g', 'http://a/b/g'],
			['../..', 'http://a/'], ['../../g', 'http://a/g'], ['../../../g', 'http://a/g'], ['/./g', 'http://a/g'],
			['/../g', 'http://a/g'], ['g.', 'http://a/b/c/g.'], ['..g', 'http://a/b/c/..g'], ['./../g', 'http://a/b/g'],
			['g/./h', 'http://a/b/c/g/h'], ['g/../h', 'http://a/b/c/h'], ['https://x.test/a/../b', 'https://x.test/b'],
		];
	}

	/**
	 * @dataProvider provideRfc3986Resolution
	 */
	public function testResolveUri(string $reference, string $expected): void
	{
		self::assertSame($expected, (new THttpClientTestResolver())->pubResolveUri('http://a/b/c/d;p?q', $reference));
	}

	public function testBehaviorsFilterRequestAndResponse(): void
	{
		[$client, $handler] = $this->client();
		$client->attachBehavior('test', new THttpClientTestBehavior());
		$response = $client->sendRequest(new TRequest('GET', 'http://a.test/'));
		self::assertSame('before', $handler->requests[0]->getHeaderLine('X-Behavior'));
		self::assertSame('after', $response->getHeaderLine('X-Behavior'));
	}

	public function testEventsAreRaised(): void
	{
		[$client] = $this->client([new TResponse(201), new THttpNetworkException(new TRequest('GET', 'http://a.test/'), 'httpclient_transport_error', 7, 'refused')]);
		$events = [];
		$client->attachEventHandler('OnBeforeSend', function ($sender, THttpClientEventParameter $param) use (&$events) {
			$events[] = 'before:' . $param->getRequest()->getMethod();
		});
		$client->attachEventHandler('OnResponse', function ($sender, THttpClientEventParameter $param) use (&$events) {
			$events[] = 'response:' . $param->getResponse()->getStatusCode();
		});
		$client->attachEventHandler('OnError', function ($sender, THttpClientEventParameter $param) use (&$events) {
			$events[] = 'error:' . get_class($param->getException());
		});
		$client->sendRequest(new TRequest('GET', 'http://a.test/'));
		try {
			$client->sendRequest(new TRequest('DELETE', 'http://a.test/'));
		} catch (THttpNetworkException $e) {
		}
		self::assertSame(['before:GET', 'response:201', 'before:DELETE', 'error:' . THttpNetworkException::class], $events);
	}

	public function testHandlerChoiceFollowsTheFiber(): void
	{
		$client = new THttpClient();
		$method = new \ReflectionMethod($client, 'resolveHandler');
		$main = $method->invoke($client);
		$inFiber = TAsync::run(fn () => $method->invoke($client))->await();
		if (TCurlHttpHandler::getIsAvailable()) {
			self::assertInstanceOf(TCurlHttpHandler::class, $main);
			self::assertNotInstanceOf(TCurlMultiHttpHandler::class, $main);
			self::assertInstanceOf(TCurlMultiHttpHandler::class, $inFiber);
		} else {
			self::assertInstanceOf(TSocketHttpHandler::class, $main);
			self::assertInstanceOf(TSocketHttpHandler::class, $inFiber);
		}
		self::assertSame($main, $method->invoke($client), 'A handler class is created once per client');
	}

	public function testLiveRedirectAndAsync(): void
	{
		$this->requireRunningHttpServer();
		$client = new THttpClient();
		$echo = json_decode((string) $client->request('POST', self::url('/redirect?status=303'), [THttpClientOption::BODY => 'x'])->getBody(), true);
		self::assertSame('GET', $echo['method']);
		self::assertStringStartsWith('Prado/', $echo['headers']['User-Agent']);

		[$a, $b] = TAsync::all([
			$client->requestAsync('GET', self::url('/')),
			$client->sendAsync(new TRequest('GET', self::url('/status/204'))),
		])->await();
		self::assertSame('hello', (string) $a->getBody());
		self::assertSame(204, $b->getStatusCode());
	}

	public function testLiveRedirectLoopStops(): void
	{
		$this->requireRunningHttpServer();
		$this->expectException(THttpRequestException::class);
		(new THttpClient())->setMaxRedirects(3)->sendRequest(new TRequest('GET', self::url('/redirect-loop')));
	}

	public function testLiveCrossHostRedirectDropsAuthorization(): void
	{
		$this->requireRunningHttpServer();
		$target = 'http://localhost:' . self::$serverPort . '/echo';
		$client = new THttpClient();
		$echo = json_decode((string) $client->request('GET', self::url('/redirect?to=' . rawurlencode($target)), [
			THttpClientOption::HEADERS => ['Authorization' => 'Bearer secret'],
		])->getBody(), true);
		self::assertArrayNotHasKey('Authorization', $echo['headers']);
	}

	public static function provideSinks(): array
	{
		return [
			'stream' => [fn () => TStream::fromTemp()],
			'resource' => [fn () => fopen('php://temp', 'w+b')],
		];
	}

	/**
	 * @dataProvider provideSinks
	 */
	public function testSinkReceivesOnlyTheFinalBodyOfARedirect(callable $factory): void
	{
		[$client] = $this->client();
		$client->setHandler(new TSocketHttpHandler());
		$this->requireRunningHttpServer();
		$sink = $factory();
		$response = $client->request('GET', self::url('/redirect?to=/&body=64'), [THttpClientOption::SINK => $sink]);
		self::assertSame('hello', (string) $response->getBody());
		if (is_resource($sink)) {
			rewind($sink);
			self::assertSame('hello', stream_get_contents($sink));
			fclose($sink);
		} else {
			self::assertSame($sink, $response->getBody());
		}
	}

	public function testSinkWithoutRedirectsReceivesTheBody(): void
	{
		[$client, $handler] = $this->client([new TResponse(302, ['Location' => '/x'], 'RRRR')]);
		$sink = TStream::fromTemp();
		$response = $client->send(new TRequest('GET', 'http://a.test/'), [THttpClientOption::SINK => $sink, THttpClientOption::ALLOW_REDIRECTS => false]);
		self::assertSame($sink, $handler->options[0][THttpClientOption::SINK], 'Without redirects the handler writes to the sink itself');
		self::assertSame(302, $response->getStatusCode());
	}

	public function testSinkCopyKeepsTheSinkPosition(): void
	{
		[$client, $handler] = $this->client([new TResponse(200, [], 'body')]);
		$sink = TStream::fromTemp();
		$sink->write('prefix-');
		$response = $client->send(new TRequest('GET', 'http://a.test/'), [THttpClientOption::SINK => $sink]);
		self::assertNull($handler->options[0][THttpClientOption::SINK], 'Each hop is read into its own stream');
		self::assertSame('prefix-body', (string) $response->getBody());
	}

	public function testNoAvailableHandler(): void
	{
		self::assertFalse(THttpClientTestNoHandlerClient::getHasAvailableHandler());
		$this->expectException(THttpClientException::class);
		(new THttpClientTestNoHandlerClient())->sendRequest(new TRequest('GET', 'http://a.test/'));
	}

	public function testRedirectToAnUnparsableLocationIsReturned(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, 'http://a b/')]);
		self::assertSame(302, $client->sendRequest(new TRequest('GET', 'http://a.test/'))->getStatusCode());
		self::assertCount(1, $handler->requests);
	}

	public function testRedirectToAUriWithoutHostIsReturned(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, 'http:/path')]);
		self::assertSame(302, $client->sendRequest(new TRequest('GET', 'http://a.test/'))->getStatusCode());
		self::assertCount(1, $handler->requests);
	}

	public function testRedirectStatusWithoutFollowingIsReturned(): void
	{
		[$client, $handler] = $this->client([new TResponse(300, ['Location' => '/x'])]);
		self::assertSame(300, $client->sendRequest(new TRequest('GET', 'http://a.test/'))->getStatusCode());
	}

	public function testRedirectToAnotherPortDropsCredentials(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, 'http://a.test:8080/'), new TResponse()]);
		$client->sendRequest(new TRequest('GET', 'http://a.test/', ['Authorization' => 'Bearer x', 'Cookie' => 'c=1']));
		self::assertFalse($handler->requests[1]->hasHeader('Authorization'));
		self::assertFalse($handler->requests[1]->hasHeader('Cookie'));
	}

	public function testRedirectToAnotherSchemeDropsCredentials(): void
	{
		[$client, $handler] = $this->client([$this->redirect(302, 'https://a.test/'), new TResponse()]);
		$client->sendRequest(new TRequest('GET', 'http://a.test/', ['Authorization' => 'Bearer x']));
		self::assertFalse($handler->requests[1]->hasHeader('Authorization'));
	}

	public function testPermanentRedirectOfAPostKeepsAnUnreadBody(): void
	{
		[$client, $handler] = $this->client([$this->redirect(308, '/next'), new TResponse()]);
		$body = new TPumpStream(static fn () => false);
		$client->sendRequest(new TRequest('POST', 'http://a.test/', [], $body));
		self::assertSame('POST', $handler->requests[1]->getMethod());
	}

	public function testRequestWithAUriObjectAndAQueryString(): void
	{
		[$client, $handler] = $this->client();
		$client->request('GET', new TResourceUri('http://a.test/p'), [THttpClientOption::QUERY => 'a=1&b=2']);
		self::assertSame('http://a.test/p?a=1&b=2', (string) $handler->requests[0]->getUri());
	}

	public function testJsonKeepsAGivenContentType(): void
	{
		[$client, $handler] = $this->client();
		$client->request('POST', 'http://a.test/', [THttpClientOption::JSON => [1], THttpClientOption::HEADERS => ['X-A' => 'a', 'content-type' => 'application/vnd.test+json']]);
		self::assertSame('application/vnd.test+json', $handler->requests[0]->getHeaderLine('Content-Type'));
		self::assertSame('[1]', (string) $handler->requests[0]->getBody());
	}

	public function testRequestWithoutBodyOptions(): void
	{
		[$client, $handler] = $this->client();
		$client->request('GET', 'http://a.test/');
		self::assertSame('', (string) $handler->requests[0]->getBody());
	}

	public function testNoDefaultHeaders(): void
	{
		[$client, $handler] = $this->client();
		$client->setHeaders([]);
		$client->sendRequest(new TRequest('GET', 'http://a.test/'));
		self::assertFalse($handler->requests[0]->hasHeader('User-Agent'));
	}

	public function testSetVerifyKeepsAPathAndABoolean(): void
	{
		$client = new THttpClient();
		self::assertTrue($client->setVerify(true)->getVerify());
		self::assertSame('/ca', $client->setVerify('/ca')->getVerify());
	}

	public function testSetBaseUriForms(): void
	{
		$client = new THttpClient();
		$uri = new TResourceUri('http://a.test/');
		self::assertSame($uri, $client->setBaseUri($uri)->getBaseUri());
		self::assertNull($client->setBaseUri('')->getBaseUri());
		self::assertNull($client->setBaseUri('http://a.test/')->setBaseUri(null)->getBaseUri());
	}

	public function testHttpErrorsPassASuccess(): void
	{
		[$client] = $this->client([new TResponse(399)]);
		self::assertSame(399, $client->send(new TRequest('GET', 'http://a.test/'), [THttpClientOption::HTTP_ERRORS => true])->getStatusCode());
	}

	public function testEventParameterOptions(): void
	{
		$param = new THttpClientEventParameter(new TRequest('GET', 'http://a.test/'), ['k' => 'v']);
		self::assertSame(['k' => 'v'], $param->getOptions());
		self::assertNull($param->getResponse());
		self::assertNull($param->getException());
	}

	public function testSinkCopyToAnUnseekableSink(): void
	{
		[$client] = $this->client([new TResponse(200, [], 'body')]);
		$target = TStream::fromTemp();
		$sink = new TNoSeekStream($target);
		$response = $client->send(new TRequest('GET', 'http://a.test/'), [THttpClientOption::SINK => $sink]);
		self::assertSame($sink, $response->getBody());
		self::assertSame('body', (string) $target);
	}

	public static function provideMoreResolution(): array
	{
		return [
			'base without path' => ['http://a', 'g', 'http://a/g'],
			'base path without slash' => ['foo:bar', 'baz', 'foo:baz'],
			'empty reference with fragment and query mark' => ['http://a/b?q', '?', 'http://a/b'],
			'dot segments of an absolute reference' => ['http://a/b', 'http://x/./y/../z', 'http://x/z'],
			'relative dot-dot past the root' => ['foo:a/b', '../../c', 'foo:c'],
		];
	}

	/**
	 * @dataProvider provideMoreResolution
	 */
	public function testResolveMoreUris(string $base, string $reference, string $expected): void
	{
		self::assertSame($expected, (new THttpClientTestResolver())->pubResolveUri($base, $reference));
	}

	public static function provideVerifyWords(): array
	{
		return [
			['true', true], ['On', true], ['YES', true], ['1', true],
			['false', false], ['off', false], ['No', false], ['0', false], ['', false],
		];
	}

	/**
	 * @dataProvider provideVerifyWords
	 */
	public function testSetVerifyWords(string $word, bool $expected): void
	{
		self::assertSame($expected, (new THttpClient())->setVerify($word)->getVerify());
	}

	public function testRelativeReferenceAgainstARootlessPathWithAnAuthority(): void
	{
		$base = (new TResourceUri('http://a'))->withPath('dir');
		self::assertSame('http://a/g', (string) PradoUnit::invoke(new THttpClient(), 'resolveUri', $base, 'g'));
	}

	public function testEmptyHandlerLists(): void
	{
		self::assertFalse(THttpClientTestEmptyHandlerClient::getHasAvailableHandler());
		$client = new THttpClientTestEmptyHandlerClient();
		try {
			$client->sendRequest(new TRequest('GET', 'http://a.test/'));
			self::fail('No handler class is listed.');
		} catch (THttpClientException $e) {
			self::assertStringContainsString('No HTTP handler is available', $e->getMessage());
		}
		$this->expectException(THttpClientException::class);
		TAsync::run(fn () => $client->sendRequest(new TRequest('GET', 'http://a.test/')))->await();
	}

	public function testNoAvailableHandlerInAFiber(): void
	{
		$this->expectException(THttpClientException::class);
		TAsync::run(fn () => (new THttpClientTestNoHandlerClient())->sendRequest(new TRequest('GET', 'http://a.test/')))->await();
	}

	public function testDefaultHeaderTheRequestHasIsKept(): void
	{
		[$client, $handler] = $this->client();
		$client->setHeaders(['X-Default' => 'd']);
		$client->sendRequest(new TRequest('GET', 'http://a.test/', ['X-Default' => 'mine']));
		self::assertSame('mine', $handler->requests[0]->getHeaderLine('X-Default'));
	}

	public function testWithDefaultHeader(): void
	{
		$client = new THttpClient();
		self::assertSame(['Content-Type' => 'a/b'], PradoUnit::invoke($client, 'withDefaultHeader', [], 'Content-Type', 'a/b'));
		self::assertSame(['Accept' => 'x', 'Content-Type' => 'a/b'], PradoUnit::invoke($client, 'withDefaultHeader', ['Accept' => 'x'], 'Content-Type', 'a/b'));
		self::assertSame(['content-type' => 'x'], PradoUnit::invoke($client, 'withDefaultHeader', ['content-type' => 'x'], 'Content-Type', 'a/b'));
	}

	public function testSinkCopyToAnUnseekableResource(): void
	{
		[$client] = $this->client([new TResponse(200, [], 'body')]);
		[$writer, $reader] = TSocketStream::pair();
		try {
			$response = $client->send(new TRequest('GET', 'http://a.test/'), [THttpClientOption::SINK => $writer->getResource()]);
			self::assertFalse($response->getBody()->isSeekable());
			self::assertSame('body', fread($reader->getResource(), 4));
		} finally {
			$writer->close();
			$reader->close();
		}
	}
}
