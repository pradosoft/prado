<?php

/**
 * TAssetPosition class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web;

/**
 * TAssetPosition class.
 *
 * TAssetPosition defines where the scripts of a {@see TAssetBundle} render.
 *
 * | Value | Scripts render |
 * |---|---|
 * | `Head` | in the `<head>` of the page, by {@see \Prado\Web\UI\WebControls\THead} |
 * | `Form` | in the form, before the first control that needs them |
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TAssetPosition extends \Prado\TEnumerable
{
	public const Head = 'Head';

	public const Form = 'Form';
}
