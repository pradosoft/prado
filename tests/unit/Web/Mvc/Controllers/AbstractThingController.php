<?php

namespace Prado\Test\Unit\Web\Mvc\Controllers;

use Prado\Web\Mvc\TController;

abstract class AbstractThingController extends TController
{
	public function actionIndex(): string
	{
		return 'abstract';
	}
}
