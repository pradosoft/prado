<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\WebControls\TWizardNavigationButtonStyle;
use Prado\Web\UI\WebControls\TWizardNavigationButtonType;

class TWizardNavigationButtonStyleTest extends TestCase
{
	private function createStyle(?string $imageUrl, ?string $text, ?string $type): TWizardNavigationButtonStyle
	{
		$style = new TWizardNavigationButtonStyle();
		if ($imageUrl !== null) {
			$style->setImageUrl($imageUrl);
		}
		if ($text !== null) {
			$style->setButtonText($text);
		}
		if ($type !== null) {
			$style->setButtonType($type);
		}
		return $style;
	}

	public function testCopyFromOverwritesTheFieldsTheSourceSets()
	{
		$style = $this->createStyle('/a.png', 'Back', TWizardNavigationButtonType::Button);
		$style->copyFrom($this->createStyle('/b.png', 'Next', TWizardNavigationButtonType::Link));
		$this->assertSame('/b.png', $style->getImageUrl());
		$this->assertSame('Next', $style->getButtonText());
		$this->assertSame(TWizardNavigationButtonType::Link, $style->getButtonType());
	}

	public function testCopyFromKeepsTheFieldsTheSourceDoesNotSet()
	{
		$style = $this->createStyle('/a.png', 'Back', TWizardNavigationButtonType::Button);
		$style->copyFrom(new TWizardNavigationButtonStyle());
		$this->assertSame('/a.png', $style->getImageUrl());
		$this->assertSame('Back', $style->getButtonText());
		$this->assertSame(TWizardNavigationButtonType::Button, $style->getButtonType());
	}

	public function testMergeWithKeepsTheFieldsThisStyleSets()
	{
		$style = $this->createStyle('/a.png', 'Back', TWizardNavigationButtonType::Button);
		$style->mergeWith($this->createStyle('/b.png', 'Next', TWizardNavigationButtonType::Link));
		$this->assertSame('/a.png', $style->getImageUrl());
		$this->assertSame('Back', $style->getButtonText());
		$this->assertSame(TWizardNavigationButtonType::Button, $style->getButtonType());
	}

	public function testMergeWithFillsTheFieldsThisStyleDoesNotSet()
	{
		$style = new TWizardNavigationButtonStyle();
		$style->mergeWith($this->createStyle('/b.png', 'Next', TWizardNavigationButtonType::Link));
		$this->assertSame('/b.png', $style->getImageUrl());
		$this->assertSame('Next', $style->getButtonText());
		$this->assertSame(TWizardNavigationButtonType::Link, $style->getButtonType());
	}
}
