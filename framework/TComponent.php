<?php

/**
 * TComponent, TPropertyValue classes
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 *
 * Global Events, intra-object events, Class behaviors, expanded behaviors
 * @author Brad Anderson <belisoful@icloud.com>
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado;

use Prado\Collections\TPriorityMap;
use Prado\Collections\TWeakCallableCollection;
use Prado\Exceptions\TApplicationException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Exceptions\TUnknownMethodException;
use Prado\Util\IBaseBehavior;
use Prado\Util\IBehavior;
use Prado\Util\TCallChain;
use Prado\Util\IClassBehavior;
use Prado\Util\IDynamicMethods;
use Prado\Util\IOwnerVisibleMethods;
use Prado\Util\TClassBehaviorEventParameter;
use Prado\Web\Javascripts\TJavaScriptLiteral;
use Prado\Web\Javascripts\TJavaScriptString;

/**
 * TComponent class
 *
 * TComponent is the base class for all PRADO components.
 * TComponent implements the protocol of defining, using properties, behaviors,
 * events, dynamic events, and global events.
 *
 * Properties
 *
 * A property is defined by a getter method, and/or a setter method.
 * Properties can be accessed in the way like accessing normal object members.
 * Reading or writing a property will cause the invocation of the corresponding
 * getter or setter method, e.g.,
 * ```php
 * $a=$this->Text;     // equivalent to $a=$this->getText();
 * $this->Text='abc';  // equivalent to $this->setText('abc');
 * ```
 * The signatures of getter and setter methods are as follows,
 * ```php
 * // getter, defines a readable property 'Text'
 * function getText() { ... }
 * // setter, defines a writable property 'Text', with $value being the value to be set to the property
 * function setText($value) { ... }
 * ```
 * Property names are case-insensitive. It is recommended that they are written
 * in the format of concatenated words, with the first letter of each word
 * capitalized (e.g. DisplayMode, ItemStyle).
 *
 *
 * Javascript Get and Set Properties
 *
 * Since Prado 3.2 a new class of javascript-friendly properties have been introduced
 * to better deal with potential security problems like cross-site scripting issues.
 * All the data that gets sent clientside inside a javascript block is now encoded by default.
 * Sometimes there's the need to bypass this encoding and be able to send raw javascript code.
 * This new class of javascript-friendly properties are identified by their name
 * starting with 'js' (case insensitive):
 * ```php
 * // getter, defines a readable property 'Text'
 * function getJsText() { ... }
 * // setter, defines a writable property 'Text', with $value being the value to be set to the property
 * function setJsText(TJavaScriptLiteral $value) { ... }
 * ```
 * Js-friendly properties can be accessed using both their Js-less name and their Js-enabled name:
 * ```php
 * // set some simple text as property value
 * $component->Text = 'text';
 * // set some javascript code as property value
 * $component->JsText = 'raw javascript';
 * ```
 * In the first case, the property value will automatically gets encoded when sent
 * clientside inside a javascript block.
 * In the second case, the property will be 'marked' as being a safe javascript
 * statement and will not be encoded when rendered inside a javascript block.
 * This special handling makes use of the {@see \Prado\Web\Javascripts\TJavaScriptLiteral} class.
 *
 *
 * Object Events
 *
 * An event is defined by the presence of a method whose name starts with 'on'.
 * The event name is the method name and is thus case-insensitive.
 * An event can be attached with one or several methods (called event handlers).
 * An event can be raised by calling {@see raiseEvent} method, upon which
 * the attached event handlers will be invoked automatically in the order they
 * are attached to the event. Event handlers must have the following signature,
 * ```php
 * function eventHandlerFuncName($sender, $param) { ... }
 * ```
 * where $sender refers to the object who is responsible for the raising of the event,
 * and $param refers to a structure that may contain event-specific information.
 * To raise an event (assuming named as 'Click') of a component, use
 * ```php
 * $component->raiseEvent('OnClick');
 * $component->raiseEvent('OnClick', $this, $param);
 * ```
 * To attach an event handler to an event, use one of the following ways,
 * ```php
 * $component->OnClick = $callback;
 * $component->OnClick->add($callback);
 * $component->attachEventHandler('OnClick', $callback);
 * ```
 * The first two ways make use of the fact that $component->OnClick refers to
 * the event handler list {@see \Prado\Collections\TWeakCallableCollection} for the 'OnClick' event.
 * The variable $callback contains the definition of the event handler that can
 * be either:
 *
 * a string referring to a global function name
 * ```php
 * $component->OnClick = 'buttonClicked';
 * // will cause the following function to be called
 * buttonClicked($sender, $param);
 * ```
 *
 * All types of PHP Callables are supported, such as:
 *  - Simple Callback function string, eg. 'my_callback_function'
 *  - Static class method call, eg. ['MyClass', 'myCallbackMethod'] and 'MyClass::myCallbackMethod'
 *  - Object method call, eg. [$object, 'myCallbackMethod']
 *  - Objects implementing __invoke
 *  - Closure / anonymous functions
 *
 * PRADO can accept method names in PRADO namespace as well.
 * ```php
 * $component->OnClick = [$object, 'buttonClicked'];
 * // will cause the following function to be called
 * $object->buttonClicked($sender, param);
 *
 * // the method can also be expressed using the PRADO namespace format
 * $component->OnClick = [$object, 'MainContent.SubmitButton.buttonClicked'];
 * // will cause the following function to be called
 * $object->MainContent->SubmitButton->buttonClicked($sender, $param);
 *
 * // Closure as an event handler
 * $component->OnClick = function ($sender, $param) { ... };
 * ```
 *
 *
 * Global and Dynamic Events
 *
 * With the addition of behaviors, a more expansive event model is needed.  There
 * are two new event types (global and dynamic events) as well as a more comprehensive
 * behavior model that includes class wide behaviors.
 *
 * A global event is defined by all events whose name starts with 'fx'.
 * The event name is potentially a method name and is thus case-insensitive. All 'fx' events
 * are valid as the whole 'fx' event/method space is global in nature. Any object may patch into
 * any global event by defining that event as a method. Global events have priorities
 * just like 'on' events; so as to be able to order the event execution. Due to the
 * nature of all events which start with 'fx' being valid, in effect, every object
 * has every 'fx' global event. It is simply an issue of tapping into the desired
 * global event.
 *
 * A global event that starts with 'fx' can be called even if the object does not
 * implement the method of the global event.  A call to a non-existing 'fx' method
 * will, at minimal, function and return null.  If a method argument list has a first
 * parameter, it will be returned instead of null.  This allows filtering and chaining.
 * 'fx' methods do not automatically install and uninstall. To install and uninstall an
 * object's global event listeners, call the object's {@see listen} and
 * {@see unlisten} methods, respectively.  An object may auto-install its global event
 * during {@see __construct} by overriding {@see getAutoGlobalListen} and returning true.
 *
 * As of PHP version 5.3, nulled objects without code references will still continue to persist
 * in the global event queue because {@see __destruct} is not automatically called.  In the common
 * __destruct method, if an object is listening to global events, then {@see unlisten} is called.
 * {@see unlisten} is required to be manually called before an object is
 * left without references if it is currently listening to any global events. This includes
 * class wide behaviors.  This is corrected in PHP 7.4.0 with WeakReferences and {@see
 * TWeakCallableCollection}
 *
 * An object that contains a method that starts with 'fx' will have those functions
 * automatically receive those events of the same name after {@see listen} is called on the object.
 *
 * An object may listen to a global event without defining an 'fx' method of the same name by
 * adding an object method to the global event list.  For example
 * ```php
 * $component->fxGlobalCheck=$callback;
 * $component->fxGlobalCheck->add($callback);
 * $component->attachEventHandler('fxGlobalCheck', [$object, 'someMethod']);
 * ```
 *
 *
 * Events between Objects and their behaviors, Dynamic Events
 *
 * An intra-object/behavior event is defined by methods that start with 'dy'.  Just as with
 * 'fx' global events, every object has every dynamic event.  Any call to a method that
 * starts with 'dy' will be handled, regardless of whether it is implemented.  These
 * events are for communicating with attached behaviors.
 *
 * Dynamic events can be used in a variety of ways.  They can be used to tell behaviors
 * when a non-behavior method is called.  Dynamic events could be used as data filters.
 * They could also be used to specify when a piece of code is to be run, eg. should the
 * loop process be performed on a particular piece of data.  In this way, some control
 * is handed to the behaviors over the process and/or data.
 *
 * If there are no handlers for an 'fx' or 'dy' event, it will return the first
 * parameter of the argument list.  If there are no arguments, these events
 * will return null.  If there are handlers an 'fx' method will be called directly
 * within the object.  Global 'fx' events are triggered by calling {@see raiseEvent}.
 * For dynamic events where there are behaviors that respond to the dynamic events, a
 * {@see \Prado\Util\TCallChain} is developed.  A call chain allows the behavior dynamic event
 * implementations to call further implementing behaviors within a chain.
 *
 * If an object implements {@see \Prado\Util\IDynamicMethods}, all global and object dynamic
 * events will be sent to {@see __dycall}.  In the case of global events, all
 * global events will trigger this method.  In the case of behaviors, all undefined
 * dynamic events  which are called will be passed through to this method.
 *
 *
 * Behaviors
 *
 * PRADO TComponent Behaviors is a method to extend a single component or a class
 * of components with new properties, methods, features, and fine control over the
 * owner object.  Behaviors can be attached to single objects or whole classes
 * (or interfaces, parents, and first level traits).
 *
 * There are two types of behaviors.  There are individual {@see \Prado\Util\IBehavior} and
 * there are class wide {IClassBehavior}.  IBehavior has one owner and IClassBehavior
 * can attach to multiple owners at the same time.  IClassBehavior is designed to be
 * stateless, like for specific filtering or addition of data.
 *
 * When a new class implements {@see \Prado\Util\IClassBehavior} or {@see \Prado\Util\IBehavior}, or extends
 * the PRADO implementations {@see \Prado\Util\TClassBehavior} and {@see \Prado\Util\TBehavior}, it may be
 * attached to a TComponent by calling the object's {@see attachBehavior}. The
 * behaviors associated name can then be used to {@see enableBehavior} or {@see
 * disableBehavior} the specific behavior.
 *
 * All behaviors may be turned on and off via {@see enableBehaviors} and
 * {@see disableBehaviors}, respectively.  To check if behaviors are on or off
 * a call to {@see getBehaviorsEnabled} will provide the variable.  By default,
 * a behavior's event handlers will be removed from events when disabled.
 *
 * Attaching and detaching whole sets of behaviors is done using
 * {@see attachBehaviors} and {@see detachBehaviors}.  {@see clearBehaviors}
 * removes all of an object's behaviors.
 *
 * {@see asa} returns a behavior of a specific name.  {@see isa} is the
 * behavior inclusive function that acts as the PHP operator {@see instanceof}.
 * A behavior could provide the functionality of a specific class thus causing
 * the host object to act similarly to a completely different class.  A behavior
 * would then implement {@see \Prado\Util\IInstanceCheck} to provide the identity of the
 * different class.
 *
 * IClassBehavior are similar to IBehavior except that the class behavior
 * attaches to multiple owners, like all the instances of a class.  A class behavior
 * will have the object upon which is being called be prepended to the parameter
 * list.  This way the object is known across the class behavior implementation.
 *
 * Class behaviors are attached using {@see attachClassBehavior} and detached
 * using {@see detachClassBehavior}.  Class behaviors are important in that
 * they will be applied to all new instances of a particular class and all listening
 * components as well.  Classes, Class Parents, Interfaces, and first level Traits
 * can be attached by class.
 * Class behaviors are default behaviors to new instances of a class in and are
 * received in {@see __construct}.  Detaching a class behavior will remove the
 * behavior from the default set of behaviors created for an object when the object
 * is instanced.
 *
 * Class behaviors are also added to all existing instances via the global 'fx'
 * event mechanism.  When a new class behavior is added, the event
 * {@see fxAttachClassBehavior} is raised and all existing instances that are
 * listening to this global event (primarily after {@see listen} is called)
 * will have this new behavior attached.  A similar process is used when
 * detaching class behaviors.  Any objects listening to the global 'fx' event
 * {@see fxDetachClassBehavior} will have a class behavior removed.
 *
 * Anonymous Behaviors are supported where the behavior does not have a name or
 * the behavior has a numeric for a name.  These cannot be accessed by name because
 * their names may be different in each request, for different owners, and possibly,
 * though extremely rarely, even the same object between serialization-sleep and
 * unserialization-wakeup.
 *
 * When serializing a component with behaviors, behaviors are saved and restored.
 * Named IClassBehavior class behaviors are updated with the current instance
 * of the named class behavior rather than replicate it from the wake up. {@see
 * __wakeup} will add any new named class behaviors to the unserializing component.
 *
 * IClassBehaviors can only use one given name for all behaviors except when applied
 * anonymously (with no name or a numeric name).
 *
 *
 * Dynamic Intra-Object Behavior Events
 *
 * Dynamic events start with 'dy'.  This mechanism is used to allow objects
 * to communicate with their behaviors directly.  The entire 'dy' event space
 * is valid.  All attached, enabled behaviors that implement a dynamic event
 * are called when the host object calls the dynamic event.  If there is no
 * implementation or behaviors, this returns null when no parameters are
 * supplied and will return the first parameter when there is at least one
 * parameter in the dynamic event.
 * ```php
 *	 null == $this->dyBehaviorEvent();
 *	 5 == $this->dyBehaviorEvent(5); //when no behaviors implement this dynamic event
 * ```
 *
 * Dynamic events can be chained together within behaviors to allow for data
 * filtering. Dynamic events are implemented within behaviors by defining the
 * event as a method.
 * ```php
 * class TObjectBehavior extends TBehavior {
 *     public function dyBehaviorEvent($param1, $callchain) {
 *			//Do something, eg:  $param1 += $this->getOwner()->getNumber();
 *			return $callchain->dyBehaviorEvent($param1);
 *     }
 * }
 * ```
 * This implementation of a behavior and dynamic event will flow through to the
 * next behavior implementing the dynamic event.  The first parameter is always
 * return when it is supplied.  Otherwise a dynamic event returns null.
 *
 * In the case of a class behavior, the object is also prepended to the dynamic
 * event.
 * ```php
 * class TObjectClassBehavior extends TClassBehavior {
 *     public function dyBehaviorEvent($hostobject, $param1, $callchain) {
 *			//Do something, eg:  $param1 += $hostobject->getNumber();
 *			return $callchain->dyBehaviorEvent($param1);
 *     }
 * }
 * ```
 * When calling a dynamic event, only the parameters are passed.  The host object
 * and the call chain are built into the framework.
 *
 *
 * Global Event and Dynamic Event Catching
 *
 * Given that all global 'fx' events and dynamic 'dy' events are valid and
 * operational, there is a mechanism for catching events called that are not
 * implemented (similar to the built-in PHP method {@see __call}).  When
 * a dynamic or global event is called but a behavior does not implement it,
 * yet desires to know when an undefined dynamic event is run, the behavior
 * implements the interface {@see \Prado\Util\IDynamicMethods} and method {@see __dycall}.
 *
 * In the case of dynamic events, {@see __dycall} is supplied with the method
 * name and its parameters.  When a global event is raised, via {@see raiseEvent},
 * the method is the event name and the parameters are supplied.
 *
 * When implemented, this catch-all mechanism is called for event global event event
 * when implemented outside of a behavior.  Within a behavior, it will also be called
 * when the object to which the behavior is attached calls any unimplemented dynamic
 * event.  This is the fall-back mechanism for informing a class and/or behavior
 * of when an global and/or undefined dynamic event is executed.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 3.0
 * @method void dyClone()
 * @method void dyWakeUp()
 * @method void dyListen(array $globalEvents)
 * @method void dyUnlisten(array $globalEvents)
 * @method string dyPreRaiseEvent(string $name, mixed $sender, \Prado\TEventParameter $param, null|numeric $responsetype, null|callable $postfunction)
 * @method dyIntraRaiseEventTestHandler(callable $handler, mixed $sender, \Prado\TEventParameter $param, string $name)
 * @method bool dyIntraRaiseEventPostHandler(string $name, mixed $sender, \Prado\TEventParameter $param, callable $handler, $response)
 * @method array dyPostRaiseEvent(array $responses, string $name, mixed $sender, \Prado\TEventParameter $param, null|numeric $responsetype, null|callable $postfunction)
 * @method string dyEvaluateExpressionFilter(string $statements)
 * @method string dyEvaluateStatementsFilter(string $statements)
 * @method dyCreatedOnTemplate(\Prado\TComponent $parent)
 * @method void dyAddParsedObject(\Prado\TComponent|string $object)
 * @method void dyAttachBehavior(string $name, IBaseBehavior $behavior)
 * @method void dyDetachBehavior(string $name, IBaseBehavior $behavior)
 * @method void dyEnableBehavior(string $name, IBaseBehavior $behavior)
 * @method void dyDisableBehavior(string $name, IBaseBehavior $behavior)
 * @method void dyEnableBehaviors()
 * @method void dyDisableBehaviors()
 */
class TComponent
{
	/**
	 * @var array event handler lists
	 */
	protected $_e = [];

	/**
	 * @var bool if listening is enabled.  Automatically turned on or off in
	 * constructor according to {@see getAutoGlobalListen}.  Default false, off
	 */
	protected $_listeningenabled = false;

	/**
	 * @var array static registered global event handler lists
	 */
	private static $_ue = [];

	/**
	 * @var bool if object behaviors are on or off.  default true, on
	 */
	protected $_behaviorsenabled = true;

	/**
	 * @var ?TPriorityMap list of object behaviors
	 */
	protected $_m;

	/**
	 * `_bm` is the Behavior Methods cache for the `dy` event chain.
	 * Populated by {@see getBehaviorsWithMethod}; cleared by {@see flushBehaviorMethodCache}.
	 * @var array<string, IBaseBehavior[]> behaviors responding to a method, keyed by
	 *   lowercased method name and in priority order.
	 * @since 4.4.0
	 */
	private array $_bm = [];

	/**
	 * `_cm` is the Callable Methods cache for owner method calls.
	 * Populated by {@see getOwnerCallableBehaviors}; cleared by {@see flushBehaviorMethodCache}.
	 * Depends on {@see $_bv} for the owner-visibility filter.
	 * @var array<string, IBaseBehavior[]> behaviors exposing a method to the owner, keyed by
	 *   lowercased method name and in priority order.
	 * @since 4.4.0
	 */
	private array $_cm = [];

	/**
	 * `_bv` is the Behavior (owner-)Visible methods cache.
	 * Populated by {@see getBehaviorOwnerVisibleMethods}; cleared by {@see flushBehaviorMethodCache}.
	 * @var array<int, null|array<string, bool>> owner-visible method sets, keyed by behavior
	 *   {@see spl_object_id}; `null` for no restriction, else lowercased visible method names as keys.
	 * @since 4.4.0
	 */
	private array $_bv = [];

	/**
	 * @var array static global class behaviors, these behaviors are added upon instantiation of a class
	 */
	private static $_um = [];


	/**
	 * @const string the name of the global {@see raiseEvent} listener
	 */
	public const GLOBAL_RAISE_EVENT_LISTENER = 'fxGlobalListener';


	/**
	 * The common __construct.
	 * If desired by the new object, this will auto install and listen to global event functions
	 * as defined by the object via 'fx' methods. This also attaches any predefined behaviors.
	 * This function installs all class behaviors in a class hierarchy from the deepest subclass
	 * through each parent to the top most class, TComponent.
	 */
	public function __construct()
	{
		if ($this->getAutoGlobalListen()) {
			$this->listen();
		}

		$classes = $this->getClassHierarchy(true);
		array_pop($classes);
		foreach ($classes as $class) {
			if (isset(self::$_um[$class])) {
				$this->attachBehaviors(self::$_um[$class], true);
			}
		}
	}

	/**
	 * The common __clone magic method from PHP's "clone".
	 * This reattaches the behaviors to the cloned object.
	 * IBehavior objects are cloned, IClassBehaviors are not.
	 * Clone object events are scrubbed of the old object behaviors' events: each handler
	 * whose object is a behavior of the original, including a {@see TEventHandler} and a
	 * Closure bound to one.  Function and static method handlers have no object and are kept.
	 * A clone of a component that listens to global events listens itself.
	 * To finalize the behaviors, dyClone is raised.
	 * @since 4.3.0
	 */
	public function __clone()
	{
		$listening = $this->_listeningenabled;
		$this->_listeningenabled = false;
		foreach ($this->_e as $event => $handlers) {
			$this->_e[$event] = clone $handlers;
		}
		$behaviorArray = array_values(($this->_m !== null) ? $this->_m->toArray() : []);
		if (count($behaviorArray) && count($this->_e)) {
			$behaviorArray = array_combine(array_map('spl_object_id', $behaviorArray), $behaviorArray);
			foreach ($this->_e as $event => $handlers) {
				foreach ($handlers->toArray() as $handler) {
					$object = self::getCallableObject($handler);
					if ($object !== null && array_key_exists(spl_object_id($object), $behaviorArray)) {
						$handlers->remove($handler);
					}
				}
			}
		}
		if ($this->_m !== null) {
			$behaviors = $this->_m;
			$this->_m = new TPriorityMap();
			foreach ($behaviors->getPriorities() as $priority) {
				foreach ($behaviors->itemsAtPriority($priority) as $name => $behavior) {
					if ($behavior instanceof IBehavior) {
						$behavior = clone $behavior;
					}
					$this->attachBehavior($name, $behavior, $priority);
				}
			}
		}
		if ($listening) {
			$this->listen();
		}
		$this->callBehaviorsMethod('dyClone', $return);
	}

	/**
	 * Returns the object an event handler calls: the object of an `[object, method]`
	 * array, the object of a {@see TEventHandler}, the `$this` of a Closure, or an
	 * invokable object.
	 * @param mixed $handler The event handler.
	 * @return ?object The object of the handler, or null for a function, a static
	 *   method, or a static Closure.
	 * @since 4.4.0
	 */
	private static function getCallableObject(mixed $handler): ?object
	{
		if ($handler instanceof TEventHandler) {
			$handler = $handler->getHandlerObject();
		} elseif (is_array($handler)) {
			$handler = $handler[0];
		}
		if ($handler instanceof \Closure) {
			$handler = (new \ReflectionFunction($handler))->getClosureThis();
		}
		return is_object($handler) ? $handler : null;
	}

	/**
	 * The common __wakeup magic method from PHP's "unserialize".
	 * This reattaches the behaviors to the reconstructed object.
	 * Any global class behaviors are used rather than their unserialized copy.
	 * Any global behaviors not found in the object will be added.
	 * A component that listened to global events when serialized listens again.
	 * To finalize the behaviors, dyWakeUp is raised.
	 * If a TModule needs to add events to an object during unserialization,
	 * the module can use a small IClassBehavior [implementing dyWakeUp]
	 * (adding the event[s]) attached to the class with {@see
	 * attachClassBehavior} prior to unserialization.
	 * @since 4.3.0
	 */
	public function __wakeup()
	{
		$classes = $this->getClassHierarchy(true);
		array_pop($classes);
		$classBehaviors = [];
		if ($this->_m !== null) {
			$behaviors = $this->_m;
			$this->_m = new TPriorityMap();
			foreach ($behaviors->getPriorities() as $priority) {
				foreach ($behaviors->itemsAtPriority($priority) as $name => $behavior) {
					if ($behavior instanceof IClassBehavior && !is_numeric($name)) {
						//Replace class behaviors with their current instances, if they exist.
						foreach ($classes as $class) {
							if (isset(self::$_um[$class]) && array_key_exists($name, self::$_um[$class])) {
								$behavior = self::$_um[$class][$name]->getBehavior();
								break;
							}
						}
					}
					$classBehaviors[$name] = $name;
					$this->attachBehavior($name, $behavior, $priority);
				}
			}
		}
		foreach ($classes as $class) {
			if (isset(self::$_um[$class])) {
				foreach (self::$_um[$class] as $name => $behavior) {
					if (is_numeric($name)) {
						continue;
					}
					if (!array_key_exists($name, $classBehaviors)) {
						$this->attachBehaviors([$name => $behavior], true);
					}
				}
			}
		}
		if ($this->_listeningenabled) {
			$this->_listeningenabled = false;
			$this->listen();
		}
		$this->callBehaviorsMethod('dyWakeUp', $return);
	}


	/**
	 * Tells TComponent whether or not to automatically listen to global events.
	 * Defaults to false because PHP variable cleanup is affected if this is true.
	 * When unsetting a variable that is listening to global events, {@see unlisten}
	 * must explicitly be called when cleaning variables allocation or else the global
	 * event registry will contain references to the old object. This is true for PHP 5.4
	 *
	 * Override this method by a subclass to change the setting.  When set to true, this
	 * will enable {@see __construct} to call {@see listen}.
	 *
	 * @return bool whether or not to auto listen to global events during {@see __construct}, default false
	 */
	public function getAutoGlobalListen()
	{
		return false;
	}


	/**
	 * The common __destruct
	 * When listening, this unlistens from the global event routines.  It also detaches
	 * all the behaviors so they can clean up, eg remove handlers.
	 *
	 * Prior to PHP 7.4, when listening, unlisten must be manually called for objects
	 * to destruct because circular references will prevent the __destruct process.
	 */
	public function __destruct()
	{
		$this->clearBehaviors();
		if ($this->getListeningToGlobalEvents()) {
			$this->unlisten();
		}
	}


	/**
	 * This utility function is a private array filter method.  The array values
	 * that start with 'fx' are filtered in.
	 * @param mixed $name
	 */
	private function filter_prado_fx($name)
	{
		return strncasecmp($name, 'fx', 2) === 0;
	}


	/**
	 * This returns an array of the class name and the names of all its parents.  The base object last,
	 * {@see \Prado\TComponent}, and the deepest subclass is first.
	 * @param bool $lowercase optional should the names be all lowercase true/false
	 * @return string[] array of strings being the class hierarchy of $this.
	 */
	public function getClassHierarchy($lowercase = false)
	{
		static $_classhierarchy = [];
		$class = $cls = $this::class;
		if (isset($_classhierarchy[$class]) && isset($_classhierarchy[$class][$lowercase ? 1 : 0])) {
			return $_classhierarchy[$class][$lowercase ? 1 : 0];
		}
		$classes = [array_values(class_implements($class))];
		do {
			$classes[] = array_values(class_uses($cls));
			$classes[] = [$cls];
		} while ($cls = get_parent_class($cls));
		$classes = array_merge(...$classes);
		if ($lowercase) {
			$classes = array_map('strtolower', $classes);
		}
		$_classhierarchy[$class] ??= [];
		$_classhierarchy[$class][$lowercase ? 1 : 0] = $classes;

		return $classes;
	}

	/**
	 * This caches the 'fx' events for classes.
	 * @param object $class
	 * @return string[] fx events from a specific class
	 */
	protected function getClassFxEvents($class)
	{
		static $_classfx = [];
		$className = $class::class;
		if (isset($_classfx[$className])) {
			return $_classfx[$className];
		}
		$fx = array_filter(get_class_methods($class), [$this, 'filter_prado_fx']);
		$_classfx[$className] = $fx;
		return $fx;
	}

	/**
	 * This adds an object's fx event handlers into the global broadcaster to listen into any
	 * broadcast global events called through {@see raiseEvent}
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyListen($globalEvents[, ?TCallChain $chain = null]) {
	 * 		$this->listen($globalEvents); //eg
	 *      if ($chain)
	 *          $chain->dyUnlisten($globalEvents);
	 * }
	 * ```
	 * to be executed when listen is called.  All attached behaviors are notified through dyListen.
	 *
	 * @return ?int the number of global events that were registered to the global event registry, or null if already listening
	 */
	public function listen()
	{
		if ($this->getListeningToGlobalEvents()) {
			return null;
		}

		$fx = $this->getClassFxEvents($this);

		foreach ($fx as $func) {
			$this->getEventHandlers($func)->add([$this, $func]);
		}

		if (is_a($this, IDynamicMethods::class)) {
			$this->attachEventHandler(TComponent::GLOBAL_RAISE_EVENT_LISTENER, [$this, '__dycall']);
			array_push($fx, TComponent::GLOBAL_RAISE_EVENT_LISTENER);
		}

		$this->_listeningenabled = true;

		$this->callBehaviorsMethod('dyListen', $return, $fx);

		return count($fx);
	}

	/**
	 * this removes an object's fx events from the global broadcaster
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyUnlisten($globalEvents[, ?TCallChain $chain = null]) {
	 * 		$this->behaviorUnlisten(); //eg
	 *      if ($chain)
	 *          $chain->dyUnlisten($globalEvents);
	 * }
	 * ```
	 * to be executed when listen is called.  All attached behaviors are notified through dyUnlisten.
	 *
	 * @return ?int the number of global events that were unregistered from the global event registry, or null if not currently listening
	 */
	public function unlisten()
	{
		if (!$this->getListeningToGlobalEvents()) {
			return null;
		}

		$fx = $this->getClassFxEvents($this);

		foreach ($fx as $func) {
			$this->detachEventHandler($func, [$this, $func]);
		}

		if (is_a($this, IDynamicMethods::class)) {
			$this->detachEventHandler(TComponent::GLOBAL_RAISE_EVENT_LISTENER, [$this, '__dycall']);
			array_push($fx, TComponent::GLOBAL_RAISE_EVENT_LISTENER);
		}

		$this->_listeningenabled = false;

		$this->callBehaviorsMethod('dyUnlisten', $return, $fx);

		return count($fx);
	}

	/**
	 * Gets the state of listening to global events
	 * @return bool is Listening to global broadcast enabled
	 */
	public function getListeningToGlobalEvents()
	{
		return $this->_listeningenabled;
	}


	/**
	 * Calls a method.
	 * Do not call this method directly. This is a PHP magic method that we override
	 * to allow behaviors, dynamic events (intra-object/behavior events),
	 * undefined dynamic and global events, and
	 * to allow using the following syntax to call a property setter or getter.
	 * ```php
	 * $this->getPropertyName($value); // if there's a $this->getjsPropertyName() method
	 * $this->setPropertyName($value); // if there's a $this->setjsPropertyName() method
	 * ```
	 *
	 * Additional object behaviors override class behaviors.
	 * dynamic and global events do not fail even if they aren't implemented.
	 * Any intra-object/behavior dynamic events that are not implemented by the behavior
	 * return the first function paramater or null when no parameters are specified.
	 *
	 * @param string $method method name that doesn't exist and is being called on the object
	 * @param mixed $args method parameters
	 * @throws TInvalidOperationException If the property is not defined or read-only or
	 * 		method is undefined
	 * @return mixed result of the method call, or false if 'fx' or 'dy' function but
	 *		is not found in the class, otherwise it runs
	 */
	public function __call($method, $args)
	{
		$getset = substr($method, 0, 3);
		if (($getset == 'get') || ($getset == 'set')) {
			$propname = substr($method, 3);
			$jsmethod = $getset . 'js' . $propname;
			if (Prado::method_visible($this, $jsmethod)) {
				if (count($args) > 0) {
					if ($args[0] && !($args[0] instanceof TJavaScriptString)) {
						$args[0] = new TJavaScriptString($args[0]);
					}
				}
				return $this->$jsmethod(...$args);
			}

			if (($getset == 'set') && Prado::method_visible($this, 'getjs' . $propname)) {
				throw new TInvalidOperationException('component_property_readonly', $this::class, $method);
			}
		}
		if ($this->callBehaviorsMethod($method, $return, ...$args)) {
			return $return;
		}

		// don't throw an exception for __magicMethods() or any other weird methods natively implemented by php
		if (!method_exists($this, $method)) {
			throw new TUnknownMethodException('component_method_undefined', $this::class, $method);
		}
	}

	/**
	 * This is the magic method that is called when a static function is not found.
	 * It checks the class if it has an ISingleton instance, in which case its behaviors
	 * are checked for the static method.  This further checks the Class-wide behaviors
	 * (added with {@see \Prado\TComponent::attachClassBehavior}) for the static method.
	 * When the static method is found (in either the ISingleton behaviors or the class-wide
	 * behaviors), the behavior's static method is called and the results returned.
	 * @param string $method The method name of the static call.
	 * @param array $args The array of arguments passed to the static call.
	 * @return mixed the result of the static call.
	 * @since 4.3.0
	 */
	public static function __callStatic(string $method, array $args)
	{
		$checkedClasses = [];
		if (is_a(static::class, ISingleton::class, true) && ($singleton = (static::class)::singleton(false)) && $singleton->getBehaviorsEnabled()) {
			foreach ($singleton->getBehaviors() as $behavior) {
				$class = $behavior::class;
				$lclass = strtolower($class);
				if (!isset($checkedClasses[$lclass])) {
					if ($behavior->getEnabled() && method_exists($class, $method) && self::isStaticBehaviorOwnerVisibleMethod($behavior, $method)) {
						return forward_static_call_array([$class, $method], $args);
					}
					$checkedClasses[$lclass] = true;
				}
			}
		}

		if (isset(self::$_um[$lclass = strtolower(static::class)])) {
			foreach (self::$_um[$lclass] as $pbehavior) {
				$class = $behavior = $pbehavior->getBehavior();
				if (is_array($behavior)) {
					$class = $behavior['class'];
				} elseif (is_object($behavior)) {
					$class = $behavior::class;
				}

				$lclass = strtolower($class);
				if (!isset($checkedClasses[$lclass])) {
					if ((!($behavior instanceof IBaseBehavior) || $behavior->getEnabled()) && method_exists($class, $method) && self::isStaticBehaviorOwnerVisibleMethod($behavior, $method)) {
						return forward_static_call_array([$class, $method], $args);
					}
					$checkedClasses[$lclass] = true;
				}
			}
		}

		// don't throw an exception for __magicMethods() or any other weird methods natively implemented by php
		if (!method_exists(static::class, $method)) {
			throw new TUnknownMethodException('component_method_undefined', static::class, $method);
		}
	}

	/**
	 * Returns a property value or an event handler list by property or event name.
	 * Do not call this method. This is a PHP magic method that we override
	 * to allow using the following syntax to read a property:
	 * ```php
	 * $value = $component->PropertyName;
	 * $value = $component->jsPropertyName; // return JavaScript literal
	 * ```
	 * and to obtain the event handler list for an event,
	 * ```php
	 * $eventHandlerList = $component->EventName;
	 * ```
	 * This will also return the global event handler list when specifing an 'fx'
	 * event,
	 * ```php
	 * $globalEventHandlerList = $component->fxEventName;
	 * ```
	 * When behaviors are enabled, this will return the behavior of a specific
	 * name, a property of a behavior, or an object 'on' event defined by the behavior.
	 * @param string $name the property name or the event name
	 * @throws TInvalidOperationException if the property/event is not defined.
	 * @return mixed the property value or the event handler list as {@see \Prado\Collections\TWeakCallableCollection}
	 */
	public function __get($name)
	{
		if (Prado::method_visible($this, $getter = 'get' . $name)) {
			// getting a property
			return $this->$getter();
		} elseif (Prado::method_visible($this, $jsgetter = 'getjs' . $name)) {
			// getting a javascript property
			return (string) $this->$jsgetter();
		} elseif (strncasecmp($name, 'on', 2) === 0 && method_exists($this, $name)) {
			// getting an event (handler list)
			$name = strtolower($name);
			if (!isset($this->_e[$name])) {
				$this->_e[$name] = new TWeakCallableCollection();
			}
			return $this->_e[$name];
		} elseif (strncasecmp($name, 'fx', 2) === 0) {
			// getting a global event (handler list)
			$name = strtolower($name);
			if (!isset(self::$_ue[$name])) {
				self::$_ue[$name] = new TWeakCallableCollection();
			}
			return self::$_ue[$name];
		} elseif ($this->_m !== null && $this->getBehaviorsEnabled()) {
			// getting a behavior property/event (handler list)
			$name = strtolower($name);
			if (isset($this->_m[$name])) {
				return $this->_m[$name];
			} else {
				foreach ($this->_m->toArray() as $behavior) {
					if ($behavior->getEnabled() && (property_exists($behavior, $name) || $behavior->canGetProperty($name) || $behavior->hasEvent($name))) {
						return $behavior->$name;
					}
				}
			}
		}
		throw new TInvalidOperationException('component_property_undefined', $this::class, $name);
	}

	/**
	 * Sets value of a component property.
	 * Do not call this method. This is a PHP magic method that we override
	 * to allow using the following syntax to set a property or attach an event handler.
	 * ```php
	 *    $this->PropertyName = $value;
	 *    $this->jsPropertyName = $value; // $value will be treated as a JavaScript literal
	 *    $this->EventName = $handler;
	 *    $this->fxEventName = $handler; //global event listener
	 *    $this->EventName = function($sender, $param) {...};
	 * ```
	 * When behaviors are enabled, this will also set a behaviors properties and events.
	 * @param string $name the property name or event name
	 * @param mixed $value the property value or event handler
	 * @throws TInvalidOperationException If the property is not defined or read-only.
	 * @return void
	 */
	public function __set($name, $value)
	{
		if (Prado::method_visible($this, $setter = 'set' . $name)) {
			if (strncasecmp($name, 'js', 2) === 0 && $value && !($value instanceof TJavaScriptLiteral)) {
				$value = new TJavaScriptLiteral($value);
			}
			$this->$setter($value);
			return;
		} elseif (Prado::method_visible($this, $jssetter = 'setjs' . $name)) {
			if ($value && !($value instanceof TJavaScriptString)) {
				$value = new TJavaScriptString($value);
			}
			$this->$jssetter($value);
			return;
		} elseif ((strncasecmp($name, 'on', 2) === 0 && method_exists($this, $name)) || strncasecmp($name, 'fx', 2) === 0) {
			$this->attachEventHandler($name, $value);
			return;
		} elseif ($this->_m !== null && $this->_m->getCount() > 0 && $this->getBehaviorsEnabled()) {
			$sets = 0;
			foreach ($this->_m->toArray() as $behavior) {
				if ($behavior->getEnabled() && (property_exists($behavior, $name) || $behavior->canSetProperty($name) || $behavior->hasEvent($name))) {
					$behavior->$name = $value;
					$sets++;
				}
			}
			if ($sets) {
				return;
			}
		}

		if (Prado::method_visible($this, 'get' . $name) || Prado::method_visible($this, 'getjs' . $name)) {
			throw new TInvalidOperationException('component_property_readonly', $this::class, $name);
		} else {
			throw new TInvalidOperationException('component_property_undefined', $this::class, $name);
		}
	}

	/**
	 * Checks if a property value is null, there are no events in the object
	 * event list or global event list registered under the name, and, if
	 * behaviors are enabled,
	 * Do not call this method. This is a PHP magic method that we override
	 * to allow using isset() to detect if a component property is set or not.
	 * This also works for global events.  When behaviors are enabled, it
	 * will check for a behavior of the specified name, and also check
	 * the behavior for events and properties.
	 * @param string $name the property name or the event name
	 * @since 3.2.3
	 */
	public function __isset($name)
	{
		if (Prado::method_visible($this, $getter = 'get' . $name)) {
			return $this->$getter() !== null;
		} elseif (Prado::method_visible($this, $jsgetter = 'getjs' . $name)) {
			return $this->$jsgetter() !== null;
		} elseif (strncasecmp($name, 'on', 2) === 0 && method_exists($this, $name)) {
			$name = strtolower($name);
			return isset($this->_e[$name]) && $this->_e[$name]->getCount();
		} elseif (strncasecmp($name, 'fx', 2) === 0) {
			$name = strtolower($name);
			return isset(self::$_ue[$name]) && self::$_ue[$name]->getCount();
		} elseif ($this->_m !== null && $this->_m->getCount() > 0 && $this->getBehaviorsEnabled()) {
			$name = strtolower($name);
			if (isset($this->_m[$name])) {
				return true;
			}
			foreach ($this->_m->toArray() as $behavior) {
				if ($behavior->getEnabled() && (property_exists($behavior, $name) || $behavior->canGetProperty($name) || $behavior->hasEvent($name))) {
					return isset($behavior->$name);
				}
			}
		}
		return false;
	}

	/**
	 * Sets a component property to be null.  Clears the object or global
	 * events. When enabled, loops through all behaviors and unsets the
	 * property or event.
	 * Do not call this method. This is a PHP magic method that we override
	 * to allow using unset() to set a component property to be null.
	 * @param string $name the property name or the event name
	 * @throws TInvalidOperationException if the property is read only.
	 * @since 3.2.3
	 */
	public function __unset($name)
	{
		if (Prado::method_visible($this, $setter = 'set' . $name)) {
			$this->$setter(null);
		} elseif (Prado::method_visible($this, $jssetter = 'setjs' . $name)) {
			$this->$jssetter(null);
		} elseif (strncasecmp($name, 'on', 2) === 0 && method_exists($this, $name)) {
			$name = strtolower($name);
			if (isset($this->_e[$name])) {
				$this->_e[$name]->clear();
			}
		} elseif (strncasecmp($name, 'fx', 2) === 0) {
			$this->getEventHandlers($name)->remove([$this, $name]);
		} elseif ($this->_m !== null && $this->_m->getCount() > 0 && $this->getBehaviorsEnabled()) {
			$name = strtolower($name);
			if (isset($this->_m[$name])) {
				$this->detachBehavior($name);
			} else {
				$unset = 0;
				foreach ($this->_m->toArray() as $behavior) {
					if ($behavior->getEnabled()) {
						unset($behavior->$name);
						$unset++;
					}
				}
				if (!$unset && Prado::method_visible($this, 'get' . $name)) {
					throw new TInvalidOperationException('component_property_readonly', $this::class, $name);
				}
			}
		} elseif (Prado::method_visible($this, 'get' . $name)) {
			throw new TInvalidOperationException('component_property_readonly', $this::class, $name);
		}
	}

	/**
	 * Determines whether a property is defined.
	 * A property is defined if there is a getter or setter method
	 * defined in the class. Note, property names are case-insensitive.
	 * @param string $name the property name
	 * @return bool whether the property is defined
	 */
	public function hasProperty($name)
	{
		return $this->canGetProperty($name) || $this->canSetProperty($name);
	}

	/**
	 * Determines whether a property can be read.
	 * A property can be read if the class has a getter method
	 * for the property name. Note, property name is case-insensitive.
	 * This also checks for getjs.  When enabled, it loops through all
	 * active behaviors for the get property when undefined by the object.
	 * @param string $name the property name
	 * @return bool whether the property can be read
	 */
	public function canGetProperty($name)
	{
		if (Prado::method_visible($this, 'get' . $name) || Prado::method_visible($this, 'getjs' . $name)) {
			return true;
		} elseif ($this->_m !== null && $this->getBehaviorsEnabled()) {
			foreach ($this->_m->toArray() as $behavior) {
				if ($behavior->getEnabled() && $behavior->canGetProperty($name)) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Determines whether a property can be set.
	 * A property can be written if the class has a setter method
	 * for the property name. Note, property name is case-insensitive.
	 * This also checks for setjs.  When enabled, it loops through all
	 * active behaviors for the set property when undefined by the object.
	 * @param string $name the property name
	 * @return bool whether the property can be written
	 */
	public function canSetProperty($name)
	{
		if (Prado::method_visible($this, 'set' . $name) || Prado::method_visible($this, 'setjs' . $name)) {
			return true;
		} elseif ($this->_m !== null && $this->getBehaviorsEnabled()) {
			foreach ($this->_m->toArray() as $behavior) {
				if ($behavior->getEnabled() && $behavior->canSetProperty($name)) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Evaluates a property path.
	 * A path is a sequence of names, each introduced by a '.' or '@' separator;
	 * the first name has an implied '.'.  A '.' reads the named property; a '@'
	 * reads the named behavior via {@see asa}.  An undefined property throws, while
	 * an unattached '@' behavior yields null, matching {@see asa}.
	 * Examples: 'Parent.Page' is the 'Page' of this component's 'Parent';
	 * '@cache.Expire' is the 'Expire' of the behavior 'cache'; '@outer@inner' is
	 * the behavior 'inner' on the behavior 'outer'.
	 * @param string $path property path
	 * @return mixed the value at the property path
	 */
	public function getSubProperty($path)
	{
		$object = $this;
		$len = strlen($path);
		$start = 0;
		$separator = '.'; // the first name is read as a property
		// A leading '@' makes the first name a behavior instead.
		if ($len && $path[0] === '@') {
			$separator = '@';
			$start = 1;
		}
		while ($start <= $len) {
			$nameLen = strcspn($path, '.@', $start);
			$name = substr($path, $start, $nameLen);
			$object = ($separator === '@') ? $object->asa($name) : $object->$name;
			$next = $start + $nameLen;
			$separator = $path[$next] ?? '.';
			$start = $next + 1;
		}
		return $object;
	}

	/**
	 * Sets a value to a property path.
	 * The path uses the same '.' and '@' grammar as {@see getSubProperty}.  The
	 * last '.' splits off the property name to set; the preceding path resolves
	 * via {@see getSubProperty}, so it may walk behaviors, e.g. '@cache.Expire'
	 * sets the 'Expire' of the behavior named 'cache'.
	 *
	 * A path that terminates in an '@' behavior hop (the segment after the last
	 * '.' contains an '@', e.g. '@cache' or 'a@cache') addresses a behavior, not a
	 * settable property, so the call is a no-op.
	 * @param string $path property path
	 * @param mixed $value the property path value
	 */
	public function setSubProperty($path, $value)
	{
		$object = $this;
		if (($pos = strrpos($path, '.')) === false) {
			$property = $path;
		} else {
			$object = $this->getSubProperty(substr($path, 0, $pos));
			$property = substr($path, $pos + 1);
		}
		if (strpos($property, '@') !== false) {
			return; // the path terminates in an '@' behavior hop — nothing to set
		}
		TPropertyValue::applyProperty($object, $property, $value);
	}

	/**
	 * Sets a map of property paths in structural order, so a parent path is always
	 * applied before any path nested beneath it. The map is `path => value`, each
	 * path using the '.'/'@' grammar of {@see setSubProperty}.
	 *
	 * Application order is a pre-order walk of the path tree: a node's own
	 * properties precede its descendants; at each node the '@' behavior subtree
	 * (the inner pattern) precedes the '.' subproperty subtree (the outer pattern);
	 * paths that share neither separator nor name at a position keep their
	 * declaration order. This guarantees the object reached by a deeper path
	 * (`object.inner.child.prop` or `object@behavior@inner.prop`) is already set
	 * before the deeper write resolves through it.
	 *
	 * Configuration sources hand their attributes over as a
	 * {@see \Prado\Collections\TMap} rather than an array, so any traversable
	 * `path => value` map is accepted and read into an array first.
	 * @param array|\Traversable $properties the `path => value` map to apply.
	 * @since 4.4.0
	 */
	public function setSubProperties(array|\Traversable $properties): void
	{
		if (!is_array($properties)) {
			$properties = iterator_to_array($properties);
		}
		if (count($properties) > 1) {
			$properties = self::sortPropertyPaths($properties);
		}
		foreach ($properties as $path => $value) {
			$this->setSubProperty($path, $value);
		}
	}

	/**
	 * Splits a property path into ordered `[separator, name]` segments. The first
	 * segment's separator is '.' unless the path opens with '@'; each later
	 * segment carries the '.' or '@' that introduces it.
	 * @param string $path the property path.
	 * @return array<int,array{0:string,1:string}> the path segments in order.
	 * @since 4.4.0
	 */
	protected static function tokenizePropertyPath(string $path): array
	{
		$segments = [];
		$len = strlen($path);
		$start = 0;
		$sep = '.';
		if ($len && $path[0] === '@') {
			$sep = '@';
			$start = 1;
		}
		while ($start <= $len) {
			$nameLen = strcspn($path, '.@', $start);
			$segments[] = [$sep, substr($path, $start, $nameLen)];
			$next = $start + $nameLen;
			$sep = $path[$next] ?? '.';
			$start = $next + 1;
		}
		return $segments;
	}

	/**
	 * Reorders a `path => value` map into the structural application order used by
	 * {@see setSubProperties}. Each path is keyed by its segment sequence — every
	 * segment contributing `[separatorRank, siblingOrdinal]` where '@' ranks
	 * before '.' and the ordinal is the declaration order of that node among its
	 * siblings — and the keys are compared lexicographically with a shorter
	 * (ancestor) key sorting before the longer key that extends it.
	 * @param array $properties the `path => value` map.
	 * @return array the map reordered for application.
	 * @since 4.4.0
	 */
	protected static function sortPropertyPaths(array $properties): array
	{
		$ordinals = [];   // nodeId => ordinal among its parent's children
		$childCount = []; // parent nodeId => next ordinal
		$entries = [];
		foreach ($properties as $path => $value) {
			$sortKey = [];
			$prefix = '';
			foreach (self::tokenizePropertyPath((string) $path) as [$sep, $name]) {
				$nodeId = $prefix . "\0" . $sep . "\0" . $name;
				if (!isset($ordinals[$nodeId])) {
					$ordinals[$nodeId] = $childCount[$prefix] ?? 0;
					$childCount[$prefix] = $ordinals[$nodeId] + 1;
				}
				$sortKey[] = [$sep === '@' ? 0 : 1, $ordinals[$nodeId]];
				$prefix = $nodeId;
			}
			$entries[] = ['path' => $path, 'value' => $value, 'key' => $sortKey];
		}
		usort($entries, static function ($a, $b) {
			$ka = $a['key'];
			$kb = $b['key'];
			$n = min(count($ka), count($kb));
			for ($i = 0; $i < $n; $i++) {
				if (($r = $ka[$i][0] <=> $kb[$i][0]) !== 0 || ($r = $ka[$i][1] <=> $kb[$i][1]) !== 0) {
					return $r;
				}
			}
			return count($ka) <=> count($kb); // ancestor (shorter) before descendant
		});
		$result = [];
		foreach ($entries as $entry) {
			$result[$entry['path']] = $entry['value'];
		}
		return $result;
	}

	/**
	 * Calls a method on a component's behaviors.  When the method is a
	 * dynamic event, it is raised with all the behaviors.  When a class implements
	 * a dynamic event (eg. for patching), the class can customize raising the
	 * dynamic event with the classes behaviors using this method.
	 * Dynamic [dy] and global [fx] events call {@see __dycall} when $this
	 * implements IDynamicMethods.  Finally, this catches all unexecuted
	 * Dynamic [dy] and global [fx] events and returns the first $args parameter;
	 * acting as a passthrough (filter) of the first $args parameter. In dy/fx methods,
	 * there can be no $args parameters, the first parameter used as a pass through
	 * filter, or act as a return variable with the first $args parameter being
	 * the default return value.  {@see callBehaviorsFilter} wraps this for the events
	 * that filter their first parameter.
	 * @param string $method The method being called or dynamic/global event being raised.
	 * @param mixed &$return The return value.
	 * @param array $args The arguments to the method being called.
	 * @return bool Was the method handled.
	 * @since 4.3.0
	 */
	public function callBehaviorsMethod($method, &$return, ...$args): bool
	{
		if ($this->_m !== null && $this->getBehaviorsEnabled()) {
			if (strncasecmp($method, 'dy', 2) === 0) {
				if ($callchain = $this->getCallChain($method, ...$args)) {
					$return = $callchain->call(...$args);
					return true;
				}
			} else {
				foreach ($this->getOwnerCallableBehaviors($method) as $behavior) {
					if ($behavior->getEnabled()) {
						if ($behavior instanceof IClassBehavior) {
							array_unshift($args, $this);
						}
						$return = $behavior->$method(...$args);
						return true;
					}
				}
			}
		}
		if (strncasecmp($method, 'dy', 2) === 0 || strncasecmp($method, 'fx', 2) === 0) {
			if ($this instanceof IDynamicMethods) {
				$return = $this->__dycall($method, $args);
				return true;
			}
			$return = $args[0] ?? null;
			return true;
		}
		return false;
	}

	/**
	 * Raises a dynamic event that filters its first parameter, such as `dyPreRaiseEvent`
	 * filtering the event name, through {@see callBehaviorsMethod}.  A null result, from a
	 * behavior or an {@see \Prado\Util\IDynamicMethods::__dycall} that ignores the event, keeps
	 * the parameter.  A class raises its filter events with this method, on itself or on
	 * another component, where `$value = $this->dyFilter($value)` would take the null.
	 * @param string $method the dynamic event
	 * @param mixed $value the parameter being filtered
	 * @param mixed ...$args the other parameters of the event
	 * @return mixed the filtered parameter
	 * @since 4.4.0
	 */
	public function callBehaviorsFilter(string $method, mixed $value, mixed ...$args): mixed
	{
		$this->callBehaviorsMethod($method, $return, $value, ...$args);
		return $return ?? $value;
	}

	/**
	 * This gets the chain of methods implemented by attached and enabled behaviors.
	 * This method disregards the {behaviorsEnabled
	 * @param string $method The name of the behaviors method being chained.
	 * @param array $args The arguments to the behaviors method being chained.
	 * @return ?TCallChain The chain of methods implemented by behaviors or null when
	 *   there are no methods to call.
	 * @since 4.3.0
	 */
	protected function getCallChain($method, ...$args): ?TCallChain
	{
		if ($this->_m === null) {
			return null;
		}
		$classArgs = $callchain = null;
		foreach ($this->getBehaviorsWithMethod($method) as $behavior) {
			if (!$behavior->getEnabled()) {
				continue;
			}
			if ($classArgs === null) {
				$classArgs = $args;
				array_unshift($classArgs, $this);
			}
			if (!$callchain) {
				$callchain = new TCallChain($method);
			}
			$callchain->addCall([$behavior, $method], ($behavior instanceof IClassBehavior) ? $classArgs : $args);
		}
		return $callchain;
	}

	/**
	 * Resolves the behaviors for a `dy` event chain, in priority order, memoized in
	 * {@see $_bm} keyed by lowercased method name.  A behavior is included when:
	 *  - the method is visible on it ({@see \Prado\Prado::method_visible}); or
	 *  - it implements {@see \Prado\Util\IDynamicMethods}, so it receives the event even
	 *    without defining the method.
	 * Enabled state is not applied here; {@see getCallChain} skips disabled behaviors.
	 * Contrast {@see getOwnerCallableBehaviors}, which resolves owner method calls.
	 * @param string $method the `dy` event method name.
	 * @return IBaseBehavior[] the chain behaviors in priority order, possibly empty.
	 * @since 4.4.0
	 * @see getCallChain for use
	 * @note _bm is Behavior Methods
	 */
	protected function getBehaviorsWithMethod(string $method): array
	{
		$key = strtolower($method);
		if (isset($this->_bm[$key])) {
			return $this->_bm[$key];
		}
		$behaviors = [];
		if ($this->_m !== null) {
			foreach ($this->_m->toArray() as $behavior) {
				if (Prado::method_visible($behavior, $method) || ($behavior instanceof IDynamicMethods)) {
					$behaviors[] = $behavior;
				}
			}
		}
		return $this->_bm[$key] = $behaviors;
	}

	/**
	 * Clears the three behavior-resolution caches: the `dy` event chain {@see $_bm}, the
	 * owner method-call set {@see $_cm}, and the owner-visible method sets {@see $_bv}.
	 * Called when a behavior is attached or detached, the only change that invalidates them.
	 * @since 4.4.0
	 */
	protected function flushBehaviorMethodCache(): void
	{
		$this->_bm = [];
		$this->_cm = [];
		$this->_bv = [];
	}

	/**
	 * Resolves the behaviors that expose a method to the owner, in priority order, memoized
	 * in {@see $_cm} keyed by lowercased method name.  A behavior is included when both:
	 *  - the method is visible on it ({@see \Prado\Prado::method_visible}); and
	 *  - the method is visible to the owner ({@see isBehaviorOwnerVisibleMethod}).
	 * {@see \Prado\Util\IDynamicMethods} behaviors that lack the method are excluded.  Both
	 * conditions change only on behavior attach/detach, so the cached list lets dispatch
	 * skip the reflection and re-check only the volatile {@see \Prado\Util\IBaseBehavior::getEnabled}
	 * state.  Contrast {@see getBehaviorsWithMethod}, which resolves the `dy` event chain.
	 * @param string $method the owner-called method name.
	 * @return IBaseBehavior[] the exposing behaviors in priority order, possibly empty.
	 * @since 4.4.0
	 * @see callBehaviorsMethod for use
	 * @see hasMethod for use
	 * @note _cm is (Owner) Callable Methods
	 */
	protected function getOwnerCallableBehaviors(string $method): array
	{
		if ($this->_m === null) {
			return [];
		}
		$key = strtolower($method);
		if (isset($this->_cm[$key])) {
			return $this->_cm[$key];
		}
		$behaviors = [];
		foreach ($this->_m->toArray() as $behavior) {
			if (Prado::method_visible($behavior, $method) && $this->isBehaviorOwnerVisibleMethod($behavior, $method)) {
				$behaviors[] = $behavior;
			}
		}
		return $this->_cm[$key] = $behaviors;
	}

	/**
	 * Tests whether a behavior method is visible to the owner, using the memoized set from
	 * {@see getBehaviorOwnerVisibleMethods}.  True when the behavior places no restriction
	 * or names the method.  `dy` and `fx` events bypass this restriction and are handled by
	 * callers before this check.
	 * @param IBaseBehavior $behavior the behavior providing the method.
	 * @param string $method the method name resolved against the behavior.
	 * @return bool whether the method is visible to the owner.
	 * @since 4.4.0
	 */
	protected function isBehaviorOwnerVisibleMethod(IBaseBehavior $behavior, string $method): bool
	{
		$set = $this->getBehaviorOwnerVisibleMethods($behavior);
		return $set === null || isset($set[strtolower($method)]);
	}

	/**
	 * Caches a behavior's {@see \Prado\Util\IOwnerVisibleMethods::getOwnerVisibleMethods}
	 * result in {@see $_bv}, keyed by behavior {@see spl_object_id} and normalized to a
	 * lowercased-name lookup set.  `null` means no restriction.
	 * @param IBaseBehavior $behavior the behavior whose visible methods are resolved.
	 * @return null|array<string, bool> `null` for no restriction, else the lowercased visible
	 *   method names as keys.
	 * @since 4.4.0
	 * @note _bv is Behavior Visible
	 */
	protected function getBehaviorOwnerVisibleMethods(IBaseBehavior $behavior): ?array
	{
		$oid = spl_object_id($behavior);
		if (array_key_exists($oid, $this->_bv)) {
			return $this->_bv[$oid];
		}
		$set = null;
		if ($behavior instanceof IOwnerVisibleMethods) {
			$methods = $behavior->getOwnerVisibleMethods();
			if ($methods !== null) {
				$set = [];
				foreach ((array) $methods as $methodName) {
					$set[strtolower((string) $methodName)] = true;
				}
			}
		}
		return $this->_bv[$oid] = $set;
	}

	/**
	 * Determines whether a behavior method is visible to its owner in a static context.
	 * Used by {@see __callStatic} where only the behavior is available.  A behavior that
	 * does not implement {@see \Prado\Util\IOwnerVisibleMethods} or returns `null` places
	 * no restriction.  Non-object behaviors (class-wide configuration entries) are treated
	 * as unrestricted.
	 * @param mixed $behavior the behavior, configuration array, or class name.
	 * @param string $method the method name resolved against the behavior.
	 * @return bool whether the method is visible to the owner.
	 * @since 4.4.0
	 */
	protected static function isStaticBehaviorOwnerVisibleMethod($behavior, string $method): bool
	{
		if (!($behavior instanceof IOwnerVisibleMethods)) {
			return true;
		}
		$methods = $behavior->getOwnerVisibleMethods();
		if ($methods === null) {
			return true;
		}
		$lmethod = strtolower($method);
		foreach ((array) $methods as $methodName) {
			if (strtolower((string) $methodName) === $lmethod) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Determines whether a method is defined. When behaviors are enabled, this
	 * will loop through all enabled behaviors checking for the method as well.
	 * Nested behaviors within behaviors are not supported but the nested behavior can
	 * affect the primary behavior like any behavior affects their owner.
	 * Note, method name are case-insensitive.
	 * @param string $name the method name
	 * @return bool
	 * @since 4.2.2
	 */
	public function hasMethod($name)
	{
		if (Prado::method_visible($this, $name) || strncasecmp($name, 'dy', 2) === 0) {
			return true;
		} elseif ($this->_m !== null && $this->getBehaviorsEnabled()) {
			foreach ($this->getOwnerCallableBehaviors($name) as $behavior) {
				if ($behavior->getEnabled()) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Determines whether an event is defined.
	 * An event is defined if the class has a method whose name is the event name
	 * prefixed with 'on', 'fx', or 'dy'.
	 * Every object responds to every 'fx' and 'dy' event as they are in a universally
	 * accepted event space.  'on' event must be declared by the object.
	 * When enabled, this will loop through all active behaviors for 'on' events
	 * defined by the behavior.
	 * Note, event name is case-insensitive.
	 * @param string $name the event name
	 * @return bool
	 */
	public function hasEvent($name)
	{
		if ((strncasecmp($name, 'on', 2) === 0 && method_exists($this, $name)) || strncasecmp($name, 'fx', 2) === 0 || strncasecmp($name, 'dy', 2) === 0) {
			return true;
		} elseif ($this->_m !== null && $this->getBehaviorsEnabled()) {
			foreach ($this->_m->toArray() as $behavior) {
				if ($behavior->getEnabled() && $behavior->hasEvent($name)) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Checks if an event has any handlers.  This function also checks through all
	 * the behaviors for 'on' events when behaviors are enabled.
	 * 'dy' dynamic events are not handled by this function.
	 * @param string $name the event name
	 * @return bool whether an event has been attached one or several handlers
	 */
	public function hasEventHandler($name)
	{
		$name = strtolower($name);
		if (strncasecmp($name, 'fx', 2) === 0) {
			return isset(self::$_ue[$name]) && self::$_ue[$name]->getCount() > 0;
		} else {
			if (isset($this->_e[$name]) && $this->_e[$name]->getCount() > 0) {
				return true;
			} elseif ($this->_m !== null && $this->getBehaviorsEnabled()) {
				foreach ($this->_m->toArray() as $behavior) {
					if ($behavior->getEnabled() && $behavior->hasEventHandler($name)) {
						return true;
					}
				}
			}
		}
		return false;
	}

	/**
	 * Returns the list of attached event handlers for an 'on' or 'fx' event.   This function also
	 * checks through all the behaviors for 'on' event lists when behaviors are enabled.
	 * @param mixed $name
	 * @throws TInvalidOperationException if the event is not defined
	 * @return TWeakCallableCollection list of attached event handlers for an event
	 */
	public function getEventHandlers($name)
	{
		if (strncasecmp($name, 'on', 2) === 0 && method_exists($this, $name)) {
			$name = strtolower($name);
			if (!isset($this->_e[$name])) {
				$this->_e[$name] = new TWeakCallableCollection();
			}
			return $this->_e[$name];
		} elseif (strncasecmp($name, 'fx', 2) === 0) {
			$name = strtolower($name);
			if (!isset(self::$_ue[$name])) {
				self::$_ue[$name] = new TWeakCallableCollection();
			}
			return self::$_ue[$name];
		} elseif ($this->_m !== null && $this->getBehaviorsEnabled()) {
			foreach ($this->_m->toArray() as $behavior) {
				if ($behavior->getEnabled() && $behavior->hasEvent($name)) {
					return $behavior->getEventHandlers($name);
				}
			}
		}
		throw new TInvalidOperationException('component_event_undefined', $this::class, $name);
	}

	/**
	 * Attaches an event handler to an event.
	 *
	 * The handler must be a valid PHP callback, i.e., a string referring to
	 * a global function name, or an array containing two elements with
	 * the first element being an object and the second element a method name
	 * of the object. In Prado, you can also use method path to refer to
	 * an event handler. For example, array($object,'Parent.buttonClicked')
	 * uses a method path that refers to the method $object->Parent->buttonClicked(...).
	 *
	 * The event handler must be of the following signature,
	 * ```php
	 * function handlerName($sender, $param) {}
	 * function handlerName($sender, $param, $name) {}
	 * ```
	 * where $sender represents the object that raises the event,
	 * and $param is the event parameter. $name refers to the event name
	 * being handled.
	 *
	 * This is a convenient method to add an event handler.
	 * It is equivalent to {@see getEventHandlers}($name)->add($handler).
	 * For complete management of event handlers, use {@see getEventHandlers}
	 * to get the event handler list first, and then do various
	 * {@see \Prado\Collections\TWeakCallableCollection} operations to append, insert or remove
	 * event handlers. You may also do these operations like
	 * getting and setting properties, e.g.,
	 * ```php
	 *    $component->OnClick[] = array($object,'buttonClicked');
	 *    $component->OnClick->insertAt(0,array($object,'buttonClicked'));
	 *    $component->OnClick[] = function ($sender, $param) { ... };
	 * ```
	 * which are equivalent to the following
	 * ```php
	 *    $component->getEventHandlers('OnClick')->add(array($object,'buttonClicked'));
	 *    $component->getEventHandlers('OnClick')->insertAt(0,array($object,'buttonClicked'));
	 * ```
	 *
	 * Due to the nature of {@see getEventHandlers}, any active behaviors defining
	 * new 'on' events, this method will pass through to the behavior transparently.
	 *
	 * @param string $name the event name
	 * @param callable $handler the event handler
	 * @param null|numeric $priority the priority of the handler, defaults to null which translates into the
	 * default priority of 10.0 within {@see \Prado\Collections\TWeakCallableCollection}
	 * @throws TInvalidOperationException if the event does not exist
	 */
	public function attachEventHandler($name, $handler, $priority = null)
	{
		$this->getEventHandlers($name)->add($handler, $priority);
	}

	/**
	 * Detaches an existing event handler.
	 * This method is the opposite of {@see attachEventHandler}.  It will detach
	 * any 'on' events defined by an objects active behaviors as well.
	 * A handler that is not attached throws no internal exception: {@see unlisten}
	 * detaches from {@see __destruct}, and a destructor does not throw.
	 * @param string $name event name
	 * @param callable $handler the event handler to be removed
	 * @param null|false|numeric $priority the priority of the handler, defaults to false which translates
	 * to an item of any priority within {@see \Prado\Collections\TWeakCallableCollection}; null means the default priority
	 * @return bool if the removal is successful
	 */
	public function detachEventHandler($name, $handler, $priority = false)
	{
		if ($this->hasEventHandler($name)) {
			try {
				$handlers = $this->getEventHandlers($name);
				if ($handlers->indexOf($handler, $priority) !== -1) {
					$handlers->remove($handler, $priority);
					return true;
				}
			} catch (TInvalidDataValueException $e) {
				// A destructor removed the handler after indexOf() found it; nothing to detach.
			}
		}
		return false;
	}

	/**
	 * Raises an event.  This raises both inter-object 'on' events and global 'fx' events.
	 * This method represents the happening of an event and will
	 * invoke all attached event handlers for the event in {@see \Prado\Collections\TWeakCallableCollection} order.
	 * This method does not handle intra-object/behavior dynamic 'dy' events.
	 *
	 * There are ways to handle event responses.  By default {@see EVENT_RESULT_FILTER},
	 * all event responses are stored in an array, filtered for null responses, and returned.
	 * If {@see EVENT_RESULT_ALL} is specified, all returned results will be stored along
	 * with the sender and param in an array
	 * ```php
	 * 		$result[] = array('sender'=>$sender,'param'=>$param,'response'=>$response);
	 * ```
	 *
	 * If {@see EVENT_RESULT_FEED_FORWARD} is specified, then each handler result is then
	 * fed forward as the parameters for the next event.  This allows for events to filter data
	 * directly by affecting the event parameters
	 *
	 * If a callable function is set in the response type or the post function filter is specified then the
	 * result of each called event handler is post processed by the callable function.  Used in
	 * combination with {@see EVENT_RESULT_FEED_FORWARD}, any event (and its result) can be chained.
	 *
	 * When raising a global 'fx' event, registered handlers in the global event list for
	 * {@see GLOBAL_RAISE_EVENT_LISTENER} are always added into the set of event handlers.  In this way,
	 * these global events are always raised for every global 'fx' event.  The registered handlers for global
	 * raiseEvent events have priorities.  Any registered global raiseEvent event handlers with a priority less than zero
	 * are added before the main event handlers being raised and any registered global raiseEvent event handlers
	 * with a priority equal or greater than zero are added after the main event handlers being raised.  In this way
	 * all {@see GLOBAL_RAISE_EVENT_LISTENER} handlers are always called for every raised 'fx' event.
	 *
	 * Behaviors may implement the following functions with TBehaviors:
	 * ```php
	 *	public function dyPreRaiseEvent($name, $sender, $param, $responsetype, $postfunction, TCallChain $chain) {
	 *      ....  //  Your logic
	 *  	return $chain->dyPreRaiseEvent($name, $sender, $param, $responsetype, $postfunction); //eg, the event name may be filtered/changed
	 *  }
	 *	public function dyIntraRaiseEventTestHandler($handler, $sender, $param, $name, TCallChain $chain) {
	 *      ....  //  Your logic
	 *  	return $chain->dyIntraRaiseEventTestHandler($handler, $sender, $param, $name); //should this particular handler be executed?  true/false
	 *  }
	 *  public function dyIntraRaiseEventPostHandler($name, $sender, $param, $handler, $response, TCallChain $chain) {
	 *      ....  //  Your logic
	 *		return $chain->dyIntraRaiseEventPostHandler($name, $sender, $param, $handler, $response); //contains the per handler response
	 *  }
	 *  public function dyPostRaiseEvent($responses, $name, $sender, $param, $responsetype, $postfunction, TCallChain $chain) {
	 *      ....  //  Your logic
	 *		return $chain->dyPostRaiseEvent($responses, $name, $sender, $param, $responsetype, $postfunction);
	 *  }
	 * ```
	 * to be executed when raiseEvent is called.  The 'intra' dynamic events are called per handler in
	 * the handler loop.  TClassBehaviors prepend the object being raised.
	 *
	 * dyPreRaiseEvent has the effect of being able to change the event being raised.  This intra
	 * object/behavior event returns the name of the desired event to be raised.  It will pass through
	 * if no dynamic event is specified, or if the original event name or null is returned.
	 * dyIntraRaiseEventTestHandler returns true or false as to whether a specific handler should be
	 * called for a specific raised event (and associated event arguments)
	 * dyIntraRaiseEventPostHandler does not return anything.  This allows behaviors to access the results
	 * of an event handler in the per handler loop.
	 * dyPostRaiseEvent returns the responses.  This allows for any post processing of the event
	 * results from the sum of all event handlers
	 *
	 * When handling a catch-all {@see __dycall}, the method name is the name of the event
	 * and the parameters are the sender, the param, and then the name of the event.
	 *
	 * In the rare circumstance that the event handlers need to be raised in reverse order, then
	 * specifying {@see \Prado\TEventResults::EVENT_REVERSE} can be used to reverse the order of the
	 * handlers.
	 *
	 * If `$param` implements {@see \Prado\IEventCycleParameter}, its
	 * {@see \Prado\IEventCycleParameter::preRaiseEvent} and
	 * {@see \Prado\IEventCycleParameter::postRaiseEvent} are called for pre- and
	 * post-processing of the event lifecycle.
	 *
	 * If `$param` implements {@see \Prado\IEventStoppableParameter} and a handler
	 * stops it (via {@see \Prado\IEventStoppableParameter::stopImmediatePropagation}), the
	 * current handler completes and the remaining handlers are skipped. Response
	 * post-processing still runs on the handlers that already ran. Under
	 * {@see TEventResults::EVENT_RESULT_FEED_FORWARD}, the stop is read from the
	 * forwarded value that becomes the current `$param`, not the original parameter.
	 *
	 * A handler held by a WeakReference whose object is freed during the raise is
	 * skipped.
	 *
	 * @param string $name the event name
	 * @param mixed $sender the event sender object
	 * @param \Prado\TEventParameter $param the event parameter
	 * @param null|numeric $responsetype how the results of the event are tabulated.
	 *      default: {@see EVENT_RESULT_FILTER}  The default filters out null responses. optional
	 * @param null|callable $postfunction any per handler filtering of the response result needed
	 *		is passed through this if not null. default: null.  optional
	 * @throws TInvalidOperationException if the event is undefined
	 * @throws TInvalidDataValueException If an event handler is invalid
	 * @return mixed the results of the event
	 */
	public function raiseEvent($name, $sender, $param, $responsetype = null, $postfunction = null)
	{
		if (is_callable($responsetype)) {
			$postfunction = $responsetype;
			$responsetype = null;
		}

		if ($responsetype === null) {
			$responsetype = TEventResults::EVENT_RESULT_FILTER;
		}

		$name = strtolower($name);
		$responses = [];

		if ($param instanceof IEventParameter) {
			$param->setEventName($name);
		}
		if (($param instanceof TComponent && $param->isa(IEventCycleParameter::class)) || $param instanceof IEventCycleParameter) {
			$param->preRaiseEvent($name, $sender, $param, $responsetype, $postfunction);
		}

		$name = $this->callBehaviorsFilter('dyPreRaiseEvent', $name, $sender, $param, $responsetype, $postfunction);

		if ($this->hasEventHandler($name) || $this->hasEventHandler(TComponent::GLOBAL_RAISE_EVENT_LISTENER)) {
			$handlers = $this->getEventHandlers($name);
			$handlerArray = $handlers->toArray();
			if (strncasecmp($name, 'fx', 2) === 0 && $this->hasEventHandler(TComponent::GLOBAL_RAISE_EVENT_LISTENER)) {
				$globalhandlers = $this->getEventHandlers(TComponent::GLOBAL_RAISE_EVENT_LISTENER);
				$handlerArray = array_merge($globalhandlers->toArrayBelowPriority(0), $handlerArray, $globalhandlers->toArrayAbovePriority(0));
			}
			$response = null;
			if ($responsetype & TEventResults::EVENT_REVERSE) {
				$handlerArray = array_reverse($handlerArray);
			}
			$stoppable = $param instanceof IEventStoppableParameter;
			foreach ($handlerArray as $handler) {
				// A weak handler collected during the raise outputs as null.
				if ($handler === null) {
					continue;
				}
				$this->callBehaviorsMethod('dyIntraRaiseEventTestHandler', $return, $handler, $sender, $param, $name);
				if ($return === false) {
					continue;
				}

				if (is_string($handler)) {
					$response = call_user_func($handler, $sender, $param);
				} elseif (is_callable($handler, true)) {
					if (is_object($handler) || is_string($handler[0])) {
						$response = call_user_func($handler, $sender, $param);
					} else {
						$object = $handler[0];
						$method = $handler[1];
						if (($pos = strrpos($method, '.')) !== false) {
							$object = $object->getSubProperty(substr($method, 0, $pos));
							$method = substr($method, $pos + 1);
						}
						if (Prado::method_visible($object, $method) || strncasecmp($method, 'dy', 2) === 0 || strncasecmp($method, 'fx', 2) === 0) {
							if ($method == '__dycall') {
								$response = $object->__dycall($name, [$sender, $param]);
							} else {
								$response = $object->$method($sender, $param);
							}
						} else {
							throw new TInvalidDataValueException('component_eventhandler_invalid', $this::class, $name, $handler[1]);
						}
					}
				} else {
					// Event handler collections accept only callables.
					throw new TInvalidDataValueException('component_eventhandler_invalid', $this::class, $name, gettype($handler)); // @codeCoverageIgnore
				}

				$this->callBehaviorsMethod('dyIntraRaiseEventPostHandler', $return, $name, $sender, $param, $handler, $response);

				if ($postfunction) {
					$response = call_user_func_array($postfunction, [$sender, $param, $this, $response]);
				}

				if ($responsetype & TEventResults::EVENT_RESULT_ALL) {
					$responses[] = ['sender' => $sender, 'param' => $param, 'response' => $response];
				} else {
					$responses[] = $response;
				}

				if ($response !== null && ($responsetype & TEventResults::EVENT_RESULT_FEED_FORWARD)) {
					$param = $response;
					// The forwarded value becomes the current parameter, so re-validate.
					$stoppable = $param instanceof IEventStoppableParameter;
				}

				if ($stoppable && $param->getStopped()) {
					break;
				}
			}
		} elseif (strncasecmp($name, 'on', 2) === 0 && !$this->hasEvent($name)) {
			throw new TInvalidOperationException('component_event_undefined', $this::class, $name);
		}

		if ($responsetype & TEventResults::EVENT_RESULT_FILTER) {
			$responses = array_filter($responses);
		}

		$responses = $this->callBehaviorsFilter('dyPostRaiseEvent', $responses, $name, $sender, $param, $responsetype, $postfunction);

		if (($param instanceof TComponent && $param->isa(IEventCycleParameter::class)) || $param instanceof IEventCycleParameter) {
			$param->postRaiseEvent($responses, $name, $sender, $param, $responsetype, $postfunction);
		}

		return $responses;
	}

	/**
	 * Evaluates a PHP expression in the context of this control.
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyEvaluateExpressionFilter($expression, TCallChain $chain) {
	 * 		return $chain->dyEvaluateExpressionFilter(str_replace('foo', 'bar', $expression)); //example
	 * }
	 * ```
	 * to be executed when evaluateExpression is called.  All attached behaviors are notified through
	 * dyEvaluateExpressionFilter.  The chaining is important in this function due to the filtering
	 * pass-through effect.
	 * {@see \Prado\Util\Behaviors\TEvaluationFilterBehavior} implements this filter.
	 *
	 * @param string $expression PHP expression
	 * @throws TInvalidOperationException if the expression is invalid
	 * @return mixed the expression result
	 */
	public function evaluateExpression($expression)
	{
		$expression = $this->callBehaviorsFilter('dyEvaluateExpressionFilter', $expression);
		try {
			if ($variables = $this->getEvaluationVariables()) {
				return $this->evaluateWithVariables("return $expression;", $variables);
			}
			return eval("return $expression;");
		} catch (\Throwable $e) {
			throw new TInvalidOperationException('component_expression_invalid', $this::class, $expression, $e->getMessage(), $e);
		}
	}

	/**
	 * Evaluates a list of PHP statements.
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyEvaluateStatementsFilter($statements, TCallChain $chain) {
	 * 		return $chain->dyEvaluateStatementsFilter(str_replace('foo', 'bar', $statements)); //example
	 * }
	 * ```
	 * to be executed when evaluateStatements is called.  All attached behaviors are notified through
	 * dyEvaluateStatementsFilter.  The chaining is important in this function due to the filtering
	 * pass-through effect.
	 * {@see \Prado\Util\Behaviors\TEvaluationFilterBehavior} implements this filter.
	 *
	 * @param string $statements PHP statements
	 * @throws TInvalidOperationException if the statements are invalid
	 * @return string content echoed or printed by the PHP statements
	 */
	public function evaluateStatements($statements)
	{
		$statements = $this->callBehaviorsFilter('dyEvaluateStatementsFilter', $statements);
		try {
			ob_start();
			if (($variables = $this->getEvaluationVariables()) ? $this->evaluateWithVariables($statements, $variables) === false : eval($statements) === false) {
				throw new \Exception('');
			}
			$content = ob_get_contents();
			ob_end_clean();
			return $content;
		} catch (\Throwable $e) {
			ob_end_clean();
			throw new TInvalidOperationException('component_statements_invalid', $this::class, $statements, $e->getMessage(), $e);
		}
	}

	/**
	 * Returns the local variables of {@see evaluateExpression()} and {@see evaluateStatements()}.
	 * A subclass overrides this method to give the evaluated PHP code local variables
	 * beside `$this`. {@see \Prado\Web\UI\TTemplateControl} returns its template variables.
	 * @return array the variable values keyed by variable name, `[]` for none.
	 * @since 4.4.0
	 */
	protected function getEvaluationVariables(): array
	{
		return [];
	}

	/**
	 * Evaluates PHP code with local variables.
	 * The method declares no parameter and no variable of its own, so the code sees
	 * `$this` and the given variables only.
	 * The first argument is the PHP code and the second is the variable values keyed
	 * by variable name; `this` and invalid names are skipped.
	 * @return mixed the value the code returns.
	 */
	private function evaluateWithVariables()
	{
		extract(func_get_arg(1), EXTR_SKIP);
		return eval(func_get_arg(0));
	}

	/**
	 * This method is invoked after the component is instantiated by a template.
	 * When this method is invoked, the component's properties have been initialized.
	 * The default implementation of this method will invoke
	 * the potential parent component's {@see addParsedObject}.
	 * This method can be overridden.
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyCreatedOnTemplate($parent, TCallChain $chain) {
	 * 		return $chain->dyCreatedOnTemplate($parent); //example
	 *  }
	 * ```
	 * to be executed when createdOnTemplate is called.  All attached behaviors are notified through
	 * dyCreatedOnTemplate.
	 *
	 * @param \Prado\TComponent $parent potential parent of this control
	 * @see addParsedObject
	 */
	public function createdOnTemplate($parent)
	{
		$parent = $this->callBehaviorsFilter('dyCreatedOnTemplate', $parent);
		$parent->addParsedObject($this);
	}

	/**
	 * Processes an object that is created during parsing template.
	 * The object can be either a component or a static text string.
	 * This method can be overridden to customize the handling of newly created objects in template.
	 * Only framework developers and control developers should use this method.
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyAddParsedObject($object, TCallChain $chain) {
	 *      return $chain-> dyAddParsedObject($object);
	 *  }
	 * ```
	 * to be executed when addParsedObject is called.  All attached behaviors are notified through
	 * dyAddParsedObject.
	 *
	 * @param \Prado\TComponent|string $object text string or component parsed and instantiated in template
	 * @see createdOnTemplate
	 */
	public function addParsedObject($object)
	{
		$this->callBehaviorsMethod('dyAddParsedObject', $return, $object);
	}

	/**
	 *This is the method registered for all instanced objects should a class behavior be added after
	 * the class is instanced.  Only when the class to which the behavior is being added is in this
	 * object's class hierarchy, via {@see getClassHierarchy}, is the behavior added to this instance.
	 * @param mixed $sender the application
	 * @param TClassBehaviorEventParameter $param
	 * @since 3.2.3
	 */
	public function fxAttachClassBehavior($sender, $param)
	{
		if ($this->isa($param->getClass())) {
			if (($behavior = $param->getBehavior()) instanceof IBehavior) {
				$behavior = clone $behavior;
			}
			return $this->attachBehavior($param->getName(), $behavior, $param->getPriority());
		}
	}

	/**
	 *	This is the method registered for all instanced objects should a class behavior be removed after
	 * the class is instanced.  Only when the class to which the behavior is being added is in this
	 * object's class hierarchy, via {@see getClassHierarchy}, is the behavior removed from this instance.
	 * @param mixed $sender the application
	 * @param TClassBehaviorEventParameter $param
	 * @since 3.2.3
	 */
	public function fxDetachClassBehavior($sender, $param)
	{
		if ($this->isa($param->getClass())) {
			return $this->detachBehavior($param->getName(), $param->getPriority());
		}
	}

	/**
	 * instanceBehavior is an internal method that takes a Behavior Object, a class name, or array of
	 * ['class' => 'MyBehavior', 'property1' => 'Value1'...] and creates a Behavior in return. eg.
	 * ```php
	 *		$b = $this->instanceBehavior('MyBehavior');
	 * 		$b = $this->instanceBehavior(['class' => 'MyBehavior', 'property1' => 'Value1']);
	 * 		$b = $this->instanceBehavior(new MyBehavior);
	 * ```
	 * If the behavior is an array, the key IBaseBehavior::CONFIG_KEY is stripped and used to initialize
	 * the behavior.
	 *
	 * @param array|IBaseBehavior|string $behavior string, Behavior, or array of ['class' => 'MyBehavior', 'property1' => 'Value1' ...].
	 * @throws TInvalidDataTypeException if the behavior is not an {@see \Prado\Util\IBaseBehavior}
	 * @return IBaseBehavior&TComponent an instance of $behavior or $behavior itself
	 * @since 4.2.0
	 */
	protected static function instanceBehavior($behavior)
	{
		$config = null;
		$isArray = false;
		$init = false;
		if (is_string($behavior) || (($isArray = is_array($behavior)) && isset($behavior['class']))) {
			if ($isArray && array_key_exists(IBaseBehavior::CONFIG_KEY, $behavior)) {
				$config = $behavior[IBaseBehavior::CONFIG_KEY];
				unset($behavior[IBaseBehavior::CONFIG_KEY]);
			}
			$behavior = Prado::createComponent($behavior);
			$init = true;
		}
		if (!($behavior instanceof IBaseBehavior)) {
			throw new TInvalidDataTypeException('component_not_a_behavior', $behavior::class);
		}
		if (!($behavior instanceof TComponent)) {
			throw new TInvalidDataTypeException('object_not_a_component', $behavior::class);
		}
		if ($init) {
			$behavior->init($config);
		}
		return $behavior;
	}


	/**
	 *	This will add a class behavior to all classes instanced (that are listening) and future newly instanced objects.
	 * This registers the behavior for future instances and pushes the changes to all the instances that are listening as well.
	 * The universal class behaviors are stored in an inverted stack with the latest class behavior being at the first position in the array.
	 * This is done so class behaviors are added last first.
	 * @param string $name name the key of the class behavior
	 * @param object|string $behavior class behavior or name of the object behavior per instance
	 * @param null|array|IBaseBehavior|string $class string of class or class on which to attach this behavior.  Defaults to null which will error
	 *	but more important, if this is on PHP 5.3 it will use Late Static Binding to derive the class
	 * it should extend.
	 * ```php
	 *   TPanel::attachClassBehavior('javascripts', new TJsPanelClassBehavior());
	 *   TApplication::attachClassBehavior('jpegize', \Prado\Util\Behaviors\TJPEGizeAssetBehavior::class, \Prado\Web\TFileAsset::class);
	 * ```
	 * An array is used to initialize values of the behavior. eg. ['class' => '\\MyBehavior', 'property' => 'value'].
	 * @param null|numeric $priority priority of behavior, default: null the default
	 *  priority of the {@see \Prado\Collections\TWeakCallableCollection}  Optional.
	 * @throws TInvalidOperationException if the class behavior is being added to a
	 *  {@see \Prado\TComponent}; due to recursion.
	 * @throws TInvalidOperationException if the class behavior is already defined
	 * @return array|object the behavior if its an IClassBehavior and an array of all
	 * behaviors that have been attached from 'fxAttachClassBehavior' when the Class
	 * Behavior being attached is a per instance IBaseBehavior.
	 * @since 3.2.3
	 */
	public static function attachClassBehavior($name, $behavior, $class = null, $priority = null)
	{
		if (!$class) {
			$class = get_called_class();
		}
		$class = strtolower($class);
		if ($class === strtolower(TComponent::class)) {
			throw new TInvalidOperationException('component_no_tcomponent_class_behaviors');
		}
		if (empty(self::$_um[$class])) {
			self::$_um[$class] = [];
		}
		$name = strtolower($name !== null ? $name : '');
		if (!empty($name) && !is_numeric($name) && isset(self::$_um[$class][$name])) {
			throw new TInvalidOperationException('component_class_behavior_defined', $class, $name);
		}
		$behaviorObject = self::instanceBehavior($behavior);
		$behaviorObject->setName($name);
		$isClassBehavior = $behaviorObject instanceof \Prado\Util\IClassBehavior;
		$param = new TClassBehaviorEventParameter($class, $name, $isClassBehavior ? $behaviorObject : $behavior, $priority);
		if (empty($name) || is_numeric($name)) {
			self::$_um[$class][] = $param;
		} else {
			self::$_um[$class] = [$name => $param] + self::$_um[$class];
		}
		$results = $behaviorObject->raiseEvent('fxAttachClassBehavior', null, $param);
		return $isClassBehavior ? $behaviorObject : $results;
	}

	/**
	 *	This will remove a behavior from a class.  It unregisters it from future instances and
	 * pulls the changes from all the instances that are listening as well.
	 * PHP 5.3 uses Late Static Binding to derive the static class upon which this method is called.
	 * @param ?string $name the key of the class behavior; null names no behavior.
	 * @param string $class class on which to attach this behavior.  Defaults to null.
	 * @param null|false|numeric $priority priority: false is any priority, null is default
	 *		{@see \Prado\Collections\TWeakCallableCollection} priority, and numeric is a specific priority.
	 * @throws TInvalidOperationException if the the class cannot be derived from Late Static Binding and is not
	 * not supplied as a parameter.
	 * @return null|array|object the behavior if its an IClassBehavior and an array of all behaviors
	 * that have been detached from 'fxDetachClassBehavior' when the Class Behavior being
	 * attached is a per instance IBehavior.  Null if no behavior of $name to detach.
	 * @since 3.2.3
	 */
	public static function detachClassBehavior($name, $class = null, $priority = false)
	{
		if (!$class) {
			$class = get_called_class();
		}
		$class = strtolower($class);
		$name = strtolower($name !== null ? $name : '');
		if (empty(self::$_um[$class]) || !isset(self::$_um[$class][$name])) {
			return null;
		}
		$param = self::$_um[$class][$name];
		$behavior = $param->getBehavior();
		$behaviorObject = self::instanceBehavior($behavior);
		$behaviorObject->setName($name);
		$isClassBehavior = $behaviorObject instanceof IClassBehavior;
		unset(self::$_um[$class][$name]);
		if (empty(self::$_um[$class])) {
			unset(self::$_um[$class]);
		}
		$results = $behaviorObject->raiseEvent('fxDetachClassBehavior', null, $param);
		return $isClassBehavior ? $behaviorObject : $results;
	}

	/**
	 * Returns the named behavior object.  If the $behaviorname is not found, but is
	 * an existing class or interface, this will return the first instanceof.
	 * The name 'asa' stands for 'as a'.
	 * @param string $behaviorname the behavior name or the class name of the behavior.
	 * @return ?object the behavior object of name or class, or null if the behavior does not exist
	 * @since 3.2.3
	 */
	public function asa($behaviorname)
	{
		$behaviorname_lower = strtolower($behaviorname);
		if (isset($this->_m[$behaviorname_lower])) {
			return $this->_m[$behaviorname_lower];
		}

		$behaviorname = Prado::usingClass($behaviorname);
		if (is_string($behaviorname) && (class_exists($behaviorname, false) || interface_exists($behaviorname, false)) && $this->_m) {
			foreach ($this->_m->toArray() as $behavior) {
				if ($behavior instanceof $behaviorname) {
					return $behavior;
				}
			}
		}
		return null;
	}

	/**
	 * Returns whether or not the object or any of the behaviors are of a particular class.
	 * The name 'isa' stands for 'is a'.  This first checks if $this is an instanceof the class.
	 * Then it checks if the $class is in the hierarchy, which includes first level traits.
	 * It then checks each Behavior.  If a behavior implements {@see \Prado\Util\IInstanceCheck},
	 * then the behavior can determine what it is an instanceof.  If this behavior function returns true,
	 * then this method returns true.  If the behavior instance checking function returns false,
	 * then no further checking is performed as it is assumed to be correct.
	 *
	 * If the behavior instance check function returns nothing or null or the behavior
	 * doesn't implement the {@see \Prado\Util\IInstanceCheck} interface, then the default instanceof occurs.
	 * The default isa behavior is to check if the behavior is an instanceof the class.
	 *
	 * The behavior {@see \Prado\Util\IInstanceCheck} is to allow a behavior to have the host object
	 * act as a completely different object.
	 *
	 * Static analysis narrows $this to $class when this returns true, the same way
	 * `instanceof` narrows.  The narrowing is carried by the assertion tag below so
	 * it applies to every subject type, including intersection types.
	 *
	 * @template T of object
	 * @param class-string<T>|T $class class or string
	 * @return bool whether or not the object or a behavior is an instance of a particular class
	 * @phpstan-assert-if-true T $this
	 * @since 3.2.3
	 */
	public function isa($class)
	{
		if ($this instanceof $class || in_array(strtolower(is_object($class) ? $class::class : $class), $this->getClassHierarchy(true))) {
			return true;
		}
		if ($this->_m !== null && $this->getBehaviorsEnabled()) {
			foreach ($this->_m->toArray() as $behavior) {
				if (!$behavior->getEnabled()) {
					continue;
				}

				$check = null;
				if (($behavior->isa(\Prado\Util\IInstanceCheck::class)) && $check = $behavior->isinstanceof($class, $this)) {
					return true;
				}
				if ($check === null && ($behavior->isa($class))) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Returns all the behaviors attached to the TComponent.  IBaseBehavior[s] may
	 * be attached but not {@see \Prado\Util\IBaseBehavior::getEnabled Enabled}.
	 * @param ?string $class Filters the result by class, default null for no filter.
	 * @return array The behaviors [optionally filtered] attached to the TComponent.
	 * @since 4.2.2
	 */
	public function getBehaviors(?string $class = null)
	{
		if (isset($this->_m)) {
			if ($class === null) {
				return $this->_m->toArray();
			}
			$class = Prado::usingClass($class);
			if (is_string($class) && (class_exists($class, false) || interface_exists($class, false))) {
				return array_filter($this->_m->toArray(), fn ($b) => $b instanceof $class);
			}
		}
		return [];
	}

	/**
	 * Attaches a list of behaviors to the component.
	 * Each behavior is indexed by its name and should be an instance of
	 * {@see \Prado\Util\IBaseBehavior}, a string specifying the behavior class, or a
	 * {@see \Prado\Util\TClassBehaviorEventParameter}.
	 * @param array $behaviors list of behaviors to be attached to the component
	 * @param bool $cloneIBehavior Should IBehavior be cloned before attaching.
	 *   Default is false.
	 * @since 3.2.3
	 */
	public function attachBehaviors($behaviors, bool $cloneIBehavior = false)
	{
		foreach ($behaviors as $name => $behavior) {
			if ($behavior instanceof TClassBehaviorEventParameter) {
				$paramBehavior = $behavior->getBehavior();
				if ($cloneIBehavior && ($paramBehavior instanceof IBehavior)) {
					$paramBehavior = clone $paramBehavior;
				}
				$this->attachBehavior($behavior->getName(), $paramBehavior, $behavior->getPriority());
			} else {
				if ($cloneIBehavior && ($behavior instanceof IBehavior)) {
					$behavior = clone $behavior;
				}
				$this->attachBehavior($name, $behavior);
			}
		}
	}

	/**
	 * Detaches select behaviors from the component.
	 * Each behavior is indexed by its name and should be an instance of
	 * {@see \Prado\Util\IBaseBehavior}, a string specifying the behavior class, or a
	 * {@see \Prado\Util\TClassBehaviorEventParameter}.
	 * @param array $behaviors list of behaviors to be detached from the component
	 * @since 3.2.3
	 */
	public function detachBehaviors($behaviors)
	{
		if ($this->_m !== null) {
			foreach ($behaviors as $name => $behavior) {
				if ($behavior instanceof TClassBehaviorEventParameter) {
					$this->detachBehavior($behavior->getName(), $behavior->getPriority());
				} else {
					$this->detachBehavior(is_string($behavior) ? $behavior : $name);
				}
			}
		}
	}

	/**
	 * Detaches all behaviors from the component.
	 * @since 3.2.3
	 */
	public function clearBehaviors()
	{
		if ($this->_m !== null) {
			foreach ($this->_m->getKeys() as $name) {
				$this->detachBehavior($name);
			}
			$this->_m = null;
		}
	}

	/**
	 * Attaches a behavior to this component.
	 * This method will create the behavior object based on the given
	 * configuration. After that, the behavior object will be initialized
	 * by calling its {@see \Prado\Util\IBaseBehavior::attach} method.
	 * When `attach` throws, the behavior is unregistered and, if it gained this
	 * component as an owner, detached before the exception propagates.
	 *
	 * Already attached behaviors may implement the function:
	 * ```php
	 *	public function dyAttachBehavior($name,$behavior[, ?TCallChain $chain = null]) {
	 *      if ($chain)
	 *          return $chain->dyDetachBehavior($name, $behavior);
	 *  }
	 * ```
	 * to be executed when attachBehavior is called.  All attached behaviors are notified through
	 * dyAttachBehavior.
	 *
	 * @param null|numeric|string $name the behavior's name. It should uniquely identify this behavior.
	 * @param array|IBaseBehavior|string $behavior the behavior configuration. This is the name of the Behavior Class
	 * instanced by {@see \Prado\Prado::createComponent}, or is a Behavior, or is an array of
	 * ['class'=>'TBehavior' property1='value 1' property2='value2'...] with the class and properties
	 * with values.
	 * @param null|numeric $priority
	 * @return IBaseBehavior the behavior object
	 * @since 3.2.3
	 */
	public function attachBehavior($name, $behavior, $priority = null)
	{
		$name = strtolower($name !== null ? $name : '');
		if ($this->_m && isset($this->_m[$name])) {
			$this->detachBehavior($name);
		}
		$behavior = self::instanceBehavior($behavior);
		if ($this->_m === null) {
			$this->_m = new TPriorityMap();
		}
		if (empty($name) || is_numeric($name)) {
			$name = $this->_m->getNextIntegerKey();
		}
		$this->_m->add($name, $behavior, $priority);
		$this->flushBehaviorMethodCache();
		$behavior->setName($name);
		try {
			$behavior->attach($this);
		} catch (\Throwable $e) {
			$this->_m->remove($name);
			$this->flushBehaviorMethodCache();
			if ($behavior->isOwner($this)) {
				$behavior->detach($this);
			}
			throw $e;
		}
		$this->callBehaviorsMethod('dyAttachBehavior', $return, $name, $behavior);
		return $behavior;
	}

	/**
	 * Detaches a behavior from the component.
	 * The behavior's {@see \Prado\Util\IBaseBehavior::detach} method will be invoked.
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyDetachBehavior($name, $behavior[, ?TCallChain $chain = null]) {
	 *      if ($chain)
	 *          return $chain->dyDetachBehavior($name, $behavior);
	 *  }
	 * ```
	 * to be executed when detachBehavior is called.  All attached behaviors are notified through
	 * dyDetachBehavior.
	 *
	 * @param ?string $name the behavior's name. It uniquely identifies the behavior; null names no behavior.
	 * @param false|numeric $priority the behavior's priority. This defaults to false, which is any priority.
	 * @return null|IBaseBehavior the detached behavior. Null if the behavior does not exist.
	 * @since 3.2.3
	 */
	public function detachBehavior($name, $priority = false)
	{
		$name = strtolower($name !== null ? $name : '');
		if ($this->_m != null && ($behavior = $this->_m->itemAt($name, $priority))) {
			$this->callBehaviorsMethod('dyDetachBehavior', $return, $name, $behavior);
			$behavior->detach($this);
			$this->_m->remove($name, $priority);
			$this->flushBehaviorMethodCache();
			return $behavior;
		}
		return null;
	}

	/**
	 * Enables all behaviors attached to this component independent of the behaviors
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyEnableBehaviors([?TCallChain $chain = null]) {
	 *      if ($chain)
	 *          return $chain->dyEnableBehaviors();
	 *  }
	 * ```
	 * to be executed when enableBehaviors is called.  All attached behaviors are notified through
	 * dyEnableBehaviors.
	 * @since 3.2.3
	 */
	public function enableBehaviors()
	{
		if (!$this->getBehaviorsEnabled()) {
			$this->_behaviorsenabled = true;
			$this->callBehaviorsMethod('dyEnableBehaviors', $return);
		}
	}

	/**
	 * Disables all behaviors attached to this component independent of the behaviors
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyDisableBehaviors([?TCallChain $chain = null]) {
	 *      if ($chain)
	 *          return $chain->dyDisableBehaviors();
	 *  }
	 * ```
	 * to be executed when disableBehaviors is called.  All attached behaviors are notified through
	 * dyDisableBehaviors.
	 * @since 3.2.3
	 */
	public function disableBehaviors()
	{
		if ($this->getBehaviorsEnabled()) {
			$callchain = $this->getCallChain('dyDisableBehaviors');
			$this->_behaviorsenabled = false;
			if ($callchain) { // normal dynamic events won't work because behaviors are disabled.
				$callchain->call();
			}
		}
	}


	/**
	 * Returns if all the behaviors are turned on or off for the object.
	 * @return bool whether or not all behaviors are enabled (true) or not (false)
	 * @since 3.2.3
	 */
	public function getBehaviorsEnabled()
	{
		return $this->_behaviorsenabled;
	}

	/**
	 * Enables an attached object behavior.  This cannot enable or disable whole class behaviors.
	 * A behavior is only effective when it is enabled.
	 * A behavior is enabled when first attached.
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyEnableBehavior($name, $behavior[, ?TCallChain $chain = null]) {
	 *      if ($chain)
	 *          return $chain->dyEnableBehavior($name, $behavior);
	 *  }
	 * ```
	 * to be executed when enableBehavior is called.  All attached behaviors are notified through
	 * dyEnableBehavior.
	 *
	 * @param ?string $name the behavior's name. It uniquely identifies the behavior; null names no behavior.
	 * @return bool Was the behavior found and enabled.
	 * @since 3.2.3
	 */
	public function enableBehavior($name): bool
	{
		$name = strtolower($name !== null ? $name : '');
		if ($this->_m != null && isset($this->_m[$name])) {
			$behavior = $this->_m[$name];
			if ($behavior->getEnabled() === false) {
				$behavior->setEnabled(true);
				$this->callBehaviorsMethod('dyEnableBehavior', $return, $name, $behavior);
			}
			return true;
		}
		return false;
	}

	/**
	 * Disables an attached behavior.  This cannot enable or disable whole class behaviors.
	 * A behavior is only effective when it is enabled.
	 *
	 * Behaviors may implement the function:
	 * ```php
	 *	public function dyDisableBehavior($name, $behavior[, ?TCallChain $chain = null]) {
	 *      if ($chain)
	 *          return $chain->dyDisableBehavior($name, $behavior);
	 *  }
	 * ```
	 * to be executed when disableBehavior is called.  All attached behaviors are notified through
	 * dyDisableBehavior.
	 *
	 * @param ?string $name the behavior's name. It uniquely identifies the behavior; null names no behavior.
	 * @return bool Was the behavior found and disabled.
	 * @since 3.2.3
	 */
	public function disableBehavior($name): bool
	{
		$name = strtolower($name !== null ? $name : '');
		if ($this->_m != null && isset($this->_m[$name])) {
			$behavior = $this->_m[$name];
			if ($behavior->getEnabled() === true) {
				$behavior->setEnabled(false);
				$this->callBehaviorsMethod('dyDisableBehavior', $return, $name, $behavior);
			}
			return true;
		}
		return false;
	}

	/**
	 * Returns an array with the names of all variables of that object that should be serialized.
	 * Do not call this method. This is a PHP magic method that will be called automatically
	 * prior to any serialization.
	 */
	public function __sleep()
	{
		$a = (array) $this;
		$a = array_keys($a);
		$exprops = [];
		$this->_getZappableSleepProps($exprops);
		return array_diff($a, $exprops);
	}

	/**
	 * Returns an array with the names of all variables of this object that should NOT be serialized
	 * because their value is the default one or useless to be cached for the next page loads.
	 * Reimplement in derived classes to add new variables, but remember to  also to call the parent
	 * implementation first.
	 * @param array $exprops by reference
	 */
	protected function _getZappableSleepProps(&$exprops)
	{
		if ($this->getListeningToGlobalEvents() === false) {
			$exprops[] = "\0*\0_listeningenabled";
		}
		if ($this->getBehaviorsEnabled() === true) {
			$exprops[] = "\0*\0_behaviorsenabled";
		}
		$exprops[] = "\0*\0_e";
		$exprops[] = "\0" . __CLASS__ . "\0_bm";
		$exprops[] = "\0" . __CLASS__ . "\0_cm";
		$exprops[] = "\0" . __CLASS__ . "\0_bv";
		if ($this->_m === null) {
			$exprops[] = "\0*\0_m";
		}
	}
}
