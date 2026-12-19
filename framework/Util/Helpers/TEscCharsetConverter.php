<?php

/**
 * TEscCharsetConverter class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Util\Helpers;

/**
 * TEscCharsetConverter class.
 *
 * TEscCharsetConverter converts between the ISO/IEC 2022 escape sequences that
 * designate a character set and the iconv names of those character sets.
 *
 * A character set has one sequence for each of G0, G1, G2, and G3.  The intermediate
 * byte of the sequence selects the G set, and the final byte selects the character set
 * in the ISO-IR register.
 *
 * | Character set | G0 | G1 | G2 | G3 |
 * |---|---|---|---|---|
 * | 94 characters (ASCII and the ISO 646 variants) | `ESC (` | `ESC )` | `ESC *` | `ESC +` |
 * | 96 characters (the ISO 8859 parts) | `ESC ,` | `ESC -` | `ESC .` | `ESC /` |
 * | 94 by 94 characters (JIS) | `ESC $ (` | `ESC $ )` | `ESC $ *` | `ESC $ +` |
 *
 * {@see decodeEscapeCharset()} reads every form.  {@see encodeEscapeCharset()} writes
 * the G0 form of a 94-character set and the G1 form of a 96-character set, as IPTC IIM
 * does (`ESC - A` for ISO 8859-1); ISO/IEC 2022 has no G0 designation of a 96-character
 * set.
 *
 * The final byte `E` of a 96-character set is ISO-IR 111, the ECMA Cyrillic set of the
 * first edition of ECMA-113.  It is read as ISO-8859-5, the set that PRADO 4.3.2 and
 * earlier designate with `E`.  ISO 8859-5 is ISO-IR 144, final byte `L`.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.3.0
 * @see https://en.wikipedia.org/wiki/ISO/IEC_2022 General structure of character encodings.
 * @see https://en.wikipedia.org/wiki/ISO/IEC_646 National standards for ASCII.
 * @see https://en.wikipedia.org/wiki/ISO-IR The register of the final bytes.
 * @see https://www.sljfaq.org/afaq/encodings.html Japanese encodings and character sets.
 *
 * These are not yet in iconv (as of April, 2023):
 * @todo missing ISO-5427. https://en.wikipedia.org/wiki/ISO_5427. (8 bit Cyrillic, 1979/1981)
 * @todo missing ČSN (Czech technical standard) 369103. https://en.wikipedia.org/wiki/KOI_character_encodings (also Cyrillic)
 */
class TEscCharsetConverter
{
	/**
	 * The intermediate byte that designates a 96-character set as G1, `-`.
	 * @since 4.3.3
	 */
	public const G1_96_CHARSET = "\x2D";

	/**
	 * The escape sequences and the iconv name of the character set each designates.  Where
	 * two final bytes designate one character set, the first is the one
	 * {@see encodeEscapeCharset()} writes.
	 */
	public const ESC_CHAR_ENCODINGS_MAP = [
			"\x1B\x25\x47" => 'UTF-8', // ESC-'%G'

			"\x1B\x28\x40" => 'ASCII',		"\x1B\x29\x40" => 'ASCII',		"\x1B\x2A\x40" => 'ASCII',		"\x1B\x2B\x40" => 'ASCII',
			"\x1B\x28\x41" => 'ASCII.en_GB', "\x1B\x29\x41" => 'ASCII.en_GB', "\x1B\x2A\x41" => 'ASCII.en_GB', "\x1B\x2B\x41" => 'ASCII.en_GB',
			"\x1B\x28\x42" => 'ASCII.en_US', "\x1B\x29\x42" => 'ASCII.en_US', "\x1B\x2A\x42" => 'ASCII.en_US', "\x1B\x2B\x42" => 'ASCII.en_US',
			"\x1B\x28\x43" => 'ASCII.fi',	"\x1B\x29\x43" => 'ASCII.fi',	"\x1B\x2A\x43" => 'ASCII.fi',	"\x1B\x2B\x43" => 'ASCII.fi',
			"\x1B\x28\x44" => 'ASCII.sv',	"\x1B\x29\x44" => 'ASCII.sv',	"\x1B\x2A\x44" => 'ASCII.sv',	"\x1B\x2B\x44" => 'ASCII.sv',
			"\x1B\x28\x45" => 'ASCII.no',	"\x1B\x29\x45" => 'ASCII.no',	"\x1B\x2A\x45" => 'ASCII.no',	"\x1B\x2B\x45" => 'ASCII.no',
			"\x1B\x28\x46" => 'ASCII.no',	"\x1B\x29\x46" => 'ASCII.no',	"\x1B\x2A\x46" => 'ASCII.no',	"\x1B\x2B\x46" => 'ASCII.no',
			"\x1B\x28\x47" => 'ASCII.se',	"\x1B\x29\x47" => 'ASCII.se',	"\x1B\x2A\x47" => 'ASCII.se',	"\x1B\x2B\x47" => 'ASCII.se',
			"\x1B\x28\x49" => 'JIS_X0201',	"\x1B\x29\x49" => 'JIS_X0201',	"\x1B\x2A\x49" => 'JIS_X0201',	"\x1B\x2B\x49" => 'JIS_X0201',
			"\x1B\x28\x4A" => 'JIS_X0201',	"\x1B\x29\x4A" => 'JIS_X0201',	"\x1B\x2A\x4A" => 'JIS_X0201',	"\x1B\x2B\x4A" => 'JIS_X0201',
			"\x1B\x28\x4B" => 'ASCII.de',	"\x1B\x29\x4B" => 'ASCII.de',	"\x1B\x2A\x4B" => 'ASCII.de',	"\x1B\x2B\x4B" => 'ASCII.de',
			"\x1B\x28\x4C" => 'ASCII.pt',	"\x1B\x29\x4C" => 'ASCII.pt',	"\x1B\x2A\x4C" => 'ASCII.pt',	"\x1B\x2B\x4C" => 'ASCII.pt',
			"\x1B\x28\x4E" => 'ISO-5427',	"\x1B\x29\x4E" => 'ISO-5427',	"\x1B\x2A\x4E" => 'ISO-5427',	"\x1B\x2B\x4E" => 'ISO-5427',
			"\x1B\x28\x54" => 'ISO646-CN',	"\x1B\x29\x54" => 'ISO646-CN',	"\x1B\x2A\x54" => 'ISO646-CN',	"\x1B\x2B\x54" => 'ISO646-CN',
			"\x1B\x28\x59" => 'ASCII.it',	"\x1B\x29\x59" => 'ASCII.it',	"\x1B\x2A\x59" => 'ASCII.it',	"\x1B\x2B\x59" => 'ASCII.it',
			"\x1B\x28\x5A" => 'ASCII.es',	"\x1B\x29\x5A" => 'ASCII.es',	"\x1B\x2A\x5A" => 'ASCII.es',	"\x1B\x2B\x5A" => 'ASCII.es',
			"\x1B\x28\x5B" => 'ASCII.el',	"\x1B\x29\x5B" => 'ASCII.el',	"\x1B\x2A\x5B" => 'ASCII.el',	"\x1B\x2B\x5B" => 'ASCII.el',
			"\x1B\x28\x60" => 'ASCII.no',	"\x1B\x29\x60" => 'ASCII.no',	"\x1B\x2A\x60" => 'ASCII.no',	"\x1B\x2B\x60" => 'ASCII.no',
			"\x1B\x28\x66" => 'ASCII.fr',	"\x1B\x29\x66" => 'ASCII.fr',	"\x1B\x2A\x66" => 'ASCII.fr',	"\x1B\x2B\x66" => 'ASCII.fr',
			"\x1B\x28\x67" => 'ASCII.pt',	"\x1B\x29\x67" => 'ASCII.pt',	"\x1B\x2A\x67" => 'ASCII.pt',	"\x1B\x2B\x67" => 'ASCII.pt',
			"\x1B\x28\x68" => 'ASCII.es',	"\x1B\x29\x68" => 'ASCII.es',	"\x1B\x2A\x68" => 'ASCII.es',	"\x1B\x2B\x68" => 'ASCII.es',
			"\x1B\x28\x69" => 'ASCII.hu',	"\x1B\x29\x69" => 'ASCII.hu',	"\x1B\x2A\x69" => 'ASCII.hu',	"\x1B\x2B\x69" => 'ASCII.hu',
			"\x1B\x28\x77" => 'ASCII.fr_CA', "\x1B\x29\x77" => 'ASCII.fr_CA', "\x1B\x2A\x77" => 'ASCII.fr_CA', "\x1B\x2B\x77" => 'ASCII.fr_CA',
			"\x1B\x28\x78" => 'ASCII.fr_CA', "\x1B\x29\x78" => 'ASCII.fr_CA', "\x1B\x2A\x78" => 'ASCII.fr_CA', "\x1B\x2B\x78" => 'ASCII.fr_CA',
			"\x1B\x28\x7A" => 'ASCII.yu',	"\x1B\x29\x7A" => 'ASCII.yu',	"\x1B\x2A\x7A" => 'ASCII.yu',	"\x1B\x2B\x7A" => 'ASCII.yu',

			"\x1B\x2C\x41" => 'ISO-8859-1',	"\x1B\x2D\x41" => 'ISO-8859-1',	"\x1B\x2E\x41" => 'ISO-8859-1',	"\x1B\x2F\x41" => 'ISO-8859-1',
			"\x1B\x2C\x42" => 'ISO-8859-2',	"\x1B\x2D\x42" => 'ISO-8859-2',	"\x1B\x2E\x42" => 'ISO-8859-2',	"\x1B\x2F\x42" => 'ISO-8859-2',
			"\x1B\x2C\x43" => 'ISO-8859-3',	"\x1B\x2D\x43" => 'ISO-8859-3',	"\x1B\x2E\x43" => 'ISO-8859-3',	"\x1B\x2F\x43" => 'ISO-8859-3',
			"\x1B\x2C\x44" => 'ISO-8859-4',	"\x1B\x2D\x44" => 'ISO-8859-4',	"\x1B\x2E\x44" => 'ISO-8859-4',	"\x1B\x2F\x44" => 'ISO-8859-4',
			"\x1B\x2C\x4C" => 'ISO-8859-5',	"\x1B\x2D\x4C" => 'ISO-8859-5',	"\x1B\x2E\x4C" => 'ISO-8859-5',	"\x1B\x2F\x4C" => 'ISO-8859-5',
			"\x1B\x2C\x45" => 'ISO-8859-5',	"\x1B\x2D\x45" => 'ISO-8859-5',	"\x1B\x2E\x45" => 'ISO-8859-5',	"\x1B\x2F\x45" => 'ISO-8859-5',
			"\x1B\x2C\x46" => 'ISO-8859-7',	"\x1B\x2D\x46" => 'ISO-8859-7',	"\x1B\x2E\x46" => 'ISO-8859-7',	"\x1B\x2F\x46" => 'ISO-8859-7',
			"\x1B\x2C\x47" => 'ISO-8859-6',	"\x1B\x2D\x47" => 'ISO-8859-6',	"\x1B\x2E\x47" => 'ISO-8859-6',	"\x1B\x2F\x47" => 'ISO-8859-6',
			"\x1B\x2C\x48" => 'ISO-8859-8',	"\x1B\x2D\x48" => 'ISO-8859-8',	"\x1B\x2E\x48" => 'ISO-8859-8',	"\x1B\x2F\x48" => 'ISO-8859-8',
			"\x1B\x2C\x49" => 'CSN 369103',	"\x1B\x2D\x49" => 'CSN 369103',	"\x1B\x2E\x49" => 'CSN 369103',	"\x1B\x2F\x49" => 'CSN 369103',
			"\x1B\x2C\x4D" => 'ISO-8859-9',	"\x1B\x2D\x4D" => 'ISO-8859-9',	"\x1B\x2E\x4D" => 'ISO-8859-9',	"\x1B\x2F\x4D" => 'ISO-8859-9',
			"\x1B\x2C\x56" => 'ISO-8859-10',	"\x1B\x2D\x56" => 'ISO-8859-10',	"\x1B\x2E\x56" => 'ISO-8859-10',	"\x1B\x2F\x56" => 'ISO-8859-10',
			"\x1B\x2C\x54" => 'ISO-8859-11',	"\x1B\x2D\x54" => 'ISO-8859-11',	"\x1B\x2E\x54" => 'ISO-8859-11',	"\x1B\x2F\x54" => 'ISO-8859-11',
			"\x1B\x2C\x59" => 'ISO-8859-13',	"\x1B\x2D\x59" => 'ISO-8859-13',	"\x1B\x2E\x59" => 'ISO-8859-13',	"\x1B\x2F\x59" => 'ISO-8859-13',
			"\x1B\x2C\x5F" => 'ISO-8859-14',	"\x1B\x2D\x5F" => 'ISO-8859-14',	"\x1B\x2E\x5F" => 'ISO-8859-14',	"\x1B\x2F\x5F" => 'ISO-8859-14',
			"\x1B\x2C\x62" => 'ISO-8859-15',	"\x1B\x2D\x62" => 'ISO-8859-15',	"\x1B\x2E\x62" => 'ISO-8859-15',	"\x1B\x2F\x62" => 'ISO-8859-15',
			"\x1B\x2C\x66" => 'ISO-8859-16',	"\x1B\x2D\x66" => 'ISO-8859-16',	"\x1B\x2E\x66" => 'ISO-8859-16',	"\x1B\x2F\x66" => 'ISO-8859-16',

			"\x1B\x24\x28\x40" => 'JIS0208',	"\x1B\x24\x29\x40" => 'JIS0208',	"\x1B\x24\x2A\x40" => 'JIS0208',	"\x1B\x24\x2B\x40" => 'JIS0208',
			"\x1B\x24\x28\x42" => 'JIS0208',	"\x1B\x24\x29\x42" => 'JIS0208',	"\x1B\x24\x2A\x42" => 'JIS0208',	"\x1B\x24\x2B\x42" => 'JIS0208',
			"\x1B\x24\x28\x44" => 'JIS_X0212',	"\x1B\x24\x29\x44" => 'JIS_X0212',	"\x1B\x24\x2A\x44" => 'JIS_X0212',	"\x1B\x24\x2B\x44" => 'JIS_X0212',
			"\x1B\x24\x28\x4F" => 'ISO-2022-JP-3',	"\x1B\x24\x29\x4F" => 'ISO-2022-JP-3',	"\x1B\x24\x2A\x4F" => 'ISO-2022-JP-3',	"\x1B\x24\x2B\x4F" => 'ISO-2022-JP-3',
			"\x1B\x24\x28\x50" => 'ISO-2022-JP-3',	"\x1B\x24\x29\x50" => 'ISO-2022-JP-3',	"\x1B\x24\x2A\x50" => 'ISO-2022-JP-3',	"\x1B\x24\x2B\x50" => 'ISO-2022-JP-3',
		];

	/**
	 * Returns the iconv name of the character set that an escape sequence designates.
	 * Of several sequences, the first known one is used.
	 * @param string $charset The escape sequence, or several in a row.
	 * @return ?string The iconv name of the character set, or null when no sequence is known.
	 */
	public static function decodeEscapeCharset(string $charset): ?string
	{
		$esc = "\x1B";
		$codes = explode($esc, trim($charset, $esc));
		foreach ($codes as $code) {
			$code = $esc . $code;
			if (array_key_exists($code, self::ESC_CHAR_ENCODINGS_MAP)) {
				return self::ESC_CHAR_ENCODINGS_MAP[$code];
			}
		}
		return null;
	}

	/**
	 * Returns the escape sequence that designates a character set.
	 *
	 * | Character set | Sequence |
	 * |---|---|
	 * | 96 characters | the G1 form, `ESC -` |
	 * | any other | its first sequence in {@see ESC_CHAR_ENCODINGS_MAP}, the G0 form |
	 * @param string $charset The iconv name of the character set.
	 * @return ?string The escape sequence, or null when the character set is not known.
	 */
	public static function encodeEscapeCharset(string $charset): ?string
	{
		$sequences = array_keys(self::ESC_CHAR_ENCODINGS_MAP, $charset, true);
		foreach ($sequences as $sequence) {
			if ($sequence[1] === self::G1_96_CHARSET) {
				return $sequence;
			}
		}
		return $sequences[0] ?? null;
	}
}
