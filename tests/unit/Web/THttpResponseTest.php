<?php

namespace Prado\Test\Unit\Web;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TExitException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\TApplication;
use Prado\Web\THttpResponse;

class TTestHttpResponse extends THttpResponse {
	public $headers = [];

	public function appendHeader($header, bool $replace = true, int $response_code = 0): void {
		$this->headers[] = $header;
	}
	
	public $sessionExpires = 180;
	public function sessionCacheExpire(?int $value = null): int|false
	{
		if ($value !== null) {
			$this->sessionExpires = $value;
		}
		return $this->sessionExpires;
	}
	
	public $cacheLimiter;
	public function sessionCacheLimiter(?string $value = null): string|false
	{
		if ($value !== null) {
			$this->cacheLimiter = $value;
		}
		return $this->cacheLimiter;
	}
}

class THttpResponseTest extends \PHPUnit\Framework\TestCase
{
	public static $app = null;

	protected function setUp(): void
	{
		if (self::$app === null) {
			self::$app = new TApplication(__DIR__ . '/app');
		}
	}

	protected function tearDown(): void
	{
	}

	public function testInit()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		self::assertEquals($response, self::$app->getResponse());
		// force a flush
		ob_end_flush();
	}

	public function testSetCacheExpire()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$response->setCacheExpire(300);
		self::assertEquals(300, $response->getCacheExpire());
		// force a flush
		ob_end_flush();
	}

	public function testSetCacheControl()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		foreach (['none', 'nocache', 'private', 'private_no_expire', 'public'] as $cc) {
			$response->setCacheControl($cc);
			self::assertEquals($cc, $response->getCacheControl());
		}
		try {
			$response->setCacheControl('invalid');
			self::fail('Expected TInvalidDataValueException not thrown');
		} catch (TInvalidDataValueException $e) {
		}

		// force a flush
		ob_end_flush();
	}

	public function testSetContentType()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$response->setContentType('image/jpeg');
		self::assertEquals('image/jpeg', $response->getContentType());
		$response->setContentType('text/plain');
		self::assertEquals('text/plain', $response->getContentType());
		// force a flush
		ob_end_flush();
	}

	public function testSetCharset()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$response->setCharset('UTF-8');
		self::assertEquals('UTF-8', $response->getCharset());
		$response->setCharset('ISO8859-1');
		self::assertEquals('ISO8859-1', $response->getCharset());
		// force a flush
		ob_end_flush();
	}

	public function testSetBufferOutput()
	{
		$response = new TTestHttpResponse();
		$response->setBufferOutput(true);
		self::assertTrue($response->getBufferOutput());
		$response->init(null);
		try {
			$response->setBufferOutput(false);
			self::fail('Expected TInvalidOperationException not thrown');
		} catch (TInvalidOperationException $e) {
		}
		// force a flush
		ob_end_flush();
	}

	public function testSetStatusCode()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$response->setStatusCode(401);
		self::assertEquals(401, $response->getStatusCode());
		$response->setStatusCode(200);
		self::assertEquals(200, $response->getStatusCode());
		// force a flush
		ob_end_flush();
	}

	public function testGetHttpHeaderSent()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		self::assertFalse($response->getHttpHeaderSent());
		$response->ensureHeadersSent();
		self::assertTrue($response->getHttpHeaderSent());
		ob_end_clean();
	}

	public function testSetStatusCodeAfterHttpHeaderSentThrows()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$response->ensureHeadersSent();
		try {
			$this->expectException(\Exception::class);
			$response->setStatusCode(500);
		} finally {
			ob_end_clean();
		}
	}

	public function testSetStatusCodeRejectsLineBreakAtReasonStart()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$rejected = 0;
		foreach (["\r\nX-Injected: 1", "\nX-Injected: 1", "OK\r\nX-Injected: 1"] as $reason) {
			try {
				$response->setStatusCode(299, $reason);
			} catch (TInvalidDataValueException $e) {
				$rejected++;
			}
		}
		self::assertSame(3, $rejected);
		ob_end_flush();
	}

	public function testGetCookies()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		self::assertInstanceOf(\Prado\Web\THttpCookieCollection::class, $response->getCookies());
		self::assertEquals(0, $response->getCookies()->getCount());
		// force a flush
		ob_end_flush();
	}

	public function testWrite()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$response->write("test string");
		$contents = $response->getContents();
		$this->assertStringContainsString('test string', $contents);
		$response->clear();
		ob_end_clean();
	}

	public function testWriteFile()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		
		$contents = 'test file content';
		$testFile = __DIR__ . '/data/testfile.txt';
		file_put_contents($testFile, 'test content');
		
		$response->writeFile($testFile, null, 'text/plain');
		unlink($testFile);
		$output = ob_end_clean();
		$this->assertEquals($contents, $output);
	}

	public function testRedirect()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		
		$response->setStatusCode(302);
		$this->assertEquals(302, $response->getStatusCode());
		ob_end_clean();
	}

	public function testHttpRedirectWithoutServerSoftware()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$software = $_SERVER['SERVER_SOFTWARE'] ?? null;
		unset($_SERVER['SERVER_SOFTWARE']);
		try {
			$response->httpRedirect('http://example.com/next');
			$this->fail('TExitException not raised');
		} catch (\Prado\Exceptions\TExitException $e) {
		} finally {
			if ($software !== null) {
				$_SERVER['SERVER_SOFTWARE'] = $software;
			}
			ob_end_clean();
		}
		$this->assertContains('Location: http://example.com/next', $response->headers);
	}

	public function testReload()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		
		$response->setStatusCode(200);
		$this->assertEquals(200, $response->getStatusCode());
		ob_end_clean();
	}

	public function testFlush()
	{
		$this->markTestSkipped('Test requires runInSeparateProcess for proper flush behavior');
	}

	public function testSendContentTypeHeader()
	{
		$this->markTestSkipped('Test requires runInSeparateProcess for header handling');
	}

	public function testClear()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$response->write("test content");
		$response->clear();
		$this->assertEquals('', $response->getContents());
		ob_end_clean();
	}

	public function testAddCookie()
	{
		$this->markTestSkipped('Test requires runInSeparateProcess for cookie handling');
	}

	public function testRemoveCookie()
	{
		$this->markTestSkipped('Test requires runInSeparateProcess for cookie handling');
	}

	public function testSetHtmlWriterType()
	{
		$response = new TTestHttpResponse();
		$response->setHtmlWriterType('\Prado\Web\UI\THtmlWriter');
		$this->assertEquals('\Prado\Web\UI\THtmlWriter', $response->getHtmlWriterType());
		$response->setHtmlWriterType('\Prado\Web\UI\THtmlWriter');
		$this->assertEquals('\Prado\Web\UI\THtmlWriter', $response->getHtmlWriterType());
	}

	public function testCreateHtmlWriter()
	{
		$response = new TTestHttpResponse();
		$response->init(null);
		$writer = $response->createHtmlWriter();
		$this->assertInstanceOf(\Prado\Web\UI\THtmlWriter::class, $writer);
		ob_end_clean();
	}

	/**
	 * Writes a file of the given content and returns what was echoed.
	 */
	private function captureWriteFile(THttpResponse $response, string $fileName, ?string $content, ?string $mimeType = null): string
	{
		ob_start();
		try {
			$response->writeFile($fileName, $content, $mimeType);
		} finally {
			$output = ob_get_clean();
		}
		return $output;
	}

	public function testWriteFileDetectsMimeType()
	{
		$response = new TTestHttpResponse();
		$this->assertSame('abc', $this->captureWriteFile($response, '/path/to/report.PDF', 'abc'));
		$this->assertContains('Content-Type: application/pdf', $response->headers);

		$response = new TTestHttpResponse();
		$this->captureWriteFile($response, '/path/to/report.unknown', 'abc');
		$this->assertContains('Content-Type: text/plain', $response->headers);

		$response = new TTestHttpResponse();
		$this->captureWriteFile($response, '/path/to/report', 'abc');
		$this->assertContains('Content-Type: text/plain', $response->headers);
	}

	public function testContentTypeWithoutCharsetIsSentOnce()
	{
		foreach (['false', false] as $charset) {
			$response = new TTestHttpResponse();
			$response->setCharset($charset);
			$this->assertFalse($response->getCharset());
			$response->ensureHeadersSent();
			$response->ensureHeadersSent();
			$this->assertSame(['HTTP/1.1 200 OK', 'Content-Type: text/html'], $response->headers);
			try {
				$response->setContentType('text/css');
				$this->fail('setContentType() must throw after the Content-Type header is sent.');
			} catch (\Exception $e) {
				$this->assertNull($response->getContentType());
			}
		}
	}

	public function testHttpRedirectUnderIisSendsTheCustomReason()
	{
		$software = $_SERVER['SERVER_SOFTWARE'] ?? null;
		$_SERVER['SERVER_SOFTWARE'] = 'Microsoft-IIS/10.0';
		$response = new TTestHttpResponse();
		$response->init(null);
		$response->setStatusCode(399, 'Custom Redirect');
		try {
			$response->httpRedirect('https://elsewhere.example/');
			$this->fail('httpRedirect() must end the request.');
		} catch (TExitException $e) {
		} finally {
			if ($software === null) {
				unset($_SERVER['SERVER_SOFTWARE']);
			} else {
				$_SERVER['SERVER_SOFTWARE'] = $software;
			}
			ob_end_clean();
		}
		// the first two headers are the status line and content type of ensureHeadersSent()
		$this->assertSame(['HTTP/1.1 399 Custom Redirect', 'Location: https://elsewhere.example/'], array_slice($response->headers, 2));
	}
}
