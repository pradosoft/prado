<?php

namespace Prado\Test\Unit\Web\Mvc\Controllers;

use Prado\Web\Mvc\TController;

class BlogPostController extends TController
{
	public function actionIndex(): string
	{
		return 'blog-post.index';
	}

	public function actionViewAll(): string
	{
		return 'blog-post.view-all';
	}
}
