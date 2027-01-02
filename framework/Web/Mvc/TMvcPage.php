<?php

/**
 * TMvcPage class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Web\UI\TPage;

/**
 * TMvcPage class
 *
 * TMvcPage is the page that hosts a {@see TMvcView} whose templates hold `<com:>`
 * controls. {@see TMvcView::renderView()} creates it, adds the view as its only child
 * and runs it, so the controls of the view run the page lifecycle: post data,
 * validation, events, view state and callbacks.
 *
 * The page has no template of its own. The `<com:THead>` and `<com:TForm>` of the
 * document belong to the layout view.
 *
 * {@see getController() Controller} is the controller that renders the view. An
 * event handler written `OnClick="@save"` in a view template is its `save` method,
 * `Page.Controller.save`:
 *
 * ```php
 * public function actionEdit(int $id): TMvcView
 * {
 *     $this->_post = $this->findPost($id);
 *     return $this->render('edit', ['post' => $this->_post]);
 * }
 *
 * public function save($sender, $param): void
 * {
 *     // runs in the page lifecycle of the view, on the post back of the button
 *     $this->redirect($this->createUrl('post.view', ['id' => $this->_post->id]));
 * }
 * ```
 *
 * A post back is a request to the URL of the action, so the action runs again,
 * renders the view again, and the page raises the events.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TMvcPage extends TPage
{
	/**
	 * @var ?TController the controller that renders the hosted view.
	 */
	private ?TController $_controller = null;

	/**
	 * @return ?TController the controller that renders the hosted view.
	 */
	public function getController(): ?TController
	{
		return $this->_controller;
	}

	/**
	 * @param ?TController $value the controller that renders the hosted view.
	 */
	public function setController(?TController $value): void
	{
		$this->_controller = $value;
	}
}
