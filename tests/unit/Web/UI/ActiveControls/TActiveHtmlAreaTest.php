<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\ActiveControls\TActiveHtmlArea;
use Prado\Web\UI\ActiveControls\TActiveHtmlArea5;
use Prado\Web\UI\TControl;

/**
 * Regression tests of the editor content that TActiveHtmlArea sets in a callback.
 */
class TActiveHtmlAreaTest extends TestCase
{
	public static function editorProvider(): array
	{
		return [
			'tinyMCE 3' => [TActiveHtmlArea::class],
			'tinyMCE 5' => [TActiveHtmlArea5::class],
		];
	}

	/**
	 * @dataProvider editorProvider
	 */
	public function testSetTextSetsTheEditorContentQuoted(string $class)
	{
		$page = new TTestCallbackPage();
		$editor = new $class();
		$editor->setID('Editor');
		$page->getControls()->add($editor);
		PradoUnit::invoke($editor, 'setControlStage', TControl::CS_LOADED);
		PradoUnit::invoke($editor, 'setControlStage', TControl::CS_STATE_LOADED);

		$editor->setText("a'b\"c</script>\n<p>d</p>");

		$functions = $page->getClientFunctions();
		$this->assertCount(1, $functions);
		$script = reset($functions[0])[0];
		$this->assertStringContainsString($editor->getClientID(), $script);
		$this->assertStringNotContainsString("a'b", $script);
		$this->assertStringNotContainsString('</script>', $script);
		$this->assertStringContainsString('\\u0027b\\u0022c\\u003C\\/script\\u003E', $script);
	}
}
