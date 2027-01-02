<?php

namespace Prado\Test\Unit\Web\Mvc;

use Prado\Web\Mvc\TMvcService;

/**
 * Exposes the protected methods of TMvcService.
 */
class TestMvcService extends TMvcService
{
	/**
	 * @param string $method a method of the service.
	 * @param mixed $args its arguments.
	 * @return mixed its result.
	 */
	public function call(string $method, mixed ...$args): mixed
	{
		return $this->$method(...$args);
	}
}
