<?php

namespace Prado\Test\Unit\Web\UI;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\IO\TTextWriter;
use Prado\Prado;
use Prado\TApplicationMode;
use Prado\Test\Unit\Harness\Traits\TAssetBundleFixtureTrait;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Javascripts\TJavaScript;
use Prado\Web\Javascripts\TStyleSheetHelper;
use Prado\Web\TAssetBundle;
use Prado\Web\TAssetBundleManager;
use Prado\Web\TAssetManager;
use Prado\Web\UI\TClientScriptManager;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TClientScript;

class TClientScriptManagerBundlesTestPage extends TPage
{
	public array $actions = [];

	public function registerCachingAction($context, $funcName, $funcParams)
	{
		$this->actions[] = [$context, $funcName, $funcParams];
		parent::registerCachingAction($context, $funcName, $funcParams);
	}
}

class TClientScriptManagerBundlesTestHooks extends TClientScriptManager
{
	public array $calls = [];

	protected function getScriptPackageFolder($script)
	{
		$this->calls[] = $script;
		return parent::getScriptPackageFolder($script);
	}

	protected function getStylePackageFolder($script)
	{
		$this->calls[] = $script;
		return parent::getStylePackageFolder($script);
	}
}

class TClientScriptManagerBundlesTest extends TestCase
{
	use TAssetBundleFixtureTrait;

	private TAssetManager $_assets;

	protected function setUp(): void
	{
		$this->_assets = $this->setUpBundles();
	}

	protected function tearDown(): void
	{
		$this->tearDownBundles();
	}

	private function cs(?TPage $page = null): TClientScriptManager
	{
		return new TClientScriptManager($page ?? new TPage());
	}

	private function manager(): TAssetBundleManager
	{
		return TAssetBundleManager::getInstance();
	}

	private function configure(array $bundles): TAssetBundleManager
	{
		$manager = new TAssetBundleManager();
		$manager->init(['bundles' => $bundles]);
		return $manager;
	}

	/** Adds a bundle with a base URL, so its URLs are `/b/<id>/<path>`. */
	private function add(string $id, array|string $requires = [], array $scripts = [], array $styles = [], string $position = 'Form'): TAssetBundle
	{
		$bundle = new TAssetBundle();
		$bundle->setID($id);
		$bundle->setBaseUrl('/b/' . $id);
		$bundle->setRequires($requires);
		$bundle->setScripts($scripts);
		$bundle->setStyleSheets($styles);
		$bundle->setPosition($position);
		$this->manager()->addBundle($bundle);
		return $bundle;
	}

	private function render(TClientScriptManager $cs, string $method): string
	{
		$text = new TTextWriter();
		$cs->$method(new THtmlWriter($text));
		return $text->flush();
	}

	private function styleFiles(TClientScriptManager $cs): array
	{
		return array_values(PradoUnit::getProp($cs, '_styleSheetFiles'));
	}

	// ---- registration ----

	public function testRegisterBundleLoadsRequirementsFirst(): void
	{
		$this->add('core', [], ['core.js'], ['core.css']);
		$this->add('charts', 'core', ['charts.js', 'extra.js'], ['charts.css', ['path' => 'print.css', 'media' => 'print']]);
		$cs = $this->cs();
		$cs->registerBundle('charts');
		$this->assertSame(['/b/core/core.js', '/b/charts/charts.js', '/b/charts/extra.js'], $cs->getScriptUrls());
		$this->assertSame(['/b/core/core.css', '/b/charts/charts.css', ['/b/charts/print.css', 'print']], $this->styleFiles($cs));
	}

	public function testSecondRegistrationDoesNothing(): void
	{
		$this->add('core', [], ['core.js']);
		$this->add('a', 'core', ['a.js']);
		$this->add('b', 'core', ['b.js']);
		$cs = $this->cs();
		$cs->registerBundle('a');
		$cs->registerBundle('b');
		$cs->registerBundle('a');
		$this->assertSame(['/b/core/core.js', '/b/a/a.js', '/b/b/b.js'], $cs->getScriptUrls());
	}

	public function testUnknownBundleThrows(): void
	{
		try {
			$this->cs()->registerBundle('missing');
			$this->fail('An unknown bundle was registered');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('assetbundle_unknown', $e->getErrorCode());
		}
	}

	public function testDisabledBundleRegistersNothing(): void
	{
		$this->add('core', [], ['core.js']);
		$off = $this->add('off', 'core', ['off.js'], ['off.css']);
		$off->setEnabled(false);
		$this->add('page', 'off', ['page.js']);
		$cs = $this->cs();
		$cs->registerBundle('off');
		$this->assertSame([], $cs->getScriptUrls());
		$cs->registerBundle('page');
		$this->assertSame(['/b/page/page.js'], $cs->getScriptUrls());
		$this->assertSame([], $this->styleFiles($cs));
	}

	public function testRegistrationIsRecordedForTheOutputCache(): void
	{
		$this->add('core', [], ['core.js']);
		$this->add('charts', 'core', ['charts.js']);
		$page = new TClientScriptManagerBundlesTestPage();
		$cs = $this->cs($page);
		$cs->registerBundle('charts');
		$this->assertContains(['Page.ClientScript', 'registerBundle', ['charts']], $page->actions);

		$replayed = $this->cs();
		foreach ($page->actions as [, $method, $params]) {
			$replayed->$method(...$params);
		}
		$this->assertSame($cs->getScriptUrls(), $replayed->getScriptUrls());
	}

	public function testOutputCacheRecordsTheBundleAndNotItsFiles(): void
	{
		$this->add('core', [], [['path' => 'core.js', 'defer' => true]], ['core.css']);
		$this->add('charts', 'core', [['path' => 'charts.js', 'defer' => true]]);
		$page = new TClientScriptManagerBundlesTestPage();
		$cs = $this->cs($page);
		$cs->registerBundle('charts');
		$cs->registerScriptFile('own', '/own.js');
		$this->assertSame(['registerBundle', 'registerScriptFile'], array_column($page->actions, 1));

		$replayed = $this->cs();
		foreach ($page->actions as [, $method, $params]) {
			$replayed->$method(...$params);
		}
		$this->assertSame($cs->getCallbackScriptList(), $replayed->getCallbackScriptList());
		$this->assertSame($this->styleFiles($cs), $this->styleFiles($replayed));
		$this->assertSame(
			"<script src=\"/b/core/core.js\" defer></script>\n<script src=\"/b/charts/charts.js\" defer></script>\n<script src=\"/own.js\"></script>\n",
			$this->render($replayed, 'renderScriptFilesBegin')
		);
	}

	public function testFailedRegistrationRegistersNothingAndFailsAgain(): void
	{
		$this->add('core', [], ['core.js'], ['core.css']);
		$typo = new TAssetBundle();
		$typo->setID('typo');
		$typo->setFolder($this->bundleFolderPath('nothere'));
		$typo->addScript('a.js');
		$this->manager()->addBundle($typo);
		$this->add('page', ['core', 'typo'], ['page.js']);
		$cs = $this->cs();
		for ($i = 0; $i < 2; $i++) {
			try {
				$cs->registerBundle('page');
				$this->fail('A bundle with a missing folder was registered');
			} catch (TConfigurationException $e) {
				$this->assertSame('assetbundle_folder_invalid', $e->getErrorCode());
			}
			$this->assertSame([], $cs->getScriptUrls());
			$this->assertSame([], $this->styleFiles($cs));
			$this->assertSame([], PradoUnit::getProp($cs, '_registeredBundles'));
		}
	}

	#[DataProvider('modes')]
	public function testMissingFileThrowsInEveryMode(string $mode): void
	{
		Prado::getApplication()->setMode($mode);
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['charts.js' => 'var a;']));
		$bundle->addScript('missing.js');
		$this->manager()->addBundle($bundle);
		try {
			$this->cs()->registerBundle('charts');
			$this->fail('A missing file was registered');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_file_missing', $e->getErrorCode());
		}
	}

	#[DataProvider('modes')]
	public function testQueryAndFragmentOfAPathStayOnTheUrl(string $mode): void
	{
		Prado::getApplication()->setMode($mode);
		$this->_assets->setAppendTimestamp(true);
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['charts.js' => 'var a = 1;', 'charts.css' => 'a { color: red; }']));
		$bundle->setScripts(['charts.js?x=2#main']);
		$bundle->setStyleSheets(['charts.css#top']);
		$this->manager()->addBundle($bundle);
		$cs = $this->cs();
		$cs->registerBundle('charts');
		$name = $mode === TApplicationMode::Debug ? 'charts' : 'charts.min';
		$published = $this->_assets->getPublishedPath($this->bundleFolderPath('charts'));
		$url = $this->_assets->getPublishedUrl($this->bundleFolderPath('charts'));
		$var = $this->_assets->getTimestampVar();
		$script = $url . '/' . $name . '.js?' . $var . '=' . filemtime($published . '/' . $name . '.js') . '&x=2#main';
		$this->assertSame([$script], $cs->getScriptUrls());
		$this->assertSame([$url . '/' . $name . '.css?' . $var . '=' . filemtime($published . '/' . $name . '.css') . '#top'], $this->styleFiles($cs));
		$this->assertSame([['url' => $script, 'timestamp' => $var]], $cs->getCallbackScriptList());
		$this->assertSame([], glob(dirname($published) . '/*.js'));
	}

	public function testTimestampVarIsEncodedAndAnEmptyOneAddsNothing(): void
	{
		$this->_assets->setAppendTimestamp(true);
		$this->_assets->setTimestampVar('t+s');
		$folder = $this->bundleFolder('charts', ['a.js' => 'var a;', 'b.js' => 'var b;']);
		foreach (['one' => 'a.js', 'two' => 'b.js'] as $id => $path) {
			$bundle = new TAssetBundle();
			$bundle->setID($id);
			$bundle->setFolder($folder);
			$bundle->addScript($path);
			$this->manager()->addBundle($bundle);
		}
		$cs = $this->cs();
		$cs->registerBundle('one');
		$this->assertStringContainsString('/a.js?t%2Bs=', $cs->getScriptUrls()[0]);
		$this->assertSame('t+s', $cs->getCallbackScriptList()[0]['timestamp']);
		$this->_assets->setTimestampVar('');
		$cs->registerBundle('two');
		$this->assertStringEndsWith('/b.js', $cs->getScriptUrls()[1]);
		$this->assertSame($cs->getScriptUrls()[1], $cs->getCallbackScriptList()[1]);
	}

	public function testPackageFoldersComeFromTheSubclassHooks(): void
	{
		$cs = new TClientScriptManagerBundlesTestHooks(new TPage());
		$cs->registerPradoScript('prado');
		$cs->registerPradoStyle('jquery-ui');
		$this->assertContains('jquery/jquery.js', $cs->calls);
		$this->assertContains('prado/prado.js', $cs->calls);
		$this->assertContains('jquery-ui/themes/base/jquery-ui.css', $cs->calls);
	}

	public function testScriptPackageNameWithTheStylePrefixThrows(): void
	{
		$this->expectException(TInvalidOperationException::class);
		$this->cs()->registerPradoScript('style:jquery-ui');
	}

	public function testPackageRegisteredInternallyIsRecorded(): void
	{
		$page = new TClientScriptManagerBundlesTestPage();
		$cs = $this->cs($page);
		$cs->registerFocusControl('x');
		$this->assertContains(['Page.ClientScript', 'registerBundle', ['jquery']], $page->actions);
	}

	// ---- packages ----

	/**
	 * The URLs the package system gave before bundles: the files of each package of the
	 * dependency list, in list order, each once.
	 */
	private function packageUrls(TClientScriptManager $cs, array $folders, array $packages, array $list, bool $debug, $minifier): array
	{
		$urls = [];
		foreach ($list as $dependency) {
			foreach ($packages[$dependency] as $file) {
				[$base, $path] = explode('/', $file, 2);
				$folder = Prado::getPathOfNamespace($folders[$base]);
				[$published, $baseUrl] = PradoUnit::invoke($cs, 'getPackagePathUrl', $folder);
				if (!$debug) {
					$path = PradoUnit::invoke($cs, 'minifiedPackageFile', $folder, $published, $path, $minifier);
				}
				$urls[$baseUrl . '/' . $path] = true;
			}
		}
		return array_keys($urls);
	}

	public static function modes(): array
	{
		return [[TApplicationMode::Debug], [TApplicationMode::Normal], [TApplicationMode::Performance]];
	}

	#[DataProvider('modes')]
	public function testEveryScriptPackageKeepsItsUrls(string $mode): void
	{
		Prado::getApplication()->setMode($mode);
		$folders = TClientScriptManager::getPradoScriptsFolders();
		$packages = TClientScriptManager::getPradoPackages();
		$dependencies = TClientScriptManager::getPradoScripts();
		$this->assertGreaterThan(30, count($dependencies));
		foreach ($dependencies as $name => $list) {
			$cs = $this->cs();
			$cs->registerPradoScript($name);
			$expected = $this->packageUrls($cs, $folders, $packages, $list, $mode === TApplicationMode::Debug, TJavaScript::getMinifier());
			$this->assertSame($expected, $cs->getScriptUrls(), $name);
			foreach ($expected as $url) {
				$this->assertFileExists($this->_assets->getBasePath() . substr($url, strlen('/assets')), $name);
			}
		}
	}

	#[DataProvider('modes')]
	public function testEveryStylePackageKeepsItsUrls(string $mode): void
	{
		Prado::getApplication()->setMode($mode);
		$folders = TClientScriptManager::getPradoStylesFolders();
		$packages = TClientScriptManager::getPradoStylePackages();
		$dependencies = TClientScriptManager::getPradoStyles();
		$this->assertGreaterThan(10, count($dependencies));
		foreach ($dependencies as $name => $list) {
			$cs = $this->cs();
			$cs->registerPradoStyle($name);
			$expected = $this->packageUrls($cs, $folders, $packages, $list, $mode === TApplicationMode::Debug, TStyleSheetHelper::getMinifier());
			$this->assertSame($expected, $this->styleFiles($cs), $name);
			$this->assertSame([], $cs->getScriptUrls(), $name);
		}
	}

	public function testHtmlAreaLoadsTinyMceBeforeItsOwnScript(): void
	{
		$cs = $this->cs();
		$cs->registerPradoScript('htmlarea5');
		$urls = $cs->getScriptUrls();
		$this->assertStringEndsWith('/tinymce.js', $urls[count($urls) - 2]);
		$this->assertStringEndsWith('/controls/htmlarea5.js', $urls[count($urls) - 1]);
	}

	public function testPackageNamesKeepTheirExceptions(): void
	{
		$cs = $this->cs();
		foreach (['registerPradoScript' => ['csmanager_pradoscript_invalid', 'idiomorph'], 'registerPradoStyle' => ['csmanager_pradostyle_invalid', 'jquery']] as $method => [$code, $name]) {
			try {
				$cs->$method($name);
				$this->fail($method . ' accepted ' . $name);
			} catch (TInvalidOperationException $e) {
				$this->assertSame($code, $e->getErrorCode());
			}
		}
		$cs->registerBundle('idiomorph');
		$this->assertCount(1, $cs->getScriptUrls());
	}

	public function testScriptAndStylePackageOfOneNameAreSeparate(): void
	{
		$cs = $this->cs();
		$cs->registerBundle('style:highlightjs');
		$this->assertSame([], $cs->getScriptUrls());
		$this->assertCount(1, $this->styleFiles($cs));
		$cs->registerBundle('highlightjs');
		$this->assertCount(2, $cs->getScriptUrls());
	}

	public function testConfigurationMovesAPackageToACdn(): void
	{
		$this->configure(['jquery' => [
			'properties' => ['BaseUrl' => 'https://cdn.example.com/jquery/3.7.1'],
			'scripts' => [['path' => 'jquery.min.js', 'integrity' => 'sha384-abcd']],
		]]);
		$cs = $this->cs();
		$cs->registerPradoScript('validator');
		$urls = $cs->getScriptUrls();
		$this->assertSame('https://cdn.example.com/jquery/3.7.1/jquery.min.js', $urls[0]);
		$this->assertStringEndsWith('/validator/validation3.js', end($urls));
		$html = $this->render($cs, 'renderScriptFilesBegin');
		$this->assertStringContainsString('<script src="https://cdn.example.com/jquery/3.7.1/jquery.min.js" integrity="sha384-abcd" crossorigin="anonymous"></script>', $html);
		$this->assertLessThan(strpos($html, 'validation3.js'), strpos($html, 'jquery.min.js'));
	}

	public function testConfigurationDisablesAPackage(): void
	{
		$this->configure(['tinymce' => ['properties' => ['Enabled' => 'false']]]);
		$cs = $this->cs();
		$cs->registerPradoScript('htmlarea5');
		$this->assertSame([], array_filter($cs->getScriptUrls(), fn ($url) => str_contains($url, 'tinymce')));
		$this->assertStringEndsWith('/controls/htmlarea5.js', $cs->getScriptUrls()[4]);
	}

	// ---- publishing ----

	public function testFolderBundleIsPublishedWhenRegistered(): void
	{
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['js/charts.js' => 'var charts = 1;', 'charts.css' => 'a { color: red; }']));
		$bundle->addScript('js/charts.js');
		$bundle->addStyleSheet('charts.css');
		$this->manager()->addBundle($bundle);
		$this->assertSame([], $this->_assets->getPublished());

		$cs = $this->cs();
		$cs->registerBundle('charts');
		$published = $this->_assets->getPublishedPath($this->bundleFolderPath('charts'));
		$url = $this->_assets->getPublishedUrl($this->bundleFolderPath('charts'));
		$this->assertSame([$url . '/js/charts.js'], $cs->getScriptUrls());
		$this->assertSame([$url . '/charts.css'], $this->styleFiles($cs));
		$this->assertFileExists($published . '/js/charts.js');
	}

	public function testPublishedFilesAreMinifiedOutsideDebugMode(): void
	{
		Prado::getApplication()->setMode(TApplicationMode::Normal);
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['charts.js' => "var charts = 1;\n\n// note\nvar other = 2;\n", 'charts.css' => "a {\n\tcolor: red;\n}\n", 'ready.min.js' => 'var r=1;']));
		$bundle->setScripts(['charts.js', 'ready.min.js']);
		$bundle->addStyleSheet('charts.css');
		$this->manager()->addBundle($bundle);
		$cs = $this->cs();
		$cs->registerBundle('charts');
		$published = $this->_assets->getPublishedPath($this->bundleFolderPath('charts'));
		$url = $this->_assets->getPublishedUrl($this->bundleFolderPath('charts'));
		$this->assertSame([$url . '/charts.min.js', $url . '/ready.min.js'], $cs->getScriptUrls());
		$this->assertSame([$url . '/charts.min.css'], $this->styleFiles($cs));
		$this->assertStringNotContainsString('note', file_get_contents($published . '/charts.min.js'));
		$this->assertFileExists($published . '/charts.min.css');
	}

	public function testBundlesSharingAFolderPublishEveryFileInPerformanceMode(): void
	{
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		$folder = $this->bundleFolder('shared', ['one.js' => 'var one;', 'two.css' => 'a{}', 'notes.txt' => 'x']);
		foreach (['one' => ['*.js', 'one.js', 'addScript'], 'two' => ['*.css', 'two.css', 'addStyleSheet']] as $id => [$only, $file, $adder]) {
			$bundle = new TAssetBundle();
			$bundle->setID($id);
			$bundle->setFolder($folder);
			$bundle->$adder($file);
			$this->manager()->addBundle($bundle);
		}
		$cs = $this->cs();
		$cs->registerBundle('one');
		$cs->registerBundle('two');
		$published = $this->_assets->getPublishedPath($this->bundleFolderPath('shared'));
		$this->assertFileExists($published . '/one.min.js');
		$this->assertFileExists($published . '/two.min.css');
	}

	public function testBundlesWithDifferentFiltersOfOneFolderThrow(): void
	{
		$folder = $this->bundleFolder('shared', ['one.js' => 'var one;', 'two.css' => 'a{}']);
		foreach (['one' => '*.js', 'two' => '*.css'] as $id => $only) {
			$bundle = new TAssetBundle();
			$bundle->setID($id);
			$bundle->setFolder($folder);
			$bundle->setOnly($only);
			$bundle->addScript('one.js');
			$this->manager()->addBundle($bundle);
		}
		try {
			$this->cs()->registerBundle('one');
			$this->fail('Different filters of one folder were published');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_filter_conflict', $e->getErrorCode());
		}
	}

	public function testFilteredFolderPublishesOnlyTheMatches(): void
	{
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['charts.js' => 'var a;', 'secret.txt' => 'x']));
		$bundle->setOnly('*.js');
		$bundle->addScript('charts.js');
		$this->manager()->addBundle($bundle);
		$this->cs()->registerBundle('charts');
		$published = $this->_assets->getPublishedPath($this->bundleFolderPath('charts'));
		$this->assertFileExists($published . '/charts.js');
		$this->assertFileDoesNotExist($published . '/secret.txt');
	}

	public function testAssetMapGivesTheUrl(): void
	{
		$this->_assets->setAssetMap(['charts.js' => 'https://cdn.example.com/charts.js']);
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['charts.js' => 'var a;', 'other.js' => 'var b;']));
		$bundle->setScripts(['charts.js', 'other.js']);
		$this->manager()->addBundle($bundle);
		$cs = $this->cs();
		$cs->registerBundle('charts');
		$urls = $cs->getScriptUrls();
		$this->assertSame('https://cdn.example.com/charts.js', $urls[0]);
		$this->assertStringEndsWith('/other.js', $urls[1]);
	}

	public function testAbsolutePathIsUsedAsGiven(): void
	{
		$this->add('remote', [], ['https://cdn.example.com/a.js', '//cdn.example.com/b.js'], ['https://cdn.example.com/a.css']);
		$cs = $this->cs();
		$cs->registerBundle('remote');
		$this->assertSame(['https://cdn.example.com/a.js', '//cdn.example.com/b.js'], $cs->getScriptUrls());
		$this->assertSame(['https://cdn.example.com/a.css'], $this->styleFiles($cs));
		$this->assertSame([], $this->_assets->getPublished());
	}

	public function testAppendTimestamp(): void
	{
		$this->_assets->setAppendTimestamp(true);
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['charts.js' => 'var a;', 'charts.css' => 'a{}']));
		$bundle->addScript('charts.js');
		$bundle->addStyleSheet('charts.css');
		$this->manager()->addBundle($bundle);
		$this->add('cdn', [], ['cdn.js']);
		$cs = $this->cs();
		$cs->registerBundle('charts');
		$cs->registerBundle('cdn');
		$published = $this->_assets->getPublishedPath($this->bundleFolderPath('charts'));
		$var = $this->_assets->getTimestampVar();
		[$script, $cdn] = $cs->getScriptUrls();
		$this->assertStringEndsWith('/charts.js?' . $var . '=' . filemtime($published . '/charts.js'), $script);
		$this->assertStringEndsWith('/charts.css?' . $var . '=' . filemtime($published . '/charts.css'), $this->styleFiles($cs)[0]);
		$this->assertSame('/b/cdn/cdn.js', $cdn);
		$this->assertSame([['url' => $script, 'timestamp' => $var], '/b/cdn/cdn.js'], $cs->getCallbackScriptList());
	}

	// ---- position ----

	public function testHeadBundleRegisteredAfterTheHeadRendersInTheForm(): void
	{
		$this->add('late', [], ['late.js'], [], 'Head');
		$cs = $this->cs();
		$this->assertSame('', $this->render($cs, 'renderHeadScriptFiles'));
		$cs->registerBundle('late');
		$this->assertSame("<script src=\"/b/late/late.js\"></script>\n", $this->render($cs, 'renderScriptFilesBegin'));
	}

	public function testHeadPackageRegisteredWhileTheFormRendersGoesToTheForm(): void
	{
		$this->manager()->getBundle('jquery')->setPosition('Head');
		$page = new TPage();
		PradoUnit::setProp($page, '_inFormRender', true);
		$cs = $this->cs($page);
		$cs->registerPradoScript('prado');
		$this->assertStringContainsString('jquery.js', $this->render($cs, 'renderScriptFilesBegin'));
	}

	public function testHeadScriptOfThePageIsTheScriptOfTheBundle(): void
	{
		$this->add('lib', [], ['lib.js'], [], 'Head');
		$this->add('user', 'lib', ['user.js']);
		$cs = $this->cs();
		$cs->registerHeadScriptFile('mine', '/b/lib/lib.js', true);
		$cs->registerBundle('user');
		$this->assertSame("<script src=\"/b/lib/lib.js\"></script>\n", $this->render($cs, 'renderHeadScriptFiles'));
		$this->assertSame("<script src=\"/b/user/user.js\"></script>\n", $this->render($cs, 'renderScriptFilesBegin'));
	}

	public function testRenderedScriptKeepsItsAttributes(): void
	{
		$this->add('an', [], [['path' => 'an.js', 'async' => true]], [], 'Head');
		$this->add('dep', 'an', ['dep.js']);
		$cs = $this->cs();
		$cs->registerBundle('an');
		$this->assertSame("<script src=\"/b/an/an.js\" async></script>\n", $this->render($cs, 'renderHeadScriptFiles'));
		$cs->registerBundle('dep');
		$this->assertSame([['url' => '/b/an/an.js', 'async' => true], '/b/dep/dep.js'], $cs->getCallbackScriptList());
	}

	public function testRequirementLosesDeferWhenItsDependentIsRegisteredWithoutIt(): void
	{
		$this->add('base', [], [['path' => 'base.js', 'defer' => true]]);
		$this->add('widget', 'base', [['path' => 'widget.js', 'defer' => true]]);
		$cs = $this->cs();
		$cs->registerScriptFile('own', '/b/widget/widget.js');
		$cs->registerBundle('widget');
		$this->assertSame("<script src=\"/b/widget/widget.js\"></script>\n<script src=\"/b/base/base.js\"></script>\n", $this->render($cs, 'renderScriptFilesBegin'));
	}

	public function testHeadBundleRendersItsRequirementsInTheHead(): void
	{
		$this->add('core', [], ['core.js']);
		$this->add('early', 'core', ['early.js'], [], 'Head');
		$this->add('late', 'core', ['late.js']);
		$cs = $this->cs();
		$cs->registerBundle('late');
		$cs->registerBundle('early');
		$this->assertTrue($cs->getRequiresHead());
		$head = $this->render($cs, 'renderHeadScriptFiles');
		$this->assertSame("<script src=\"/b/core/core.js\"></script>\n<script src=\"/b/early/early.js\"></script>\n", $head);
		$form = $this->render($cs, 'renderScriptFilesBegin');
		$this->assertSame("<script src=\"/b/late/late.js\"></script>\n", $form);
	}

	public function testFormBundleStaysInTheForm(): void
	{
		$this->add('core', [], ['core.js']);
		$cs = $this->cs();
		$cs->registerBundle('core');
		$this->assertSame('', $this->render($cs, 'renderHeadScriptFiles'));
		$this->assertSame("<script src=\"/b/core/core.js\"></script>\n", $this->render($cs, 'renderScriptFilesBegin'));
	}

	// ---- async and defer ----

	public function testUnrequiredScriptKeepsAsyncAndDefer(): void
	{
		$this->add('solo', [], [['path' => 'a.js', 'async' => true], ['path' => 'd.js', 'defer' => true], 'plain.js']);
		$cs = $this->cs();
		$cs->registerBundle('solo');
		$this->assertSame(
			"<script src=\"/b/solo/a.js\" async></script>\n<script src=\"/b/solo/d.js\" defer></script>\n<script src=\"/b/solo/plain.js\"></script>\n",
			$this->render($cs, 'renderScriptFilesBegin')
		);
	}

	public function testRequiredScriptLosesAsyncAndDefer(): void
	{
		$this->add('core', [], [['path' => 'a.js', 'async' => true], ['path' => 'd.js', 'defer' => true]]);
		$this->add('page', 'core', ['page.js']);
		$cs = $this->cs();
		$cs->registerBundle('page');
		$html = $this->render($cs, 'renderScriptFilesBegin');
		$this->assertStringNotContainsString('async', $html);
		$this->assertStringNotContainsString('defer', $html);
	}

	public function testRequiredScriptKeepsDeferWhenItsDependentsAreDeferred(): void
	{
		$this->add('core', [], [['path' => 'core.js', 'defer' => true, 'async' => true]]);
		$this->add('group', 'core');
		$this->add('page', 'group', [['path' => 'page.js', 'defer' => true]]);
		$cs = $this->cs();
		$cs->registerBundle('page');
		$this->assertSame(
			"<script src=\"/b/core/core.js\" defer></script>\n<script src=\"/b/page/page.js\" defer></script>\n",
			$this->render($cs, 'renderScriptFilesBegin')
		);
	}

	public function testLaterDependentRemovesTheAttributes(): void
	{
		$this->add('core', [], [['path' => 'core.js', 'defer' => true]]);
		$this->add('deferred', 'core', [['path' => 'deferred.js', 'defer' => true]]);
		$this->add('plain', 'core', ['plain.js']);
		$cs = $this->cs();
		$cs->registerBundle('core');
		$cs->registerBundle('deferred');
		$cs->registerBundle('plain');
		$cs->registerBundle('core');
		$this->assertSame(
			"<script src=\"/b/core/core.js\"></script>\n<script src=\"/b/deferred/deferred.js\" defer></script>\n<script src=\"/b/plain/plain.js\"></script>\n",
			$this->render($cs, 'renderScriptFilesBegin')
		);
	}

	public function testAsyncDependentKeepsItsRequirementUndeferred(): void
	{
		$this->add('core', [], [['path' => 'core.js', 'defer' => true]]);
		$this->add('page', 'core', [['path' => 'page.js', 'defer' => true, 'async' => true]]);
		$cs = $this->cs();
		$cs->registerBundle('page');
		$this->assertSame(
			"<script src=\"/b/core/core.js\"></script>\n<script src=\"/b/page/page.js\" async defer></script>\n",
			$this->render($cs, 'renderScriptFilesBegin')
		);
	}

	public function testScriptRegisteredWithoutAttributesGainsNone(): void
	{
		$this->add('late', [], [['path' => 'x.js', 'defer' => true]]);
		$cs = $this->cs();
		$cs->registerScriptFile('/b/late/x.js', '/b/late/x.js');
		$cs->registerBundle('late');
		$this->assertSame("<script src=\"/b/late/x.js\"></script>\n", $this->render($cs, 'renderScriptFilesBegin'));
	}

	// ---- integrity ----

	public function testIntegrityOfARemoteFileRenders(): void
	{
		$this->add('remote', [], [['path' => 'https://cdn.example.com/a.js', 'integrity' => 'sha384-aaaa']], [['path' => 'https://cdn.example.com/a.css', 'integrity' => 'sha384-bbbb']]);
		$cs = $this->cs();
		$cs->registerBundle('remote');
		$this->assertSame("<script src=\"https://cdn.example.com/a.js\" integrity=\"sha384-aaaa\" crossorigin=\"anonymous\"></script>\n", $this->render($cs, 'renderScriptFilesBegin'));
		$this->assertStringContainsString('href="https://cdn.example.com/a.css" integrity="sha384-bbbb" crossorigin="anonymous"', $this->render($cs, 'renderStyleSheetFiles'));
	}

	public function testRegisteredIntegrityTakesPrecedence(): void
	{
		TJavaScript::setScriptIntegrity('https://cdn.example.com/a.js', 'sha384-registered');
		TStyleSheetHelper::setStyleIntegrity('https://cdn.example.com/a.css', 'sha384-registeredcss');
		$this->add('remote', [], [['path' => 'https://cdn.example.com/a.js', 'integrity' => 'sha384-aaaa']], [['path' => 'https://cdn.example.com/a.css', 'integrity' => 'sha384-bbbb']]);
		$cs = $this->cs();
		$cs->registerBundle('remote');
		$this->assertStringContainsString('integrity="sha384-registered"', $this->render($cs, 'renderScriptFilesBegin'));
		$this->assertStringContainsString('integrity="sha384-registeredcss"', $this->render($cs, 'renderStyleSheetFiles'));
	}

	public function testRequireIntegrityAppliesToBundleFiles(): void
	{
		TJavaScript::setRequireScriptIntegrity(true);
		$this->add('remote', [], ['https://cdn.example.com/a.js']);
		$cs = $this->cs();
		$cs->registerBundle('remote');
		$this->expectException(TConfigurationException::class);
		$this->render($cs, 'renderScriptFilesBegin');
	}

	// ---- callback lists ----

	public function testCallbackListsCarryTheAttributes(): void
	{
		$this->add('core', [], ['core.js'], ['core.css']);
		$this->add('page', 'core', [
			['path' => 'https://cdn.example.com/a.js', 'integrity' => 'sha384-aaaa', 'defer' => true],
			['path' => 'b.js', 'async' => true],
		], [
			['path' => 'print.css', 'media' => 'print'],
			['path' => 'https://cdn.example.com/a.css', 'integrity' => 'sha384-bbbb'],
		]);
		$cs = $this->cs();
		$cs->registerBundle('page');
		$this->assertSame([
			'/b/core/core.js',
			['url' => 'https://cdn.example.com/a.js', 'integrity' => 'sha384-aaaa', 'defer' => true],
			['url' => '/b/page/b.js', 'async' => true],
		], $cs->getCallbackScriptList());
		$this->assertSame([
			'/b/core/core.css',
			['url' => '/b/page/print.css', 'media' => 'print'],
			['url' => 'https://cdn.example.com/a.css', 'integrity' => 'sha384-bbbb'],
		], $cs->getCallbackStyleSheetList());
		$this->assertSame(['/b/core/core.js', 'https://cdn.example.com/a.js', '/b/page/b.js'], $cs->getScriptUrls());
	}

	public function testCallbackStyleSheetOfTwoKeysHasEveryMedia(): void
	{
		$cs = $this->cs();
		$cs->registerStyleSheetFile('print', '/css/site.css', 'print');
		$cs->registerStyleSheetFile('all', '/css/site.css');
		$cs->registerStyleSheetFile('a', '/css/two.css', 'print');
		$cs->registerStyleSheetFile('b', '/css/two.css', 'screen');
		$cs->registerStyleSheetFile('c', '/css/two.css', 'print');
		$this->assertSame(['/css/site.css', ['url' => '/css/two.css', 'media' => 'print, screen']], $cs->getCallbackStyleSheetList());
	}

	public function testCallbackListsOfPlainRegistrations(): void
	{
		TJavaScript::setScriptIntegrity('https://cdn.example.com/lib.js', 'sha384-lib');
		$cs = $this->cs();
		$cs->registerScriptFile('k', '/js/a.js');
		$cs->registerScriptFile('l', 'https://cdn.example.com/lib.js');
		$cs->registerHeadScriptFile('h', '/js/head.js', true);
		$cs->registerStyleSheetFile('s', '/css/a.css');
		$cs->registerStyleSheetFile('p', '/css/p.css', 'print');
		$this->assertSame([['url' => '/js/head.js', 'async' => true], '/js/a.js', ['url' => 'https://cdn.example.com/lib.js', 'integrity' => 'sha384-lib']], $cs->getCallbackScriptList());
		$this->assertSame(['/css/a.css', ['url' => '/css/p.css', 'media' => 'print']], $cs->getCallbackStyleSheetList());
	}

	public function testCallbackListsRequireIntegrity(): void
	{
		$cs = $this->cs();
		$cs->registerScriptFile('l', 'https://cdn.example.com/lib.js');
		$cs->registerStyleSheetFile('s', 'https://cdn.example.com/lib.css');
		$this->assertSame(['https://cdn.example.com/lib.js'], $cs->getCallbackScriptList());
		TJavaScript::setRequireScriptIntegrity(true);
		TStyleSheetHelper::setRequireStyleIntegrity(true);
		foreach (['getCallbackScriptList' => 'javascript_script_integrity_required', 'getCallbackStyleSheetList' => 'stylesheet_integrity_required'] as $method => $code) {
			try {
				$cs->$method();
				$this->fail($method . ' listed a remote file without integrity');
			} catch (TConfigurationException $e) {
				$this->assertSame($code, $e->getErrorCode());
			}
		}
	}

	// ---- TClientScript ----

	public function testClientScriptControlRegistersItsBundles(): void
	{
		$this->add('core', [], ['core.js']);
		$this->add('charts', 'core', ['charts.js']);
		$this->add('maps', [], ['maps.js']);
		$page = new TPage();
		$control = new TClientScript();
		$this->assertSame('', $control->getBundles());
		$control->setBundles('charts,  maps');
		$page->getControls()->add($control);
		$control->onPreRender(null);
		$this->assertSame(['/b/core/core.js', '/b/charts/charts.js', '/b/maps/maps.js'], $page->getClientScript()->getScriptUrls());
	}
}
