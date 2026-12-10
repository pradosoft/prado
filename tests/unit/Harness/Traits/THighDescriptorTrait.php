<?php

/**
 * THighDescriptorTrait file.
 *
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\Traits;

/**
 * THighDescriptorTrait fills the low descriptor numbers, so the next stream a test opens has a
 * descriptor at or above `FD_SETSIZE` (1,024), the ceiling of `stream_select()`.
 *
 * {@see padDescriptors()} raises the open-file limit with `posix_setrlimit()` when it is too low
 * and opens `/dev/null` until the descriptors below the ceiling are taken.  It skips the test when
 * posix is missing or the limit cannot be raised.  {@see releaseDescriptors()}, called from
 * `tearDown()`, closes every padding descriptor and restores the limit.
 *
 * ```php
 * use THighDescriptorTrait;
 *
 * protected function tearDown(): void
 * {
 *     $this->releaseDescriptors();
 * }
 * ```
 */
trait THighDescriptorTrait
{
	/** @var resource[] the padding descriptors. */
	private array $_paddingDescriptors = [];

	/** @var ?int the soft open-file limit before {@see padDescriptors()} raised it. */
	private ?int $_priorDescriptorLimit = null;

	/**
	 * Opens padding descriptors so the next stream opened has a descriptor above `FD_SETSIZE`.
	 * @param int $count the number of padding descriptors.
	 */
	protected function padDescriptors(int $count = 1100): void
	{
		if (!function_exists('posix_getrlimit') || !function_exists('posix_setrlimit') || !is_readable('/dev/null')) {
			self::markTestSkipped('Padding descriptors above FD_SETSIZE needs posix and /dev/null.');
		}
		$limits = posix_getrlimit();
		$soft = $limits['soft openfiles'];
		$hard = $limits['hard openfiles'];
		$needed = $count + 256;
		if ($soft !== 'unlimited' && (int) $soft < $needed) {
			if ($hard !== 'unlimited' && (int) $hard < $needed) {
				self::markTestSkipped("The open-file limit ($hard) cannot be raised to $needed.");
			}
			if (!posix_setrlimit(POSIX_RLIMIT_NOFILE, $needed, ($hard === 'unlimited') ? POSIX_RLIMIT_INFINITY : (int) $hard)) {
				self::markTestSkipped("The open-file limit ($soft) cannot be raised to $needed.");
			}
			$this->_priorDescriptorLimit = (int) $soft;
		}
		for ($i = 0; $i < $count; $i++) {
			$this->_paddingDescriptors[] = fopen('/dev/null', 'r');
		}
	}

	/**
	 * Closes the padding descriptors and restores the open-file limit.
	 */
	protected function releaseDescriptors(): void
	{
		foreach ($this->_paddingDescriptors as $descriptor) {
			fclose($descriptor);
		}
		$this->_paddingDescriptors = [];
		if ($this->_priorDescriptorLimit !== null) {
			$hard = posix_getrlimit()['hard openfiles'];
			posix_setrlimit(POSIX_RLIMIT_NOFILE, $this->_priorDescriptorLimit, ($hard === 'unlimited') ? POSIX_RLIMIT_INFINITY : (int) $hard);
			$this->_priorDescriptorLimit = null;
		}
	}
}
