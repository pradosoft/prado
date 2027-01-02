<?php

namespace Prado\Test\Unit\Web\Mvc\Controllers;

use Prado\Web\Mvc\TController;

class PostController extends TController
{
	public function actionIndex(int $page = 1): string
	{
		return 'post.index:' . $page;
	}

	public function actionView(int $id): string
	{
		return 'post.view:' . $id;
	}
}
