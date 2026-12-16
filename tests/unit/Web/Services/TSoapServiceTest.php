<?php

/**
 * TSoapServiceTest
 *
 * Unit tests for {@see \Prado\Web\Services\TSoapService}.
 *
 * Covers configuring a soap server from a PHP application configuration, which
 * the XML configuration has always supported.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */

namespace Prado\Test\Unit\Web\Services;

use Prado\Exceptions\TConfigurationException;
use Prado\Prado;
use Prado\TApplication;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Services\TSoapServer;
use Prado\Web\Services\TSoapService;

/**
 * Provider named by the configurations under test.
 */
class TTestSoapServiceProvider
{
	/**
	 * Returns a quote.
	 * @param string $symbol the symbol to quote
	 * @return float the quote
	 * @soapmethod
	 */
	public function getQuote($symbol)
	{
		return 0.0;
	}
}

/**
 * Server named by a PHP configuration, to show the class key is honored.
 */
class TTestSoapServiceServer extends TSoapServer
{
}

/**
 * Server that the fixture configuration files name.
 */
class TTestSoapRecordingServer extends TSoapServer
{
}

class TSoapServiceTest extends \PHPUnit\Framework\TestCase
{
	private string $configurationType;

	protected function setUp(): void
	{
		$application = \Prado\Prado::getApplication();
		$this->configurationType = $application->getConfigurationType();
		$application->setConfigurationType(\Prado\TApplication::CONFIG_TYPE_PHP);
	}

	protected function tearDown(): void
	{
		$application = \Prado\Prado::getApplication();
		$application->setConfigurationType($this->configurationType);
		PradoUnit::setProp($application, '_configFileExt', null);
	}

	/**
	 * Sets the application's configuration type and the file extension it implies.
	 * @param string $type the configuration type.
	 */
	private function configurationType(string $type): void
	{
		$application = Prado::getApplication();
		$application->setConfigurationType($type);
		PradoUnit::setProp($application, '_configFileExt', null);
	}

	/**
	 * Initializes a service, from no element, on a configuration file of the fixtures.
	 * @param string $file the fixture file's namespace under SoapFixtures.
	 */
	private function initFromFile(string $file): TSoapService
	{
		Prado::setPathOfAlias('SoapFixtures', __DIR__ . DIRECTORY_SEPARATOR . 'SoapServiceApp');
		Prado::getApplication()->getRequest()->setServiceParameter('filed');
		$service = new TSoapService();
		$service->setConfigFile('SoapFixtures.' . $file);
		$service->init(null);
		return $service;
	}

	/**
	 * Builds the server a PHP configuration describes.
	 * @param array $config the configuration to load
	 * @param string $id the server to build
	 */
	protected function buildServer(array $config, string $id): TSoapServer
	{
		$service = new TSoapService();
		$reflection = new \ReflectionClass(TSoapService::class);

		$load = $reflection->getMethod('loadConfig');
		$load->setAccessible(true);
		$load->invoke($service, $config);

		$serverID = $reflection->getProperty('_serverID');
		$serverID->setAccessible(true);
		$serverID->setValue($service, $id);

		$create = $reflection->getMethod('createServer');
		$create->setAccessible(true);
		return $create->invoke($service);
	}

	/**
	 * A PHP configuration used to store a plain array, which createServer() could
	 * not read, so configuring a soap server in PHP raised an Error.
	 */
	public function testAPhpConfigurationBuildsTheServer()
	{
		$server = $this->buildServer(['soap' => ['stockquote' => ['properties' => [
			'provider' => TTestSoapServiceProvider::class,
			'sessionpersistent' => 'true',
		]]]], 'stockquote');

		$this->assertInstanceOf(TSoapServer::class, $server);
		$this->assertSame(TTestSoapServiceProvider::class, $server->getProvider());
		$this->assertTrue($server->getSessionPersistent());
	}

	public function testAPhpConfigurationHonorsTheServerClass()
	{
		$server = $this->buildServer(['soap' => ['quote' => [
			'class' => TTestSoapServiceServer::class,
			'properties' => ['provider' => TTestSoapServiceProvider::class],
		]]], 'quote');

		$this->assertInstanceOf(TTestSoapServiceServer::class, $server);
	}

	public function testAPhpConfigurationWithoutAServerIsAccepted()
	{
		$service = new TSoapService();
		$load = new \ReflectionMethod(TSoapService::class, 'loadConfig');
		$load->setAccessible(true);
		$load->invoke($service, ['other' => []]);

		$servers = new \ReflectionProperty(TSoapService::class, '_servers');
		$servers->setAccessible(true);
		$this->assertSame([], $servers->getValue($service));
	}

	public function testADuplicatedServerIdIsRefused()
	{
		$this->expectException(\Prado\Exceptions\TConfigurationException::class);

		$service = new TSoapService();
		$load = new \ReflectionMethod(TSoapService::class, 'loadConfig');
		$load->setAccessible(true);
		$config = ['soap' => ['quote' => ['properties' => []]]];
		$load->invoke($service, $config);
		$load->invoke($service, $config);
	}

	/**
	 * Each server built for a configuration is of the configured class.
	 */
	public function testCreateServerKeepsTheConfiguredClass()
	{
		$service = new TSoapService();
		PradoUnit::invoke($service, 'loadConfig', ['soap' => ['quote' => [
			'class' => TTestSoapServiceServer::class,
			'properties' => ['provider' => TTestSoapServiceProvider::class],
		]]]);
		PradoUnit::setProp($service, '_serverID', 'quote');

		$this->assertInstanceOf(TTestSoapServiceServer::class, PradoUnit::invoke($service, 'createServer'));
		$this->assertInstanceOf(TTestSoapServiceServer::class, PradoUnit::invoke($service, 'createServer'));
	}

	/**
	 * TSoapServer may be named by its short name, which is an alias once resolved.
	 */
	public function testCreateServerAcceptsTSoapServerByName()
	{
		$service = new TSoapService();
		PradoUnit::invoke($service, 'loadConfig', ['soap' => ['quote' => ['class' => 'TSoapServer']]]);
		PradoUnit::setProp($service, '_serverID', 'quote');

		$this->assertSame(TSoapServer::class, PradoUnit::invoke($service, 'createServer')::class);
		$this->assertSame(TSoapServer::class, PradoUnit::invoke($service, 'createServer')::class);
	}

	/**
	 * A PHP application reads the servers of a PHP configuration file.
	 */
	public function testInitReadsAPhpConfigurationFile()
	{
		$this->configurationType(TApplication::CONFIG_TYPE_PHP);
		$service = $this->initFromFile('soap');
		$server = PradoUnit::invoke($service, 'createServer');
		$this->assertInstanceOf(TTestSoapRecordingServer::class, $server);
		$this->assertSame('ISO-8859-1', $server->getEncoding());
	}

	/**
	 * An XML application without a service element reads its configuration file.
	 */
	public function testInitWithoutAnXmlElementReadsTheConfigurationFile()
	{
		$this->configurationType(TApplication::CONFIG_TYPE_XML);
		$service = $this->initFromFile('soap');
		$this->assertSame('filed', $service->getServerID());
	}

	/**
	 * A configuration file that holds no configuration is refused.
	 * @dataProvider unreadableConfigFileProvider
	 * @param string $type the application configuration type.
	 * @param string $file the configuration file's namespace.
	 */
	public function testInitRefusesAConfigurationFileWithoutAConfiguration(string $type, string $file)
	{
		$this->configurationType($type);
		$this->expectException(TConfigurationException::class);
		$this->initFromFile($file);
	}

	public static function unreadableConfigFileProvider(): array
	{
		return [
			'malformed xml' => [TApplication::CONFIG_TYPE_XML, 'broken'],
			'php without an array' => [TApplication::CONFIG_TYPE_PHP, 'scalar'],
		];
	}
}
