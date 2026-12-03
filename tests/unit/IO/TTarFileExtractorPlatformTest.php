<?php

namespace Prado\Test\Unit\IO;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTarFileExtractor;
use Prado\Test\Unit\PradoUnit;

/**
 * Unit tests for the platform paths of {@see \Prado\IO\TTarFileExtractor}: the Windows
 * path handling selected by {@see TTarFileExtractor::isSystemWindows()}.
 *
 * {@see TTarPlatformTestExtractor} selects the platform the extractor sees.
 */
class TTarFileExtractorPlatformTest extends TestCase
{
	protected function tearDown(): void
	{
		TTarPlatformTestExtractor::$windows = null;
	}

	public function testWindowsHookTranslatesPaths()
	{
		TTarPlatformTestExtractor::$windows = true;
		$extractor = new TTarPlatformTestExtractor('archive.tar');
		self::assertSame('/dir/sub', PradoUnit::invoke($extractor, '_translateWinPath', 'C:\\dir\\sub'));
		self::assertSame('C:/dir/sub', PradoUnit::invoke($extractor, '_translateWinPath', 'C:\\dir\\sub', false));
		self::assertSame('dir/sub', PradoUnit::invoke($extractor, '_translateWinPath', 'dir\\sub'));
	}

	public function testUnixLeavesPathsUnchanged()
	{
		TTarPlatformTestExtractor::$windows = false;
		$extractor = new TTarPlatformTestExtractor('archive.tar');
		self::assertSame('C:\\dir\\sub', PradoUnit::invoke($extractor, '_translateWinPath', 'C:\\dir\\sub'));
	}
}

/**
 * A TTarFileExtractor whose platform is chosen by the test.
 */
class TTarPlatformTestExtractor extends TTarFileExtractor
{
	/** @var ?bool Whether the extractor sees Windows; null uses the real platform. */
	public static ?bool $windows = null;

	protected static function isSystemWindows(): bool
	{
		return self::$windows ?? parent::isSystemWindows();
	}
}
