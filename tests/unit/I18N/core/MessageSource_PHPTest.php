<?php

namespace Prado\Test\Unit\I18N\core;

use PHPUnit\Framework\TestCase;
use Prado\I18N\core\MessageSource_PHP;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;

class MessageSource_PHPTest extends TestCase
{
	use TTempDirectoryTrait;

	private string $_dir;

	protected function setUp(): void
	{
		$this->_dir = $this->makeTempDirectory();
	}

	protected function tearDown(): void
	{
		$this->removeTempDirectories();
	}

	private function createSource(string $culture = 'en_US', ?string $dir = null): MessageSource_PHP
	{
		$source = new MessageSource_PHP($dir ?? $this->_dir);
		$source->setCulture($culture);
		return $source;
	}

	/**
	 * Writes a PHP catalogue file with the given trans-units.
	 */
	private function writeCatalogue(string $file, array $units): string
	{
		$path = $this->_dir . '/' . $file;
		if (!is_dir(dirname($path))) {
			mkdir(dirname($path), 0o777, true);
		}
		$php = ['info' => ['source-language' => 'EN', 'original' => 'messages'], 'trans-unit' => $units];
		file_put_contents($path, "<?php\nreturn " . var_export($php, true) . ';');
		return $path;
	}

	/**
	 * Returns the trans-units of a catalogue file.
	 */
	private function readUnits(string $file): array
	{
		return (include $this->_dir . '/' . $file)['trans-unit'];
	}

	public function testLoadSkipsAFileReturningFalse()
	{
		file_put_contents($this->_dir . '/messages.php', '<?php return false;');
		$source = $this->createSource('');

		$this->assertTrue($source->load());
		$this->assertSame([], $source->read());
	}

	public function testLoadReadsAFileWithoutTransUnits()
	{
		file_put_contents($this->_dir . '/messages.php', '<?php return ["info" => []];');
		$source = $this->createSource('');
		$this->assertTrue($source->load());
		$this->assertSame(['messages.php' => []], $source->read());
	}

	public function testLoadWithoutACulture()
	{
		$this->writeCatalogue('messages.php', []);
		$source = new MessageSource_PHP($this->_dir);
		$this->assertTrue($source->load());
		$this->assertSame(['messages.php' => []], $source->read());
	}

	public function testCataloguesOfAMissingDirectory()
	{
		$this->assertSame([], $this->createSource('', $this->_dir . '/missing')->catalogues());
	}

	public function testCataloguesSplitsTheExtensionAtTheEnd()
	{
		$this->writeCatalogue('app.php.fr.php', []);
		$this->assertSame([['app.php', 'fr']], $this->createSource('')->catalogues());
	}

	public function testUpdateAndDeleteCompareTheSourceStrictly()
	{
		$this->writeCatalogue('messages.php', [['source' => '10', 'target' => 'ten']]);
		$source = $this->createSource('');
		$source->update('1e1', 'x', '');
		$this->assertFalse($source->delete('1e1'));
		$this->assertFalse($source->delete('10.0'));
		$this->assertSame([['source' => '10', 'target' => 'ten']], $this->readUnits('messages.php'));
		$this->assertTrue($source->delete('10'));
	}

	public function testUpdateOfAMissingMessageIsFalseAndKeepsTheFile()
	{
		$path = $this->writeCatalogue('messages.php', [['source' => 'A', 'target' => 'a']]);
		file_put_contents($path, file_get_contents($path) . "\n// kept");
		$source = $this->createSource('');
		$this->assertFalse($source->update('Missing', 'x', ''));
		$this->assertStringEndsWith("\n// kept", file_get_contents($path), 'The file is not rewritten.');
		$this->assertTrue($source->update('A', 'b', ''));
		$this->assertSame([['source' => 'A', 'target' => 'b']], $this->readUnits('messages.php'));
	}

	public function testSaveClearsTheUntranslatedList()
	{
		$source = $this->createSource('');
		$source->append('Hello');
		$this->assertTrue($source->save());
		$this->assertFalse($source->save(), 'Nothing is left to save.');
		$this->assertSame([['source' => 'Hello', 'target' => '']], $this->readUnits('messages.php'));
	}
}
