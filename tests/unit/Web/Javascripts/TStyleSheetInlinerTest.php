<?php

namespace Prado\Test\Unit\Web\Javascripts;

use PHPUnit\Framework\TestCase;
use Prado\Web\Javascripts\TStyleSheetInliner;

class TStyleSheetInlinerTest extends TestCase
{
	public function testInlinesInCascadeOrder()
	{
		$html = '<!DOCTYPE html><html><head><style>p{color:red;margin:0} .x{color:blue} p.x{font-weight:bold !important} #i{color:green}</style></head>'
			. '<body><p class="x" style="color:black;font-weight:normal">A</p><p id="i" class="x">B</p><p>C</p></body></html>';
		$out = (new TStyleSheetInliner())->inline($html);
		$this->assertStringContainsString('<p class="x" style="color: black; margin: 0; font-weight: bold;">A</p>', $out);
		$this->assertStringContainsString('<p id="i" class="x" style="color: green; margin: 0; font-weight: bold;">B</p>', $out);
		$this->assertStringContainsString('<p style="color: red; margin: 0;">C</p>', $out);
		$this->assertStringContainsString('<style>', $out);
	}

	public function testSkipsPseudoAndAtRulesAndKeepsPlaceholders()
	{
		$html = '<html><head><style>@media (max-width:600px){a{color:green}} a:hover{color:pink} a{color:navy}</style></head>'
			. '<body><a href="{{URL}}">{{NAME}}</a></body></html>';
		$out = (new TStyleSheetInliner())->inline($html);
		$this->assertStringContainsString('<a href="{{URL}}" style="color: navy;">{{NAME}}</a>', $out);
	}

	public function testRemovesEncodingPrefix()
	{
		$fragment = (new TStyleSheetInliner())->inline('<style>p{color:red}</style><p>x</p>');
		$document = (new TStyleSheetInliner())->inline('<!DOCTYPE html><html><head><style>p{color:red}</style></head><body><p>x</p></body></html>');
		$this->assertStringNotContainsString('?xml', $fragment);
		$this->assertStringNotContainsString('?xml', $document);
		$this->assertStringStartsWith('<style>', $fragment);
	}

	public function testEncodingPrefixNodes()
	{
		$inliner = new TStyleSheetInliner();
		$dom = new \DOMDocument();
		$method = new \ReflectionMethod($inliner, 'isEncodingPrefix');
		$this->assertTrue($method->invoke($inliner, $dom->createProcessingInstruction('xml', 'encoding="UTF-8"')));
		$this->assertTrue($method->invoke($inliner, $dom->createComment('?xml encoding="UTF-8"')));
		$this->assertFalse($method->invoke($inliner, $dom->createComment(' note ')));
		$this->assertFalse($method->invoke($inliner, $dom->createElement('p')));
	}

	public function testUnchangedWithoutStyle()
	{
		$html = '<p>x</p>';
		$this->assertSame($html, (new TStyleSheetInliner())->inline($html));
	}

	public function testSelectorToXPath()
	{
		$inliner = new TStyleSheetInliner();
		$this->assertSame("//div[contains(concat(' ', normalize-space(@class), ' '), ' n ')]/p//a[starts-with(@href, 'https')]", $inliner->selectorToXPath('div.n > p a[href^="https"]'));
		$this->assertSame('//h1/following-sibling::*[1]/self::p', $inliner->selectorToXPath('h1 + p'));
		$this->assertSame('//h1/following-sibling::p', $inliner->selectorToXPath('h1 ~ p'));
		$this->assertSame("//*[@id='a']", $inliner->selectorToXPath('#a'));
		$this->assertNull($inliner->selectorToXPath('a:hover'));
		$this->assertNull($inliner->selectorToXPath('p::before'));
	}

	public function testSpecificityAndDeclarations()
	{
		$inliner = new TStyleSheetInliner();
		$this->assertSame(10101, $inliner->getSpecificity('#a .b p'));
		$this->assertSame(1, $inliner->getSpecificity('p'));
		$this->assertSame(
			[['background', 'url("data:image/png;base64,AA")', false], ['color', 'red', true]],
			$inliner->parseDeclarations('background: url("data:image/png;base64,AA"); color: red !important;')
		);
	}

	public function testUtf8LocaleKeepsMultibyteCharacters()
	{
		$locale = setlocale(LC_CTYPE, '0');
		if (setlocale(LC_CTYPE, 'en_US.UTF-8', 'C.UTF-8', 'en_US.utf8') === false) {
			$this->markTestSkipped('No UTF-8 locale is available.');
		}
		try {
			$html = '<style>p { font-family: Voil' . "\u{00E0}" . ' !important; }</style><p>x</p>';
			$out = (new TStyleSheetInliner())->inline($html);
			$this->assertSame(1, preg_match('//u', $out));
			$this->assertStringContainsString('<p style="font-family: Voil' . "\u{00E0}" . ';">x</p>', html_entity_decode($out, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		} finally {
			setlocale(LC_CTYPE, $locale);
		}
	}
}
