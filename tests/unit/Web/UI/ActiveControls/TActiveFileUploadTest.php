<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use Prado\Prado;
use Prado\Test\Unit\Harness\Caching\TTestArrayCache;
use Prado\Web\UI\ActiveControls\TInvalidCallbackException;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\ActiveControls\TActiveFileUpload;
use Prado\Web\UI\ActiveControls\TActiveFileUploadCallbackParams;
use Prado\Web\Services\TPageService;
use Prado\Web\UI\TForm;
use Prado\Web\UI\WebControls\TInlineFrame;
use Prado\Web\UI\TPage;
use PHPUnit\Framework\TestCase;

class TActiveFileUploadTestWakeup
{
	public static bool $wokeUp = false;

	public function __wakeup()
	{
		self::$wokeUp = true;
	}
}

class TActiveFileUploadTest extends TestCase
{
	public function testPreRenderQuotesRequestIds()
	{
		$app = Prado::getApplication();
		$service = $app->getService();
		$app->setService(new TPageService());
		$page = new TPage();
		$form = new TForm();
		$page->getControls()->add($form);
		$page->setForm($form);
		$upload = new TActiveFileUpload();
		$upload->setID('Upload');
		$form->getControls()->add($upload);

		$get = $_GET;
		$_GET['TActiveFileUpload_InputId'] = $upload->getClientID();
		$_GET['TActiveFileUpload_TargetId'] = "x';alert(1);//</script>";
		ob_start();
		try {
			$upload->onPreRender(null);
		} finally {
			$output = ob_get_clean();
			$_GET = $get;
			$app->setService($service);
		}

		$this->assertStringContainsString('Options.clientID = "' . $upload->getClientID() . '";', $output);
		$this->assertStringContainsString('Options.targetID = "x\\u0027;alert(1);\\/\\/\\u003C\\/script\\u003E";', $output);
		$this->assertStringNotContainsString("x';alert(1)", $output);
	}

	public function testParamsTokenRoundTrip()
	{
		$upload = new TActiveFileUpload();
		$params = new TActiveFileUploadCallbackParams();
		$params->files[] = ['fileName' => 'a.txt', 'fileSize' => 3];
		$token = PradoUnit::invoke($upload, 'pushParamsAndGetToken', $params);
		$restored = PradoUnit::invoke($upload, 'popParamsByToken', $token);
		$this->assertInstanceOf(TActiveFileUploadCallbackParams::class, $restored);
		$this->assertSame($params->files, $restored->files);
	}

	public function testParamsTokenDoesNotInstantiateOtherClasses()
	{
		$upload = new TActiveFileUpload();
		$sm = Prado::getApplication()->getSecurityManager();
		$token = urlencode(base64_encode($sm->encrypt(serialize(new TActiveFileUploadTestWakeup()))));
		TActiveFileUploadTestWakeup::$wokeUp = false;
		try {
			PradoUnit::invoke($upload, 'popParamsByToken', $token);
		} catch (TInvalidCallbackException $e) {
		}
		$this->assertFalse(TActiveFileUploadTestWakeup::$wokeUp);
	}

	public function testCallbackLoadsTheFilesUnderTheUniqueIdOfTheControl()
	{
		$upload = new TActiveFileUpload();
		$upload->setID('Upload');
		$target = new TInlineFrame();
		$target->setID('Target');
		PradoUnit::setProp($upload, '_target', $target);
		$params = new TActiveFileUploadCallbackParams();
		$params->files[] = ['fileName' => 'a.txt', 'fileSize' => 3, 'fileType' => 'text/plain', 'errorCode' => 0, 'localName' => '/tmp/a'];
		$token = PradoUnit::invoke($upload, 'pushParamsAndGetToken', $params);
		$callbackParameter = (object) ['targetID' => $target->getUniqueID(), 'callbackToken' => $token];
		$param = new class($callbackParameter) {
			public function __construct(private $_parameter)
			{
			}
			public function getCallbackParameter()
			{
				return $this->_parameter;
			}
		};

		$files = $_FILES;
		try {
			$_FILES = [];
			$upload->raiseCallbackEvent($param);
			$keys = array_keys($_FILES);
		} finally {
			$_FILES = $files;
		}

		$this->assertSame([$upload->getUniqueID()], $keys);
		$this->assertSame('a.txt', $upload->getFileName());
	}

	protected function withCache(callable $test): void
	{
		$app = Prado::getApplication();
		$cache = PradoUnit::getProp($app, '_cache');
		PradoUnit::setProp($app, '_cache', $cache = new TTestArrayCache());
		try {
			$test($cache);
		} finally {
			PradoUnit::setProp($app, '_cache', null);
		}
	}

	public static function invalidTokenProvider(): array
	{
		return [
			'forged text' => ['forged'],
			'empty' => [''],
			'array' => [['a']],
			'null' => [null],
			'integer' => [5],
		];
	}

	/**
	 * @dataProvider invalidTokenProvider
	 */
	public function testInvalidTokenIsRejectedWithTheSecurityManager(mixed $token)
	{
		$this->expectException(TInvalidCallbackException::class);
		$this->expectExceptionMessageMatches('/token/i');
		PradoUnit::invoke(new TActiveFileUpload(), 'popParamsByToken', $token);
	}

	/**
	 * @dataProvider invalidTokenProvider
	 */
	public function testInvalidTokenIsRejectedWithTheCache(mixed $token)
	{
		$this->withCache(function () use ($token) {
			$this->expectException(TInvalidCallbackException::class);
			PradoUnit::invoke(new TActiveFileUpload(), 'popParamsByToken', $token);
		});
	}

	public function testCacheTokenIsRandomAndUsedOnce()
	{
		$this->withCache(function ($cache) {
			$upload = new TActiveFileUpload();
			$upload->setID('Upload');
			$params = new TActiveFileUploadCallbackParams();
			$params->files[] = ['fileName' => 'a.txt'];
			$first = PradoUnit::invoke($upload, 'pushParamsAndGetToken', $params);
			$second = PradoUnit::invoke($upload, 'pushParamsAndGetToken', $params);

			$this->assertNotSame($first, $second);
			$this->assertSame($params->files, PradoUnit::invoke($upload, 'popParamsByToken', $first)->files);
			$this->expectException(TInvalidCallbackException::class);
			PradoUnit::invoke($upload, 'popParamsByToken', $first);
		});
	}

	public function testCacheTokenOfAnotherValueIsRejected()
	{
		$this->withCache(function ($cache) {
			$cache->values['stolen'] = serialize(new \stdClass());
			$this->expectException(TInvalidCallbackException::class);
			PradoUnit::invoke(new TActiveFileUpload(), 'popParamsByToken', 'stolen');
		});
	}
}
