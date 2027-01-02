<?php

/**
 * TControl, TControlCollection, TEventParameter and INamingContainer class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI;

use Prado\Collections\TAttributeCollection;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\IO\ITextWriter;
use Prado\IO\TTextWriter;
use Prado\Prado;
use Prado\TComponent;
use Prado\TEventParameter;
use Prado\TPropertyValue;
use Prado\Web\UI\ActiveControls\IActiveControl;
use Prado\Web\UI\Traits\TFilterRenderableTrait;
use Prado\Util\Traits\TReflectionClassTrait;

/**
 * TControl class
 *
 * TControl is the base class for all components on a page hierarchy.
 * It implements the following features for UI-related functionalities:
 * - databinding feature
 * - parent and child relationship
 * - naming container and containee relationship
 * - viewstate and controlstate features
 * - rendering scheme with event-based output filtering ({@see onRenderFilter})
 * - control lifecycles
 *
 * A property can be data-bound with an expression. By calling {@see dataBind},
 * expressions bound to properties will be evaluated and the results will be
 * set to the corresponding properties.
 *
 * Parent and child relationship determines how the presentation of controls are
 * enclosed within each other. A parent will determine where to place
 * the presentation of its child controls. For example, a TPanel will enclose
 * all its child controls' presentation within a div html tag. A control's parent
 * can be obtained via {@see getParent Parent} property, and its
 * {@see getControls Controls} property returns a list of the control's children,
 * including controls and static texts. The property can be manipulated
 * like an array for adding or removing a child (see {@see \Prado\Collections\TList} for more details).
 *
 * A naming container control implements INamingContainer and ensures that
 * its containee controls can be differentiated by their ID property values.
 * Naming container and containee realtionship specifies a protocol to uniquely
 * identify an arbitrary control on a page hierarchy by an ID path (concatenation
 * of all naming containers' IDs and the target control's ID).
 *
 * Viewstate and controlstate are two approaches to preserve state across
 * page postback requests. ViewState is mainly related with UI specific state
 * and can be disabled if not needed. ControlState represents crucial logic state
 * and cannot be disabled.
 *
 * A control is rendered via its {@see render()} method (the method is invoked
 * by the framework.) Descendant control classes may override this method for
 * customized rendering. By default, {@see render()} invokes {@see renderChildren()}
 * which is responsible for rendering of children of the control.
 * Control's {@see getVisible Visible} property governs whether the control
 * should be rendered or not.
 *
 * **Render-output filtering (`onRenderFilter`)**
 *
 * After {@see renderControl} finishes rendering a control, it raises the
 * `onRenderFilter` event and passes the captured HTML through registered
 * handlers before writing to the page output.  Each handler receives a
 * {@see TRenderFilterParameter}, which exposes the output both as a raw HTML
 * string ({@see TRenderFilterParameter::getFilterText}) and as a lazily-parsed
 * {@see \DOMDocument} ({@see TRenderFilterParameter::getFilterDOM}).  Accessing
 * the DOM representation makes it the active resource; `postRaiseEvent`
 * automatically serializes it back to HTML after all handlers have run, so
 * handlers that work exclusively through the DOM API need not call
 * `getFilterText()` themselves.  Use {@see TRenderFilterParameter::walkElements}
 * for a convenient depth-first traversal of every {@see \DOMElement} in the
 * captured fragment.
 *
 * ```php
 * // Attach a DOM-based render filter to a control
 * $this->onRenderFilter[] = function ($sender, \Prado\Web\UI\TRenderFilterParameter $param) {
 *     $dom = $param->getFilterDOM(); // DOMDocument|false
 *     if ($dom === false) {
 *         return; // libxml could not parse the fragment
 *     }
 *     $param->walkElements(function (\DOMElement $el, \Prado\Web\UI\TRenderFilterParameter $p) {
 *         if ($el->tagName === 'img' && !$el->hasAttribute('alt')) {
 *             $el->setAttribute('alt', '');
 *         }
 *     });
 *     // DOM → HTML serialization is automatic; no need to call setFilterText()
 * };
 * ```
 *
 * Each control on a page will undergo a series of lifecycles, including
 * control construction, Init, Load, PreRender, Render, and OnUnload.
 * They work together with page lifecycles to process a page request.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 3.0
 */
class TControl extends \Prado\TApplicationComponent implements IAdapterControl, IFilterRenderable, IBindable
{
	use TFilterRenderableTrait;
	use TReflectionClassTrait;

	/**
	 * format of control ID
	 */
	public const ID_FORMAT = '/^[a-zA-Z_]\\w*$/';
	/**
	 * separator char between IDs in a UniqueID through 4.3
	 * @deprecated since 4.4.0, {@see getIdSeparator()} returns the separator in use.
	 */
	public const ID_SEPARATOR = '$';
	/**
	 * default separator char between IDs in a UniqueID
	 * @since 4.4.0
	 */
	public const DEFAULT_ID_SEPARATOR = ':';
	/**
	 * separator char between IDs in a ClientID
	 */
	public const CLIENT_ID_SEPARATOR = '_';
	/**
	 * prefix to an ID automatically generated
	 */
	public const AUTOMATIC_ID_PREFIX = 'ctl';

	/**
	 * the stage of lifecycles that the control is currently at
	 */
	public const CS_CONSTRUCTED = 0;
	public const CS_CHILD_INITIALIZED = 1;
	public const CS_INITIALIZED = 2;
	public const CS_STATE_LOADED = 3;
	public const CS_LOADED = 4;
	public const CS_PRERENDERED = 5;

	/**
	 * State bits.
	 */
	public const IS_ID_SET = 0x01;
	public const IS_DISABLE_VIEWSTATE = 0x02;
	public const IS_SKIN_APPLIED = 0x04;
	public const IS_STYLESHEET_APPLIED = 0x08;
	public const IS_DISABLE_THEMING = 0x10;
	public const IS_CHILD_CREATED = 0x20;
	public const IS_CREATING_CHILD = 0x40;
	/**
	 * {@see getViewStateMode() ViewStateMode} is {@see TViewStateMode::Enabled}.
	 * @since 4.4.0
	 */
	public const IS_VIEWSTATE_MODE_ENABLED = 0x80;
	/**
	 * {@see getViewStateMode() ViewStateMode} is {@see TViewStateMode::Disabled}.
	 * @since 4.4.0
	 */
	public const IS_VIEWSTATE_MODE_DISABLED = 0x100;

	/**
	 * Indexes for the rare fields.
	 * In order to save memory, rare fields will only be created if they are needed.
	 */
	public const RF_CONTROLS = 0;			// child controls
	public const RF_CHILD_STATE = 1;		// child state field
	public const RF_NAMED_CONTROLS = 2;		// list of controls whose namingcontainer is this control
	public const RF_NAMED_CONTROLS_ID = 3;	// counter for automatic id
	public const RF_SKIN_ID = 4;			// skin ID
	public const RF_DATA_BINDINGS = 5;		// data bindings
	public const RF_EVENTS = 6;				// event handlers
	public const RF_CONTROLSTATE = 7;		// controlstate
	public const RF_NAMED_OBJECTS = 8;		// controls declared with ID on template
	public const RF_ADAPTER = 9;			// adapter
	public const RF_AUTO_BINDINGS = 10;		// auto data bindings
	public const RF_INIT_BINDINGS = 11;		// init bindings, applied once at the start of initRecursive

	/**
	 * @var string separator char between IDs in the UniqueID of every control
	 */
	private static string $_idSeparator = self::DEFAULT_ID_SEPARATOR;
	/**
	 * @var string control ID
	 */
	private $_id = '';
	/**
	 * @var ?string control unique ID
	 */
	private $_uid;
	/**
	 * @var ?\Prado\Web\UI\TControl parent of the control
	 */
	private $_parent;
	/**
	 * @var ?TPage page that the control resides in
	 */
	private $_page;
	/**
	 * @var null|false|\Prado\Util\IPluginModule plugin module sharing the control's class path.
	 * `false` means not yet searched; `null` means searched and none found.
	 */
	private $_pluginmodule = false;
	/**
	 * @var ?\Prado\Web\UI\TControl naming container of the control
	 */
	private $_namingContainer;
	/**
	 * @var ?TTemplateControl control whose template contains the control
	 */
	private $_tplControl;
	/**
	 * @var array viewstate data
	 */
	private $_viewState = [];
	/**
	 * @var array temporary state (usually set in template)
	 */
	private $_tempState = [];
	/**
	 * @var bool whether we should keep state in viewstate
	 */
	private $_trackViewState = true;
	/**
	 * @var int the current stage of the control lifecycles
	 */
	private $_stage = 0;
	/**
	 * @var int representation of the state bits
	 */
	private $_flags = 0;
	/**
	 * @var array a collection of rare control data
	 */
	private $_rf = [];

	/**
	 * TControl need not auto listen to global events because class
	 * behaviors are not typically added in the middle of running a page
	 * and the overhead of so many TControls listening and unlistening.
	 *
	 * @return bool returns false
	 */
	public function getAutoGlobalListen()
	{
		return false;
	}

	/**
	 * Returns a property value by name or a control by ID.
	 * This overrides the parent implementation by allowing accessing
	 * a control via its ID using the following syntax,
	 * ```php
	 * $menuBar=$this->menuBar;
	 * ```
	 * Note, the control must be configured in the template
	 * with explicit ID. If the name matches both a property and a control ID,
	 * the control ID will take the precedence.
	 *
	 * @param string $name the property name or control ID
	 * @throws TInvalidOperationException if the property is not defined.
	 * @return mixed the property value or the target control
	 * @see registerObject
	 */
	public function __get($name)
	{
		if (isset($this->_rf[self::RF_NAMED_OBJECTS][$name])) {
			return $this->_rf[self::RF_NAMED_OBJECTS][$name];
		} else {
			return parent::__get($name);
		}
	}

	/**
	 * Checks for the existance of a property value by name or a control by ID.
	 * This overrides the parent implementation by allowing checking for the
	 * existance of a control via its ID using the following syntax,
	 * ```php
	 * $menuBarExists = isset($this->menuBar);
	 * ```
	 * Do not call this method. This is a PHP magic method that we override
	 * to allow using isset() to detect if a component property is set or not.
	 * Note, the control must be configured in the template
	 * with explicit ID. If the name matches both a property and a control ID,
	 * the control ID will take the precedence.
	 *
	 * @param string $name the property name or control ID
	 * @return bool whether the control or property exists
	 * @see __get
	 */
	public function __isset($name)
	{
		if (isset($this->_rf[self::RF_NAMED_OBJECTS][$name])) {
			return true;
		} else {
			return parent::__isset($name);
		}
	}

	/**
	 * @return bool whether there is an adapter for this control
	 */
	public function getHasAdapter()
	{
		return isset($this->_rf[self::RF_ADAPTER]);
	}

	/**
	 * @return ?TControlAdapter control adapter. Null if not exists.
	 */
	public function getAdapter()
	{
		return $this->_rf[self::RF_ADAPTER] ?? null;
	}

	/**
	 * @return IAdapterControl the adapter when one is set, or `$this` otherwise
	 * @since 4.3.3
	 */
	protected function getAdapterControl(): IAdapterControl
	{
		return $this->_rf[self::RF_ADAPTER] ?? $this;
	}

	/**
	 * @param TControlAdapter $adapter control adapter
	 */
	public function setAdapter(TControlAdapter $adapter)
	{
		$this->_rf[self::RF_ADAPTER] = $adapter;
	}

	/**
	 * @return ?\Prado\Web\UI\TControl the parent of this control
	 */
	public function getParent()
	{
		return $this->_parent;
	}

	/**
	 * @return \Prado\Web\UI\TControl the naming container of this control
	 */
	public function getNamingContainer()
	{
		if (!$this->_namingContainer && $this->_parent) {
			if ($this->_parent instanceof INamingContainer) {
				$this->_namingContainer = $this->_parent;
			} else {
				$this->_namingContainer = $this->_parent->getNamingContainer();
			}
		}
		return $this->_namingContainer;
	}

	/**
	 * @return TPage the page that contains this control
	 */
	public function getPage()
	{
		if (!$this->_page) {
			if ($this->_parent) {
				$this->_page = $this->_parent->getPage();
			} elseif ($this->_tplControl) {
				$this->_page = $this->_tplControl->getPage();
			}
		}
		return $this->_page;
	}

	/**
	 * Publishes a file or directory through the page of this control and returns its
	 * URL.  {@see publishAsset} and the `<%~ file %>` template tag call it, so a page
	 * that overrides this method decides how every control's files are published.
	 * A control without a page, and the page itself, publish through the asset manager.
	 * @param string $fullPath the absolute path of the file or directory.
	 * @param bool $checkTimestamp whether a published file is republished when the source is newer.
	 * @return string the URL of the published file or directory.
	 * @since 4.4.0
	 */
	public function publishFilePath($fullPath, $checkTimestamp = false)
	{
		if (($page = $this->getPage()) !== null && $page !== $this) {
			return $page->publishFilePath($fullPath, $checkTimestamp);
		}
		return parent::publishFilePath($fullPath, $checkTimestamp);
	}

	/**
	 * Sets the page for a control.
	 * Only framework developers should use this method.
	 * @param TPage $page the page that contains this control
	 */
	public function setPage($page)
	{
		$this->_page = $page;
	}

	/**
	 * Sets the control whose template contains this control.
	 * Only framework developers should use this method.
	 * @param TTemplateControl $control the control whose template contains this control
	 */
	public function setTemplateControl($control)
	{
		$this->_tplControl = $control;
	}

	/**
	 * @return TTemplateControl the control whose template contains this control
	 */
	public function getTemplateControl()
	{
		if (!$this->_tplControl && $this->_parent) {
			$this->_tplControl = $this->_parent->getTemplateControl();
		}
		return $this->_tplControl;
	}

	/**
	 * @return TTemplateControl the control whose template is loaded from
	 * some external storage, such as file, db, and whose template ultimately
	 * contains this control.
	 */
	public function getSourceTemplateControl()
	{
		$control = $this;
		while (($control instanceof TControl) && ($control = $control->getTemplateControl()) !== null) {
			if (($control instanceof TTemplateControl) && $control->getIsSourceTemplateControl()) {
				return $control;
			}
		}
		return $this->getPage();
	}

	/**
	 * Returns the module associated with the class path of the control.  This is for Composer
	 * extensions adding their own Controls to access their associated Module.
	 * The search runs once per control instance and the result is cached.
	 * PHPStan sees the result as `mixed` so callers can use their own plugin
	 * module's methods without a cast.
	 * @return ?\Prado\Util\IPluginModule the plugin module sharing the control's class path, or null
	 * @phpstan-return mixed
	 * @since 4.2.0
	 */
	public function getPluginModule()
	{
		if ($this->_pluginmodule === false) {
			$this->_pluginmodule = null;

			$reflect = static::getReflectionClass();
			$folder = $reflect->getFileName();

			foreach ($this->getApplication()->getModulesByType(\Prado\Util\IPluginModule::class) as $id => $module) {
				if (!$module) {
					continue;
				}
				if (stripos($folder, $module->getPluginPath()) !== false) {
					$this->_pluginmodule = $module;
					break;
				}
			}
		}
		return $this->_pluginmodule;
	}

	/**
	 * Gets the lifecycle step the control is currently at.
	 * This method should only be used by control developers.
	 * @return int the lifecycle step the control is currently at.
	 * The value can be CS_CONSTRUCTED, CS_CHILD_INITIALIZED, CS_INITIALIZED,
	 * CS_STATE_LOADED, CS_LOADED, CS_PRERENDERED.
	 */
	protected function getControlStage()
	{
		return $this->_stage;
	}

	/**
	 * Sets the lifecycle step the control is currently at.
	 * This method should only be used by control developers.
	 * @param int $value the lifecycle step the control is currently at.
	 * Valid values include CS_CONSTRUCTED, CS_CHILD_INITIALIZED, CS_INITIALIZED,
	 * CS_STATE_LOADED, CS_LOADED, CS_PRERENDERED.
	 */
	protected function setControlStage($value)
	{
		$this->_stage = $value;
	}

	/**
	 * Returns the id of the control.
	 * Control ID can be either manually set or automatically generated.
	 * If $hideAutoID is true, automatically generated ID will be returned as an empty string.
	 * @param bool $hideAutoID whether to hide automatically generated ID
	 * @return string the ID of the control
	 */
	public function getID($hideAutoID = true)
	{
		if ($hideAutoID) {
			return ($this->_flags & self::IS_ID_SET) ? $this->_id : '';
		} else {
			return $this->_id;
		}
	}

	/**
	 * @param string $id the new control ID. The value must consist of word characters [a-zA-Z0-9_] only
	 * @throws TInvalidDataValueException if ID is in a bad format
	 */
	public function setID($id)
	{
		if (!preg_match(self::ID_FORMAT, $id)) {
			throw new TInvalidDataValueException('control_id_invalid', $this::class, $id);
		}
		$this->_id = $id;
		$this->_flags |= self::IS_ID_SET;
		$this->clearCachedUniqueID($this instanceof INamingContainer);
		if ($this->_namingContainer) {
			$this->_namingContainer->clearNameTable();
		}
	}

	/**
	 * Returns a unique ID that identifies the control in the page hierarchy.
	 * A unique ID is the contenation of all naming container controls' IDs and the control ID.
	 * These IDs are separated by {@see getIdSeparator()}, ':' by default.
	 * Control users should not rely on the specific format of UniqueID, however.
	 * @return string a unique ID that identifies the control in the page hierarchy
	 */
	public function getUniqueID()
	{
		if ($this->_uid === '' || $this->_uid === null) {	// need to build the UniqueID
			$this->_uid = '';  // set to not-null, so that clearCachedUniqueID() may take action
			if ($namingContainer = $this->getNamingContainer()) {
				if ($this->getPage() === $namingContainer) {
					return ($this->_uid = $this->_id);
				} elseif (($prefix = $namingContainer->getUniqueID()) === '') {
					return $this->_id;
				} else {
					return ($this->_uid = $prefix . self::getIdSeparator() . $this->_id);
				}
			} else {	// no naming container
				return $this->_id;
			}
		} else {
			return $this->_uid;
		}
	}

	/**
	 * Sets input focus to this control.
	 */
	public function focus()
	{
		$this->getPage()->setFocus($this);
	}

	/**
	 * Returns the client ID of the control.
	 * The client ID can be used to uniquely identify
	 * the control in client-side scripts (such as JavaScript).
	 * Do not rely on the explicit format of the return ID.
	 * @return string the client ID of the control
	 */
	public function getClientID()
	{
		return self::convertUniqueIdToClientId($this->getUniqueID());
	}

	/**
	 * Returns the character that separates the IDs in a UniqueID.
	 * @return string the separator. Defaults to ':'.
	 * @since 4.4.0
	 */
	public static function getIdSeparator(): string
	{
		return self::$_idSeparator;
	}

	/**
	 * Sets the character that separates the IDs in the UniqueID of every control.
	 * A UniqueID names a posted field and is cached by its control, and the renderer,
	 * {@see findControl()}, and every `loadPostData()` read the one separator. Set it
	 * before a page is created; {@see \Prado\Web\Services\TPageService::setIdSeparator()}
	 * sets it from the configuration.
	 *
	 * The separator is one ASCII punctuation character:
	 * - '_' is refused: it is an ID character and the {@see CLIENT_ID_SEPARATOR}.
	 * - '.' and '[' are refused: PHP rewrites them in the name of a posted field.
	 * - '$' is the separator through 4.3. OWASP Core Rule Set rule 942290 rejects a
	 *   field name where '$' precedes an ID such as "Note", "Order" or "TextBox1".
	 * @param string $value the separator character
	 * @throws TInvalidDataValueException if the value is not such a character
	 * @since 4.4.0
	 */
	public static function setIdSeparator(string $value): void
	{
		if (strlen($value) !== 1 || !ctype_punct($value) || strpbrk($value, '_.[') !== false) {
			throw new TInvalidDataValueException('control_idseparator_invalid', $value);
		}
		self::$_idSeparator = $value;
	}

	/**
	 * Converts a unique ID to a client ID.
	 * @param string $uniqueID the unique ID of a control
	 * @return string the client ID of the control
	 */
	public static function convertUniqueIdToClientId($uniqueID)
	{
		return strtr($uniqueID, self::getIdSeparator(), self::CLIENT_ID_SEPARATOR);
	}

	/**
	 * @return string the skin ID of this control, '' if not set
	 */
	public function getSkinID()
	{
		return $this->_rf[self::RF_SKIN_ID] ?? '';
	}

	/**
	 * @param string $value the skin ID of this control
	 * @throws TInvalidOperationException if the SkinID is set in a stage later than PreInit, or if the skin is applied already.
	 */
	public function setSkinID($value)
	{
		if (($this->_flags & self::IS_SKIN_APPLIED) || $this->_stage >= self::CS_CHILD_INITIALIZED) {
			throw new TInvalidOperationException('control_skinid_unchangeable', $this::class);
		} else {
			$this->_rf[self::RF_SKIN_ID] = $value;
		}
	}

	/**
	 * @return bool if a skin is applied.
	 */
	public function getIsSkinApplied()
	{
		return ($this->_flags & self::IS_SKIN_APPLIED) !== 0;
	}

	/**
	 * @return bool whether theming is enabled for this control.
	 * The theming is enabled if the control and all its parents have it enabled.
	 */
	public function getEnableTheming()
	{
		if ($this->_flags & self::IS_DISABLE_THEMING) {
			return false;
		} else {
			return $this->_parent ? $this->_parent->getEnableTheming() : true;
		}
	}

	/**
	 * @param bool $value whether to enable theming
	 * @throws TInvalidOperationException if this method is invoked after OnPreInit
	 */
	public function setEnableTheming($value)
	{
		if ($this->_stage >= self::CS_CHILD_INITIALIZED) {
			throw new TInvalidOperationException('control_enabletheming_unchangeable', $this::class, $this->getUniqueID());
		} elseif (TPropertyValue::ensureBoolean($value)) {
			$this->_flags &= ~self::IS_DISABLE_THEMING;
		} else {
			$this->_flags |= self::IS_DISABLE_THEMING;
		}
	}

	/**
	 * Returns custom data associated with this control.
	 * A control may be associated with some custom data for various purposes.
	 * For example, a button may be associated with a string to identify itself
	 * in a generic OnClick event handler.
	 * @return mixed custom data associated with this control. Defaults to null.
	 */
	public function getCustomData()
	{
		return $this->getViewState('CustomData', null);
	}

	/**
	 * Associates custom data with this control.
	 * Note, the custom data must be serializable and unserializable.
	 * @param mixed $value custom data
	 */
	public function setCustomData($value)
	{
		$this->setViewState('CustomData', $value, null);
	}

	/**
	 * @return bool whether the control has child controls
	 */
	public function getHasControls()
	{
		return isset($this->_rf[self::RF_CONTROLS]) && $this->_rf[self::RF_CONTROLS]->getCount() > 0;
	}

	/**
	 * @return TControlCollection the child control collection
	 */
	public function getControls()
	{
		if (!isset($this->_rf[self::RF_CONTROLS])) {
			$this->_rf[self::RF_CONTROLS] = $this->createControlCollection();
		}
		return $this->_rf[self::RF_CONTROLS];
	}

	/**
	 * Creates a control collection object that is to be used to hold child controls
	 * @return TControlCollection control collection
	 * @see getControls
	 */
	protected function createControlCollection()
	{
		return $this->getAllowChildControls() ? new TControlCollection($this) : new TEmptyControlCollection($this);
	}

	/**
	 * Checks if a control is visible.
	 * If parent check is required, then a control is visible only if the control
	 * and all its ancestors are visible.
	 * @param bool $checkParents whether the parents should also be checked if visible
	 * @return bool whether the control is visible (default=true).
	 */
	public function getVisible($checkParents = true)
	{
		if ($checkParents) {
			for ($control = $this; $control; $control = $control->_parent) {
				if (!$control->getVisible(false)) {
					return false;
				}
			}
			return true;
		} else {
			return $this->getViewState('Visible', true);
		}
	}

	/**
	 * @param bool $value whether the control is visible
	 */
	public function setVisible($value)
	{
		$this->setViewState('Visible', TPropertyValue::ensureBoolean($value), true);
	}

	/**
	 * Returns whether the control's output is exempt from the render filters of its
	 * ancestors ({@see TRenderFilterContext}). The nearest setting between a filter
	 * and the output decides whether the filter sees the output.
	 *
	 * | Value | Output |
	 * |---|---|
	 * | `null` (default) | follows the nearest ancestor setting |
	 * | `true` | exempt from the filters of the ancestors |
	 * | `false` | seen by the filters of the ancestors, inside an exempt ancestor |
	 *
	 * The control's own `onRenderFilter` handlers see its output.
	 * @return ?bool whether the output is exempt, or null to follow the ancestors
	 * @since 4.4.0
	 */
	public function getRenderFilterExempt(): ?bool
	{
		return $this->getViewState('RenderFilterExempt');
	}

	/**
	 * Sets whether the control's output is exempt from the render filters of its ancestors.
	 * @param ?bool $value whether the output is exempt; null or '' follows the ancestors
	 * @since 4.4.0
	 */
	public function setRenderFilterExempt($value)
	{
		$value = TPropertyValue::ensureNullIf($value, TPropertyValue::FILTER_NULL | TPropertyValue::FILTER_TRIM | TPropertyValue::FILTER_BLANK);
		$this->setViewState('RenderFilterExempt', $value === null ? null : TPropertyValue::ensureBoolean($value));
	}

	/**
	 * Returns whether the control's render filters also filter a descendant that
	 * re-renders alone during a callback, such as a
	 * {@see \Prado\Web\UI\ActiveControls\TActivePanel}. The handlers receive the output
	 * of the descendant inside the elements that enclose it in this control's output,
	 * and {@see TRenderFilterParameter::getIsFragment} is true.
	 * {@see getRenderFilterExempt} applies as in a full render. Defaults to false, since
	 * a handler that wraps, restructures, or counts its output sees only a fragment.
	 * @return bool whether the render filters filter the callback re-renders of descendants
	 * @see \Prado\Web\UI\ActiveControls\TActivePageAdapter::renderDeferredControl()
	 * @since 4.4.0
	 */
	public function getRenderFilterFragments(): bool
	{
		return $this->getViewState('RenderFilterFragments', false);
	}

	/**
	 * Sets whether the control's render filters also filter a descendant that
	 * re-renders alone during a callback.
	 * @param bool|string $value whether the render filters filter the callback re-renders of descendants
	 * @since 4.4.0
	 */
	public function setRenderFilterFragments($value)
	{
		$this->setViewState('RenderFilterFragments', TPropertyValue::ensureBoolean($value), false);
	}

	/**
	 * Returns the levels of controls below this control whose output its render
	 * filters see. Each child control is one level. The output of a deeper control
	 * is hidden from the filters of this control
	 * ({@see TRenderFilterParameter::getDepthLimit}); the filters of the deeper control
	 * and of the ancestors see it. Defaults to 0, all output.
	 * @return int the depth of the output the render filters see; 0 for all output
	 * @since 4.4.0
	 */
	public function getRenderFilterDepth(): int
	{
		return $this->getViewState('RenderFilterDepth', 0);
	}

	/**
	 * Sets the levels of controls below this control whose output its render filters see.
	 * @param int|string $value the depth of the output the render filters see; 0 for all output
	 * @throws TInvalidDataValueException if the value is negative
	 * @since 4.4.0
	 */
	public function setRenderFilterDepth($value)
	{
		if (($value = TPropertyValue::ensureInteger($value)) < 0) {
			throw new TInvalidDataValueException('control_renderfilterdepth_invalid', get_class($this), $value);
		}
		$this->setViewState('RenderFilterDepth', $value, 0);
	}

	/**
	 * Returns a value indicating whether the control is enabled.
	 * A control is enabled if it allows client user interaction.
	 * If $checkParents is true, all parent controls will be checked,
	 * and unless they are all enabled, false will be returned.
	 * The property Enabled is mainly used for {@see \Prado\Web\UI\WebControls\TWebControl}
	 * derived controls.
	 * @param bool $checkParents whether the parents should also be checked enabled
	 * @return bool whether the control is enabled.
	 */
	public function getEnabled($checkParents = false)
	{
		if ($checkParents) {
			for ($control = $this; $control; $control = $control->_parent) {
				if (!$control->getViewState('Enabled', true)) {
					return false;
				}
			}
			return true;
		} else {
			return $this->getViewState('Enabled', true);
		}
	}

	/**
	 * @param bool $value whether the control is to be enabled.
	 */
	public function setEnabled($value)
	{
		$this->setViewState('Enabled', TPropertyValue::ensureBoolean($value), true);
	}

	/**
	 * @return bool whether the control has custom attributes
	 */
	public function getHasAttributes()
	{
		if ($attributes = $this->getViewState('Attributes', null)) {
			return $attributes->getCount() > 0;
		} else {
			return false;
		}
	}

	/**
	 * Returns the list of custom attributes.
	 * Custom attributes are name-value pairs that may be rendered
	 * as HTML tags' attributes.
	 * @return TAttributeCollection the list of custom attributes
	 */
	public function getAttributes()
	{
		if ($attributes = $this->getViewState('Attributes', null)) {
			return $attributes;
		} else {
			$attributes = new TAttributeCollection();
			$this->setViewState('Attributes', $attributes, null);
			return $attributes;
		}
	}

	/**
	 * @param mixed $name
	 * @return bool whether the named attribute exists
	 */
	public function hasAttribute($name)
	{
		if ($attributes = $this->getViewState('Attributes', null)) {
			return $attributes->contains($name);
		} else {
			return false;
		}
	}

	/**
	 * @param mixed $name
	 * @return ?string attribute value, null if attribute does not exist
	 */
	public function getAttribute($name)
	{
		if ($attributes = $this->getViewState('Attributes', null)) {
			return $attributes->itemAt($name);
		} else {
			return null;
		}
	}

	/**
	 * Sets a custom control attribute.
	 * @param string $name attribute name
	 * @param string $value value of the attribute
	 */
	public function setAttribute($name, $value)
	{
		$this->getAttributes()->add($name, $value);
	}

	/**
	 * Removes the named attribute.
	 * @param string $name the name of the attribute to be removed.
	 * @return ?string attribute value removed, null if attribute does not exist.
	 */
	public function removeAttribute($name)
	{
		if ($attributes = $this->getViewState('Attributes', null)) {
			return $attributes->remove($name);
		} else {
			return null;
		}
	}

	/**
	 * Tells whether view state is enabled.
	 * With `$checkParents`, the result is whether the control keeps view state: the
	 * nearest of this control and its ancestors that has `EnableViewState` off or a
	 * {@see getViewStateMode() ViewStateMode} other than `Inherit` decides.
	 * @param mixed $checkParents whether the ancestors and `ViewStateMode` are taken into account.
	 * @return bool whether viewstate is enabled
	 */
	public function getEnableViewState($checkParents = false)
	{
		if ($checkParents) {
			for ($control = $this; $control !== null; $control = $control->getParent()) {
				if ($control->_flags & (self::IS_DISABLE_VIEWSTATE | self::IS_VIEWSTATE_MODE_DISABLED)) {
					return false;
				}
				if ($control->_flags & self::IS_VIEWSTATE_MODE_ENABLED) {
					return true;
				}
			}
			return true;
		} else {
			return !($this->_flags & self::IS_DISABLE_VIEWSTATE);
		}
	}

	/**
	 * @param bool $value set whether to enable viewstate
	 */
	public function setEnableViewState($value)
	{
		if (TPropertyValue::ensureBoolean($value)) {
			$this->_flags &= ~self::IS_DISABLE_VIEWSTATE;
		} else {
			$this->_flags |= self::IS_DISABLE_VIEWSTATE;
		}
	}

	/**
	 * Returns how the control decides whether it keeps view state.
	 * @return string a {@see TViewStateMode} value, `Inherit` by default.
	 * @since 4.4.0
	 */
	public function getViewStateMode()
	{
		if ($this->_flags & self::IS_VIEWSTATE_MODE_ENABLED) {
			return TViewStateMode::Enabled;
		}
		return ($this->_flags & self::IS_VIEWSTATE_MODE_DISABLED) ? TViewStateMode::Disabled : TViewStateMode::Inherit;
	}

	/**
	 * Sets how the control decides whether it keeps view state.
	 * `Disabled` on a page keeps no view state for the page, and `Enabled` on a control
	 * of that page keeps it for the control and its descendants. Control state is kept
	 * in every mode. The mode is set before the page state is loaded.
	 * @param string $value a {@see TViewStateMode} value.
	 * @since 4.4.0
	 */
	public function setViewStateMode($value)
	{
		$value = TPropertyValue::ensureEnum($value, TViewStateMode::class);
		$this->_flags &= ~(self::IS_VIEWSTATE_MODE_ENABLED | self::IS_VIEWSTATE_MODE_DISABLED);
		if ($value === TViewStateMode::Enabled) {
			$this->_flags |= self::IS_VIEWSTATE_MODE_ENABLED;
		} elseif ($value === TViewStateMode::Disabled) {
			$this->_flags |= self::IS_VIEWSTATE_MODE_DISABLED;
		}
	}

	/**
	 * Decides whether the control keeps view state, given what its parent keeps.
	 * @param bool $inherited whether the parent keeps view state.
	 * @return bool whether this control loads and saves its view state.
	 */
	private function resolveViewState(bool $inherited): bool
	{
		if ($this->_flags & (self::IS_DISABLE_VIEWSTATE | self::IS_VIEWSTATE_MODE_DISABLED)) {
			return false;
		}
		return $inherited || ($this->_flags & self::IS_VIEWSTATE_MODE_ENABLED);
	}

	/**
	 * Returns a controlstate value.
	 *
	 * This function is mainly used in defining getter functions for control properties
	 * that must be kept in controlstate.
	 * @param string $key the name of the controlstate value to be returned
	 * @param mixed $defaultValue the default value. If $key is not found in controlstate, $defaultValue will be returned
	 * @return mixed the controlstate value corresponding to $key
	 */
	protected function getControlState($key, $defaultValue = null)
	{
		return $this->_rf[self::RF_CONTROLSTATE][$key] ?? $defaultValue;
	}

	/**
	 * Sets a controlstate value.
	 *
	 * This function is very useful in defining setter functions for control properties
	 * that must be kept in controlstate.
	 * Make sure that the controlstate value must be serializable and unserializable.
	 * @param string $key the name of the controlstate value
	 * @param mixed $value the controlstate value to be set
	 * @param ?mixed $defaultValue default value. If $value===$defaultValue, the item will be cleared from controlstate
	 */
	protected function setControlState($key, $value, $defaultValue = null)
	{
		if ($value === $defaultValue) {
			unset($this->_rf[self::RF_CONTROLSTATE][$key]);
		} else {
			$this->_rf[self::RF_CONTROLSTATE][$key] = $value;
		}
	}

	/**
	 * Clears a controlstate value.
	 * @param string $key the name of the controlstate value to be cleared
	 */
	protected function clearControlState($key)
	{
		unset($this->_rf[self::RF_CONTROLSTATE][$key]);
	}

	/**
	 * Sets a value indicating whether we should keep data in viewstate.
	 * When it is false, data saved via setViewState() will not be persisted.
	 * By default, it is true, meaning data will be persisted across postbacks.
	 * @param bool $enabled whether data should be persisted
	 */
	public function trackViewState($enabled)
	{
		$this->_trackViewState = TPropertyValue::ensureBoolean($enabled);
	}

	/**
	 * Returns a viewstate value.
	 *
	 * This function is very useful in defining getter functions for component properties
	 * that must be kept in viewstate.
	 * @param string $key the name of the viewstate value to be returned
	 * @param mixed $defaultValue the default value. If $key is not found in viewstate, $defaultValue will be returned
	 * @return mixed the viewstate value corresponding to $key
	 */
	public function getViewState($key, $defaultValue = null)
	{
		if (isset($this->_viewState[$key])) {
			return $this->_viewState[$key];
		} elseif (isset($this->_tempState[$key])) {
			if (is_object($this->_tempState[$key]) && $this->_trackViewState) {
				$this->_viewState[$key] = $this->_tempState[$key];
			}
			return $this->_tempState[$key];
		} else {
			return $defaultValue;
		}
	}

	/**
	 * Sets a viewstate value.
	 *
	 * This function is very useful in defining setter functions for control properties
	 * that must be kept in viewstate.
	 * Make sure that the viewstate value must be serializable and unserializable.
	 * @param string $key the name of the viewstate value
	 * @param mixed $value the viewstate value to be set
	 * @param ?mixed $defaultValue default value. If $value===$defaultValue, the item will be cleared from the viewstate.
	 */
	public function setViewState($key, $value, $defaultValue = null)
	{
		if ($this->_trackViewState) {
			unset($this->_tempState[$key]);
			$this->_viewState[$key] = $value;
		} else {
			unset($this->_viewState[$key]);
			if ($value === $defaultValue) {
				unset($this->_tempState[$key]);
			} else {
				$this->_tempState[$key] = $value;
			}
		}
	}

	/**
	 * Clears a viewstate value.
	 * @param string $key the name of the viewstate value to be cleared
	 */
	public function clearViewState($key)
	{
		unset($this->_viewState[$key]);
		unset($this->_tempState[$key]);
	}

	/**
	 * Sets up the binding between a property (or property path) and an expression.
	 * The context of the expression is the template control (or the control itself if it is a page).
	 * @param string $name the property name, or property path
	 * @param string $expression the expression
	 */
	public function bindProperty($name, $expression)
	{
		$this->_rf[self::RF_DATA_BINDINGS][$name] = $expression;
	}

	/**
	 * Breaks the binding between a property (or property path) and an expression.
	 * @param string $name the property name (or property path)
	 */
	public function unbindProperty($name)
	{
		unset($this->_rf[self::RF_DATA_BINDINGS][$name]);
	}

	/**
	 * Sets up the binding between a property (or property path) and an expression.
	 * Unlike regular databinding, the expression bound by this method
	 * is automatically evaluated during {@see prerenderRecursive()}.
	 * The context of the expression is the template control (or the control itself if it is a page).
	 * @param string $name the property name, or property path
	 * @param string $expression the expression
	 */
	public function autoBindProperty($name, $expression)
	{
		$this->_rf[self::RF_AUTO_BINDINGS][$name] = $expression;
	}

	/**
	 * Performs the databinding for this control.
	 */
	public function dataBind()
	{
		$this->dataBindProperties();
		$this->onDataBinding(null);
		$this->dataBindChildren();
	}

	/**
	 * Databinding properties of the control.
	 */
	protected function dataBindProperties()
	{
		Prado::trace("Data bind properties", TControl::class);
		if (isset($this->_rf[self::RF_DATA_BINDINGS])) {
			$this->evaluateBoundProperties($this->_rf[self::RF_DATA_BINDINGS]);
		}
	}

	/**
	 * Evaluates a map of bound expressions and writes each result to its property
	 * path. The paths are applied in the structural order of
	 * {@see \Prado\TComponent::setSubProperties}, so a parent path is written
	 * before any path nested beneath it; each expression is evaluated immediately
	 * before its own write. The context of the expressions is the template control,
	 * or the control itself when it has none.
	 * @param array $bindings the `property path => expression` map to evaluate.
	 * @since 4.4.0
	 */
	protected function evaluateBoundProperties(array $bindings): void
	{
		if (($context = $this->getTemplateControl()) === null) {
			$context = $this;
		}
		if (count($bindings) > 1) {
			$bindings = self::sortPropertyPaths($bindings);
		}
		foreach ($bindings as $property => $expression) {
			$this->setSubProperty($property, $context->evaluateExpression($expression));
		}
	}

	/**
	 * Sets up a one-time binding between a property (or property path) and an expression.
	 * The expression is evaluated once at the start of {@see initRecursive()} and the
	 * result is passed to the property setter. This is the mechanism behind the
	 * template `<%! %>` attribute tag. The binding runs before {@see onInit()},
	 * before theme skins are applied, and before viewstate or postback data are loaded.
	 * The context of the expression is the template control (or the control itself if it is a page).
	 * @param string $name the property name, or property path
	 * @param string $expression the expression
	 * @since 4.4.0
	 */
	public function initBindProperty($name, $expression)
	{
		$this->_rf[self::RF_INIT_BINDINGS][$name] = $expression;
	}

	/**
	 * Applies the init bindings of the control and discards them.
	 * @since 4.4.0
	 */
	protected function initDataBindProperties()
	{
		if (isset($this->_rf[self::RF_INIT_BINDINGS])) {
			$bindings = $this->_rf[self::RF_INIT_BINDINGS];
			unset($this->_rf[self::RF_INIT_BINDINGS]);
			$this->evaluateBoundProperties($bindings);
		}
	}

	/**
	 * Auto databinding properties of the control.
	 */
	protected function autoDataBindProperties()
	{
		if (isset($this->_rf[self::RF_AUTO_BINDINGS])) {
			$this->evaluateBoundProperties($this->_rf[self::RF_AUTO_BINDINGS]);
		}
	}

	/**
	 * Databinding child controls.
	 */
	protected function dataBindChildren()
	{
		Prado::trace("dataBindChildren()", TControl::class);
		if (isset($this->_rf[self::RF_CONTROLS])) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof IBindable) {
					$control->dataBind();
				}
			}
		}
	}

	/**
	 * @return bool whether child controls have been created
	 */
	final protected function getChildControlsCreated()
	{
		return ($this->_flags & self::IS_CHILD_CREATED) !== 0;
	}

	/**
	 * Sets a value indicating whether child controls are created.
	 * If false, any existing child controls will be cleared up.
	 * @param bool $value whether child controls are created
	 */
	final protected function setChildControlsCreated($value)
	{
		if ($value) {
			$this->_flags |= self::IS_CHILD_CREATED;
		} else {
			if ($this->getHasControls() && ($this->_flags & self::IS_CHILD_CREATED)) {
				$this->getControls()->clear();
			}
			$this->_flags &= ~self::IS_CHILD_CREATED;
		}
	}

	/**
	 * Ensures child controls are created.
	 * If child controls are not created yet, this method will invoke
	 * {@see createChildControls} to create them. When creation throws, the
	 * controls count as created and the exception or error passes on.
	 */
	public function ensureChildControls()
	{
		if (!($this->_flags & self::IS_CHILD_CREATED) && !($this->_flags & self::IS_CREATING_CHILD)) {
			try {
				$this->_flags |= self::IS_CREATING_CHILD;
				$this->getAdapterControl()->createChildControls();
				$this->_flags &= ~self::IS_CREATING_CHILD;
				$this->_flags |= self::IS_CHILD_CREATED;
			} catch (\Throwable $e) {
				$this->_flags &= ~self::IS_CREATING_CHILD;
				$this->_flags |= self::IS_CHILD_CREATED;
				throw $e;
			}
		}
	}

	/**
	 * Creates child controls.
	 * This method can be overridden for controls who want to have their controls.
	 * Do not call this method directly. Instead, call {@see ensureChildControls}
	 * to ensure child controls are created only once.
	 * @method dyCreateChildControls() for the behaviors to process children.
	 */
	public function createChildControls()
	{
		$this->dyCreateChildControls();
	}

	/**
	 * Finds a control by ID path within the current naming container.
	 * The current naming container is either the control itself
	 * if it implements {@see \Prado\Web\UI\INamingContainer} or the control's naming container.
	 * The ID path is an ID sequence separated by '.' or by {@see getIdSeparator()}.
	 * For example, 'Repeater1.Item1.Button1' looks for a control with ID 'Button1'
	 * whose naming container is 'Item1' whose naming container is 'Repeater1'.
	 * @param string $id ID of the control to be looked up
	 * @throws TInvalidDataValueException if a control's ID is found not unique within its naming container.
	 * @return ?mixed the control found, null if not found
	 */
	public function findControl($id)
	{
		$separator = self::getIdSeparator();
		$id = strtr($id, '.', $separator);
		$container = ($this instanceof INamingContainer) ? $this : $this->getNamingContainer();
		if (!$container || !$container->getHasControls()) {
			return null;
		}
		if (!isset($container->_rf[self::RF_NAMED_CONTROLS])) {
			$container->_rf[self::RF_NAMED_CONTROLS] = [];
			$container->fillNameTable($container, $container->_rf[self::RF_CONTROLS]);
		}
		if (($pos = strpos($id, $separator)) === false) {
			return $container->_rf[self::RF_NAMED_CONTROLS][$id] ?? null;
		} else {
			$cid = substr($id, 0, $pos);
			$sid = substr($id, $pos + 1);
			if (isset($container->_rf[self::RF_NAMED_CONTROLS][$cid])) {
				return $container->_rf[self::RF_NAMED_CONTROLS][$cid]->findControl($sid);
			} else {
				return null;
			}
		}
	}

	/**
	 * Finds all child and grand-child controls that are of the specified type.
	 * @template T
	 * @param class-string<T> $type the class name
	 * @param bool $strict whether the type comparison is strict or not. If false, controls of the parent classes of the specified class will also be returned.
	 * @return T[] list of controls found
	 */
	public function findControlsByType($type, $strict = true)
	{
		$controls = [];
		if ($this->getHasControls()) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if (is_object($control) && ($control::class === $type || (!$strict && ($control instanceof $type)))) {
					$controls[] = $control;
				}
				if (($control instanceof TControl) && $control->getHasControls()) {
					$controls = array_merge($controls, $control->findControlsByType($type, $strict));
				}
			}
		}
		return $controls;
	}

	/**
	 * Finds all child and grand-child controls with the specified ID.
	 * Note, this method is different from {@see findControl} in that
	 * it searches through all controls that have this control as the ancestor
	 * while {@see findcontrol} only searches through controls that have this
	 * control as the direct naming container.
	 * @param string $id the ID being looked for
	 * @return array list of controls found
	 */
	public function findControlsByID($id)
	{
		$controls = [];
		if ($this->getHasControls()) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof TControl) {
					if ($control->_id === $id) {
						$controls[] = $control;
					}
					$controls = array_merge($controls, $control->findControlsByID($id));
				}
			}
		}
		return $controls;
	}

	/**
	 * Resets the control as a naming container.
	 * Only framework developers should use this method.
	 */
	public function clearNamingContainer()
	{
		unset($this->_rf[self::RF_NAMED_CONTROLS_ID]);
		$this->clearNameTable();
	}

	/**
	 * Registers an object by a name.
	 * A registered object can be accessed like a public member variable.
	 * This method should only be used by framework and control developers.
	 * @param string $name name of the object
	 * @param object $object object to be declared
	 * @see __get
	 */
	public function registerObject($name, $object)
	{
		if (isset($this->_rf[self::RF_NAMED_OBJECTS][$name])) {
			throw new TInvalidOperationException('control_object_reregistered', $name);
		}
		$this->_rf[self::RF_NAMED_OBJECTS][$name] = $object;
	}

	/**
	 * Unregisters an object by name.
	 * @param string $name name of the object
	 * @see registerObject
	 */
	public function unregisterObject($name)
	{
		unset($this->_rf[self::RF_NAMED_OBJECTS][$name]);
	}

	/**
	 * @see registerObject
	 * @param mixed $name
	 * @return bool whether an object has been registered with the name
	 */
	public function isObjectRegistered($name)
	{
		return isset($this->_rf[self::RF_NAMED_OBJECTS][$name]);
	}

	/**
	 * @return bool true if the child control has been initialized.
	 */
	public function getHasChildInitialized()
	{
		return $this->getControlStage() >= self::CS_CHILD_INITIALIZED;
	}

	/**
	 * @return bool true if the onInit event has raised.
	 */
	public function getHasInitialized()
	{
		return $this->getControlStage() >= self::CS_INITIALIZED;
	}

	/**
	 * @return bool true if the control has loaded post data.
	 */
	public function getHasLoadedPostData()
	{
		return $this->getControlStage() >= self::CS_STATE_LOADED;
	}

	/**
	 * @return bool true if the onLoad event has raised.
	 */
	public function getHasLoaded()
	{
		return $this->getControlStage() >= self::CS_LOADED;
	}

	/**
	 * @return bool true if onPreRender event has raised.
	 */
	public function getHasPreRendered()
	{
		return $this->getControlStage() >= self::CS_PRERENDERED;
	}

	/**
	 * Returns the named registered object.
	 * A component with explicit ID on a template will be registered to
	 * the template owner. This method allows you to obtain this component
	 * with the ID.
	 * @param mixed $name
	 * @return mixed the named registered object. Null if object is not found.
	 */
	public function getRegisteredObject($name)
	{
		return $this->_rf[self::RF_NAMED_OBJECTS][$name] ?? null;
	}

	/**
	 * Returns the objects registered with this control by name.
	 * A control declared with an `ID` in a template is registered with its naming
	 * container under that ID; {@see registerObject()} adds any other object.
	 * @return array<string, object> the registered objects keyed by name
	 * @since 4.4.0
	 */
	public function getRegisteredObjects(): array
	{
		return $this->_rf[self::RF_NAMED_OBJECTS] ?? [];
	}

	/**
	 * @todo v4.4 param $inTemplate for whether or not its for template or for creating control
	 *					This can be used by TModuleView.
	 * @return bool whether body contents are allowed for this control. Defaults to true.
	 */
	public function getAllowChildControls()
	{
		return true;
	}

	/**
	 * Adds the object instantiated on a template to the child control collection.
	 * This method overrides the parent implementation.
	 * Only framework developers and control developers should use this method.
	 * @param \Prado\TComponent|string $object text string or component parsed and instantiated in template
	 * @see createdOnTemplate
	 */
	public function addParsedObject($object)
	{
		$this->getControls()->add($object);
	}

	/**
	 * Clears up the child state data.
	 * After a control loads its state, those state that do not belong to
	 * any existing child controls are stored as child state.
	 * This method will remove these state.
	 * Only frameworker developers and control developers should use this method.
	 */
	final protected function clearChildState()
	{
		unset($this->_rf[self::RF_CHILD_STATE]);
	}

	/**
	 * @param \Prado\Web\UI\TControl $ancestor the potential ancestor control
	 * @return bool if the control is a descendent (parent, parent of parent, etc.)
	 * of the specified control
	 */
	final protected function isDescendentOf($ancestor)
	{
		$control = $this;
		while ($control !== $ancestor && $control->_parent) {
			$control = $control->_parent;
		}
		return $control === $ancestor;
	}

	/**
	 * Adds a control into the child collection of the control.
	 * Control lifecycles will be caught up during the addition.
	 * Only framework developers should use this method.
	 * @param \Prado\Web\UI\TControl $control the new child control
	 */
	public function addedControl($control)
	{
		if ($control->_parent) {
			$control->_parent->getControls()->remove($control);
		}
		$control->_parent = $this;
		$control->_page = $this->getPage();
		$namingContainer = ($this instanceof INamingContainer) ? $this : $this->_namingContainer;
		if ($namingContainer) {
			$control->_namingContainer = $namingContainer;
			if ($control->_id === '') {
				$control->generateAutomaticID();
			} else {
				$namingContainer->clearNameTable();
			}
			$control->clearCachedUniqueID($control instanceof INamingContainer);
		}

		if ($this->_stage >= self::CS_CHILD_INITIALIZED) {
			$control->initRecursive($namingContainer);
			if ($this->_stage >= self::CS_STATE_LOADED) {
				if (isset($this->_rf[self::RF_CHILD_STATE][$control->_id])) {
					$state = $this->_rf[self::RF_CHILD_STATE][$control->_id];
					unset($this->_rf[self::RF_CHILD_STATE][$control->_id]);
				} else {
					$state = null;
				}
				$control->loadStateRecursive($state, $this->getEnableViewState(true));
				if ($this->_stage >= self::CS_LOADED) {
					$control->loadRecursive();
					if ($this->_stage >= self::CS_PRERENDERED) {
						$control->preRenderRecursive();
					}
				}
			}
		}
	}

	/**
	 * Removes a control from the child collection of the control.
	 * Only framework developers should use this method.
	 * @param \Prado\Web\UI\TControl $control the child control removed
	 */
	public function removedControl($control)
	{
		if ($this->_namingContainer) {
			$this->_namingContainer->clearNameTable();
		}
		$control->unloadRecursive();
		$control->_parent = null;
		$control->_page = null;
		$control->_namingContainer = null;
		$control->_tplControl = null;
		//$control->_stage=self::CS_CONSTRUCTED;
		if (!($control->_flags & self::IS_ID_SET)) {
			$control->_id = '';
		} else {
			unset($this->_rf[self::RF_NAMED_OBJECTS][$control->_id]);
		}
		$control->clearCachedUniqueID(true);
	}

	/**
	 * Performs the Init step for the control and all its child controls.
	 * Init bindings ({@see initBindProperty()}) are applied first, so
	 * {@see createChildControls()} and {@see onInit()} see their values.
	 * Only framework developers should use this method.
	 * @param \Prado\Web\UI\TControl $namingContainer the naming container control
	 */
	protected function initRecursive($namingContainer = null)
	{
		$this->initDataBindProperties();
		$this->ensureChildControls();
		if ($this->getHasControls()) {
			if ($this instanceof INamingContainer) {
				$namingContainer = $this;
			}
			$page = $this->getPage();
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof TControl) {
					$control->_namingContainer = $namingContainer;
					$control->_page = $page;
					if ($control->_id === '' && $namingContainer) {
						$control->generateAutomaticID();
					}
					$control->initRecursive($namingContainer);
				}
			}
		}
		if ($this->_stage < self::CS_INITIALIZED) {
			$this->_stage = self::CS_CHILD_INITIALIZED;
			if (($page = $this->getPage()) && $this->getEnableTheming() && !($this->_flags & self::IS_SKIN_APPLIED)) {
				$page->applyControlSkin($this);
				$this->_flags |= self::IS_SKIN_APPLIED;
			}
			$this->getAdapterControl()->onInit(null);
			$this->_stage = self::CS_INITIALIZED;
		}
	}

	/**
	 * Performs the Load step for the control and all its child controls.
	 * Only framework developers should use this method.
	 */
	protected function loadRecursive()
	{
		if ($this->_stage < self::CS_LOADED) {
			$this->getAdapterControl()->onLoad(null);
		}
		if ($this->getHasControls()) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof TControl) {
					$control->loadRecursive();
				}
			}
		}
		if ($this->_stage < self::CS_LOADED) {
			$this->_stage = self::CS_LOADED;
		}
	}

	/**
	 * Performs the PreRender step for the control and all its child controls.
	 * Only framework developers should use this method.
	 */
	protected function preRenderRecursive()
	{
		$this->autoDataBindProperties();

		if ($this->getVisible(false)) {
			$this->getAdapterControl()->onPreRender(null);
			if ($this->getHasControls()) {
				foreach ($this->_rf[self::RF_CONTROLS] as $control) {
					if ($control instanceof TControl) {
						$control->preRenderRecursive();
					} elseif ($control instanceof TCompositeLiteral) {
						$control->evaluateDynamicContent();
					}
				}
			}
		}
		$this->_stage = self::CS_PRERENDERED;
	}

	/**
	 * Performs the Unload step for the control and all its child controls.
	 * Only framework developers should use this method.
	 */
	protected function unloadRecursive()
	{
		if (!($this->_flags & self::IS_ID_SET)) {
			$this->_id = '';
		}
		if ($this->getHasControls()) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof TControl) {
					$control->unloadRecursive();
				}
			}
		}
		$this->getAdapterControl()->onUnload(null);
	}

	/**
	 * This method is invoked when the control enters 'OnInit' stage.
	 * The method raises 'OnInit' event.
	 * If you override this method, be sure to call the parent implementation
	 * so that the event handlers can be invoked.
	 * @param \Prado\TEventParameter $param event parameter to be passed to the event handlers
	 */
	public function onInit($param)
	{
		$this->raiseEvent('OnInit', $this, $param);
	}

	/**
	 * This method is invoked when the control enters 'OnLoad' stage.
	 * The method raises 'OnLoad' event.
	 * If you override this method, be sure to call the parent implementation
	 * so that the event handlers can be invoked.
	 * @param \Prado\TEventParameter $param event parameter to be passed to the event handlers
	 */
	public function onLoad($param)
	{
		$this->raiseEvent('OnLoad', $this, $param);
	}

	/**
	 * Raises 'OnDataBinding' event.
	 * This method is invoked when {@see dataBind} is invoked.
	 * @param \Prado\TEventParameter $param event parameter to be passed to the event handlers
	 */
	public function onDataBinding($param)
	{
		Prado::trace("onDataBinding()", TControl::class);
		$this->raiseEvent('OnDataBinding', $this, $param);
	}


	/**
	 * This method is invoked when the control enters 'OnUnload' stage.
	 * The method raises 'OnUnload' event.
	 * If you override this method, be sure to call the parent implementation
	 * so that the event handlers can be invoked.
	 * @param \Prado\TEventParameter $param event parameter to be passed to the event handlers
	 */
	public function onUnload($param)
	{
		$this->raiseEvent('OnUnload', $this, $param);
	}

	/**
	 * This method is invoked when the control enters 'OnPreRender' stage.
	 * The method raises 'OnPreRender' event.
	 * If you override this method, be sure to call the parent implementation
	 * so that the event handlers can be invoked.
	 * @param \Prado\TEventParameter $param event parameter to be passed to the event handlers
	 */
	public function onPreRender($param)
	{
		$this->raiseEvent('OnPreRender', $this, $param);
	}

	/**
	 * Invokes the parent's bubbleEvent method.
	 * A control who wants to bubble an event must call this method in its onEvent method.
	 * @param \Prado\Web\UI\TControl $sender sender of the event
	 * @param \Prado\TEventParameter $param event parameter
	 * @see bubbleEvent
	 */
	protected function raiseBubbleEvent($sender, $param)
	{
		$control = $this;
		while ($control = $control->_parent) {
			if ($control->bubbleEvent($sender, $param)) {
				break;
			}
		}
	}

	/**
	 * This method responds to a bubbled event.
	 * This method should be overriden to provide customized response to a bubbled event.
	 * Check the type of event parameter to determine what event is bubbled currently.
	 * @param \Prado\Web\UI\TControl $sender sender of the event
	 * @param \Prado\TEventParameter $param event parameters
	 * @return bool true if the event bubbling is handled and no more bubbling.
	 * @see raiseBubbleEvent
	 */
	public function bubbleEvent($sender, $param)
	{
		return false;
	}

	/**
	 * Broadcasts an event.
	 * The event will be sent to all controls on the current page hierarchy.
	 * If a control defines the event, the event will be raised for the control.
	 * If a control implements {@see \Prado\Web\UI\IBroadcastEventReceiver}, its
	 * {@see \Prado\Web\UI\IBroadcastEventReceiver::broadcastEventReceived broadcastEventReceived()} method will
	 * be invoked which gives the control a chance to respond to the event.
	 * For example, when broadcasting event 'OnClick', all controls having 'OnClick'
	 * event will have this event raised, and all controls implementing
	 * {@see \Prado\Web\UI\IBroadcastEventReceiver} will also have its
	 * {@see \Prado\Web\UI\IBroadcastEventReceiver::broadcastEventReceived broadcastEventReceived()}
	 * invoked.
	 * @param string $name name of the broadcast event
	 * @param \Prado\Web\UI\TControl $sender sender of this event
	 * @param \Prado\TEventParameter $param event parameter
	 */
	public function broadcastEvent($name, $sender, $param)
	{
		$rootControl = (($page = $this->getPage()) === null) ? $this : $page;
		$rootControl->broadcastEventInternal($name, $sender, new TBroadcastEventParameter($name, $param));
	}

	/**
	 * Recursively broadcasts an event.
	 * This method should only be used by framework developers.
	 * @param string $name name of the broadcast event
	 * @param \Prado\Web\UI\TControl $sender sender of the event
	 * @param TBroadcastEventParameter $param event parameter
	 */
	private function broadcastEventInternal($name, $sender, $param)
	{
		if ($this->hasEvent($name)) {
			$this->raiseEvent($name, $sender, $param->getParameter());
		}
		if ($this instanceof IBroadcastEventReceiver) {
			$this->broadcastEventReceived($sender, $param);
		}
		if ($this->getHasControls()) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof TControl) {
					$control->broadcastEventInternal($name, $sender, $param);
				}
			}
		}
	}

	/**
	 * Traverse the whole control hierarchy rooted at this control.
	 * Callback function may be invoked for each control being visited.
	 * A pre-callback is invoked before traversing child controls;
	 * A post-callback is invoked after traversing child controls.
	 * Callback functions can be global functions or class methods.
	 * They must be of the following signature:
	 * ```php
	 * function callback_func($control,$param) {...}
	 * ```
	 * where $control refers to the control being visited and $param is the
	 * parameter that is passed originally when calling this traverse function.
	 *
	 * @param mixed $param parameter to be passed to callbacks for each control
	 * @param ?callable $preCallback callback invoked before traversing child controls. If null, it is ignored.
	 * @param ?callable $postCallback callback invoked after traversing child controls. If null, it is ignored.
	 */
	protected function traverseChildControls($param, $preCallback = null, $postCallback = null)
	{
		if ($preCallback !== null) {
			call_user_func($preCallback, $this, $param);
		}
		if ($this->getHasControls()) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof TControl) {
					$control->traverseChildControls($param, $preCallback, $postCallback);
				}
			}
		}
		if ($postCallback !== null) {
			call_user_func($postCallback, $this, $param);
		}
	}

	/**
	 * Renders the control.
	 *
	 * Skips rendering when the control is not visible.  When `onRenderFilter` handlers
	 * are registered the output is captured, passed through those handlers as a
	 * {@see TRenderFilterParameter} (accessible via {@see TRenderFilterParameter::RENDER_FILTER_TEXT}
	 * / {@see TRenderFilterParameter::RENDER_FILTER_DOM} or the getter/setter API), and the
	 * modified HTML is written to `$writer`.  Handlers may exchange state via extra array keys.
	 * {@see getRenderFilterExempt} exempts the output from the filters of the ancestors.
	 * {@see getRenderFilterDepth} limits the levels of output the filters of a control see.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer the writer used for rendering
	 */
	public function renderControl($writer)
	{
		if ($this instanceof IActiveControl || $this->getVisible(false)) {
			$depth = $this->preRenderFilterDepth($writer);
			$exempt = $this->preRenderFilterExempt($writer);
			$oldWriter = $this->preRenderFilter($writer);
			$this->getAdapterControl()->render($writer);
			$this->processRenderFilter($writer, $oldWriter);
			$this->processRenderFilterExempt($writer, $exempt);
			$this->processRenderFilterDepth($writer, $depth);
		}
	}

	/**
	 * Renders the control.
	 * This method is invoked by {@see renderControl} when the control is visible.
	 * You can override this method to provide customized rendering of the control.
	 * By default, the control simply renders all its child contents.
	 * @param \Prado\Web\UI\THtmlWriter $writer the writer used for the rendering purpose
	 */
	public function render($writer)
	{
		$this->renderChildren($writer);
	}

	/**
	 * Renders the children of the control.
	 *
	 * Each child is dispatched by type: strings are written directly; {@see TControl}
	 * children call {@see TControl::renderControl}; non-`TControl` {@see IFilterRenderable}
	 * children are wrapped in the capture-and-restore filter lifecycle (with `onRenderFilter`
	 * handlers registered on the child); plain {@see IRenderable} children call `render()`
	 * with no filtering.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer the writer used for the rendering purpose
	 */
	public function renderChildren($writer)
	{
		if ($this->getHasControls()) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if (is_string($control)) {
					$writer->write($control);
				} elseif ($control instanceof TControl) {
					$control->renderControl($writer);
				} elseif ($control instanceof IFilterRenderable) {
					$oldWriter = $this->preRenderFilter($writer, $control);
					$control->render($writer);
					$this->processRenderFilter($writer, $oldWriter, $control);
				} elseif ($control instanceof IRenderable) {
					$control->render($writer);
				}
			}
		}
	}

	/**
	 * Sets up output capture for `onRenderFilter` filtering.
	 *
	 * Returns `null` (no-op) when no handlers are registered.  Otherwise replaces
	 * the writer's inner text-writer with a fresh {@see TTextWriter} and returns
	 * the original for later restoration by {@see processRenderFilter}.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer writer currently in use
	 * @param ?IFilterRenderable $control control to test for handlers; defaults to `$this`
	 * @return ?ITextWriter original inner writer, or `null` when filtering is disabled
	 * @see processRenderFilter()
	 * @since 4.3.3
	 */
	protected function preRenderFilter($writer, $control = null)
	{
		$control ??= $this;
		if (!$control->hasEventHandler('onRenderFilter')) {
			return null;
		}
		if ($writer instanceof THtmlWriter) {
			$context = $writer->getRenderFilterContext();
			if ($context === null) {
				$context = new TRenderFilterContext();
				$writer->setRenderFilterContext($context);
			}
			$context->beginCapture($control instanceof TControl ? $control->getRenderFilterDepth() : 0);
		}
		$oldWriter = $writer->getWriter();
		$writer->setWriter($this->newRenderFilterWriter());
		return $oldWriter;
	}

	/**
	 * Returns a fresh {@see TTextWriter} for capturing rendered output.
	 * Override to substitute a custom writer implementation.
	 *
	 * @return TTextWriter
	 * @since 4.3.3
	 */
	protected function newRenderFilterWriter()
	{
		return new TTextWriter();
	}

	/**
	 * Finalizes output filtering after rendering completes.
	 *
	 * No-op when `$oldWriter` is `null`.  Otherwise flushes the capture buffer,
	 * passes the HTML through `onRenderFilter`, writes the result to `$oldWriter`,
	 * and restores the original writer.  The outermost filter restores the exempt
	 * output ({@see TRenderFilterContext::endCapture}).
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer writer holding the capture buffer
	 * @param ?ITextWriter $oldWriter original writer to restore, or `null` when filtering is disabled
	 * @param ?IFilterRenderable $control control to raise `onRenderFilter` on; defaults to `$this`
	 * @see preRenderFilter()
	 * @since 4.3.3
	 */
	protected function processRenderFilter($writer, $oldWriter, $control = null)
	{
		if (!$oldWriter) {
			return;
		}
		$output = $writer->getWriter()->flush();
		$context = ($writer instanceof THtmlWriter) ? $writer->getRenderFilterContext() : null;
		if (!empty($output)) {
			$control ??= $this;
			$output = ($context !== null) ? $context->filterOutput($control, $output) : $control->onRenderFilter($output);
		}
		if ($context !== null) {
			$output = $context->endCapture((string) $output);
		}
		if (!empty($output)) {
			$oldWriter->write($output);
		}
		$writer->setWriter($oldWriter);
	}

	/**
	 * Starts this control's output one level further below the filters with a
	 * depth limit ({@see getRenderFilterDepth}), and writes the markers that bound it.
	 *
	 * Returns false (no-op) when no filter has captured output of `$writer`.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer writer currently in use
	 * @return bool whether the output started a level
	 * @see processRenderFilterDepth()
	 * @since 4.4.0
	 */
	protected function preRenderFilterDepth($writer): bool
	{
		if (!($writer instanceof THtmlWriter) || ($context = $writer->getRenderFilterContext()) === null) {
			return false;
		}
		if (($markers = $context->beginControl()) !== '') {
			$writer->write($markers);
		}
		return true;
	}

	/**
	 * Ends the level that {@see preRenderFilterDepth} started, and writes the markers that bound it.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer writer currently in use
	 * @param bool $depth the value {@see preRenderFilterDepth} returned
	 * @since 4.4.0
	 */
	protected function processRenderFilterDepth($writer, bool $depth): void
	{
		if ($depth && ($markers = $writer->getRenderFilterContext()->endControl()) !== '') {
			$writer->write($markers);
		}
	}

	/**
	 * Starts the exemption of this control's output from the render filters of its
	 * ancestors, or its re-enabling inside an exempt ancestor ({@see getRenderFilterExempt}).
	 *
	 * Returns `null` (no-op) when no filter has captured output of `$writer`.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer writer currently in use
	 * @return ?bool the RenderFilterExempt value started, or `null` when nothing started
	 * @see processRenderFilterExempt()
	 * @since 4.4.0
	 */
	protected function preRenderFilterExempt($writer): ?bool
	{
		if (!($writer instanceof THtmlWriter) || ($context = $writer->getRenderFilterContext()) === null) {
			return null;
		}
		$exempt = $this->getRenderFilterExempt();
		if ($exempt === true && $context->beginExempt($writer)) {
			return true;
		}
		if ($exempt === false && $context->beginFilter($writer)) {
			return false;
		}
		return null;
	}

	/**
	 * Ends what {@see preRenderFilterExempt} started.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer writer currently in use
	 * @param ?bool $exempt the value {@see preRenderFilterExempt} returned
	 * @since 4.4.0
	 */
	protected function processRenderFilterExempt($writer, ?bool $exempt): void
	{
		if ($exempt === true) {
			$writer->getRenderFilterContext()->endExempt($writer);
		} elseif ($exempt === false) {
			$writer->getRenderFilterContext()->endFilter($writer);
		}
	}

	/**
	 * This method is invoked when control state is to be saved.
	 * You can override this method to do last step state saving.
	 * Parent implementation must be invoked.
	 * @phpstan-impure
	 */
	public function saveState()
	{
	}

	/**
	 * This method is invoked right after the control has loaded its state.
	 * You can override this method to initialize data from the control state.
	 * Parent implementation must be invoked.
	 * @phpstan-impure
	 */
	public function loadState()
	{
	}

	/**
	 * Loads state (viewstate and controlstate) into a control and its children.
	 * This method should only be used by framework developers.
	 * @param array $state the collection of the state
	 * @param bool $needViewState whether the viewstate should be loaded
	 */
	protected function loadStateRecursive(&$state, $needViewState = true)
	{
		if (is_array($state)) {
			// A null state means the stateful properties all take default values.
			// So if the state is enabled, we have to assign the null value.
			$needViewState = $this->resolveViewState($needViewState);
			if (isset($state[1])) {
				$this->_rf[self::RF_CONTROLSTATE] = &$state[1];
				unset($state[1]);
			} else {
				unset($this->_rf[self::RF_CONTROLSTATE]);
			}
			if ($needViewState) {
				if (isset($state[0])) {
					$this->_viewState = &$state[0];
				} else {
					$this->_viewState = [];
				}
			}
			unset($state[0]);
			if ($this->getHasControls()) {
				foreach ($this->_rf[self::RF_CONTROLS] as $control) {
					if ($control instanceof TControl) {
						if (isset($state[$control->_id])) {
							$control->loadStateRecursive($state[$control->_id], $needViewState);
							unset($state[$control->_id]);
						}
					}
				}
			}
			if (!empty($state)) {
				$this->_rf[self::RF_CHILD_STATE] = &$state;
			}
		}
		$this->_stage = self::CS_STATE_LOADED;
		$this->getAdapterControl()->loadState();
	}

	/**
	 * Saves all control state (viewstate and controlstate) as a collection.
	 * This method should only be used by framework developers.
	 * @param bool $needViewState whether the viewstate should be saved
	 * @return array the collection of the control state (including its children's state).
	 */
	protected function &saveStateRecursive($needViewState = true)
	{
		$this->getAdapterControl()->saveState();
		$needViewState = $this->resolveViewState($needViewState);
		$state = [];
		if ($this->getHasControls()) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof TControl) {
					if (count($tmp = &$control->saveStateRecursive($needViewState))) {
						$state[$control->_id] = $tmp;
					}
				}
			}
		}
		if ($needViewState && !empty($this->_viewState)) {
			$state[0] = &$this->_viewState;
		}
		if (isset($this->_rf[self::RF_CONTROLSTATE])) {
			$state[1] = &$this->_rf[self::RF_CONTROLSTATE];
		}
		return $state;
	}

	/**
	 * Applies a stylesheet skin to a control.
	 * @param TPage $page the page containing the control
	 * @throws TInvalidOperationException if the stylesheet skin is applied already
	 */
	public function applyStyleSheetSkin($page)
	{
		if ($page && !($this->_flags & self::IS_STYLESHEET_APPLIED)) {
			$page->applyControlStyleSheet($this);
			$this->_flags |= self::IS_STYLESHEET_APPLIED;
		} elseif ($this->_flags & self::IS_STYLESHEET_APPLIED) {
			throw new TInvalidOperationException('control_stylesheet_applied', $this::class);
		}
	}

	/**
	 * Clears the cached UniqueID.
	 * If $recursive=true, all children's cached UniqueID will be cleared as well.
	 * @param bool $recursive whether the clearing is recursive.
	 */
	private function clearCachedUniqueID($recursive)
	{
		if ($recursive && $this->_uid !== null && isset($this->_rf[self::RF_CONTROLS])) {
			foreach ($this->_rf[self::RF_CONTROLS] as $control) {
				if ($control instanceof TControl) {
					$control->clearCachedUniqueID($recursive);
				}
			}
		}
		$this->_uid = null;
	}

	/**
	 * Generates an automatic ID for the control.
	 */
	private function generateAutomaticID()
	{
		$this->_flags &= ~self::IS_ID_SET;
		if (!isset($this->_namingContainer->_rf[self::RF_NAMED_CONTROLS_ID])) {
			$this->_namingContainer->_rf[self::RF_NAMED_CONTROLS_ID] = 0;
		}
		$id = $this->_namingContainer->_rf[self::RF_NAMED_CONTROLS_ID]++;
		$this->_id = self::AUTOMATIC_ID_PREFIX . $id;
		$this->_namingContainer->clearNameTable();
	}

	/**
	 * Clears the list of the controls whose IDs are managed by the specified naming container.
	 */
	private function clearNameTable()
	{
		unset($this->_rf[self::RF_NAMED_CONTROLS]);
	}

	/**
	 * Updates the list of the controls whose IDs are managed by the specified naming container.
	 * @param \Prado\Web\UI\TControl $container the naming container
	 * @param TControlCollection $controls list of controls
	 * @throws TInvalidDataValueException if a control's ID is not unique within its naming container.
	 */
	private function fillNameTable($container, $controls)
	{
		foreach ($controls as $control) {
			if ($control instanceof TControl) {
				if ($control->_id !== '') {
					if (isset($container->_rf[self::RF_NAMED_CONTROLS][$control->_id])) {
						throw new TInvalidDataValueException('control_id_nonunique', $control::class, $control->_id);
					} else {
						$container->_rf[self::RF_NAMED_CONTROLS][$control->_id] = $control;
					}
				}
				if (!($control instanceof INamingContainer) && $control->getHasControls()) {
					$this->fillNameTable($container, $control->_rf[self::RF_CONTROLS]);
				}
			}
		}
	}
}
