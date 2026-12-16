<?php

/**
 * TTestPumpStream class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\IO;

use Psr\Http\Message\StreamInterface;

/**
 * TTestPumpStream class.
 *
 * TTestPumpStream is a read-only, non-seekable PSR-7 stream of unknown size whose bytes
 * come from a callable, one chunk per call, until it returns false, null, or ''.  It
 * stands in for PRADO 4.4's `TPumpStream`, which PRADO 4.3 does not have, in the tests
 * of an unsized or unrewindable body.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.3.3
 */
class TTestPumpStream implements StreamInterface
{
	/** @var ?\Closure The producer, or null once it is exhausted or the stream is closed. */
	private ?\Closure $_source;

	/** @var string The bytes produced but not yet read. */
	private string $_buffer = '';

	/** @var int The bytes read so far. */
	private int $_position = 0;

	/** @var ?int The size {@see getSize()} reports, or null when it is unknown. */
	private ?int $_size;

	/**
	 * @param callable $source Returns the next chunk, or false, null, or '' at the end.
	 * @param ?int $size The size {@see getSize()} reports, or null when it is unknown.
	 */
	public function __construct(callable $source, ?int $size = null)
	{
		$this->_source = \Closure::fromCallable($source);
		$this->_size = $size;
	}

	/**
	 * Pulls chunks from the producer until the buffer holds the length or the producer ends.
	 * @param int $length The bytes wanted in the buffer.
	 */
	private function fill(int $length): void
	{
		while ($this->_source !== null && strlen($this->_buffer) < $length) {
			$chunk = ($this->_source)();
			if ($chunk === false || $chunk === null || $chunk === '') {
				$this->_source = null;
				break;
			}
			$this->_buffer .= (string) $chunk;
		}
	}

	public function __toString(): string
	{
		return $this->getContents();
	}

	public function close(): void
	{
		$this->_source = null;
		$this->_buffer = '';
	}

	public function detach()
	{
		$this->close();
		return null;
	}

	public function getSize(): ?int
	{
		return $this->_size;
	}

	public function tell(): int
	{
		return $this->_position;
	}

	public function eof(): bool
	{
		return $this->_source === null && $this->_buffer === '';
	}

	public function isSeekable(): bool
	{
		return false;
	}

	public function seek(int $offset, int $whence = SEEK_SET): void
	{
		throw new \RuntimeException('TTestPumpStream is not seekable.');
	}

	public function rewind(): void
	{
		$this->seek(0);
	}

	public function isWritable(): bool
	{
		return false;
	}

	public function write(string $string): int
	{
		throw new \RuntimeException('TTestPumpStream is not writable.');
	}

	public function isReadable(): bool
	{
		return true;
	}

	public function read(int $length): string
	{
		$this->fill($length);
		$data = substr($this->_buffer, 0, $length);
		$this->_buffer = (string) substr($this->_buffer, strlen($data));
		$this->_position += strlen($data);
		return $data;
	}

	public function getContents(): string
	{
		$data = '';
		while (!$this->eof()) {
			$data .= $this->read(8192);
		}
		return $data;
	}

	public function getMetadata(?string $key = null): mixed
	{
		return $key === null ? [] : null;
	}
}
