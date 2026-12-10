<?php

/**
 * TTestFaultyStreamWrapper class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\IO;

/**
 * TTestFaultyStreamWrapper is a userspace stream wrapper whose operations report
 * the failures a real resource seldom produces.
 *
 * {@see open()} registers the wrapper and opens a stream on it.  The static
 * {@see $faults} select what each operation reports:
 *
 * | key | operation | value |
 * |---|---|---|
 * | `stat` | `fstat()` | false, so `fstat()` returns false |
 * | `write` | `fwrite()` | the byte count returned; -1 makes `fwrite()` return false |
 * | `tell` | the position after a seek | an int; -1 makes `ftell()` return false |
 * | `truncate` | `ftruncate()` | the result |
 * | `seek` | `fseek()` | the result |
 * | `read` | `fread()` | a string, or false so the read fails |
 *
 * Without a fault each operation works on an in-memory buffer.  {@see reset()}
 * clears the faults and unregisters the wrapper.
 */
class TTestFaultyStreamWrapper
{
	public const PROTOCOL = 'prado-test-faulty';

	/** @var array<string, mixed> The fault for each operation, by key. */
	public static array $faults = [];

	/** @var mixed The stream context PHP assigns. */
	public $context;

	private string $_buffer = '';

	private int $_position = 0;

	/**
	 * Registers the wrapper and opens a stream on it.
	 * @param array<string, mixed> $faults The faults, by key.
	 * @param string $mode The fopen mode.
	 * @return resource The open stream.
	 */
	public static function open(array $faults = [], string $mode = 'r+b')
	{
		self::$faults = $faults;
		if (!in_array(self::PROTOCOL, stream_get_wrappers(), true)) {
			stream_wrapper_register(self::PROTOCOL, self::class);
		}
		return fopen(self::PROTOCOL . '://stream', $mode);
	}

	/**
	 * Clears the faults and unregisters the wrapper.
	 */
	public static function reset(): void
	{
		self::$faults = [];
		if (in_array(self::PROTOCOL, stream_get_wrappers(), true)) {
			stream_wrapper_unregister(self::PROTOCOL);
		}
	}

	public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
	{
		return true;
	}

	public function stream_read(int $count): string|false
	{
		if (array_key_exists('read', self::$faults)) {
			$fault = self::$faults['read'];
			self::$faults['read'] = '';
			return $fault;
		}
		$data = substr($this->_buffer, $this->_position, $count);
		$this->_position += strlen($data);
		return $data;
	}

	public function stream_write(string $data): int
	{
		if (array_key_exists('write', self::$faults)) {
			return self::$faults['write'];
		}
		$this->_buffer = substr_replace($this->_buffer, $data, $this->_position, strlen($data));
		$this->_position += strlen($data);
		return strlen($data);
	}

	public function stream_eof(): bool
	{
		return $this->_position >= strlen($this->_buffer);
	}

	public function stream_seek(int $offset, int $whence): bool
	{
		if (array_key_exists('seek', self::$faults)) {
			return self::$faults['seek'];
		}
		$this->_position = match ($whence) {
			SEEK_CUR => $this->_position + $offset,
			SEEK_END => strlen($this->_buffer) + $offset,
			default => $offset,
		};
		return true;
	}

	public function stream_tell(): int
	{
		return self::$faults['tell'] ?? $this->_position;
	}

	public function stream_stat(): array|false
	{
		if (array_key_exists('stat', self::$faults)) {
			return self::$faults['stat'];
		}
		return ['mode' => 0o100644, 'size' => strlen($this->_buffer)];
	}

	public function stream_truncate(int $size): bool
	{
		if (array_key_exists('truncate', self::$faults)) {
			return self::$faults['truncate'];
		}
		$this->_buffer = str_pad(substr($this->_buffer, 0, $size), $size, "\0");
		return true;
	}

	public function stream_close(): void
	{
	}
}
