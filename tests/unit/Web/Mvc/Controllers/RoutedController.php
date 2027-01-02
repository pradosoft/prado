<?php

namespace Prado\Test\Unit\Web\Mvc\Controllers;

use Prado\Web\Mvc\TController;
use Prado\Web\Mvc\TMvcRoute;

#[TMvcRoute(pattern: 'items')]
class RoutedController extends TController
{
	#[TMvcRoute('GET')]
	public function actionIndex(): string
	{
		return 'list';
	}

	#[TMvcRoute('GET', '{id:\d+}')]
	public function show(int $id, string $q = '-'): string
	{
		return 'show:' . $id . ':' . $q;
	}

	#[TMvcRoute('POST', '{id:\d+}', name: 'items.save')]
	#[TMvcRoute('PUT', '{id:\d+}/replace')]
	public function actionSave(int $id): string
	{
		return 'save:' . $id;
	}
}
