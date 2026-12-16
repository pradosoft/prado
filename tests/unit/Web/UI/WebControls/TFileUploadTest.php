<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\WebControls\TFileUpload;

class TFileUploadTest extends TestCase
{
	/**
	 * Runs $callback with $_FILES set to $files, and restores $_FILES afterwards.
	 */
	private function postFiles(array $files, callable $callback): void
	{
		$saved = $_FILES;
		$_FILES = $files;
		try {
			$callback();
		} finally {
			$_FILES = $saved;
		}
	}

	public function testMultipleWithASingleScalarFileLoadsOneFile()
	{
		$this->postFiles(['one' => ['name' => 'a.txt', 'type' => 'text/plain', 'size' => 3, 'tmp_name' => '/tmp/a', 'error' => UPLOAD_ERR_OK]], function () {
			$upload = new TFileUpload();
			$upload->setMultiple(true);
			$this->assertTrue($upload->loadPostData('one', []));
			$this->assertTrue($upload->getDataChanged());
			$this->assertCount(1, $upload->getFiles());
			$this->assertSame('a.txt', $upload->getFileName());
		});
	}

	public function testMultipleLoadsEachPostedFile()
	{
		$this->postFiles(['many' => [
			'name' => ['a.txt', 'b.txt'],
			'type' => ['text/plain', 'image/png'],
			'size' => [3, 7],
			'tmp_name' => ['/tmp/a', '/tmp/b'],
			'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_PARTIAL],
		]], function () {
			$upload = new TFileUpload();
			$upload->setMultiple(true);
			$this->assertTrue($upload->loadPostData('many', []));
			$this->assertCount(2, $upload->getFiles());
			$this->assertSame('b.txt', $upload->getFileName(1));
		});
	}
}
