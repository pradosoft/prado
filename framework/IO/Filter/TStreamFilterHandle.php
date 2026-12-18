<?php

/**
 * TStreamFilterHandle class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Filter;

use Prado\IO\TStream;
use Prado\TComponent;

/**
 * TStreamFilterHandle class.
 *
 * Wraps the resources that {@see stream_filter_append()}/{@see stream_filter_prepend()} return
 * for a filter attached to a stream, so a caller removes the filter through the handle itself
 * ({@see remove()}) rather than holding the raw resources.  A filter attached with
 * STREAM_FILTER_ALL has two resources, one on the read chain and one on the write chain
 * ({@see TStreamFilter::attachEach()}); the handle removes both.
 *
 * A handle from {@see TStream::appendFilter()}/{@see TStream::prependFilter()} carries the
 * owning stream, so {@see remove()} both detaches the filter and untracks it on that stream.
 * A handle from the static {@see \Prado\IO\Filter\TStreamFilter::append()} has no owner and only
 * detaches the filter.  {@see getResource()} and {@see getResources()} expose the raw resources
 * for {@see stream_get_meta_data()} or direct calls.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TStreamFilterHandle extends TComponent
{
	/** @var array<int, mixed> The raw filter resources, one per filter chain; empty once removed. */
	private array $_filters;

	/** @var string The filter name this handle was attached under. */
	private string $_name;

	/** @var ?TStream The stream tracking this filter, or null for a free-standing handle. */
	private ?TStream $_ownerStream;

	/**
	 * @param mixed $filter The raw filter resource from stream_filter_append/prepend, or a list
	 *   of them, one per filter chain ({@see TStreamFilter::attachEach()}).
	 * @param string $name The filter name.
	 * @param ?TStream $ownerStream The stream tracking this filter, or null.
	 */
	public function __construct(mixed $filter, string $name, ?TStream $ownerStream = null)
	{
		$this->_filters = is_array($filter) ? array_values($filter) : ($filter === null ? [] : [$filter]);
		$this->_name = $name;
		$this->_ownerStream = $ownerStream;
		parent::__construct();
	}

	/**
	 * Returns the raw filter resources.
	 * @return array<int, mixed> The raw filter resources.
	 */
	protected function getResourcesDirect(): array
	{
		return $this->_filters;
	}

	/**
	 * Sets the raw filter resources.
	 * @param array<int, mixed> $value The raw filter resources.
	 */
	protected function setResourcesDirect(array $value): void
	{
		$this->_filters = $value;
	}

	/**
	 * Returns the raw owner stream.
	 * @return ?TStream The raw owner stream, or null.
	 */
	protected function getOwnerStreamDirect(): ?TStream
	{
		return $this->_ownerStream;
	}

	/**
	 * Sets the raw owner stream.
	 * @param ?TStream $value The raw owner stream, or null.
	 */
	protected function setOwnerStreamDirect(?TStream $value): void
	{
		$this->_ownerStream = $value;
	}

	/**
	 * Returns the first raw filter resource for direct use (metadata, manual calls).  For a
	 * filter on both chains it is the read chain's filter; {@see getResources()} returns both.
	 * @return mixed The raw filter resource, or null once removed.
	 */
	public function getResource(): mixed
	{
		return $this->getResourcesDirect()[0] ?? null;
	}

	/**
	 * Returns the raw filter resources, one per filter chain, read chain first.
	 * @return array<int, mixed> The raw filter resources; empty once removed.
	 */
	public function getResources(): array
	{
		return $this->getResourcesDirect();
	}

	/**
	 * Returns the filter name this handle was attached under.
	 * @return string The filter name.
	 */
	public function getName(): string
	{
		return $this->_name;
	}

	/**
	 * Returns the stream this filter is attached to, or null for a handle on a raw resource.
	 * @return ?TStream The stream this filter is attached to, or null.
	 */
	public function getStream(): ?TStream
	{
		return $this->_ownerStream;
	}

	/**
	 * Indicates whether the filter is still attached (a resource is live).
	 * @return bool Whether the filter is active.
	 */
	public function isActive(): bool
	{
		foreach ($this->getResourcesDirect() as $filter) {
			if (is_resource($filter)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Clears this handle's filter references after the owning stream has detached them
	 * ({@see TStream::removeFilter()}), marking the handle inactive.
	 */
	public function markRemoved(): void
	{
		$this->setResourcesDirect([]);
	}

	/**
	 * Detaches each live filter resource ({@see stream_filter_remove()}) without untracking the
	 * filter on its stream.  PHP keeps a filter whose final flush fails attached; that resource
	 * stays on the handle, and the others are cleared.
	 * @return bool Whether every live filter resource was detached.
	 */
	public function removeResources(): bool
	{
		$kept = [];
		foreach ($this->getResourcesDirect() as $filter) {
			if (is_resource($filter) && !@stream_filter_remove($filter)) {
				$kept[] = $filter;
			}
		}
		$this->setResourcesDirect($kept);
		return $kept === [];
	}

	/**
	 * Removes the filter by asking the owning stream to detach it ({@see TStream::removeFilter()}),
	 * which is the source of truth and untracks it there.  A free-standing handle (no owner stream)
	 * detaches the filter itself ({@see removeResources()}).  Every resource of the filter is
	 * removed, so a filter on both chains leaves neither.  The handle becomes inactive; a second
	 * call is a no-op.  PHP keeps a filter whose final flush fails attached; the handle stays
	 * active and this returns false.
	 * @return bool Whether a live filter was removed.
	 */
	public function remove(): bool
	{
		$stream = $this->getStream();
		if ($stream !== null) {
			return $stream->removeFilter($this);
		}
		if (!$this->isActive()) {
			return false;
		}
		return $this->removeResources();
	}
}
