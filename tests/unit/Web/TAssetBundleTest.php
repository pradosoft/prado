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
		return [['static/lib'], ['javascript:alert(1)'], ['https://'], ['/\\evil.example.com'], ["https://cdn.example.com/a\nb"], ['ftp://example.com/x']];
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
