<?php

namespace Prado\Test\Unit\I18N\core\Gettext;

use PHPUnit\Framework\TestCase;
use Prado\I18N\core\Gettext\TGettext;
use Prado\I18N\core\Gettext\TGettext_MO;
use Prado\I18N\core\Gettext\TGettext_PO;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;

class TGettextTest extends TestCase
{
	use TTempDirectoryTrait;

	protected function tearDown(): void
	{
		$this->removeTempDirectories();
	}

	public function testToMOAndToPOConvertTheStrings()
	{
		$po = new TGettext_PO();
		$po->fromArray(['meta' => ['Language' => 'de'], 'strings' => ['Hello' => 'Hallo']]);
		$mo = $po->toMO();
		$this->assertInstanceOf(TGettext_MO::class, $mo);
		$this->assertSame($po->toArray(), $mo->toArray());
		$this->assertInstanceOf(TGettext_PO::class, $mo->toPO());
		$this->assertSame($po->toArray(), $mo->toPO()->toArray());
	}

	public function testPoFile2moFileWritesTheMoFile()
	{
		$dir = $this->makeTempDirectory();
		$po = new TGettext_PO();
		$po->fromArray(['meta' => ['Language' => 'de'], 'strings' => ['Hello' => 'Hallo']]);
		$po->save("$dir/m.po");
		$this->assertTrue(TGettext::poFile2moFile("$dir/m.po", "$dir/m.mo"));
		$mo = new TGettext_MO("$dir/m.mo");
		$this->assertTrue($mo->load());
		$this->assertSame($po->toArray(), $mo->toArray());
	}
}
