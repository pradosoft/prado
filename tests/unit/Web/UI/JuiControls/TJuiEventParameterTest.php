<?php

namespace Prado\Test\Unit\Web\UI\JuiControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\THttpResponse;
use Prado\Web\UI\JuiControls\TJuiEventParameter;

/**
 * Regression tests of TJuiEventParameter.
 */
class TJuiEventParameterTest extends TestCase
{
	public function testPropertyIsReadByName()
	{
		$callbackParameter = (object) ['draggable' => 'ctl0_Item'];
		$param = new TJuiEventParameter(new THttpResponse(), $callbackParameter);

		$this->assertSame($callbackParameter, $param->CallbackParameter);
	}

	public function testControlSuffixReadsAControlIdOfTheCallbackParameter()
	{
		$param = new TJuiEventParameter(new THttpResponse(), (object) ['draggable' => '']);

		$this->assertNull($param->DraggableControl);
		$this->assertNull($param->droppableControl);
	}
}
