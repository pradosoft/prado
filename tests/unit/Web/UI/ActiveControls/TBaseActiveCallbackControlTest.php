<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TConfigurationException;
use Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\ActiveControls\TActiveButton;
use Prado\Web\UI\ActiveControls\TCallbackOptions;
use Prado\Web\UI\INamingContainer;
use Prado\Web\UI\TControl;

class TBaseActiveCallbackControlNamingContainer extends TControl implements INamingContainer
{
}

/**
 * Regression tests of TBaseActiveCallbackControl CallbackOptions lookup.
 */
class TBaseActiveCallbackControlTest extends TestCase
{
	protected function createButton(string $optionsID): TActiveButton
	{
		$page = new TTestCallbackPage();
		$options = new TCallbackOptions();
		$options->setID('Options');
		$options->getClientSide()->setPostState(false);
		$page->getControls()->add($options);
		$container = new TBaseActiveCallbackControlNamingContainer();
		$container->setID('Container');
		$page->getControls()->add($container);
		$button = new TActiveButton();
		$button->setID('Button');
		$container->getControls()->add($button);
		$button->getActiveControl()->setCallbackOptions($optionsID);
		return $button;
	}

	public function testCallbackOptionsAreFoundInAnEnclosingNamingContainer()
	{
		$button = $this->createButton('Options');

		$options = PradoUnit::invoke($button->getActiveControl(), 'getDefaultClientSideOptions');

		$this->assertSame(false, $options['PostInputs']);
	}

	public function testCallbackOptionsThatNameNoControlThrow()
	{
		$button = $this->createButton('Missing');

		$this->expectException(TConfigurationException::class);
		PradoUnit::invoke($button->getActiveControl(), 'getDefaultClientSideOptions');
	}
}
