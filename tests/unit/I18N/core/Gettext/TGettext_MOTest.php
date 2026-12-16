<?php

namespace Prado\Test\Unit\I18N\core\Gettext;

use PHPUnit\Framework\TestCase;
use Prado\I18N\core\Gettext\TGettext_MO;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;
use Prado\Test\Unit\PradoUnit;

class TGettext_MOTest extends TestCase
{
	use TTempDirectoryTrait;

	protected function tearDown(): void
	{
		$this->removeTempDirectories();
	}

	public function testLoadReadsTheMetaAndAnEmptyTranslation()
	{
		$dir = $this->makeTempDirectory();
		$data = ['meta' => ['Language' => 'de'], 'strings' => ['Bye' => '', 'Hello' => 'Hallo']];
		$writer = new TGettext_MO();
		$writer->fromArray($data);
		$this->assertTrue($writer->save("$dir/m.mo"));
		$mo = new TGettext_MO("$dir/m.mo");
		$this->assertTrue($mo->load());
		$this->assertSame($data, $mo->toArray());
	}

	public function testLoadRejectsAnEmptyOrTruncatedFile()
	{
		$dir = $this->makeTempDirectory();
		foreach (['' => 'empty', "\xde\x12" => 'short', "\xde\x12\x04\x95" => 'magic'] as $data => $name) {
			file_put_contents("$dir/$name.mo", $data);
			$mo = new TGettext_MO("$dir/$name.mo");
			$this->assertFalse($mo->load(), $name);
			$this->assertNull(PradoUnit::getProp($mo, '_handle'), $name);
		}
	}

	public function testLoadClosesTheFileOfAnUnknownMagicOrRevision()
	{
		$dir = $this->makeTempDirectory();
		file_put_contents("$dir/magic.mo", pack('V*', 0x12345678, 0, 0, 0, 0));
		file_put_contents("$dir/rev.mo", pack('V*', 0x950412de, 1, 0, 0, 0));
		foreach (['magic', 'rev'] as $name) {
			$mo = new TGettext_MO("$dir/$name.mo");
			$this->assertFalse($mo->load(), $name);
			$this->assertNull(PradoUnit::getProp($mo, '_handle'), $name);
		}
	}

	public function testReadReturnsNullForZeroBytes()
	{
		$handle = fopen('php://memory', 'w+b');
		fwrite($handle, 'abc');
		rewind($handle);
		$mo = new TGettext_MO();
		PradoUnit::setProp($mo, '_handle', $handle);

		$this->assertNull($mo->_read(0));
		$this->assertSame('a', $mo->_read());
	}
}
