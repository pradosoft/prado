<?php

/**
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Exceptions;

use Prado\Exceptions\TSocketException;
use Prado\Test\Unit\PradoUnit;

/**
 * A TSocketException that reports the sockets extension as absent.
 */
class TSocketExceptionWithoutSockets extends TSocketException
{
	protected function getSocketsLoaded(): bool
	{
		return false;
	}
}

/**
 * Tests the message of {@see TSocketException} without the sockets extension.
 */
class TSocketExceptionTest extends \PHPUnit\Framework\TestCase
{
	public function testWithoutAMessageAndSocketsTheMessageNamesTheCode(): void
	{
		$ex = new TSocketExceptionWithoutSockets(111);
		$this->assertSame('Socket error 111.', $ex->getMessage());
		$this->assertSame('socketexception_error_code', $ex->getErrorCode());
		$this->assertSame(111, $ex->getCode());
	}

	public function testGetSocketsLoadedIsWhetherTheExtensionIsLoaded(): void
	{
		$ex = new TSocketException(0, 'x');
		$this->assertSame(extension_loaded('sockets'), PradoUnit::invoke($ex, 'getSocketsLoaded'));
	}
}
