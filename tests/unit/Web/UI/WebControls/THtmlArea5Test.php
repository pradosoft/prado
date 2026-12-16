<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Prado;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\WebControls\THtmlArea5;

class THtmlArea5Test extends TestCase
{
	public function testScanAssetNamesSkipsDotsAndListsNothingForAMissingFolder()
	{
		$area = new THtmlArea5();
		$aliases = PradoUnit::getStaticProp(Prado::class, '_aliases');
		try {
			Prado::setPathOfAlias('THtmlArea5TestScan', __DIR__ . DIRECTORY_SEPARATOR . 'data');
			$names = PradoUnit::invoke($area, 'scanAssetNames', 'THtmlArea5TestScan');
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_aliases', $aliases);
		}
		sort($names);
		$this->assertSame(['hello.xml', 'hello.xsl'], $names);
		$this->assertSame([], PradoUnit::invoke($area, 'scanAssetNames', 'Vendor\\prado-test-missing-folder'));
		$this->assertSame([], PradoUnit::invoke($area, 'scanAssetNames', 'NoSuchAlias\\langs'));
	}
}
