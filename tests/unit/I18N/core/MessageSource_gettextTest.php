<?php

namespace Prado\Test\Unit\I18N\core;

use PHPUnit\Framework\TestCase;
use Prado\I18N\core\Gettext\TGettext_MO;
use Prado\I18N\core\Gettext\TGettext_PO;
use Prado\I18N\core\MessageSource;
use Prado\I18N\core\MessageSource_gettext;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;
use Prado\Test\Unit\PradoUnit;

class MessageSource_gettextTest extends TestCase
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

	/**
	 * Returns a gettext source in the test directory.
	 * @param ?string $culture the culture, or null to leave it unset.
	 * @param ?string $dir the source directory, or null for the test directory.
	 * @return MessageSource_gettext the source.
	 */
	private function source(?string $culture = 'en_AU', ?string $dir = null): MessageSource_gettext
	{
		$source = MessageSource::factory('gettext', $dir ?? $this->_dir);
		if ($culture !== null) {
			$source->setCulture($culture);
		}
		return $source;
	}

	/**
	 * Writes an MO file without meta and its PO file with meta.
	 * @param string $mofile the MO file path, relative to the test directory.
	 * @param array $strings the [msgid => msgstr] strings.
	 * @param bool $withPo whether to write the PO file.
	 * @param bool $withMo whether to write the MO file.
	 */
	private function writeCatalogue(string $mofile, array $strings, bool $withPo = true, bool $withMo = true): void
	{
		$path = $this->_dir . '/' . $mofile;
		if (!is_dir(dirname($path))) {
			mkdir(dirname($path), 0o777, true);
		}
		if ($withMo) {
			$mo = new TGettext_MO();
			$mo->fromArray(['meta' => [], 'strings' => $strings]);
			$mo->save($path);
		}
		if ($withPo) {
			$po = new TGettext_PO();
			$po->fromArray(['meta' => ['Language' => 'en'], 'strings' => $strings]);
			$po->save(substr($path, 0, -3) . '.po');
		}
	}

	/**
	 * Returns the strings of a PO file.
	 * @param string $pofile the PO file path, relative to the test directory.
	 * @return array the [msgid => msgstr] strings.
	 */
	private function poStrings(string $pofile): array
	{
		$po = new TGettext_PO($this->_dir . '/' . $pofile);
		$po->load();
		return $po->toArray()['strings'];
	}

	public function testSaveKeepsNumericIdsAndTranslations()
	{
		$this->writeCatalogue('messages.mo', ['10' => 'ten', '1e1' => 'x']);
		$source = $this->source('');
		$source->append('New');
		$this->assertTrue($source->save());
		$this->assertSame(['10' => 'ten', '1e1' => 'x', 'New' => ''], $this->poStrings('messages.po'));
	}

	public function testDeleteAndUpdateCompareTheIdStrictly()
	{
		$this->writeCatalogue('messages.mo', ['10' => 'ten', '1e1' => 'x', 'A' => 'a']);
		$source = $this->source('');
		$this->assertFalse($source->delete('10.0'));
		$this->assertTrue($source->delete('10'));
		$this->assertSame(['1e1' => 'x', 'A' => 'a'], $this->poStrings('messages.po'));
		$this->assertFalse($source->update('10', 'y', ''));
		$this->assertTrue($source->update('1e1', 'y', ''));
		$this->assertTrue($source->update('A', 'b', ''));
		$this->assertSame(['1e1' => 'y', 'A' => 'b'], $this->poStrings('messages.po'));
		$mo = new TGettext_MO($this->_dir . '/messages.mo');
		$mo->load();
		$this->assertSame(['1e1' => 'y', 'A' => 'b'], $mo->toArray()['strings']);
	}

	public function testCataloguesSplitsTheExtensionAtTheEnd()
	{
		$this->writeCatalogue('x.mod.mo', [], false);
		$this->assertSame([['x', 'mod']], $this->source('')->catalogues());
	}

	public function testCataloguesOfAMissingDirectory()
	{
		$this->assertSame([], $this->source('', $this->_dir . '/missing')->catalogues());
	}

	public function testLoadWithoutACulture()
	{
		$this->writeCatalogue('messages.mo', ['A' => 'a']);
		$source = $this->source(null);
		$this->assertTrue($source->load());
		$this->assertSame(['messages.mo' => ['A' => ['a', 0, '']]], $source->read());
	}

	public function testSaveClearsTheUntranslatedList()
	{
		$this->writeCatalogue('messages.mo', ['A' => 'a']);
		$source = $this->source('');
		$source->append('New');
		$this->assertTrue($source->save());
		$this->assertSame([], PradoUnit::getProp($source, 'untranslated'));
		$this->assertFalse($source->save(), 'Nothing is left to save.');
	}
}
