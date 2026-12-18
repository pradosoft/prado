<?php

namespace Prado\Test\Unit\Util\Helpers;

use Prado\Util\Helpers\TEscCharsetConverter;

class TEscCharsetConverterTest extends \PHPUnit\Framework\TestCase
{
	/** The final byte of each part of ISO 8859 in the ISO-IR register. */
	private const ISO_8859_FINAL_BYTES = [
		'ISO-8859-1' => 'A',	// ISO-IR 100
		'ISO-8859-2' => 'B',	// ISO-IR 101
		'ISO-8859-3' => 'C',	// ISO-IR 109
		'ISO-8859-4' => 'D',	// ISO-IR 110
		'ISO-8859-5' => 'L',	// ISO-IR 144
		'ISO-8859-6' => 'G',	// ISO-IR 127
		'ISO-8859-7' => 'F',	// ISO-IR 126
		'ISO-8859-8' => 'H',	// ISO-IR 138
		'ISO-8859-9' => 'M',	// ISO-IR 148
		'ISO-8859-10' => 'V',	// ISO-IR 157
		'ISO-8859-11' => 'T',	// ISO-IR 166
		'ISO-8859-13' => 'Y',	// ISO-IR 179
		'ISO-8859-14' => '_',	// ISO-IR 199
		'ISO-8859-15' => 'b',	// ISO-IR 203
		'ISO-8859-16' => 'f',	// ISO-IR 226
	];

	public function testDecodeEscapeCharset()
	{
		self::assertSame('UTF-8', TEscCharsetConverter::decodeEscapeCharset("\x1B%G"));
		self::assertSame('ISO-8859-1', TEscCharsetConverter::decodeEscapeCharset("\x1B-A"));
		self::assertSame('JIS0208', TEscCharsetConverter::decodeEscapeCharset("\x1B\$(B"));
	}

	public function testDecodeEscapeCharsetFirstKnownSequence()
	{
		self::assertSame('ISO-8859-2', TEscCharsetConverter::decodeEscapeCharset("\x1B??\x1B-B\x1B-A"));
	}

	public function testDecodeEscapeCharsetUnknown()
	{
		self::assertNull(TEscCharsetConverter::decodeEscapeCharset(''));
		self::assertNull(TEscCharsetConverter::decodeEscapeCharset('UTF-8'));
		self::assertNull(TEscCharsetConverter::decodeEscapeCharset("\x1B??"));
	}

	public function testDecodeEscapeCharsetIso8859InEveryGSet()
	{
		foreach (self::ISO_8859_FINAL_BYTES as $charset => $final) {
			foreach ([',', '-', '.', '/'] as $intermediate) {
				$sequence = "\x1B" . $intermediate . $final;
				self::assertSame($charset, TEscCharsetConverter::decodeEscapeCharset($sequence), "ESC $intermediate $final");
			}
		}
	}

	public function testDecodeEscapeCharsetEcmaCyrillicAsIso8859Part5()
	{
		foreach ([',', '-', '.', '/'] as $intermediate) {
			self::assertSame('ISO-8859-5', TEscCharsetConverter::decodeEscapeCharset("\x1B" . $intermediate . 'E'));
		}
	}

	public function testEncodeEscapeCharset()
	{
		self::assertSame("\x1B%G", TEscCharsetConverter::encodeEscapeCharset('UTF-8'));
		self::assertSame("\x1B-A", TEscCharsetConverter::encodeEscapeCharset('ISO-8859-1'));
		self::assertNull(TEscCharsetConverter::encodeEscapeCharset('UTF-16'));
	}

	public function testEncodeEscapeCharsetIso8859AsG1()
	{
		foreach (self::ISO_8859_FINAL_BYTES as $charset => $final) {
			$sequence = TEscCharsetConverter::encodeEscapeCharset($charset);
			self::assertSame("\x1B-" . $final, $sequence, $charset);
			self::assertSame($charset, TEscCharsetConverter::decodeEscapeCharset($sequence));
		}
	}

	public function testEncodeEscapeCharset94CharacterSetAsG0()
	{
		self::assertSame("\x1B(@", TEscCharsetConverter::encodeEscapeCharset('ASCII'));
		self::assertSame("\x1B(B", TEscCharsetConverter::encodeEscapeCharset('ASCII.en_US'));
		self::assertSame("\x1B(I", TEscCharsetConverter::encodeEscapeCharset('JIS_X0201'));
		self::assertSame("\x1B\$(@", TEscCharsetConverter::encodeEscapeCharset('JIS0208'));
	}

	public function testRoundTrip()
	{
		foreach (array_unique(TEscCharsetConverter::ESC_CHAR_ENCODINGS_MAP) as $charset) {
			$sequence = TEscCharsetConverter::encodeEscapeCharset($charset);
			self::assertSame($charset, TEscCharsetConverter::decodeEscapeCharset($sequence));
		}
	}
}
