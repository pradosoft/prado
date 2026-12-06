<?php

/**
 * TStdOutWriter class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO;

/**
 * TStdOutWriter class.
 *
 * TStdOutWriter extends TTextWriter to fwrite the buffer to STDOUT when {@see flush}ed.
 * This allows for testing of the Shell output.
 *
 * STDOUT is only defined in the CLI.  When processing a PHP web page, this opens
 * a new handle to 'php://stdout'.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.3.0
 * @deprecated 4.4.0
 */
class TStdOutWriter extends TTextWriter
{
	/** The file path to open a data stream in memory */
	public const STDOUT_URI = 'php://stdout';

	/** @var mixed the Standard Out stream handle */
	private mixed $_stdout = null;

	/**
	 * Closes the StdOut handle when STDOUT is not defined
	 */
	public function __destruct()
	{
		if ($this->_stdout && !defined('STDOUT')) {
			// Only a SAPI other than the CLI leaves STDOUT undefined.
			fclose($this->_stdout); // @codeCoverageIgnore
		}
		parent::__destruct();
	}

	/**
	 * Flushes the content that has been written.
	 * @return string the content being flushed.
	 */
	public function flush()
	{
		$str = parent::flush();

		if (!$this->_stdout) {
			if (!defined('STDOUT')) {
				// Only a SAPI other than the CLI leaves STDOUT undefined.
				$this->_stdout = fopen(TStdOutWriter::STDOUT_URI, 'wb'); // @codeCoverageIgnore
			} else {
				$this->_stdout = STDOUT;
			}
		}

		fwrite($this->_stdout, $str);

		return $str;
	}
}
