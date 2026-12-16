<?php

/**
 * TUtf8Converter class file
 *
 * @author Fabio Bas <fbio.bas@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Util;

/**
 * TUtf8Converter class.
 *
 * TUtf8Converter is a simple wrapper around iconv functions to convert
 * strings from and to UTF-8.
 *
 * @author Fabio Bas <fbio.bas@gmail.com>
 * @since 4.0.2
 */
class TUtf8Converter
{
	/**
	 * Convert strings to UTF-8 via iconv. NB, the result may not by UTF-8
	 * if the conversion failed.
	 * @param string $string string to convert to UTF-8
	 * @param string $from source encoding
	 * @param ?string $lang Language of the encoding as accepted by PHP setLocale
	 * @return string UTF-8 encoded string, original string if iconv failed.
	 * @see https://www.php.net/manual/en/function.setlocale.php
	 *   The $lang locale information is maintained per process, not per thread.
	 */
	public static function toUTF8($string, $from, $lang = null)
	{
		if ($from != 'UTF-8') {
			if ($lang === null) {
				self::parseEncodingLanguage($from, $lang);
			}
			return self::convert((string) $string, $from, 'UTF-8', $lang);
		}
		return $string;
	}

	/**
	 * Convert UTF-8 strings to a different encoding. NB. The result
	 * may not have been encoded if iconv fails.
	 * @param string $string the UTF-8 string for conversion
	 * @param string $to destination encoding
	 * @param ?string $lang Language of the encoding as accepted by PHP setLocale
	 * @return string encoded string, original string if iconv failed.
	 * @see https://www.php.net/manual/en/function.setlocale.php
	 *   The $lang locale information is maintained per process, not per thread.
	 */
	public static function fromUTF8($string, $to, $lang = null)
	{
		if ($to != 'UTF-8') {
			if ($lang === null) {
				self::parseEncodingLanguage($to, $lang);
			}
			return self::convert((string) $string, 'UTF-8', $to, $lang);
		}
		return $string;
	}

	/**
	 * This parses a Character Set Encoding for an appended/embedded language.
	 * eg "ASCII" can also be "ASCII.de" to designate German ASCII layout.
	 * In this example, at input $encoding is "ASCII.de" and on output $encoding
	 * is 'ASCII' with $lang is "de".
	 * @param string $encoding The character set encoding with optional period and
	 *   language appended.
	 * @param ?string &$lang The output language of the encoding.
	 */
	public static function parseEncodingLanguage(string &$encoding, &$lang)
	{
		if (strpos($encoding, '.') !== false) {
			$parts = explode('.', $encoding, 2);
			$encoding = $parts[0];
			$lang = $parts[1];
		}
	}

	/**
	 * Converts a string between encodings with iconv under the LC_CTYPE locale $lang,
	 * which is restored afterward.  iconv warns for an unknown encoding or invalid
	 * input and returns false; the warning is silenced and the string is returned.
	 * @param string $string the string to convert.
	 * @param string $from the source encoding.
	 * @param string $to the destination encoding.
	 * @param ?string $lang the LC_CTYPE locale of the conversion, null for the current one.
	 * @return string the converted string, or $string when the conversion failed.
	 * @since 4.3.3
	 */
	private static function convert(string $string, string $from, string $to, ?string $lang): string
	{
		$locale = null;
		if ($lang !== null) {
			$locale = setlocale(LC_CTYPE, '0');
			setlocale(LC_CTYPE, $lang);
		}
		try {
			$result = @iconv($from, $to, $string);
		} finally {
			if ($lang !== null) {
				setlocale(LC_CTYPE, $locale);
			}
		}
		return $result !== false ? $result : $string;
	}
}
