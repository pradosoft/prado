<?php

/**
 * TCliCompressorTrait trait file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Compression;

use Prado\Exceptions\TIOException;

/**
 * TCliCompressorTrait trait.
 *
 * The command-line backend shared by codecs that transform data through a system command
 * rather than a PHP extension, for a format PHP cannot handle in-process.  A using class
 * names the command through {@see commands()} and the arguments through {@see compressArgs()}
 * and {@see decompressArgs()}; the trait locates the command on the `PATH`, runs it shell-free,
 * pipes the data through its standard input and output, and reports a missing command or a
 * non-zero exit as a {@see TIOException}.
 *
 * The trait serves both shapes of CLI codec: {@see TCliCompressor} mixes it in for a codec
 * that is only ever a command, and a {@see TBuiltinCompressor} subclass mixes it in to fall
 * back to the command when its PHP extension is absent.  The `cli`-prefixed methods stay clear
 * of the {@see TBuiltinCompressor} surface so the two compose without collision.
 *
 * A maximum length passed to {@see cliDecompress()} is checked against the size of the
 * staged output before it is read, so a longer output never enters memory.  The command
 * still writes its whole output to the staging file.
 *
 * The command runs through {@see https://www.php.net/proc_open proc_open} with an argument
 * vector, so no shell parses the arguments and untrusted data cannot inject a command.  The
 * standard streams are staged through temporary files, so a large transfer never blocks on a
 * full pipe buffer and the run does not depend on stream_select, which is unreliable for pipes
 * on Windows.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
trait TCliCompressorTrait
{
	/**
	 * Returns the candidate command names, most preferred first; the first found on the
	 * `PATH` (or given as an absolute path) is used.
	 * @return string[] The candidate command names.
	 */
	abstract protected static function commands(): array;

	/**
	 * Returns the command arguments that compress standard input to standard output.
	 * @param int $level The compression level, or -1 for the command's default.
	 * @return string[] The argument vector after the command name.
	 */
	abstract protected static function compressArgs(int $level): array;

	/**
	 * Returns the command arguments that decompress standard input to standard output.
	 * @return string[] The argument vector after the command name.
	 */
	abstract protected static function decompressArgs(): array;

	/**
	 * Returns whether the backing command is available on this system.
	 * @return bool Whether a candidate command was found.
	 */
	protected static function cliAvailable(): bool
	{
		return static::cliResolveCommand() !== null;
	}

	/**
	 * Compresses a byte string by running the command over a pipe.
	 * @param string $data The raw bytes.
	 * @param int $level The compression level, or -1 for the command's default.
	 * @throws TIOException When the command is missing or fails.
	 * @return string The compressed bytes.
	 */
	protected static function cliCompress(string $data, int $level): string
	{
		return static::cliRun(static::compressArgs($level), $data);
	}

	/**
	 * Decompresses a byte string by running the command over a pipe.
	 * @param string $data The compressed bytes.
	 * @param int $maxLength The largest decompressed length in bytes, or 0 or less for no limit.
	 * @throws TIOException When the command is missing, the data is corrupt, the command
	 *   fails, or the output is longer than $maxLength.
	 * @return string The decompressed bytes.
	 */
	protected static function cliDecompress(string $data, int $maxLength = 0): string
	{
		return static::cliRun(static::decompressArgs(), $data, $maxLength);
	}

	/**
	 * Runs the backing command with the given arguments, feeding the input on its standard
	 * input and returning its standard output.  The three standard streams are staged through
	 * temporary files rather than pipes, so a large transfer never blocks on a full pipe buffer
	 * and the run does not depend on {@see https://www.php.net/stream_select stream_select},
	 * which is unreliable for pipes on Windows.  Every staging file is removed when the run
	 * ends, including the ones already created when a later one cannot be.
	 * @param string[] $args The argument vector after the command name.
	 * @param string $input The bytes to feed to the command.
	 * @param int $maxLength The largest output in bytes, or 0 or less for no limit.
	 * @throws TIOException When the command is missing, cannot start, or exits non-zero, or
	 *   its output is longer than $maxLength.
	 * @return string The command's standard output.
	 */
	protected static function cliRun(array $args, string $input, int $maxLength = 0): string
	{
		$command = static::cliResolveCommand();
		if ($command === null) {
			throw new TIOException('clicompressor_command_missing', static::NAME, implode("', '", static::commands()));
		}
		$staged = [];
		try {
			$staged[] = $stdin = self::cliTempFile();
			$staged[] = $stdout = self::cliTempFile();
			$staged[] = $stderr = self::cliTempFile();
			file_put_contents($stdin, $input);
			$descriptors = [0 => ['file', $stdin, 'r'], 1 => ['file', $stdout, 'w'], 2 => ['file', $stderr, 'w']];
			$process = @proc_open([$command, ...$args], $descriptors, $pipes);
			if (!is_resource($process)) {
				throw new TIOException('clicompressor_process_failed', static::NAME, $command);
			}
			$exit = proc_close($process);   // blocks until the command finishes; the file descriptors need no draining
			if ($exit !== 0) {
				throw new TIOException('clicompressor_command_failed', static::NAME, $command, $exit, trim((string) file_get_contents($stderr)));
			}
			if ($maxLength > 0 && filesize($stdout) > $maxLength) {
				throw new TIOException('compression_output_too_large', static::NAME, $maxLength);
			}
			return (string) file_get_contents($stdout);
		} finally {
			foreach ($staged as $path) {
				@unlink($path);
			}
		}
	}

	/**
	 * Creates a temporary file for staging one of the command's standard streams.
	 * @throws TIOException When a temporary file cannot be created.
	 * @return string The temporary file path.
	 */
	private static function cliTempFile(): string
	{
		$path = static::cliStageFile(sys_get_temp_dir());
		if ($path === false) {
			throw new TIOException('clicompressor_process_failed', static::NAME, 'tempnam');
		}
		return $path;
	}

	/**
	 * Creates one staging file in the given directory.  A using class overrides it to stage
	 * elsewhere or to restrict where the files are created.
	 * @param string $directory The staging directory.
	 * @return false|string The created file path, or false on failure.
	 */
	protected static function cliStageFile(string $directory): false|string
	{
		return @tempnam($directory, 'prado_cli_');
	}

	/**
	 * Resolves the first candidate command that exists on the system.
	 * @return ?string The command path, or null when none is found.
	 */
	protected static function cliResolveCommand(): ?string
	{
		foreach (static::commands() as $name) {
			$path = static::cliLocate($name);
			if ($path !== null) {
				return $path;
			}
		}
		return null;
	}

	/**
	 * Locates an executable by name on the `PATH`, or accepts an absolute path.  The lookup
	 * scans the `PATH` in PHP rather than spawning a locator process.
	 * @param string $name The command name or absolute path.
	 * @return ?string The executable path, or null when it is not found.
	 */
	protected static function cliLocate(string $name): ?string
	{
		$isWindows = DIRECTORY_SEPARATOR === '\\';
		$extensions = $isWindows ? explode(';', (string) (getenv('PATHEXT') ?: '.EXE;.CMD;.BAT')) : [''];
		if (str_contains($name, DIRECTORY_SEPARATOR)) {
			return is_file($name) && is_executable($name) ? $name : null;
		}
		foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $dir) {
			if ($dir === '') {
				continue;
			}
			foreach ($extensions as $extension) {
				$candidate = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name . $extension;
				if (is_file($candidate) && is_executable($candidate)) {
					return $candidate;
				}
			}
		}
		return null;
	}
}
