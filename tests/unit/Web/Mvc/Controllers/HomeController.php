<?php

namespace Prado\Test\Unit\Web\Mvc\Controllers;

use Prado\Web\Mvc\TController;

class HomeController extends TController
{
	public function actionIndex(): string
	{
		return 'home.index';
	}
}
