<?php

/**
 * TPageConfigurationTest
 *
 * Regression tests for the PHP page configuration of
 * {@see \Prado\Web\Services\TPageConfiguration}.
 */

namespace Prado\Test\Unit\Web\Services;

use Prado\Exceptions\TConfigurationException;
use Prado\TComponent;
use Prado\Web\Services\TPageConfiguration;

class TPageConfigurationTest extends \PHPUnit\Framework\TestCase
{
	/**
	 * A PHP include without a 'when' condition always applies.
	 */
	public function testAPhpIncludeWithoutAConditionAlwaysApplies()
	{
		$config = new TPageConfiguration('Home');
		$config->loadPageConfigurationFromPhp(['includes' => [['file' => 'Application.extra']]], __DIR__, '');
		$this->assertSame(['Application.extra' => ['', true]], $config->getExternalConfigurations());
	}

	/**
	 * A PHP include keeps its 'when' condition for the page service to evaluate.
	 */
	public function testAPhpIncludeKeepsItsCondition()
	{
		$config = new TPageConfiguration('Home');
		$config->loadPageConfigurationFromPhp(['includes' => [['file' => 'Application.extra', 'when' => 'false']]], __DIR__, 'Admin');
		$this->assertSame(['Application.extra' => ['Admin', 'false']], $config->getExternalConfigurations());
	}

	/**
	 * A file included twice applies when either condition holds.
	 */
	public function testAPhpIncludeRepeatedJoinsTheConditions()
	{
		$config = new TPageConfiguration('Home');
		$config->loadPageConfigurationFromPhp(['includes' => [
			['file' => 'Application.extra'],
			['file' => 'Application.extra', 'when' => 'false'],
		]], __DIR__, '');
		[$pagePath, $condition] = $config->getExternalConfigurations()['Application.extra'];
		$this->assertSame('(1) || (false)', $condition);
		$this->assertTrue((new TComponent())->evaluateExpression($condition));
	}

	/**
	 * A numeric PHP page key, which PHP stores as an integer, names its page.
	 */
	public function testANumericPhpPageKeyNamesItsPage()
	{
		$pages = ['pages' => [
			404 => ['properties' => ['Title' => 'Missing']],
			'Home' => ['properties' => ['Title' => 'Welcome']],
		]];
		foreach (['404' => 'Missing', 'Home' => 'Welcome'] as $pagePath => $title) {
			$config = new TPageConfiguration((string) $pagePath);
			$config->loadPageConfigurationFromPhp($pages, __DIR__, '');
			$this->assertSame(['Title' => $title], $config->getProperties());
		}
	}

	/**
	 * An empty PHP page key is refused, as an XML page without an id is.
	 */
	public function testAnEmptyPhpPageKeyIsRefused()
	{
		$config = new TPageConfiguration('Home');
		$this->expectException(TConfigurationException::class);
		$config->loadPageConfigurationFromPhp(['pages' => ['' => ['properties' => ['Title' => 'None']]]], __DIR__, '');
	}
}
