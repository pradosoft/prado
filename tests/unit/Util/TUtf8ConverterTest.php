<?php

namespace Prado\Test\Unit\Util;

use Prado\Util\TUtf8Converter;

class TUtf8ConverterTest extends \PHPUnit\Framework\TestCase
{
	public function testParseEncodingLanguageSplitsTheLanguage()
	{
		$encoding = 'ASCII.de';
		$lang = null;
		TUtf8Converter::parseEncodingLanguage($encoding, $lang);
		$this->assertSame('ASCII', $encoding);
		$this->assertSame('de', $lang);

		$encoding = 'UTF-8';
		$lang = null;
		TUtf8Converter::parseEncodingLanguage($encoding, $lang);
		$this->assertSame('UTF-8', $encoding);
		$this->assertNull($lang);
	}

	public function testUnknownEncodingReturnsTheStringAndRestoresTheLocale()
	{
		if (!extension_loaded('iconv')) {
			self::markTestSkipped('The iconv extension is not loaded.');
		}
		$locale = setlocale(LC_CTYPE, '0');
		try {
			self::assertSame("caf\xe9", TUtf8Converter::toUTF8("caf\xe9", 'NO-SUCH-ENCODING'));
			self::assertSame("caf\xc3\xa9", TUtf8Converter::fromUTF8("caf\xc3\xa9", 'NO-SUCH-ENCODING.C'));
			self::assertSame($locale, setlocale(LC_CTYPE, '0'), 'The locale is restored after a failed conversion.');
		} finally {
			setlocale(LC_CTYPE, $locale);
		}
	}

	public function testIconvInvalidInputReturnsTheString()
	{
		if (!extension_loaded('iconv')) {
			self::markTestSkipped('The iconv extension is not loaded.');
		}
		// "\xff" is not UTF-8; iconv() warns and fails.
		self::assertSame("caf\xff", TUtf8Converter::fromUTF8("caf\xff", 'ISO-8859-1'));
	}
}
