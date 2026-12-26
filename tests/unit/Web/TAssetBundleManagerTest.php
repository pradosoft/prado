<?php

namespace Prado\Test\Unit\Web;

use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\TApplicationMode;
use Prado\Test\Unit\Harness\Traits\TAssetBundleFixtureTrait;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\TAssetBundle;
use Prado\Web\TAssetBundleManager;
use Prado\Web\TAssetPosition;
use Prado\Web\UI\TClientScriptManager;
use Prado\Xml\TXmlDocument;

class TAssetBundleManagerTestBundle extends TAssetBundle
{
}

class TAssetBundleManagerTestPlugin extends \Prado\TComponent
{
	public int $calls = 0;

	public function __construct()
	{
		parent::__construct();
		$this->listen();
	}

	public function fxLoadAssetBundles($sender, $param)
	{
		$this->calls++;
		$bundle = new TAssetBundle();
		$bundle->setID('plugin');
		$bundle->setBaseUrl('/plugin');
		$bundle->setRequires('jquery');
		$bundle->addScript('plugin.js');
		$bundle->addStyleSheet('plugin.css');
		$sender->addBundle($bundle);
	}
}

class TAssetBundleManagerTestPackages extends \Prado\TComponent
{
	public array $folders = [];
	public array $packages = [];
	public array $dependencies = [];

	public function __construct()
	{
		parent::__construct();
		$this->listen();
	}

	public function fxLoadPradoJavascript($sender, $data): array
	{
		return [$data[0] + $this->folders, $data[1] + $this->packages, $data[2] + $this->dependencies];
	}
}

class TAssetBundleManagerTest extends TestCase
{
	use TAssetBundleFixtureTrait;

	private array $_listeners = [];

	protected function setUp(): void
	{
		$this->setUpBundles();
	}

	protected function tearDown(): void
	{
		foreach ($this->_listeners as $listener) {
			$listener->unlisten();
		}
		$this->_listeners = [];
		$this->tearDownBundles();
	}

	private function manager(array|string|null $config = null): TAssetBundleManager
	{
		if (is_string($config)) {
			$document = new TXmlDocument();
			$document->loadFromString($config);
			$config = $document;
		}
		$manager = new TAssetBundleManager();
		$manager->init($config);
		return $manager;
	}

	private function bundle(string $id, array|string $requires = [], array $scripts = []): TAssetBundle
	{
		$bundle = new TAssetBundle();
		$bundle->setID($id);
		$bundle->setBaseUrl('/b');
		$bundle->setRequires($requires);
		$bundle->setScripts($scripts);
		return $bundle;
	}

	private function ids(array $bundles): array
	{
		return array_map(fn ($bundle) => $bundle->getID(), $bundles);
	}

	private function withPackages(array $folders, array $packages, array $dependencies): void
	{
		PradoUnit::setStaticProp(TClientScriptManager::class, '_scripts', null);
		$listener = new TAssetBundleManagerTestPackages();
		[$listener->folders, $listener->packages, $listener->dependencies] = [$folders, $packages, $dependencies];
		$this->_listeners[] = $listener;
	}

	// ---- instance ----

	public function testGetInstanceCreatesOneManagerPerApplication(): void
	{
		$manager = TAssetBundleManager::getInstance();
		$this->assertSame($manager, TAssetBundleManager::getInstance());
		$this->assertTrue($manager->hasBundle('jquery'));
	}

	public function testInitializedModuleBecomesTheInstance(): void
	{
		$default = TAssetBundleManager::getInstance();
		$configured = $this->manager(['bundles' => ['charts' => ['properties' => ['BaseUrl' => '/c']]]]);
		$this->assertNotSame($default, $configured);
		$this->assertSame($configured, TAssetBundleManager::getInstance());
	}

	// ---- package import ----

	public function testEveryScriptPackageIsABundle(): void
	{
		$manager = $this->manager();
		$packages = TClientScriptManager::getPradoPackages();
		$dependencies = TClientScriptManager::getPradoScripts();
		$folders = TClientScriptManager::getPradoScriptsFolders();
		foreach (array_keys($packages + $dependencies) as $name) {
			$this->assertTrue($manager->hasBundle($name), $name);
			$bundle = $manager->getBundle($name);
			$expected = [];
			foreach ($packages[$name] ?? [] as $file) {
				[$base, $path] = explode('/', $file, 2);
				$expected[] = [$path, $folders[$base]];
			}
			$this->assertSame($expected, array_map(fn ($file) => [$file->getPath(), $file->getFolder()], $bundle->getScripts()), $name);
			$this->assertSame(array_values(array_diff($dependencies[$name] ?? [], [$name])), $bundle->getRequires(), $name);
			$this->assertSame([], $bundle->getStyleSheets(), $name);
			$this->assertSame('', $bundle->getFolder(), $name);
		}
	}

	public function testEveryStylePackageIsAPrefixedBundle(): void
	{
		$manager = $this->manager();
		$packages = TClientScriptManager::getPradoStylePackages();
		$dependencies = TClientScriptManager::getPradoStyles();
		$this->assertNotEmpty($packages);
		foreach (array_keys($packages + $dependencies) as $name) {
			$bundle = $manager->getBundle('style:' . $name);
			$this->assertCount(count($packages[$name] ?? []), $bundle->getStyleSheets(), $name);
			$this->assertSame([], $bundle->getScripts(), $name);
			$expected = array_map(fn ($dependency) => 'style:' . $dependency, array_values(array_diff($dependencies[$name] ?? [], [$name])));
			$this->assertSame($expected, $bundle->getRequires(), $name);
		}
		$this->assertTrue($manager->hasBundle('highlightjs'));
		$this->assertTrue($manager->hasBundle('style:highlightjs'));
		$this->assertNotSame($manager->getBundle('highlightjs'), $manager->getBundle('style:highlightjs'));
	}

	public function testPackageLoadsItsFilesAfterItsDependencies(): void
	{
		$this->withPackages(['plug' => 'Prado\\Web'], ['plug' => ['plug/plug.js']], ['plug' => ['jquery', 'prado']]);
		$manager = $this->manager();
		$this->assertSame(['jquery', 'prado', 'plug'], $this->ids($manager->resolve('plug')));
		$this->assertSame('plug.js', $manager->getBundle('plug')->getScripts()[0]->getPath());
	}

	public function testPackageDependenciesAreTransitive(): void
	{
		$this->withPackages(
			['plug' => 'Prado\\Web'],
			['base' => ['plug/base.js'], 'top' => ['plug/top.js']],
			['base' => ['jquery', 'base'], 'top' => ['base', 'top']]
		);
		$this->assertSame(['jquery', 'base', 'top'], $this->ids($this->manager()->resolve('top')));
	}

	public function testPackageCycleEndsAtTheRepeatedPackage(): void
	{
		$this->withPackages(
			['plug' => 'Prado\\Web'],
			['one' => ['plug/one.js'], 'two' => ['plug/two.js']],
			['one' => ['two', 'one'], 'two' => ['one', 'two']]
		);
		$manager = $this->manager();
		$this->assertSame(['two', 'one'], $this->ids($manager->resolve('one')));
		$this->assertSame(['one', 'two'], $this->ids($manager->resolve('two')));
	}

	public function testPackageWithUnknownFolderThrowsWhenResolved(): void
	{
		$this->withPackages([], ['lost' => ['nowhere/lost.js']], ['lost' => ['jquery', 'lost'], 'needslost' => ['lost']]);
		$manager = $this->manager();
		$this->assertSame(['jquery'], $this->ids($manager->resolve('jquery')));
		foreach (['lost', 'needslost'] as $id) {
			try {
				$manager->resolve($id);
				$this->fail('A package with an unknown folder resolved');
			} catch (TInvalidOperationException $e) {
				$this->assertSame('csmanager_pradostyle_invalid', $e->getErrorCode());
			}
		}
	}

	public function testPackageWithInvalidFilePathThrowsWhenResolved(): void
	{
		$this->withPackages(['plug' => 'Prado\\Web'], ['up' => ['plug/../up.js'], 'spaced' => ['plug/my file.js']], ['up' => ['up'], 'spaced' => ['spaced']]);
		$manager = $this->manager();
		$this->assertSame('my file.js', $manager->resolve('spaced')[0]->getScripts()[0]->getPath());
		try {
			$manager->resolve('up');
			$this->fail('A package file with a parent segment resolved');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame('assetbundle_path_invalid', $e->getErrorCode());
		}
	}

	public function testPackageNameIsKeptAsId(): void
	{
		$this->withPackages(['plug' => 'Prado\\Web'], ['my plugin@2' => ['plug/a.js']], ['my plugin@2' => ['my plugin@2']]);
		$this->assertSame(['my plugin@2'], $this->ids($this->manager()->resolve('my plugin@2')));
	}

	// ---- registry ----

	public function testAddGetHas(): void
	{
		$manager = $this->manager();
		$bundle = $this->bundle('charts');
		$this->assertFalse($manager->hasBundle('charts'));
		$manager->addBundle($bundle);
		$this->assertTrue($manager->hasBundle('charts'));
		$this->assertSame($bundle, $manager->getBundle('charts'));
		$this->assertSame($bundle, $manager->getBundles()['charts']);
		$this->assertSame($manager, $bundle->getManager());
	}

	public function testAddDuplicateThrows(): void
	{
		$manager = $this->manager();
		$manager->addBundle($this->bundle('charts'));
		foreach (['charts', 'jquery'] as $id) {
			try {
				$manager->addBundle($this->bundle($id));
				$this->fail('A duplicate ID was added');
			} catch (TInvalidOperationException $e) {
				$this->assertSame('assetbundle_id_duplicate', $e->getErrorCode());
			}
		}
	}

	public function testAddInvalidIdThrows(): void
	{
		$manager = $this->manager();
		foreach (['', 'a b', 'a,b', 'a/b', 'other:charts', 'a"b'] as $id) {
			try {
				$manager->addBundle($this->bundle($id));
				$this->fail('The ID was accepted: ' . $id);
			} catch (TInvalidDataValueException $e) {
				$this->assertSame('assetbundle_id_invalid', $e->getErrorCode());
			}
		}
		$manager->addBundle($this->bundle('A-b_c.9'));
		$manager->addBundle($this->bundle('style:mine'));
		$this->assertTrue($manager->hasBundle('style:mine'));
	}

	public function testGetUnknownThrows(): void
	{
		$manager = $this->manager();
		foreach (['getBundle', 'resolve'] as $method) {
			try {
				$manager->$method('missing');
				$this->fail($method . ' accepted an unknown ID');
			} catch (TInvalidOperationException $e) {
				$this->assertSame('assetbundle_unknown', $e->getErrorCode());
			}
		}
	}

	// ---- resolution ----

	public function testResolveOrdersRequirementsDepthFirstOnce(): void
	{
		$manager = $this->manager();
		$manager->addBundle($this->bundle('core'));
		$manager->addBundle($this->bundle('grid', 'core'));
		$manager->addBundle($this->bundle('chart', 'core'));
		$manager->addBundle($this->bundle('dash', 'chart, grid, core'));
		$this->assertSame(['core', 'chart', 'grid', 'dash'], $this->ids($manager->resolve('dash')));
		$this->assertSame(['core'], $this->ids($manager->resolve('core')));
		$this->assertSame($manager->resolve('dash'), $manager->resolve('dash'));
	}

	public function testResolveNested(): void
	{
		$manager = $this->manager();
		$manager->addBundle($this->bundle('a', 'b'));
		$manager->addBundle($this->bundle('b', 'c'));
		$manager->addBundle($this->bundle('c', 'jquery'));
		$this->assertSame(['jquery', 'c', 'b', 'a'], $this->ids($manager->resolve('a')));
	}

	public function testResolveFixesTheDefinitions(): void
	{
		$manager = $this->manager();
		$manager->addBundle($this->bundle('core'));
		$manager->addBundle($this->bundle('grid', 'core'));
		$manager->addBundle($this->bundle('other'));
		$manager->resolve('grid');
		$this->assertTrue($manager->getBundle('core')->getIsResolved());
		$this->assertTrue($manager->getBundle('grid')->getIsResolved());
		$this->assertFalse($manager->getBundle('other')->getIsResolved());
		$manager->getBundle('other')->setEnabled(false);
		$this->expectException(TInvalidOperationException::class);
		$manager->getBundle('core')->setEnabled(false);
	}

	public function testResolveUnknownRequirementNamesBothIds(): void
	{
		$manager = $this->manager();
		$manager->addBundle($this->bundle('grid', 'missing'));
		try {
			$manager->resolve('grid');
			$this->fail('An unknown requirement resolved');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_requires_unknown', $e->getErrorCode());
			$this->assertStringContainsString("'grid'", $e->getMessage());
			$this->assertStringContainsString("'missing'", $e->getMessage());
		}
	}

	public function testResolveCycleNamesThePath(): void
	{
		$manager = $this->manager();
		$manager->addBundle($this->bundle('a', 'b'));
		$manager->addBundle($this->bundle('b', 'c'));
		$manager->addBundle($this->bundle('c', 'b'));
		$manager->addBundle($this->bundle('self', 'self'));
		try {
			$manager->resolve('a');
			$this->fail('A cycle resolved');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_requires_cycle', $e->getErrorCode());
			$this->assertStringContainsString('b > c > b', $e->getMessage());
		}
		try {
			$manager->resolve('self');
			$this->fail('A self requirement resolved');
		} catch (TConfigurationException $e) {
			$this->assertStringContainsString('self > self', $e->getMessage());
		}
	}

	public function testCycleThroughAConfiguredPackageThrows(): void
	{
		$manager = $this->manager(['bundles' => ['jquery' => ['properties' => ['Requires' => 'prado']]]]);
		try {
			$manager->resolve('prado');
			$this->fail('A cycle through a changed package resolved');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_requires_cycle', $e->getErrorCode());
		}
	}

	public function testDisabledBundleIsSkippedWithItsRequirements(): void
	{
		$manager = $this->manager();
		$manager->addBundle($this->bundle('only-here'));
		$off = $this->bundle('off', 'only-here, missing');
		$off->setEnabled(false);
		$manager->addBundle($off);
		$manager->addBundle($this->bundle('page', 'off, jquery'));
		$this->assertSame(['jquery', 'page'], $this->ids($manager->resolve('page')));
		$this->assertSame([], $manager->resolve('off'));
	}

	public function testRelativeFileNeedsASource(): void
	{
		$manager = $this->manager();
		$bundle = new TAssetBundle();
		$bundle->setID('nowhere');
		$bundle->addScript('https://cdn.example.com/ok.js');
		$bundle->addStyleSheet('lost.css');
		$manager->addBundle($bundle);
		try {
			$manager->resolve('nowhere');
			$this->fail('A file without a source resolved');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_source_missing', $e->getErrorCode());
			$this->assertStringContainsString('lost.css', $e->getMessage());
		}
	}

	public function testGroupingBundleAndAbsoluteFilesNeedNoSource(): void
	{
		$manager = $this->manager();
		$group = new TAssetBundle();
		$group->setID('group');
		$group->setRequires('jquery');
		$group->addScript('//cdn.example.com/x.js');
		$manager->addBundle($group);
		$this->assertSame(['jquery', 'group'], $this->ids($manager->resolve('group')));
	}

	// ---- plugins ----

	public function testPluginAddsABundleAndConfigurationOverridesIt(): void
	{
		$this->_listeners[] = $plugin = new TAssetBundleManagerTestPlugin();
		$manager = $this->manager(['bundles' => ['plugin' => ['properties' => ['BaseUrl' => 'https://cdn.example.com/plugin']]]]);
		$this->assertSame(0, $plugin->calls);
		$bundle = $manager->getBundle('plugin');
		$this->assertSame(1, $plugin->calls);
		$this->assertSame('https://cdn.example.com/plugin', $bundle->getBaseUrl());
		$this->assertSame(['jquery'], $bundle->getRequires());
		$this->assertSame('plugin.css', $bundle->getStyleSheets()[0]->getPath());
		$manager->getBundles();
		$this->assertSame(1, $plugin->calls);
	}

	// ---- configuration ----

	private const XML = <<<'XML'
<module id="bundles" class="Prado\Web\TAssetBundleManager">
	<bundle id="charts" Folder="Application.assets.charts" Requires="jquery, prado" Position="Head" Only="*.js,*.css" Except="*.map">
		<script path="charts.js" defer="true" />
		<script path="https://cdn.example.com/extra.js" integrity="sha384-abcd" async="true" />
		<stylesheet path="charts.css" />
		<stylesheet path="charts-print.css" media="print" />
	</bundle>
	<bundle id="jquery" BaseUrl="https://cdn.example.com/jquery/3.7.1">
		<script path="jquery.min.js" integrity="sha384-efgh" />
	</bundle>
	<bundle id="tinymce" Enabled="false" />
	<bundle id="typed" class="Prado\Test\Unit\Web\TAssetBundleManagerTestBundle" BaseUrl="/typed" />
</module>
XML;

	private const PHP = [
		'class' => 'Prado\Web\TAssetBundleManager',
		'bundles' => [
			'charts' => [
				'properties' => ['Folder' => 'Application.assets.charts', 'Requires' => 'jquery, prado', 'Position' => 'Head', 'Only' => '*.js,*.css', 'Except' => '*.map'],
				'scripts' => [['path' => 'charts.js', 'defer' => 'true'], ['path' => 'https://cdn.example.com/extra.js', 'integrity' => 'sha384-abcd', 'async' => 'true']],
				'stylesheets' => [['path' => 'charts.css'], ['path' => 'charts-print.css', 'media' => 'print']],
			],
			'jquery' => [
				'properties' => ['BaseUrl' => 'https://cdn.example.com/jquery/3.7.1'],
				'scripts' => [['path' => 'jquery.min.js', 'integrity' => 'sha384-efgh']],
			],
			'tinymce' => ['properties' => ['Enabled' => 'false']],
			'typed' => ['class' => 'Prado\Test\Unit\Web\TAssetBundleManagerTestBundle', 'properties' => ['BaseUrl' => '/typed']],
		],
	];

	private function describe(TAssetBundleManager $manager): array
	{
		$description = [];
		foreach ($manager->getBundles() as $id => $bundle) {
			$files = fn (array $list) => array_map(fn ($file) => [$file->getPath(), $file->getFolder(), $file->getIntegrity(), $file->getAsync(), $file->getDefer(), $file->getMedia()], $list);
			$description[$id] = [
				get_class($bundle), $bundle->getFolder(), $bundle->getBaseUrl(), $bundle->getRequires(), $bundle->getPosition(),
				$bundle->getOnly(), $bundle->getExcept(), $bundle->getEnabled(), $files($bundle->getScripts()), $files($bundle->getStyleSheets()),
			];
		}
		return $description;
	}

	public function testXmlAndPhpConfigurationsAreEqual(): void
	{
		$xml = $this->describe($this->manager(self::XML));
		$php = $this->describe($this->manager(self::PHP));
		$this->assertSame($xml, $php);

		$this->assertSame(
			[
				TAssetBundle::class, 'Application.assets.charts', '', ['jquery', 'prado'], TAssetPosition::Head, ['*.js', '*.css'], ['*.map'], true,
				[['charts.js', '', null, false, true, ''], ['https://cdn.example.com/extra.js', '', 'sha384-abcd', true, false, '']],
				[['charts.css', '', null, false, false, ''], ['charts-print.css', '', null, false, false, 'print']],
			],
			$xml['charts']
		);
		$this->assertSame(TAssetBundleManagerTestBundle::class, $xml['typed'][0]);
	}

	public function testOverrideKeepsWhatItDoesNotName(): void
	{
		$manager = $this->manager(self::XML);
		$default = $this->manager();

		$jquery = $manager->getBundle('jquery');
		$this->assertSame('https://cdn.example.com/jquery/3.7.1', $jquery->getBaseUrl());
		$this->assertSame(['jquery.min.js'], array_map(fn ($file) => $file->getPath(), $jquery->getScripts()));
		$this->assertSame('', $jquery->getScripts()[0]->getFolder());

		$tinymce = $manager->getBundle('tinymce');
		$this->assertFalse($tinymce->getEnabled());
		$this->assertSame(
			array_map(fn ($file) => [$file->getPath(), $file->getFolder()], $default->getBundle('tinymce')->getScripts()),
			array_map(fn ($file) => [$file->getPath(), $file->getFolder()], $tinymce->getScripts())
		);

		$this->assertSame(['jquery', 'prado'], $this->ids($manager->resolve('prado')));
		$this->assertSame(['jquery', 'prado', 'tinymce'], $default->getBundle('htmlarea5')->getRequires());
		$this->assertSame(['jquery', 'prado', 'htmlarea5'], $this->ids($manager->resolve('htmlarea5')));
	}

	public function testOverrideOfAttributesOnlyKeepsTheFiles(): void
	{
		$manager = $this->manager('<module><bundle id="jquery" BaseUrl="/static/jquery" /></module>');
		$jquery = $manager->getBundle('jquery');
		$this->assertSame('/static/jquery', $jquery->getBaseUrl());
		$this->assertSame('jquery.js', $jquery->getScripts()[0]->getPath());
	}

	public function testOverrideWithStyleSheetsKeepsTheScripts(): void
	{
		$manager = $this->manager('<module><bundle id="jquery"><stylesheet path="//cdn.example.com/x.css" /></bundle></module>');
		$jquery = $manager->getBundle('jquery');
		$this->assertSame('jquery.js', $jquery->getScripts()[0]->getPath());
		$this->assertSame('//cdn.example.com/x.css', $jquery->getStyleSheets()[0]->getPath());
	}

	public function testOverrideWithClassReplacesTheDefinition(): void
	{
		$manager = $this->manager(['bundles' => ['jquery' => ['class' => TAssetBundleManagerTestBundle::class, 'properties' => ['BaseUrl' => '/mine']]]]);
		$jquery = $manager->getBundle('jquery');
		$this->assertInstanceOf(TAssetBundleManagerTestBundle::class, $jquery);
		$this->assertSame([], $jquery->getScripts());
		$this->assertSame('jquery', $jquery->getID());
	}

	public function testLaterBundleOfTheSameIdMergesWithTheEarlier(): void
	{
		$manager = $this->manager('<module>
			<bundle id="charts" BaseUrl="/one" Requires="jquery"><script path="a.js" /></bundle>
			<bundle id="charts" BaseUrl="/two"><stylesheet path="a.css" /></bundle>
		</module>');
		$charts = $manager->getBundle('charts');
		$this->assertSame('/two', $charts->getBaseUrl());
		$this->assertSame(['jquery'], $charts->getRequires());
		$this->assertCount(1, $charts->getScripts());
		$this->assertCount(1, $charts->getStyleSheets());
	}

	public function testConfigurationErrors(): void
	{
		$cases = [
			'assetbundle_id_invalid' => [['bundles' => [['properties' => []]]], ['bundles' => ['a b' => []]], '<module><bundle Folder="x" /></module>'],
			'assetbundle_config_invalid' => [
				['bundles' => ['charts' => 'Application.charts']], ['bundles' => ['charts' => ['properties' => 'x']]],
				['bundles' => 'charts'], ['bundle' => ['charts' => []]],
				['bundles' => ['charts' => ['Scripts' => ['a.js']]]], ['bundles' => ['charts' => ['script' => ['a.js']]]],
				['bundles' => ['charts' => ['BaseUrl' => '/b']]],
				['bundles' => ['charts' => ['class' => 'No\\Such\\Bundle']]],
				'<module><bundles><bundle id="charts" /></bundles></module>', '<module><Bundle id="charts" /></module>',
				'<module><bundle id="charts"><Script path="a.js" /></bundle></module>',
				'<module><bundle id="charts"><scripts path="a.js" /></bundle></module>',
				'<module><bundle id="charts"><style path="a.css" /></bundle></module>',
			],
			'assetbundle_class_invalid' => [['bundles' => ['charts' => ['class' => \Prado\TComponent::class]]]],
		];
		foreach ($cases as $code => $configs) {
			foreach ($configs as $config) {
				try {
					$this->manager($config)->getBundles();
					$this->fail('The configuration was accepted for ' . $code);
				} catch (TConfigurationException $e) {
					$this->assertSame($code, $e->getErrorCode());
				}
			}
		}
	}

	public function testNumericConfigurationKeyIsTheId(): void
	{
		$manager = $this->manager(['bundles' => ['123' => ['properties' => ['BaseUrl' => '/b'], 'scripts' => 'a.js, b.js']]]);
		$this->assertCount(2, $manager->getBundle('123')->getScripts());
		$this->assertTrue($this->manager('<module><bundle id="123" BaseUrl="/b" /></module>')->hasBundle('123'));
	}

	public function testFileWithoutAPathThrowsWhenResolved(): void
	{
		foreach (['<script defer="true" />', '<stylesheet media="print" />'] as $file) {
			$manager = $this->manager('<module><bundle id="x" BaseUrl="/b">' . $file . '</bundle></module>');
			try {
				$manager->resolve('x');
				$this->fail('A file without a path resolved');
			} catch (TConfigurationException $e) {
				$this->assertSame('assetbundle_config_invalid', $e->getErrorCode());
			}
		}
	}

	public function testFailedLoadIsRepeated(): void
	{
		$manager = $this->manager(['bundles' => [
			'jquery' => ['properties' => ['BaseUrl' => 'https://cdn.example.com/jquery']],
			'broken' => ['properties' => ['Position' => 'Sideways']],
			'after' => ['properties' => ['BaseUrl' => '/b']],
		]]);
		for ($i = 0; $i < 2; $i++) {
			try {
				$manager->hasBundle('after');
				$this->fail('The configuration loaded');
			} catch (TInvalidDataValueException $e) {
				$this->assertSame([], PradoUnit::getProp($manager, '_bundles'));
				$this->assertFalse(PradoUnit::getProp($manager, '_loaded'));
			}
		}
	}

	public function testDisabledBundleIsFixedByResolve(): void
	{
		$manager = $this->manager();
		$off = $this->bundle('off', [], ['off.js']);
		$off->setEnabled(false);
		$manager->addBundle($off);
		$manager->addBundle($this->bundle('page', 'off', ['page.js']));
		$this->assertSame(['page'], $this->ids($manager->resolve('page')));
		$this->assertTrue($off->getIsResolved());
		$this->expectException(TInvalidOperationException::class);
		$off->setEnabled(true);
	}

	public function testScriptPackageWithTheStylePrefixIsNotImported(): void
	{
		$this->withPackages(['tipfolder' => 'Prado\\Web'], ['style:tip' => ['tipfolder/tip.js']], ['style:tip' => ['style:tip']]);
		PradoUnit::setStaticProp(TClientScriptManager::class, '_styles', null);
		$manager = $this->manager();
		$this->assertFalse($manager->hasBundle('style:tip'));
		$this->assertTrue($manager->hasBundle('style:jquery-ui'));
	}

	public function testOverrideOfTheOtherListKeepsThePackageError(): void
	{
		$this->withPackages([], ['broken' => ['nofolder/x.js']], ['broken' => ['broken']]);
		$manager = $this->manager(['bundles' => ['broken' => ['stylesheets' => ['https://cdn.example.com/a.css']]]]);
		try {
			$manager->resolve('broken');
			$this->fail('The package error was dropped');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('csmanager_pradostyle_invalid', $e->getErrorCode());
		}
		$this->withPackages([], ['broken' => ['nofolder/x.js']], ['broken' => ['broken']]);
		$fixed = $this->manager(['bundles' => ['broken' => ['scripts' => ['https://cdn.example.com/x.js']]]]);
		$this->assertSame(['broken'], $this->ids($fixed->resolve('broken')));
	}

	public function testDeepChainResolvesInLinearMemory(): void
	{
		$manager = $this->manager();
		for ($i = 0; $i < 400; $i++) {
			$manager->addBundle($this->bundle('b' . $i, $i > 0 ? 'b' . ($i - 1) : []));
		}
		memory_reset_peak_usage();
		$before = memory_get_usage();
		$this->assertCount(400, $manager->resolve('b399'));
		$used = memory_get_peak_usage() - $before;
		$this->assertLessThan(1024 * 1024, $used);
	}

	public function testPackageFileKeepsItsPackagePath(): void
	{
		$manager = $this->manager();
		$file = $manager->getBundle('prado')->getScripts()[0];
		$this->assertSame([false, 'prado/prado.js'], $manager->getPackageFile($file));
		$this->assertNull($manager->getPackageFile(new \Prado\Web\TAssetBundleFile('prado.js')));
		$style = $manager->getBundle('style:jquery-ui')->getStyleSheets()[0];
		$this->assertTrue($manager->getPackageFile($style)[0]);
	}

	public function testManagerIsSerializable(): void
	{
		$manager = $this->manager();
		$manager->resolve('prado');
		$copy = unserialize(serialize($manager));
		$this->assertInstanceOf(TAssetBundleManager::class, $copy);
		$this->assertTrue($copy->getBundle('prado')->getIsResolved());
	}

	public function testConfigurationWithUnknownPropertyThrows(): void
	{
		$this->expectException(\Prado\Exceptions\TInvalidOperationException::class);
		$this->manager('<module><bundle id="charts" Nope="1" /></module>')->getBundles();
	}

	// ---- shared folders ----

	private function folderBundle(string $id, string $folder, ?string $only = null, ?string $except = null): TAssetBundle
	{
		$bundle = new TAssetBundle();
		$bundle->setID($id);
		$bundle->setFolder($folder);
		$bundle->setOnly($only);
		$bundle->setExcept($except);
		return $bundle;
	}

	public function testFolderFilters(): void
	{
		$folder = $this->bundleFolder('shared', ['a.js' => 'a', 'b.css' => 'b', 'c.map' => 'c']);
		$path = $this->bundleFolderPath('shared');
		$manager = $this->manager();
		$this->assertSame([], $manager->getFolderFilters($path));

		$manager->addBundle($this->folderBundle('one', $folder, '*.js, *.css', '*.map'));
		$this->assertSame(['only' => ['*.css', '*.js'], 'except' => ['*.map']], $manager->getFolderFilters($path));

		$manager->addBundle($this->folderBundle('two', $folder, '*.css,*.js', '*.map'));
		$this->assertSame(['only' => ['*.css', '*.js'], 'except' => ['*.map']], $manager->getFolderFilters($path));

		$manager->addBundle($this->folderBundle('three', $folder, '*.js'));
		try {
			$manager->getFolderFilters($path);
			$this->fail('Different filters were accepted');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_filter_conflict', $e->getErrorCode());
			$this->assertStringContainsString("'one'", $e->getMessage());
			$this->assertStringContainsString("'three'", $e->getMessage());
		}

		$manager->addBundle($this->folderBundle('four', $folder));
		$this->assertSame([], $manager->getFolderFilters($path));
	}

	public function testFolderFiltersIgnoreDisabledAndBaseUrlBundles(): void
	{
		$folder = $this->bundleFolder('shared', ['a.js' => 'a']);
		$path = $this->bundleFolderPath('shared');
		$manager = $this->manager();
		$manager->addBundle($this->folderBundle('one', $folder, '*.js'));
		$off = $this->folderBundle('off', $folder, '*.css');
		$off->setEnabled(false);
		$manager->addBundle($off);
		$cdn = $this->folderBundle('cdn', $folder, '*.png');
		$cdn->setBaseUrl('/cdn');
		$manager->addBundle($cdn);
		$this->assertSame(['only' => ['*.js']], $manager->getFolderFilters($path));
	}

	public function testFileWithItsOwnFolderUsesItWithoutFilters(): void
	{
		$folder = $this->bundleFolder('shared', ['a.js' => 'a']);
		$path = $this->bundleFolderPath('shared');
		$manager = $this->manager();
		$manager->addBundle($this->folderBundle('one', $folder, '*.js'));
		$other = new TAssetBundle();
		$other->setID('other');
		$other->addScript(['path' => 'a.js', 'folder' => $folder]);
		$manager->addBundle($other);
		$this->assertSame([], $manager->getFolderFilters($path));
	}

	public function testPublishFolderAppliesTheFilters(): void
	{
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		$folder = $this->bundleFolder('shared', ['a.js' => 'a', 'b.css' => 'b', 'c.map' => 'c', 'sub/d.js' => 'd']);
		$manager = $this->manager();
		$manager->addBundle($this->folderBundle('one', $folder, '*.js,*.css', '*.map'));
		$manager->addBundle($this->folderBundle('two', $folder, '*.css,*.js', '*.map'));
		[$published, $url] = $manager->publishFolder($this->bundleFolderPath('shared'));
		$this->assertStringStartsWith('/assets/', $url);
		$this->assertFileExists($published . '/a.js');
		$this->assertFileExists($published . '/b.css');
		$this->assertFileExists($published . '/sub/d.js');
		$this->assertFileDoesNotExist($published . '/c.map');
		$this->assertSame([$published, $url], $manager->publishFolder($this->bundleFolderPath('shared')));
	}

	public function testPublishFolderWithoutFiltersPublishesEveryFile(): void
	{
		$folder = $this->bundleFolder('plain', ['a.js' => 'a', 'c.map' => 'c']);
		$manager = $this->manager();
		$manager->addBundle($this->folderBundle('one', $folder));
		[$published] = $manager->publishFolder($this->bundleFolderPath('plain'));
		$this->assertFileExists($published . '/a.js');
		$this->assertFileExists($published . '/c.map');
	}

	public function testFoldersAreComparedByTheirRealPath(): void
	{
		$folder = $this->bundleFolder('shared', ['a.js' => 'a', 'b.css' => 'b']);
		$path = $this->bundleFolderPath('shared');
		$manager = $this->manager();
		$manager->addBundle($this->folderBundle('one', $folder, '*.js'));
		$manager->addBundle($this->folderBundle('two', $path . '/.', '*.css'));
		$this->expectException(TConfigurationException::class);
		$manager->getFolderFilters(dirname($path) . '/shared');
	}

	public function testSamePatternsInAnotherOrderAreOneFilter(): void
	{
		$folder = $this->bundleFolder('shared', ['a.js' => 'a']);
		$manager = $this->manager();
		$manager->addBundle($this->folderBundle('one', $folder, '*.js, *.css'));
		$manager->addBundle($this->folderBundle('two', $folder, '*.css,*.js,*.js'));
		$this->assertSame(['only' => ['*.css', '*.js']], $manager->getFolderFilters($this->bundleFolderPath('shared')));
	}

	public function testNumericPatternsAreComparedAsStrings(): void
	{
		$folder = $this->bundleFolder('shared', ['a.js' => 'a']);
		$manager = $this->manager();
		$manager->addBundle($this->folderBundle('one', $folder, '1e2'));
		$manager->addBundle($this->folderBundle('two', $folder, '100'));
		$this->expectException(TConfigurationException::class);
		$manager->getFolderFilters($this->bundleFolderPath('shared'));
	}

	public function testChangeOfAnUnresolvedBundleReachesTheFolderFilters(): void
	{
		$shared = $this->bundleFolder('shared', ['a.js' => 'a', 'b.css' => 'b']);
		$other = $this->bundleFolder('other', ['b.css' => 'b']);
		$manager = $this->manager();
		$manager->addBundle($this->folderBundle('scripts', $shared, '*.js'));
		$styles = $this->folderBundle('styles', $other, '*.css');
		$manager->addBundle($styles);
		$this->assertSame(['only' => ['*.js']], $manager->getFolderFilters($this->bundleFolderPath('shared')));
		$styles->setFolder($shared);
		$manager->resolve('styles');
		$this->expectException(TConfigurationException::class);
		$manager->getFolderFilters($this->bundleFolderPath('shared'));
	}

	public function testPublishFolderThatIsNoDirectoryThrows(): void
	{
		$this->bundleFolder('shared', ['a.js' => 'a']);
		try {
			$this->manager()->publishFolder($this->bundleFolderPath('shared') . '/a.js');
			$this->fail('A file was published as a folder');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_folder_invalid', $e->getErrorCode());
		}
	}

	public function testGetInstanceWithoutAnApplication(): void
	{
		$app = Prado::getApplication();
		PradoUnit::setStaticProp(Prado::class, '_application', null);
		try {
			$this->assertInstanceOf(TAssetBundleManager::class, TAssetBundleManager::getInstance());
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_application', $app);
		}
	}
}
