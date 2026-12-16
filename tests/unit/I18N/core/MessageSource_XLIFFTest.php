<?php

namespace Prado\Test\Unit\I18N\core;

use DOMDocument;
use PHPUnit\Framework\TestCase;
use Prado\I18N\core\MessageSource_XLIFF;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;

class MessageSource_XLIFFTest extends TestCase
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

	private function createSource(string $culture = 'en_US', ?string $dir = null): MessageSource_XLIFF
	{
		$source = new MessageSource_XLIFF($dir ?? $this->_dir);
		$source->setCulture($culture);
		return $source;
	}

	/**
	 * Writes an XLIFF file with one trans-unit per element of $units.
	 * @param array $units each unit is [id, source, target] or [id, source, target, note]; a null target omits the element.
	 */
	private function writeXliff(string $file, array $units, bool $withFile = true): string
	{
		$body = '';
		foreach ($units as $unit) {
			$body .= "\n<trans-unit id=\"{$unit[0]}\">\n<source>{$unit[1]}</source>\n";
			if ($unit[2] !== null) {
				$body .= "<target>{$unit[2]}</target>\n";
			}
			if (isset($unit[3])) {
				$body .= "<note>{$unit[3]}</note>\n";
			}
			$body .= "</trans-unit>\n";
		}
		$body = "<body>$body</body>";
		if ($withFile) {
			$body = "<file source-language=\"EN\" original=\"messages\">$body</file>";
		}
		$path = $this->_dir . '/' . $file;
		if (!is_dir(dirname($path))) {
			mkdir(dirname($path), 0o777, true);
		}
		file_put_contents($path, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<xliff version=\"1.0\">$body</xliff>");
		return $path;
	}

	/**
	 * Returns each trans-unit of a file as [id, source, target, note]; a missing element is null.
	 */
	private function readUnits(string $file): array
	{
		$dom = new DOMDocument();
		$dom->load($this->_dir . '/' . $file);
		$units = [];
		foreach ($dom->getElementsByTagName('trans-unit') as $unit) {
			$value = fn ($name) => $unit->getElementsByTagName($name)->item(0)?->textContent;
			$units[] = [$unit->getAttribute('id'), $value('source'), $value('target'), $value('note')];
		}
		return $units;
	}

	public function testLoadSkipsAnUnreadableFile()
	{
		file_put_contents($this->_dir . '/messages.xml', 'not xml');
		$source = $this->createSource('');

		$this->assertTrue($source->load());
		$this->assertSame([], $source->read());
	}

	public function testLoadWithoutACulture()
	{
		$this->writeXliff('messages.xml', []);
		$source = new MessageSource_XLIFF($this->_dir);
		$this->assertTrue($source->load());
		$this->assertSame(['messages.xml' => []], $source->read());
	}

	public function testCataloguesOfAMissingDirectory()
	{
		$this->assertSame([], $this->createSource('', $this->_dir . '/missing')->catalogues());
	}




}
