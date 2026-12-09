<?php

namespace Prado\Test\Unit\Web\UI;

use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\TAssetManager;
use Prado\Web\UI\TDocumentPage;
use Prado\Web\UI\TDocumentPublishStyle;
use Prado\Web\UI\TPage;
use Prado\Web\UI\TTheme;

class TDocumentPageTestStyle extends TDocumentPublishStyle
{
	public const Attachment = 'Attachment';
}

class TDocumentPageTestPage extends TDocumentPage
{
	protected function getPublishStyleClass(): string
	{
		return TDocumentPageTestStyle::class;
	}

	protected function publishDocumentFile(string $style, $fullPath, $checkTimestamp)
	{
		if ($style === TDocumentPageTestStyle::Attachment) {
			return 'cid:' . basename($fullPath);
		}
		return parent::publishDocumentFile($style, $fullPath, $checkTimestamp);
	}
}

class TDocumentPageTest extends TestCase
{
	private const FIXTURES = __DIR__ . '/Fixtures/';

	private function logoUri(): string
	{
		return 'data:image/png;base64,' . base64_encode((string) file_get_contents(self::FIXTURES . 'logo.png'));
	}

	private function page(string $template, ?TDocumentPage $page = null): TDocumentPage
	{
		$page ??= new TDocumentPage();
		$page->setTemplate(Prado::getApplication()->getTemplateManager()->getTemplateByFileName(self::FIXTURES . $template));
		return $page;
	}

	private function compact(string $html): string
	{
		return preg_replace('/>\s+</', '><', trim($html));
	}

	public function testRendersWithoutAPageService()
	{
		$this->assertNull(Prado::getApplication()->getService());
		$page = new TDocumentPage();
		$this->assertInstanceOf(TPage::class, $page);
		$this->assertFalse($page->getEnableViewState());
		$this->assertFalse($page->getClientSupportsJavaScript());
		$this->assertFalse($page->getEnableStateValidation());
		$this->assertFalse($page->getIsPostBack());
		$this->assertFalse($page->getIsCallback());
		$this->assertTrue($page->getIsValid());
		$this->assertFalse($page->getAutoGlobalListen());
		$this->assertNull($page->getPostBackEventTarget());
		$this->assertNull($page->getPostBackEventParameter());
		$this->assertSame('', $page->renderDocument(), 'a page without a template renders nothing');

		$html = $this->page('Simple.tpl')->renderDocument();
		$this->assertStringContainsString('<p class="note">Hello</p>', $html);
		$this->assertStringContainsString('Label text', $html);
	}

	public function testSecondRenderThrows()
	{
		$page = $this->page('Simple.tpl');
		$page->renderDocument();
		$this->expectException(TInvalidOperationException::class);
		$page->renderDocument();
	}

	public function testMasterClass()
	{
		$this->assertSame('<html><body><div id="layout"><p>Inside the layout.</p></div></body></html>', $this->compact($this->page('Master.tpl')->renderDocument()));
	}

	public function testPostbackControlIsRefused()
	{
		try {
			$this->page('Postback.tpl')->renderDocument();
			$this->fail('a postback control cannot render in a document');
		} catch (TConfigurationException $e) {
			$this->assertStringContainsString('TButton', $e->getMessage());
		}
		$this->assertNull(TDocumentPage::getCurrentDocument(), 'a failed render leaves no current document');
	}

	public function testPublishStyleEmbed()
	{
		$page = $this->page('WithImage.tpl');
		$page->setPublishStyle('embed');
		$this->assertSame(TDocumentPublishStyle::Embed, $page->getPublishStyle());
		$this->assertStringContainsString('<img src="' . $this->logoUri() . '" alt="Logo">', $page->renderDocument());
	}

	public function testPublishStyleEmbedRefusesADirectory()
	{
		$page = new TDocumentPage();
		$page->setPublishStyle(TDocumentPublishStyle::Embed);
		$this->expectException(TInvalidDataValueException::class);
		$page->publishFilePath(self::FIXTURES . 'themes');
	}

	public function testPublishStyleUrlNeedsAnAbsoluteUrl()
	{
		$page = new TDocumentPage();
		$this->assertSame(TDocumentPublishStyle::Url, $page->getPublishStyle());
		$this->assertNull($page->getAbsoluteUrl());
		$page->setAbsoluteUrl('https://www.example.com/');
		$this->assertSame('https://www.example.com', $page->getAbsoluteUrl());
		$page->setAbsoluteUrl('');
		$this->assertNull($page->getAbsoluteUrl());
		$this->expectException(TConfigurationException::class);
		$page->publishFilePath(self::FIXTURES . 'logo.png');
	}

	public function testPublishStyleUrlPublishesUnderTheAbsoluteUrl()
	{
		$app = Prado::getApplication();
		$snapshot = PradoUnit::snapshot($app, ['_assetManager']);
		try {
			$app->setAssetManager(new class () extends TAssetManager {
				public function publishFilePath($path, $checkTimestamp = false)
				{
					return str_contains($path, 'cdn') ? 'https://cdn.example.com/a.png' : '/assets/abc/' . basename($path);
				}
			});
			$page = $this->page('WithImage.tpl');
			$page->setAbsoluteUrl('https://www.example.com');
			$this->assertSame('https://cdn.example.com/a.png', $page->publishFilePath('/cdn/a.png'));
			$this->assertStringContainsString('<img src="https://www.example.com/assets/abc/logo.png"', $page->renderDocument());
		} finally {
			PradoUnit::restore($app, $snapshot);
		}
	}

	public function testInlineStylesOnAndOff()
	{
		$page = $this->page('Simple.tpl');
		$this->assertFalse($page->getInlineStyles());
		$this->assertStringContainsString('<p class="note">Hello</p>', $page->renderDocument());

		$page = $this->page('Simple.tpl');
		$page->setInlineStyles('true');
		$this->assertTrue($page->getInlineStyles());
		$this->assertStringContainsString('<p class="note" style="color: #333333;">Hello</p>', $page->renderDocument());
	}

	public function testAssetInAMasterLayout()
	{
		$page = $this->page('MasterImage.tpl');
		$page->setPublishStyle(TDocumentPublishStyle::Embed);
		$html = $page->renderDocument();
		$this->assertStringContainsString('<img src="' . $this->logoUri() . '" alt="Layout logo">', $html);
		$this->assertStringContainsString('<p>Inside the layout.</p>', $html);
	}

	public function testAssetInANestedTemplateControl()
	{
		$page = $this->page('Nested.tpl');
		$page->setPublishStyle(TDocumentPublishStyle::Embed);
		$this->assertStringContainsString('<span class="badge"><img src="' . $this->logoUri() . '" alt="Badge"></span>', $page->renderDocument());
	}

	public function testAssetInAControlAttribute()
	{
		$page = $this->page('ImageAttribute.tpl');
		$page->setPublishStyle(TDocumentPublishStyle::Embed);
		$this->assertStringContainsString('src="' . $this->logoUri() . '"', $page->renderDocument());
	}

	public function testAssetInARepeaterItemTemplate()
	{
		$page = $this->page('Repeater.tpl');
		$page->setPublishStyle(TDocumentPublishStyle::Embed);
		$page->attachEventHandler('OnLoad', function () use ($page) {
			$list = $page->getRegisteredObject('List');
			$list->setDataSource([1, 2]);
			$list->dataBind();
		});
		$html = $page->renderDocument();
		$this->assertSame(2, substr_count($html, 'src="' . $this->logoUri() . '"'));
	}

	public function testThemeStyleSheetsAreWrittenIntoTheHead()
	{
		$app = Prado::getApplication();
		$snapshot = PradoUnit::snapshot($app, ['_globalization', '_modules']);
		try {
			$page = $this->page('Themed.tpl');
			$page->setTheme(new TTheme(self::FIXTURES . 'themes/Basic', '/themes/Basic'));
			$html = $page->renderDocument();
		} finally {
			// a theme bootstraps the globalization module, which localizes later template lookups
			PradoUnit::restore($app, $snapshot);
		}
		$this->assertStringContainsString("<style>\np { color: #111111; }\n</style>", $html);
		$this->assertStringContainsString("<style media=\"print\">\np { color: #000000; }\n</style>", $html);
		$this->assertStringNotContainsString('<link', $html);
		$this->assertLessThan(strpos($html, '</head>'), strpos($html, '<style'));
	}

	public function testFormRendersWithoutStateFields()
	{
		$html = $this->page('Form.tpl')->renderDocument();
		$this->assertStringContainsString('<p>Inside the form.</p>', $html);
		$this->assertStringContainsString('<form', $html);
		$this->assertStringNotContainsString(TPage::FIELD_PAGESTATE, $html);
		$this->assertStringNotContainsString(TPage::FIELD_CSRF_TOKEN, $html);
	}

	public function testCurrentDocumentNests()
	{
		$this->assertNull(TDocumentPage::getCurrentDocument());
		$outer = new TDocumentPage();
		$inner = new TDocumentPage();
		$seen = [];
		$inner->attachEventHandler('OnLoad', function () use (&$seen) {
			$seen[] = TDocumentPage::getCurrentDocument();
		});
		$outer->attachEventHandler('OnLoad', function () use (&$seen, $inner) {
			$seen[] = TDocumentPage::getCurrentDocument();
			$inner->renderDocument();
			$seen[] = TDocumentPage::getCurrentDocument();
		});
		$outer->renderDocument();
		$this->assertSame([$outer, $inner, $outer], $seen);
		$this->assertNull(TDocumentPage::getCurrentDocument());
	}

	public function testPublishStyleEnumExtendedByASubclass()
	{
		$page = $this->page('WithImage.tpl', new TDocumentPageTestPage());
		$page->setPublishStyle('attachment');
		$this->assertSame(TDocumentPageTestStyle::Attachment, $page->getPublishStyle());
		$this->assertStringContainsString('<img src="cid:logo.png"', $page->renderDocument());

		$this->expectException(TInvalidDataValueException::class);
		(new TDocumentPage())->setPublishStyle('Attachment');
	}
}
