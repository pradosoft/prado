<?php

/**
 * TTemplateManager and TTemplate class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TException;
use Prado\Exceptions\TTemplateException;
use Prado\Prado;
use Prado\TComponent;
use Prado\TComponentReflection;
use Prado\Web\Javascripts\TJavaScriptLiteral;
use Prado\Web\Services\TPageService;

/**
 * TTemplate class
 *
 * TTemplate implements PRADO template parsing logic.
 * A TTemplate object represents a parsed PRADO control template.
 * It can instantiate the template as child controls of a specified control.
 * The template format is like HTML, with the following special tags introduced,
 * - component tags: a component tag represents the configuration of a component.
 *   The tag name is in the format of com:ComponentType, where ComponentType is
 *   the component class name. Component tags must be well-formed. Attributes of
 *   the component tag are treated as either property initial values, event handler
 *   attachment, or regular tag attributes.
 * - property tags: property tags are used to set large block of attribute values.
 *   The property tag name is in the format of <prop:AttributeName> where AttributeName
 *   can be a property name, an event name or a regular tag attribute name.
 * - group subproperty tags: subproperties of a common property can be configured using
 *   <prop:MainProperty SubProperty1="Value1" SubProperty2="Value2" .../>
 * - directive: directive specifies the property values for the template owner.
 *   It is in the format of <%@ property name-value pairs %>;
 * - expressions: They are in the format of <%= PHP expression %>, <%: PHP expression %>
 *   and <%% PHP statements %>. <%: %> writes the value through
 *   {@see \Prado\Web\THttpUtility::htmlEscape()}; <%= %> writes it as is.
 *   Attribute values accept <%= %>, <%: %>, <%! %>, <%# %>, <%~ %>,
 *   <%$ %>, <%[ ]%> and <%/ %> tags, alone or mixed with literal text.
 *   <%! %> is an attribute-only tag. On a {@see \Prado\Web\UI\TControl} it is
 *   applied once at the start of the control's initRecursive() through
 *   {@see \Prado\Web\UI\TControl::initBindProperty()}; on other components it is
 *   evaluated at template instantiation. <%= %> on a TControl defers evaluation
 *   to PreRender through {@see \Prado\Web\UI\TControl::autoBindProperty()}.
 *   <%! %> is for properties that must hold their value before Init completes,
 *   such as ValidationGroup or input defaults that posted data must override.
 *   Every control in the template is discoverable by ID when a <%! %> expression
 *   runs; a later sibling's own <%! %> values are not yet applied.
 * - Template comments are formatted as  <!--- comments --->, which will be entirely
 *     stripped from the output.
 *
 * Tags other than the above are not required to be well-formed.
 *
 * A TTemplate object represents a parsed PRADO template. To instantiate the
 * template for a particular control, call {@see instantiateIn($control)}, which
 * will create and initialize all components specified in the template and
 * set their parent as $control.
 *
 * Attribute Names:
 * - Property and attribute names are matched case-insensitively for lookup. The original
 *   case, and any dash, is preserved when the property is applied through a setter or a
 *   magic `__set()`. For a subproperty such as `Style.ForeColor`, the dot notation
 *   accesses the subproperty directly.
 * - A dash carries through to the property path, so `Attributes.aria-label="Primary"`
 *   stores the HTML attribute `aria-label` and renders it verbatim. `Style.font-size`,
 *   `Style.-webkit-transform` and `Style.--brand-color` reach the CSS field of the same
 *   name; {@see \Prado\Web\UI\WebControls\TStyle::methodToAttributeName()} also reads
 *   an underscore as a dash, so `Style.font_size` reaches `font-size` as well.
 *
 * Parser behaviors:
 * A behavior of TTemplate extends the template format. A template is parsed in its
 * constructor, so the behavior is attached to the class with
 * {@see \Prado\TComponent::attachClassBehavior()} before templates are loaded. Each
 * method receives the value to return as its first parameter, and the parser methods
 * receive a {@see TTemplateParseContext} as their last parameter. The context names the
 * template file, the directive, the line, the attribute, and every enclosing tag.
 *
 * | Behavior method | Purpose |
 * |---|---|
 * | `dyTagPrefixes($prefixes, $context)` | adds tag prefixes beside `com`; a `<prefix:Type>` tag is parsed as a component tag is |
 * | `dyValidateTag($type, $prefix, $tag, $attributes, $context)` | accepts a tag of an added prefix and returns the type stored for it |
 * | `dyInstantiateTag($object, $item, $key, $tplControl, $parent)` | creates the object of a tag of an added prefix |
 * | `dyExpressionTypes($types, $context)` | adds expression type characters beside {@see EXPRESSION_TYPES} |
 * | `dyParseExpression($info, $type, $literal, $context)` | returns the `[TCompositeLiteral::TYPE_*, code]` of an expression tag, built in or added |
 * | `dyParseAttribute($propInfo, $name, $value, $context)` | returns the packed property of an attribute value |
 *
 * An item of an added prefix carries {@see TPL_PREFIX}, and {@see TPL_HAS_COMPONENTS}
 * when it encloses a `com` tag. {@see TTemplateManager} caches a parsed template with
 * the results of its behaviors and does not track them. Clear the template cache
 * after changing the behaviors of TTemplate.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author Brad Anderson <belisoful@icloud.com> dash-andCaseSupport.
 * @since 3.0
 * @method \Prado\Web\Services\TPageService getService()
 * @method array dyTagPrefixes(array $prefixes, TTemplateParseContext $context)
 * @method ?string dyValidateTag(?string $type, string $prefix, string $tag, array $attributes, TTemplateParseContext $context)
 * @method null|object|string dyInstantiateTag(null|object|string $object, array $item, int $key, \Prado\Web\UI\TControl $tplControl, object $parent)
 * @method string dyExpressionTypes(string $types, TTemplateParseContext $context)
 * @method ?array dyParseExpression(?array $info, string $type, string $literal, TTemplateParseContext $context)
 * @method array dyParseAttribute(array $propInfo, string $name, string $value, TTemplateParseContext $context)
 * @phpstan-consistent-constructor
 */
class TTemplate extends \Prado\TApplicationComponent implements ITemplate
{
	private const PARSE_SINGLE_QUOTED_VALUE = '\'.*?\'';
	private const PARSE_DOUBLE_QUOTED_VALUE = '".*?"';
	private const PARSE_EXPRESSION_VALUE = '.*?';

	/**
	 *  '<!---.*?---!?>' - template comments (stripped during parse)
	 *	'<\/?com:([\w\.\\\]+)((?:\s*[\w\.\-]+\s*=\s*\'.*?\'|\s*[\w\.\-]+\s*=\s*".*?"|\s*[\w\.\-]+\s*=\s*<%.*?%>)*)\s*\/?>' - component tags & attributes
	 *	'<%@\s*((?:\s*[\w\.]+\s*=\s*\'.*?\'|\s*[\w\.]+\s*=\s*".*?")*)\s*%>'  - directives
	 *	'<%[%#~\/\\$=\\[:](.*?)%>'  - expressions
	 *  '<prop:([\w\.\-]+)((?:\s*[\w\.\-]+=\'.*?\'|\s*[\w\.\-]+=".*?"|\s*[\w\.\-]+=<%.*?%>)*)\s*\/>' - closed group subproperty tag
	 *	'<\/?prop:([\w\.\-]+)\s*>'  - open (and end) group subproperty tag
	 */
	public const REGEX_RULES = '/<!---.*?---!?>|<\/?com:([\w\.\\\]+)((?:\s*[\w\.\-]+\s*=\s*\'.*?\'|\s*[\w\.\-]+\s*=\s*".*?"|\s*[\w\.\-]+\s*=\s*<%.*?%>)*)\s*\/?>|<\/?prop:([\w\.\-]+)\s*>|<%@\s*((?:\s*[\w\.]+\s*=\s*\'.*?\'|\s*[\w\.]+\s*=\s*".*?")*)\s*%>|<%[%#~\/\\$=\\[:](.*?)%>|<prop:([\w\.\-]+)((?:\s*[\w\.\-]+\s*=\s*\'.*?\'|\s*[\w\.\-]+\s*=\s*".*?"|\s*[\w\.\-]+\s*=\s*<%.*?%>)*)\s*\/>/msS';

	/**
	 * Different configurations of component property/event/attribute
	 */
	public const CONFIG_VALUE = 1;
	public const CONFIG_DATABIND = 2;
	public const CONFIG_EXPRESSION = 3;
	public const CONFIG_ASSET = 4;
	public const CONFIG_PARAMETER = 5;
	public const CONFIG_LOCALIZATION = 6;
	public const CONFIG_TEMPLATE = 7;
	/**
	 * Attribute expression applied at the start of a control's Init, or at
	 * template instantiation for non-control components.
	 * @since 4.4.0
	 */
	public const CONFIG_INIT_EXPRESSION = 8;

	/** Template Info Keys */
	public const TPL_PARENT_INDEX = 0;
	public const TPL_TYPE = 1;
	public const TPL_PROPS = 2;
	/**
	 * The tag prefix of an item whose tag is not a `com` tag.
	 * @since 4.4.0
	 */
	public const TPL_PREFIX = 3;
	/**
	 * Set to `true` on an item with a {@see TPL_PREFIX} that encloses a `com` tag.
	 * @since 4.4.0
	 */
	public const TPL_HAS_COMPONENTS = 4;

	/**
	 * The prefix of the component tag, `<com:Type>`.
	 * @since 4.4.0
	 */
	public const TAG_PREFIX_COMPONENT = 'com';
	/**
	 * The prefix of the property tag, `<prop:Name>`.
	 * @since 4.4.0
	 */
	public const TAG_PREFIX_PROPERTY = 'prop';
	/**
	 * The expression types that {@see parseExpression()} knows, one character each.
	 * @since 4.4.0
	 */
	public const EXPRESSION_TYPES = '%#~/$=[:';

	/** Property Info Keys */
	public const PROP_TYPE = 0;
	public const PROP_NAME = 1;
	public const PROP_VALUE = 2;

	/** @var array list of component tags and strings */
	private $_tpl = [];
	/** @var ?array list of directive settings */
	private $_directive = [];
	/** @var string context path */
	private $_contextPath;
	/** @var string template file path (if available) */
	private $_tplFile;
	/** @var int the line number that parsing starts from (internal use) */
	private $_startingLine = 0;
	/** @var ?string template content to be parsed */
	private $_content;
	/** @var bool tells whether the class and attributes should be validated before moving on	 */
	private $_attributevalidation = true;
	/** @var bool whether this template is a source template */
	private $_sourceTemplate = true;
	/** @var string hash code of the template */
	private $_hashCode = '';

	/** @var \Prado\Web\UI\TControl */
	private $_tplControl;
	/** @var ?\Prado\Web\UI\TPage the page that publishes the attribute assets of the instantiated controls. */
	private $_tplPage;
	/** @var array<string> */
	private $_includedFiles = [];
	/** @var array<int> */
	private $_includeAtLine = [];
	/** @var array<int> */
	private $_includeLines = [];
	/** @var ?TTemplateParseContext the position given to parser behaviors, null when the template has no behavior */
	private $_parseContext;
	/** @var array<string, true> the tag prefixes added by behaviors, as keys */
	private $_tagPrefixes = [];
	/** @var string the expression type characters added by behaviors */
	private $_expressionTypes = '';

	/**
	 * Constructor.
	 * The template will be parsed after construction.
	 * @param string $template the template string
	 * @param string $contextPath the template context directory
	 * @param null|string $tplFile the template file, null if no file
	 * @param int $startingLine the line number that parsing starts from (internal use)
	 * @param bool $sourceTemplate whether this template is a source template, i.e., this template is loaded from
	 * some external storage rather than from within another template.
	 */
	public function __construct($template, $contextPath, $tplFile = null, $startingLine = 0, $sourceTemplate = true)
	{
		$this->_sourceTemplate = $sourceTemplate;
		$this->_contextPath = $contextPath;
		$this->_tplFile = $tplFile;
		$this->_startingLine = $startingLine;
		$this->_content = $template;
		$this->_hashCode = sha1($template);
		parent::__construct();
		$this->parse($template);
		$this->_content = null; // reset to save memory
		$this->_parseContext = null;
	}

	/**
	 * @return string  template file path if available, null otherwise.
	 */
	public function getTemplateFile()
	{
		return $this->_tplFile;
	}

	/**
	 * @return bool whether this template is a source template, i.e., this template is loaded from
	 * some external storage rather than from within another template.
	 */
	public function getIsSourceTemplate()
	{
		return $this->_sourceTemplate;
	}

	/**
	 * @return string context directory path
	 */
	public function getContextPath()
	{
		return $this->_contextPath;
	}

	/**
	 * @return array name-value pairs declared in the directive
	 */
	public function getDirective()
	{
		return $this->_directive;
	}

	/**
	 * @return string hash code that can be used to identify the template
	 */
	public function getHashCode()
	{
		return $this->_hashCode;
	}

	/**
	 * @return array the parsed template
	 */
	public function &getItems()
	{
		return $this->_tpl;
	}

	/**
	 * @return bool whether or not validation of the template is active
	 * @since 4.2.0
	 */
	public function getAttributeValidation()
	{
		return $this->_attributevalidation;
	}

	/**
	 * @param bool $value whether or not validation of the template is active
	 * @since 4.2.0
	 */
	public function setAttributeValidation($value)
	{
		$this->_attributevalidation = $value;
	}

	/**
	 * Instantiates the template.
	 * Content in the template will be instantiated as components and text strings
	 * and passed to the specified parent control.
	 * @param \Prado\Web\UI\TControl $tplControl the control who owns the template
	 * @param null|TControl $parentControl the control who will become the root parent of the controls on the template. If null, it uses the template control.
	 *
	 * The page applies style sheet skins and publishes attribute assets (`Prop=<%~ file %>`).
	 * It resolves in this order:
	 * - the page of the template control;
	 * - the document being rendered, {@see TDocumentPage::getCurrentDocument()};
	 * - the requested page of the page service.
	 *
	 * The last two cover item templates instantiated before they are attached to a page.
	 */
	public function instantiateIn($tplControl, $parentControl = null)
	{
		$this->_tplControl = $tplControl;
		if ($parentControl === null) {
			$parentControl = $tplControl;
		}
		$page = $tplControl->getPage() ?? TDocumentPage::getCurrentDocument();
		if ($page === null && ($service = $this->getService()) !== null && $service instanceof TComponent && $service->isa(TPageService::class)) {
			$page = $service->getRequestedPage();
		}
		$this->_tplPage = $page;
		$controls = [];
		$directChildren = [];
		$appParameters = $this->getApplication()->getParameters();
		foreach ($this->_tpl as $tplKey => $tplInfo) {
			if ($tplInfo[self::TPL_PARENT_INDEX] === -1) {
				$parent = $parentControl;
			} elseif (isset($controls[$tplInfo[self::TPL_PARENT_INDEX]])) {
				$parent = $controls[$tplInfo[self::TPL_PARENT_INDEX]];
			} else {
				continue;
			}
			if (isset($tplInfo[self::TPL_PREFIX])) {	// a tag that a behavior instantiates
				$object = $this->instantiateTag($tplInfo, $tplKey, $tplControl, $parent);
				if ($object instanceof TControl ? $object->getAllowChildControls() : (is_object($object) && method_exists($object, 'addParsedObject'))) {
					$controls[$tplKey] = $object;
				}
				if ($parent === $parentControl) {
					$directChildren[] = $object;
				} elseif ($object instanceof TComponent) {
					$object->createdOnTemplate($parent);
				} else {
					$parent->addParsedObject($object);
				}
			} elseif (isset($tplInfo[self::TPL_PROPS])) {	// is a component or control, b/c it has properties
				$component = Prado::createComponent($tplInfo[self::TPL_TYPE]);
				$properties = &$tplInfo[self::TPL_PROPS];
				if (count($properties) > 1) {
					$properties = self::sortPropertyPaths($properties);
				}
				if ($component instanceof TControl) {
					if ($component instanceof \Prado\Web\UI\WebControls\TOutputCache) {
						$component->setCacheKeyPrefix($this->_hashCode . $tplKey);
					}
					$component->setTemplateControl($tplControl);
					if (isset($properties['id'])) {
						switch ($properties['id'][self::PROP_TYPE]) {
							case self::CONFIG_VALUE:break;
							case self::CONFIG_PARAMETER:
								$properties['id'][self::PROP_VALUE] = $appParameters->itemAt($properties['id'][self::PROP_VALUE]);
								break;
							default:
								$properties['id'][self::PROP_VALUE] = $component->evaluateExpression($properties['id'][self::PROP_VALUE]);
						}
						$properties['id'][self::PROP_TYPE] = self::CONFIG_VALUE;
						$tplControl->registerObject($properties['id'][self::PROP_VALUE], $component);
					}
					if (isset($properties['skinid'])) {
						switch ($properties['skinid'][self::PROP_TYPE]) {
							case self::CONFIG_VALUE:break;
							case self::CONFIG_PARAMETER:
								$properties['skinid'][self::PROP_VALUE] = $appParameters->itemAt($properties['skinid'][self::PROP_VALUE]);
								break;
							default:
								$properties['skinid'][self::PROP_VALUE] = $component->evaluateExpression($properties['skinid'][self::PROP_VALUE]);
						}
						$component->setSkinID($properties['skinid'][self::PROP_VALUE]);
						unset($properties['skinid']);
					}
					$component->trackViewState(false);
					$component->applyStyleSheetSkin($page);
					foreach ($properties as $attrKey => $propInfo) {
						$this->configureControl($component, $attrKey, $propInfo);
					}
					$component->trackViewState(true);
					if ($parent === $parentControl) {
						$directChildren[] = $component;
					} else {
						$component->createdOnTemplate($parent);
					}
					if ($component->getAllowChildControls()) {
						$controls[$tplKey] = $component;
					}
				} elseif ($component instanceof TComponent) {
					$controls[$tplKey] = $component;
					if (isset($properties['id'])) {
						if (!$component->hasProperty('id')) {
							unset($properties['id']);
						} else {
							switch ($properties['id'][self::PROP_TYPE]) {
								case self::CONFIG_VALUE:break;
								case self::CONFIG_PARAMETER:
									$properties['id'][self::PROP_VALUE] = $appParameters->itemAt($properties['id'][self::PROP_VALUE]);
									break;
								default:
									$properties['id'][self::PROP_VALUE] = $component->evaluateExpression($properties['id'][self::PROP_VALUE]);
							}
							$properties['id'][self::PROP_TYPE] = self::CONFIG_VALUE;
							$tplControl->registerObject($properties['id'][self::PROP_VALUE], $component);
						}
					}
					foreach ($properties as $attrKey => $propInfo) {
						$this->configureComponent($component, $attrKey, $propInfo);
					}
					if ($parent === $parentControl) {
						$directChildren[] = $component;
					} else {
						$component->createdOnTemplate($parent);
					}
				}
			} else {
				if ($tplInfo[self::TPL_TYPE] instanceof TCompositeLiteral) {
					// need to clone a new object because the one in template is reused
					$o = clone $tplInfo[self::TPL_TYPE];
					$o->setContainer($tplControl);
					if ($parent === $parentControl) {
						$directChildren[] = $o;
					} else {
						$parent->addParsedObject($o);
					}
				} else {
					if ($parent === $parentControl) {
						$directChildren[] = $tplInfo[self::TPL_TYPE];
					} else {
						$parent->addParsedObject($tplInfo[self::TPL_TYPE]);
					}
				}
			}
		}
		// delay setting parent till now because the parent may cause
		// the child to do lifecycle catchup which may cause problem
		// if the child needs its own child controls.
		foreach ($directChildren as $control) {
			if ($control instanceof TComponent) {
				$control->createdOnTemplate($parentControl);
			} else {
				$parentControl->addParsedObject($control);
			}
		}
	}

	/**
	 * Creates the object of a tag whose prefix a behavior added.
	 * The `dyInstantiateTag` behaviors receive `null`, the template item, its index,
	 * the template control and the parent object. The object a behavior returns is added to the parent
	 * as the object of a `com` tag is. An object with an `addParsedObject()` method
	 * receives the content of the tag.
	 * @param array $item the template item, with {@see TPL_PREFIX}, {@see TPL_TYPE} and {@see TPL_PROPS}.
	 * @param int $key the index of the item in the template.
	 * @param \Prado\Web\UI\TControl $tplControl the control that owns the template.
	 * @param object $parent the object that receives the result.
	 * @throws TConfigurationException if no behavior creates the object.
	 * @return object|string the object or text standing for the tag.
	 * @since 4.4.0
	 */
	protected function instantiateTag(array $item, int $key, $tplControl, $parent)
	{
		$object = $this->callBehaviorsFilter('dyInstantiateTag', null, $item, $key, $tplControl, $parent);
		if (!is_object($object) && !is_string($object)) {
			throw new TConfigurationException('template_tag_unhandled', $item[self::TPL_PREFIX], $item[self::TPL_TYPE]);
		}
		return $object;
	}

	/**
	 * Configures a property/event of a control.
	 * @param \Prado\Web\UI\TControl $control control to be configured
	 * @param string $attrKey property name
	 * @param mixed $propInfo property initial value
	 */
	protected function configureControl($control, $attrKey, $propInfo)
	{
		if (strncasecmp($attrKey, 'on', 2) === 0) {		// is an event
			$this->configureEvent($control, $attrKey, $propInfo, $control);
		} else {
			$this->configureProperty($control, $attrKey, $propInfo);
		}
	}

	/**
	 * Configures a property of a non-control component.
	 * @param \Prado\TComponent $component component to be configured
	 * @param string $attrKey property name
	 * @param mixed $propInfo property initial value
	 */
	protected function configureComponent($component, $attrKey, $propInfo)
	{
		$this->configureProperty($component, $attrKey, $propInfo);
	}

	/**
	 * Configures an event for a control.
	 * @param \Prado\Web\UI\TControl $control control to be configured
	 * @param string $attrKey event name
	 * @param string $propInfo event handler
	 * @param \Prado\Web\UI\TControl $contextControl context control
	 */
	protected function configureEvent($control, $attrKey, $propInfo, $contextControl)
	{
		if (strpos($propInfo[self::PROP_VALUE], '.') === false) {
			$control->attachEventHandler($attrKey, [$contextControl, 'TemplateControl.' . $propInfo[self::PROP_VALUE]]);
		} else {

			$control->attachEventHandler($attrKey, [$contextControl, $propInfo[self::PROP_VALUE]]);
		}
	}

	/**
	 * Configures a simple property for a component.
	 *
	 * The property name is used as written in the template. A dash carries through
	 * to the property path, so `Attributes.aria-label` reaches the attribute named
	 * `aria-label` and `Style.font-size` the CSS field named `font-size`.
	 *
	 * Note: setSubProperty does set the Property on the component if there is no `.`.
	 * @param \Prado\Web\UI\TControl $component component to be configured
	 * @param string $attrKey property name
	 * @param array $propInfo [type, property value, full name]
	 */
	protected function configureProperty($component, $attrKey, $propInfo)
	{
		$propName = $propInfo[self::PROP_NAME];
		switch ($propInfo[self::PROP_TYPE]) {
			case self::CONFIG_VALUE:
				$pos = strrpos($propName, '.');
				$prop = substr($propName, $pos !== false ? $pos + 1 : 0);
				$value = $propInfo[self::PROP_VALUE];
				if (strncasecmp($prop, 'js', 2) === 0 && $value && !($value instanceof TJavaScriptLiteral)) {
					$value = new TJavaScriptLiteral($value);
				}
				$component->setSubProperty($propName, $value);
				break;
			case self::CONFIG_DATABIND:		// databinding
				$component->bindProperty($propName, $propInfo[self::PROP_VALUE]);
				break;
			case self::CONFIG_EXPRESSION:		// expression
				if ($component instanceof TControl) {
					$component->autoBindProperty($propName, $propInfo[self::PROP_VALUE]);
				} else {
					$component->setSubProperty($propName, $this->_tplControl->evaluateExpression($propInfo[self::PROP_VALUE]));
				}
				break;
			case self::CONFIG_INIT_EXPRESSION:		// expression applied at Init, or now for non-controls
				if ($component instanceof TControl) {
					$component->initBindProperty($propName, $propInfo[self::PROP_VALUE]);
				} else {
					$component->setSubProperty($propName, $this->_tplControl->evaluateExpression($propInfo[self::PROP_VALUE]));
				}
				break;
			case self::CONFIG_TEMPLATE:
				$component->setSubProperty($propName, $propInfo[self::PROP_VALUE]);
				break;
			case self::CONFIG_ASSET:		// asset URL
				$url = ($this->_tplPage ?? $this->_tplControl)->publishFilePath($this->_contextPath . DIRECTORY_SEPARATOR . $propInfo[self::PROP_VALUE]);
				$component->setSubProperty($propName, $url);
				break;
			case self::CONFIG_PARAMETER:		// application parameter
				$component->setSubProperty($propName, $this->getApplication()->getParameters()->itemAt($propInfo[self::PROP_VALUE]));
				break;
			case self::CONFIG_LOCALIZATION:
				$component->setSubProperty($propName, Prado::localize($propInfo[self::PROP_VALUE]));
				break;
			default:
				$propType = $propInfo[self::PROP_TYPE];
				throw new TConfigurationException('template_tag_unexpected', $propName . " (tag-type: {$propType})", $propInfo[self::PROP_VALUE]);
		}
	}

	/**
	 * Parses a template string.
	 *
	 * This template parser recognizes five types of data:
	 * regular string, well-formed component tags, well-formed property tags, directives, and expressions.
	 *
	 * The parsing result is returned as an array. Each array element can be of three types:
	 * - a string, 0: container index; 1: string content;
	 * - a component tag, 0: container index; 1: component type; 2: attributes (name=>value pairs)
	 * If a directive is found in the template, it will be parsed and can be
	 * retrieved via {@see getDirective}, which returns an array consisting of
	 * name-value pairs in the directive.
	 *
	 * Note, attribute names are treated as case-insensitive and will be turned into lower cases.
	 * Component and directive types are case-sensitive.
	 * Container index is the index to the array element that stores the container object.
	 * If an object has no container, its container index is -1.
	 *
	 * @param string $input the template string
	 * @throws TConfigurationException if a parsing error is encountered
	 */
	protected function parse($input)
	{
		$input = $this->preprocess($input);
		$tpl = &$this->_tpl;
		$context = $this->_parseContext = $this->getBehaviors() ? new TTemplateParseContext($this, $input, $this->_startingLine) : null;
		$n = preg_match_all($this->getParseRegex(), $input, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
		$expectPropEnd = false;
		$textStart = 0;
		$tagStack = [];
		$container = -1;
		$matchEnd = 0;
		$c = 0;
		$this->_directive = null;
		try {
			for ($i = 0; $i < $n; ++$i) {
				$match = &$matches[$i];
				$str = $match[0][0];
				$matchStart = $match[0][1];
				$matchEnd = $matchStart + strlen($str) - 1;
				$context?->setPosition($matchStart, $container);
				if (($prefix = $this->matchTagPrefix($str, false)) !== null) {	// opening component tag
					if ($expectPropEnd) {
						continue;
					}
					if ($matchStart > $textStart) {
						$tpl[$c++] = $this->packTemplate($container, substr($input, $textStart, $matchStart - $textStart));
					}
					$textStart = $matchEnd + 1;
					$tag = $match[1][0];
					$context?->setTag($prefix, $tag);
					$attributes = $this->parseAttributes($match[2][0], $match[2][1]);
					if ($prefix === self::TAG_PREFIX_COMPONENT) {
						$class = $this->validateAttributes($tag, $attributes);
						$tpl[$c++] = $this->packTemplate($container, $class, $attributes);
					} else {
						$class = $this->validateTag($prefix, $tag, $attributes);
						$tpl[$c++] = $this->packTemplate($container, $class, $attributes) + [self::TPL_PREFIX => $prefix];
					}
					if ($str[strlen($str) - 2] !== '/') {  // open tag, stack the tag w/ case
						$tagStack[] = $prefix . ':' . $tag;
						$container = $c - 1;
					}
				} elseif (($prefix = $this->matchTagPrefix($str, true)) !== null) {	// closing component tag
					if ($expectPropEnd) {
						continue;
					}
					if ($matchStart > $textStart) {
						$tag = substr($input, $textStart, $matchStart - $textStart);
						$tpl[$c++] = $this->packTemplate($container, $tag);
					}
					$textStart = $matchEnd + 1;
					$tag = $prefix . ':' . $match[1][0];
					if (empty($tagStack)) {
						throw new TConfigurationException('template_closingtag_unexpected', "</$tag>");
					}
					$openTag = array_pop($tagStack);
					if ($openTag !== $tag) {
						// An open property tag skips the component tags inside it, so the open tag is a component tag.
						throw new TConfigurationException('template_closingtag_expected', "</$openTag>", "</$tag>");
					}
					$container = $tpl[$container][self::TPL_PARENT_INDEX];
				} elseif (strncasecmp($str, '<%@', 3) === 0) {	// directive
					if ($expectPropEnd) {
						continue;
					}
					if ($matchStart > $textStart) {
						$tpl[$c++] = $this->packTemplate($container, substr($input, $textStart, $matchStart - $textStart));
					}
					$textStart = $matchEnd + 1;
					if (isset($tpl[0]) || $this->_directive !== null) { // requires: no parsed template, no directives
						throw new TConfigurationException('template_directive_nonunique');
					}
					$this->_directive = $this->parseAttributes($match[4][0], $match[4][1], true);
					$context?->setDirective($this->_directive);
				} elseif (strncasecmp($str, '<%', 2) === 0) {	// expression
					if ($expectPropEnd) {
						continue;
					}
					if ($matchStart > $textStart) {
						$tpl[$c++] = $this->packTemplate($container, substr($input, $textStart, $matchStart - $textStart));
					}
					$textStart = $matchEnd + 1;
					$expressionInfo = $this->parseExpression($str[2], trim($match[5][0]));
					$tpl[$c++] = $this->packTemplate($container, $expressionInfo);
				} elseif (strncasecmp($str, '<prop:', 6) === 0) {	// opening property
					if (str_ends_with($str, '/>')) {  //subproperties
						if ($expectPropEnd) {
							continue;
						}
						if ($matchStart > $textStart) {
							$tpl[$c++] = $this->packTemplate($container, substr($input, $textStart, $matchStart - $textStart));
						}
						$textStart = $matchEnd + 1;
						$propName = ($match[6][0]);
						$propKey = strtolower($propName);
						$context?->setTag(self::TAG_PREFIX_PROPERTY, $propName);
						$attrs = $this->parseAttributes($match[7][0], $match[7][1]);
						$attributes = [];
						foreach ($attrs as $attrKey => $value) {
							$value[self::PROP_NAME] = $propName . '.' . $value[self::PROP_NAME];
							$attributes[$propKey . '.' . $attrKey] = $value;
						}
						$this->validateItemAttributes($tpl[$container], $attributes);
						foreach ($attributes as $attrKey => $propInfo) {
							if (isset($tpl[$container][self::TPL_PROPS][$attrKey])) {
								throw new TConfigurationException('template_property_duplicated', $attrKey);
							}
							$tpl[$container][self::TPL_PROPS][$attrKey] = $propInfo;
						}
					} else {  // regular opening property
						$propName = $match[3][0]; // Preserve case, match on other side
						$tagStack[] = '@' . $propName;
						if (!$expectPropEnd) {
							if ($matchStart > $textStart) {
								$tpl[$c++] = $this->packTemplate($container, substr($input, $textStart, $matchStart - $textStart));
							}
							$textStart = $matchEnd + 1;
							$expectPropEnd = true;
						}
					}
				} elseif (strncasecmp($str, '</prop:', 7) === 0) {	// closing property
					$propName = $match[3][0];
					$propKey = strtolower($propName);
					if (empty($tagStack)) {
						throw new TConfigurationException('template_closingtag_unexpected', "</prop:$propName>");
					}
					$openName = array_pop($tagStack);
					if ($openName !== '@' . $propName) {
						$tag = $openName[0] === '@' ? '</prop:' . substr($openName, 1) . '>' : "</$openName>";
						throw new TConfigurationException('template_closingtag_expected', $tag, "</prop:$propName>");
					}
					if (($last = count($tagStack)) < 1 || $tagStack[$last - 1][0] !== '@') {
						if ($matchStart > $textStart) {
							$value = substr($input, $textStart, $matchStart - $textStart);
							$context?->setAttributeName($propName);
							if (str_ends_with($propKey, 'template')) {
								$propInfo = $this->parseTemplateProperty($propName, $value, $textStart);
							} else {
								$propInfo = $this->parseAttribute($propName, $value);
							}
							if ($container >= 0) {
								$this->validateItemAttributes($tpl[$container], [$propName => $propInfo]);
								if (isset($tpl[$container][self::TPL_PROPS][$propKey])) {
									throw new TConfigurationException('template_property_duplicated', $propKey);
								}
								$tpl[$container][self::TPL_PROPS][$propKey] = $propInfo;
							} else {	// a property for the template control
								$this->_directive[$propName] = $propInfo[self::PROP_VALUE];
								$context?->setDirective($this->_directive);
							}
							$textStart = $matchEnd + 1;
						}
						$expectPropEnd = false;
					}
				} elseif (strncmp($str, '<!---', 5) === 0) {	// skip template comments
					if ($matchStart > $textStart) {
						$tpl[$c++] = $this->packTemplate($container, substr($input, $textStart, $matchStart - $textStart));
					}
					$textStart = $matchEnd + 1;
				} else {
					// REGEX_RULES matches only the tags handled above.
					throw new TConfigurationException('template_matching_unexpected', $match); // @codeCoverageIgnore
				}
			}
			if (!empty($tagStack)) {
				$openName = array_pop($tagStack);
				$tag = $openName[0] === '@' ? '</prop:' . substr($openName, 1) . '>' : "</$openName>";
				throw new TConfigurationException('template_closingtag_expected', $tag, "nothing");
			}
			$this->markComponentContainers();
			if ($textStart < strlen($input)) {
				$tpl[$c++] = $this->packTemplate($container, substr($input, $textStart));
			}
		} catch (\Exception $e) {
			if (($e instanceof TException) && ($e instanceof TTemplateException)) {
				throw $e;
			}
			if ($matchEnd === 0) {
				$line = $this->_startingLine + 1;
			} else {
				$line = $this->_startingLine + substr_count($input, "\n", 0, $matchEnd + 1) + 1;
			}
			$this->handleException($e, $line, $input);
		}

		if ($this->_directive === null) {
			$this->_directive = [];
		}

		return $this->optimizeTemplate();
	}

	/**
	 * Creates a template item array with named keys.
	 * $type can be:
	 *		- a string literal to output (no self::TPL_PROPS).
	 * 		- a class name to instance, (self::TPL_PROPS exists).
	 * 		- an array from {@see parseExpression}.
	 *		- a TTemplate
	 * @param int $parentIndex parent container index
	 * @param array|string|TTemplate $type template data or component type
	 * @param null|array $attributes parsed attributes for components
	 * @return array template item with TPL_PARENT_INDEX, TPL_TYPE, and optionally TPL_PROPS
	 * @since 4.3.3
	 */
	protected function packTemplate(int $parentIndex, string|array|TTemplate $type, ?array $attributes = null)
	{
		if ($attributes === null) {
			return [self::TPL_PARENT_INDEX => $parentIndex, self::TPL_TYPE => $type];
		} else {
			return [self::TPL_PARENT_INDEX => $parentIndex, self::TPL_TYPE => $type, self::TPL_PROPS => $attributes];
		}
	}

	/**
	 * Parses a template property value as a nested TTemplate.
	 * @param string $propName property name being parsed
	 * @param string $content template content between tags
	 * @param int $offset character offset in source for line calculation
	 * @return array packed property with CONFIG_TEMPLATE type
	 */
	protected function parseTemplateProperty(string $propName, string $content, int $offset)
	{
		$line = $this->_startingLine + substr_count($this->_content, "\n", 0, $offset); // -1, unlike other substr_count here
		$template = new static($content, $this->_contextPath, $this->_tplFile, $line, false);
		return $this->packProperty(self::CONFIG_TEMPLATE, $propName, $template);
	}

	/**
	 * Parses attributes from a tag string.
	 * @param string $str attribute string like `attr="value" another='value'`
	 * @param int $offset character offset for line tracking
	 * @param bool $directive if true, preserves case and returns direct values
	 * @return array attribute values indexed by lowercased names
	 */
	protected function parseAttributes(string $str, int $offset, bool $directive = false)
	{
		if ($str === '') {
			return [];
		}
		$pattern = '/([\w\.\-]+)\s*=\s*(' . self::PARSE_SINGLE_QUOTED_VALUE . '|' .
											self::PARSE_DOUBLE_QUOTED_VALUE . '|' .
											'<%' . self::PARSE_EXPRESSION_VALUE . '%>)/msS';
		$attributes = [];
		$n = preg_match_all($pattern, $str, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
		for ($i = 0; $i < $n; ++$i) {
			$match = &$matches[$i];
			$propName = $match[1][0];
			$attrKey = strtolower($propName);
			if (isset($attributes[$attrKey])) {
				throw new TConfigurationException('template_property_duplicated', $attrKey);
			}
			$value = $match[2][0];
			$this->_parseContext?->setAttributeName($propName);
			if (str_ends_with($attrKey, 'template')) {
				if ($value[0] === '\'' || $value[0] === '"') {
					$parseValue = $this->parseTemplateProperty($propName, substr($value, 1, strlen($value) - 2), $match[2][1] + 1);
				} else {
					$parseValue = $this->parseTemplateProperty($propName, $value, $match[2][1]);
				}
			} else {
				if ($value[0] === '\'' || $value[0] === '"') {
					$parseValue = $this->parseAttribute($propName, substr($value, 1, strlen($value) - 2));
				} else {
					$parseValue = $this->parseAttribute($propName, $value);
				}
			}
			$attributes[$attrKey] = $parseValue;
		}
		$this->_parseContext?->setAttributeName(null);
		if ($directive) { //directives have cased names and direct values
			$directiveAttr = $attributes;
			$attributes = [];
			foreach ($directiveAttr as $attrKey => &$propInfo) {
				$attributes[$propInfo[self::PROP_NAME]] = $propInfo[self::PROP_VALUE];
			}
		}
		return $attributes;
	}

	/**
	 * Parses a single attribute value to determine its type.
	 *
	 * | Attribute value | Result |
	 * |---|---|
	 * | plain text | `CONFIG_VALUE` holding the text |
	 * | exactly one `<%~ %>`, `<%$ %>`, `<%[ ]%>` or `<%/ %>` tag | the matching `CONFIG_*` type holding the tag body |
	 * | text mixed with one or more `<%= %>`, `<%! %>`, `<%# %>`, `<%~ %>`, `<%$ %>`, `<%[ ]%>` or `<%/ %>` tags | `CONFIG_EXPRESSION` concatenating the text and the tag results |
	 *
	 * A `<%# %>` tag anywhere in a mixed value makes the result `CONFIG_DATABIND`.
	 * Otherwise a `<%! %>` tag anywhere in a mixed value makes the result `CONFIG_INIT_EXPRESSION`.
	 * `<%% %>` statement tags are not recognized in attribute values.
	 * Mixing `~`, `$`, `[` and `/` tags with text and the `<%! %>` tag are supported since 4.4.0.
	 * @param string $propName property name from template
	 * @param string $value raw attribute value to parse
	 * @return array [PROP_TYPE, PROP_VALUE, PROP_NAME] packed property info
	 */
	protected function parseAttribute($propName, $value)
	{
		$propInfo = $this->parseAttributeValue($propName, $value);
		if ($this->_parseContext !== null) {
			$propInfo = $this->callBehaviorsFilter('dyParseAttribute', $propInfo, $propName, $value, $this->_parseContext);
		}
		return $propInfo;
	}

	/**
	 * Classifies one attribute value, before the `dyParseAttribute` behaviors see it.
	 * @param string $propName property name from template
	 * @param string $value raw attribute value to parse
	 * @return array [PROP_TYPE, PROP_VALUE, PROP_NAME] packed property info
	 * @since 4.4.0
	 */
	protected function parseAttributeValue($propName, $value)
	{
		if (preg_match('/\\s*(<%~' . self::PARSE_EXPRESSION_VALUE . '%>|' .
							'<%\\$' . self::PARSE_EXPRESSION_VALUE . '%>|' .
							'<%\\[' . self::PARSE_EXPRESSION_VALUE . '\\]%>|' .
							'<%\/' . self::PARSE_EXPRESSION_VALUE . '%>)\\s*/msS', $value, $matches) && $matches[0] === $value) {
			$strValue = $matches[1];
			$propType = $this->propertyExpressionCharToType($strValue, $propName);
			$endOffset = ($propType === self::CONFIG_LOCALIZATION) ? -1 : 0;
			$strValue = trim(substr($strValue, 3, strlen($strValue) - 5 + $endOffset));
			if ($propType === self::CONFIG_EXPRESSION) {
				$strValue = "rtrim(dirname(\$this->getApplication()->getRequest()->getApplicationUrl()), '\/').'/$strValue'";
			}
			return $this->packProperty($propType, $propName, $strValue);
		}
		$types = '#=!~$\\[\\/:' . preg_quote($this->_expressionTypes, '/');
		if (($n = preg_match_all('/<%[' . $types . ']' . self::PARSE_EXPRESSION_VALUE . '%>/msS', $value, $matches, PREG_OFFSET_CAPTURE)) > 0) {
			$isDataBind = false;
			$isInitExpression = false;
			$textStart = 0;
			$expr = '';
			for ($i = 0; $i < $n; ++$i) {
				$match = $matches[0][$i];
				$token = $match[0];
				$offset = $match[1];
				$length = strlen($token);
				if ($token[2] === '#') {
					$isDataBind = true;
				} elseif ($token[2] === '!') {
					$isInitExpression = true;
				}
				if ($offset > $textStart) {
					$expr .= ".'" . strtr(substr($value, $textStart, $offset - $textStart), ["'" => "\\'", "\\" => "\\\\"]) . "'";
				}
				$expr .= '.(' . $this->parseAttributeTag($token) . ')';
				$textStart = $offset + $length;
			}
			$length = strlen($value);
			if ($length > $textStart) {
				$expr .= ".'" . strtr(substr($value, $textStart, $length - $textStart), ["'" => "\\'", "\\" => "\\\\"]) . "'";
			}
			if ($isDataBind) {
				$propType = self::CONFIG_DATABIND;
			} elseif ($isInitExpression) {
				$propType = self::CONFIG_INIT_EXPRESSION;
			} else {
				$propType = self::CONFIG_EXPRESSION;
			}
			return $this->packProperty($propType, $propName, ltrim($expr, '.'));
		}
		return $this->packProperty(self::CONFIG_VALUE, $propName, $value);
	}

	/**
	 * Converts one template tag inside a mixed attribute value to a PHP expression.
	 * `<%= %>`, `<%! %>` and `<%# %>` tags contribute their body verbatim.
	 * `<%: %>`, `<%~ %>`, `<%$ %>`, `<%[ ]%>` and `<%/ %>` tags are converted by {@see parseExpression()}.
	 * The `dyParseExpression` behaviors see every tag.
	 * @param string $token complete tag including the `<%` and `%>` delimiters
	 * @return string PHP expression evaluating to the tag value
	 * @since 4.4.0
	 */
	protected function parseAttributeTag($token)
	{
		$tplType = $token[2];
		$body = substr($token, 3, strlen($token) - 5);
		if ($tplType === '=' || $tplType === '!' || $tplType === '#') {
			$type = $tplType === '#' ? TCompositeLiteral::TYPE_DATABINDING : TCompositeLiteral::TYPE_EXPRESSION;
			return $this->filterExpression([$type, $body], $tplType, trim($body))[1];
		}
		return $this->parseExpression($tplType, trim($body))[1];
	}

	/**
	 * Creates a property info array with named keys.
	 * @param int $type CONFIG_* constant for property type
	 * @param string $propName original property name from template
	 * @param mixed $value parsed property value
	 * @return array property info with PROP_TYPE, PROP_NAME, PROP_VALUE keys
	 * @since 4.3.3
	 */
	protected function packProperty($type, $propName, $value)
	{
		return [self::PROP_TYPE => $type, self::PROP_NAME => $propName, self::PROP_VALUE => $value];
	}

	/**
	 * Maps expression character to CONFIG type.
	 * @param string $strValue full expression string like <%~path%>
	 * @param string $propName property name for error messages
	 * @throws TConfigurationException if character is not recognized
	 * @return int CONFIG_* constant
	 * @since 4.3.3
	 */
	protected function propertyExpressionCharToType($strValue, $propName)
	{
		switch ($strValue[2]) {
			case '=': return self::CONFIG_EXPRESSION;
			case '!': return self::CONFIG_INIT_EXPRESSION;
			case '#': return self::CONFIG_DATABIND;
			case '~': return self::CONFIG_ASSET;
			case '[': return self::CONFIG_LOCALIZATION;
			case '$': return self::CONFIG_PARAMETER;
			case '/': return self::CONFIG_EXPRESSION;
			default:
				throw new TConfigurationException('template_tag_unexpected', $propName . " (tag-type: {$strValue[2]})", $strValue);
		}
	}

	/**
	 * Parses template expressions like <%= %>, <%: %>, <%% %>, <%# %> etc.
	 *
	 * | Tag | Result |
	 * |---|---|
	 * | `<%= %>` | the value of the expression |
	 * | `<%: %>` | the value of the expression through {@see \Prado\Web\THttpUtility::htmlEscape()} |
	 * | `<%% %>` | the output of the statements |
	 * | `<%# %>` | the value of the expression at data binding |
	 * | `<%$ %>` | the application parameter |
	 * | `<%~ %>` | the URL of the published file |
	 * | `<%/ %>` | the path under the application URL |
	 * | `<%[ ]%>` | the localized text |
	 *
	 * The `dyParseExpression` behaviors receive the result, the type character, the
	 * expression content and the {@see TTemplateParseContext}. They replace the result of
	 * a tag in this table, and supply the result of a type that `dyExpressionTypes` added.
	 * @param string $tplType expression type character (=, :, %, #, $, ~, /, [)
	 * @param string $literal expression content
	 * @throws TConfigurationException for invalid expression types
	 * @return array [TCompositeLiteral::TYPE_*, expression string]
	 * @since 4.3.3
	 */
	protected function parseExpression($tplType, $literal)
	{
		switch ($tplType) {
			case '=': $info = [TCompositeLiteral::TYPE_EXPRESSION, $literal];
				break;
			case ':': $info = [TCompositeLiteral::TYPE_EXPRESSION, "\\Prado\\Web\\THttpUtility::htmlEscape($literal)"];
				break;
			case '%': $info = [TCompositeLiteral::TYPE_STATEMENTS, $literal];
				break;
			case '#': $info = [TCompositeLiteral::TYPE_DATABINDING, $literal];
				break;
			case '$': $info = [TCompositeLiteral::TYPE_EXPRESSION, "\$this->getApplication()->getParameters()->itemAt('$literal')"];
				break;
			case '~': $info = [TCompositeLiteral::TYPE_EXPRESSION, "\$this->publishFilePath('$this->_contextPath/$literal')"];
				break;
			case '/': $info = [TCompositeLiteral::TYPE_EXPRESSION, "rtrim(dirname(\$this->getApplication()->getRequest()->getApplicationUrl()), '\/').'/$literal'"];
				break;
			case '[':
				$text = strtr(trim(substr($literal, 0, strlen($literal) - 1)), ["'" => "\'", "\\" => "\\\\"]);
				$info = [TCompositeLiteral::TYPE_EXPRESSION, "Prado::localize('$text')"];
				break;
			default:
				$info = null;
		}
		$info = $this->filterExpression($info, $tplType, $literal);
		if (!is_array($info)) {
			throw new TConfigurationException('template_tag_unexpected', " (expression-type: {$tplType})", $literal);
		}
		return $info;
	}

	/**
	 * Passes the result of one expression tag through the `dyParseExpression` behaviors.
	 * @param ?array $info [TCompositeLiteral::TYPE_*, expression string], `null` for a type {@see parseExpression()} does not know.
	 * @param string $tplType expression type character.
	 * @param string $literal expression content.
	 * @return ?array the result to use.
	 * @since 4.4.0
	 */
	protected function filterExpression(?array $info, string $tplType, string $literal): ?array
	{
		if ($this->_parseContext === null) {
			return $info;
		}
		return $this->callBehaviorsFilter('dyParseExpression', $info, $tplType, $literal, $this->_parseContext);
	}

	/**
	 * Builds the expression that matches the template tags.
	 * {@see REGEX_RULES} is the expression of a template without behaviors. The
	 * `dyTagPrefixes` behaviors add tag prefixes to `com`, and the `dyExpressionTypes`
	 * behaviors add type characters to {@see EXPRESSION_TYPES}.
	 * @throws TConfigurationException if a prefix or a type character is not usable.
	 * @return string the regular expression.
	 * @since 4.4.0
	 */
	protected function getParseRegex(): string
	{
		$this->_tagPrefixes = [];
		$this->_expressionTypes = '';
		if ($this->_parseContext === null) {
			return self::REGEX_RULES;
		}
		foreach ((array) $this->callBehaviorsFilter('dyTagPrefixes', [], $this->_parseContext) as $prefix) {
			if (!is_string($prefix) || !preg_match('/^[a-z][a-z0-9]*\z/', $prefix) || $prefix === self::TAG_PREFIX_COMPONENT || $prefix === self::TAG_PREFIX_PROPERTY) {
				throw new TConfigurationException('template_tagprefix_invalid', is_string($prefix) ? $prefix : gettype($prefix));
			}
			$this->_tagPrefixes[$prefix] = true;
		}
		$types = (string) $this->callBehaviorsFilter('dyExpressionTypes', '', $this->_parseContext);
		foreach (array_unique(str_split($types)) as $type) {
			if ($type === '') {
				continue;
			}
			if (!ctype_punct($type) || strpos('@<>', $type) !== false) {
				throw new TConfigurationException('template_expressiontype_invalid', $type);
			}
			if (strpos(self::EXPRESSION_TYPES, $type) === false) {
				$this->_expressionTypes .= $type;
			}
		}
		$regex = self::REGEX_RULES;
		if ($this->_tagPrefixes) {
			$regex = str_replace('<\/?com:', '<\/?(?:com|' . implode('|', array_keys($this->_tagPrefixes)) . '):', $regex);
		}
		if ($this->_expressionTypes !== '') {
			$regex = str_replace('<%[%#~\/\\$=\\[:]', '<%[%#~\/\\$=\\[:' . preg_quote($this->_expressionTypes, '/') . ']', $regex);
		}
		return $regex;
	}

	/**
	 * Names the prefix of a component tag.
	 * @param string $str the matched tag.
	 * @param bool $closing whether to match a closing tag.
	 * @return ?string `com` or a prefix added by a behavior, `null` for any other tag.
	 */
	private function matchTagPrefix(string $str, bool $closing): ?string
	{
		if (($str[1] === '/') !== $closing) {
			return null;
		}
		$start = $closing ? 2 : 1;
		if (substr_compare($str, self::TAG_PREFIX_COMPONENT . ':', $start, 4) === 0) {
			return self::TAG_PREFIX_COMPONENT;
		}
		if ($this->_tagPrefixes && ($pos = strpos($str, ':', $start)) !== false) {
			$prefix = substr($str, $start, $pos - $start);
			if (isset($this->_tagPrefixes[$prefix])) {
				return $prefix;
			}
		}
		return null;
	}

	/**
	 * Validates a tag whose prefix a behavior added.
	 * The `dyValidateTag` behaviors receive `null`, the prefix, the type as written,
	 * the parsed attributes and the {@see TTemplateParseContext}. The string a behavior
	 * returns is stored as the {@see TPL_TYPE} of the item.
	 * @param string $prefix the tag prefix.
	 * @param string $type the type as written in the tag.
	 * @param array $attributes the parsed attributes keyed by lowercase name.
	 * @throws TConfigurationException if no behavior accepts the tag.
	 * @return string the type to store for the tag.
	 * @since 4.4.0
	 */
	protected function validateTag(string $prefix, string $type, array $attributes): string
	{
		$result = $this->callBehaviorsFilter('dyValidateTag', null, $prefix, $type, $attributes, $this->_parseContext);
		if (!is_string($result)) {
			throw new TConfigurationException('template_tag_unhandled', $prefix, $type);
		}
		return $result;
	}

	/**
	 * Validates attributes added to a template item after its tag.
	 * A `com` item goes to {@see validateAttributes()}, an item with a {@see TPL_PREFIX}
	 * to {@see validateTag()}.
	 * @param array $item the template item that receives the attributes.
	 * @param array $attributes the parsed attributes to validate.
	 * @since 4.4.0
	 */
	protected function validateItemAttributes(array $item, array $attributes): void
	{
		if (isset($item[self::TPL_PREFIX])) {
			$this->validateTag($item[self::TPL_PREFIX], $item[self::TPL_TYPE], $attributes);
		} else {
			$this->validateAttributes($item[self::TPL_TYPE], $attributes);
		}
	}

	/**
	 * Marks each item with a {@see TPL_PREFIX} that encloses a `com` tag.
	 * The mark is {@see TPL_HAS_COMPONENTS}, which tells a behavior whether the object of
	 * its tag is the parent of controls.
	 * @since 4.4.0
	 */
	protected function markComponentContainers(): void
	{
		if (!$this->_tagPrefixes) {
			return;
		}
		$tpl = &$this->_tpl;
		foreach ($tpl as $item) {
			if (!isset($item[self::TPL_PROPS]) || isset($item[self::TPL_PREFIX])) {
				continue;
			}
			for ($index = $item[self::TPL_PARENT_INDEX]; $index !== -1 && !isset($tpl[$index][self::TPL_HAS_COMPONENTS]); $index = $tpl[$index][self::TPL_PARENT_INDEX]) {
				if (isset($tpl[$index][self::TPL_PREFIX])) {
					$tpl[$index][self::TPL_HAS_COMPONENTS] = true;
				}
			}
		}
	}

	/**
	 * Validates component attributes against class definitions using reflection.
	 * @param string $type fully qualified component type name
	 * @param array $attributes attribute key-value pairs to validate
	 * @throws TConfigurationException if validation fails
	 * @return string class name from reflection
	 */
	protected function validateAttributes($type, $attributes)
	{
		$className = Prado::usingClass($type);
		if (!is_string($className)) {
			throw new TConfigurationException('template_component_required', $type);
		}
		$class = TComponentReflection::getReflectionClassByType($className);
		if (!$this->_attributevalidation) {
			return $class->getName();	//	Skins don't validate.
		}
		if (is_a($className, TControl::class, true)) {
			foreach ($attributes as $attrKey => $propInfo) {
				if (($pos = strpos($attrKey, '.')) !== false) {	// a subproperty, first segment is readable
					$subname = substr($attrKey, 0, $pos);
					if (!$class->hasMethod('get' . $subname)) {
						throw new TConfigurationException('template_property_unknown', $type, $subname);
					}
				} elseif (strncasecmp($attrKey, 'on', 2) === 0) {	// an event
					if (!$class->hasMethod($attrKey)) {
						throw new TConfigurationException('template_event_unknown', $type, $attrKey);
					} elseif ($propInfo[self::PROP_TYPE] !== self::CONFIG_VALUE || !is_string($propInfo[self::PROP_VALUE])) {
						throw new TConfigurationException('template_eventhandler_invalid', $type, $attrKey);
					}
				} else {	// a simple property
					if (!($class->hasMethod('set' . $attrKey) || $class->hasMethod('setjs' . $attrKey) || $this->isClassBehaviorMethod($class, 'set' . $attrKey))) {
						if ($class->hasMethod('get' . $attrKey) || $class->hasMethod('getjs' . $attrKey)) {
							throw new TConfigurationException('template_property_readonly', $type, $attrKey);
						} else {
							throw new TConfigurationException('template_property_unknown', $type, $attrKey);
						}
					} elseif (!in_array($propInfo[self::PROP_TYPE], [self::CONFIG_EXPRESSION, self::CONFIG_INIT_EXPRESSION, self::CONFIG_PARAMETER, self::CONFIG_VALUE], true)) {
						if (strcasecmp($attrKey, 'id') === 0) {
							throw new TConfigurationException('template_controlid_invalid', $type);
						} elseif (strcasecmp($attrKey, 'skinid') === 0) {
							throw new TConfigurationException('template_controlskinid_invalid', $type);
						}
					}
				}
			}
		} elseif (is_a($className, TComponent::class, true)) {
			foreach ($attributes as $attrKey => $propInfo) {
				if ($propInfo[self::PROP_TYPE] === self::CONFIG_DATABIND) {
					throw new TConfigurationException('template_databind_forbidden', $type, $attrKey);
				}
				if (($pos = strpos($attrKey, '.')) !== false) {	// a subproperty, first segment is readable
					$subname = substr($attrKey, 0, $pos);
					if (!$class->hasMethod('get' . $subname)) {
						throw new TConfigurationException('template_property_unknown', $type, $subname);
					}
				} elseif (strncasecmp($attrKey, 'on', 2) === 0) {
					throw new TConfigurationException('template_event_forbidden', $type, $attrKey);
				} else {	// id is still allowed for TComponent, even if id property doesn't exist
					if (strcasecmp($attrKey, 'id') !== 0 && !($class->hasMethod('set' . $attrKey) || $this->isClassBehaviorMethod($class, 'set' . $attrKey))) {
						if ($class->hasMethod('get' . $attrKey)) {
							throw new TConfigurationException('template_property_readonly', $type, $attrKey);
						} else {
							throw new TConfigurationException('template_property_unknown', $type, $attrKey);
						}
					}
				}
			}
		} else {
			throw new TConfigurationException('template_component_required', $type);
		}
		return $class->getName();
	}

	/**
	 * @return array<string> list of included external template file paths
	 */
	public function getIncludedFiles()
	{
		return $this->_includedFiles;
	}

	/**
	 * Merges consecutive string and literal items to reduce template size.
	 * Consecutive strings, expressions, statements, and bindings with the same
	 * parent are combined into TCompositeLiteral objects for efficiency.
	 * @return array optimized template array
	 * @since 4.3.3
	 */
	protected function optimizeTemplate()
	{
		$tpl = &$this->_tpl;
		$mergedTemplates = [];
		$parent = null;
		$tplKey = null;
		$merged = [];
		foreach ($tpl as $tplKey => $tplInfo) {
			if (isset($tplInfo[self::TPL_PROPS]) || $tplInfo[self::TPL_PARENT_INDEX] !== $parent) {
				if ($parent !== null) {
					if (count($merged[self::TPL_TYPE]) === 1 && is_string($merged[self::TPL_TYPE][0])) {
						$mergedTemplates[$tplKey - 1] = [self::TPL_PARENT_INDEX => $merged[self::TPL_PARENT_INDEX], self::TPL_TYPE => $merged[self::TPL_TYPE][0]];
					} else {
						$mergedTemplates[$tplKey - 1] = [self::TPL_PARENT_INDEX => $merged[self::TPL_PARENT_INDEX], self::TPL_TYPE => new TCompositeLiteral($merged[self::TPL_TYPE])];
					}
				}
				if (isset($tplInfo[self::TPL_PROPS])) {
					$parent = null;
					$mergedTemplates[$tplKey] = $tplInfo;
				} else {
					$parent = $tplInfo[self::TPL_PARENT_INDEX];
					$merged = [self::TPL_PARENT_INDEX => $parent, self::TPL_TYPE => [$tplInfo[self::TPL_TYPE]]];
				}
			} else {
				$merged[self::TPL_TYPE][] = $tplInfo[self::TPL_TYPE];
			}
		}
		if ($parent !== null && $tplKey !== null) {
			if (count($merged[self::TPL_TYPE]) === 1 && is_string($merged[self::TPL_TYPE][0])) {
				$mergedTemplates[$tplKey] = [self::TPL_PARENT_INDEX => $merged[self::TPL_PARENT_INDEX], self::TPL_TYPE => $merged[self::TPL_TYPE][0]];
			} else {
				$mergedTemplates[$tplKey] = [self::TPL_PARENT_INDEX => $merged[self::TPL_PARENT_INDEX], self::TPL_TYPE => new TCompositeLiteral($merged[self::TPL_TYPE])];
			}
		}
		$tpl = $mergedTemplates;
		return $mergedTemplates;
	}

	/**
	 * Handles template parsing exception.
	 * This method rethrows the exception caught during template parsing.
	 * It adjusts the error location by giving out correct error line number and source file.
	 * @param \Exception $e template exception
	 * @param int $line line number
	 * @param null|string $input template string if no source file is used
	 */
	protected function handleException($e, $line, $input = null)
	{
		$srcFile = $this->_tplFile;

		if (($n = count($this->_includedFiles)) > 0) { // need to adjust error row number and file name
			for ($i = $n - 1; $i >= 0; --$i) {
				if ($this->_includeAtLine[$i] <= $line) {
					if ($line < $this->_includeAtLine[$i] + $this->_includeLines[$i]) {
						$line = $line - $this->_includeAtLine[$i] + 1;
						$srcFile = $this->_includedFiles[$i];
						break;
					} else {
						$line = $line - $this->_includeLines[$i] + 1;
					}
				}
			}
		}
		$exception = new TTemplateException('template_format_invalid', $e->getMessage());
		$exception->setLineNumber($line);
		if (!empty($srcFile)) {
			$exception->setTemplateFile($srcFile);
		} else {
			$exception->setTemplateSource($input);
		}
		throw $exception;
	}

	/**
	 * Preprocesses the template string by including external templates
	 * @param string $input template string
	 * @return string expanded template string
	 */
	protected function preprocess($input)
	{
		if ($n = preg_match_all('/<%include(.*?)%>/', $input, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
			$includedFiles = [];
			for ($i = 0; $i < $n; ++$i) {
				$filePath = Prado::getPathOfNamespace(trim($matches[$i][1][0]), TTemplateManager::TEMPLATE_FILE_EXT);
				if ($filePath !== null && is_file($filePath)) {
					$includedFiles[] = $filePath;
				} else {
					$errorLine = substr_count($input, "\n", 0, $matches[$i][0][1] + 1) + 1;
					$this->handleException(new TConfigurationException('template_include_invalid', trim($matches[$i][1][0])), $errorLine, $input);
				}
			}
			// The included files are recorded after all are found, since an error line is in the unexpanded input.
			$this->_includedFiles = $includedFiles;
			$base = 0;
			for ($i = 0; $i < $n; ++$i) {
				$ext = file_get_contents($this->_includedFiles[$i]);
				$length = strlen($matches[$i][0][0]);
				$offset = $base + $matches[$i][0][1];
				$this->_includeAtLine[$i] = substr_count($input, "\n", 0, $offset) + 1;
				$this->_includeLines[$i] = substr_count($ext, "\n") + 1;
				$input = substr_replace($input, $ext, $offset, $length);
				$base += strlen($ext) - $length;
			}
		}

		return $input;
	}

	/**
	 * Checks whether a class behavior attached to the class, a parent class, or an interface has the method.
	 * @param \ReflectionClass $class the class of the component
	 * @param string $method the method name
	 * @return bool whether a class behavior of the class has the method
	 */
	protected function isClassBehaviorMethod(\ReflectionClass $class, $method)
	{
		$component = TComponentReflection::getReflectionClassByType(TComponent::class);
		$behaviors = $component->getStaticProperties();
		foreach ($behaviors['_um'] as $name => $list) {
			if (!is_a($class->getName(), $name, true)) {
				continue;
			}
			foreach ($list as $param) {
				$behavior = $param->getBehavior();
				if (is_array($behavior)) {
					if (method_exists($behavior['class'], $method)) {
						return true;
					}
				} elseif (method_exists($behavior, $method)) {
					return true;
				}
			}
		}
		return false;
	}
}
