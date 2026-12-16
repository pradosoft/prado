<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TPanel;
use Prado\Web\UI\WebControls\TSlider;

class TSliderTest extends TestCase
{
	private function createSlider(?TPanel $parent = null): TSlider
	{
		$page = new TPage();
		$slider = new TSlider();
		$slider->setID('sl');
		if ($parent !== null) {
			$page->getControls()->add($parent);
			$parent->getControls()->add($slider);
		} else {
			$page->getControls()->add($slider);
		}
		return $slider;
	}

	private function options(TSlider $slider): array
	{
		return PradoUnit::invoke($slider, 'getSliderOptions');
	}

	public function testStepSizeIsAFloat()
	{
		$slider = new TSlider();
		$slider->setStepSize('2.5');
		$this->assertSame(2.5, $slider->getStepSize());
		$slider->setStepSize('5');
		$this->assertSame(5.0, $slider->getStepSize());
	}

	public function testLoadPostDataReadsTheHiddenField()
	{
		$slider = $this->createSlider();
		$this->assertTrue($slider->loadPostData('sl', ['sl_1' => '42.5']));
		$this->assertSame(42.5, $slider->getValue());
		$this->assertFalse($slider->loadPostData('sl', ['sl_1' => '42.5']));
	}

	public function testLoadPostDataWithoutTheHiddenFieldKeepsTheValue()
	{
		$slider = $this->createSlider();
		$slider->setValue(7);
		$this->assertFalse($slider->loadPostData('sl', []));
		$this->assertSame(7.0, $slider->getValue());
		$this->assertFalse($slider->getDataChanged());
	}

	public function testLoadPostDataWithAnArrayKeepsTheValue()
	{
		$slider = $this->createSlider();
		$slider->setValue(7);
		$this->assertFalse($slider->loadPostData('sl', ['sl_1' => ['1']]));
		$this->assertSame(7.0, $slider->getValue());
	}

	public function testOptionsListTheGivenValuesInRangeAsAList()
	{
		$slider = $this->createSlider();
		$slider->setMinValue(10);
		$slider->setMaxValue(50);
		$slider->setValues([5, 20, 60, 30]);
		$values = $this->options($slider)['values'];
		$this->assertSame([20, 30, 10.0, 50.0], $values);
		$this->assertSame(array_values($values), $values);
		$this->assertStringStartsWith('[', json_encode($values));
	}

	public function testOptionsAreDisabledWithADisabledParent()
	{
		$panel = new TPanel();
		$slider = $this->createSlider($panel);
		$this->assertFalse($this->options($slider)['disabled']);
		$panel->setEnabled(false);
		$this->assertTrue($this->options($slider)['disabled']);
	}
}
