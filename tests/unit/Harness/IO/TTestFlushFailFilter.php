<?php

/**
 * TTestFlushFailFilter class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\IO;

use Prado\IO\Filter\TStreamFilter;

/**
 * TTestFlushFailFilter is a {@see TStreamFilter} that passes data through and fails its
 * final flush.
 *
 * {@see stream_filter_remove()} flushes a filter before it detaches it.  When the flush
 * returns PSFS_ERR_FATAL, PHP warns and keeps the filter attached, so a test uses this
 * filter to drive the failure path of a filter removal.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TTestFlushFailFilter extends TStreamFilter
{
	/**
	 * Returns the name this filter registers under.
	 * @return string The filter name.
	 */
	public static function getFilterName(): string
	{
		return 'prado.test.flushfail';
	}

	/**
	 * Fails the closing flush and passes other data through.
	 * @param mixed $in The input bucket brigade.
	 * @param mixed $out The output bucket brigade.
	 * @param int &$consumed The running count of consumed bytes.
	 * @param bool $closing Whether the stream is closing.
	 * @return int PSFS_ERR_FATAL when closing, otherwise the base result.
	 */
	public function filter($in, $out, &$consumed, bool $closing): int
	{
		if ($closing) {
			return PSFS_ERR_FATAL;
		}
		return parent::filter($in, $out, $consumed, $closing);
	}

	/**
	 * Passes the bucket through unchanged.
	 * @param object $bucket The bucket.
	 * @param bool $closing Whether the stream is closing.
	 * @return int PSFS_PASS_ON.
	 */
	protected function convert(object $bucket, bool $closing): int
	{
		return PSFS_PASS_ON;
	}
}
