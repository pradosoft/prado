<?php

namespace Prado\Test\Unit\I18N;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Prado\I18N\core\MessageFormat;
use Prado\I18N\TGlobalization;
use Prado\I18N\Translation;
use Prado\Prado;
use Prado\Test\Unit\PradoUnit;

/**
 * Translation keeps its formatters and its once-only flags in static state, so each test runs in its own process.
 */
class TranslationTest extends TestCase
{
	private string $_dir;

	protected function setUp(): void
	{
		$this->_dir = sys_get_temp_dir() . '/prado_translation_' . uniqid();
		mkdir($this->_dir);
	}

	/**
	 * Registers a globalization with a translation configuration.
	 */
	private function configure(array $config, string $culture = 'fr'): TGlobalization
	{
		$globalization = new TGlobalization();
		$globalization->setCulture($culture);
		$globalization->setCharset('ISO-8859-1');
		PradoUnit::setProp($globalization, '_translation', $config);
		Prado::getApplication()->setGlobalization($globalization);
		return $globalization;
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testInitReadsTheOptionalConfigurationKeysWithoutAWarning(): void
	{
		$this->configure(['type' => 'PHP', 'source' => $this->_dir]);
		Translation::init();
		$this->assertInstanceOf(MessageFormat::class, Translation::formatter());
		$this->assertSame('Hello', Translation::formatter()->format('Hello'));
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testSaveMessagesWithAutosaveOffDoesNotSave(): void
	{
		$this->configure(['type' => 'PHP', 'source' => $this->_dir, 'autosave' => 'false']);
		Translation::init();
		Translation::formatter()->format('Hello');
		Translation::saveMessages();
		$this->assertSame(['.', '..'], scandir($this->_dir));
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testSaveMessagesWithAutosaveOnSavesTheUntranslatedMessages(): void
	{
		$this->configure(['type' => 'PHP', 'source' => $this->_dir, 'autosave' => 'true']);
		Translation::init();
		Translation::formatter()->format('Hello');
		Translation::saveMessages();
		$this->assertFileExists($this->_dir . '/fr/messages.php');
	}
}
