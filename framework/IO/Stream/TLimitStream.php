<?php

/**
 * TLimitStream class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Stream;

use Psr\Http\Message\StreamInterface;

/**
 * TLimitStream class.
 *
 * Presents a fixed window of an inner stream: reading starts at a byte offset and stops
 * after a byte limit, as if the surrounding bytes were not present.  Positions reported
 * by {@see tell()} are relative to the window start, so a consumer sees an independent
 * stream of the limited length.
 *
 * ```php
 * $whole = TStream::fromString('HEADER<payload>TRAILER');
 * $body  = new TLimitStream($whole, 9, 6);   // 9 bytes starting at offset 6
 * echo (string) $body;                        // "<payload>"
 * ```
 *
 * The constructor places the inner stream at the window start:
 *
 * | Inner stream | Positioning |
 * |---|---|
 * | already at the offset | none |
 * | seekable | seeks to the offset |
 * | not seekable, before the offset | reads and discards up to the offset |
 * | not seekable, past the offset | throws `\RuntimeException` |
 *
 * The offset is absolute in the inner stream, so a window at offset 0 over a seekable
 * stream that has been read starts at byte 0.  A window from the current position passes
 * the inner stream's `tell()` as the offset.
 *
 * The decorator caps reads to the remaining window and reports {@see eof()} at the
 * limit.  Reads and writes pass through to the inner stream.  {@see getReportInnerSize()}
 * flips {@see getSize()} between the window length (default) and the inner stream's full
 * size.  The limit is a read window over existing bytes; {@see TFreeSpaceStream} and
 * {@see TDroppingStream} bound how much can be written.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TLimitStream extends TStreamDecorator
{
	/** @var int The byte offset of the window start within the inner stream. */
	private int $_offset;

	/** @var ?int The window length in bytes, or null for the remainder of the inner stream. */
	private ?int $_limit;

	/** @var bool Whether {@see getSize()} reports the inner stream's full size instead of the window length. Default false. */
	private bool $_reportInnerSize = false;

	/**
	 * @param StreamInterface $stream The inner stream to window.
	 * @param ?int $limit The window length in bytes, or null for the remainder. Default null.
	 * @param int $offset The absolute byte offset of the window start in the inner stream. Default 0.
	 * @param bool $reportInnerSize Whether {@see getSize()} reports the inner stream's full size. Default false.
	 * @throws \InvalidArgumentException When the limit or the offset is negative.
	 * @throws \RuntimeException When the inner stream cannot report its position, or is not
	 *   seekable and stands past the offset.
	 */
	public function __construct(StreamInterface $stream, ?int $limit = null, int $offset = 0, bool $reportInnerSize = false)
	{
		if ($limit !== null && $limit < 0) {
			throw new \InvalidArgumentException('TLimitStream limit cannot be negative');
		}
		if ($offset < 0) {
			throw new \InvalidArgumentException('TLimitStream offset cannot be negative');
		}
		parent::__construct($stream);
		$this->setLimitDirect($limit);
		$this->setOffsetDirect($offset);
		$this->setReportInnerSizeDirect($reportInnerSize);
		$this->positionToOffset();
	}

	//
	// ─── Self-encapsulated raw accessors ─────────────────────────────────────
	//

	/**
	 * Returns the raw window start offset.
	 * @return int The raw window start offset.
	 */
	protected function getOffsetDirect(): int
	{
		return $this->_offset;
	}

	/**
	 * Sets the raw window start offset.
	 * @param int $value The raw window start offset.
	 */
	protected function setOffsetDirect(int $value): void
	{
		$this->_offset = $value;
	}

	/**
	 * Returns the raw window length.
	 * @return ?int The raw window length, or null for the remainder of the inner stream.
	 */
	protected function getLimitDirect(): ?int
	{
		return $this->_limit;
	}

	/**
	 * Sets the raw window length.
	 * @param ?int $value The raw window length, or null for the remainder of the inner stream.
	 */
	protected function setLimitDirect(?int $value): void
	{
		$this->_limit = $value;
	}

	/**
	 * Returns the raw report-inner-size flag.
	 * @return bool The raw report-inner-size flag.
	 */
	protected function getReportInnerSizeDirect(): bool
	{
		return $this->_reportInnerSize;
	}

	/**
	 * Sets the raw report-inner-size flag.
	 * @param bool $value The raw report-inner-size flag.
	 */
	protected function setReportInnerSizeDirect(bool $value): void
	{
		$this->_reportInnerSize = $value;
	}

	/**
	 * Returns whether {@see getSize()} reports the inner stream's full size.
	 * @return bool True when getSize() reports the inner stream's full size, false for the window length.
	 */
	public function getReportInnerSize(): bool
	{
		return $this->getReportInnerSizeDirect();
	}

	/**
	 * Sets whether {@see getSize()} reports the inner stream's full size instead of the window length.
	 * @param bool $value True to report the inner stream's full size.
	 */
	public function setReportInnerSize(bool $value): void
	{
		$this->setReportInnerSizeDirect($value);
	}

	/**
	 * Returns the window length capped by the inner stream size, or the inner stream's full
	 * size when {@see getReportInnerSize()} is set.
	 * @return ?int The size in bytes, or null when the inner size is unknown.
	 */
	public function getSize(): ?int
	{
		if ($this->getReportInnerSizeDirect()) {
			return $this->getStream()->getSize();
		}
		return $this->getWindowSize();
	}

	/**
	 * Returns the window length capped by the inner stream size, whatever
	 * {@see getReportInnerSize()} says.
	 * @return ?int The window length in bytes, or null when the inner size is unknown.
	 */
	protected function getWindowSize(): ?int
	{
		$size = $this->getStream()->getSize();
		if ($size === null) {
			return null;
		}
		$available = max(0, $size - $this->getOffsetDirect());
		return $this->getLimitDirect() === null ? $available : min($this->getLimitDirect(), $available);
	}

	/**
	 * Returns the position relative to the window start.  A window over a non-seekable
	 * stream that ended before the window start is empty and stands at 0.
	 * @return int The position in bytes.
	 */
	public function tell(): int
	{
		return max(0, $this->getStream()->tell() - $this->getOffsetDirect());
	}

	/**
	 * Indicates whether the window is exhausted.
	 * @return bool True at the window limit or the end of the inner stream.
	 */
	public function eof(): bool
	{
		if ($this->getLimitDirect() !== null && $this->tell() >= $this->getLimitDirect()) {
			return true;
		}
		return $this->getStream()->eof();
	}

	/**
	 * Seeks within the window.  SEEK_END is relative to the end of the window
	 * ({@see getWindowSize()}), whatever {@see getReportInnerSize()} says.
	 * @param int $offset The offset relative to the window.
	 * @param int $whence SEEK_SET, SEEK_CUR, or SEEK_END.
	 * @throws \RuntimeException When the whence is unknown, SEEK_END is used on a window of
	 *   unknown size, or the target is before the window start or past the largest offset of
	 *   the inner stream.
	 */
	public function seek(int $offset, int $whence = SEEK_SET): void
	{
		if ($whence === SEEK_END) {
			$size = $this->getWindowSize();
			if ($size === null) {
				throw new \RuntimeException('TLimitStream cannot seek from the end of a window of unknown size');
			}
			$offset = $this->addOffset($offset, $size);
		} elseif ($whence === SEEK_CUR) {
			$offset = $this->addOffset($offset, $this->tell());
		} elseif ($whence !== SEEK_SET) {
			throw new \RuntimeException('TLimitStream cannot seek with unknown whence ' . $whence);
		}
		if ($offset < 0) {
			throw new \RuntimeException('TLimitStream cannot seek before the window start');
		}
		$this->getStream()->seek($this->addOffset($this->getOffsetDirect(), $offset), SEEK_SET);
	}

	/**
	 * Returns $a + $b, or throws when the sum is past `PHP_INT_MAX`; $b is not negative.
	 * @param int $a An offset.
	 * @param int $b A non-negative distance.
	 * @throws \RuntimeException When the sum is past the largest offset of the inner stream.
	 * @return int The sum.
	 */
	private function addOffset(int $a, int $b): int
	{
		if ($a > PHP_INT_MAX - $b) {
			throw new \RuntimeException('TLimitStream cannot seek past the largest offset of its inner stream');
		}
		return $a + $b;
	}

	/**
	 * Reads up to $length bytes, capped by the remaining window.
	 * @param int $length The maximum number of bytes to read.
	 * @return string The bytes read; '' once the window is exhausted.
	 */
	public function read(int $length): string
	{
		if ($this->getLimitDirect() === null) {
			return $this->getStream()->read($length);
		}
		$remaining = $this->getLimitDirect() - $this->tell();
		if ($remaining <= 0) {
			return '';
		}
		return $this->getStream()->read(min($length, $remaining));
	}

	/**
	 * Positions the inner stream at the window start.  A seekable stream seeks there; a
	 * non-seekable stream discards the bytes between its position and the offset.
	 * @throws \RuntimeException When a non-seekable inner stream stands past the offset.
	 */
	private function positionToOffset(): void
	{
		$stream = $this->getStream();
		$offset = $this->getOffsetDirect();
		$current = $stream->tell();
		if ($current === $offset) {
			return;
		}
		if ($stream->isSeekable()) {
			$stream->seek($offset, SEEK_SET);
			return;
		}
		if ($current > $offset) {
			throw new \RuntimeException('TLimitStream cannot move a non-seekable stream back to offset ' . $offset);
		}
		while ($current < $offset && !$stream->eof()) {
			$chunk = $stream->read(min(static::CHUNK_SIZE, $offset - $current));
			if ($chunk === '') {
				break;
			}
			$current += strlen($chunk);
		}
	}
}
