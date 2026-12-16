<?php

/**
 * TCachedHttpClient class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\HttpClient;

use Prado\Caching\ICache;
use Prado\IO\Http\TResponse;
use Prado\IO\TStream;
use Prado\TComponent;
use Prado\TPropertyValue;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * TCachedHttpClient class.
 *
 * TCachedHttpClient is a PSR-18 {@see ClientInterface} that caches the responses of any
 * other PSR-18 client in an {@see ICache}.  It acts as a private cache:
 * ```php
 * $client = new TCachedHttpClient(new THttpClient(), $application->getCache(), 300);
 * $response = $client->sendRequest(new TRequest('GET', 'https://api.example.com/items'));
 * ```
 *
 * | Case | Result |
 * |---|---|
 * | Method other than `GET` or `HEAD` | Sent to the inner client; nothing is stored. |
 * | Request `Cache-Control: no-store` or `no-cache` | Sent to the inner client; nothing is stored. |
 * | Request with a `Range` header | Sent to the inner client; nothing is stored. |
 * | Response status other than 2xx, or `206 Partial Content` | Returned; not stored. |
 * | Response `Cache-Control: no-store` or `no-cache`, or `Vary: *` | Returned; not stored. |
 * | Response `Cache-Control: max-age` | Stored for the lesser of it and {@see getTtl Ttl}; `max-age=0` is not stored. |
 * | Response body longer than {@see getMaxBodySize MaxBodySize} | Returned; not stored. |
 *
 * A stored response is found by the method, the URI, the values of the request headers
 * its `Vary` names, and always the values of the
 * {@see setCredentialHeaders CredentialHeaders}, by default `Authorization`, `Cookie`,
 * and `Proxy-Authorization`, so responses are never shared across credentials.  A
 * request that authenticates with another header, such as an API key, adds it there.
 * The body is stored as a string and a cached response has a new body stream each
 * time.  At most one byte past
 * {@see getMaxBodySize MaxBodySize} is read into memory; a longer body is returned from
 * its start, copied into a `php://temp` stream first when it cannot seek.  {@see invalidate()} forgets the responses
 * of a URI.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.3.3
 */
class TCachedHttpClient extends TComponent implements ClientInterface
{
	/** The request headers every cache key includes by default. */
	public const DEFAULT_CREDENTIAL_HEADERS = ['Authorization', 'Cookie', 'Proxy-Authorization'];

	/** The default longest body, in bytes, that is stored: 4 MiB. */
	public const DEFAULT_MAX_BODY_SIZE = 4194304;

	/** @var int The longest body, in bytes, that is stored; 0 for no limit. */
	private int $_maxBodySize = self::DEFAULT_MAX_BODY_SIZE;

	/** @var string[] The request headers every cache key includes. */
	private array $_credentialHeaders = self::DEFAULT_CREDENTIAL_HEADERS;

	/**
	 * Builds the caching client.
	 * @param ClientInterface $_inner The client that sends requests on a cache miss.
	 * @param ICache $_cache The cache the responses are stored in.
	 * @param int $_ttl The longest seconds a response is stored.
	 */
	public function __construct(private ClientInterface $_inner, private ICache $_cache, private int $_ttl = 300)
	{
		parent::__construct();
	}

	/**
	 * Returns a stored response when one matches, otherwise sends the request through the
	 * inner client and stores a cacheable response.
	 * @param RequestInterface $request The request.
	 * @throws \Psr\Http\Client\ClientExceptionInterface When the inner client fails.
	 * @return ResponseInterface The response.
	 */
	public function sendRequest(RequestInterface $request): ResponseInterface
	{
		$method = strtoupper($request->getMethod());
		if (($method !== 'GET' && $method !== 'HEAD') || $request->hasHeader('Range') || $this->hasDirective($request->getHeaderLine('Cache-Control'), ['no-store', 'no-cache'])) {
			return $this->getInner()->sendRequest($request);
		}
		$baseKey = $this->getBaseKey($method, (string) $request->getUri());
		$vary = $this->getCache()->get($baseKey);
		if (is_array($vary)) {
			$entry = $this->getCache()->get($this->getVariantKey($baseKey, $request, $vary));
			if (is_array($entry)) {
				return $this->createResponse($entry);
			}
		}
		$response = $this->getInner()->sendRequest($request);
		$ttl = $this->getStorableTtl($response);
		if ($ttl === null) {
			return $response;
		}
		if (!$response->getBody()->isSeekable()) {
			$response = $this->bufferBody($response);
		}
		$body = $this->readBody($response);
		if ($body === null) {
			$response->getBody()->rewind();
			return $response;
		}
		$entry = [
			'status' => $response->getStatusCode(),
			'reason' => $response->getReasonPhrase(),
			'version' => $response->getProtocolVersion(),
			'headers' => $response->getHeaders(),
			'body' => $body,
		];
		$vary = $this->getVaryNames($response);
		$this->getCache()->set($baseKey, $vary, $this->getTtl());
		$this->getCache()->set($this->getVariantKey($baseKey, $request, $vary), $entry, $ttl);
		return $this->createResponse($entry);
	}

	/**
	 * Forgets the stored responses of a method and URI, for every variant.
	 * @param string $method The method, typically `GET`.
	 * @param string $uri The absolute URI.
	 */
	public function invalidate(string $method, string $uri): void
	{
		$this->getCache()->delete($this->getBaseKey(strtoupper($method), $uri));
	}

	/**
	 * Returns the client that sends requests on a cache miss.
	 * @return ClientInterface The inner client.
	 */
	public function getInner(): ClientInterface
	{
		return $this->_inner;
	}

	/**
	 * Returns the cache the responses are stored in.
	 * @return ICache The cache.
	 */
	public function getCache(): ICache
	{
		return $this->_cache;
	}

	/**
	 * Returns the longest seconds a response is stored.
	 * @return int The time to live.
	 */
	public function getTtl(): int
	{
		return $this->_ttl;
	}

	/**
	 * Returns the longest response body, in bytes, that is stored.
	 * @return int The size; 0 for no limit.
	 */
	public function getMaxBodySize(): int
	{
		return $this->_maxBodySize;
	}

	/**
	 * Sets the longest response body, in bytes, that is stored.  A longer response is
	 * returned and not stored.
	 * @param int|string $value The size; 0 for no limit, and a negative value is 0.
	 * @return static The client.
	 */
	public function setMaxBodySize($value): static
	{
		$this->_maxBodySize = max(0, TPropertyValue::ensureInteger($value));
		return $this;
	}

	/**
	 * Returns the request headers whose values every cache key includes, so a response is
	 * stored per credential.
	 * @return string[] The header names; by default {@see DEFAULT_CREDENTIAL_HEADERS}.
	 */
	public function getCredentialHeaders(): array
	{
		return $this->_credentialHeaders;
	}

	/**
	 * Sets the request headers whose values every cache key includes.  The list replaces
	 * the default, so a request authenticated by an API-key header lists that header with
	 * {@see DEFAULT_CREDENTIAL_HEADERS}; `[]` shares responses across credentials.
	 * @param string|string[] $value The header names, as an array or a comma-separated string.
	 * @return static The client.
	 */
	public function setCredentialHeaders(array|string $value): static
	{
		$names = is_array($value) ? $value : explode(',', $value);
		$names = array_map(fn ($name) => trim(TPropertyValue::ensureString($name)), $names);
		$this->_credentialHeaders = array_values(array_filter($names, fn ($name) => $name !== ''));
		return $this;
	}

	/**
	 * Returns the seconds a response may be stored, or null when it may not be.
	 * @param ResponseInterface $response The response.
	 * @return ?int The time to live, or null.
	 */
	protected function getStorableTtl(ResponseInterface $response): ?int
	{
		$status = $response->getStatusCode();
		if ($status < 200 || $status >= 300 || $status === 206 || in_array('*', $this->getVaryNames($response), true)) {
			return null;
		}
		$control = $response->getHeaderLine('Cache-Control');
		if ($this->hasDirective($control, ['no-store', 'no-cache'])) {
			return null;
		}
		$ttl = $this->getTtl();
		if (preg_match('/(?:^|,)\s*max-age\s*=\s*"?(\d+)"?/i', $control, $m) === 1) {
			$ttl = min($ttl, (int) $m[1]);
		}
		return $ttl > 0 ? $ttl : null;
	}

	/**
	 * Reports whether a `Cache-Control` value holds any of the given directives.
	 * @param string $control The header value.
	 * @param string[] $directives The lower-case directive names.
	 * @return bool Whether one is present.
	 */
	protected function hasDirective(string $control, array $directives): bool
	{
		foreach (explode(',', strtolower($control)) as $part) {
			$name = trim(explode('=', $part, 2)[0]);
			if (in_array($name, $directives, true)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Returns the lower-case request header names a response's `Vary` lists.
	 * @param ResponseInterface $response The response.
	 * @return string[] The names, sorted; `*` when the response varies on everything.
	 */
	protected function getVaryNames(ResponseInterface $response): array
	{
		$names = [];
		foreach ($response->getHeader('Vary') as $value) {
			foreach (explode(',', $value) as $name) {
				$name = strtolower(trim($name));
				if ($name !== '') {
					$names[$name] = $name;
				}
			}
		}
		sort($names);
		return array_values($names);
	}

	/**
	 * Returns the cache key of a method and URI, which holds the `Vary` names.
	 * @param string $method The upper-case method.
	 * @param string $uri The URI.
	 * @return string The key.
	 */
	protected function getBaseKey(string $method, string $uri): string
	{
		return 'httpclient:' . $method . ':' . sha1($uri);
	}

	/**
	 * Returns the cache key of a stored response: the base key and the values of the
	 * `Vary` headers and {@see getCredentialHeaders CredentialHeaders} of the request.
	 * @param string $baseKey The base key.
	 * @param RequestInterface $request The request.
	 * @param string[] $vary The `Vary` names.
	 * @return string The key.
	 */
	protected function getVariantKey(string $baseKey, RequestInterface $request, array $vary): string
	{
		$values = [];
		$credentials = array_map('strtolower', $this->getCredentialHeaders());
		foreach (array_unique(array_merge($credentials, $vary)) as $name) {
			$values[$name] = $request->getHeaderLine($name);
		}
		ksort($values);
		return $baseKey . ':' . sha1(serialize($values));
	}

	/**
	 * Copies the body of a response that cannot seek into a `php://temp` stream, which
	 * keeps up to 2 MiB in memory and the rest in a temporary file.  PRADO 4.4 wraps the
	 * body in a `TCachingStream` instead, which 4.3 does not have.
	 * @param ResponseInterface $response The response, with a body that cannot seek.
	 * @throws \RuntimeException When the body fails to read.
	 * @return ResponseInterface The response with the seekable copy, rewound, as its body.
	 */
	protected function bufferBody(ResponseInterface $response): ResponseInterface
	{
		$source = $response->getBody();
		$copy = TStream::fromTemp();
		while (!$source->eof()) {
			$chunk = $source->read(8192);
			if ($chunk === '') {
				break;
			}
			$copy->write($chunk);
		}
		$copy->rewind();
		return $response->withBody($copy);
	}

	/**
	 * Reads the body of a response from the start, up to one byte past
	 * {@see getMaxBodySize MaxBodySize}.
	 * @param ResponseInterface $response The response, with a seekable body.
	 * @return ?string The body, or null when it is longer than {@see getMaxBodySize MaxBodySize}.
	 */
	protected function readBody(ResponseInterface $response): ?string
	{
		$body = $response->getBody();
		$body->rewind();
		$max = $this->getMaxBodySize();
		if ($max === 0) {
			return $body->getContents();
		}
		$data = '';
		while (!$body->eof() && strlen($data) <= $max) {
			$chunk = $body->read(min(8192, $max + 1 - strlen($data)));
			if ($chunk === '') {
				break;
			}
			$data .= $chunk;
		}
		return strlen($data) > $max ? null : $data;
	}

	/**
	 * Builds a response from a stored entry.
	 * @param array{status: int, reason: string, version: string, headers: array<string, string[]>, body: string} $entry The entry.
	 * @return ResponseInterface The response, with a new body stream.
	 */
	protected function createResponse(array $entry): ResponseInterface
	{
		return new TResponse($entry['status'], $entry['headers'], $entry['body'], $entry['version'], $entry['reason']);
	}
}
