<?php

/**
 * TApplicationConfigurationTest class file.
 *
 * Full-coverage tests for {@see \Prado\TApplicationConfiguration}, the parser that
 * turns an XML or PHP application configuration into the structured tuples that
 * {@see \Prado\TApplication::applyConfiguration()} consumes. The suite drives both
 * formats through every section (application properties, paths, modules, services,
 * parameters, includes, error messages), exercises the configuration-type fallback
 * chain of {@see \Prado\TApplicationConfiguration::loadFromFile()}, and covers the
 * Composer-extension resolution surface ({@see \Prado\TApplicationConfiguration::getComposerExtensionClass()}
 * and the captured `extra.prado` error-message and class-map files).
 *
 * Composer state is injected by seeding {@see \Prado\Util\TComposerReflection}'s static
 * `$_packages` cache; it and the Prado path aliases are restored in tearDown so no
 * test leaks process state.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit;

use Prado\Prado;
use Prado\TApplication;
use Prado\TApplicationConfiguration;
use Prado\Exceptions\TConfigurationException;
use Prado\Util\IBaseBehavior;
use Prado\Util\TComposerReflection;
use Prado\Xml\TXmlDocument;
use Prado\Xml\TXmlElement;

class TApplicationConfigurationTest extends \PHPUnit\Framework\TestCase
{
	private string $tmpDir;
	private array $createdFiles = [];
	private mixed $aliasSnapshot;
	private mixed $usingSnapshot;
	private mixed $packagesSnapshot;

	protected function setUp(): void
	{
		$this->tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tac_' . uniqid('', true);
		mkdir($this->tmpDir, 0o777, true);
		$this->aliasSnapshot = PradoUnit::getStaticProp(Prado::class, '_aliases');
		$this->usingSnapshot = PradoUnit::getStaticProp(Prado::class, '_usings');
		$this->packagesSnapshot = PradoUnit::getStaticProp(TComposerReflection::class, '_packages');
	}

	protected function tearDown(): void
	{
		PradoUnit::setStaticProp(Prado::class, '_aliases', $this->aliasSnapshot);
		PradoUnit::setStaticProp(Prado::class, '_usings', $this->usingSnapshot);
		PradoUnit::setStaticProp(TComposerReflection::class, '_packages', $this->packagesSnapshot);
		foreach ($this->createdFiles as $f) {
			if (is_file($f)) {
				unlink($f);
			}
		}
		$this->removeTree($this->tmpDir);
	}

	// =======================================================================
	// Helpers
	// =======================================================================

	private function config(): TApplicationConfiguration
	{
		return new TApplicationConfiguration();
	}

	private function xml(string $string): TXmlDocument
	{
		$dom = new TXmlDocument();
		$dom->loadFromString($string);
		return $dom;
	}

	private function writeFile(string $name, string $contents): string
	{
		$path = $this->tmpDir . DIRECTORY_SEPARATOR . $name;
		file_put_contents($path, $contents);
		$this->createdFiles[] = $path;
		return $path;
	}

	private function makeDir(string $name): string
	{
		$path = $this->tmpDir . DIRECTORY_SEPARATOR . $name;
		mkdir($path, 0o777, true);
		return $path;
	}

	private function seedPackages(array $packages): void
	{
		PradoUnit::setStaticProp(TComposerReflection::class, '_packages', $packages);
	}

	private function removeTree(string $dir): void
	{
		if (!is_dir($dir)) {
			return;
		}
		foreach (scandir($dir) as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}
			$path = $dir . DIRECTORY_SEPARATOR . $entry;
			is_dir($path) ? $this->removeTree($path) : @unlink($path);
		}
		@rmdir($dir);
	}

	// =======================================================================
	// Initial state and ConfigurationType accessors
	// =======================================================================

	public function testIsEmpty_trueByDefault(): void
	{
		$this->assertTrue($this->config()->getIsEmpty());
	}

	public function testConfigurationType_defaultsToNull(): void
	{
		$this->assertNull($this->config()->getConfigurationType());
	}

	public function testConfigurationType_setAndGet(): void
	{
		$config = $this->config();
		$config->setConfigurationType(TApplication::CONFIG_TYPE_PHP);
		$this->assertSame(TApplication::CONFIG_TYPE_PHP, $config->getConfigurationType());
		$config->setConfigurationType(null);
		$this->assertNull($config->getConfigurationType());
	}

	public function testEmptyGetters_returnEmptyArrays(): void
	{
		$config = $this->config();
		$this->assertSame([], $config->getProperties());
		$this->assertSame([], $config->getAliases());
		$this->assertSame([], $config->getUsings());
		$this->assertSame([], $config->getModules());
		$this->assertSame([], $config->getServices());
		$this->assertSame([], $config->getParameters());
		$this->assertSame([], $config->getExternalConfigurations());
		$this->assertSame([], $config->getErrorMessages());
		$this->assertSame([], $config->getClassMap());
	}

	// =======================================================================
	// loadFromPhp — top-level dispatch
	// =======================================================================

	public function testLoadFromPhp_applicationProperties(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['application' => ['Mode' => 'Performance', 'DefaultModule' => 'page']], $this->tmpDir);

		$this->assertSame(['Mode' => 'Performance', 'DefaultModule' => 'page'], $config->getProperties());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadFromPhp_emptyArray_staysEmpty(): void
	{
		$config = $this->config();
		$config->loadFromPhp([], $this->tmpDir);
		$this->assertTrue($config->getIsEmpty());
	}

	public function testLoadFromPhp_nonArraySectionsIgnored(): void
	{
		$config = $this->config();
		// Sections that are not arrays must be skipped without error.
		$config->loadFromPhp([
			'paths' => 'nope',
			'modules' => 'nope',
			'services' => 'nope',
			'parameters' => 'nope',
			'includes' => 'nope',
		], $this->tmpDir);
		$this->assertTrue($config->getIsEmpty());
	}

	// =======================================================================
	// loadFromPhp — paths
	// =======================================================================

	public function testLoadPathsPhp_relativeAndAbsoluteAliases(): void
	{
		$sub = $this->makeDir('common');
		$config = $this->config();
		$config->loadFromPhp(['paths' => ['aliases' => [
			'Rel' => 'common',
			'Abs' => $sub,
		]]], $this->tmpDir);

		$aliases = $config->getAliases();
		$this->assertSame(realpath($sub), $aliases['Rel']);
		$this->assertSame(realpath($sub), $aliases['Abs']);
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadPathsPhp_usings(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['paths' => ['using' => ['App.Common.*', 'App.Pages.*']]], $this->tmpDir);
		$this->assertSame(['App.Common.*', 'App.Pages.*'], $config->getUsings());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadPathsPhp_invalidAliasPathThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromPhp(['paths' => ['aliases' => ['Bad' => 'does-not-exist']]], $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_aliaspath_invalid', $e->getErrorCode());
		}
	}

	public function testLoadPathsPhp_redefinedAliasThrows(): void
	{
		$this->makeDir('common');
		$config = $this->config();
		// First definition succeeds via XML, then the PHP definition collides.
		$config->loadFromPhp(['paths' => ['aliases' => ['Dup' => 'common']]], $this->tmpDir);
		try {
			$config->loadFromPhp(['paths' => ['aliases' => ['Dup' => 'common']]], $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_alias_redefined', $e->getErrorCode());
		}
	}

	// =======================================================================
	// loadFromXml — paths
	// =======================================================================

	public function testLoadPathsXml_aliasAndUsing(): void
	{
		$sub = $this->makeDir('common');
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><paths>'
			. '<alias id="Common" path="common"/>'
			. '<using namespace="App.Common.*"/>'
			. '</paths></application>'
		), $this->tmpDir);

		$this->assertSame(['Common' => realpath($sub)], $config->getAliases());
		$this->assertSame(['App.Common.*'], $config->getUsings());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadPathsXml_absoluteAliasPath_ignoresTheConfigPath(): void
	{
		$sub = $this->makeDir('absolute');
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><paths><alias id="Abs" path="' . $sub . '"/></paths></application>'
		), $this->tmpDir . DIRECTORY_SEPARATOR . 'elsewhere');

		$this->assertSame(['Abs' => realpath($sub)], $config->getAliases());
	}

	public function testLoadPathsXml_aliasMissingAttributesThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><paths><alias id="x"/></paths></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_alias_invalid', $e->getErrorCode());
		}
	}

	public function testLoadPathsXml_usingMissingNamespaceThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><paths><using/></paths></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_using_invalid', $e->getErrorCode());
		}
	}

	public function testLoadPathsXml_invalidPathThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><paths><alias id="x" path="ghost"/></paths></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_aliaspath_invalid', $e->getErrorCode());
		}
	}

	public function testLoadPathsXml_redefinedAliasThrows(): void
	{
		$this->makeDir('common');
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml(
				'<application><paths>'
				. '<alias id="Dup" path="common"/>'
				. '<alias id="Dup" path="common"/>'
				. '</paths></application>'
			), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_alias_redefined', $e->getErrorCode());
		}
	}

	public function testLoadPathsXml_unknownTagThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><paths><bogus/></paths></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_paths_invalid', $e->getErrorCode());
		}
	}

	// =======================================================================
	// Modules — PHP
	// =======================================================================

	public function testLoadModulesPhp_classPropertiesAndIdInjected(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['modules' => [
			'cache' => ['class' => 'TFileCache', 'properties' => ['Directory' => 'runtime'], 'extra' => 'kept'],
		]], $this->tmpDir);

		$modules = $config->getModules();
		[$type, $properties, $element] = $modules['cache'];
		$this->assertSame('TFileCache', $type);
		$this->assertSame(['Directory' => 'runtime', 'id' => 'cache'], $properties);
		// The leftover body keeps non-class, non-properties keys.
		$this->assertSame(['extra' => 'kept'], $element);
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadModulesPhp_missingClassThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromPhp(['modules' => ['noclass' => ['properties' => []]]], $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_moduletype_required', $e->getErrorCode());
		}
	}

	public function testLoadModulesPhp_composerPackageResolvesClass(): void
	{
		$this->seedPackages([
			'acme/mod' => ['name' => 'acme/mod', 'extra' => ['prado' => ['bootstrap' => 'Acme\\Module']]],
		]);
		$config = $this->config();
		$config->loadFromPhp(['modules' => ['acme/mod' => []]], $this->tmpDir);

		$modules = $config->getModules();
		$this->assertSame('Acme\\Module', $modules['acme/mod'][0]);
	}

	public function testLoadModulesPhp_composerPackageWithClassThrows(): void
	{
		$this->seedPackages([
			'acme/mod' => ['name' => 'acme/mod', 'extra' => ['prado' => ['bootstrap' => 'Acme\\Module']]],
		]);
		$config = $this->config();
		try {
			$config->loadFromPhp(['modules' => ['acme/mod' => ['class' => 'Other']]], $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_moduletype_inapplicable', $e->getErrorCode());
		}
	}

	public function testLoadModulesPhp_composerPackageWithProperties(): void
	{
		$this->seedPackages([
			'acme/mod' => ['name' => 'acme/mod', 'extra' => ['prado' => ['bootstrap' => 'Acme\\Module']]],
		]);
		$config = $this->config();
		$config->loadFromPhp(['modules' => ['acme/mod' => ['properties' => ['Level' => '3']]]], $this->tmpDir);

		$this->assertSame(['acme/mod' => ['Acme\\Module', ['Level' => '3', 'id' => 'acme/mod'], [], []]], $config->getModules());
	}

	public function testLoadModulesPhp_slashIdThatIsNotAPackage_usesTheGivenClass(): void
	{
		$this->seedPackages([]);
		$config = $this->config();
		$config->loadFromPhp(['modules' => ['group/cache' => ['class' => 'TFileCache']]], $this->tmpDir);

		$this->assertSame(['group/cache' => ['TFileCache', ['id' => 'group/cache'], [], []]], $config->getModules());
	}

	public function testLoadModulesPhp_slashIdThatIsNotAPackage_keepsProperties(): void
	{
		$this->seedPackages([]);
		$config = $this->config();
		$config->loadFromPhp(['modules' => [
			'group/cache' => ['class' => 'TFileCache', 'properties' => ['Directory' => 'runtime']],
		]], $this->tmpDir);

		$this->assertSame(
			['group/cache' => ['TFileCache', ['Directory' => 'runtime', 'id' => 'group/cache'], [], []]],
			$config->getModules()
		);
	}

	public function testLoadModulesPhp_slashIdThatIsNotAPackage_withoutClassThrows(): void
	{
		$this->seedPackages([]);
		$config = $this->config();
		try {
			$config->loadFromPhp(['modules' => ['group/cache' => ['properties' => []]]], $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_moduletype_required', $e->getErrorCode());
			$this->assertStringContainsString('group/cache', $e->getMessage());
		}
		$this->assertSame([], $config->getModules());
	}

	/**
	 * @dataProvider emptyPhpSectionProvider
	 */
	public function testLoadFromPhp_emptySection_staysEmpty(string $section, string $getter): void
	{
		$config = $this->config();
		$config->loadFromPhp([$section => []], $this->tmpDir);

		$this->assertSame([], $config->$getter());
		$this->assertTrue($config->getIsEmpty());
	}

	public static function emptyPhpSectionProvider(): array
	{
		return [
			'modules' => ['modules', 'getModules'],
			'services' => ['services', 'getServices'],
			'parameters' => ['parameters', 'getParameters'],
			'includes' => ['includes', 'getExternalConfigurations'],
		];
	}

	/**
	 * @dataProvider emptyXmlSectionProvider
	 */
	public function testLoadFromXml_emptySection_staysEmpty(string $tag, string $getter): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml("<application><{$tag}/></application>"), $this->tmpDir);

		$this->assertSame([], $config->$getter());
		$this->assertTrue($config->getIsEmpty());
	}

	public static function emptyXmlSectionProvider(): array
	{
		return [
			'services' => ['services', 'getServices'],
			'parameters' => ['parameters', 'getParameters'],
		];
	}

	// =======================================================================
	// Modules — XML
	// =======================================================================

	public function testLoadModulesXml_keyedById(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><modules><module id="cache" class="TFileCache" Directory="runtime"/></modules></application>'
		), $this->tmpDir);

		$modules = $config->getModules();
		$this->assertArrayHasKey('cache', $modules);
		[$type, $properties] = $modules['cache'];
		$this->assertSame('TFileCache', $type);
		$this->assertSame('runtime', $properties['Directory']);
		$this->assertSame('cache', $properties['id']);
	}

	public function testLoadModulesXml_anonymousModuleGetsNumericKey(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><modules><module class="TFileCache"/></modules></application>'
		), $this->tmpDir);

		$modules = $config->getModules();
		$this->assertArrayHasKey(0, $modules);
		$this->assertSame('TFileCache', $modules[0][0]);
	}

	public function testLoadModulesXml_missingClassThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><modules><module id="x"/></modules></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_moduletype_required', $e->getErrorCode());
		}
	}

	public function testLoadModulesXml_composerPackageResolvesClass(): void
	{
		$this->seedPackages([
			'acme/mod' => ['name' => 'acme/mod', 'extra' => ['prado' => ['bootstrap' => 'Acme\\Module']]],
		]);
		$config = $this->config();
		$config->loadFromXml($this->xml('<application><modules><module id="acme/mod"/></modules></application>'), $this->tmpDir);

		$modules = $config->getModules();
		$this->assertSame('Acme\\Module', $modules['acme/mod'][0]);
	}

	public function testLoadModulesXml_composerPackageWithClassThrows(): void
	{
		$this->seedPackages([
			'acme/mod' => ['name' => 'acme/mod', 'extra' => ['prado' => ['bootstrap' => 'Acme\\Module']]],
		]);
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><modules><module id="acme/mod" class="Other"/></modules></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_moduletype_inapplicable', $e->getErrorCode());
		}
	}

	public function testLoadModulesXml_unknownTagThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><modules><bogus/></modules></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_modules_invalid', $e->getErrorCode());
		}
	}

	// =======================================================================
	// Services — PHP
	// =======================================================================

	public function testLoadServicesPhp_storedAsThreeTuple(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['services' => [
			'page' => ['class' => 'TPageService', 'properties' => ['DefaultPage' => 'Home'], 'modules' => ['x']],
		]], $this->tmpDir);

		$services = $config->getServices();
		[$type, $properties, $element] = $services['page'];
		$this->assertSame('TPageService', $type);
		$this->assertSame(['DefaultPage' => 'Home', 'id' => 'page'], $properties);
		// The remaining body is held verbatim for lazy startup.
		$this->assertSame(['class' => 'TPageService', 'modules' => ['x']], $element);
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadServicesPhp_missingClassThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromPhp(['services' => ['page' => ['properties' => []]]], $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_servicetype_required', $e->getErrorCode());
		}
	}

	public function testLoadServicesPhp_missingClass_namesTheService(): void
	{
		$config = $this->config();
		try {
			$config->loadFromPhp(['services' => ['feed' => ['properties' => []]]], $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_servicetype_required', $e->getErrorCode());
			$this->assertStringContainsString('<service id="feed">', $e->getMessage());
		}
	}

	// =======================================================================
	// Services — XML
	// =======================================================================

	public function testLoadServicesXml_keyedById(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><services><service id="page" class="TPageService" DefaultPage="Home"/></services></application>'
		), $this->tmpDir);

		$services = $config->getServices();
		[$type, $properties] = $services['page'];
		$this->assertSame('TPageService', $type);
		$this->assertSame('Home', $properties['DefaultPage']);
		$this->assertSame('page', $properties['id']);
	}

	public function testLoadServicesXml_missingIdThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><services><service class="TPageService"/></services></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_serviceid_required', $e->getErrorCode());
		}
	}

	public function testLoadServicesXml_missingClassThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><services><service id="page"/></services></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_servicetype_required', $e->getErrorCode());
		}
	}

	public function testLoadServicesXml_unknownTagThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><services><bogus/></services></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_services_invalid', $e->getErrorCode());
		}
	}

	// =======================================================================
	// Parameters — PHP
	// =======================================================================

	public function testLoadParametersPhp_scalar(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['parameters' => ['SiteName' => 'My Site']], $this->tmpDir);
		$this->assertSame(['SiteName' => 'My Site'], $config->getParameters());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadParametersPhp_componentTyped(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['parameters' => [
			'Mailer' => ['class' => 'TMailer', 'properties' => ['Host' => 'smtp']],
		]], $this->tmpDir);

		$params = $config->getParameters();
		[$type, $properties, $element] = $params['Mailer'];
		$this->assertSame('TMailer', $type);
		$this->assertSame(['Host' => 'smtp', 'id' => 'Mailer'], $properties);
		$this->assertSame(['properties' => ['Host' => 'smtp']], $element);
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadParametersPhp_arrayWithoutClassIgnored(): void
	{
		$config = $this->config();
		// An array parameter without a class key is not a component definition; skipped.
		$config->loadFromPhp(['parameters' => ['Bad' => ['no' => 'class']]], $this->tmpDir);
		$this->assertSame([], $config->getParameters());
		$this->assertTrue($config->getIsEmpty());
	}

	// =======================================================================
	// Parameters — XML
	// =======================================================================

	public function testLoadParametersXml_value(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><parameters><parameter id="SiteName" value="My Site"/></parameters></application>'
		), $this->tmpDir);
		$this->assertSame(['SiteName' => 'My Site'], $config->getParameters());
	}

	public function testLoadParametersXml_componentTyped(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><parameters><parameter id="Mailer" class="TMailer" Host="smtp"/></parameters></application>'
		), $this->tmpDir);

		$params = $config->getParameters();
		[$type, $properties] = $params['Mailer'];
		$this->assertSame('TMailer', $type);
		$this->assertSame('smtp', $properties['Host']);
	}

	public function testLoadParametersXml_noValueNoClassStoresElement(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><parameters><parameter id="Raw">body</parameter></parameters></application>'
		), $this->tmpDir);

		$params = $config->getParameters();
		$this->assertInstanceOf(\Prado\Xml\TXmlElement::class, $params['Raw']);
	}

	public function testLoadParametersXml_missingIdThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><parameters><parameter value="x"/></parameters></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_parameterid_required', $e->getErrorCode());
		}
	}

	public function testLoadParametersXml_unknownTagThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><parameters><bogus/></parameters></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_parameters_invalid', $e->getErrorCode());
		}
	}

	// =======================================================================
	// Parameters — final flag
	// =======================================================================

	public function testFinalParameters_emptyByDefault(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><parameters><parameter id="SiteName" value="My Site"/></parameters></application>'
		), $this->tmpDir);
		$this->assertSame([], $config->getFinalParameters());
	}

	public function testLoadParametersXml_finalValue(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><parameters>'
			. '<parameter id="Locked" value="1" final="true"/>'
			. '<parameter id="Open" value="2" final="false"/>'
			. '<parameter id="Plain" value="3"/>'
			. '</parameters></application>'
		), $this->tmpDir);
		$this->assertSame(['Locked' => '1', 'Open' => '2', 'Plain' => '3'], $config->getParameters());
		$this->assertSame(['Locked' => true], $config->getFinalParameters());
	}

	public function testLoadParametersXml_finalComponentDropsFinalProperty(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><parameters><parameter id="Mailer" class="TMailer" Host="smtp" final="true"/></parameters></application>'
		), $this->tmpDir);
		[$type, $properties] = $config->getParameters()['Mailer'];
		$this->assertSame('TMailer', $type);
		$this->assertSame(['Host' => 'smtp'], $properties);
		$this->assertSame(['Mailer' => true], $config->getFinalParameters());
	}

	public function testLoadParametersXml_finalElement(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><parameters><parameter id="Raw" final="true">body</parameter></parameters></application>'
		), $this->tmpDir);
		$raw = $config->getParameters()['Raw'];
		$this->assertInstanceOf(\Prado\Xml\TXmlElement::class, $raw);
		$this->assertNull($raw->getAttribute('final'));
		$this->assertSame(['Raw' => true], $config->getFinalParameters());
	}

	public function testLoadParametersXml_laterDefinitionReplacesFinalFlag(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application><parameters>'
			. '<parameter id="A" value="1" final="true"/>'
			. '<parameter id="A" value="2"/>'
			. '<parameter id="B" value="1"/>'
			. '<parameter id="B" value="2" final="true"/>'
			. '</parameters></application>'
		), $this->tmpDir);
		$this->assertSame(['A' => '2', 'B' => '2'], $config->getParameters());
		$this->assertSame(['B' => true], $config->getFinalParameters());
	}

	public function testLoadParametersPhp_finalValue(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['parameters' => [
			'Locked' => ['value' => '1', 'final' => true],
			'Open' => ['value' => '2', 'final' => false],
			'NullValue' => ['value' => null],
		]], $this->tmpDir);
		$this->assertSame(['Locked' => '1', 'Open' => '2', 'NullValue' => null], $config->getParameters());
		$this->assertSame(['Locked' => true], $config->getFinalParameters());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadParametersPhp_finalComponent(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['parameters' => [
			'Mailer' => ['class' => 'TMailer', 'properties' => ['Host' => 'smtp'], 'final' => 'true'],
		]], $this->tmpDir);
		[$type, $properties, $element] = $config->getParameters()['Mailer'];
		$this->assertSame('TMailer', $type);
		$this->assertSame(['Host' => 'smtp', 'id' => 'Mailer'], $properties);
		$this->assertSame(['properties' => ['Host' => 'smtp']], $element);
		$this->assertSame(['Mailer' => true], $config->getFinalParameters());
	}

	public function testLoadParametersPhp_finalWithoutValueOrClassIgnored(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['parameters' => ['Bad' => ['final' => true]]], $this->tmpDir);
		$this->assertSame([], $config->getParameters());
		$this->assertSame([], $config->getFinalParameters());
		$this->assertTrue($config->getIsEmpty());
	}

	// =======================================================================
	// Includes — PHP
	// =======================================================================

	public function testLoadExternalPhp_defaultWhenIsTrue(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['includes' => [['file' => 'extra.xml']]], $this->tmpDir);
		$this->assertSame(['extra.xml' => true], $config->getExternalConfigurations());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadExternalPhp_whenExpressionKept(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['includes' => [['file' => 'extra.xml', 'when' => '$this->getMode()=="Debug"']]], $this->tmpDir);
		$this->assertSame(['extra.xml' => '$this->getMode()=="Debug"'], $config->getExternalConfigurations());
	}

	public function testLoadExternalPhp_duplicateFileMerged(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['includes' => [
			['file' => 'extra.xml', 'when' => 'a'],
			['file' => 'extra.xml', 'when' => 'b'],
		]], $this->tmpDir);
		$this->assertSame(['extra.xml' => '(a) || (b)'], $config->getExternalConfigurations());
	}

	public function testLoadExternalPhp_secondLoadMergesWithTheEarlierCondition(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['includes' => [['file' => 'extra.xml', 'when' => 'a']]], $this->tmpDir);
		$config->loadFromPhp(['includes' => [['file' => 'extra.xml', 'when' => 'b']]], $this->tmpDir);

		$this->assertSame(['extra.xml' => '(a) || (b)'], $config->getExternalConfigurations());
	}

	public function testLoadExternalPhp_missingFileThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromPhp(['includes' => [['when' => 'a']]], $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_includefile_required', $e->getErrorCode());
		}
	}

	// =======================================================================
	// Includes — XML
	// =======================================================================

	public function testLoadExternalXml_defaultWhenIsTrue(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml('<application><include file="extra.xml"/></application>'), $this->tmpDir);
		$this->assertSame(['extra.xml' => true], $config->getExternalConfigurations());
	}

	public function testLoadExternalXml_whenExpressionKept(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml('<application><include file="extra.xml" when="cond"/></application>'), $this->tmpDir);
		$this->assertSame(['extra.xml' => 'cond'], $config->getExternalConfigurations());
	}

	public function testLoadExternalXml_duplicateFileMerged(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application>'
			. '<include file="extra.xml" when="a"/>'
			. '<include file="extra.xml" when="b"/>'
			. '</application>'
		), $this->tmpDir);
		$this->assertSame(['extra.xml' => '(a) || (b)'], $config->getExternalConfigurations());
	}

	public function testLoadExternalXml_duplicateFileWithoutWhen_mergesTheDefaultCondition(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application>'
			. '<include file="extra.xml" when="a"/>'
			. '<include file="extra.xml"/>'
			. '</application>'
		), $this->tmpDir);

		// The default condition `true` is concatenated as the string "1".
		$this->assertSame(['extra.xml' => '(a) || (1)'], $config->getExternalConfigurations());
	}

	public function testLoadExternalXml_noAttributesThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><include/></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_includefile_required', $e->getErrorCode());
		}
		$this->assertSame([], $config->getExternalConfigurations());
		$this->assertTrue($config->getIsEmpty());
	}

	public function testLoadExternalXml_missingFileThrows(): void
	{
		$config = $this->config();
		try {
			$config->loadFromXml($this->xml('<application><include when="a"/></application>'), $this->tmpDir);
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('appconfig_includefile_required', $e->getErrorCode());
		}
	}

	// =======================================================================
	// loadFromXml — root attributes and unknown tags
	// =======================================================================

	public function testLoadFromXml_rootAttributesBecomeProperties(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml('<application Mode="Performance" id="app"/>'), $this->tmpDir);
		$this->assertSame(['Mode' => 'Performance', 'id' => 'app'], $config->getProperties());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testLoadFromXml_unknownTopLevelTagIgnored(): void
	{
		$config = $this->config();
		// Unknown elements hit the default branch and are silently ignored.
		$config->loadFromXml($this->xml('<application><bogus/></application>'), $this->tmpDir);
		$this->assertTrue($config->getIsEmpty());
	}

	// =======================================================================
	// Error messages
	// =======================================================================

	public function testErrorMessages_xmlTagRelativePath(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml('<application><errorMessage file="messages-app.txt"/></application>'), $this->tmpDir);
		$this->assertSame([$this->tmpDir . DIRECTORY_SEPARATOR . 'messages-app.txt'], $config->getErrorMessages());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testErrorMessages_xmlTagEmptyFileIgnored(): void
	{
		$config = $this->config();
		$config->loadFromXml($this->xml('<application><errorMessage file=""/></application>'), $this->tmpDir);
		$this->assertSame([], $config->getErrorMessages());
	}

	public function testErrorMessages_phpKeyStringAndArray(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['errormessages' => 'one.txt'], $this->tmpDir);
		$this->assertSame([$this->tmpDir . DIRECTORY_SEPARATOR . 'one.txt'], $config->getErrorMessages());

		$config2 = $this->config();
		$config2->loadFromPhp(['errormessages' => ['a.txt', 'b.txt']], $this->tmpDir);
		$this->assertSame([
			$this->tmpDir . DIRECTORY_SEPARATOR . 'a.txt',
			$this->tmpDir . DIRECTORY_SEPARATOR . 'b.txt',
		], $config2->getErrorMessages());
	}

	public function testErrorMessages_absolutePathKept(): void
	{
		$abs = $this->writeFile('abs.txt', 'x');
		$config = $this->config();
		$config->loadFromPhp(['errormessages' => [$abs]], $this->tmpDir);
		$this->assertSame([$abs], $config->getErrorMessages());
	}

	public function testErrorMessages_deduplicated(): void
	{
		$config = $this->config();
		$config->loadFromPhp(['errormessages' => ['same.txt', 'same.txt']], $this->tmpDir);
		$this->assertSame([$this->tmpDir . DIRECTORY_SEPARATOR . 'same.txt'], $config->getErrorMessages());
	}

	public function testErrorMessages_namespaceResolvedToExistingFile(): void
	{
		// A namespace that resolves (no extension) to a real file is used verbatim.
		$this->writeFile('msg', 'x');
		// setPathOfAlias canonicalizes the directory, so the resolved namespace
		// path is the realpath'd directory plus the file segment.
		Prado::setPathOfAlias('TacTmp', $this->tmpDir);
		$config = $this->config();
		$config->loadFromPhp(['errormessages' => ['TacTmp.msg']], $this->tmpDir);
		$this->assertSame([realpath($this->tmpDir) . DIRECTORY_SEPARATOR . 'msg'], $config->getErrorMessages());
	}

	public function testErrorMessages_namespaceResolvedToExistingFile_deduplicated(): void
	{
		$this->writeFile('msg', 'x');
		Prado::setPathOfAlias('TacTmp', $this->tmpDir);
		$config = $this->config();
		$config->loadFromPhp(['errormessages' => ['TacTmp.msg', 'TacTmp.msg']], $this->tmpDir);

		$this->assertSame([realpath($this->tmpDir) . DIRECTORY_SEPARATOR . 'msg'], $config->getErrorMessages());
	}

	public function testErrorMessages_namespaceWithoutAFile_isARelativePath(): void
	{
		// The alias resolves, but no such file exists, so the name is a path under the config directory.
		Prado::setPathOfAlias('TacTmp', $this->tmpDir);
		$config = $this->config();
		$config->loadFromPhp(['errormessages' => ['TacTmp.absent', 'TacTmp.absent']], $this->tmpDir);

		$this->assertSame([$this->tmpDir . DIRECTORY_SEPARATOR . 'TacTmp.absent'], $config->getErrorMessages());
	}

	public function testErrorMessages_absolutePath_deduplicated(): void
	{
		$abs = $this->writeFile('abs.txt', 'x');
		$config = $this->config();
		$config->loadFromPhp(['errormessages' => [$abs, $abs]], $this->tmpDir);

		$this->assertSame([$abs], $config->getErrorMessages());
	}

	public function testErrorMessages_absolutePathUnderAnAliasNamedAsItsPrefix_isKept(): void
	{
		// The alias '/tac-root' lets the namespace lookup resolve '/tac-root.txt' to a
		// path that is not a file; the absolute path is then used as given.
		Prado::setPathOfAlias('/tac-root', $this->tmpDir);
		$config = $this->config();
		$config->loadFromPhp(['errormessages' => ['/tac-root.txt', '/tac-root.txt']], $this->tmpDir);

		$this->assertSame(['/tac-root.txt'], $config->getErrorMessages());
	}

	// =======================================================================
	// Composer extension class resolution
	// =======================================================================

	public function testGetComposerExtensionClass_pradoExtra(): void
	{
		$this->seedPackages([
			'acme/pkg' => ['name' => 'acme/pkg', 'extra' => ['prado' => ['bootstrap' => 'Acme\\Boot']]],
		]);
		$this->assertSame('Acme\\Boot', $this->config()->getComposerExtensionClass('acme/pkg'));
	}

	public function testGetComposerExtensionClass_legacyFallback(): void
	{
		$this->seedPackages([
			'acme/legacy' => ['name' => 'acme/legacy', 'extra' => ['bootstrap' => 'Acme\\Legacy']],
		]);
		$this->assertSame('Acme\\Legacy', $this->config()->getComposerExtensionClass('acme/legacy'));
	}

	public function testGetComposerExtensionClass_noneReturnsNull(): void
	{
		$this->seedPackages([
			'acme/none' => ['name' => 'acme/none'],
		]);
		$this->assertNull($this->config()->getComposerExtensionClass('acme/none'));
	}

	public function testGetComposerExtensionClass_unknownPackageReturnsNull(): void
	{
		$this->seedPackages([]);
		$this->assertNull($this->config()->getComposerExtensionClass('ghost/missing'));
	}

	public function testGetComposerExtensionClassLegacy_directInvoke(): void
	{
		$this->seedPackages([
			'acme/legacy' => ['name' => 'acme/legacy', 'extra' => ['bootstrap' => 'Acme\\Legacy']],
		]);
		$this->assertSame(
			'Acme\\Legacy',
			PradoUnit::invoke($this->config(), 'getComposerExtensionClassLegacy', 'acme/legacy')
		);
	}

	// =======================================================================
	// captureComposerExtensions — system-wide extension error-messages and class-map
	// =======================================================================

	public function testCaptureComposerExtensions_collectsErrorMessagesAndInlineClassMap(): void
	{
		// getPackagePath() resolves through Composer's InstalledVersions runtime, so
		// the extension must be a real installed package; its extra.prado metadata is
		// seeded into the in-memory cache that getInstalledPackages()/getPradoExtra() read.
		$pkg = 'phpunit/phpunit';
		$base = TComposerReflection::getPackagePath($pkg);
		$this->seedPackages([
			$pkg => [
				'name' => $pkg,
				'extra' => ['prado' => [
					'error-messages' => 'messages.txt',
					'class-map' => ['TAcmeWidget' => 'Acme\\Widget\\TAcmeWidget'],
				]],
			],
		]);
		$config = $this->config();
		// No modules declared — the extension's data loads system-wide regardless.
		$config->captureComposerExtensions();

		$this->assertSame([$base . DIRECTORY_SEPARATOR . 'messages.txt'], $config->getErrorMessages());
		$this->assertSame(['TAcmeWidget' => 'Acme\\Widget\\TAcmeWidget'], $config->getClassMap());
		// Capturing extension data makes the configuration non-empty so it is applied.
		$this->assertFalse($config->getIsEmpty());
	}

	public function testCaptureComposerExtensions_loadsExtensionNotInConfigModules(): void
	{
		// The extension's module is never referenced in the configuration, yet its
		// error-messages still load — module inclusion is a separate opt-in.
		$pkg = 'phpunit/phpunit';
		$base = TComposerReflection::getPackagePath($pkg);
		$this->seedPackages([
			$pkg => ['name' => $pkg, 'extra' => ['prado' => ['error-messages' => 'm.txt']]],
		]);
		$config = $this->config();
		$config->captureComposerExtensions();
		$this->assertSame([$base . DIRECTORY_SEPARATOR . 'm.txt'], $config->getErrorMessages());
	}

	public function testCaptureComposerExtensions_noInstalledPackages_capturesNothing(): void
	{
		$this->seedPackages([]);
		$config = $this->config();
		$config->captureComposerExtensions();

		$this->assertSame([], $config->getErrorMessages());
		$this->assertSame([], $config->getClassMap());
		$this->assertTrue($config->getIsEmpty());
	}

	public function testCaptureComposerExtensions_skipsPackagesWithoutPradoExtra(): void
	{
		// A package with no extra.prado section contributes nothing.
		$this->seedPackages([
			'acme/plain' => ['name' => 'acme/plain', 'extra' => ['other' => 'x']],
			'acme/none' => ['name' => 'acme/none'],
		]);
		$config = $this->config();
		$config->captureComposerExtensions();
		$this->assertSame([], $config->getErrorMessages());
		$this->assertSame([], $config->getClassMap());
		$this->assertTrue($config->getIsEmpty());
	}

	public function testCaptureComposerExtensions_notInstalledExtensionIsNoOp(): void
	{
		// Declares extra.prado but is not installed, so getPackagePath() returns null.
		$this->seedPackages([
			'acme/nopath' => ['name' => 'acme/nopath', 'extra' => ['prado' => [
				'error-messages' => 'messages.txt',
			]]],
		]);
		$config = $this->config();
		$config->captureComposerExtensions();
		$this->assertSame([], $config->getErrorMessages());
		$this->assertSame([], $config->getClassMap());
	}

	public function testCaptureComposerExtensions_intKeyMissingJsonFileIsNoOp(): void
	{
		// An integer key is a JSON class-map file; a missing file contributes nothing.
		$pkg = 'phpunit/phpunit';
		$this->seedPackages([
			$pkg => ['name' => $pkg, 'extra' => ['prado' => ['class-map' => 'no-such-classes.json']]],
		]);
		$config = $this->config();
		$config->captureComposerExtensions();
		$this->assertSame([], $config->getClassMap());
	}

	/** A config whose getFileContents() seam serves canned JSON keyed by absolute path. */
	private function seamConfig(array $cannedFiles): TApplicationConfiguration
	{
		$config = new class () extends TApplicationConfiguration {
			public array $cannedFiles = [];
			protected function getFileContents(string $path): string|false
			{
				return $this->cannedFiles[$path] ?? false;
			}
		};
		$config->cannedFiles = $cannedFiles;
		return $config;
	}

	public function testCaptureComposerExtensions_intKeyJsonFileMergesViaSeam(): void
	{
		// The JSON file lives in the (real) package directory a test cannot write to;
		// the getFileContents() seam supplies its content instead.
		$pkg = 'phpunit/phpunit';
		$base = TComposerReflection::getPackagePath($pkg);
		$this->seedPackages([
			$pkg => ['name' => $pkg, 'extra' => ['prado' => ['class-map' => [
				'config/classes.json',         // numeric (list) key → JSON class-map file
				'TInline' => 'Acme\\TInline',  // class-name key → inline class name => FQN
			]]]],
		]);
		$config = $this->seamConfig([
			$base . DIRECTORY_SEPARATOR . 'config/classes.json' => json_encode(['TFromFile' => 'Acme\\TFromFile']),
		]);

		$config->captureComposerExtensions();

		// The file (numeric key) is processed before the inline (class-name) entry.
		$this->assertSame(
			['TFromFile' => 'Acme\\TFromFile', 'TInline' => 'Acme\\TInline'],
			$config->getClassMap()
		);
	}

	public function testCaptureComposerExtensions_numericStringKeyIsTreatedAsFile(): void
	{
		// A numeric-string key PHP does not fold to int ("08") still marks a file, not an
		// inline class name — is_numeric() gates the file branch where is_int() would not.
		$pkg = 'phpunit/phpunit';
		$base = TComposerReflection::getPackagePath($pkg);
		$this->seedPackages([
			$pkg => ['name' => $pkg, 'extra' => ['prado' => ['class-map' => ['08' => 'config/classes.json']]]],
		]);
		$config = $this->seamConfig([
			$base . DIRECTORY_SEPARATOR . 'config/classes.json' => json_encode(['TFromFile' => 'Acme\\TFromFile']),
		]);

		$config->captureComposerExtensions();

		$this->assertSame(['TFromFile' => 'Acme\\TFromFile'], $config->getClassMap());
	}

	public function testGetFileContents_readsRealFileAndFalseForMissing(): void
	{
		$file = $this->writeFile('seam.txt', 'hello');
		$config = $this->config();
		$this->assertSame('hello', PradoUnit::invoke($config, 'getFileContents', $file));
		$this->assertFalse(PradoUnit::invoke($config, 'getFileContents', $this->tmpDir . DIRECTORY_SEPARATOR . 'gone.txt'));
	}

	public function testMergeClassMap_keepsFirstAndFiltersNonStrings(): void
	{
		$config = $this->config();
		PradoUnit::invoke($config, 'mergeClassMap', ['TA' => 'Acme\\TA', 'TB' => 'Acme\\TB']);
		// First declaration of TA wins; non-string key/value and empty key are dropped.
		PradoUnit::invoke($config, 'mergeClassMap', ['TA' => 'Other\\TA', 5 => 'Ignored', 'TC' => 123, '' => 'x']);
		$this->assertSame(['TA' => 'Acme\\TA', 'TB' => 'Acme\\TB'], $config->getClassMap());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testReadClassMapFile_decodesJsonObject(): void
	{
		$file = $this->writeFile('cm.json', json_encode(['TX' => 'Acme\\TX', 'TY' => 'Acme\\TY']));
		$config = $this->config();
		$this->assertSame(
			['TX' => 'Acme\\TX', 'TY' => 'Acme\\TY'],
			PradoUnit::invoke($config, 'readClassMapFile', $file)
		);
	}

	public function testReadClassMapFile_missingFileReturnsEmpty(): void
	{
		$config = $this->config();
		$this->assertSame([], PradoUnit::invoke($config, 'readClassMapFile', $this->tmpDir . DIRECTORY_SEPARATOR . 'nope.json'));
	}

	public function testReadClassMapFile_nonObjectJsonReturnsEmpty(): void
	{
		$file = $this->writeFile('bad.json', '"just a string"');
		$config = $this->config();
		$this->assertSame([], PradoUnit::invoke($config, 'readClassMapFile', $file));
	}

	public function testLoadModules_composerModuleDoesNotCaptureExtrasByItself(): void
	{
		// Declaring an extension's module resolves its bootstrap class but does not,
		// on its own, capture error-messages/class-map — that is captureComposerExtensions()'s job.
		$pkg = 'phpunit/phpunit';
		$this->seedPackages([
			$pkg => ['name' => $pkg, 'extra' => ['prado' => [
				'bootstrap' => 'Acme\\Boot',
				'error-messages' => 'messages.txt',
				'class-map' => ['TWidget' => 'Acme\\TWidget'],
			]]],
		]);
		$config = $this->config();
		$config->loadFromPhp(['modules' => [$pkg => []]], $this->tmpDir);

		$this->assertSame('Acme\\Boot', $config->getModules()[$pkg][0]);
		$this->assertSame([], $config->getErrorMessages());
		$this->assertSame([], $config->getClassMap());
	}

	// =======================================================================
	// loadFromFile — configuration-type fallback and shape dispatch
	// =======================================================================

	public function testLoadFromFile_explicitPhpType(): void
	{
		$file = $this->writeFile('conf.cfg', "<?php return ['application' => ['Mode' => 'Performance']];");
		$config = $this->config();
		$config->loadFromFile($file, TApplication::CONFIG_TYPE_PHP);
		$this->assertSame(['Mode' => 'Performance'], $config->getProperties());
	}

	public function testLoadFromFile_explicitXmlType(): void
	{
		$file = $this->writeFile('conf.cfg', '<application Mode="Debug"/>');
		$config = $this->config();
		$config->loadFromFile($file, TApplication::CONFIG_TYPE_XML);
		$this->assertSame(['Mode' => 'Debug'], $config->getProperties());
	}

	public function testLoadFromFile_instanceTypeOverridesExtension(): void
	{
		// .xml extension but instance type PHP forces the PHP include path.
		$file = $this->writeFile('looks.xml', "<?php return ['application' => ['Mode' => 'X']];");
		$config = $this->config();
		$config->setConfigurationType(TApplication::CONFIG_TYPE_PHP);
		$config->loadFromFile($file);
		$this->assertSame(['Mode' => 'X'], $config->getProperties());
	}

	public function testLoadFromFile_appTypeUsedWhenInstanceNull(): void
	{
		// No explicit/instance type → falls back to the application's type. Set it
		// explicitly (and restore) so the test does not depend on ambient state.
		$app = Prado::getApplication();
		$saved = $app->getConfigurationType();
		$app->setConfigurationType(TApplication::CONFIG_TYPE_XML);
		try {
			$file = $this->writeFile('conf.cfg', '<application Mode="FromApp"/>');
			$config = $this->config();
			$config->loadFromFile($file);
			$this->assertSame(['Mode' => 'FromApp'], $config->getProperties());
		} finally {
			$app->setConfigurationType($saved);
		}
	}

	public function testLoadFromFile_extensionAutoDetectWhenAppTypeNull(): void
	{
		$app = Prado::getApplication();
		$saved = $app->getConfigurationType();
		$app->setConfigurationType(null);
		try {
			$file = $this->writeFile('auto.php', "<?php return ['application' => ['Mode' => 'Auto']];");
			$config = $this->config();
			$config->loadFromFile($file);
			$this->assertSame(['Mode' => 'Auto'], $config->getProperties());
		} finally {
			$app->setConfigurationType($saved);
		}
	}

	public function testLoadFromFile_phpReturningNonArrayIsNoOp(): void
	{
		$file = $this->writeFile('noret.php', '<?php $x = 1;');
		$config = $this->config();
		$config->loadFromFile($file, TApplication::CONFIG_TYPE_PHP);
		$this->assertTrue($config->getIsEmpty());
	}

	// =======================================================================
	// Full document — both formats parse equivalent sections
	// =======================================================================

	public function testFullDocument_xml(): void
	{
		$this->makeDir('common');
		$config = $this->config();
		$config->loadFromXml($this->xml(
			'<application Mode="Performance">'
			. '<paths><alias id="Common" path="common"/><using namespace="App.*"/></paths>'
			. '<parameters><parameter id="SiteName" value="My Site"/></parameters>'
			. '<modules><module id="cache" class="TFileCache"/></modules>'
			. '<services><service id="page" class="TPageService"/></services>'
			. '<include file="extra.xml"/>'
			. '</application>'
		), $this->tmpDir);

		$this->assertSame('Performance', $config->getProperties()['Mode']);
		$this->assertArrayHasKey('Common', $config->getAliases());
		$this->assertSame(['App.*'], $config->getUsings());
		$this->assertSame(['SiteName' => 'My Site'], $config->getParameters());
		$this->assertArrayHasKey('cache', $config->getModules());
		$this->assertArrayHasKey('page', $config->getServices());
		$this->assertSame(['extra.xml' => true], $config->getExternalConfigurations());
		$this->assertFalse($config->getIsEmpty());
	}

	public function testFullDocument_php(): void
	{
		$this->makeDir('common');
		$config = $this->config();
		$config->loadFromPhp([
			'application' => ['Mode' => 'Performance'],
			'paths' => ['aliases' => ['Common' => 'common'], 'using' => ['App.*']],
			'parameters' => ['SiteName' => 'My Site'],
			'modules' => ['cache' => ['class' => 'TFileCache']],
			'services' => ['page' => ['class' => 'TPageService']],
			'includes' => [['file' => 'extra.xml']],
		], $this->tmpDir);

		$this->assertSame('Performance', $config->getProperties()['Mode']);
		$this->assertArrayHasKey('Common', $config->getAliases());
		$this->assertSame(['App.*'], $config->getUsings());
		$this->assertSame(['SiteName' => 'My Site'], $config->getParameters());
		$this->assertArrayHasKey('cache', $config->getModules());
		$this->assertArrayHasKey('page', $config->getServices());
		$this->assertSame(['extra.xml' => true], $config->getExternalConfigurations());
		$this->assertFalse($config->getIsEmpty());
	}

	// =======================================================================
	// Behaviors: Attach normalization, <behavior> / <behaviors> parsing, 4-tuples
	// =======================================================================

	public static function attachNormalizationProvider(): array
	{
		return [
			'null literal' => [null, null],
			'"Debug" string' => ['Debug', null],
			'"debug" lowercase' => ['debug', null],
			'"DEBUG" uppercase' => ['DEBUG', null],
			'true bool' => [true, true],
			'false bool' => [false, false],
			'"true" string' => ['true', true],
			'"false" string' => ['false', false],
			'"1" string' => ['1', true],
			'"0" string' => ['0', false],
			'arbitrary non-true' => ['no', false],
		];
	}

	/** @dataProvider attachNormalizationProvider */
	public function testNormalizeAttach($raw, $expected): void
	{
		$this->assertSame($expected, TApplicationConfiguration::normalizeAttach($raw));
	}

	public static function combineAttachProvider(): array
	{
		// [outer, inner, expected] — expected is min on false(0) < null(1) < true(2).
		return [
			'true caps nothing (keeps inner true)' => [true, true, true],
			'true keeps inner Debug' => [true, null, null],
			'true keeps inner false' => [true, false, false],
			'Debug demotes inner true' => [null, true, null],
			'Debug keeps inner Debug' => [null, null, null],
			'Debug keeps inner false' => [null, false, false],
			'false forces inner true to false' => [false, true, false],
			'false forces inner Debug to false' => [false, null, false],
			'false keeps inner false' => [false, false, false],
		];
	}

	/** @dataProvider combineAttachProvider */
	public function testCombineAttach($outer, $inner, $expected): void
	{
		$this->assertSame($expected, TApplicationConfiguration::combineAttach($outer, $inner));
	}

	public function testParseBehaviorsPhp_flatEntry_lowercasesKeys(): void
	{
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[['Name' => 'b', 'Class' => 'C', 'AttachTo' => 'Application']],
		);
		$this->assertCount(1, $entries);
		$this->assertSame('b', $entries[0]['name']);
		$this->assertSame('C', $entries[0]['class']);
		$this->assertSame('Application', $entries[0]['attachto']);
	}

	public function testParseBehaviorsPhp_leafWithBehaviors_nestsChildren(): void
	{
		// An entry with a `class` and a `behaviors` sub-key is a leaf whose
		// `behaviors` are normalized nested children, not a group wrapper.
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[[
				'Name' => 'parent', 'Class' => 'P', 'AttachTo' => 'Application',
				'behaviors' => [
					['Name' => 'child', 'Class' => 'C'],
				],
			]],
		);
		$this->assertCount(1, $entries);
		$this->assertSame('parent', $entries[0]['name']);
		$this->assertCount(1, $entries[0]['behaviors']);
		$this->assertSame('child', $entries[0]['behaviors'][0]['name']);
		$this->assertSame('C', $entries[0]['behaviors'][0]['class']);
	}

	public function testParseBehaviorsPhp_stashesOriginalUnderConfigKey(): void
	{
		$original = ['name' => 'b', 'class' => 'C', 'attachto' => 'Application'];
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[$original],
		);
		$this->assertSame($original, $entries[0][IBaseBehavior::CONFIG_KEY]);
	}

	public function testParseBehaviorsPhp_propertiesSubKey_hoistsAllReservedKeys(): void
	{
		// `properties` sub-key separates behavior props from framework reserved
		// keys; all reserved keys must hoist into the unwrapped dict.
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[[
				'name' => 'b',
				'class' => 'C',
				'attachto' => 'Application',
				'priority' => 5,
				'attach' => true,
				'properties' => ['MyProp' => 'v'],
			]],
		);
		$this->assertSame('b', $entries[0]['name']);
		$this->assertSame('C', $entries[0]['class']);
		$this->assertSame('Application', $entries[0]['attachto']);
		$this->assertSame(5, $entries[0]['priority']);
		$this->assertTrue($entries[0]['attach']);
		$this->assertSame('v', $entries[0]['myprop']);
	}

	public function testParseBehaviorsPhp_normalizesAttachKey(): void
	{
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[['class' => 'C', 'attachto' => 'Application', 'attach' => 'Debug']],
		);
		// "Debug" → null per normalizeAttach().
		$this->assertNull($entries[0]['attach']);
	}

	public function testParseBehaviorsPhp_nonArrayEntry_throws(): void
	{
		$this->expectException(\Prado\Exceptions\TConfigurationException::class);
		PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsPhp', ['not-an-array']);
	}

	public function testParseBehaviorsPhp_groupEntry_unfoldsContainedBehaviors(): void
	{
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[
				['behaviors' => [
					['class' => 'C1', 'attachto' => 'Application'],
					['class' => 'C2', 'attachto' => 'Application'],
				]],
			],
		);
		$this->assertCount(2, $entries);
		$this->assertSame('C1', $entries[0]['class']);
		$this->assertSame('C2', $entries[1]['class']);
	}

	public function testParseBehaviorsPhp_groupAttach_propagatesToContainedEntries(): void
	{
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[
				['attach' => 'Debug', 'behaviors' => [
					['class' => 'C1', 'attachto' => 'Application'],
					['class' => 'C2', 'attachto' => 'Application'],
				]],
			],
		);
		// "Debug" normalizes to null and propagates to both entries.
		$this->assertNull($entries[0]['attach']);
		$this->assertNull($entries[1]['attach']);
	}

	public function testParseBehaviorsPhp_perEntryAttach_winsOverGroup(): void
	{
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[
				['attach' => 'Debug', 'behaviors' => [
					['class' => 'C1', 'attachto' => 'Application'],
					['class' => 'C2', 'attachto' => 'Application', 'attach' => false],
				]],
			],
		);
		$this->assertNull($entries[0]['attach']);
		$this->assertFalse($entries[1]['attach']);
	}

	public function testParseBehaviorsPhp_groupWithoutAttach_doesNotInjectAttach(): void
	{
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[
				['behaviors' => [['class' => 'C', 'attachto' => 'Application']]],
			],
		);
		$this->assertArrayNotHasKey('attach', $entries[0]);
	}

	public function testParseBehaviorsPhp_groupAndFlat_intermix(): void
	{
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[
				['class' => 'A', 'attachto' => 'Application'],
				['attach' => false, 'behaviors' => [['class' => 'B', 'attachto' => 'Application']]],
				['class' => 'C', 'attachto' => 'Application'],
			],
		);
		$this->assertCount(3, $entries);
		$this->assertSame('A', $entries[0]['class']);
		$this->assertSame('B', $entries[1]['class']);
		$this->assertFalse($entries[1]['attach']);
		$this->assertSame('C', $entries[2]['class']);
		$this->assertArrayNotHasKey('attach', $entries[2]);
	}

	public function testParseBehaviorsXml_wrapperAttach_propagatesToContainedBehaviors(): void
	{
		$wrapper = self::makeXml('<behaviors Attach="Debug"><behavior Class="C1" AttachTo="Application"/><behavior Class="C2" AttachTo="Application"/></behaviors>');

		$entries = PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsXml', $wrapper);

		$this->assertCount(2, $entries);
		$this->assertNull($entries[0]['attach']);
		$this->assertNull($entries[1]['attach']);
	}

	public function testParseBehaviorsXml_perEntryAttach_winsOverWrapper(): void
	{
		$wrapper = self::makeXml('<behaviors Attach="Debug"><behavior Class="C1" AttachTo="Application"/><behavior Class="C2" AttachTo="Application" Attach="false"/></behaviors>');

		$entries = PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsXml', $wrapper);

		$this->assertNull($entries[0]['attach']);   // wrapper "Debug" → null
		$this->assertFalse($entries[1]['attach']);  // per-entry "false" wins
	}

	public function testParseBehaviorsXml_noWrapperAttach_doesNotInjectAttach(): void
	{
		$wrapper = self::makeXml('<behaviors><behavior Class="C" AttachTo="Application"/></behaviors>');

		$entries = PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsXml', $wrapper);

		$this->assertArrayNotHasKey('attach', $entries[0]);
	}

	public function testParseBehaviorsXml_nestedWrapper_unfoldsInDocumentOrder(): void
	{
		// Plugin's behavior set with a nested Debug-only subset.
		$wrapper = self::makeXml(
			'<behaviors>
				<behavior Class="P1" AttachTo="Application"/>
				<behaviors Attach="Debug">
					<behavior Class="D1" AttachTo="Application"/>
					<behavior Class="D2" AttachTo="Application"/>
				</behaviors>
				<behavior Class="P2" AttachTo="Application"/>
			</behaviors>',
		);

		$entries = PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsXml', $wrapper);

		$this->assertSame(['P1', 'D1', 'D2', 'P2'], array_column($entries, 'class'));
		$this->assertArrayNotHasKey('attach', $entries[0]);
		$this->assertNull($entries[1]['attach']);   // inherited from inner wrapper
		$this->assertNull($entries[2]['attach']);   // inherited from inner wrapper
		$this->assertArrayNotHasKey('attach', $entries[3]);
	}

	public function testParseBehaviorsXml_outerDebug_demotesInnerTrue(): void
	{
		// Outer Attach="Debug" caps the inner Attach="true": combine(Debug, true)
		// = Debug. The outer group demotes, it does not lose to the inner.
		$wrapper = self::makeXml(
			'<behaviors Attach="Debug">
				<behaviors Attach="true">
					<behavior Class="X" AttachTo="Application"/>
				</behaviors>
			</behaviors>',
		);

		$entries = PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsXml', $wrapper);

		$this->assertNull($entries[0]['attach']);  // demoted true → Debug
	}

	public function testParseBehaviorsXml_outerTrue_innerDefinesOwn(): void
	{
		// Outer Attach="true" caps nothing: combine(true, Debug) = Debug, so the
		// inner value stands.
		$wrapper = self::makeXml(
			'<behaviors Attach="true">
				<behaviors Attach="Debug">
					<behavior Class="X" AttachTo="Application"/>
				</behaviors>
			</behaviors>',
		);

		$entries = PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsXml', $wrapper);

		$this->assertNull($entries[0]['attach']);
	}

	public function testParseBehaviorsXml_innerWithoutAttach_inheritsOuter(): void
	{
		// Inner wrapper has no Attach — leaf entries get the outer's value.
		$wrapper = self::makeXml(
			'<behaviors Attach="false">
				<behaviors>
					<behavior Class="X" AttachTo="Application"/>
				</behaviors>
			</behaviors>',
		);

		$entries = PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsXml', $wrapper);

		$this->assertFalse($entries[0]['attach']);
	}

	public function testParseBehaviorsXml_falseWrapper_forcesDescendantsFalse(): void
	{
		// A `false` wrapper caps everything below to false, even a per-entry
		// Attach="true": combine(Debug, combine(false, true)) = combine(Debug,
		// false) = false.
		$wrapper = self::makeXml(
			'<behaviors Attach="Debug">
				<behaviors Attach="false">
					<behavior Class="X" AttachTo="Application" Attach="true"/>
				</behaviors>
			</behaviors>',
		);

		$entries = PradoUnit::invoke(TApplicationConfiguration::class, 'parseBehaviorsXml', $wrapper);

		$this->assertFalse($entries[0]['attach']);
	}

	public function testParseBehaviorsPhp_nestedGroup_unfoldsInDocumentOrder(): void
	{
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[
				['class' => 'P1', 'attachto' => 'Application'],
				['attach' => 'Debug', 'behaviors' => [
					['class' => 'D1', 'attachto' => 'Application'],
					['class' => 'D2', 'attachto' => 'Application'],
				]],
				['class' => 'P2', 'attachto' => 'Application'],
			],
		);
		$this->assertSame(['P1', 'D1', 'D2', 'P2'], array_column($entries, 'class'));
		$this->assertArrayNotHasKey('attach', $entries[0]);
		$this->assertNull($entries[1]['attach']);
		$this->assertNull($entries[2]['attach']);
		$this->assertArrayNotHasKey('attach', $entries[3]);
	}

	public function testParseBehaviorsPhp_outerDebug_demotesInnerTrue(): void
	{
		// Outer Debug caps the inner true group: combine(Debug, true) = Debug.
		$entries = PradoUnit::invoke(
			TApplicationConfiguration::class,
			'parseBehaviorsPhp',
			[
				['attach' => 'Debug', 'behaviors' => [
					['attach' => true, 'behaviors' => [
						['class' => 'X', 'attachto' => 'Application'],
					]],
				]],
			],
		);
		$this->assertNull($entries[0]['attach']);
	}

	public function testLoadFromXml_appRoot_wrapperAttachTo_defaultsChildren(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromXml(
			self::makeXml('<application><behaviors AttachTo="Application"><behavior Name="d1" Class="A"/><behavior Name="d2" Class="B" AttachTo="Module:x"/></behaviors></application>'),
			sys_get_temp_dir(),
		);
		$entries = $config->getConfiguredBehaviors();
		$this->assertSame('Application', $entries[0]['attachto']); // inherited default
		$this->assertSame('Module:x', $entries[1]['attachto']);    // own override
	}

	public function testLoadFromXml_appRoot_bareBehaviorCollected(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromXml(
			self::makeXml('<application><behavior Name="audit" Class="MyAuditBehavior" AttachTo="Application"/></application>'),
			sys_get_temp_dir(),
		);
		$entries = $config->getConfiguredBehaviors();
		$this->assertCount(1, $entries);
		$this->assertSame('audit', $entries[0]['name']);
	}

	public function testLoadFromXml_appRoot_wrapperAttachPropagatesAcrossSection(): void
	{
		// This is the bug the audit caught: the app-root <behaviors> case
		// must propagate the wrapper's Attach.
		$config = new TApplicationConfiguration();
		$config->loadFromXml(
			self::makeXml('<application><behaviors Attach="Debug"><behavior Name="a" Class="A" AttachTo="Application"/><behavior Name="b" Class="B" AttachTo="Application" Attach="true"/></behaviors></application>'),
			sys_get_temp_dir(),
		);
		$entries = $config->getConfiguredBehaviors();
		$this->assertCount(2, $entries);
		$this->assertNull($entries[0]['attach']);  // inherits group "Debug" → null
		$this->assertNull($entries[1]['attach']);  // own true demoted by Debug group → null
	}

	public function testLoadFromXml_appRoot_multipleBehaviorsTags_allCollected(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromXml(
			self::makeXml('<application><behaviors><behavior Name="a" Class="A" AttachTo="Application"/></behaviors><behaviors><behavior Name="b" Class="B" AttachTo="Application"/></behaviors></application>'),
			sys_get_temp_dir(),
		);
		$entries = $config->getConfiguredBehaviors();
		$this->assertCount(2, $entries);
		$this->assertSame('a', $entries[0]['name']);
		$this->assertSame('b', $entries[1]['name']);
	}

	public function testLoadFromXml_appRoot_bareAndWrappedIntermix(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromXml(
			self::makeXml('<application><behavior Name="first" Class="A" AttachTo="Application"/><behaviors><behavior Name="second" Class="B" AttachTo="Application"/></behaviors><behavior Name="third" Class="C" AttachTo="Application"/></application>'),
			sys_get_temp_dir(),
		);
		$entries = $config->getConfiguredBehaviors();
		$this->assertCount(3, $entries);
		$this->assertSame(['first', 'second', 'third'], array_column($entries, 'name'));
	}

	public function testLoadFromPhp_appRoot_flatBehaviorsCollected(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['behaviors' => [['name' => 'audit', 'class' => 'A', 'attachto' => 'Application']]],
			sys_get_temp_dir(),
		);
		$entries = $config->getConfiguredBehaviors();
		$this->assertCount(1, $entries);
		$this->assertSame('audit', $entries[0]['name']);
	}

	public function testLoadFromPhp_appRoot_groupAttachPropagates(): void
	{
		// The other half of the audit bug: PHP form group entries must work
		// at the app root.
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['behaviors' => [
				['attach' => 'Debug', 'behaviors' => [
					['name' => 'a', 'class' => 'A', 'attachto' => 'Application'],
					['name' => 'b', 'class' => 'B', 'attachto' => 'Application', 'attach' => true],
				]],
			]],
			sys_get_temp_dir(),
		);
		$entries = $config->getConfiguredBehaviors();
		$this->assertCount(2, $entries);
		$this->assertNull($entries[0]['attach']);  // inherits group "Debug"
		$this->assertNull($entries[1]['attach']);  // own true demoted by Debug group
	}

	public function testLoadModulesXml_extractsBehaviorsIntoFourthTupleSlot(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromXml(
			self::makeXml('<application><modules><module id="m" class="M"><behavior Name="b" Class="B" AttachTo="Application"/></module></modules></application>'),
			sys_get_temp_dir(),
		);
		$modules = $config->getModules();
		$this->assertArrayHasKey('m', $modules);
		$this->assertCount(4, $modules['m']);
		$this->assertCount(1, $modules['m'][3]);
		$this->assertSame('b', $modules['m'][3][0]['name']);
	}

	public function testLoadModulesPhp_extractsBehaviorsIntoFourthTupleSlot(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['modules' => [
				'm' => ['class' => 'M', 'behaviors' => [
					['name' => 'b', 'class' => 'B', 'attachto' => 'Application'],
				]],
			]],
			sys_get_temp_dir(),
		);
		$modules = $config->getModules();
		$this->assertCount(4, $modules['m']);
		$this->assertSame('b', $modules['m'][3][0]['name']);
	}

	public function testLoadServicesXml_extractsBehaviorsIntoFourthTupleSlot(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromXml(
			self::makeXml('<application><services><service id="s" class="S"><behavior Name="b" Class="B" AttachTo="Application"/></service></services></application>'),
			sys_get_temp_dir(),
		);
		$services = $config->getServices();
		$this->assertArrayHasKey('s', $services);
		$this->assertCount(4, $services['s']);
		$this->assertSame('b', $services['s'][3][0]['name']);
	}

	public function testLoadModulesXml_noBehaviors_emptyArrayInFourthSlot(): void
	{
		$config = new TApplicationConfiguration();
		$config->loadFromXml(
			self::makeXml('<application><modules><module id="m" class="M"/></modules></application>'),
			sys_get_temp_dir(),
		);
		$this->assertSame([], $config->getModules()['m'][3]);
	}

	private static function makeXml(string $xml): TXmlElement
	{
		$dom = new TXmlDocument('1.0', 'utf-8');
		$dom->loadFromString($xml);
		return $dom;
	}

	/**
	 * Builds a TApplicationConfiguration whose getApplication() returns null,
	 * so loadFromFile() truly walks the extension auto-detect branch.
	 */
	private static function makeOrphanConfig(): TApplicationConfiguration
	{
		return new class () extends TApplicationConfiguration {
			public function getApplication()
			{
				return null;
			}
		};
	}
}
