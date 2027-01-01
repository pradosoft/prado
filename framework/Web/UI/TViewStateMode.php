<?php

/**
 * TViewStateMode class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI;

/**
 * TViewStateMode class.
 *
 * The enumerable type for {@see TControl::setViewStateMode() TControl.ViewStateMode}:
 * whether a control and its descendants keep view state.
 *
 * | Value | View state of the control |
 * |-------|---------------------------|
 * | `Inherit` | as its parent; a control without a parent keeps view state |
 * | `Enabled` | kept, whatever its ancestors say |
 * | `Disabled` | not kept |
 *
 * A descendant set to `Inherit` follows the nearest ancestor that is `Enabled` or
 * `Disabled`. {@see TControl::setEnableViewState() EnableViewState} set to `false` on
 * a control turns its own view state off in every mode.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TViewStateMode extends \Prado\TEnumerable
{
	public const Inherit = 'Inherit';
	public const Enabled = 'Enabled';
	public const Disabled = 'Disabled';
}
