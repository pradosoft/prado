<?php

/**
 * TTestApplicationConfigurationTest class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\HarnessTests;

use Prado\Test\Unit\PradoUnit;
use Prado\Test\Unit\Harness\TTestApplicationConfiguration;
use Prado\TApplication;
use Prado\Xml\TXmlDocument;

/**
 * Unit tests for {@see TTestApplicationConfiguration}.
 *
 * Covers the in-memory configuration property (default, getter/setter round-trip)
 * and the {@see TTestApplicationConfiguration::readConfigurationFile()} override
 * for each shape the parent contract may return (array, TXmlDocument, null) as
 * well as the fall-through path when no memory payload is set.
 *
 */
class TTestApplicationConfigurationTest extends \PHPUnit\Framework\TestCase
{
	private TTestApplicationConfiguration $_config;

	protected function setUp(): void
	{
		$this->_config = new TTestApplicationConfiguration();
	}

	// -----------------------------------------------------------------------
	// Memory configuration property
	// -----------------------------------------------------------------------

	public function testMemoryConfiguration_defaultsToFalse(): void
	{
		$this->assertFalse($this->_config->getMemoryConfiguration());
	}

	public function testMemoryConfiguration_setterRoundTrip_array(): void
	{
		$payload = ['application' => ['Mode' => 'Debug']];
		$this->_config->setMemoryConfiguration($payload);
		$this->assertSame($payload, $this->_config->getMemoryConfiguration());
	}

	public function testMemoryConfiguration_setterRoundTrip_null(): void
	{
		$this->_config->setMemoryConfiguration(null);
		$this->assertNull($this->_config->getMemoryConfiguration());
	}

	public function testMemoryConfiguration_setterRoundTrip_xmlDocument(): void
	{
		$dom = new TXmlDocument('1.0', 'utf-8');
		$this->_config->setMemoryConfiguration($dom);
		$this->assertSame($dom, $this->_config->getMemoryConfiguration());
	}

	// -----------------------------------------------------------------------
	// readConfigurationFile: short-circuit on memory payload
	// -----------------------------------------------------------------------

	public function testReadConfigurationFile_arrayPayload_returnedDirectly(): void
	{
		$payload = ['application' => ['Mode' => 'Performance']];
		$this->_config->setMemoryConfiguration($payload);

		// File arguments are irrelevant — the memory path must short-circuit.
		$result = PradoUnit::invoke(
			$this->_config,
			'readConfigurationFile',
			TApplication::CONFIG_TYPE_PHP,
			'/definitely/not/a/real/file',
		);
		$this->assertSame($payload, $result);
	}

	public function testReadConfigurationFile_xmlDocumentPayload_returnedDirectly(): void
	{
		$dom = new TXmlDocument('1.0', 'utf-8');
		$this->_config->setMemoryConfiguration($dom);

		$result = PradoUnit::invoke(
			$this->_config,
			'readConfigurationFile',
			TApplication::CONFIG_TYPE_XML,
			'/definitely/not/a/real/file',
		);
		$this->assertSame($dom, $result);
	}

	public function testReadConfigurationFile_nullPayload_returnedAsSkip(): void
	{
		// `null` is a meaningful payload — "skip this file" — and must be
		// distinguishable from the default `false` (which falls through).
		$this->_config->setMemoryConfiguration(null);

		$result = PradoUnit::invoke(
			$this->_config,
			'readConfigurationFile',
			TApplication::CONFIG_TYPE_PHP,
			'/definitely/not/a/real/file',
		);
		$this->assertNull($result);
	}

	// -----------------------------------------------------------------------
	// readConfigurationFile: fall-through to parent reader when unset
	// -----------------------------------------------------------------------

	public function testReadConfigurationFile_defaultsToParentReader_phpReturnsArray(): void
	{
		// Memory payload left at default `false` — parent reader must run.
		$tmp = tempnam(sys_get_temp_dir(), 'ttac_') . '.php';
		file_put_contents($tmp, "<?php return ['application' => ['Mode' => 'Debug']];");

		try {
			$result = PradoUnit::invoke(
				$this->_config,
				'readConfigurationFile',
				TApplication::CONFIG_TYPE_PHP,
				$tmp,
			);
			$this->assertSame(['application' => ['Mode' => 'Debug']], $result);
		} finally {
			@unlink($tmp);
		}
	}

	public function testReadConfigurationFile_defaultsToParentReader_xmlReturnsDocument(): void
	{
		$tmp = tempnam(sys_get_temp_dir(), 'ttac_') . '.xml';
		file_put_contents($tmp, '<?xml version="1.0"?><application Mode="Debug"/>');

		try {
			$result = PradoUnit::invoke(
				$this->_config,
				'readConfigurationFile',
				TApplication::CONFIG_TYPE_XML,
				$tmp,
			);
			$this->assertInstanceOf(TXmlDocument::class, $result);
		} finally {
			@unlink($tmp);
		}
	}
}
