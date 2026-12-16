<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage;
use Prado\Web\THttpResponse;
use Prado\Web\UI\ActiveControls\TActivePageAdapter;
use Prado\Web\UI\ActiveControls\TCallbackClientScript;
use Prado\Web\UI\ActiveControls\TCallbackResponseAdapter;
use Prado\Web\UI\TControl;

/**
 * Regression tests of TCallbackClientScript.
 */
class TCallbackClientScriptTest extends TestCase
{
	public function testToggleWithoutAnEffectTogglesAtOnce()
	{
		$client = new TCallbackClientScript();
		$client->toggle('Target');

		$this->assertStringContainsString('toggle', json_encode($client->getClientFunctionsToExecute()));
	}

	public function testControlRegisteredTwiceForRenderKeepsOneBoundary()
	{
		$response = new THttpResponse();
		$response->setAdapter(new TCallbackResponseAdapter($response));
		$adapter = new class() extends TActivePageAdapter {
			public function __construct()
			{
			}
		};
		$page = new class() extends TTestCallbackPage {
			public $testAdapter;
			public function getAdapter()
			{
				return $this->testAdapter;
			}
		};
		$page->testAdapter = $adapter;
		$control = new TControl();
		$control->setID('Target');
		$page->getControls()->add($control);
		$client = new class() extends TCallbackClientScript {
			public $testResponse;
			public function getResponse()
			{
				return $this->testResponse;
			}
		};
		$client->testResponse = $response;

		$client->replaceContent($control, $control);
		$client->appendScriptBlock($control);

		$functions = $client->getClientFunctionsToExecute();
		$this->assertCount(2, $functions);
		$replace = reset($functions[0]);
		$append = reset($functions[1]);
		$this->assertNotEmpty($replace[2]);
		$this->assertSame($replace[2], $append[0]);
	}
}
