<?php

namespace Prado\Test\Unit\Web\Mvc;

use Prado\Prado;
use Prado\Test\Unit\Harness\Web\TTestRecordingResponse;
use Prado\Test\Unit\Harness\Web\TTestUrlAssetManager;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Mvc\TMvcTemplateBehavior;
use Prado\Web\Mvc\TMvcView;
use Prado\Web\UI\TPage;
use Prado\Web\UI\TTemplate;

/**
 * Saves and restores the application and request state the MVC tests change.
 */
trait MvcTestTrait
{
	private array $_mvcSaved = [];

	protected function saveMvcState(): void
	{
		$app = Prado::getApplication();
		$request = $app->getRequest();
		$this->_mvcSaved = [
			'server' => $_SERVER,
			'post' => $_POST,
			'service' => PradoUnit::getProp($app, '_service'),
			'authRules' => PradoUnit::getProp($app, '_authRules'),
			'response' => PradoUnit::getProp($app, '_response'),
			'assets' => PradoUnit::getProp($app, '_assetManager'),
			'globalization' => PradoUnit::getProp($app, '_globalization'),
			'handler' => $app->getErrorHandler(),
			'mode' => $app->getMode(),
		];
		foreach (['_pathInfo', '_serviceParam', '_items', '_urlFormat'] as $name) {
			$this->_mvcSaved['request'][$name] = PradoUnit::getProp($request, $name);
		}
	}

	protected function restoreMvcState(): void
	{
		$app = Prado::getApplication();
		$request = $app->getRequest();
		TMvcTemplateBehavior::detachFromTemplates();
		$_SERVER = $this->_mvcSaved['server'];
		$_POST = $this->_mvcSaved['post'];
		PradoUnit::setProp($app, '_service', $this->_mvcSaved['service']);
		PradoUnit::setProp($app, '_authRules', $this->_mvcSaved['authRules']);
		PradoUnit::setProp($app, '_response', $this->_mvcSaved['response']);
		PradoUnit::setProp($app, '_assetManager', $this->_mvcSaved['assets']);
		PradoUnit::setProp($app, '_globalization', $this->_mvcSaved['globalization']);
		$app->setErrorHandler($this->_mvcSaved['handler']);
		$app->setMode($this->_mvcSaved['mode']);
		foreach ($this->_mvcSaved['request'] as $name => $value) {
			PradoUnit::setProp($request, $name, $value);
		}
	}

	protected function viewsPath(): string
	{
		return realpath(__DIR__ . '/views');
	}

	protected function newService(string $id = 'mvc'): TestMvcService
	{
		$service = new TestMvcService();
		$service->setID($id);
		$service->setControllerNamespace('Prado\\Test\\Unit\\Web\\Mvc\\Controllers');
		$service->setViewPath($this->viewsPath());
		return $service;
	}

	protected function useService(TestMvcService $service): void
	{
		PradoUnit::setProp(Prado::getApplication(), '_service', $service);
	}

	protected function useResponse(): TTestRecordingResponse
	{
		$response = new TTestRecordingResponse();
		PradoUnit::setProp(Prado::getApplication(), '_response', $response);
		return $response;
	}

	protected function setRequest(string $verb, string $path = '', string $param = '', array $items = []): void
	{
		$request = Prado::getApplication()->getRequest();
		$_SERVER['REQUEST_METHOD'] = $verb;
		PradoUnit::setProp($request, '_pathInfo', $path);
		PradoUnit::setProp($request, '_serviceParam', $param);
		PradoUnit::setProp($request, '_items', $items);
	}

	/**
	 * @return TMvcView a view of a template given as source, relative views starting at views/post.
	 */
	protected function sourceView(string $source, array $variables = []): TMvcView
	{
		$view = new TMvcView();
		$view->setViewPath($this->viewsPath());
		$view->setTemplate(new TTemplate($source, $this->viewsPath() . '/post'));
		$view->setTemplateVariables($variables);
		return $view;
	}

	protected function renderSource(string $source, array $variables = []): string
	{
		return $this->sourceView($source, $variables)->renderToString();
	}

	/**
	 * Runs a hosted view through a page, as a GET, or as a post back of the given fields.
	 */
	protected function runHosted(TMvcView $view, array $post = []): string
	{
		$app = Prado::getApplication();
		PradoUnit::setProp($app, '_assetManager', new TTestUrlAssetManager());
		$this->useResponse();
		$this->setRequest($post === [] ? 'GET' : 'POST', '', '', $post);
		$_POST = $post;
		$level = ob_get_level();
		ob_start();
		try {
			return $view->renderToString();
		} finally {
			while (ob_get_level() > $level) {
				ob_end_clean();
			}
		}
	}

	/**
	 * @return array the post data of a click on the Save button of a rendered page.
	 */
	protected function postBackData(string $html, ?string $text = null): array
	{
		preg_match_all('/<input[^>]*>/', $html, $inputs);
		$post = [];
		foreach ($inputs[0] as $input) {
			if (!preg_match('/name="([^"]*)"/', $input, $name)) {
				continue;
			}
			preg_match('/value="([^"]*)"/', $input, $value);
			$value = html_entity_decode($value[1] ?? '', ENT_QUOTES);
			if (str_starts_with($name[1], 'PRADO_')) {
				$post[$name[1]] = $value;
			} elseif (str_contains($input, 'type="submit"')) {
				$post[$name[1]] = $value;
			} elseif (str_contains($input, 'type="text"')) {
				$post[$name[1]] = $text ?? $value;
			}
		}
		$this->assertArrayHasKey(TPage::FIELD_PAGESTATE, $post);
		return $post;
	}
}
