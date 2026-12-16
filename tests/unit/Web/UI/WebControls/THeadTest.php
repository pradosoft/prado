<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TClientScriptManager;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\THead;

class THeadTest extends TestCase
{
	private function render(THead $head): string
	{
		$tw = new TTextWriter();
		$head->render(new THtmlWriter($tw));
		return $tw->flush();
	}

	public function testRenderEncodesBaseUrlAndShortcutIcon()
	{
		$page = new TPage();
		PradoUnit::setProp($page, '_clientScript', new TClientScriptManager($page));
		$head = new THead();
		$page->getControls()->add($head);
		$head->setBaseUrl('/a?x=1&y="2"');
		$head->setShortcutIcon('/i.ico"><script>');
		$html = $this->render($head);
		$this->assertStringContainsString('<base href="/a?x=1&y=&quot;2&quot;" />', $html);
		$this->assertStringContainsString('<link rel="shortcut icon" href="/i.ico&quot;&gt;&lt;script&gt;" />', $html);
	}
}
