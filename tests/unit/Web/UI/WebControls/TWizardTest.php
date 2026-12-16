<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TConfigurationException;
use Prado\IO\TTextWriter;
use Prado\Test\Unit\Harness\Traits\TOutputBufferRestorationTrait;
use Prado\Test\Unit\PradoUnit;
use Prado\TEventParameter;
use Prado\Web\UI\TClientScriptManager;
use Prado\Web\UI\TCommandEventParameter;
use Prado\Web\UI\TControl;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\ITemplate;
use Prado\Web\UI\WebControls\TLiteral;
use Prado\Web\UI\WebControls\TWizard;
use Prado\Web\UI\WebControls\TWizardNavigationEventParameter;
use Prado\Web\UI\WebControls\TWizardStep;
use Prado\Web\UI\WebControls\TWizardStepType;

/**
 * Page whose validity a test sets.
 */
class TWizardTestPage extends TPage
{
	public bool $valid = true;

	public function getIsValid()
	{
		return $this->valid;
	}
}

/**
 * Client script manager that records the default buttons a wizard registers.
 */
class TWizardTestClientScript extends TClientScriptManager
{
	public array $defaultButtons = [];

	public function registerDefaultButton($panel, $button)
	{
		$this->defaultButtons[] = [$panel, $button];
	}

	public function registerPostBackControl($class, $options)
	{
	}
}

/**
 * Template that runs a closure on the parent it is instantiated in.
 */
class TWizardTestTemplate implements ITemplate
{
	public function __construct(private \Closure $build)
	{
	}

	public function instantiateIn($parent)
	{
		($this->build)($parent);
	}

	public function getIncludedFiles()
	{
		return [];
	}
}

class TWizardTest extends TestCase
{
	use TOutputBufferRestorationTrait;

	/** @var array<string> event log written by the handlers */
	private array $events = [];

	protected function setUp(): void
	{
		$this->saveOutputBufferLevel();
	}

	protected function tearDown(): void
	{
		$this->restoreOutputBufferLevel();
	}

	private function createPage(): TWizardTestPage
	{
		$page = new TWizardTestPage();
		PradoUnit::setProp($page, '_inFormRender', true);
		PradoUnit::setProp($page, '_clientScript', new TWizardTestClientScript($page));
		return $page;
	}

	/**
	 * Creates a wizard on a page with a step per entry, a string being the step ID.
	 * @param array<string|TWizardStep> $steps
	 */
	private function createWizard(array $steps = ['a', 'b', 'c'], bool $init = true, ?TWizard $wizard = null): TWizard
	{
		$wizard ??= new TWizard();
		$wizard->setID('wiz');
		foreach ($steps as $step) {
			$wizard->addParsedObject($this->createStep($step));
		}
		$this->createPage()->getControls()->add($wizard);
		if ($init) {
			$this->init($wizard);
		}
		return $wizard;
	}

	private function createStep(string|TWizardStep $step, string $type = TWizardStepType::Auto): TWizardStep
	{
		if (is_string($step)) {
			$id = $step;
			$step = new TWizardStep();
			$step->setID($id);
			$text = new TLiteral();
			$text->setText("[$id]");
			$step->getControls()->add($text);
		}
		if ($type !== TWizardStepType::Auto) {
			$step->setStepType($type);
		}
		return $step;
	}

	private function init(TControl $control): void
	{
		PradoUnit::invoke($control, 'initRecursive');
	}

	private function render(TControl $control): string
	{
		$tw = new TTextWriter();
		$control->render(new THtmlWriter($tw));
		return $tw->flush();
	}

	private function command(string $name, $parameter = null): TCommandEventParameter
	{
		return new TCommandEventParameter($name, $parameter);
	}

	private function history(TWizard $wizard): array
	{
		return PradoUnit::invoke($wizard, 'getHistory')->toArray();
	}

	/**
	 * Logs the wizard's events, with each navigation's current and next index.
	 */
	private function recordEvents(TWizard $wizard): void
	{
		foreach (['OnActiveStepChanged', 'OnNextButtonClick', 'OnPreviousButtonClick', 'OnCancelButtonClick', 'OnCompleteButtonClick', 'OnSideBarButtonClick'] as $event) {
			$wizard->attachEventHandler($event, function ($sender, $param) use ($event) {
				$entry = substr($event, 2);
				if ($param instanceof TWizardNavigationEventParameter) {
					$entry .= ':' . $param->getCurrentStepIndex() . '>' . $param->getNextStepIndex();
				}
				$this->events[] = $entry;
			});
		}
	}

	public function testActiveStepIndexSetBeforeInitIsKept()
	{
		$wizard = new TWizard();
		$wizard->setActiveStepIndex(2);
		$this->createWizard(['a', 'b', 'c'], true, $wizard);
		$this->assertSame(2, $wizard->getActiveStepIndex());
	}

	public function testRecreatingTheControlsKeepsTheActiveStep()
	{
		$wizard = $this->createWizard();
		$wizard->setActiveStepIndex(1);
		$wizard->setHeaderTemplate(new TWizardTestTemplate(fn ($parent) => $parent->getControls()->add('Header')));
		$wizard->saveState();
		$output = $this->render($wizard);
		$this->assertSame(1, $wizard->getActiveStepIndex());
		$this->assertStringContainsString('[b]', $output);
	}

	public function testMoveToByStepIdCancelledRestoresTheCurrentStep()
	{
		$wizard = $this->createWizard();
		PradoUnit::setProp($wizard, '_cancelNavigation', true);
		$this->assertTrue($wizard->bubbleEvent($this, $this->command(TWizard::CMD_MOVETO, 'c')));
		$this->assertSame(0, $wizard->getActiveStepIndex());
	}

	public function testPreviousStepIndexWithoutHistory()
	{
		$wizard = $this->createWizard();
		$this->assertSame(-1, PradoUnit::invoke($wizard, 'getPreviousStepIndex', false));
		$this->assertSame(-1, PradoUnit::invoke($wizard, 'getPreviousStepIndex', true));
		$this->assertFalse(PradoUnit::invoke($wizard, 'allowNavigationToPreviousStep'));
		$this->assertSame([], $this->history($wizard));
	}

	public function testCommandsWithoutAnActiveStepAreNotHandled()
	{
		$wizard = $this->createWizard([]);
		$this->recordEvents($wizard);
		$this->assertFalse($wizard->bubbleEvent($this, $this->command(TWizard::CMD_NEXT)));
		$this->assertFalse($wizard->bubbleEvent($this, $this->command('Save')));
		$this->assertTrue($wizard->bubbleEvent($this, $this->command(TWizard::CMD_CANCEL)));
		$this->assertSame(['CancelButtonClick'], $this->events);
	}
}
