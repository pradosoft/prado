<?php

namespace Prado\Test\Unit\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Web\TAssetBundleFile;

class TAssetBundleFileTest extends TestCase
{
	public function testDefaults(): void
	{
		$file = new TAssetBundleFile();
		$this->assertSame('', $file->getPath());
		$this->assertSame('', $file->getFolder());
		$this->assertNull($file->getFolderPath());
		$this->assertNull($file->getIntegrity());
		$this->assertFalse($file->getAsync());
		$this->assertFalse($file->getDefer());
		$this->assertSame('', $file->getMedia());
		$this->assertFalse($file->getIsResolved());
	}

	public function testConstructFromPath(): void
	{
		$file = new TAssetBundleFile('js/charts.js');
		$this->assertSame('js/charts.js', $file->getPath());
		$this->assertFalse($file->getIsAbsolute());
	}

	public function testConstructFromProperties(): void
	{
		$file = new TAssetBundleFile(['path' => 'print.css', 'media' => ' print ', 'Defer' => 'true', 'async' => '1']);
		$this->assertSame('print.css', $file->getPath());
		$this->assertSame('print', $file->getMedia());
		$this->assertTrue($file->getDefer());
		$this->assertTrue($file->getAsync());
	}

	public static function validPaths(): array
	{
		return [
			['charts.js', false],
			['js/vendor/charts.min.js', false],
			['a..b/c.js', false],
			['charts.js?v=2', false],
			['my charts.js', false],
			['https://cdn.example.com/x.js', true],
			['HTTP://cdn.example.com/x.js', true],
			['//cdn.example.com/x.css', true],
			['https://cdn.example.com/x.js?a=../b', true],
		];
	}

	#[DataProvider('validPaths')]
	public function testValidPath(string $path, bool $absolute): void
	{
		$file = new TAssetBundleFile();
		$file->setPath($path);
		$this->assertSame($path, $file->getPath());
		$this->assertSame($absolute, $file->getIsAbsolute());
	}

	public static function invalidPaths(): array
	{
		return [
			'empty' => [''],
			'parent' => ['../secret.js'],
			'parent in the query' => ['charts.js?/../../private.js'],
			'parent in a query value' => ['charts.js?next=../x'],
			'parent in the fragment' => ['charts.js#/../x'],
			'encoded parent' => ['%2e%2e/%2E%2e/other/evil.js'],
			'half encoded parent' => ['sub/.%2e/x.js'],
			'parent with an encoded slash' => ['..%2Fx.js'],
			'parent with an encoded backslash' => ['a%5c..%5cx.js'],
			'url with only a port' => ['https://:443/a.js'],
			'url with only user info' => ['https://@/a.js'],
			'url with a blank host' => ['// /a.js'],
			'only a query' => ['?v=2'],
			'parent with a trailing space' => ['a/.. /x.js'],
			'colon in a later segment' => ['dir/a.js::$DATA'],
			'colon in the first segment' => ['v1:a.js'],
			'inner parent' => ['js/../../secret.js'],
			'trailing parent' => ['js/..'],
			'absolute url parent' => ['https://cdn.example.com/a/../b.js'],
			'backslash' => ['js\\charts.js'],
			'backslash parent' => ['..\\secret.js'],
			'root' => ['/js/charts.js'],
			'javascript' => ['javascript:alert(1)'],
			'data' => ['data:text/javascript,alert(1)'],
			'file' => ['file:///etc/passwd'],
			'ftp' => ['ftp://example.com/x.js'],
			'no host' => ['https:///x.js'],
			'protocol relative no host' => ['///x.js'],
			'newline' => ["a\nb.js"],
			'tab' => ["a\tb.js"],
			'null byte' => ["a\0.js"],
			'query only' => ['?x=1'],
		];
	}

	#[DataProvider('invalidPaths')]
	public function testInvalidPath(string $path): void
	{
		$this->assertFalse(TAssetBundleFile::isValidPath($path));
		$this->expectException(TInvalidDataValueException::class);
		(new TAssetBundleFile())->setPath($path);
	}

	public function testFilePathAndSuffix(): void
	{
		$cases = [
			'js/a.js' => ['js/a.js', ''],
			'js/a.js?v=2' => ['js/a.js', '?v=2'],
			'a.js#main' => ['a.js', '#main'],
			'a.js?v=2#main' => ['a.js', '?v=2#main'],
			'a.js#x?y' => ['a.js', '#x?y'],
		];
		foreach ($cases as $path => $parts) {
			$file = new TAssetBundleFile($path);
			$this->assertSame($parts, [$file->getFilePath(), $file->getPathSuffix()], $path);
			$this->assertSame($parts, TAssetBundleFile::splitPath($path), $path);
		}
	}

	public function testHasParentSegment(): void
	{
		foreach (['..', 'a/../b', 'a?x=..', 'a?/../b', '%2E%2e/a', 'a%2f..%2fb', 'a/.. /b', 'a/.%20./b', '...', 'a/.../b'] as $path) {
			$this->assertTrue(TAssetBundleFile::hasParentSegment($path), $path);
		}
		foreach (['a..b', 'a/..b', 'a/b../c', 'a.js?v=1..2', 'a/./b', 'a b/c'] as $path) {
			$this->assertFalse(TAssetBundleFile::hasParentSegment($path), $path);
		}
	}

	public function testIntegrityOfAnotherTypeThrows(): void
	{
		$this->expectException(\Prado\Exceptions\TInvalidDataTypeException::class);
		(new TAssetBundleFile())->setIntegrity(['sha384-AAAA']);
	}

	public function testFolderPath(): void
	{
		$file = new TAssetBundleFile(['path' => 'a.js', 'folder' => 'Prado\\Web\\Javascripts']);
		$this->assertSame(realpath(__DIR__ . '/../../../framework/Web/Javascripts'), realpath($file->getFolderPath()));
	}

	public function testIntegrity(): void
	{
		$file = new TAssetBundleFile();
		$file->setIntegrity('sha384-oqVuAfXRKap7fdgcCY5uykM6+R9GqQ8K/uxy9rx7HNQlGYl1kPzQho1wx4JwY8wC');
		$this->assertStringStartsWith('sha384-', $file->getIntegrity());
		$file->setIntegrity('sha256-abc= sha512-def==');
		$this->assertSame('sha256-abc= sha512-def==', $file->getIntegrity());
		$file->setIntegrity('');
		$this->assertNull($file->getIntegrity());
		$file->setIntegrity(null);
		$this->assertNull($file->getIntegrity());
	}

	public static function invalidIntegrities(): array
	{
		return [['md5-abc'], ['sha384'], ['sha384-'], ['sha384-a b'], ['sha384-abc" onload="x'], ['abc']];
	}

	#[DataProvider('invalidIntegrities')]
	public function testInvalidIntegrity(string $value): void
	{
		$this->expectException(TInvalidDataValueException::class);
		(new TAssetBundleFile())->setIntegrity($value);
	}

	public static function setters(): array
	{
		return [['Path', 'b.js'], ['Folder', 'Application'], ['Integrity', 'sha256-abc='], ['Async', true], ['Defer', true], ['Media', 'print']];
	}

	#[DataProvider('setters')]
	public function testResolvedFileIsFixed(string $property, mixed $value): void
	{
		$file = new TAssetBundleFile('a.js');
		$file->markResolved();
		$this->assertTrue($file->getIsResolved());
		try {
			$file->{'set' . $property}($value);
			$this->fail('A resolved file accepted ' . $property);
		} catch (TInvalidOperationException $e) {
			$this->assertSame('assetbundle_unchangeable', $e->getErrorCode());
			$this->assertStringContainsString('TAssetBundleFile.' . $property, $e->getMessage());
		}
	}
}
