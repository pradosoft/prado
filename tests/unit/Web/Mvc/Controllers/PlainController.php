<?php

namespace Prado\Test\Unit\Web\Mvc\Controllers;

/**
 * A class with the controller suffix that is not a TController.
 */
class PlainController extends \Prado\TComponent
{
	public function actionIndex(): string
	{
		return 'plain';
	}
}
