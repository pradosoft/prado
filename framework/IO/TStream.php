<?php

/**
 * TStream class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO;

use Prado\Exceptions\TIOException;
use Prado\IO\Filter\TStreamFilter;
use Prado\IO\Filter\TStreamFilterHandle;
use Prado\Prado;
use Psr\Http\Message\StreamInterface;

/**
 * TStream class
 *
 * TStream is the universal byte-stream wrapper of the Prado IO layer. It wraps a
 * single PHP stream resource and implements PSR-7's {@see StreamInterface}, so a
 * TStream can be passed to any PSR-7 consumer (Guzzle, Slim, PSR-18 clients).
 *
 * A stream is readable, writable, and seekable according to the mode of the
 * resource it wraps. {@see isReadable()}, {@see isWritable()}, and
 * {@see isSeekable()} report these capabilities. {@see read()} on a non-readable
 * stream and {@see write()} on a non-writable stream throw {@see \RuntimeException},
 * per the PSR-7 contract.  A {@see seek()} past the end behaves as on a file for
 * every seekable stream, memory and temp streams on PHP 8.2 included.
 *
 * Files, memory, temp, and the standard streams are TStream instances over a fixed
 * URI and mode, created through the named constructors {@see fromFile()},
 * {@see fromMemory()}, {@see fromTemp()}, {@see fromString()},
 * {@see fromResource()}, and the {@see for()} coercion.
 *
 * The public surface is PSR-7 (read/write/seek/tell/eof/rewind/isReadable/isWritable/
 * isSeekable/getSize/getContents).  PSR getters double as Prado properties (getSize() →
 * ->Size, getMetadata() → ->Metadata).  PHP-name access aliases (fread/fwrite/fseek/
 * fgets/…) are provided by {@see \Prado\IO\Behaviors\TPhpStreamBehavior} when attached.
 *
 * Self-encapsulation (Uniform Access Principle): capability and filter state is
 * reached through accessors. The protected {@see getReadableDirect()} family are
 * the raw accessors, so subclasses (pipes, sockets) override {@see isReadable()},
 * {@see isWritable()}, and {@see isSeekable()} without disturbing internal logic.
 *
 * Native PHP stream filters attach through {@see appendFilter()},
 * {@see prependFilter()}, and {@see removeFilter()}; compression and transforms
 * (such as zlib.inflate) apply as filters. Attached filters are inspected by name
 * or handle with {@see hasFilter()}, {@see getFilterIndex()}, {@see getFilterHandle()},
 * {@see getFilters()}, and {@see getFilterNames()}.
 *
 * Events ('on' prefix), in addition to those from {@see TResource}. Each is a real
 * method taking a single mixed $param:
 *  - onEndOfFile: at the first read that hits EOF.
 *  - onSeek: after a successful reposition.
 *
 * Dynamic events ('dy' prefix, behavior interception via
 * {@see \Prado\TComponent::callBehaviorsMethod()}):
 * @method string dyRead(string $data, int $length) Filters bytes just read.
 * @method int dyWrite(int $written, string $data) Filters the write byte-count.
 * @method bool dyIsReadable(bool $readable) Vetoes the readable capability; return false to deny.
 * @method bool dyIsWritable(bool $writable) Vetoes the writable capability; return false to deny.
 * @method bool dyIsSeekable(bool $seekable) Vetoes the seekable capability; return false to deny.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TStream extends TResource implements StreamInterface
{
	/**
	 * The most bytes one {@see read()} asks of the resource: 1 MiB.  PHP's `fread()`
	 * allocates the length it is given before it reads, so a larger request is read in
	 * pieces of this size.
	 */
	public const READ_CHUNK_SIZE = 1048576;

	/** @var bool Whether the stream can be read from. */
	private bool $_readable = false;

	/** @var bool Whether the stream can be written to. */
	private bool $_writable = false;

	/** @var bool Whether the stream can be sought. */
	private bool $_seekable = false;

	/** @var ?int Cached size in bytes; null when unknown/invalidated. */
	private ?int $_size = null;

	/** @var ?string The stream URI from metadata, or null. */
	private ?string $_uri = null;

	/** @var array<int, TStreamFilterHandle> Attached filter handles, in stack order (front first). */
	private array $_filters = [];

	/** @var ?int The position past the end of a memory or temp stream, which the resource pointer cannot hold; null when the pointer holds the position. */
	private ?int $_pastEndPosition = null;

	// =========================================================================
	// Resource Lifecycle
	// =========================================================================

	/**
	 * Adopts an open stream resource and derives its capabilities from the mode.
	 * @param mixed $resource An open PHP stream resource.
	 * @param bool $owns Whether this object should close the handle. Default true.
	 */
	public function attachResource(mixed $resource, bool $owns = true): void
	{
		parent::attachResource($resource, $owns);
		$this->detectCapabilities();
	}

	/**
	 * Cloning yields a non-owning view of the same handle (see {@see TResource::__clone()}).
	 * The clone does not adopt the original's filter registrations.
	 */
	public function __clone()
	{
		parent::__clone();
		$this->setFiltersDirect([]);
	}

	/**
	 * Derives readable/writable/seekable from the stream mode and metadata.
	 * A mode containing 'r' or '+' is readable; a mode containing 'w', 'a', 'x',
	 * 'c', or '+' is writable; seekability comes from the stream metadata.
	 */
	protected function detectCapabilities(): void
	{
		$mode = (string) ($this->getMetadata('mode') ?? '');
		$this->setReadableDirect(strpbrk($mode, 'r+') !== false);
		$this->setWritableDirect(strpbrk($mode, 'waxc+') !== false);
		$this->setSeekableDirect((bool) $this->getMetadata('seekable'));
		$uri = $this->getMetadata('uri');
		$this->setURIDirect(is_string($uri) ? $uri : null);
		$this->setSizeDirect(null);
		$this->setPastEndPositionDirect(null);
	}

	/**
	 * Closes the stream and resets capability/filter state.
	 * @return ?bool The close result, or null when nothing was open.
	 */
	public function closeStream(): ?bool
	{
		$result = parent::closeStream();
		$this->resetStreamState();
		return $result;
	}

	/**
	 * Severs the resource and resets capability/filter state.
	 * @return mixed The detached resource, or null.
	 * @see StreamInterface::detach()
	 */
	public function detach(): mixed
	{
		$resource = parent::detach();
		$this->resetStreamState();
		return $resource;
	}

	/**
	 * Clears the cached capabilities, size, URI and filter handles.
	 */
	private function resetStreamState(): void
	{
		$this->setFiltersDirect([]);
		$this->setReadableDirect(false);
		$this->setWritableDirect(false);
		$this->setSeekableDirect(false);
		$this->setSizeDirect(null);
		$this->setURIDirect(null);
		$this->setPastEndPositionDirect(null);
	}

	// =========================================================================
	// Self-encapsulated raw accessors
	// =========================================================================

	/**
	 * Returns the raw readable flag.
	 * @return bool The raw readable flag.
	 */
	protected function getReadableDirect(): bool
	{
		return $this->_readable;
	}

	/**
	 * Sets the raw readable flag.
	 * @param bool $value The raw readable flag.
	 */
	protected function setReadableDirect(bool $value): void
	{
		$this->_readable = $value;
	}

	/**
	 * Returns the raw writable flag.
	 * @return bool The raw writable flag.
	 */
	protected function getWritableDirect(): bool
	{
		return $this->_writable;
	}

	/**
	 * Sets the raw writable flag.
	 * @param bool $value The raw writable flag.
	 */
	protected function setWritableDirect(bool $value): void
	{
		$this->_writable = $value;
	}

	/**
	 * Returns the raw seekable flag.
	 * @return bool The raw seekable flag.
	 */
	protected function getSeekableDirect(): bool
	{
		return $this->_seekable;
	}

	/**
	 * Sets the raw seekable flag.
	 * @param bool $value The raw seekable flag.
	 */
	protected function setSeekableDirect(bool $value): void
	{
		$this->_seekable = $value;
	}

	/**
	 * Returns the raw cached size.
	 * @return ?int The raw cached size.
	 */
	protected function getSizeDirect(): ?int
	{
		return $this->_size;
	}

	/**
	 * Sets the raw cached size.
	 * @param ?int $value The raw cached size.
	 */
	protected function setSizeDirect(?int $value): void
	{
		$this->_size = $value;
	}

	/**
	 * Returns the raw URI.
	 * @return ?string The raw URI.
	 */
	protected function getURIDirect(): ?string
	{
		return $this->_uri;
	}

	/**
	 * Sets the raw URI.
	 * @param ?string $value The raw URI.
	 */
	protected function setURIDirect(?string $value): void
	{
		$this->_uri = $value;
	}

	/**
	 * Returns the raw attached-filter handles, in stack order (front first).
	 * @return array<int, TStreamFilterHandle> The raw filter handles.
	 */
	protected function getFiltersDirect(): array
	{
		return $this->_filters;
	}

	/**
	 * Sets the raw attached-filter handles.
	 * @param array<int, TStreamFilterHandle> $value The raw filter handles.
	 */
	protected function setFiltersDirect(array $value): void
	{
		$this->_filters = $value;
	}

	/**
	 * Returns the raw position past the end of a memory or temp stream.
	 * @return ?int The raw position, or null when the resource pointer holds the position.
	 */
	protected function getPastEndPositionDirect(): ?int
	{
		return $this->_pastEndPosition;
	}

	/**
	 * Sets the raw position past the end of a memory or temp stream.
	 * @param ?int $value The raw position, or null when the resource pointer holds the position.
	 */
	protected function setPastEndPositionDirect(?int $value): void
	{
		$this->_pastEndPosition = $value;
	}

	// =========================================================================
	// PSR-7 StreamInterface
	// =========================================================================

	/**
	 * Reads the whole stream to a string from the beginning.  A read failure propagates, as in
	 * Guzzle on PHP 7.4+; this deviates from PSR-7's "MUST NOT throw" for diagnosability.
	 * @return string The entire stream contents.
	 * @see StreamInterface::__toString()
	 */
	public function __toString(): string
	{
		if ($this->isSeekable()) {
			try {
				$this->seek(0);
			} catch (\Throwable $e) {
				// a behavior may forbid the seek; read from the current position
			}
		}
		return $this->getContents();
	}

	/**
	 * Closes the stream (PSR-7). Use {@see closeStream()} for the boolean result.
	 * @see StreamInterface::close()
	 */
	public function close(): void
	{
		$this->closeStream();
	}

	/**
	 * Returns the size of the stream in bytes.  A regular file, a memory stream, and a temp
	 * stream have a size.  A pipe, a socket, and a device have none: their `fstat()` size
	 * is 0 whatever they hold.
	 * @return ?int The size in bytes, or null when indeterminable.
	 * @see StreamInterface::getSize()
	 */
	public function getSize(): ?int
	{
		$size = $this->getSizeDirect();
		if ($size !== null) {
			return $size;
		}
		$resource = $this->getResourceDirect();
		if (!is_resource($resource)) {
			return null;
		}
		$stat = fstat($resource);
		if ($stat === false || !$this->isRegularFileMode($stat['mode'])) {
			return null;
		}
		$this->setSizeDirect($stat['size']);
		return $stat['size'];
	}

	/**
	 * Indicates whether an `fstat()` mode is that of a regular file, the type whose `fstat()`
	 * size is the byte length.
	 * @param int $mode The `mode` of `fstat()`.
	 * @return bool Whether the file type bits are `S_IFREG`.
	 */
	protected function isRegularFileMode(int $mode): bool
	{
		return ($mode & 0o170000) === 0o100000;
	}

	/**
	 * Returns the current position of the read/write pointer.
	 * @throws \RuntimeException When the position cannot be determined.
	 * @return int The current position of the read/write pointer.
	 * @see StreamInterface::tell()
	 */
	public function tell(): int
	{
		$resource = $this->getResourceDirect();
		if (!is_resource($resource)) {
			throw new \RuntimeException('Cannot tell position of a detached stream');
		}
		$pastEnd = $this->getPastEndPositionDirect();
		if ($pastEnd !== null) {
			return $pastEnd;
		}
		$pos = ftell($resource);
		if ($pos === false) {
			throw new \RuntimeException('Unable to determine stream position');
		}
		return $pos;
	}

	/**
	 * Indicates whether the stream is at end of file.
	 * @return bool Whether the stream is at the end of file.
	 * @see StreamInterface::eof()
	 */
	public function eof(): bool
	{
		$resource = $this->getResourceDirect();
		return !is_resource($resource) || feof($resource);
	}

	/**
	 * Indicates whether the stream is seekable.  A {@see dyIsSeekable} behavior may veto
	 * the capability, forcing it to false.
	 * @return bool Whether the stream is seekable.
	 * @see StreamInterface::isSeekable()
	 */
	public function isSeekable(): bool
	{
		$seekable = $this->getSeekableDirect();
		$seekable = $this->callBehaviorsFilter('dyIsSeekable', $seekable);
		return (bool) $seekable;
	}

	/**
	 * Seeks to a position.  A non-seekable (or behavior-vetoed, see {@see isSeekable()})
	 * or failed seek throws; a successful seek raises {@see onSeek}.  A position past the
	 * end is valid on every seekable stream: the size is unchanged until a {@see write()},
	 * which fills the gap with NUL bytes (see {@see seekPastEnd()}).
	 * @param int $offset The stream offset.
	 * @param int $whence SEEK_SET, SEEK_CUR or SEEK_END.
	 * @throws \RuntimeException When the stream is not seekable or the seek fails.
	 * @see StreamInterface::seek()
	 */
	public function seek(int $offset, int $whence = SEEK_SET): void
	{
		$resource = $this->getResourceDirect();
		if (!$this->isSeekable() || !is_resource($resource)) {
			throw new \RuntimeException('Cannot seek a non-seekable stream');
		}
		$from = $this->getPastEndPositionDirect() ?? ftell($resource);
		$target = $offset;
		if ($whence === SEEK_CUR && $from !== false) {
			// resolved here, as PHP resolves it, so it holds from a past-end position
			$target += $from;
			$whence = SEEK_SET;
		}
		// a wrapper that cannot seek, or a SEEK_END it does not support, warns; the failure is answered below
		if (@fseek($resource, $target, $whence) === 0) {
			$this->setPastEndPositionDirect(null);
		} elseif (!$this->seekPastEnd($resource, $target, $whence, $from)) {
			throw new \RuntimeException('Unable to seek to stream position ' . $offset);
		}
		$this->onSeek($offset);
	}

	/**
	 * Places the position past the end of a memory or temp stream after its seek failed.
	 * PHP 8.2 fails that seek on 'php://memory' and 'php://temp' (PHP bug #52335) and
	 * allows it on a file; PHP 8.3 allows both, so only PHP 8.2 reaches here.  The position
	 * is recorded and the resource pointer moves to the end, so {@see tell()} reports the
	 * position, {@see read()} returns '', and {@see write()} fills the gap with NUL bytes.
	 * A failed PHP 8.2 seek also loses the pointer, so a seek that stays failed returns
	 * the pointer to $from.
	 *
	 * | condition | result |
	 * |---|---|
	 * | not a 'MEMORY' or 'TEMP' stream | false |
	 * | position within the stream, or negative | false, pointer at $from |
	 * | position past the end | recorded, true |
	 * @param mixed $resource The open stream resource.
	 * @param int $offset The stream offset.
	 * @param int $whence SEEK_SET or SEEK_END; a SEEK_CUR is resolved to SEEK_SET first.
	 * @param false|int $from The position before the seek, or false when unknown.
	 * @return bool Whether the position is recorded past the end.
	 */
	protected function seekPastEnd(mixed $resource, int $offset, int $whence, int|false $from): bool
	{
		if (!in_array($this->getMetadata('stream_type'), ['MEMORY', 'TEMP'], true)) {
			return false;
		}
		$stat = fstat($resource);
		if ($stat === false) {
			return false;
		}
		$size = $stat['size'];
		$position = match ($whence) {
			SEEK_SET => $offset,
			SEEK_END => $size + $offset,
			default => -1,
		};
		if ($position > $size && fseek($resource, 0, SEEK_END) === 0) {
			$this->setPastEndPositionDirect($position);
			return true;
		}
		if ($from !== false) {
			fseek($resource, min($from, $size)); // a past-end $from keeps the pointer at the end
		}
		return false;
	}

	/**
	 * Extends a memory or temp stream with NUL bytes to its recorded past-end position and
	 * moves the resource pointer there, so a write lands where a file would put it.  The
	 * stream is not shortened when it has since grown past that position.
	 * @param mixed $resource The open stream resource.
	 * @throws \RuntimeException When the stream cannot be extended or sought.
	 */
	protected function fillPastEndGap(mixed $resource): void
	{
		$position = $this->getPastEndPositionDirect();
		if ($position === null) {
			return;
		}
		$this->setPastEndPositionDirect(null);
		$stat = fstat($resource);
		$size = $stat === false ? 0 : $stat['size'];
		if (($size < $position && !ftruncate($resource, $position)) || fseek($resource, $position) !== 0) {
			$this->onError('write');
			throw new \RuntimeException('Unable to extend the stream to position ' . $position);
		}
	}

	/**
	 * Seeks to the beginning of the stream (PSR-7).
	 * @throws \RuntimeException When the stream is not seekable.
	 * @see StreamInterface::rewind()
	 */
	public function rewind(): void
	{
		$this->seek(0);
	}

	/**
	 * Indicates whether the stream is writable.  A {@see dyIsWritable} behavior may veto
	 * the capability, forcing it to false.
	 * @return bool Whether the stream is writable.
	 * @see StreamInterface::isWritable()
	 */
	public function isWritable(): bool
	{
		$writable = $this->getWritableDirect();
		$writable = $this->callBehaviorsFilter('dyIsWritable', $writable);
		return (bool) $writable;
	}

	/**
	 * Writes data to the stream.
	 * @param string $string The bytes to write.
	 * @throws \RuntimeException When the stream is not writable or the write fails.
	 * @return int The number of bytes written.
	 * @see StreamInterface::write()
	 */
	public function write(string $string): int
	{
		$resource = $this->getResourceDirect();
		if (!$this->isWritable()) {
			throw new \RuntimeException('Cannot write to a non-writable stream');
		}
		if (!is_resource($resource)) {
			throw new \RuntimeException('Cannot write to a detached stream');
		}
		$this->setSizeDirect(null); // size changed; invalidate cache
		$this->fillPastEndGap($resource);
		$written = fwrite($resource, $string);
		if ($written === false) {
			$this->onError('write');
			throw new \RuntimeException('Unable to write to stream');
		}
		$written = $this->callBehaviorsFilter('dyWrite', $written, $string);
		return $written;
	}

	/**
	 * Indicates whether the stream is readable.  A {@see dyIsReadable} behavior may veto
	 * the capability, forcing it to false.
	 * @return bool Whether the stream is readable.
	 * @see StreamInterface::isReadable()
	 */
	public function isReadable(): bool
	{
		$readable = $this->getReadableDirect();
		$readable = $this->callBehaviorsFilter('dyIsReadable', $readable);
		return (bool) $readable;
	}

	/**
	 * Reads up to $length bytes from the stream.  One call reads at most
	 * {@see READ_CHUNK_SIZE} bytes, so a $length taken from untrusted data allocates no more;
	 * PSR-7 lets a read return fewer bytes than asked.
	 * @param int $length The maximum number of bytes to read.
	 * @throws \RuntimeException When the stream is not readable or the read fails.
	 * @return string The bytes read (may be shorter than $length, '' at EOF).
	 * @see StreamInterface::read()
	 */
	public function read(int $length): string
	{
		$resource = $this->getResourceDirect();
		if (!$this->isReadable()) {
			throw new \RuntimeException('Cannot read from a non-readable stream');
		}
		if (!is_resource($resource)) {
			throw new \RuntimeException('Cannot read from a detached stream');
		}
		if ($length < 0) {
			throw new \RuntimeException('Length parameter cannot be negative');
		}
		if ($length === 0) {
			return '';
		}
		$data = @fread($resource, min($length, static::READ_CHUNK_SIZE));   // a failed read notices; false is answered below
		if ($data === false) {
			$this->onError('read');
			throw new \RuntimeException('Unable to read from stream');
		}
		$data = $this->callBehaviorsFilter('dyRead', $data, $length);
		if ($data === '' && feof($resource)) {
			$this->onEndOfFile($length);
		}
		return $data;
	}

	/**
	 * Returns the remaining contents of the stream from the current position.  A failed
	 * read ends the contents.
	 * @throws \RuntimeException When the stream is not readable or is detached.
	 * @return string The remaining contents.
	 * @see StreamInterface::getContents()
	 */
	public function getContents(): string
	{
		$resource = $this->getResourceDirect();
		if (!$this->isReadable()) {
			throw new \RuntimeException('Cannot read from a non-readable stream');
		}
		if (!is_resource($resource)) {
			throw new \RuntimeException('Cannot read from a detached stream');
		}
		// Without an offset, stream_get_contents() returns '' for a failed read, never false.
		return (string) stream_get_contents($resource);
	}

	// =========================================================================
	// Prado property accessors
	// =========================================================================

	/**
	 * Returns the stream URI (the ->URI property).
	 * @return ?string The stream URI, or null.
	 */
	public function getURI(): ?string
	{
		return $this->getURIDirect();
	}

	// =========================================================================
	// Stream filters (native PHP)
	// =========================================================================

	/**
	 * Resolves a filter argument to a registered name and a concrete mode.  A {@see TStreamFilter}
	 * subclass class-string is registered once and replaced by its {@see TStreamFilter::getFilterName()},
	 * and its mode defaults to {@see TStreamFilter::getDefaultMode()}.  A plain filter-name string
	 * passes through unchanged, and its mode defaults to STREAM_FILTER_ALL, which attaches one
	 * filter to the read chain and one to the write chain ({@see TStreamFilter::attachEach()}).
	 * @param string $name A registered filter name or a {@see TStreamFilter} subclass.
	 * @param ?int $mode The requested mode, or null for the default.
	 * @return array{0: string, 1: int} The resolved [name, mode].
	 */
	protected function resolveFilter(string $name, ?int $mode): array
	{
		if (is_a($name, TStreamFilter::class, true)) {
			$name::registerOnce();
			$mode ??= $name::getDefaultMode();
			$name = $name::getFilterName();
		}
		return [$name, $mode ?? STREAM_FILTER_ALL];
	}

	/**
	 * Prepends a filter to this stream ({@see stream_filter_prepend()}).  $name may be a
	 * registered filter name or a {@see TStreamFilter} subclass class-string, which is
	 * auto-registered and supplies its own default mode (see {@see resolveFilter()}).
	 * @param string $name A registered filter name or a {@see TStreamFilter} subclass.
	 * @param ?int $mode STREAM_FILTER_READ, STREAM_FILTER_WRITE or STREAM_FILTER_ALL; null uses the filter's default.
	 * @param mixed $params Optional parameters passed to the filter.
	 * @return mixed The {@see TStreamFilterHandle}, or false when the stream is detached or
	 *   the filter is not attached ({@see TStreamFilter::attach()}).
	 */
	public function prependFilter(string $name, ?int $mode = null, mixed $params = null): mixed
	{
		$resource = $this->getResourceDirect();
		if (!is_resource($resource)) {
			return false;
		}
		[$name, $mode] = $this->resolveFilter($name, $mode);
		$attached = TStreamFilter::attachEach($resource, $name, $mode, $params, true);
		if ($attached === false) {
			return false;
		}
		$handle = Prado::createComponent(TStreamFilterHandle::class, $attached, $name, $this);
		$filters = $this->getFiltersDirect();
		array_unshift($filters, $handle);
		$this->setFiltersDirect($filters);
		return $handle;
	}

	/**
	 * Appends a filter to this stream ({@see stream_filter_append()}).  The returned handle is
	 * retained so it can be passed to {@see removeFilter()}.  $name may be a registered filter
	 * name or a {@see TStreamFilter} subclass class-string, which is auto-registered and
	 * supplies its own default mode (see {@see resolveFilter()}).
	 * @param string $name A registered filter name (e.g. 'zlib.inflate') or a {@see TStreamFilter} subclass.
	 * @param ?int $mode STREAM_FILTER_READ, STREAM_FILTER_WRITE or STREAM_FILTER_ALL; null uses the filter's default.
	 * @param mixed $params Optional parameters passed to the filter.
	 * @return mixed The {@see TStreamFilterHandle}, or false when the stream is detached or
	 *   the filter is not attached ({@see TStreamFilter::attach()}).
	 */
	public function appendFilter(string $name, ?int $mode = null, mixed $params = null): mixed
	{
		$resource = $this->getResourceDirect();
		if (!is_resource($resource)) {
			return false;
		}
		[$name, $mode] = $this->resolveFilter($name, $mode);
		$attached = TStreamFilter::attachEach($resource, $name, $mode, $params);
		if ($attached === false) {
			return false;
		}
		$handle = Prado::createComponent(TStreamFilterHandle::class, $attached, $name, $this);
		$filters = $this->getFiltersDirect();
		$filters[] = $handle;
		$this->setFiltersDirect($filters);
		return $handle;
	}

	/**
	 * Removes an attached filter: detaches it ({@see stream_filter_remove()}) and untracks it.  This
	 * is the source of truth for removal, paired with {@see appendFilter()}/{@see prependFilter()};
	 * {@see TStreamFilterHandle::remove()} routes here.  The filter is identified by
	 * {@see TStreamFilterHandle}, by name (the first filter that bears it), or by raw resource.
	 * Every resource of the filter is removed, so a filter on both chains leaves neither.  PHP
	 * keeps a filter whose final flush fails attached; it stays tracked, its handle stays
	 * active, and this returns false.
	 * @param mixed $filter A {@see TStreamFilterHandle}, a filter name, or a raw filter resource.
	 * @return bool Whether a live filter was detached.
	 */
	public function removeFilter(mixed $filter): bool
	{
		$handle = $this->getFilterHandle($filter);
		if ($handle === null) {
			return false;
		}
		$live = $handle->isActive();
		if ($live && !$handle->removeResources()) {
			return false;
		}
		$handle->markRemoved();
		$this->forgetFilter($handle);
		return $live;
	}

	/**
	 * Untracks a filter without detaching it, by {@see TStreamFilterHandle}, name, or raw
	 * resource.  A filter that is not tracked here is ignored.  {@see removeFilter()} calls this
	 * after detaching; called on its own it only untracks (for a filter detached by other means).
	 * @param mixed $filter A {@see TStreamFilterHandle}, a filter name, or a raw filter resource.
	 */
	public function forgetFilter(mixed $filter): void
	{
		$handle = ($filter instanceof TStreamFilterHandle) ? $filter : $this->getFilterHandle($filter);
		if ($handle === null) {
			return;
		}
		$filters = $this->getFiltersDirect();
		foreach ($filters as $key => $tracked) {
			if ($tracked === $handle) {
				unset($filters[$key]);
				break;
			}
		}
		$this->setFiltersDirect(array_values($filters));
	}

	/**
	 * Returns the tracked {@see TStreamFilterHandle} for a handle, name, or raw resource.
	 * @param mixed $filter A {@see TStreamFilterHandle}, a filter name, or a raw filter resource.
	 * @return ?TStreamFilterHandle The tracked handle, or null when not attached.
	 */
	public function getFilterHandle(mixed $filter): ?TStreamFilterHandle
	{
		$index = $this->getFilterIndex($filter);
		return $index === null ? null : $this->getFiltersDirect()[$index];
	}

	/**
	 * Returns the filter handles attached to this stream, in stack order (front first).
	 * @return array<int, TStreamFilterHandle> The attached filter handles.
	 */
	public function getFilters(): array
	{
		return $this->getFiltersDirect();
	}

	/**
	 * Returns the names of the filters attached to this stream, in stack order.
	 * @return array<int, string> The attached filter names.
	 */
	public function getFilterNames(): array
	{
		return array_map(static fn (TStreamFilterHandle $handle) => $handle->getName(), $this->getFiltersDirect());
	}

	/**
	 * Indicates whether a filter is attached to this stream, by handle, name, or raw resource.
	 * @param mixed $filter A {@see TStreamFilterHandle}, a filter name, or a raw filter resource.
	 * @return bool Whether a matching filter is attached.
	 */
	public function hasFilter(mixed $filter): bool
	{
		return $this->getFilterIndex($filter) !== null;
	}

	/**
	 * Returns the stack position of a filter, by handle, name, or raw resource.  Index 0 is the
	 * front of the stack (the most-recently prepended); a name matches the first such filter, and
	 * a raw resource matches the filter on either chain.
	 * Distinct from the static {@see filterExists()}, which reports whether a filter is
	 * registered in the process.
	 * @param mixed $filter A {@see TStreamFilterHandle}, a filter name, or a raw filter resource.
	 * @return ?int The 0-based position, or null when not attached.
	 */
	public function getFilterIndex(mixed $filter): ?int
	{
		foreach ($this->getFiltersDirect() as $index => $handle) {
			$match = match (true) {
				$filter instanceof TStreamFilterHandle => $handle === $filter,
				is_string($filter) => $handle->getName() === $filter,
				default => is_resource($filter) && in_array($filter, $handle->getResources(), true),
			};
			if ($match) {
				return $index;
			}
		}
		return null;
	}

	/**
	 * Lists the stream filters registered in this PHP process.
	 * @return array The filters registered in this PHP process ({@see stream_get_filters()}).
	 */
	public static function getAvailableFilters(): array
	{
		return stream_get_filters();
	}

	/**
	 * Indicates whether a named stream filter is registered in this process.
	 * @param string $name A filter name.
	 * @return bool Whether the named filter is registered in this process.
	 */
	public static function filterExists(string $name): bool
	{
		return in_array($name, stream_get_filters(), true);
	}

	// =========================================================================
	// Named constructors & coercion
	// =========================================================================

	/**
	 * Coerces a value into a TStream (or returns a StreamInterface unchanged).
	 *  - StreamInterface → returned as-is
	 *  - resource → wrapped (not owned)
	 *  - string/scalar → an in-memory stream containing the value
	 *  - null → an empty temp stream
	 * @param mixed $source The value to coerce.
	 * @throws TIOException When the value cannot be turned into a stream.
	 * @return StreamInterface A stream over the source.
	 */
	public static function for(mixed $source): StreamInterface
	{
		if ($source instanceof StreamInterface) {
			return $source;
		}
		if (is_resource($source)) {
			return self::fromResource($source, false);
		}
		if ($source === null) {
			return self::fromTemp();
		}
		if (is_string($source) || (is_scalar($source) && !is_bool($source)) || (is_object($source) && method_exists($source, '__toString'))) {
			return self::fromString((string) $source);
		}
		throw new TIOException('stream_open_failed', gettype($source), 'for');
	}

	/**
	 * Opens a file or stream-wrapper URI as a TStream.  Any registered wrapper is
	 * honoured (e.g. 'compress.zlib://archive.gz', 'php://filter/...', 'data://...').
	 * @param string $filename The file path or wrapper URI.
	 * @param string $mode The fopen mode. Default 'rb'.
	 * @param bool $useIncludePath Whether to search the include path. Default false.
	 * @param mixed $context An optional stream context.
	 * @throws TIOException When the file/URI cannot be opened.
	 * @return self The opened stream (owned).
	 */
	public static function fromFile(string $filename, string $mode = 'rb', bool $useIncludePath = false, mixed $context = null): self
	{
		// Capture the underlying open error (the reason: permission, missing file) like Guzzle's tryFopen.
		$reason = '';
		set_error_handler(static function (int $errno, string $errstr) use (&$reason): bool {
			$reason = $errstr;
			return true;
		});
		try {
			$resource = $context === null
				? fopen($filename, $mode, $useIncludePath)
				: fopen($filename, $mode, $useIncludePath, $context);
		} finally {
			restore_error_handler();
		}
		if ($resource === false) {
			throw new TIOException('stream_open_failed', $filename, $mode, $reason);
		}
		return Prado::createComponent(self::class, $resource);
	}

	/**
	 * Creates a writable+readable in-memory temp stream containing $data, rewound.
	 * @param string $data The initial contents.
	 * @return self The stream (owned), positioned at the start.
	 */
	public static function fromString(string $data = ''): self
	{
		$stream = self::fromTemp();
		if ($data !== '') {
			$stream->write($data);
			$stream->seek(0);
		}
		return $stream;
	}

	/**
	 * Creates a php://memory stream.
	 * @param string $mode The fopen mode. Default 'r+b'.
	 * @return self The stream (owned).
	 */
	public static function fromMemory(string $mode = 'r+b'): self
	{
		return self::fromFile('php://memory', $mode);
	}

	/**
	 * Creates a php://temp stream that spills to disk past $maxMemoryBytes.
	 * @param int $maxMemoryBytes Bytes kept in memory before spilling. Default 2 MiB.
	 * @return self The stream (owned).
	 */
	public static function fromTemp(int $maxMemoryBytes = 2097152): self
	{
		return self::fromFile('php://temp/maxmemory:' . $maxMemoryBytes, 'r+b');
	}

	/**
	 * Wraps an already-open resource.
	 * @param mixed $resource An open PHP stream resource.
	 * @param bool $owns Whether the new stream should close it. Default false.
	 * @return self The wrapping stream.
	 */
	public static function fromResource(mixed $resource, bool $owns = false): self
	{
		$stream = Prado::createComponent(self::class);
		$stream->attachResource($resource, $owns);
		return $stream;
	}

	/**
	 * Bridges any PSR-7 stream *back* into a native PHP resource, for code and
	 * built-in functions that require a real resource handle.
	 * @param StreamInterface $stream The stream to expose as a resource.
	 * @return resource A native stream resource backed by $stream.
	 */
	public static function asResource(StreamInterface $stream)
	{
		return TStreamResourceWrapper::getResource($stream);
	}

	// =========================================================================
	// Events
	// =========================================================================

	/**
	 * Raised at the first read that reaches end of file.
	 * @param mixed $param The requested read length.
	 */
	public function onEndOfFile(mixed $param): void
	{
		$this->raiseEvent('onEndOfFile', $this, $param);
	}

	/**
	 * Raised after a successful reposition of the stream pointer.
	 * @param mixed $param The seek offset.
	 */
	public function onSeek(mixed $param): void
	{
		$this->raiseEvent('onSeek', $this, $param);
	}

	// =========================================================================
	// Serialization
	// =========================================================================

	/**
	 * Filter handles are PHP resources and cannot be serialized; the capability
	 * cache is meaningless without the (already-zapped) handle.  Exclude both from
	 * {@see \Prado\TComponent::__sleep()}.
	 * @param array &$exprops The properties excluded from serialization.
	 */
	protected function _getZappableSleepProps(&$exprops)
	{
		parent::_getZappableSleepProps($exprops);
		$exprops[] = "\0" . __CLASS__ . "\0_filters";
		$exprops[] = "\0" . __CLASS__ . "\0_readable";
		$exprops[] = "\0" . __CLASS__ . "\0_writable";
		$exprops[] = "\0" . __CLASS__ . "\0_seekable";
		$exprops[] = "\0" . __CLASS__ . "\0_size";
		$exprops[] = "\0" . __CLASS__ . "\0_uri";
		$exprops[] = "\0" . __CLASS__ . "\0_pastEndPosition";
	}
}
