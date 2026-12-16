<?php

namespace Prado\Test\Unit\Web\UI\JuiControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Prado;
use Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Services\TPageService;
use Prado\Web\UI\JuiControls\TJuiDatePicker;
use Prado\Web\UI\TClientScriptManager;
use Prado\Web\UI\THtmlWriter;

/**
 * Regression tests of TJuiDatePicker.
 */
class TJuiDatePickerTest extends TestCase
{
	protected string $_timeZone;

	protected function setUp(): void
	{
		$this->_timeZone = date_default_timezone_get();
		date_default_timezone_set('UTC');
	}

	protected function tearDown(): void
	{
		date_default_timezone_set($this->_timeZone);
	}

	public function testValidationPropertyValueOfTheTimestampZero()
	{
		$picker = new TJuiDatePicker();
		$picker->setText('01-01-1970');

		$this->assertSame(0, $picker->getValidationPropertyValue());
	}

	public function testValidationPropertyValueOfAnUnparsableTextIsTheText()
	{
		$picker = new TJuiDatePicker();
		$picker->setText('not a date');
		$this->assertSame('not a date', $picker->getValidationPropertyValue());

		$picker->setText('');
		$this->assertSame('', $picker->getValidationPropertyValue());
	}

	public function testValidationPropertyValueOfADateIsItsTimestamp()
	{
		$picker = new TJuiDatePicker();
		$picker->setText('02-01-1970');

		$this->assertSame(86400, $picker->getValidationPropertyValue());
	}

	/**
	 * @return string the end scripts the picker registers in a new page
	 */
	protected function renderInANewPage(): string
	{
		$app = Prado::getApplication();
		$service = $app->getService();
		$app->setService(new TPageService());
		try {
			$page = new class() extends TTestCallbackPage {
				private $_manager;
				public function getClientScript()
				{
					// The test application has no writable asset directory to publish Prado scripts.
					return $this->_manager ??= new class($this) extends TClientScriptManager {
						protected function registerPradoScriptInternal($name)
						{
						}
					};
				}
			};
			$picker = new TJuiDatePicker();
			$picker->setID('Picker');
			$page->getControls()->add($picker);
			$other = new TJuiDatePicker();
			$other->setID('Other');
			$page->getControls()->add($other);
			$writer = new THtmlWriter(new TTextWriter());
			PradoUnit::invoke($picker, 'addAttributesToRender', $writer);
			PradoUnit::invoke($other, 'addAttributesToRender', $writer);
			$scripts = new TTextWriter();
			$page->getClientScript()->renderEndScripts($scripts);
			return $scripts->flush();
		} finally {
			$app->setService($service);
		}
	}

	public function testEachPageSetsTheRegionalDefaultsOnce()
	{
		foreach ([1, 2] as $pageNumber) {
			$scripts = $this->renderInANewPage();

			$this->assertSame(1, substr_count($scripts, 'jQuery.datepicker.setDefaults'), "page $pageNumber");
			$this->assertMatchesRegularExpression('/jQuery\.datepicker\.regional\[["\']en["\']\]/', $scripts);
		}
	}
}
