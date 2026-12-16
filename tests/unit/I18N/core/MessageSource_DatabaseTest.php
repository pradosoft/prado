<?php

namespace Prado\Test\Unit\I18N\core;

use PHPUnit\Framework\TestCase;
use Prado\Data\TDataSourceConfig;
use Prado\Data\TDbConnection;
use Prado\I18N\core\MessageSource_Database;
use Prado\Prado;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;
use Prado\Test\Unit\PradoUnit;

class MessageSource_DatabaseTest extends TestCase
{
	use TTempDirectoryTrait;

	/** The ID of the data source module the tests register. */
	private const MODULE_ID = 'messagesource_database_test';

	/** @var array the application modules before the test. */
	private array $_modules;

	/** @var TDbConnection the connection to the test database. */
	private TDbConnection $_db;

	protected function setUp(): void
	{
		if (!extension_loaded('pdo_sqlite')) {
			$this->markTestSkipped('pdo_sqlite is required.');
		}
		$file = $this->makeTempDirectory('prado_msgsrc_db_') . DIRECTORY_SEPARATOR . 'messages.db';
		$this->_db = new TDbConnection('sqlite:' . $file);
		$this->_db->setActive(true);
		$schema = preg_replace('/^#.*$/m', '', file_get_contents(dirname(__DIR__, 4) . '/framework/I18N/schema/sqlite.sql'));
		foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
			$this->_db->createCommand($statement)->execute();
		}

		$app = Prado::getApplication();
		$this->_modules = PradoUnit::getProp($app, '_modules');
		$config = new TDataSourceConfig();
		$config->getDbConnection()->setConnectionString('sqlite:' . $file);
		$app->setModule(self::MODULE_ID, $config);
	}

	protected function tearDown(): void
	{
		if (isset($this->_modules)) {
			PradoUnit::setProp(Prado::getApplication(), '_modules', $this->_modules);
		}
		if (isset($this->_db)) {
			$this->_db->setActive(false);
		}
		$this->removeTempDirectories();
	}

	private function createSource(string $culture = 'en_AU'): MessageSource_Database
	{
		$source = new MessageSource_Database(self::MODULE_ID);
		$source->setCulture($culture);
		return $source;
	}

	public function testCataloguesListsTheCatalogues()
	{
		$this->_db->createCommand("INSERT INTO catalogue (name) VALUES ('app')")->execute();
		$this->_db->createCommand("INSERT INTO catalogue (name) VALUES ('messages.en_AU')")->execute();
		$catalogues = $this->createSource()->catalogues();
		$this->assertContains(['messages', 'en_AU'], $catalogues);
		$this->assertContains(['app', null], $catalogues);
	}

	public function testUpdateAndDeleteInAnUnknownCatalogueAreFalse()
	{
		$this->_db->createCommand("INSERT INTO trans_unit (cat_id, id, source, target) VALUES (0, '1', 'Orphan', 'o')")->execute();
		$source = $this->createSource('xx');
		$this->assertFalse($source->update('Orphan', 'changed', '', 'messages'));
		$this->assertFalse($source->delete('Orphan', 'messages'));
		$this->assertSame('o', $this->_db->createCommand("SELECT target FROM trans_unit WHERE source = 'Orphan'")->queryScalar());
	}
}
