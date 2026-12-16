<?php

/**
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Exceptions;

use PHPUnit\Framework\Attributes\DataProvider;
use Prado\Exceptions\TPhpErrorException;

/**
 * Tests for the fatal types of {@see TPhpErrorException::isFatalError()}.
 */
class TPhpErrorExceptionTest extends \PHPUnit\Framework\TestCase
{
	/**
	 * @return array<string, array{int, bool}> the error type and whether PHP stops after it.
	 */
	public static function errorTypeProvider(): array
	{
		return [
			'E_ERROR' => [E_ERROR, true],
			'E_PARSE' => [E_PARSE, true],
			'E_CORE_ERROR' => [E_CORE_ERROR, true],
			'E_COMPILE_ERROR' => [E_COMPILE_ERROR, true],
			// PHP continues after a warning.
			'E_CORE_WARNING' => [E_CORE_WARNING, false],
			'E_COMPILE_WARNING' => [E_COMPILE_WARNING, false],
			'E_WARNING' => [E_WARNING, false],
			'E_NOTICE' => [E_NOTICE, false],
			'E_DEPRECATED' => [E_DEPRECATED, false],
			// Prado::phpErrorHandler() throws for these before PHP stops.
			'E_RECOVERABLE_ERROR' => [E_RECOVERABLE_ERROR, false],
			'E_USER_ERROR' => [E_USER_ERROR, false],
		];
	}

	#[DataProvider('errorTypeProvider')]
	public function testIsFatalErrorByType(int $type, bool $fatal): void
	{
		$error = ['type' => $type, 'message' => 'm', 'file' => __FILE__, 'line' => __LINE__];

		$this->assertSame($fatal, TPhpErrorException::isFatalError($error));
	}
}
