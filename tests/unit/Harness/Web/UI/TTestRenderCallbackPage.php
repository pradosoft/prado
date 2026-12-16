<?php

/**
 * TTestRenderCallbackPage class file.
 *
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\Web\UI;

use Prado\Web\THttpResponse;
use Prado\Web\UI\ActiveControls\TActivePageAdapter;
use Prado\Web\UI\ActiveControls\TCallbackClientScript;
use Prado\Web\UI\ActiveControls\TCallbackResponseAdapter;

/**
 * TTestRenderCallbackPage is a {@see TTestCallbackPage} that also accepts controls for
 * deferred callback rendering, as replacing the content of a control does.
 *
 * The page has an adapter that registers controls without touching the application
 * response, and a callback client that writes to a callback response of its own.
 * {@see getRegisteredControls} lists the controls registered for rendering.
 *
 * @since 4.3.3
 */
class TTestRenderCallbackPage extends TTestCallbackPage
{
	/**
	 * @var ?TActivePageAdapter the adapter that registers controls for rendering
	 */
	private ?TActivePageAdapter $_renderAdapter = null;

	/**
	 * @var ?TCallbackClientScript the callback client of the page
	 */
	private ?TCallbackClientScript $_renderClient = null;

	/**
	 * @return TActivePageAdapter the adapter that registers controls for rendering
	 */
	public function getAdapter()
	{
		return $this->_renderAdapter ??= new class() extends TActivePageAdapter {
			public function __construct()
			{
			}
		};
	}

	/**
	 * @return TCallbackClientScript the one callback client of the page
	 */
	public function getCallbackClient()
	{
		if ($this->_renderClient === null) {
			$response = new THttpResponse();
			$response->setAdapter(new TCallbackResponseAdapter($response));
			$this->_renderClient = new class($response) extends TCallbackClientScript {
				public function __construct(private THttpResponse $_testResponse)
				{
					parent::__construct();
				}
				public function getResponse()
				{
					return $this->_testResponse;
				}
			};
		}
		return $this->_renderClient;
	}
}
