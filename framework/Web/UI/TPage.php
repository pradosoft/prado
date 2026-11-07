<?php

/**
 * TPage class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI;

use Prado\Collections\TList;
use Prado\Collections\TMap;
use Prado\Collections\TStack;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\THttpException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\IO\Compression\ICompressionConfigurable;
use Prado\IO\Compression\TCompressionConfig;
use Prado\Prado;
use Prado\TPropertyValue;
use Prado\Web\THttpRequest;
use Prado\Web\Javascripts\TJavaScript;
use Prado\Web\UI\ActiveControls\TActivePageAdapter;
use Prado\Web\UI\ActiveControls\TActiveUpdateMode;
use Prado\Web\UI\ActiveControls\TCallbackClientScript;
use Prado\Web\UI\WebControls\THead;
use Prado\Util\TUtf8Converter;

/**
 * TPage class
 *
 * TPage is the root of the control tree serving a page request. It is created
 * by {@see \Prado\Web\Services\TPageService}, which calls {@see run()} to
 * execute the page life cycles. The life cycle taken depends on the request
 * type: a normal request, a postback ({@see getIsPostBack IsPostBack}) or a
 * callback ({@see getIsCallback IsCallback}). A callback delegates its event
 * processing and its response rendering to {@see TActivePageAdapter}.
 *
 * A page contains at most one {@see TForm} and at most one
 * {@see \Prado\Web\UI\WebControls\THead}. Controls that post back call
 * {@see ensureRenderInForm()} while rendering to verify they are within the form.
 *
 * Post data is dispatched to the controls implementing
 * {@see \Prado\Web\UI\IPostBackDataHandler} by {@see processPostData()}.
 * The control named by the post data as the event target receives
 * {@see \Prado\Web\UI\IPostBackEventHandler::raisePostBackEvent()}.
 *
 * The state of the page and its controls is written to the client through
 * {@see getStatePersister StatePersister}. The state can be HMAC validated,
 * encrypted, compressed and serialized with igbinary, controlled by
 * {@see setEnableStateValidation EnableStateValidation},
 * {@see setEnableStateEncryption EnableStateEncryption},
 * {@see setEnableStateCompression EnableStateCompression} and
 * {@see setEnableStateIGBinary EnableStateIGBinary}.  Compression is a storage concern:
 * {@see getStateCompression() StateCompression} returns the settings of a persister that
 * holds its own, through {@see \Prado\IO\Compression\ICompressionConfigurable}, and
 * settings the page keeps for one that does not.
 * {@see setEnableStateCompression EnableStateCompression} reads and writes their
 * `Enabled`.  {@see setMaxStateSize MaxStateSize} caps the decompressed state that is
 * restored, so a small compressed state posted by a client cannot expand without limit.
 *
 * A postback or callback must carry the CSRF token of
 * {@see \Prado\Web\THttpRequest::getCsrfToken()} while
 * {@see setEnableCsrfValidation EnableCsrfValidation} is on. The form renders the token
 * in the {@see FIELD_CSRF_TOKEN} hidden field, and a callback response returns a fresh
 * one. A request without a valid token is refused with HTTP 400 before its state is
 * loaded; a postback through the query string is refused, since the token is read from
 * the POST body and the request header only.
 *
 * {@see setCallbackUpdateMode CallbackUpdateMode} is how a callback response updates
 * the markup of an active control that renders again, when the control's
 * `ActiveControl.UpdateMode` is Default: Replace (the default) or Morph.
 * {@see setCallbackViewTransition CallbackViewTransition} applies the client actions
 * of every callback response inside a view transition (`document.startViewTransition`).
 *
 * Validators add themselves to {@see getValidators Validators}. {@see validate()}
 * runs them, either all of them or those of a single validation group, and
 * {@see getIsValid IsValid} reports the outcome.
 *
 * {@see setTheme Theme} and {@see setStyleSheetTheme StyleSheetTheme} apply skins
 * to the controls of the page and contribute their stylesheet and javascript
 * files. {@see getClientScript ClientScript} collects the client-side scripts,
 * stylesheets and hidden fields to be rendered.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 3.0
 * @method TActivePageAdapter getAdapter()
 * @method \Prado\Web\Services\TPageService getService()
 */
class TPage extends TTemplateControl
{
	/**
	 * system post fields
	 */
	public const FIELD_POSTBACK_TARGET = 'PRADO_POSTBACK_TARGET';
	public const FIELD_POSTBACK_PARAMETER = 'PRADO_POSTBACK_PARAMETER';
	/**
	 * @deprecated since 4.4.0. No client script posts this field, and the page ignores it.
	 */
	public const FIELD_LASTFOCUS = 'PRADO_LASTFOCUS';
	public const FIELD_PAGESTATE = 'PRADO_PAGESTATE';
	public const FIELD_CALLBACK_TARGET = 'PRADO_CALLBACK_TARGET';
	public const FIELD_CALLBACK_PARAMETER = 'PRADO_CALLBACK_PARAMETER';
	/**
	 * The hidden field carrying the CSRF token, {@see \Prado\Web\THttpRequest::CSRF_TOKEN_FIELD}.
	 * @since 4.4.0
	 */
	public const FIELD_CSRF_TOKEN = THttpRequest::CSRF_TOKEN_FIELD;
	/**
	 * The largest page state, in bytes, restored when {@see setMaxStateSize MaxStateSize} is not set: 4 MiB.
	 * @since 4.4.0
	 */
	public const DEFAULT_MAX_STATE_SIZE = 4194304;

	/**
	 * @var array system post fields
	 */
	private static $_systemPostFields = [
		'PRADO_POSTBACK_TARGET' => true,
		'PRADO_POSTBACK_PARAMETER' => true,
		'PRADO_LASTFOCUS' => true, // deprecated since 4.4.0
		'PRADO_PAGESTATE' => true,
		'PRADO_CALLBACK_TARGET' => true,
		'PRADO_CALLBACK_PARAMETER' => true,
		'PRADO_CSRF_TOKEN' => true,
	];
	/**
	 * @var TForm form instance
	 */
	private $_form;
	/**
	 * @var THead head instance
	 */
	private $_head;
	/**
	 * @var TList list of registered validators
	 */
	private $_validators;
	/**
	 * @var bool if validation has been performed
	 */
	private $_validated = false;
	/**
	 * @var TTheme page theme
	 */
	private $_theme;
	/**
	 * @var string page title set when Head is not in page yet
	 */
	private ?string $_title = null;
	/**
	 * @var TTheme page stylesheet theme
	 */
	private $_styleSheet;
	/**
	 * @var TClientScriptManager client script manager
	 */
	private $_clientScript;
	/**
	 * @var ?\Prado\Web\THttpRequest data post back by user, null if not a postback
	 */
	protected $_postData;
	/**
	 * @var TMap postback data that is not handled during first invocation of LoadPostData.
	 */
	protected $_restPostData;
	/**
	 * @var array list of controls whose data have been changed due to the postback
	 */
	protected $_controlsPostDataChanged = [];
	/**
	 * @var array list of controls that need to load post data in the current request
	 */
	protected $_controlsRequiringPostData = [];
	/**
	 * @var array list of controls that need to load post data in the next postback
	 */
	protected $_controlsRegisteredForPostData = [];
	/**
	 * @var \Prado\Web\UI\TControl control that needs to raise postback event
	 */
	private $_postBackEventTarget;
	/**
	 * @var string postback event parameter
	 */
	private $_postBackEventParameter;
	/**
	 * @var bool whether the form has been rendered
	 */
	protected $_formRendered = false;
	/**
	 * @var bool whether the current rendering is within a form
	 */
	protected $_inFormRender = false;
	/**
	 * @var string|TControl the control or the ID of the element on the page to be focused when the page is sent back to user
	 */
	private $_focus;
	/**
	 * @var string page path to this page
	 */
	private $_pagePath = '';
	/**
	 * @var bool whether page state should be HMAC validated
	 */
	private $_enableStateValidation = true;
	/**
	 * @var bool whether a postback or callback must carry a valid CSRF token
	 * @since 4.4.0
	 */
	private $_enableCsrfValidation = true;
	/**
	 * @var string how a callback updates re-rendered active controls, a TActiveUpdateMode
	 */
	private $_callbackUpdateMode = TActiveUpdateMode::Replace;
	/**
	 * @var bool whether every callback response applies its client actions in a view transition
	 */
	private $_callbackViewTransition = false;
	/**
	 * @var string the service worker the page registers; empty selects the page service's
	 */
	private $_serviceWorker = '';
	/**
	 * @var bool whether page state should be encrypted
	 */
	private $_enableStateEncryption = false;
	/**
	 * @var bool whether to use the igbinary serializer if available
	 * @since 4.1
	 */
	private $_enableStateIGBinary = true;
	/**
	 * @var int the largest page state, in bytes, that is restored; 0 for no limit
	 * @since 4.4.0
	 */
	private int $_maxStateSize = self::DEFAULT_MAX_STATE_SIZE;
	/**
	 * @var string page state persister class name
	 */
	private $_statePersisterClass = \Prado\Web\UI\TPageStatePersister::class;
	/**
	 * @var mixed page state persister
	 */
	private $_statePersister;
	/**
	 * @var ?TCompressionConfig compression settings the page holds: for a persister that
	 *   holds none, and for the next persister when {@see setStatePersisterClass()}
	 *   replaces the class
	 * @since 4.4.0
	 */
	private $_stateCompression;
	/**
	 * @var TStack stack used to store currently active caching controls
	 */
	private $_cachingStack;
	/**
	 * @var string state string to be stored on the client side
	 */
	private $_clientState = '';
	/**
	 * @var bool true if loading post data.
	 */
	protected $_isLoadingPostData = false;
	/**
	 * @var bool whether client supports javascript
	 */
	private $_enableJavaScript = true;
	/**
	 * @var ?THtmlWriter current html render writer
	 */
	private $_writer;

	/**
	 * Constructor.
	 * Sets the page object to itself.
	 * Derived classes must call parent implementation.
	 */
	public function __construct()
	{
		$this->setPage($this);
		parent::__construct();
	}

	/**
	 * TPage does autoGlobalListen and unlisten.  Developers
	 * may put fx events in the page that need to be picked up.
	 *
	 * @return bool returns true
	 */
	public function getAutoGlobalListen()
	{
		return true;
	}

	/**
	 * Runs through the page lifecycles.
	 * The life cycle run depends on the request type: normal, postback or callback.
	 * @param \Prado\Web\UI\THtmlWriter $writer the HTML writer
	 */
	public function run($writer)
	{
		Prado::trace("Running page life cycles", TPage::class);
		$this->_writer = $writer;

		$this->determinePostBackMode();

		if ($this->getIsPostBack()) {
			if ($this->getIsCallback()) {
				$this->processCallbackRequest($writer);
			} else {
				$this->processPostBackRequest($writer);
			}
		} else {
			$this->processNormalRequest($writer);
		}

		$this->_writer = null;
	}

	protected function processNormalRequest($writer)
	{
		Prado::trace("Page onPreInit()", TPage::class);
		$this->onPreInit(null);

		Prado::trace("Page initRecursive()", TPage::class);
		$this->initRecursive();

		Prado::trace("Page onInitComplete()", TPage::class);
		$this->onInitComplete(null);

		Prado::trace("Page onPreLoad()", TPage::class);
		$this->onPreLoad(null);
		Prado::trace("Page loadRecursive()", TPage::class);
		$this->loadRecursive();
		Prado::trace("Page onLoadComplete()", TPage::class);
		$this->onLoadComplete(null);

		Prado::trace("Page preRenderRecursive()", TPage::class);
		$this->preRenderRecursive();
		Prado::trace("Page onPreRenderComplete()", TPage::class);
		$this->onPreRenderComplete(null);

		Prado::trace("Page savePageState()", TPage::class);
		$this->savePageState();
		Prado::trace("Page onSaveStateComplete()", TPage::class);
		$this->onSaveStateComplete(null);

		Prado::trace("Page renderControl()", TPage::class);
		$this->renderControl($writer);
		Prado::trace("Page unloadRecursive()", TPage::class);
		$this->unloadRecursive();
	}

	protected function processPostBackRequest($writer)
	{
		Prado::trace("Page onPreInit()", TPage::class);
		$this->onPreInit(null);

		Prado::trace("Page initRecursive()", TPage::class);
		$this->initRecursive();

		Prado::trace("Page onInitComplete()", TPage::class);
		$this->onInitComplete(null);

		$this->ensureCsrfToken();
		$this->_restPostData = new TMap();
		Prado::trace("Page loadPageState()", TPage::class);
		$this->loadPageState();
		Prado::trace("Page processPostData()", TPage::class);
		$this->processPostData($this->_postData, true);
		Prado::trace("Page onPreLoad()", TPage::class);
		$this->onPreLoad(null);
		Prado::trace("Page loadRecursive()", TPage::class);
		$this->loadRecursive();
		Prado::trace("Page processPostData()", TPage::class);
		$this->processPostData($this->_restPostData, false);
		Prado::trace("Page raiseChangedEvents()", TPage::class);
		$this->raiseChangedEvents();
		Prado::trace("Page raisePostBackEvent()", TPage::class);
		$this->raisePostBackEvent();
		Prado::trace("Page onLoadComplete()", TPage::class);
		$this->onLoadComplete(null);

		Prado::trace("Page preRenderRecursive()", TPage::class);
		$this->preRenderRecursive();
		Prado::trace("Page onPreRenderComplete()", TPage::class);
		$this->onPreRenderComplete(null);

		Prado::trace("Page savePageState()", TPage::class);
		$this->savePageState();
		Prado::trace("Page onSaveStateComplete()", TPage::class);
		$this->onSaveStateComplete(null);

		Prado::trace("Page renderControl()", TPage::class);
		$this->renderControl($writer);
		Prado::trace("Page unloadRecursive()", TPage::class);
		$this->unloadRecursive();
	}

	protected static function decodeUTF8($data, $enc)
	{
		if (is_array($data)) {
			foreach ($data as $k => $v) {
				$data[$k] = self::decodeUTF8($v, $enc);
			}
			return $data;
		} elseif (is_string($data)) {
			return TUtf8Converter::fromUTF8($data, $enc . '//IGNORE');
		} else {
			return $data;
		}
	}

	/**
	 * Sets the Adapter to a TActivePageAdapter and runs the callback life cycle.
	 * The callback parameter is JSON decoded and the post data is decoded from
	 * UTF-8 to the application charset. The adapter raises the callback event
	 * and renders the callback response.
	 * @param \Prado\Web\UI\THtmlWriter $writer the HTML writer
	 */
	protected function processCallbackRequest($writer)
	{
		$this->setAdapter(new TActivePageAdapter($this));

		$callbackEventParameter = $this->getRequest()->itemAt(TPage::FIELD_CALLBACK_PARAMETER);
		if ($callbackEventParameter && strlen($callbackEventParameter) > 0) {
			$this->_postData[TPage::FIELD_CALLBACK_PARAMETER] = TJavaScript::jsonDecode((string) $callbackEventParameter);
		}

		// Decode Callback postData from UTF-8 to current Charset
		if (($g = $this->getApplication()->getGlobalization(false)) !== null &&
			strtoupper($enc = $g->getCharset()) != 'UTF-8') {
			foreach ($this->_postData as $k => $v) {
				$this->_postData[$k] = self::decodeUTF8($v, $enc);
			}
		}

		Prado::trace("Page onPreInit()", TPage::class);
		$this->onPreInit(null);

		Prado::trace("Page initRecursive()", TPage::class);
		$this->initRecursive();

		Prado::trace("Page onInitComplete()", TPage::class);
		$this->onInitComplete(null);

		$this->ensureCsrfToken();
		$this->_restPostData = new TMap();
		Prado::trace("Page loadPageState()", TPage::class);
		$this->loadPageState();
		Prado::trace("Page processPostData()", TPage::class);
		$this->processPostData($this->_postData, true);
		Prado::trace("Page onPreLoad()", TPage::class);
		$this->onPreLoad(null);
		Prado::trace("Page loadRecursive()", TPage::class);
		$this->loadRecursive();

		Prado::trace("Page processPostData()", TPage::class);
		$this->processPostData($this->_restPostData, false);

		Prado::trace("Page raiseChangedEvents()", TPage::class);
		$this->raiseChangedEvents();


		$this->getAdapter()->processCallbackEvent($writer);

		/*
				Prado::trace("Page raisePostBackEvent()",TPage::class);
				$this->raisePostBackEvent();
		*/
		Prado::trace("Page onLoadComplete()", TPage::class);
		$this->onLoadComplete(null);

		Prado::trace("Page preRenderRecursive()", TPage::class);
		$this->preRenderRecursive();
		Prado::trace("Page onPreRenderComplete()", TPage::class);
		$this->onPreRenderComplete(null);

		Prado::trace("Page savePageState()", TPage::class);
		$this->savePageState();
		Prado::trace("Page onSaveStateComplete()", TPage::class);
		$this->onSaveStateComplete(null);

		/*
				Prado::trace("Page renderControl()",TPage::class);
				$this->renderControl($writer);
		*/
		$this->getAdapter()->renderCallbackResponse($writer);

		Prado::trace("Page unloadRecursive()", TPage::class);
		$this->unloadRecursive();
	}

	/**
	 * Gets the callback client script handler that allows javascript functions
	 * to be executed during the callback response.
	 * @return TCallbackClientScript interface to client-side javascript code.
	 */
	public function getCallbackClient()
	{
		if ($this->getAdapter() !== null) {
			return $this->getAdapter()->getCallbackClientHandler();
		} else {
			return new TCallbackClientScript();
		}
	}

	/**
	 * @return \Prado\Web\UI\TControl the control responsible for the current callback event,
	 * null if nonexistent
	 */
	public function getCallbackEventTarget()
	{
		return $this->getAdapter()->getCallbackEventTarget();
	}

	/**
	 * Registers a control to raise callback event in the current request.
	 * @param \Prado\Web\UI\TControl $control control registered to raise callback event.
	 */
	public function setCallbackEventTarget(TControl $control)
	{
		$this->getAdapter()->setCallbackEventTarget($control);
	}

	/**
	 * Callback parameter is decoded assuming JSON encoding.
	 * @return mixed callback event parameter
	 */
	public function getCallbackEventParameter()
	{
		return $this->getAdapter()->getCallbackEventParameter();
	}

	/**
	 * @param mixed $value callback event parameter
	 */
	public function setCallbackEventParameter($value)
	{
		$this->getAdapter()->setCallbackEventParameter($value);
	}

	/**
	 * @return ?TForm the form on the page, null if no form is registered yet
	 */
	public function getForm()
	{
		return $this->_form;
	}

	/**
	 * Registers a TForm instance to the page.
	 * Note, a page can contain at most one TForm instance.
	 * @param TForm $form the form on the page
	 * @throws TInvalidOperationException if this method is invoked twice or more.
	 */
	public function setForm(TForm $form)
	{
		if ($this->_form === null) {
			$this->_form = $form;
		} else {
			throw new TInvalidOperationException('page_form_duplicated');
		}
	}

	/**
	 * Returns a list of registered validators.
	 * If validation group is specified, only the validators in that group will be returned.
	 * @param null|string $validationGroup validation group
	 * @return TList registered validators in the requested group. If the group is null, all validators will be returned.
	 */
	public function getValidators($validationGroup = null)
	{
		if (!$this->_validators) {
			$this->_validators = new TList();
		}
		if (empty($validationGroup) === true) {
			return $this->_validators;
		} else {
			$list = new TList();
			foreach ($this->_validators as $validator) {
				if ($validator->getValidationGroup() === $validationGroup) {
					$list->add($validator);
				}
			}
			return $list;
		}
	}

	/**
	 * Performs input validation.
	 * This method will invoke the registered validators to perform the actual validation.
	 * If validation group is specified, only the validators in that group will be invoked.
	 * @param ?string $validationGroup validation group. If null, all validators will perform validation.
	 */
	public function validate($validationGroup = null)
	{
		Prado::trace("Page validate()", TPage::class);
		$this->_validated = true;
		if ($this->_validators && $this->_validators->getCount()) {
			if ($validationGroup === null) {
				foreach ($this->_validators as $validator) {
					$validator->validate();
				}
			} else {
				foreach ($this->_validators as $validator) {
					if ($validator->getValidationGroup() === $validationGroup) {
						$validator->validate();
					}
				}
			}
		}
	}

	/**
	 * Returns whether user input is valid or not.
	 * This method must be invoked after {@see validate} is called.
	 * @throws TInvalidOperationException if {@see validate} is not invoked yet.
	 * @return bool whether the user input is valid or not.
	 */
	public function getIsValid()
	{
		if ($this->_validated) {
			if ($this->_validators && $this->_validators->getCount()) {
				foreach ($this->_validators as $validator) {
					if (!$validator->getIsValid()) {
						return false;
					}
				}
			}
			return true;
		} else {
			throw new TInvalidOperationException('page_isvalid_unknown');
		}
	}

	/**
	 * @return ?TTheme the theme used for the page. Defaults to null.
	 */
	public function getTheme()
	{
		if (is_string($this->_theme)) {
			$this->_theme = $this->resolveThemeManager()->getTheme($this->_theme);
		}
		return $this->_theme;
	}

	/**
	 * Sets the theme to be used for the page.
	 * @param string|TTheme $value the theme name or the theme object to be used for the page.
	 */
	public function setTheme($value)
	{
		$this->_theme = empty($value) ? null : $value;
	}


	/**
	 * @return ?TTheme the stylesheet theme used for the page. Defaults to null.
	 */
	public function getStyleSheetTheme()
	{
		if (is_string($this->_styleSheet)) {
			$this->_styleSheet = $this->resolveThemeManager()->getTheme($this->_styleSheet);
		}
		return $this->_styleSheet;
	}

	/**
	 * Sets the stylesheet theme to be used for the page.
	 * @param string|TTheme $value the stylesheet theme name or the stylesheet theme object to be used for the page.
	 */
	public function setStyleSheetTheme($value)
	{
		$this->_styleSheet = empty($value) ? null : $value;
	}

	/**
	 * Returns the theme manager that resolves a theme name.  The service's theme
	 * manager applies when the service has one; otherwise the application's applies,
	 * so a page renders without a page service.
	 * @return TThemeManager the theme manager.
	 * @since 4.4.0
	 */
	protected function resolveThemeManager()
	{
		$service = $this->getService();
		if ($service !== null && method_exists($service, 'getThemeManager')) {
			return $service->getThemeManager();
		}
		return $this->getApplication()->getThemeManager();
	}

	/**
	 * Applies a skin in the current theme to a control.
	 * This method should only be used by framework developers.
	 * @param \Prado\Web\UI\TControl $control a control to be applied skin with
	 */
	public function applyControlSkin($control)
	{
		if (($theme = $this->getTheme()) !== null) {
			$theme->applySkin($control);
		}
	}

	/**
	 * Applies a stylesheet skin in the current theme to a control.
	 * This method should only be used by framework developers.
	 * @param \Prado\Web\UI\TControl $control a control to be applied stylesheet skin with
	 */
	public function applyControlStyleSheet($control)
	{
		if (($theme = $this->getStyleSheetTheme()) !== null) {
			$theme->applySkin($control);
		}
	}

	/**
	 * @return TClientScriptManager client script manager
	 */
	public function getClientScript()
	{
		if (!$this->_clientScript) {
			$className = $this->resolveClientScriptManagerClass();

			if (!is_a($className, TClientScriptManager::class, true)) {
				throw new TConfigurationException('page_csmanagerclass_invalid', $className);
			}

			$this->_clientScript = new $className($this);
		}
		return $this->_clientScript;
	}

	/**
	 * Returns the class of the client script manager.  The service's class applies
	 * when the service has one; otherwise it is {@see TClientScriptManager}.
	 * @return string the client script manager class name.
	 * @since 4.4.0
	 */
	protected function resolveClientScriptManagerClass(): string
	{
		$service = $this->getService();
		if ($service !== null && method_exists($service, 'getClientScriptManagerClass')) {
			return $service->getClientScriptManagerClass();
		}
		return TClientScriptManager::class;
	}

	/**
	 * Raises OnPreInit event.
	 * This method is invoked right before {@see onInit OnInit} stage.
	 * You may override this method to provide additional initialization that
	 * should be done before {@see onInit OnInit} (e.g. setting {@see setTheme Theme} or
	 * {@see setStyleSheetTheme StyleSheetTheme}).
	 * Remember to call the parent implementation to ensure OnPreInit event is raised.
	 * @param mixed $param event parameter
	 */
	public function onPreInit($param)
	{
		$this->raiseEvent('OnPreInit', $this, $param);
	}

	/**
	 * Raises OnInitComplete event.
	 * This method is invoked right after {@see onInit OnInit} stage and before {@see onLoad OnLoad} stage.
	 * You may override this method to provide additional initialization that
	 * should be done after {@see onInit OnInit}.
	 * Remember to call the parent implementation to ensure OnInitComplete event is raised.
	 * @param mixed $param event parameter
	 */
	public function onInitComplete($param)
	{
		$this->raiseEvent('OnInitComplete', $this, $param);
	}

	/**
	 * Raises OnPreLoad event.
	 * This method is invoked right before {@see onLoad OnLoad} stage.
	 * You may override this method to provide additional page loading logic that
	 * should be done before {@see onLoad OnLoad}.
	 * Remember to call the parent implementation to ensure OnPreLoad event is raised.
	 * @param mixed $param event parameter
	 */
	public function onPreLoad($param)
	{
		$this->raiseEvent('OnPreLoad', $this, $param);
	}

	/**
	 * Raises OnLoadComplete event.
	 * This method is invoked right after {@see onLoad OnLoad} stage.
	 * You may override this method to provide additional page loading logic that
	 * should be done after {@see onLoad OnLoad}.
	 * Remember to call the parent implementation to ensure OnLoadComplete event is raised.
	 * @param mixed $param event parameter
	 */
	public function onLoadComplete($param)
	{
		$this->raiseEvent('OnLoadComplete', $this, $param);
	}

	/**
	 * Raises OnPreRenderComplete event.
	 * This method is invoked right after {@see onPreRender OnPreRender} stage.
	 * You may override this method to provide additional preparation for page rendering
	 * that should be done after {@see onPreRender OnPreRender}.
	 * The parent implementation registers the stylesheet and javascript files of
	 * the {@see setTheme Theme} and the {@see setStyleSheetTheme StyleSheetTheme}
	 * with the client script manager.
	 * Remember to call the parent implementation to ensure OnPreRenderComplete event is raised.
	 * @param mixed $param event parameter
	 * @throws TConfigurationException if a THead is required by the registered client scripts and the page has none.
	 */
	public function onPreRenderComplete($param)
	{
		$this->raiseEvent('OnPreRenderComplete', $this, $param);
		$cs = $this->getClientScript();
		$theme = $this->getTheme();
		if ($theme instanceof ITheme) {
			foreach ($theme->getStyleSheetFiles() as $url) {
				$cs->registerStyleSheetFile($url, $url, $this->getCssMediaType($url, $theme));
			}
			foreach ($theme->getJavaScriptFiles() as $url) {
				$cs->registerHeadScriptFile($url, $url);
			}
		}
		$styleSheet = $this->getStyleSheetTheme();
		if ($styleSheet instanceof ITheme) {
			foreach ($styleSheet->getStyleSheetFiles() as $url) {
				$cs->registerStyleSheetFile($url, $url, $this->getCssMediaType($url, $styleSheet));
			}
			foreach ($styleSheet->getJavaScriptFiles() as $url) {
				$cs->registerHeadScriptFile($url, $url);
			}
		}

		if ($cs->getRequiresHead() && $this->getHead() === null) {
			throw new TConfigurationException('page_head_required');
		}
	}

	/**
	 * Determines the media type of the CSS file.
	 * The media type is determined according to the following file name pattern:
	 *        xxx.media-type.extension
	 * For example, 'mystyle.print.css' means its media type is 'print'.
	 * A theme overrides the outcome by handling the `dyCssMediaType` event.
	 * @param string $url CSS URL
	 * @param object $theme the theme being applied
	 * @return string media type of the CSS file
	 */
	protected function getCssMediaType($url, $theme)
	{
		if ($type = $theme->dyCssMediaType(null, $url)) {
			return $type;
		}
		$segs = explode('.', basename($url));
		if (isset($segs[2])) {
			return $segs[count($segs) - 2];
		} else {
			return '';
		}
	}

	/**
	 * Raises OnSaveStateComplete event.
	 * This method is invoked right after {@see onSaveState OnSaveState} stage.
	 * You may override this method to provide additional logic after page state is saved.
	 * Remember to call the parent implementation to ensure OnSaveStateComplete event is raised.
	 * @param mixed $param event parameter
	 */
	public function onSaveStateComplete($param)
	{
		$this->raiseEvent('OnSaveStateComplete', $this, $param);
	}

	/**
	 * Determines whether the current page request is a postback.
	 * Call {@see getIsPostBack} to get the result.
	 */
	private function determinePostBackMode()
	{
		$postData = $this->getRequest();
		if ($postData->contains(self::FIELD_PAGESTATE) || $postData->contains(self::FIELD_POSTBACK_TARGET)) {
			$this->_postData = $postData;
		}
	}

	/**
	 * @return bool whether the current page request is a postback
	 */
	public function getIsPostBack()
	{
		return $this->_postData !== null;
	}

	/**
	 * @return bool whether this is a callback request
	 */
	public function getIsCallback()
	{
		return $this->getIsPostBack() && $this->getRequest()->contains(self::FIELD_CALLBACK_TARGET);
	}

	/**
	 * This method is invoked when control state is to be saved.
	 * You can override this method to do last step state saving.
	 * Parent implementation must be invoked.
	 */
	public function saveState()
	{
		parent::saveState();
		$this->setViewState('ControlsRequiringPostBack', $this->_controlsRegisteredForPostData, []);
	}

	/**
	 * This method is invoked right after the control has loaded its state.
	 * You can override this method to initialize data from the control state.
	 * Parent implementation must be invoked.
	 */
	public function loadState()
	{
		parent::loadState();
		$this->_controlsRequiringPostData = $this->getViewState('ControlsRequiringPostBack', []);
	}

	/**
	 * Loads page state from persistent storage.
	 */
	protected function loadPageState()
	{
		Prado::trace("Loading state", TPage::class);
		$state = $this->getStatePersister()->load();
		$this->loadStateRecursive($state, $this->getEnableViewState());
	}

	/**
	 * Saves page state to persistent storage.
	 */
	protected function savePageState()
	{
		Prado::trace("Saving state", TPage::class);
		$state = &$this->saveStateRecursive($this->getEnableViewState());
		$this->getStatePersister()->save($state);
	}

	/**
	 * @param string $field the field name
	 * @return bool whether the specified field is a system field in postback data
	 */
	protected function isSystemPostField($field)
	{
		return isset(self::$_systemPostFields[$field]);
	}

	/**
	 * Registers a control for loading post data in the next postback.
	 * This method needs to be invoked if the control to load post data
	 * may not have a post variable in some cases. For example, a checkbox,
	 * if not checked, will not have a post value.
	 * @param \Prado\Web\UI\TControl|string $control control, or the unique ID of the control, registered for loading post data
	 */
	public function registerRequiresPostData($control)
	{
		$id = is_string($control) ? $control : $control->getUniqueID();
		$this->_controlsRegisteredForPostData[$id] = true;
		$params = func_get_args();
		foreach ($this->getCachingStack() as $item) {
			$item->registerAction('Page', 'registerRequiresPostData', [$id]);
		}
	}

	/**
	 * @return \Prado\Web\UI\TControl the control responsible for the current postback event, null if nonexistent
	 */
	public function getPostBackEventTarget()
	{
		if ($this->_postBackEventTarget === null && $this->_postData !== null) {
			$eventTarget = $this->_postData->itemAt(self::FIELD_POSTBACK_TARGET);
			if (!empty($eventTarget)) {
				$this->_postBackEventTarget = $this->findControl($eventTarget);
			}
		}
		return $this->_postBackEventTarget;
	}

	/**
	 * Registers a control to raise postback event in the current request.
	 * @param \Prado\Web\UI\TControl $control control registered to raise postback event.
	 */
	public function setPostBackEventTarget(TControl $control)
	{
		$this->_postBackEventTarget = $control;
	}

	/**
	 * @return string postback event parameter
	 */
	public function getPostBackEventParameter()
	{
		if ($this->_postBackEventParameter === null && $this->_postData !== null) {
			if (($this->_postBackEventParameter = $this->_postData->itemAt(self::FIELD_POSTBACK_PARAMETER)) === null) {
				$this->_postBackEventParameter = '';
			}
		}
		return $this->_postBackEventParameter;
	}

	/**
	 * @param string $value postback event parameter
	 */
	public function setPostBackEventParameter($value)
	{
		$this->_postBackEventParameter = $value;
	}

	/**
	 * Processes post data.
	 * Controls implementing {@see \Prado\Web\UI\IPostBackDataHandler} are given
	 * their post data and are collected for {@see raiseChangedEvents()}. Data of
	 * unknown controls is kept for the second invocation, after {@see onLoad OnLoad}.
	 * @param \Prado\Web\THttpRequest|TMap $postData post data to be processed
	 * @param bool $beforeLoad whether this method is invoked before {@see onLoad OnLoad}.
	 */
	protected function processPostData($postData, $beforeLoad)
	{
		$this->_isLoadingPostData = true;
		if ($beforeLoad) {
			$this->_restPostData = new TMap();
		}
		foreach ($postData as $key => $value) {
			if ($this->isSystemPostField($key)) {
				continue;
			} elseif ($control = $this->findControl($key)) {
				if ($control instanceof \Prado\Web\UI\IPostBackDataHandler) {
					if ($control->loadPostData($key, $postData)) {
						$this->_controlsPostDataChanged[] = $control;
					}
				} elseif ($control instanceof IPostBackEventHandler &&
					empty($this->_postData[self::FIELD_POSTBACK_TARGET])) {
					// not calling setPostBackEventTarget() because the control may be removed later
					$this->_postData->add(self::FIELD_POSTBACK_TARGET, $key);
				}
				unset($this->_controlsRequiringPostData[$key]);
			} elseif ($beforeLoad) {
				$this->_restPostData->add($key, $value);
			}
		}

		foreach ($this->_controlsRequiringPostData as $key => $value) {
			if ($control = $this->findControl($key)) {
				if ($control instanceof \Prado\Web\UI\IPostBackDataHandler) {
					if ($control->loadPostData($key, $this->_postData)) {
						$this->_controlsPostDataChanged[] = $control;
					}
				} else {
					throw new TInvalidDataValueException('page_postbackcontrol_invalid', $key);
				}
				unset($this->_controlsRequiringPostData[$key]);
			}
		}
		$this->_isLoadingPostData = false;
	}

	/**
	 * @return bool true if loading post data.
	 */
	public function getIsLoadingPostData()
	{
		return $this->_isLoadingPostData;
	}

	/**
	 * Raises OnPostDataChangedEvent for controls whose data have been changed due to the postback.
	 */
	protected function raiseChangedEvents()
	{
		foreach ($this->_controlsPostDataChanged as $control) {
			$control->raisePostDataChangedEvent();
		}
	}

	/**
	 * Raises PostBack event on the control registered as the postback event target.
	 * When no control is registered, the page performs validation instead.
	 */
	protected function raisePostBackEvent()
	{
		if (($postBackHandler = $this->getPostBackEventTarget()) === null) {
			$this->validate();
		} elseif ($postBackHandler instanceof IPostBackEventHandler) {
			$postBackHandler->raisePostBackEvent($this->getPostBackEventParameter());
		}
	}

	/**
	 * @return bool Whether form rendering is in progress
	 */
	public function getInFormRender()
	{
		return $this->_inFormRender;
	}

	/**
	 * Ensures the control is rendered within a form.
	 * The check is skipped during a callback request, where the form is not rendered.
	 * @param \Prado\Web\UI\TControl $control the control to be rendered
	 * @throws TConfigurationException if the control is outside of the form
	 */
	public function ensureRenderInForm($control)
	{
		if (!$this->getIsCallback() && !$this->_inFormRender) {
			throw new TConfigurationException('page_control_outofform', $control::class, $control->getUniqueID());
		}
	}

	/**
	 * @internal This method is invoked by TForm at the beginning of its rendering
	 * @param \Prado\Web\UI\THtmlWriter $writer the HTML writer
	 * @throws TConfigurationException if more than one form is rendered on the page.
	 */
	public function beginFormRender($writer)
	{
		if ($this->_formRendered) {
			throw new TConfigurationException('page_form_duplicated');
		}
		$this->_formRendered = true;
		$this->getClientScript()->registerHiddenField(self::FIELD_PAGESTATE, $this->getClientState());
		if ($this->getEnableCsrfValidation()) {
			$this->getClientScript()->registerHiddenField(self::FIELD_CSRF_TOKEN, $this->getRequest()->getCsrfToken());
		}
		$this->_inFormRender = true;
	}

	/**
	 * Registers the {@see setFocus} target, if any, as the control focused on page load.
	 * A {@see TControl} target registers its client ID when it is visible, and nothing when
	 * it is invisible, since it is not rendered.
	 * @internal This method is invoked by TForm at the end of its rendering
	 * @param \Prado\Web\UI\THtmlWriter $writer the HTML writer
	 */
	public function endFormRender($writer)
	{
		if ($this->_focus) {
			if (!($this->_focus instanceof TControl)) {
				$this->getClientScript()->registerFocusControl($this->_focus);
			} elseif ($this->_focus->getVisible(true)) {
				$this->getClientScript()->registerFocusControl($this->_focus->getClientID());
			}
		}
		$this->_inFormRender = false;
	}

	/**
	 * Sets input focus on a control after the page is rendered to users.
	 * @param string|TControl $value control to receive focus, or the ID of the element on the page to receive focus
	 */
	public function setFocus($value)
	{
		$this->_focus = $value;
	}

	/**
	 * @return bool whether client supports javascript. Defaults to true.
	 */
	public function getClientSupportsJavaScript()
	{
		return $this->_enableJavaScript;
	}

	/**
	 * @param bool $value whether client supports javascript. If false, javascript will not be generated for controls.
	 */
	public function setClientSupportsJavaScript($value)
	{
		$this->_enableJavaScript = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return ?THead page head, null if not available
	 */
	public function getHead()
	{
		return $this->_head;
	}

	/**
	 * @param THead $value page head
	 * @throws TInvalidOperationException if a head already exists
	 */
	public function setHead(THead $value)
	{
		if ($this->_head) {
			throw new TInvalidOperationException('page_head_duplicated');
		}
		$this->_head = $value;
		if ($this->_title !== null) {
			$this->_head->setTitle($this->_title);
			$this->_title = null;
		}
	}

	/**
	 * @return string page title.
	 */
	public function getTitle()
	{
		if ($this->_head) {
			return $this->_head->getTitle();
		} else {
			return $this->_title === null ? '' : $this->_title;
		}
	}

	/**
	 * Sets the page title.
	 * Note, a {@see \Prado\Web\UI\WebControls\THead} control needs to place on the page
	 * in order that this title be rendered.
	 * @param string $value page title. This will override the title set in {@see getHead Head}.
	 */
	public function setTitle($value)
	{
		if ($this->_head) {
			$this->_head->setTitle($value);
		} else {
			$this->_title = $value;
		}
	}

	/**
	 * Returns the state to be stored on the client side.
	 * This method should only be used by framework and control developers.
	 * @return string the state to be stored on the client side
	 */
	public function getClientState()
	{
		return $this->_clientState;
	}

	/**
	 * Sets the state to be stored on the client side.
	 * This method should only be used by framework and control developers.
	 * @param string $state the state to be stored on the client side
	 */
	public function setClientState($state)
	{
		$this->_clientState = $state;
	}

	/**
	 * @return ?string the state postback from client side, null if not present
	 */
	public function getRequestClientState()
	{
		return $this->getRequest()->itemAt(self::FIELD_PAGESTATE);
	}

	/**
	 * @return string class name of the page state persister. Defaults to TPageStatePersister.
	 */
	public function getStatePersisterClass()
	{
		return $this->_statePersisterClass;
	}

	/**
	 * Sets the class of the page state persister.  A persister already built under the
	 * previous class is dropped and the {@see getStateCompression() StateCompression} in
	 * effect is carried to its replacement, so state settings applied before this one are
	 * not lost when a configuration names the class after them.
	 * @param string $value class name of the page state persister.
	 */
	public function setStatePersisterClass($value)
	{
		if ($this->_statePersister !== null && $value !== $this->_statePersisterClass) {
			$this->_stateCompression = $this->getStateCompression();
			$this->_statePersister = null;
		}
		$this->_statePersisterClass = $value;
	}

	/**
	 * Builds the persister on first read.  Compression settings the page holds pass to a
	 * persister that implements {@see ICompressionConfigurable}; see
	 * {@see getStateCompression() StateCompression}.
	 * @throws TInvalidDataTypeException if the persister class does not implement IPageStatePersister.
	 * @return IPageStatePersister page state persister
	 */
	public function getStatePersister()
	{
		if ($this->_statePersister === null) {
			$this->_statePersister = Prado::createComponent($this->getStatePersisterClass());
			if (!($this->_statePersister instanceof IPageStatePersister)) {
				throw new TInvalidDataTypeException('page_statepersister_invalid');
			}
			$this->_statePersister->setPage($this);
			if ($this->_stateCompression !== null && $this->_statePersister instanceof ICompressionConfigurable) {
				$this->_statePersister->setCompression($this->_stateCompression);
				$this->_stateCompression = null;
			}
		}
		return $this->_statePersister;
	}

	/**
	 * Returns the compression settings the page state is written and read under.  A
	 * persister that implements {@see ICompressionConfigurable} holds them, reached as
	 * `StatePersister.Compression`; the built-in persisters all do.  For any other
	 * persister the page keeps a {@see TPageStateCompressionConfig}, so a persister
	 * written before 4.4.0 compresses as it always has.
	 * @return TCompressionConfig the page state compression settings.
	 * @since 4.4.0
	 */
	public function getStateCompression(): TCompressionConfig
	{
		$persister = $this->getStatePersister();
		if ($persister instanceof ICompressionConfigurable) {
			return $persister->getCompression();
		}
		if ($this->_stateCompression === null) {
			$this->_stateCompression = new TPageStateCompressionConfig();
		}
		return $this->_stateCompression;
	}

	/**
	 * Unvalidated page state is restored without its objects, since the client controls it.
	 * @return bool whether page state should be HMAC validated. Defaults to true.
	 */
	public function getEnableStateValidation()
	{
		return $this->_enableStateValidation;
	}

	/**
	 * @param bool $value whether page state should be HMAC validated.
	 */
	public function setEnableStateValidation($value)
	{
		$this->_enableStateValidation = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return bool whether a postback or callback must carry a valid CSRF token. Defaults to true.
	 * @since 4.4.0
	 */
	public function getEnableCsrfValidation(): bool
	{
		return $this->_enableCsrfValidation;
	}

	/**
	 * Set this in a page or the `<pages>` configuration. A page that turns it off in
	 * {@see onPreInit()} or {@see onInit()} skips the check of the current request.
	 * @param bool $value whether a postback or callback must carry a valid CSRF token.
	 * @since 4.4.0
	 */
	public function setEnableCsrfValidation($value)
	{
		$this->_enableCsrfValidation = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return string how a callback response updates the markup of an active control
	 *   whose `ActiveControl.UpdateMode` is Default, a {@see TActiveUpdateMode}:
	 *   Replace or Morph. Defaults to Replace.
	 * @since 4.4.0
	 */
	public function getCallbackUpdateMode()
	{
		return $this->_callbackUpdateMode;
	}

	/**
	 * Sets how a callback response updates the markup of an active control whose
	 * `ActiveControl.UpdateMode` is Default. Morph keeps the existing nodes, so
	 * they keep their listeners, focus, and caret. Set it in a page or the
	 * `<pages>` configuration.
	 * @param string $value a {@see TActiveUpdateMode}; Default is Replace.
	 * @since 4.4.0
	 */
	public function setCallbackUpdateMode($value)
	{
		$value = TPropertyValue::ensureEnum($value, TActiveUpdateMode::class);
		$this->_callbackUpdateMode = $value === TActiveUpdateMode::Default ? TActiveUpdateMode::Replace : $value;
	}

	/**
	 * @return bool whether every callback response with client actions applies them
	 *   inside a view transition. Defaults to false.
	 * @since 4.4.0
	 */
	public function getCallbackViewTransition()
	{
		return $this->_callbackViewTransition;
	}

	/**
	 * Sets whether every callback response with client actions applies them inside
	 * a view transition (`document.startViewTransition`). The client applies them
	 * directly under `prefers-reduced-motion: reduce` or without view transition
	 * support. Set it in a page or the `<pages>` configuration.
	 * @param bool $value whether callback updates animate through a view transition.
	 * @since 4.4.0
	 */
	public function setCallbackViewTransition($value)
	{
		$this->_callbackViewTransition = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return string the name of the service worker the page registers. Defaults
	 *   to empty, which selects the page service's.
	 * @since 4.4.0
	 */
	public function getServiceWorker()
	{
		return $this->_serviceWorker;
	}

	/**
	 * Sets the name of the service worker of {@see \Prado\Web\Services\ServiceWorker\TServiceWorkerModule}
	 * the page registers. Set it in a page or the `<pages>` configuration of a
	 * pages directory. Empty selects the page service's
	 * {@see \Prado\Web\Services\TPageService::setServiceWorker ServiceWorker}.
	 * @param string $value the worker name
	 * @since 4.4.0
	 */
	public function setServiceWorker($value)
	{
		$this->_serviceWorker = trim(TPropertyValue::ensureString($value));
	}

	/**
	 * Refuses a postback or callback without a valid CSRF token while
	 * {@see getEnableCsrfValidation() EnableCsrfValidation} is on.  Runs after
	 * {@see onInitComplete()} and before the page state is loaded.
	 * @throws THttpException 400 when the token is missing or invalid.
	 * @since 4.4.0
	 */
	protected function ensureCsrfToken(): void
	{
		if ($this->getEnableCsrfValidation() && !$this->getRequest()->validateCsrfToken()) {
			throw new THttpException(400, 'page_csrf_token_invalid');
		}
	}

	/**
	 * @return bool whether page state should be encrypted. Defaults to false.
	 */
	public function getEnableStateEncryption()
	{
		return $this->_enableStateEncryption;
	}

	/**
	 * @param bool $value whether page state should be encrypted.
	 */
	public function setEnableStateEncryption($value)
	{
		$this->_enableStateEncryption = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * Reads the `Enabled` of {@see getStateCompression() StateCompression}.  The coding,
	 * its level, and the rest of {@see TPageStateCompressionConfig} are set there.
	 * @return bool whether page state should be compressed. Defaults to true.
	 * @since 3.1.6
	 */
	public function getEnableStateCompression()
	{
		return $this->getStateCompression()->getEnabled();
	}

	/**
	 * Writes the `Enabled` of {@see getStateCompression() StateCompression}.  This reads
	 * {@see getStatePersister() StatePersister}, which builds the persister when it does
	 * not exist yet; {@see setStatePersisterClass()} carries the settings over when the
	 * class changes afterwards.
	 * @param bool $value whether page state should be compressed.
	 * @since 3.1.6
	 */
	public function setEnableStateCompression($value)
	{
		$this->getStateCompression()->setEnabled(TPropertyValue::ensureBoolean($value));
	}

	/**
	 * @return int the largest page state, in bytes, that is restored; 0 for no limit.
	 *   Defaults to {@see DEFAULT_MAX_STATE_SIZE}, 4 MiB.
	 * @since 4.4.0
	 */
	public function getMaxStateSize(): int
	{
		return $this->_maxStateSize;
	}

	/**
	 * Sets the largest page state that is restored, measured after decryption and
	 * decompression and before the HMAC check.  Decompression stops once the state passes
	 * it, and the state is rejected as corrupted.  A page whose state is larger fails on
	 * its next postback, so a page with a large state raises the limit.
	 * @param int|string $value the largest page state in bytes; 0 or less for no limit.
	 * @since 4.4.0
	 */
	public function setMaxStateSize($value): void
	{
		$this->_maxStateSize = max(0, TPropertyValue::ensureInteger($value));
	}

	/**
	 * igbinary serializes only HMAC validated state; see {@see getEnableStateValidation()}.
	 * @return bool whether page state should be serialized using igbinary if available. Defaults to true.
	 * @since 4.1
	 */
	public function getEnableStateIGBinary()
	{
		return $this->_enableStateIGBinary;
	}

	/**
	 * @param bool $value whether page state should be serialized using igbinary if available.
	 * @since 4.1
	 */
	public function setEnableStateIGBinary($value)
	{
		$this->_enableStateIGBinary = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return string the requested page path for this page
	 */
	public function getPagePath()
	{
		return $this->_pagePath;
	}

	/**
	 * @param string $value the requested page path for this page
	 */
	public function setPagePath($value)
	{
		$this->_pagePath = $value;
	}

	/**
	 * Registers an action associated with the content being cached.
	 * The registered action will be replayed if the content stored
	 * in the cache is served to end-users.
	 * @param string $context context of the action method. This is a property-path
	 * referring to the context object (e.g. Page, Page.ClientScript).
	 * @param string $funcName method name of the context object
	 * @param array $funcParams list of parameters to be passed to the action method
	 */
	public function registerCachingAction($context, $funcName, $funcParams)
	{
		if ($this->_cachingStack) {
			foreach ($this->_cachingStack as $cache) {
				$cache->registerAction($context, $funcName, $funcParams);
			}
		}
	}

	/**
	 * @return TStack stack of {@see \Prado\Web\UI\WebControls\TOutputCache} objects
	 */
	public function getCachingStack()
	{
		if (!$this->_cachingStack) {
			$this->_cachingStack = new TStack();
		}
		return $this->_cachingStack;
	}

	/**
	 * Flushes the content rendered so far to the response.
	 */
	public function flushWriter()
	{
		if ($this->_writer) {
			$this->getResponse()->write($this->_writer->flush());
		}
	}
}
