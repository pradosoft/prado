<?php

namespace Prado\Test\Unit\Web;

use PHPUnit\Framework\TestCase;
use Prado\Web\THtmlToText;

class THtmlToTextTest extends TestCase
{
	public function testEmpty()
	{
		$this->assertSame('', THtmlToText::convert(''));
		$this->assertSame('', THtmlToText::convert("  \n "));
	}

	public function testDropsHeadStyleAndScript()
	{
		$html = '<html><head><title>T</title><style>p{color:red}</style></head><body><p>Hello</p><script>var a=1;</script></body></html>';
		$this->assertSame('Hello', THtmlToText::convert($html));
	}

	public function testLinks()
	{
		$this->assertSame('Read the docs (https://example.com/docs)', THtmlToText::convert('<p>Read <a href="https://example.com/docs">the docs</a></p>'));
		$this->assertSame('https://example.com', THtmlToText::convert('<a href="https://example.com">https://example.com</a>'));
		$this->assertSame('https://example.com', THtmlToText::convert('<a href="https://example.com"></a>'));
		$this->assertSame('ann@example.com', THtmlToText::convert('<a href="mailto:ann@example.com">ann@example.com</a>'));
		$this->assertSame('Write us (ann@example.com)', THtmlToText::convert('<a href="mailto:ann@example.com">Write us</a>'));
		$this->assertSame('Top', THtmlToText::convert('<a href="#top">Top</a>'));
	}

	public function testBlocksAndBreaks()
	{
		$html = '<h1>Title</h1><p>One<br>Two</p><div>Three</div><div>Four</div>';
		$this->assertSame("Title\n\nOne\nTwo\n\nThree\nFour", THtmlToText::convert($html));
	}

	public function testLists()
	{
		$this->assertSame("- One\n- Two", THtmlToText::convert('<ul><li>One</li><li> Two </li></ul>'));
	}

	public function testTables()
	{
		$html = '<table><tr><td>A</td><td>B</td></tr><tr><td>C</td><td>D</td></tr></table>';
		$this->assertSame("A B\nC D", THtmlToText::convert($html));
	}

	public function testImagesUseAlternateText()
	{
		$this->assertSame('Logo of Shop', THtmlToText::convert('<p><img src="a.png" alt="Logo of Shop"></p>'));
		$this->assertSame('', THtmlToText::convert('<img src="pixel.gif" alt="">'));
	}

	public function testHiddenElementsAreDropped()
	{
		$html = '<div style="display:none;max-height:0">Preview</div><div aria-hidden="true">Pad</div><p hidden>Gone</p><p>Shown</p>';
		$this->assertSame('Shown', THtmlToText::convert($html));
	}

	public function testWhitespaceEntitiesAndUtf8()
	{
		$this->assertSame('Tom & Zoë – 5 < 6', THtmlToText::convert("<p>Tom   &amp;\n\tZoë &ndash; 5 &lt; 6</p>"));
		$this->assertSame('a b', THtmlToText::convert('<p>a&nbsp;&nbsp;b</p>'));
	}

	public function testPlaceholdersPassThrough()
	{
		$this->assertSame('Hello {{NAME}} {{{URL}}}', THtmlToText::convert('<p>Hello {{NAME}} <a href="{{{URL}}}"></a></p>'));
		$this->assertSame('Hello {{NAME}}, order {{email:tracking-id}}', THtmlToText::convert('<p>Hello {{NAME}}, order {{email:tracking-id}}</p>'));
	}

	public function testUtf8LocaleKeepsMultibyteCharacters()
	{
		$locale = setlocale(LC_CTYPE, '0');
		if (setlocale(LC_CTYPE, 'en_US.UTF-8', 'C.UTF-8', 'en_US.utf8') === false) {
			$this->markTestSkipped('No UTF-8 locale is available.');
		}
		try {
			$this->assertSame("Voil\u{00E0} Zo\u{00EB} \u{2013} a b", THtmlToText::convert("<p>Voil\u{00E0} Zo\u{00EB} &ndash; a&nbsp;b</p>"));
		} finally {
			setlocale(LC_CTYPE, $locale);
		}
	}
}
