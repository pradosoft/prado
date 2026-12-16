<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TClientScriptManager;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TCircleHotSpot;
use Prado\Web\UI\WebControls\THotSpotMode;
use Prado\Web\UI\WebControls\TImageMap;

class TImageMapTest extends TestCase
{
	private function onPage(): TImageMap
	{
		$page = new TPage();
		$cs = $this->getMockBuilder(TClientScriptManager::class)->setConstructorArgs([$page])
			->onlyMethods(['registerPostBackControl'])->getMock();
		PradoUnit::setProp($page, '_clientScript', $cs);
		$map = new TImageMap();
		$map->setID('map');
		$map->setImageUrl('plan.png');
		$page->getControls()->add($map);
		return $map;
	}

	private function circle(?string $mode = null): TCircleHotSpot
	{
		$circle = new TCircleHotSpot();
		$circle->setX(5);
		$circle->setY(5);
		$circle->setRadius(2);
		$circle->setNavigateUrl('/room');
		if ($mode !== null) {
			$circle->setHotSpotMode($mode);
		}
		return $circle;
	}

	private function render(TImageMap $map): string
	{
		$tw = new TTextWriter();
		$map->render(new THtmlWriter($tw));
		return $tw->flush();
	}

	public function testImageMapModeAndTargetApplyWithoutChangingTheHotSpots()
	{
		$map = $this->onPage();
		$map->setHotSpotMode(THotSpotMode::Inactive);
		$map->setTarget('_blank');
		$map->getHotSpots()->add($inherits = $this->circle());
		$map->getHotSpots()->add($own = $this->circle(THotSpotMode::Navigate));
		$own->setTarget('_self');

		$html = $this->render($map);
		$this->assertStringNotContainsString('target="_blank"', $html);
		$this->assertStringContainsString('href="/room" target="_self"', $html);
		$this->assertSame(THotSpotMode::NotSet, $inherits->getHotSpotMode());
		$this->assertSame('', $inherits->getTarget());

		$map->setHotSpotMode(THotSpotMode::Navigate);
		$this->assertStringContainsString('href="/room" target="_blank"', $this->render($map));
		$this->assertSame(THotSpotMode::NotSet, $inherits->getHotSpotMode());
		$this->assertSame('', $inherits->getTarget());

		$map->setHotSpotMode(THotSpotMode::NotSet);
		$map->setTarget('');
		$html = $this->render($map);
		$this->assertSame(1, substr_count($html, 'target='));
		$this->assertSame(2, substr_count($html, 'href="/room"'));
	}
}
