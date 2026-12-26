<?php

namespace Prado\Test\Unit\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Test\Unit\Harness\Traits\TAssetBundleFixtureTrait;
use Prado\Web\TAssetBundle;
use Prado\Web\TAssetBundleFile;
use Prado\Web\TAssetBundleManager;
use Prado\Web\TAssetPosition;

class TAssetBundleTest extends TestCase
{
	use TAssetBundleFixtureTrait;

	protected function tearDown(): void
	{
		$this->tearDownBundles();
	}

	public function testDefaults(): void
	{
		$bundle = new TAssetBundle();
		$this->assertSame('', $bundle->getID());
		$this->assertSame('', $bundle->getFolder());
		$this->assertNull($bundle->getFolderPath());
		$this->assertSame('', $bundle->getBaseUrl());
		$this->assertSame([], $bundle->getRequires());
		$this->assertSame(TAssetPosition::Form, $bundle->getPosition());
		$this->assertNull($bundle->getOnly());
		$this->assertNull($bundle->getExcept());
		$this->assertTrue($bundle->getEnabled());
		$this->assertSame([], $bundle->getScripts());
		$this->assertSame([], $bundle->getStyleSheets());
		$this->assertFalse($bundle->getIsResolved());
	}

	public function testRequiresFromStringAndArray(): void
	{
		$bundle = new TAssetBundle();
		$bundle->setRequires(' jquery, prado  charts ,jquery');
		$this->assertSame(['jquery', 'prado', 'charts'], $bundle->getRequires());
		$bundle->setRequires(['a', '', ' b ']);
		$this->assertSame(['a', 'b'], $bundle->getRequires());
		$bundle->setRequires('');
		$this->assertSame([], $bundle->getRequires());
	}

	public function testFilters(): void
	{
		$bundle = new TAssetBundle();
		$bundle->setOnly('*.js, *.css');
		$bundle->setExcept(['*.map']);
		$this->assertSame(['*.js', '*.css'], $bundle->getOnly());
		$this->assertSame(['*.map'], $bundle->getExcept());
		$bundle->setOnly('');
		$bundle->setExcept(null);
		$this->assertNull($bundle->getOnly());
		$this->assertNull($bundle->getExcept());
		$bundle->setOnly('*.js, *.css,*.js');
		$this->assertSame(['*.js', '*.css'], $bundle->getOnly());
	}

	public function testListOfAnotherTypeThrows(): void
	{
		foreach ([['setRequires', [['jquery']]], ['setOnly', [new \stdClass()]], ['setExcept', new \stdClass()]] as [$method, $value]) {
			try {
				(new TAssetBundle())->$method($value);
				$this->fail($method . ' accepted a nested value');
			} catch (TInvalidDataValueException $e) {
				$this->assertSame('assetbundle_list_invalid', $e->getErrorCode());
			}
		}
	}

	public function testIdPatternRejectsATrailingLineFeed(): void
	{
		$this->assertSame(1, preg_match(TAssetBundle::ID_PATTERN, 'charts'));
		$this->assertSame(0, preg_match(TAssetBundle::ID_PATTERN, "charts\n"));
		$this->assertSame(0, preg_match(TAssetBundle::ID_PATTERN, "style:x\n"));
	}

	public function testPosition(): void
	{
		$bundle = new TAssetBundle();
		$bundle->setPosition('Head');
		$this->assertSame(TAssetPosition::Head, $bundle->getPosition());
		$this->expectException(TInvalidDataValueException::class);
		$bundle->setPosition('Footer');
	}

	public function testEnabled(): void
	{
		$bundle = new TAssetBundle();
		$bundle->setEnabled('false');
		$this->assertFalse($bundle->getEnabled());
	}

	public static function baseUrls(): array
	{
		return [
			['https://cdn.example.com/lib/', 'https://cdn.example.com/lib', 'https://cdn.example.com/lib/a.js'],
			['//cdn.example.com', '//cdn.example.com', '//cdn.example.com/a.js'],
			['/static/lib', '/static/lib', '/static/lib/a.js'],
			['/', '/', '/a.js'],
		];
	}

	#[DataProvider('baseUrls')]
	public function testBaseUrl(string $value, string $stored, string $combined): void
	{
		$bundle = new TAssetBundle();
		$bundle->setBaseUrl($value);
		$this->assertSame($stored, $bundle->getBaseUrl());
		$this->assertSame($combined, $bundle->combineBaseUrl('a.js'));
	}

	public static function invalidBaseUrls(): array
	{
		return [
			['static/lib'], ['javascript:alert(1)'], ['https://'], ['/\\evil.example.com'], ["https://cdn.example.com/a\nb"], ['ftp://example.com/x'],
			['//'], ['///'], ['https://:443'], ['https://@'], ['https://cdn.example.com/lib?v=3'], ['https://cdn.example.com/lib#x'], ['/static?ver=1'],
			['/..'], ['https://cdn.example.com/a/../..'], ['/a/%2e%2e/b'],
		];
	}

	#[DataProvider('invalidBaseUrls')]
	public function testInvalidBaseUrl(string $value): void
	{
		$this->expectException(TInvalidDataValueException::class);
		(new TAssetBundle())->setBaseUrl($value);
	}

	public function testFiles(): void
	{
		$bundle = new TAssetBundle();
		$first = $bundle->addScript('a.js');
		$bundle->addScript(['path' => 'b.js', 'defer' => true]);
		$given = new TAssetBundleFile('c.js');
		$this->assertSame($given, $bundle->addScript($given));
		$this->assertSame([$first->getPath(), 'b.js', 'c.js'], array_map(fn ($file) => $file->getPath(), $bundle->getScripts()));
		$this->assertTrue($bundle->getScripts()[1]->getDefer());

		$bundle->setScripts(['x.js']);
		$this->assertCount(1, $bundle->getScripts());
		$this->assertSame('x.js', $bundle->getScripts()[0]->getPath());

		$bundle->addStyleSheet(['path' => 'print.css', 'media' => 'print']);
		$bundle->setStyleSheets([['path' => 'a.css'], 'b.css']);
		$this->assertSame(['a.css', 'b.css'], array_map(fn ($file) => $file->getPath(), $bundle->getStyleSheets()));
	}

	public function testFilesFromAStringOrOneFile(): void
	{
		$bundle = new TAssetBundle();
		$bundle->setScripts('a.js, b.js');
		$this->assertSame(['a.js', 'b.js'], array_map(fn ($file) => $file->getPath(), $bundle->getScripts()));
		$file = new TAssetBundleFile('c.css');
		$bundle->setStyleSheets($file);
		$this->assertSame([$file], $bundle->getStyleSheets());
	}

	public function testFilesOfAnotherTypeThrow(): void
	{
		foreach ([[null], [7], [new \stdClass()], 7, null] as $value) {
			try {
				(new TAssetBundle())->setScripts($value);
				$this->fail('setScripts accepted ' . get_debug_type($value));
			} catch (TInvalidDataValueException $e) {
				$this->assertSame('assetbundle_file_invalid', $e->getErrorCode());
			}
		}
	}

	public function testInvalidFilePathThrows(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		(new TAssetBundle())->addScript('../x.js');
	}

	public static function setters(): array
	{
		return [
			['setFolder', 'Application'], ['setBaseUrl', '/x'], ['setRequires', 'a'], ['setPosition', 'Head'],
			['setOnly', '*.js'], ['setExcept', '*.map'], ['setEnabled', false], ['setScripts', []],
			['setStyleSheets', []], ['addScript', 'a.js'], ['addStyleSheet', 'a.css'],
		];
	}

	#[DataProvider('setters')]
	public function testResolvedBundleIsFixed(string $method, mixed $value): void
	{
		$bundle = new TAssetBundle();
		$script = $bundle->addScript('a.js');
		$style = $bundle->addStyleSheet('a.css');
		$bundle->markResolved();
		$this->assertTrue($bundle->getIsResolved());
		$this->assertTrue($script->getIsResolved());
		$this->assertTrue($style->getIsResolved());
		try {
			$bundle->$method($value);
			$this->fail('A resolved bundle accepted ' . $method);
		} catch (TInvalidOperationException $e) {
			$this->assertSame('assetbundle_unchangeable', $e->getErrorCode());
		}
	}

	public function testIdIsFixedOnceHeld(): void
	{
		$this->setUpBundles();
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$manager = new TAssetBundleManager();
		$manager->init(null);
		$manager->addBundle($bundle);
		$this->assertSame($manager, $bundle->getManager());
		$this->expectException(TInvalidOperationException::class);
		$bundle->setID('other');
	}

	public function testManagerCannotChange(): void
	{
		$this->setUpBundles();
		$bundle = new TAssetBundle();
		$first = new TAssetBundleManager();
		$bundle->setManager($first);
		$bundle->setManager($first);
		$this->expectException(TInvalidOperationException::class);
		$bundle->setManager(new TAssetBundleManager());
	}

	public function testGetFileUrlPublishesFolder(): void
	{
		$assets = $this->setUpBundles();
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['img/logo.png' => 'png', 'charts.js' => 'var a;']));
		TAssetBundleManager::getInstance()->addBundle($bundle);

		$url = $bundle->getFileUrl('img/logo.png');
		$this->assertStringStartsWith('/assets/', $url);
		$this->assertStringEndsWith('/img/logo.png', $url);
		$this->assertFileExists($assets->getPublishedPath($this->bundleFolderPath('charts')) . '/img/logo.png');
	}

	public function testGetFileUrlWithBaseUrlPublishesNothing(): void
	{
		$assets = $this->setUpBundles();
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['logo.png' => 'png']));
		$bundle->setBaseUrl('https://cdn.example.com/charts');
		$this->assertSame('https://cdn.example.com/charts/logo.png', $bundle->getFileUrl('logo.png'));
		$this->assertSame([], $assets->getPublished());
	}

	public function testGetFileUrlAbsoluteAndMapped(): void
	{
		$assets = $this->setUpBundles();
		$assets->setAssetMap(['logo.png' => 'https://img.example.com/logo.png']);
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['logo.png' => 'png']));
		$this->assertSame('//cdn.example.com/a.png', $bundle->getFileUrl('//cdn.example.com/a.png'));
		$this->assertSame('https://img.example.com/logo.png', $bundle->getFileUrl('logo.png'));
		$this->assertSame([], $assets->getPublished());
	}

	public function testGetFileUrlRejectsTraversal(): void
	{
		$this->setUpBundles();
		$bundle = new TAssetBundle();
		$bundle->setFolder($this->bundleFolder('charts', ['logo.png' => 'png']));
		$this->expectException(TInvalidDataValueException::class);
		$bundle->getFileUrl('../charts/logo.png');
	}

	public function testGetFileUrlKeepsTheQueryOffTheFileSystem(): void
	{
		$assets = $this->setUpBundles();
		$assets->setAssetMap(['mapped.png' => '/static/mapped.png']);
		$bundle = new TAssetBundle();
		$bundle->setID('charts');
		$bundle->setFolder($this->bundleFolder('charts', ['logo.png' => 'png', 'mapped.png' => 'png']));
		$url = $bundle->getFileUrl('logo.png?v=2#top');
		$this->assertStringEndsWith('/logo.png?v=2#top', $url);
		$this->assertSame('/static/mapped.png', $bundle->getFileUrl('mapped.png?v=2'));
		foreach (['logo.png?/../../x', 'logo.png?a=../x', '%2e%2e/x'] as $path) {
			try {
				$bundle->getFileUrl($path);
				$this->fail('getFileUrl accepted ' . $path);
			} catch (TInvalidDataValueException $e) {
				$this->assertSame('assetbundle_path_invalid', $e->getErrorCode());
			}
		}
	}

	public function testGetFileUrlPublishesWithTheFiltersOfADisabledOrUnheldBundle(): void
	{
		$assets = $this->setUpBundles();
		foreach (['disabled', 'unheld'] as $case) {
			$bundle = new TAssetBundle();
			$bundle->setID($case);
			$bundle->setFolder($this->bundleFolder($case, ['app.js' => 'a', 'logo.png' => 'png', 'src/app.ts' => 'secret', 'notes.md' => 'secret']));
			$bundle->setExcept('*.ts, *.md');
			if ($case === 'disabled') {
				$bundle->setEnabled(false);
				TAssetBundleManager::getInstance()->addBundle($bundle);
			}
			$this->assertStringEndsWith('/logo.png', $bundle->getFileUrl('logo.png'));
			$published = $assets->getPublishedPath($this->bundleFolderPath($case));
			$this->assertFileExists($published . '/logo.png');
			$this->assertFileDoesNotExist($published . '/notes.md', $case);
			$this->assertFileDoesNotExist($published . '/src/app.ts', $case);
		}
	}

	public function testGetFileUrlOfAFolderThatIsNoDirectory(): void
	{
		$this->setUpBundles();
		$folder = $this->bundleFolder('charts', ['logo.png' => 'png']);
		foreach ([$this->bundleFolderPath('charts') . '/logo.png', $this->bundleFolderPath('charts') . '/nope'] as $directory) {
			$bundle = new TAssetBundle();
			$bundle->setID('broken');
			$bundle->setFolder($directory);
			try {
				$bundle->getFileUrl('logo.png');
				$this->fail('A folder that is no directory gave a URL');
			} catch (TConfigurationException $e) {
				$this->assertSame('assetbundle_folder_invalid', $e->getErrorCode());
			}
		}
		$this->assertNotSame('', $folder);
	}

	public function testGetFileUrlWithoutSource(): void
	{
		$this->setUpBundles();
		$bundle = new TAssetBundle();
		$bundle->setID('empty');
		try {
			$bundle->getFileUrl('logo.png');
			$this->fail('A bundle without a source gave a URL');
		} catch (TConfigurationException $e) {
			$this->assertSame('assetbundle_source_missing', $e->getErrorCode());
		}
	}
}
