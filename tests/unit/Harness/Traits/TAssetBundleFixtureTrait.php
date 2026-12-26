<?php

/**
 * TAssetBundleFixtureTrait trait file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\Traits;

use Prado\Prado;
use Prado\TApplicationMode;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Javascripts\TJavaScript;
use Prado\Web\Javascripts\TStyleSheetHelper;
use Prado\Web\TAssetBundleManager;
use Prado\Web\TAssetManager;
use Prado\Web\UI\TClientScriptManager;

/**
 * TAssetBundleFixtureTrait gives a test of the asset bundles a real asset manager that
 * publishes into a temporary directory, and source folders in a temporary directory.
 *
 * {@see setUpBundles()} installs the asset manager with the base URL `/assets` and
 * forgets the bundle manager of the application. {@see bundleFolder()} writes a source
 * folder and returns its namespace. {@see tearDownBundles()} restores the application,
 * the aliases, the package caches, and the integrity registries; call it in `tearDown()`.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
trait TAssetBundleFixtureTrait
{
	use TTempDirectoryTrait;

	/** @var ?array the saved state: asset manager, application mode, and static properties by class. */
	private ?array $_bundleSaved = null;

	/** @var string the alias of the fixture source directory. */
	private string $_bundleAlias = '';

	/** @var string the temporary directory that holds `src` and `assets`. */
	private string $_bundleRoot = '';

	/**
	 * Installs the asset manager and resets the bundle manager.
	 * @param string $mode the application mode of the test.
	 * @return TAssetManager the asset manager, not yet initialized options aside from its paths.
	 */
	protected function setUpBundles(string $mode = TApplicationMode::Debug): TAssetManager
	{
		$app = Prado::getApplication();
		$this->_bundleSaved = [
			'assets' => PradoUnit::getProp($app, '_assetManager'),
			'mode' => $app->getMode(),
			'statics' => [
				Prado::class => PradoUnit::snapshotStatic(Prado::class, ['_aliases']),
				TAssetBundleManager::class => PradoUnit::snapshotStatic(TAssetBundleManager::class, ['_instances']),
				TJavaScript::class => PradoUnit::snapshotStatic(TJavaScript::class, ['_scriptIntegrity', '_requireScriptIntegrity']),
				TStyleSheetHelper::class => PradoUnit::snapshotStatic(TStyleSheetHelper::class, ['_styleIntegrity', '_requireStyleIntegrity']),
				TClientScriptManager::class => PradoUnit::snapshotStatic(TClientScriptManager::class, ['_scripts', '_scriptsPackages', '_scriptsFolders', '_styles', '_stylesPackages', '_stylesFolders']),
			],
		];
		$app->setMode($mode);
		$this->_bundleRoot = $this->makeTempDirectory('prado_bundles_');
		mkdir($this->_bundleRoot . '/src');
		mkdir($this->_bundleRoot . '/assets');
		$this->_bundleAlias = 'BundleFixture' . bin2hex(random_bytes(4));
		Prado::setPathOfAlias($this->_bundleAlias, $this->_bundleRoot . '/src');
		Prado::setPathOfAlias($this->_bundleAlias . 'Assets', $this->_bundleRoot . '/assets');
		PradoUnit::setStaticProp(TAssetBundleManager::class, '_instances', null);

		$assets = new TAssetManager();
		$assets->setBasePath($this->_bundleAlias . 'Assets');
		$assets->setBaseUrl('/assets');
		$app->setAssetManager($assets);
		return $assets;
	}

	/**
	 * Writes a source folder below the fixture directory.
	 * @param string $name the folder name; letters and digits.
	 * @param array<string, string> $files the content of each file, by relative path.
	 * @return string the folder in namespace form, for {@see \Prado\Web\TAssetBundle::setFolder()}.
	 */
	protected function bundleFolder(string $name, array $files): string
	{
		foreach ($files as $path => $content) {
			$file = $this->_bundleRoot . '/src/' . $name . '/' . $path;
			if (!is_dir(dirname($file))) {
				mkdir(dirname($file), 0o777, true);
			}
			file_put_contents($file, $content);
		}
		return $this->_bundleAlias . '.' . $name;
	}

	/**
	 * @param string $name the folder name given to {@see bundleFolder()}.
	 * @return string the directory of the source folder.
	 */
	protected function bundleFolderPath(string $name): string
	{
		return $this->_bundleRoot . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . $name;
	}

	/**
	 * Restores the application and the static state, and removes the temporary directories.
	 */
	protected function tearDownBundles(): void
	{
		if ($this->_bundleSaved !== null) {
			$app = Prado::getApplication();
			PradoUnit::setProp($app, '_assetManager', $this->_bundleSaved['assets']);
			$app->setMode($this->_bundleSaved['mode']);
			foreach ($this->_bundleSaved['statics'] as $class => $snapshot) {
				PradoUnit::restoreStatic($class, $snapshot);
			}
			$this->_bundleSaved = null;
		}
		$this->removeTempDirectories();
	}
}
