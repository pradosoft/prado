<?php

namespace Prado\Test\Unit\Web\UI;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\Test\Unit\Harness\Traits\TPageLifecycleTrait;
use Prado\Test\Unit\Harness\Web\UI\TTestLifecyclePage;
use Prado\Test\Unit\Harness\Web\UI\TTestPageStatePersister;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TControl;
use Prado\Web\UI\TForm;
use Prado\Web\UI\TPage;
use Prado\Web\UI\TViewStateMode;
use Prado\Web\UI\WebControls\TCheckBox;
use Prado\Web\UI\WebControls\TLabel;

/**
 * Control with one view state value and one control state value.
 */
class TControlViewStateModeTestControl extends TControl
{
	public function getValue()
	{
		return $this->getViewState('Value', 'default');
	}

	public function setValue($value)
	{
		$this->setViewState('Value', $value, 'default');
	}

	public function getKept()
	{
		return $this->getControlState('Kept', 'default');
	}

	public function setKept($value)
	{
		$this->setControlState('Kept', $value, 'default');
	}

	/**
	 * Saves the state as {@see TPage} does and returns a copy of it.
	 */
	public function save(): array
	{
		$state = &$this->saveStateRecursive($this->getEnableViewState());
		return unserialize(serialize($state));
	}

	/**
	 * Loads the state as {@see TPage} does.
	 */
	public function load(array $state): void
	{
		$this->loadStateRecursive($state, $this->getEnableViewState());
	}
}

class TControlViewStateModeTest extends \PHPUnit\Framework\TestCase
{
	use TPageLifecycleTrait;

	protected function setUp(): void
	{
		$this->resetPageState();
	}

	protected function tearDown(): void
	{
		$this->resetPageState();
	}

	private function newControl(string $id): TControlViewStateModeTestControl
	{
		$control = new TControlViewStateModeTestControl();
		$control->setID($id);
		$control->trackViewState(true);
		return $control;
	}

	/**
	 * Builds the chain root, child, grandchild.
	 * @param array $modes the ViewStateMode of each control, null for the default
	 * @param array $disabled the positions of the controls with EnableViewState off
	 * @return TControlViewStateModeTestControl[]
	 */
	private function tree(array $modes = [], array $disabled = []): array
	{
		$controls = [$this->newControl('root'), $this->newControl('child'), $this->newControl('grand')];
		foreach ($controls as $i => $control) {
			if (isset($modes[$i])) {
				$control->setViewStateMode($modes[$i]);
			}
			if (in_array($i, $disabled, true)) {
				$control->setEnableViewState(false);
			}
		}
		$controls[0]->getControls()->add($controls[1]);
		$controls[1]->getControls()->add($controls[2]);
		return $controls;
	}

	private function fill(array $controls): array
	{
		foreach ($controls as $control) {
			$control->setValue('saved-' . $control->getID());
			$control->setKept('kept-' . $control->getID());
		}
		return $controls;
	}

	// -----------------------------------------------------------------------
	// Property and flags
	// -----------------------------------------------------------------------

	public function testDefaultModeIsInherit(): void
	{
		$control = new TControl();
		$this->assertSame(TViewStateMode::Inherit, $control->getViewStateMode());
		$this->assertTrue($control->getEnableViewState());
		$this->assertTrue($control->getEnableViewState(true));
	}

	public function testModeSetsExactlyItsFlag(): void
	{
		$control = new TControl();
		$flags = fn () => PradoUnit::getProp($control, '_flags') & (TControl::IS_VIEWSTATE_MODE_ENABLED | TControl::IS_VIEWSTATE_MODE_DISABLED);

		$control->setViewStateMode(TViewStateMode::Enabled);
		$this->assertSame(TViewStateMode::Enabled, $control->getViewStateMode());
		$this->assertSame(TControl::IS_VIEWSTATE_MODE_ENABLED, $flags());

		$control->setViewStateMode(TViewStateMode::Disabled);
		$this->assertSame(TViewStateMode::Disabled, $control->getViewStateMode());
		$this->assertSame(TControl::IS_VIEWSTATE_MODE_DISABLED, $flags());

		$control->setViewStateMode(TViewStateMode::Inherit);
		$this->assertSame(TViewStateMode::Inherit, $control->getViewStateMode());
		$this->assertSame(0, $flags());
	}

	public function testModeDoesNotChangeEnableViewState(): void
	{
		$control = new TControl();
		$control->setViewStateMode(TViewStateMode::Disabled);
		$this->assertTrue($control->getEnableViewState());
		$control->setEnableViewState(false);
		$control->setViewStateMode(TViewStateMode::Enabled);
		$this->assertFalse($control->getEnableViewState());
	}

	public function testInvalidModeThrows(): void
	{
		$control = new TControl();
		$control->setViewStateMode(TViewStateMode::Enabled);
		try {
			$control->setViewStateMode('Sometimes');
			$this->fail('TInvalidDataValueException expected');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame(TViewStateMode::Enabled, $control->getViewStateMode());
		}
	}

	// -----------------------------------------------------------------------
	// getEnableViewState(true) and saving
	// -----------------------------------------------------------------------

	public static function arrangementProvider(): array
	{
		$e = TViewStateMode::Enabled;
		$d = TViewStateMode::Disabled;
		$i = TViewStateMode::Inherit;
		// modes, EnableViewState=false positions, controls that keep view state
		return [
			'all inherit' => [[], [], [true, true, true]],
			'root disabled' => [[$d], [], [false, false, false]],
			'child enabled under disabled root' => [[$d, $e], [], [false, true, true]],
			'grand disabled under enabled child' => [[$d, $e, $d], [], [false, true, false]],
			'grand inherit under enabled child' => [[$d, $e, $i], [], [false, true, true]],
			'grand enabled under disabled' => [[$d, $i, $e], [], [false, false, true]],
			'root enabled' => [[$e], [], [true, true, true]],
			'child disabled' => [[$i, $d], [], [true, false, false]],
			'root EnableViewState off' => [[], [0], [false, false, false]],
			'enabled control with EnableViewState off' => [[$i, $e], [1], [true, false, false]],
			'enabled descendant of EnableViewState off and enabled' => [[$i, $e, $e], [1], [true, false, true]],
			'enabled under EnableViewState off ancestor' => [[$i, $e], [0], [false, true, true]],
			'enabled grand under EnableViewState off root' => [[$i, $i, $e], [0], [false, false, true]],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('arrangementProvider')]
	public function testEnableViewStateWithParents(array $modes, array $disabled, array $expected): void
	{
		$controls = $this->tree($modes, $disabled);
		$this->assertSame($expected, array_map(fn ($c) => $c->getEnableViewState(true), $controls));
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('arrangementProvider')]
	public function testSaveKeepsViewStateWhereEnabledAndControlStateEverywhere(array $modes, array $disabled, array $expected): void
	{
		$controls = $this->fill($this->tree($modes, $disabled));
		$state = $controls[0]->save();
		$levels = [$state, $state['child'], $state['child']['grand']];
		foreach ($levels as $i => $level) {
			$id = $controls[$i]->getID();
			$this->assertSame($expected[$i], isset($level[0]), "view state of $id");
			if ($expected[$i]) {
				$this->assertSame('saved-' . $id, $level[0]['Value']);
			}
			$this->assertSame('kept-' . $id, $level[1]['Kept'], "control state of $id");
		}
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('arrangementProvider')]
	public function testLoadMirrorsSave(array $modes, array $disabled, array $expected): void
	{
		// A state holding every value, saved by a tree that keeps everything.
		$source = $this->fill($this->tree());
		$state = $source[0]->save();

		$controls = $this->tree($modes, $disabled);
		foreach ($controls as $control) {
			$control->setValue('code');
		}
		$controls[0]->load($state);
		foreach ($controls as $i => $control) {
			$id = $control->getID();
			$this->assertSame($expected[$i] ? 'saved-' . $id : 'code', $control->getValue(), "value of $id");
			$this->assertSame('kept-' . $id, $control->getKept(), "control state of $id");
		}
	}

	public function testSaveOfADisabledTreeWithoutControlStateIsEmpty(): void
	{
		$controls = $this->tree([TViewStateMode::Disabled]);
		foreach ($controls as $control) {
			$control->setValue('x');
		}
		$this->assertSame([], $controls[0]->save());
	}

	public function testDefaultValuesAreNotStored(): void
	{
		$controls = $this->tree();
		$this->assertSame([], $controls[0]->save());
	}

	// -----------------------------------------------------------------------
	// Controls added after the state is loaded
	// -----------------------------------------------------------------------

	public static function lateChildProvider(): array
	{
		$e = TViewStateMode::Enabled;
		$d = TViewStateMode::Disabled;
		// root mode, parent mode, late child mode, whether the saved value is loaded
		return [
			'disabled root' => [$d, null, null, false],
			'disabled parent' => [null, $d, null, false],
			'disabled child' => [null, null, $d, false],
			'inherit' => [null, null, null, true],
			'enabled parent under disabled root' => [$d, $e, null, true],
			'enabled child under disabled root' => [$d, null, $e, true],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('lateChildProvider')]
	public function testControlAddedAfterLoad(?string $rootMode, ?string $parentMode, ?string $childMode, bool $loaded): void
	{
		// The state keeps the late child's value, as saved while view state was enabled.
		$source = $this->fill($this->tree());
		$state = $source[0]->save();

		$root = $this->newControl('root');
		$parent = $this->newControl('child');
		$late = $this->newControl('grand');
		if ($rootMode) {
			$root->setViewStateMode($rootMode);
		}
		if ($parentMode) {
			$parent->setViewStateMode($parentMode);
		}
		if ($childMode) {
			$late->setViewStateMode($childMode);
		}
		$root->getControls()->add($parent);
		$root->load($state);

		$late->setValue('code');
		$parent->getControls()->add($late);
		$this->assertSame($loaded ? 'saved-grand' : 'code', $late->getValue());
		$this->assertSame('kept-grand', $late->getKept());
	}

	// -----------------------------------------------------------------------
	// Postback
	// -----------------------------------------------------------------------

	private function newPage(?callable $build = null): TTestLifecyclePage
	{
		$page = new TTestLifecyclePage();
		$page->setViewStateMode(TViewStateMode::Disabled);
		$page->build = $build;
		return $page;
	}

	public function testPostBackOfADisabledPageKeepsOnlyTheEnabledControl(): void
	{
		$labels = [];
		$build = function (TTestLifecyclePage $page, TForm $form) use (&$labels) {
			foreach (['Plain', 'Kept'] as $id) {
				$labels[$id] = new TLabel();
				$labels[$id]->setID($id);
				if ($id === 'Kept') {
					$labels[$id]->setViewStateMode(TViewStateMode::Enabled);
				}
				$form->getControls()->add($labels[$id]);
			}
		};
		$page = $this->newPage($build);
		$page->load = function ($page) use (&$labels) {
			$labels['Plain']->setText('one');
			$labels['Kept']->setText('two');
			$page->setViewState('PageValue', 1);
		};
		$this->runPage($page);
		$this->assertArrayNotHasKey(0, TTestPageStatePersister::$state);

		$page = $this->newPage($build);
		$seen = [];
		$page->load = function ($page) use (&$labels, &$seen) {
			$seen = [$labels['Plain']->getText(), $labels['Kept']->getText(), $page->getViewState('PageValue', 0)];
		};
		$this->runPage($page, [TPage::FIELD_PAGESTATE => 'state']);
		$this->assertTrue($page->getIsPostBack());
		$this->assertSame(['', 'two', 0], $seen);
	}

	/**
	 * TPage keeps its list of controls that need post data in control state. A Disabled
	 * page still has that list, so an Enabled check box that the user clears, and so
	 * posts nothing, is unchecked.
	 */
	public function testPostBackClearsAnEnabledCheckBoxOnADisabledPage(): void
	{
		$box = null;
		$build = function (TTestLifecyclePage $page, TForm $form) use (&$box) {
			$box = new TCheckBox();
			$box->setID('Box');
			$box->setViewStateMode(TViewStateMode::Enabled);
			$form->getControls()->add($box);
		};
		$page = $this->newPage($build);
		$page->load = function () use (&$box) {
			$box->setChecked(true);
		};
		$this->runPage($page);

		$page = $this->newPage($build);
		$this->runPage($page, [TPage::FIELD_PAGESTATE => 'state']);
		$this->assertFalse($box->getChecked());
	}
}
