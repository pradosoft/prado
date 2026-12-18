<?php

/**
 * TStreamFilter class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Filter;

use Prado\Exceptions\TIOException;
use Prado\IO\TStream;

/**
 * TStreamFilter class.
 *
 * Serves as the abstract base for custom PHP stream filters, extending the native
 * {@see \php_user_filter}.  It handles the bucket-processing loop so a subclass only
 * implements {@see convert()} to transform the data (for example compression or
 * encoding).  Register the subclass once with {@see register()}, then attach it to
 * any stream with {@see append()}/{@see prepend()} or via
 * {@see \Prado\IO\TStream::appendFilter()}.
 *
 * A subclass names itself by overriding {@see getFilterName()}:
 * ```php
 * class TRot13Filter extends TStreamFilter
 * {
 *     public static function getFilterName(): string { return 'prado.rot13'; }
 *     protected function convert(object $bucket, bool $closing): int
 *     {
 *         $bucket->data = str_rot13($bucket->data);
 *         return PSFS_PASS_ON;
 *     }
 * }
 * TRot13Filter::registerOnce();
 * $stream->appendFilter('prado.rot13', STREAM_FILTER_WRITE);
 * ```
 *
 * PHP cannot tell which class a filter name belongs to, so TStreamFilter keeps the class each
 * name was registered to by {@see register()}.  {@see registerOnce()} uses it:
 *
 * | The name | registerOnce() |
 * |---|---|
 * | is not registered | registers it to the class |
 * | is registered to the class or a subclass of it | returns |
 * | is registered to another class, or outside {@see register()} | throws a {@see TIOException} |
 *
 * A subclass overrides a filter by registering under its name first.  A subclass that keeps
 * its parent's name and is not meant to override it registers under a name of its own.
 *
 * A subclass sets itself up in {@see create()}, which may throw to refuse its parameters.
 * {@see onCreate()} turns the exception into the false PHP acts on, so the filter is not
 * attached, and {@see attach()} rethrows it.  A subclass that overrides `onCreate()`
 * itself must not throw from it: PHP leaves such a filter on the stream, never set up,
 * with no handle to remove it.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 * @see https://www.php.net/manual/en/class.php-user-filter.php
 */
abstract class TStreamFilter extends \php_user_filter
{
	/** @var ?\Throwable The exception {@see create()} threw in the last {@see onCreate()}, for {@see attach()} to rethrow. */
	private static ?\Throwable $_refusal = null;

	/** @var array<string, class-string<TStreamFilter>> The class each name was registered to by {@see register()}. */
	private static array $_registeredClasses = [];

	/**
	 * Returns the name this filter registers under.  Subclasses override it.
	 * @return string The filter name (e.g. 'prado.rot13').
	 */
	public static function getFilterName(): string
	{
		return '';
	}

	/**
	 * Returns the default attach mode for this filter.
	 * @return int STREAM_FILTER_READ, STREAM_FILTER_WRITE, or STREAM_FILTER_ALL.
	 */
	public static function getDefaultMode(): int
	{
		return STREAM_FILTER_ALL;
	}

	/**
	 * Registers the filter class under a name (idempotent guard is {@see registerOnce()}).
	 * @param ?string $name The filter name; null uses {@see getFilterName()}.
	 * @throws TIOException When the name is empty, already registered, or registration fails.
	 */
	public static function register(?string $name = null): void
	{
		$name ??= static::getFilterName();
		if ($name === '') {
			throw new TIOException('streamfilter_registration_failed', '(empty)', static::class);
		}
		if (in_array($name, stream_get_filters(), true)) {
			throw new TIOException('streamfilter_already_registered', $name);
		}
		if (!stream_filter_register($name, static::class)) {
			// stream_filter_register() fails only for a name stream_get_filters() lists, which the check above rejects.
			throw new TIOException('streamfilter_registration_failed', $name, static::class); // @codeCoverageIgnore
		}
		self::$_registeredClasses[$name] = static::class;
	}

	/**
	 * Registers the filter unless the name is already registered to this class or a subclass.
	 * An empty name registers nothing.
	 * @param ?string $name The filter name; null uses {@see getFilterName()}.
	 * @throws TIOException When the name is registered to another class, or outside {@see register()}.
	 */
	public static function registerOnce(?string $name = null): void
	{
		$name ??= static::getFilterName();
		if ($name === '') {
			return;
		}
		if (!in_array($name, stream_get_filters(), true)) {
			static::register($name);
			return;
		}
		$holder = static::getRegisteredClass($name);
		if ($holder === null || !is_a($holder, static::class, true)) {
			throw new TIOException('streamfilter_name_held', $name, $holder ?? 'a filter registered outside TStreamFilter::register()', static::class);
		}
	}

	/**
	 * Returns the class a filter name was registered to by {@see register()}.
	 * @param ?string $name The filter name; null uses {@see getFilterName()}.
	 * @return ?string The class, or null when {@see register()} did not register the name.
	 */
	public static function getRegisteredClass(?string $name = null): ?string
	{
		return self::$_registeredClasses[$name ?? static::getFilterName()] ?? null;
	}

	/**
	 * Indicates whether a filter name is registered in this process ({@see stream_get_filters()}).
	 * The answer is about the name, whichever class holds it; {@see getRegisteredClass()} names
	 * the class.
	 * @param ?string $name The filter name; null uses {@see getFilterName()}.
	 * @return bool Whether the name is registered.
	 */
	public static function isRegistered(?string $name = null): bool
	{
		return in_array($name ?? static::getFilterName(), stream_get_filters(), true);
	}

	/**
	 * Attaches a registered filter to a stream resource with {@see stream_filter_append()} or
	 * {@see stream_filter_prepend()}.  PHP reports every failure of these functions with a
	 * warning, which is not raised; the return value reports the failure.
	 *
	 * | PHP result | Result |
	 * |---|---|
	 * | the filter resource | the filter resource |
	 * | false: the filter is not registered or its `onCreate()` fails | false |
	 * | false: the filter's {@see create()} throws | the exception is rethrown; the filter is not attached |
	 * | a `zlib.*` or `bzip2.*` filter refuses a parameter | false; the stream is not touched |
	 *
	 * PHP attaches a `zlib.*` or `bzip2.*` filter with its default for a refused parameter and
	 * warns.  Removing that filter flushes it, which puts its end block into the stream.  So
	 * `attach()` first appends such a filter with parameters to a throwaway memory stream, and
	 * attaches it to $resource only when PHP accepts the parameters there.
	 * @param resource $resource The stream resource.
	 * @param string $name The registered filter name.
	 * @param int $mode STREAM_FILTER_READ, STREAM_FILTER_WRITE or STREAM_FILTER_ALL.
	 * @param mixed $params Optional parameters passed to the filter.
	 * @param bool $prepend Whether to prepend the filter. Default false, which appends it.
	 * @throws \Throwable The exception the filter's {@see create()} threw.
	 * @return false|resource The filter resource, or false when the filter is not attached.
	 */
	public static function attach($resource, string $name, int $mode, mixed $params = null, bool $prepend = false): mixed
	{
		if ($params !== null && self::refusesParameters($name, $mode, $params)) {
			return false;
		}
		self::$_refusal = null;
		try {
			$filter = self::callFilterFunction($prepend ? 'stream_filter_prepend' : 'stream_filter_append', $resource, $name, $mode, $params);
		} finally {
			$refusal = self::takeRefusal();
		}
		if ($refusal !== null) {
			throw $refusal;
		}
		return $filter;
	}

	/**
	 * Attaches a registered filter to each filter chain that $mode names, with {@see attach()}.
	 * For STREAM_FILTER_ALL, PHP puts one filter on the read chain and one on the write chain
	 * and returns only the write filter's resource.  This attaches a STREAM_FILTER_READ filter,
	 * then a STREAM_FILTER_WRITE filter, and returns both resources, so both can be removed.
	 *
	 * | $mode | Filters attached |
	 * |---|---|
	 * | STREAM_FILTER_READ | one, on the read chain |
	 * | STREAM_FILTER_WRITE | one, on the write chain |
	 * | STREAM_FILTER_ALL | two: read chain, then write chain |
	 *
	 * When a filter is not attached, the filters attached before it are removed.
	 * @param resource $resource The stream resource.
	 * @param string $name The registered filter name.
	 * @param int $mode STREAM_FILTER_READ, STREAM_FILTER_WRITE or STREAM_FILTER_ALL.
	 * @param mixed $params Optional parameters passed to the filter.
	 * @param bool $prepend Whether to prepend the filters. Default false, which appends them.
	 * @throws \Throwable The exception the filter's {@see create()} threw.
	 * @return array<int, resource>|false The filter resources, read chain first, or false when
	 *   the filter is not attached.
	 */
	public static function attachEach($resource, string $name, int $mode, mixed $params = null, bool $prepend = false): array|false
	{
		$modes = $mode === STREAM_FILTER_ALL ? [STREAM_FILTER_READ, STREAM_FILTER_WRITE] : [$mode];
		$filters = [];
		try {
			foreach ($modes as $chainMode) {
				$filter = self::attach($resource, $name, $chainMode, $params, $prepend);
				if ($filter === false) {
					self::removeEach($filters);
					return false;
				}
				$filters[] = $filter;
			}
		} catch (\Throwable $e) {
			self::removeEach($filters);
			throw $e;
		}
		return $filters;
	}

	/**
	 * Removes the filters {@see attachEach()} attached before one of its filters failed.
	 * @param array<int, resource> $filters The filter resources.
	 */
	private static function removeEach(array $filters): void
	{
		foreach ($filters as $filter) {
			@stream_filter_remove($filter);
		}
	}

	/**
	 * Appends the filter to a stream ({@see stream_filter_append()}).  When $stream is a
	 * {@see TStream}, this registers the filter and delegates to {@see TStream::appendFilter()},
	 * so the returned handle is owned by and tracked on that stream; a raw resource yields an
	 * owner-less handle.
	 * @param resource|TStream $stream The target stream resource or {@see TStream}.
	 * @param ?string $name The filter name; null uses {@see getFilterName()}.
	 * @param ?int $mode The attach mode; null uses {@see getDefaultMode()}.
	 * @param mixed $params Optional parameters passed to {@see onCreate()}.
	 * @return mixed A {@see TStreamFilterHandle} (owned when $stream is a TStream), or false
	 *   when the filter is not attached ({@see attach()}).
	 */
	public static function append($stream, ?string $name = null, ?int $mode = null, mixed $params = null): mixed
	{
		$name ??= static::getFilterName();
		$mode ??= static::getDefaultMode();
		if ($stream instanceof TStream) {
			static::registerOnce($name);
			return $stream->appendFilter($name, $mode, $params);
		}
		$filters = static::attachEach($stream, $name, $mode, $params);
		return $filters === false ? false : new TStreamFilterHandle($filters, $name);
	}

	/**
	 * Prepends the filter to a stream ({@see stream_filter_prepend()}).  When $stream is a
	 * {@see TStream}, this registers the filter and delegates to {@see TStream::prependFilter()},
	 * so the returned handle is owned by and tracked on that stream; a raw resource yields an
	 * owner-less handle.
	 * @param resource|TStream $stream The target stream resource or {@see TStream}.
	 * @param ?string $name The filter name; null uses {@see getFilterName()}.
	 * @param ?int $mode The attach mode; null uses {@see getDefaultMode()}.
	 * @param mixed $params Optional parameters passed to {@see onCreate()}.
	 * @return mixed A {@see TStreamFilterHandle} (owned when $stream is a TStream), or false
	 *   when the filter is not attached ({@see attach()}).
	 */
	public static function prepend($stream, ?string $name = null, ?int $mode = null, mixed $params = null): mixed
	{
		$name ??= static::getFilterName();
		$mode ??= static::getDefaultMode();
		if ($stream instanceof TStream) {
			static::registerOnce($name);
			return $stream->prependFilter($name, $mode, $params);
		}
		$filters = static::attachEach($stream, $name, $mode, $params, true);
		return $filters === false ? false : new TStreamFilterHandle($filters, $name);
	}

	/**
	 * Removes a previously attached filter ({@see stream_filter_remove()}), by
	 * {@see TStreamFilterHandle} or raw resource.  PHP keeps a filter whose final flush fails
	 * attached, and this returns false.
	 * @param mixed $filter A handle from {@see append()}/{@see prepend()}, or a raw resource.
	 * @return bool Whether the filter was removed.
	 */
	public static function remove($filter): bool
	{
		if ($filter instanceof TStreamFilterHandle) {
			return $filter->remove();
		}
		return is_resource($filter) && @stream_filter_remove($filter);
	}

	/**
	 * Lists the stream filters registered in this PHP process.
	 * @return array The registered filter names ({@see stream_get_filters()}).
	 */
	public static function getRegisteredFilters(): array
	{
		return stream_get_filters();
	}

	/**
	 * Processes the bucket brigade, delegating each bucket to {@see convert()}.
	 * @param mixed $in The input bucket brigade.
	 * @param mixed $out The output bucket brigade.
	 * @param int &$consumed The running count of consumed bytes.
	 * @param bool $closing Whether the stream is closing.
	 * @return int PSFS_PASS_ON, PSFS_FEED_ME, or PSFS_ERR_FATAL.
	 */
	public function filter($in, $out, &$consumed, bool $closing): int
	{
		$return = PSFS_PASS_ON;
		while ($bucket = stream_bucket_make_writeable($in)) {
			$length = (int) $bucket->datalen;
			$result = $this->convert($bucket, $closing);
			if ($result === PSFS_ERR_FATAL) {
				return PSFS_ERR_FATAL;
			}
			$consumed += $length;
			stream_bucket_append($out, $bucket);
			$return = $result;
		}
		return $return;
	}

	/**
	 * Transforms a single bucket's data.  Subclasses implement the filtering logic
	 * and update `$bucket->data` (and `$bucket->datalen` when the length changes).
	 * @param object $bucket The bucket to transform.
	 * @param bool $closing Whether this is the final bucket of the stream.
	 * @return int PSFS_PASS_ON, PSFS_FEED_ME, or PSFS_ERR_FATAL.
	 */
	abstract protected function convert(object $bucket, bool $closing): int;

	/**
	 * Indicates whether PHP refuses a parameter of a `zlib.*` or `bzip2.*` filter, by appending
	 * the filter to a throwaway memory stream.  PHP attaches these filters with a default for a
	 * refused parameter, so {@see attach()} checks them before touching the target stream.
	 * @param string $name The filter name.
	 * @param int $mode STREAM_FILTER_READ, STREAM_FILTER_WRITE or STREAM_FILTER_ALL.
	 * @param mixed $params The filter parameters.
	 * @return bool Whether PHP warns while creating the filter; false for other filter names.
	 */
	private static function refusesParameters(string $name, int $mode, mixed $params): bool
	{
		if (!str_starts_with($name, 'zlib.') && !str_starts_with($name, 'bzip2.')) {
			return false;
		}
		$refused = false;
		$probe = fopen('php://memory', 'w+');
		try {
			self::callFilterFunction('stream_filter_append', $probe, $name, $mode, $params, $refused);
		} finally {
			fclose($probe);
		}
		return $refused;
	}

	/**
	 * Calls {@see stream_filter_append()} or {@see stream_filter_prepend()} and keeps the warnings
	 * of that function from being raised.  Other warnings go to the previous error handler.
	 * @param string $function 'stream_filter_append' or 'stream_filter_prepend'.
	 * @param resource $resource The stream resource.
	 * @param string $name The filter name.
	 * @param int $mode STREAM_FILTER_READ, STREAM_FILTER_WRITE or STREAM_FILTER_ALL.
	 * @param mixed $params The filter parameters, or null for none.
	 * @param bool $warned Set to whether the function warned.
	 * @return false|resource The filter resource, or false when PHP does not attach the filter.
	 */
	private static function callFilterFunction(string $function, $resource, string $name, int $mode, mixed $params, bool &$warned = false): mixed
	{
		$warned = false;
		$previous = null;
		$previous = set_error_handler(static function (int $errno, string $errstr, string $errfile = '', int $errline = 0) use (&$warned, &$previous, $function): bool {
			if (str_starts_with($errstr, $function . '()')) {
				$warned = true;
				return true;
			}
			return $previous !== null && $previous($errno, $errstr, $errfile, $errline) !== false;
		});
		try {
			return $params === null ? $function($resource, $name, $mode) : $function($resource, $name, $mode, $params);
		} finally {
			restore_error_handler();
		}
	}

	/**
	 * Returns and clears the exception {@see create()} threw during the last attach.
	 * @return ?\Throwable The held exception, or null when the filter did not throw.
	 */
	private static function takeRefusal(): ?\Throwable
	{
		$refusal = self::$_refusal;
		self::$_refusal = null;
		return $refusal;
	}

	/**
	 * Initializes the filter when PHP creates it by calling {@see create()}.  An exception
	 * from {@see create()} is held for {@see attach()} to rethrow, and the filter reports
	 * false, so PHP does not attach it.
	 * @return bool Whether initialization succeeded.
	 */
	public function onCreate(): bool
	{
		try {
			return $this->create();
		} catch (\Throwable $e) {
			self::$_refusal = $e;
			return false;
		}
	}

	/**
	 * Sets the filter up from `$this->params`.  Subclasses override it, and may throw to
	 * refuse their parameters ({@see onCreate()}).
	 * @return bool Whether setup succeeded; false refuses the filter without a reason.
	 */
	protected function create(): bool
	{
		return true;
	}

	/**
	 * Cleans up when the filter is closed.  Subclasses may override it.
	 */
	public function onClose(): void
	{
	}
}
