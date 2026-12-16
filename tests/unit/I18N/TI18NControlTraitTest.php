<?php

namespace Prado\Test\Unit\I18N;

use PHPUnit\Framework\TestCase;
use Prado\I18N\TGlobalization;
use Prado\I18N\TI18NControl;
use Prado\Test\Unit\Harness\TTestApplication;
use Prado\Test\Unit\PradoUnit;
use Prado\Util\TBehavior;

/**
 * Answers the culture and charset filter events of TI18NControlTrait with fixed values.
 */
class TI18NControlTraitDefaultsBehavior extends TBehavior
{
	public function __construct(private mixed $_charset, private mixed $_culture)
	{
		parent::__construct();
	}

	public function dyDefaultCharsetValue($value, $chain)
	{
		$chain->dyDefaultCharsetValue($value);
		return $this->_charset;
	}

	public function dyDefaultCultureValue($value, $chain)
	{
		$chain->dyDefaultCultureValue($value);
		return $this->_culture;
	}
}

class TI18NControlTraitTest extends TestCase
{
	private array $_appSnapshot;

	protected function setUp(): void
	{
		$this->_appSnapshot = TTestApplication::snapshotApp(null, ['_globalization']);
	}

	protected function tearDown(): void
	{
		TTestApplication::restoreApp($this->_appSnapshot);
	}

	private function setGlobalization(?TGlobalization $globalization): void
	{
		PradoUnit::setProp(\Prado\Prado::getApplication(), '_globalization', $globalization);
	}

	private function newGlobalization(?string $culture, ?string $charset, ?string $defaultCharset = 'UTF-8'): TGlobalization
	{
		$globalization = new TGlobalization();
		$globalization->setCulture($culture ?? '');
		PradoUnit::setProp($globalization, '_culture', $culture);
		$globalization->setCharset($charset);
		$globalization->setDefaultCharset($defaultCharset);
		return $globalization;
	}

	public function testCharsetFallsBackToTheDefaultCharset(): void
	{
		$this->setGlobalization($this->newGlobalization('en', null, 'ISO-8859-15'));
		$this->assertSame('ISO-8859-15', (new TI18NControl())->getCharset());
	}

	public function testCharsetWithEmptyApplicationCharsetsIsUtf8(): void
	{
		$this->setGlobalization($this->newGlobalization('en', '', ''));
		$this->assertSame('UTF-8', (new TI18NControl())->getCharset());
	}

	public function testCharsetWithEmptyApplicationCharsetsIsTheBehaviorValue(): void
	{
		$this->setGlobalization($this->newGlobalization('en', '', ''));
		$control = new TI18NControl();
		$control->attachBehavior('defaults', new TI18NControlTraitDefaultsBehavior('ISO-8859-2', null));
		$this->assertSame('ISO-8859-2', $control->getCharset());
	}

	public function testCultureWithAnEmptyApplicationCultureIsTheBehaviorValue(): void
	{
		$this->setGlobalization($this->newGlobalization(null, 'UTF-8'));
		$control = new TI18NControl();
		$this->assertSame('', $control->getCulture());
		$control->attachBehavior('defaults', new TI18NControlTraitDefaultsBehavior(null, 'es'));
		$this->assertSame('es', $control->getCulture());
	}
}
