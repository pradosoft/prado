<?php

/**
 * TMvcRoutePattern class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Web\Services\Rest\TRestRoutePattern;

/**
 * TMvcRoutePattern class
 *
 * TMvcRoutePattern is one declared route of a {@see TMvcService}: a URL pattern
 * bound to a {@see TController} class and the method that handles it. It is a
 * {@see \Prado\Web\Services\Rest\TRestRoutePattern}, so placeholders, inline
 * constraints, verbs, path matching apart from the verb, reverse routing and
 * authorization rules are the ones of a REST route.
 * {@see getController() Controller} and {@see getAction() Action} are the
 * `Resource` and `Method` of the REST route under the names of this layer.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TMvcRoutePattern extends TRestRoutePattern
{
	/**
	 * @return ?string the controller class.
	 */
	public function getController(): ?string
	{
		return $this->getResource();
	}

	/**
	 * @param ?string $value the controller class.
	 */
	public function setController(?string $value): void
	{
		$this->setResource($value);
	}

	/**
	 * @return ?string the controller method that handles the route.
	 */
	public function getAction(): ?string
	{
		return $this->getMethod();
	}

	/**
	 * @param ?string $value the controller method that handles the route.
	 */
	public function setAction(?string $value): void
	{
		$this->setMethod($value);
	}
}
