<?php

namespace Prado\Test\Unit\I18N\core\Gettext;

use PHPUnit\Framework\TestCase;
use Prado\I18N\core\Gettext\TGettext_PO;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;

class TGettext_POTest extends TestCase
{
	use TTempDirectoryTrait;

	protected function tearDown(): void
	{
		$this->removeTempDirectories();
	}

	public function testSaveAndLoadRoundTripEscapes()
	{
		$dir = $this->makeTempDirectory();
		$data = ['meta' => ['Language' => 'de'], 'strings' => ['C:\\new' => 'sag "hallo"', "two\nlines" => "tab\there"]];
		$writer = new TGettext_PO();
		$writer->fromArray($data);
		$this->assertTrue($writer->save("$dir/m.po"));
		$po = new TGettext_PO("$dir/m.po");
		$this->assertTrue($po->load());
		$this->assertSame($data, $po->toArray());
	}
}
