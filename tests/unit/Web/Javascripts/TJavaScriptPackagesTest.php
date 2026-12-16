<?php

/**
 * TJavaScriptPackagesTest
 *
 * Regression tests for the style package manifest `css-packages.php`
 * that {@see \Prado\Web\UI\TClientScriptManager} loads.
 */

namespace Prado\Test\Unit\Web\Javascripts;

use Prado\Prado;
use Prado\Web\UI\TClientScriptManager;

class TJavaScriptPackagesTest extends \PHPUnit\Framework\TestCase
{
	/**
	 * Loads the style manifest.
	 * @return array{array<string,string>, array<string,string[]>, array<string,string[]>}
	 */
	private function loadManifest(): array
	{
		$manifest = include Prado::getFrameworkPath() . DIRECTORY_SEPARATOR . TClientScriptManager::CSS_PACKAGES_FILE;
		$this->assertIsArray($manifest);
		$this->assertCount(3, $manifest);
		return $manifest;
	}

	public function testEveryStylePackageFileExistsInItsFolder(): void
	{
		[$folders, $packages] = $this->loadManifest();
		$this->assertNotEmpty($packages);
		foreach ($packages as $name => $files) {
			$this->assertNotEmpty($files, "Package '$name' lists no files.");
			foreach ($files as $path) {
				[$base, $subPath] = explode('/', $path, 2);
				$this->assertArrayHasKey($base, $folders, "Package '$name' file '$path' has no folder.");
				$dir = Prado::getPathOfNamespace($folders[$base]);
				$this->assertFileExists($dir . DIRECTORY_SEPARATOR . $subPath, "Package '$name' file '$path' is missing.");
			}
		}
	}

	public function testJqueryUiStylePackagesUseTheThemeFileNames(): void
	{
		[, $packages] = $this->loadManifest();
		$this->assertSame(['jquery-ui/themes/base/dialog.css'], $packages['jquery.ui.dialog']);
		$this->assertSame(['jquery-ui/themes/base/core.css'], $packages['jquery.ui.core']);
	}
}
