<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage;
use Prado\Web\UI\ActiveControls\TCallbackClientScript;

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
}
