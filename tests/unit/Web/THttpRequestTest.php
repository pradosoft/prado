<?php

namespace Prado\Test\Unit\Web;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Prado;
use Prado\Security\TSecurityManager;
use Prado\TApplication;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\TAssetManager;
use Prado\Web\THttpRequest;
use Prado\Web\THttpRequestUrlFormat;
use Prado\Web\TUrlManager;
use Prado\Web\TUrlMapping;
use Prado\Xml\TXmlDocument;

class THttpRequestTest extends \PHPUnit\Framework\TestCase
{
	public static $app = null;

	protected function setUp(): void
	{

		// Fake environment variables
		$_SERVER['HTTP_HOST'] = 'localhost';
		$_SERVER['SERVER_NAME'] = 'localhost';
		$_SERVER['SERVER_PORT'] = '80';
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_SERVER['REQUEST_URI'] = '/demos/personal/index.php?page=Links';
		$_SERVER['SCRIPT_NAME'] = '/demos/personal/index.php';
		$_SERVER['PHP_SELF'] = '/demos/personal/index.php';
		$_SERVER['QUERY_STRING'] = 'page=Links';
		$_SERVER['SCRIPT_FILENAME'] = __FILE__;
		$_SERVER['PATH_INFO'] = __FILE__;
		$_SERVER['HTTP_REFERER'] = 'https://github.com/pradosoft/prado';
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Macintosh; U; Intel Mac OS X; en-US; rv:1.8.1.3) Gecko/20070309 Firefox/2.0.0.3';
		$_SERVER['REMOTE_HOST'] = 'localhost';
		$_SERVER['HTTP_ACCEPT'] = 'text/xml,application/xml,application/xhtml+xml,text/html;q=0.9,text/plain;q=0.8,image/png,*/*;q=0.5';
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'fr,en-us;q=0.8,fr-fr;q=0.5,en;q=0.3';
		$_SERVER['HTTP_ACCEPT_ENCODING'] = 'gzip,deflate';
		$_SERVER['HTTP_ACCEPT_CHARSET'] = 'ISO-8859-1,utf-8;q=0.7,*;q=0.7';

		$_COOKIE['phpsessid'] = '0123456789abcdef';

		$_FILES['userfile'] = ['name' => 'test.jpg', 'type' => 'image/jpg', 'size' => 10240, 'tmp_name' => 'tmpXXAZECZ', 'error' => 0];
		if (self::$app === null) {
			self::$app = new TApplication(__DIR__ . '/app');
		}
	}

	public function testInit()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('', $request->getUrlManager());
		// Try with unsetted REQUEST_URL & PATH_INFO
		unset($_SERVER['REQUEST_URI']);
		unset($_SERVER['PATH_INFO']);
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('', $request->getUrlManager());
	}

	public function testStripSlashes()
	{
		$request = new THttpRequest();
		$data = 'some\\text\\with\\slashes';
		self::assertEquals('sometextwithslashes', $request->stripSlashes($data));
	}

	public function testGetUrl()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertInstanceOf(\Prado\Web\TUri::class, $request->getUrl());
		// Try with $_SERVER['HTTP_HOST'] empty
		$request = null;
		$request = new THttpRequest();
		$request->init(null);
		$_SERVER['HTTP_HOST'] = '';
		self::assertInstanceOf(\Prado\Web\TUri::class, $request->getUrl());
	}

	public function testGetUrlManager()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals(null, $request->getUrlManager());
	}

	public function testSetUrlManager()
	{
		$request = new THttpRequest();
		// Try invalid manager id
		$request->setUrlManager('invalidManagerId');
		try {
			$request->init(null);
			$request->getUrlManagerModule();
			self::fail('httprequest_urlmanager_inexist exception not thrown');
		} catch (TConfigurationException $e) {
		}
		$request = null;

		// Try with valid module id, but not instance of TUrlManager
		$module = new TAssetManager();
		self::$app->setModule('badmanager', $module);
		$request = new THttpRequest();
		$request->setUrlManager('badmanager');
		try {
			$request->init(null);
			$request->getUrlManagerModule();
			self::fail('httprequest_urlmanager_invalid exception not thrown');
		} catch (TConfigurationException $e) {
		}
		$request = null;

		// Finally, try with a valid manager
		$module = new TUrlManager();
		self::$app->setModule('goodmanager', $module);
		$request = new THttpRequest();
		$request->setUrlManager('goodmanager');
		$request->init(null);
		self::assertEquals('goodmanager', $request->getUrlManager());
		self::assertInstanceOf(\Prado\Web\TUrlManager::class, $request->getUrlManagerModule());
	}

	public function testSetUrlFormat()
	{
		$request = new THttpRequest();
		$request->setUrlFormat('Path');
		self::assertEquals(THttpRequestUrlFormat::Path, $request->getUrlFormat());
		// Test invalid
		try {
			$request->setUrlFormat('Bad');
			self::fail('Bad Value exception not thrown');
		} catch (TInvalidDataValueException $e) {
		}
	}

	public function testGetRequestType()
	{
		$request = new THttpRequest();
		self::assertEquals('GET', $request->getRequestType());
	}

	public static function contentTypeProvider(): array
	{
		return [
			'absent' => [null, true, null],
			'absent, full' => [null, false, null],
			'no parameters' => ['application/json', true, 'application/json'],
			'parameters stripped' => ['text/html; charset=UTF-8', true, 'text/html'],
			'no space before parameters' => ['text/html;charset=UTF-8', true, 'text/html'],
			'space before semicolon' => ['text/html ; charset=UTF-8', true, 'text/html'],
			'multipart boundary stripped' => ['multipart/form-data; boundary=----x', true, 'multipart/form-data'],
			'full value kept' => ['text/html; charset=UTF-8', false, 'text/html; charset=UTF-8'],
		];
	}

	/**
	 * @dataProvider contentTypeProvider
	 */
	public function testGetContentType(?string $serverValue, bool $mimetypeOnly, ?string $expected)
	{
		$request = new THttpRequest();
		if ($serverValue === null) {
			unset($_SERVER['CONTENT_TYPE']);
		} else {
			$_SERVER['CONTENT_TYPE'] = $serverValue;
		}
		try {
			self::assertSame($expected, $request->getContentType($mimetypeOnly));
		} finally {
			unset($_SERVER['CONTENT_TYPE']);
		}
	}

	public function testGetContentTypeDefaultStripsParameters()
	{
		$request = new THttpRequest();
		$_SERVER['CONTENT_TYPE'] = 'application/json; charset=UTF-8';
		try {
			self::assertSame('application/json', $request->getContentType());
		} finally {
			unset($_SERVER['CONTENT_TYPE']);
		}
	}

	public function testGetIsSecureConnection()
	{
		$request = new THttpRequest();
		self::assertEquals(false, $request->getIsSecureConnection());
	}

	public function testGetPathInfo()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals(__FILE__, $request->getPathInfo());
	}

	public function testGetQueryString()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('page=Links', $request->getQueryString());
	}

	public function testGetRequestUri()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('/demos/personal/index.php?page=Links', $request->getRequestUri());
	}

	public function testGetBaseUrl()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('http://localhost', $request->getBaseUrl());
	}

	public function testGetApplicationUrl()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('/demos/personal/index.php', $request->getApplicationUrl());
	}

	public function testGetAbsoluteApplicationUrl()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('http://localhost/demos/personal/index.php', $request->getAbsoluteApplicationUrl());
	}

	public function testGetApplicationFilePath()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals(__FILE__, $request->getApplicationFilePath());
	}

	public function testGetServerName()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('localhost', $request->getServerName());
	}

	public function testGetServerPort()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('80', $request->getServerPort());
	}

	public function testGetUrlReferrer()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('https://github.com/pradosoft/prado', $request->getUrlReferrer());
	}

	public function testGetBrowser()
	{
		/*
		// requires browscap configuration in php.ini
		$request = new THttpRequest();
		$request->init(null);
		// Reset UserAgent, because constructor of THttpRequest unset it if called from cli !
		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Macintosh; U; Intel Mac OS X; en-US; rv:1.8.1.3) Gecko/20070309 Firefox/2.0.0.3';
		try {
			$browser=$request->getBrowser();
			self::assertInstanceOf ('array', $browser);
			self::assertEquals('Firefox', $browser['browser']);
			self::assertEquals('2.0.0.3', $browser['version']);
		} catch (TPhpErrorException $e) {
				// If not supported, skip test
				if (strstr($e->getMessage(),'browscap ini directive not set'))
					self::markTestSkipped('browscap ini directive not set in php.ini');
				else
					self::fail ('Exception raised : '.$e->getMessage());
		}*/
		throw new \PHPUnit\Framework\IncompleteTestError();
	}

	public function testGetUserAgent()
	{
		$request = new THttpRequest();
		self::assertEquals('Mozilla/5.0 (Macintosh; U; Intel Mac OS X; en-US; rv:1.8.1.3) Gecko/20070309 Firefox/2.0.0.3', $request->getUserAgent());
	}

	public function testGetUserHostAddress()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('127.0.0.1', $request->getUserHostAddress());
	}

	public function testGetUserHost()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('localhost', $request->getUserHost());
	}

	public function testGetAcceptTypes()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals('text/xml,application/xml,application/xhtml+xml,text/html;q=0.9,text/plain;q=0.8,image/png,*/*;q=0.5', $request->getAcceptTypes());
	}

	public function testGetUserLanguages()
	{
		/*
		// this actually doesn't work because:
		// - THttpRequest::getUserLanguages() is a wrapper for PradoBase::getUserLanguages()
		// - PradoBase is using a static variable to hold the user languages array
		// - PradoBase exists before we set $_SERVER['HTTP_ACCEPT_LANGUAGE']
		$request = new THttpRequest();
		$request->init(null);
		// Browser sent fr,en-us;q=0.8,fr-fr;q=0.5,en;q=0.3
		// that means that browser want fr (1) first, next en-us (0.8), then fr-fr(0.5)n and last en (0.3)
		// So, we expect method to return an array with these languages, and this order
		$acceptLanguages=array('fr', 'en-us','fr-fr','en');
		self::assertEquals($acceptLanguages, $request->getUserLanguages());
		*/
		throw new \PHPUnit\Framework\IncompleteTestError();
	}

	public function testSetEnableCookieValidation()
	{
		$request = new THttpRequest();
		$request->init(null);
		$request->setEnableCookieValidation(true);
		self::assertEquals(true, $request->getEnableCookieValidation());
	}

	public function testGetCookies()
	{
		$request = new THttpRequest();
		$request->init(null);
		$request->setEnableCookieValidation(false);
		$cookies = $request->getCookies();
		self::assertInstanceOf(\Prado\Web\THttpCookieCollection::class, $cookies);
		self::assertEquals('0123456789abcdef', $cookies->itemAt('phpsessid')->getValue());
		$request = null;

		// Test with cookie validation
		$security = new TSecurityManager();
		self::$app->setModule('security', $security);
		$_COOKIE['phpsessid'] = $security->hashData('0123456789abcdef');
		$request = new THttpRequest();
		$request->init(null);
		$request->setEnableCookieValidation(true);
		$cookies = $request->getCookies();
		self::assertInstanceOf(\Prado\Web\THttpCookieCollection::class, $cookies);
		self::assertEquals('0123456789abcdef', $cookies->itemAt('phpsessid')->getValue());
	}

	public function testGetUploadedFiles()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals($_FILES, $request->getUploadedFiles());
	}

	public function testGetServerVariables()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals($_SERVER, $request->getServerVariables());
	}

	public function testGetEnvironmentVariables()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertEquals($_ENV, $request->getEnvironmentVariables());
	}

	public function testConstructUrl()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Try to construct an url to the pageservice with some parameters
		$url = $request->constructURL('page', 'Home', ['param1' => 'value1', 'param2' => 'value2'], true);
		self::assertEquals('/demos/personal/index.php?page=Home&amp;param1=value1&amp;param2=value2', $url);
		// Try without encode &
		$url = $request->constructURL('page', 'Home', ['param1' => 'value1', 'param2' => 'value2'], false);
		self::assertEquals('/demos/personal/index.php?page=Home&param1=value1&param2=value2', $url);
		// Try to use HTTPS even if the current request is sent via HTTP
	//$url=$request->constructURL('page','Home',array('param1'=>'value1','param2'=>'value2'), false, false, true);
	//self::assertEquals('https', substr($url,0,5));
	}

	public function testSetServiceID()
	{
		$request = new THttpRequest();
		$request->setServiceId('page');
		self::assertEquals('page', $request->getServiceId());
	}

	public function testGetIterator()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertInstanceOf('\ArrayIterator', $request->getIterator());
	}

	public function testGetCount()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Simulate a request with just a service
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		// Should return 1 (service param, and no get param)
		self::assertEquals(1, $request->getCount());
		self::assertEquals(1, $request->count());
	}

	public function testGetKeys()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Simulate a request with just a service
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		self::assertEquals(['page'], $request->getKeys());
	}

	public function testItemAt()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Simulate a request with just a service
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		self::assertEquals('Home', $request->itemAt('page'));
	}

	public function testAdd()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Simulate a request with just a service
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		$request->Add('param1', 'value1');
		self::assertEquals('value1', $request->itemAt('param1'));
	}

	public function testRemove()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Simulate a request with just a service
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		// Remove an unknow key
		self::assertNull($request->remove('param1', 'value1'));
		// Remove a key
		self::assertEquals('Home', $request->remove('page'));
	}

	public function testContains()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Simulate a request with just a service
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		self::assertTrue($request->contains('page'));
		self::assertFalse($request->contains('param'));
	}

	public function testClear()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Simulate a request with just a service
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		$request->clear();
		self::assertEquals(0, $request->getCount());
	}

	public function testToArray()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Simulate a request with just a service
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		self::assertEquals(['page' => 'Home'], $request->toArray());
	}

	public function testOffsetExists()
	{
		$request = new THttpRequest();
		$request->init(null);
		// should not exists
		self::assertFalse($request->offsetExists(0));
	}

	public function testOffsetGet()
	{
		$request = new THttpRequest();
		$request->init(null);
		// should not exists
		self::assertNull($request->offsetGet(0));
	}

	public function testOffsetSet()
	{
		$request = new THttpRequest();
		$request->init(null);
		$request->offsetSet(0, 'test');
		// should not exists
		self::assertEquals('test', $request->offsetGet(0));
	}

	public function testOffsetUnset()
	{
		$request = new THttpRequest();
		$request->init(null);
		$request->offsetSet(0, 'test');
		// Count should be 1
		self::assertEquals(1, $request->count());
		$request->offsetUnset(0);
		// Now, count should be zero
		self::assertEquals(0, $request->count());
	}

	public function testGetSetID()
	{
		$request = new THttpRequest();
		$request->init(null);
		$request->setID('testId');
		self::assertEquals('testId', $request->getID());
	}

	public function testGetSetUrlParamSeparator()
	{
		$request = new THttpRequest();
		$request->init(null);
		// Try an invalid separator
		try {
			$request->setUrlParamSeparator('&&');
			self::fail('httprequest_separator_invalid exception not thrown');
		} catch (TInvalidDataValueException $e) {
		}
		// Try valid one
		$request->setUrlParamSeparator('&');
		self::assertEquals('&', $request->getUrlParamSeparator());
	}

	public function testGetServiceParameter()
	{
		$request = new THttpRequest();
		$request->init(null);
		$_GET['page'] = 'Home';
		self::assertEquals('page', $request->resolveRequest(['page']));
		self::assertEquals('Home', $request->getServiceParameter());
	}

	public function testGetRequestResolved()
	{
		$request = new THttpRequest();
		$request->init(null);
		self::assertFalse($request->getRequestResolved());
		$_GET['page'] = 'Home';
		$request->resolveRequest(['page']);
		self::assertTrue($request->getRequestResolved());
	}
	
	
	public function testOnResolveRequest()
	{
		$request = new THttpRequest();
		$request->init(null);
		
		$_GET['page'] = 'Home';
		self::assertEquals('page', $request->resolveRequest(['page', 'websocket', 'testService']));
		
		$return = null;
		$request->onResolveRequest[] = function($sender, $param) use (&$return) {
			if ($return === true) {
				$urlParams = $param->getParameter();
				$urlParams['websocket'] = 0;
				return $urlParams;
			}
			return $return;
		};
		
		self::assertEquals('page', $request->resolveRequest(['page', 'websocket', 'testService']));
		
		$return = false;
		self::assertNull($request->resolveRequest(['page', 'websocket', 'testService']));
		
		$reference = $return = 'testService';
		self::assertEquals('testService', $request->resolveRequest(['page', 'websocket', 'testService']));
		$return = 'invalid';
		self::assertEquals('page', $request->resolveRequest(['page', 'websocket', 'testService']));
		
		$return = true;
		$reference = 'websocket';
		self::assertEquals($reference, $request->resolveRequest(['page', 'websocket', 'testService']));
		
		$return = ['testService' => 'param'];
		$reference = 'testService';
		self::assertEquals($reference, $request->resolveRequest(['page', 'websocket', 'testService']));
		self::assertEquals('param', $request->getServiceParameter());
		
		$request->onResolveRequest[] = function($sender, $param)  {
			return 'websocket';
		};
		self::assertEquals('testService', $request->resolveRequest(['page', 'websocket', 'testService']));
		$request->onResolveRequest->clear();
		$request->onResolveRequest[] = function($sender, $param)  {
			return 'invalid';
		};
		$request->onResolveRequest[] = function($sender, $param)  {
			return 'websocket';
		};
		self::assertEquals('websocket', $request->resolveRequest(['page', 'websocket', 'testService']));
	}

	public function testRequestWithUrlMapping()
	{
		$confstr = '<config><url ServiceId="testService" ServiceParameter="testServiceParam" pattern="test/{param}/?" parameters.param="\w+"/></config>';
		$config = new TXmlDocument('1.0', 'utf8');
		$config->loadFromString($confstr);
		$module = new TUrlMapping();
		self::$app->setModule('friendly-url', $module);
		if (isset($_GET['page'])) {
			unset($_GET['page']);
		} // Remove service from a previous test !
		$resolveKey = 'resolveRequestKey';
		$_GET[$resolveKey] = $referenceValue = 'resolve Value';
		$_SERVER['REQUEST_URI'] = '/index.php/test/value2';
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		$_SERVER['PHP_SELF'] = '/index.php/test/value2';
		$_SERVER['QUERY_STRING'] = '';
		$_SERVER['PATH_INFO'] = '/test/value2';
		$request = new THttpRequest();
		$request->setUrlManager('friendly-url');
		$request->setUrlFormat(THttpRequestUrlFormat::Path);
		$request->init(null);
		$module->init($config);
		$request->onResolveRequest[0] = function($sender, $param) use (&$return, $resolveKey, $referenceValue) {
			$this->assertInstanceOf(THttpRequest::class, $sender);
			$this->assertEquals($referenceValue, $sender[$resolveKey]);
			$this->assertInstanceOf(\Prado\Web\THttpRequestParameter::class, $param);
			$this->assertEquals('value2', $param->getParameter()['param']);
			$this->assertEquals('testServiceParam', $param->getParameter()['testService']);
		};
		self::assertEquals('testService', $request->resolveRequest(['page', 'testService']));
		
		unset($_GET[$resolveKey]);
	}

	/**
	 * Each request reads its own headers; the cache is per instance.
	 */
	public function testGetHeadersIsCachedPerInstance()
	{
		if (function_exists('apache_request_headers')) {
			$this->markTestSkipped('apache_request_headers() supplies the headers.');
		}
		$saved = $_SERVER;
		try {
			$_SERVER['HTTP_X_PRADO_TEST'] = 'one';
			$first = new \Prado\Web\THttpRequest();
			$this->assertSame('one', $first->getHeaders()['X-Prado-Test']);
			$_SERVER['HTTP_X_PRADO_TEST'] = 'two';
			$this->assertSame('one', $first->getHeaders()['X-Prado-Test']);
			$second = new \Prado\Web\THttpRequest();
			$this->assertSame('two', $second->getHeaders()['X-Prado-Test']);
			$this->assertSame('two', $second->getHeaders(CASE_LOWER)['x-prado-test']);
		} finally {
			$_SERVER = $saved;
		}
	}

	public function testGetCookiesValidationDropsTamperedAndArrayCookies()
	{
		$security = self::$app->getSecurityManager();
		$_COOKIE['phpsessid'] = $security->hashData('0123456789abcdef');
		$_COOKIE['tampered'] = 'x' . $security->hashData('value');
		$_COOKIE['list'] = ['a' => $security->hashData('value')];
		try {
			$request = new THttpRequest();
			$request->init(null);
			$request->setEnableCookieValidation(true);
			$cookies = $request->getCookies();
			self::assertEquals('0123456789abcdef', $cookies->itemAt('phpsessid')->getValue());
			self::assertNull($cookies->itemAt('tampered'));
			self::assertNull($cookies->itemAt('list'));
		} finally {
			unset($_COOKIE['tampered'], $_COOKIE['list']);
			$_COOKIE['phpsessid'] = '0123456789abcdef';
		}
	}

	public function testStripSlashesArray()
	{
		$request = new THttpRequest();
		$data = ['a' => 'x\\y', 'b' => ['c\\d', 'e']];
		self::assertSame(['a' => 'xy', 'b' => ['cd', 'e']], $request->stripSlashes($data));
		$data = [];
		self::assertSame([], $request->stripSlashes($data));
	}

	public function testUrlManagerCacheDependsOnTheUrlMappingConfigFile()
	{
		$cache = new \Prado\Test\Unit\Harness\Caching\TTestCache();
		$cache->init(null);
		$previousCache = self::$app->getCache();
		self::$app->setCache($cache);
		$request = new THttpRequest();
		$request->init(null);
		$request->setID('request');
		$request->setEnableCache(true);
		$configFile = tempnam(sys_get_temp_dir(), 'prado-urlmap');
		file_put_contents($configFile, '<urls/>');
		touch($configFile, time() - 100);
		clearstatcache();
		try {
			$mapping = new \Prado\Web\TUrlMapping();
			PradoUnit::setProp($mapping, '_configFile', $configFile);
			self::assertTrue(PradoUnit::invoke($request, 'cacheUrlManager', $mapping));
			self::assertInstanceOf(\Prado\Web\TUrlMapping::class, $cache->get('request'));
			touch($configFile, time());
			clearstatcache();
			self::assertFalse($cache->get('request'));
		} finally {
			unlink($configFile);
			self::$app->setCache($previousCache);
		}
	}

	/**
	 * Initializes a request on the server variables of setUp() changed by $server; a null value unsets the variable.
	 */
	private function initScriptRequest(array $server, ?string $urlFormat = null): THttpRequest
	{
		foreach ($server as $name => $value) {
			if ($value === null) {
				unset($_SERVER[$name]);
			} else {
				$_SERVER[$name] = $value;
			}
		}
		$request = new THttpRequest();
		if ($urlFormat !== null) {
			$request->setUrlFormat($urlFormat);
		}
		$request->init(null);
		return $request;
	}

	/**
	 * @return array<string, array{string, string, string}> the `SCRIPT_NAME`, its URL path, and the HiddenPath path info.
	 */
	public static function scriptNameProvider(): array
	{
		return [
			'Windows drive path' => ['D:\\a\\prado\\index.php', '/D:/a/prado/index.php', '/index.php'],
			'Windows rooted path' => ['\\prado\\index.php', '/prado/index.php', '/index.php'],
			'Windows UNC path' => ['\\\\server\\share\\index.php', '/server/share/index.php', '/index.php'],
			'relative path' => ['vendor/bin/phpunit', '/vendor/bin/phpunit', '/phpunit'],
			'relative path from the current directory' => ['./index.php', '/./index.php', '/index.php'],
			'posix absolute path' => ['/var/www/prado/index.php', '/var/www/prado/index.php', '/index.php'],
		];
	}

	/**
	 * Without `REQUEST_URI`, as under the command line, the request URI, the request URL and
	 * the application URL are the `SCRIPT_NAME` file path as a URL path.
	 * @dataProvider scriptNameProvider
	 */
	public function testInitRequestUriFromScriptFilePath(string $scriptName, string $scriptUrl, string $hiddenPath)
	{
		$server = ['REQUEST_URI' => null, 'PATH_INFO' => null, 'SCRIPT_NAME' => $scriptName, 'PHP_SELF' => $scriptName, 'HTTP_HOST' => '', 'QUERY_STRING' => ''];
		$request = $this->initScriptRequest($server);
		self::assertSame($scriptUrl, $request->getRequestUri());
		self::assertSame('localhost', $request->getUrl()->getHost());
		self::assertSame($scriptUrl, $request->getUrl()->getPath());
		self::assertSame($scriptUrl, $request->getApplicationUrl());
		self::assertSame('http://localhost' . $scriptUrl, $request->getAbsoluteApplicationUrl());
		self::assertSame('', $request->getPathInfo());

		$request = $this->initScriptRequest(['QUERY_STRING' => 'page=Home'] + $server);
		self::assertSame($scriptUrl . '?page=Home', $request->getRequestUri());
		self::assertSame('page=Home', $request->getUrl()->getQuery());
	}

	/**
	 * The path info of the Path and HiddenPath URL formats is measured against the same
	 * URL path as the request URI.
	 * @dataProvider scriptNameProvider
	 */
	public function testInitPathInfoFromScriptFilePath(string $scriptName, string $scriptUrl, string $hiddenPath)
	{
		$server = ['REQUEST_URI' => null, 'PATH_INFO' => null, 'SCRIPT_NAME' => $scriptName, 'PHP_SELF' => $scriptName, 'QUERY_STRING' => ''];
		self::assertSame('', $this->initScriptRequest($server, THttpRequestUrlFormat::Path)->getPathInfo());
		self::assertSame($hiddenPath, $this->initScriptRequest($server, THttpRequestUrlFormat::HiddenPath)->getPathInfo());
	}
}
