<?php

/**
 * TCache and cache dependency classes.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Caching;

/**
 * TFileCacheDependency class.
 *
 * TFileCacheDependency performs dependency checking based on the
 * last modification time of the file specified via {@see setFileName FileName}.
 * The dependency is reported as unchanged if and only if the file's
 * last modification time remains unchanged.
 *
 * Each read of the modification time clears PHP's stat cache for the file, so a
 * long-lived process sees a change made by another process.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 3.1.0
 */
class TFileCacheDependency extends TCacheDependency
{
	private $_fileName;
	private $_timestamp;

	/**
	 * Constructor.
	 * @param string $fileName name of the file whose change is to be checked.
	 */
	public function __construct($fileName)
	{
		$this->setFileName($fileName);
		parent::__construct();
	}

	/**
	 * @return string the name of the file whose change is to be checked
	 */
	public function getFileName()
	{
		return $this->_fileName;
	}

	/**
	 * @param string $value the name of the file whose change is to be checked
	 */
	public function setFileName($value)
	{
		$this->_fileName = $value;
		$this->_timestamp = $this->readFileTime($value);
	}

	/**
	 * Reads a file's modification time from the file system. PHP's stat cache is cleared
	 * for the file first, so the read reflects a change made by another process.
	 * @param string $fileName path of the file.
	 * @return false|int the modification time, or `false` when the file cannot be read.
	 * @since 4.3.3
	 */
	protected function readFileTime(string $fileName): false|int
	{
		clearstatcache(true, $fileName);
		return @filemtime($fileName);
	}

	/**
	 * @return int the last modification time of the file
	 */
	public function getTimestamp()
	{
		return $this->_timestamp;
	}

	/**
	 * Performs the actual dependency checking.
	 * This method returns true if the last modification time of the file is changed.
	 * @return bool whether the dependency is changed or not.
	 */
	public function getHasChanged()
	{
		return $this->readFileTime($this->_fileName) !== $this->_timestamp;
	}
}
