<?php

namespace Prado\Test\Unit\Web\Mvc\Controllers\Admin;

use Prado\Web\Mvc\TController;

class PostController extends TController
{
	public function actionEdit(): string
	{
		return 'admin.post.edit';
	}
}
