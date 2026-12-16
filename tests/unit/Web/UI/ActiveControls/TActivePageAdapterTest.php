<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\ActiveControls\ICallbackEventHandler;
use Prado\Web\UI\ActiveControls\TActiveButton;
use Prado\Web\UI\ActiveControls\TActivePageAdapter;
use Prado\Web\UI\ActiveControls\TBaseActiveControl;
use Prado\Web\UI\TControl;

class TActivePageAdapterNoClientSideTarget extends TControl implements ICallbackEventHandler
{
	public function raiseCallbackEvent($param)
	{
	}

	public function getActiveControl()
	{
		return new TBaseActiveControl($this);
	}
}

/**
 * Regression tests of TActivePageAdapter.
 */
class TActivePageAdapterTest extends TestCase
{
	protected function createAdapter(): TActivePageAdapter
	{
		return new class() extends TActivePageAdapter {
			public function __construct()
			{
			}
		};
	}

	public function testCallbackRetargetedToAControlWithoutClientSideSendsThePageState()
	{
		$adapter = $this->createAdapter();
		$adapter->setCallbackEventTarget(new TActivePageAdapterNoClientSideTarget());

		$this->assertTrue(PradoUnit::invoke($adapter, 'getSendsPageState'));
	}

	public function testCallbackTargetFollowsItsEnablePageStateUpdate()
	{
		$adapter = $this->createAdapter();
		$button = new TActiveButton();
		$adapter->setCallbackEventTarget($button);
		$this->assertTrue(PradoUnit::invoke($adapter, 'getSendsPageState'));

		$button->getActiveControl()->getClientSide()->setEnablePageStateUpdate(false);
		$this->assertFalse(PradoUnit::invoke($adapter, 'getSendsPageState'));
	}
}
