<?php

/**
 * TMvcActionEventParameter class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\TPropertyValue;

/**
 * TMvcActionEventParameter class
 *
 * TMvcActionEventParameter is the parameter of {@see TController::onBeforeAction()}
 * and {@see TController::onAfterAction()}.
 *
 * | Event | A handler may |
 * |---|---|
 * | `onBeforeAction` | change {@see setArguments() Arguments}; set {@see setCancel() Cancel} to skip the action, and {@see setResult() Result} to answer in its place |
 * | `onAfterAction` | read or replace {@see setResult() Result} |
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TMvcActionEventParameter extends \Prado\TEventParameter
{
	/**
	 * @var TController the controller.
	 */
	private TController $_controller;

	/**
	 * @var string the action ID.
	 */
	private string $_actionID;

	/**
	 * @var string the controller method.
	 */
	private string $_method;

	/**
	 * @var array the arguments of the method.
	 */
	private array $_arguments;

	/**
	 * @var mixed the result of the action.
	 */
	private mixed $_result = null;

	/**
	 * @var bool whether the action is skipped.
	 */
	private bool $_cancel = false;

	/**
	 * Constructor.
	 * @param TController $controller the controller.
	 * @param string $actionID the action ID.
	 * @param string $method the controller method.
	 * @param array $arguments the arguments of the method.
	 */
	public function __construct(TController $controller, string $actionID, string $method, array $arguments = [])
	{
		$this->_controller = $controller;
		$this->_actionID = $actionID;
		$this->_method = $method;
		$this->_arguments = $arguments;
		parent::__construct();
	}

	/**
	 * @return TController the controller.
	 */
	public function getController(): TController
	{
		return $this->_controller;
	}

	/**
	 * @return string the action ID.
	 */
	public function getActionID(): string
	{
		return $this->_actionID;
	}

	/**
	 * @return string the controller method.
	 */
	public function getMethod(): string
	{
		return $this->_method;
	}

	/**
	 * @return array the arguments of the method, in parameter order.
	 */
	public function getArguments(): array
	{
		return $this->_arguments;
	}

	/**
	 * @param array $value the arguments of the method, in parameter order.
	 */
	public function setArguments(array $value): void
	{
		$this->_arguments = $value;
	}

	/**
	 * @return mixed the result of the action, `null` before it runs.
	 */
	public function getResult(): mixed
	{
		return $this->_result;
	}

	/**
	 * @param mixed $value the result the service writes.
	 */
	public function setResult(mixed $value): void
	{
		$this->_result = $value;
	}

	/**
	 * @return bool whether the action is skipped, `false` by default.
	 */
	public function getCancel(): bool
	{
		return $this->_cancel;
	}

	/**
	 * @param bool|string $value whether the action is skipped.
	 */
	public function setCancel(bool|string $value): void
	{
		$this->_cancel = TPropertyValue::ensureBoolean($value);
	}
}
