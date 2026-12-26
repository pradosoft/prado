<?php

/**
 * TBehaviorsModule class
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Util;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\TApplication;
use Prado\TApplicationConfiguration;
use Prado\TComponent;
use Prado\Xml\TXmlDocument;
use Prado\Xml\TXmlElement;

/**
 * TBehaviorsModule class
 *
 * TBehaviorsModule loads and attaches {@see \Prado\Util\IBaseBehavior behaviors}
 * declared in its module configuration. A single module instance can target
 * any mix of: the {@see \Prado\TApplication}, an individual module by id, a
 * `TPage` (via {@see \Prado\Web\Services\TPageService}), an entire class
 * hierarchy via {@see \Prado\TComponent::attachClassBehavior()}, an already-loaded
 * behavior (stacking behaviors on behaviors), or any reachable subproperty.
 *
 * ### XML configuration
 *
 * ```xml
 * <modules>
 * <module id="behaviors" class="Prado\Util\TBehaviorsModule" AdditionalBehaviors="<%$ExtraBehaviors%>">
 *   <!-- Class behavior: attached to every instance of TPage now and in the future. -->
 *   <behavior Name="pageTheme"        Class="Prado\Util\Behaviors\TParameterizeBehavior"
 *             AttachToClass="Prado\Web\UI\TPage" Priority="10"
 *             Parameter="ThemeName" Property="Theme"/>
 *
 *   <!-- Application behavior: attached to the TApplication singleton. -->
 *   <behavior Name="timezone"         Class="Prado\Util\Behaviors\TTimeZoneParameterBehavior"
 *             AttachTo="Application"
 *             TimeZone="America/New_York" TimeZoneParameter="prop:TimeZone"/>
 *
 *   <!-- Module behavior: attached to the module registered with id="page". -->
 *   <behavior Name="pageMod"          Class="MyPageServiceBehavior"
 *             AttachTo="Module:page"
 *             SomeProperty="value"/>
 *
 *   <!-- Page behavior: accumulates in the #page collection; TPageService replays it onto each TPage. -->
 *   <behavior Name="pageTitle"        Class="Prado\Util\Behaviors\TParameterizeBehavior"
 *             AttachTo="#page"
 *             Parameter="PageTitle" Property="Title" Localize="true"/>
 *
 *   <!-- Stacked behavior: attached to the "timezone" behavior above via the
 *        `@` (asa) hop on the Application root. -->
 *   <behavior Name="timezoneAudit"    Class="MyAuditBehavior"
 *             AttachTo="Application@timezone"/>
 *
 *   <!-- Subproperty target: AttachTo is resolved via TComponent::getSubProperty() on this module. -->
 *   <behavior Name="requestLog"       Class="MyRequestLogBehavior"
 *             AttachTo="Application.Request"/>
 *
 *   <!-- Behavior set: the wrapper's Attach *caps* every descendant on the
 *        ordering false < Debug < true (see "<behaviors> wrapper" below).
 *        Here `dumper`'s Attach="true" is demoted to Debug by the wrapper, so
 *        both behaviors attach only when the application runs in
 *        TApplicationMode::Debug. Wrappers may nest; the cap accumulates. -->
 *   <behaviors Attach="Debug">
 *     <behavior Name="profiler"       Class="MyProfilerBehavior" AttachTo="Application"/>
 *     <behavior Name="dumper"         Class="MyDumperBehavior"   AttachTo="Application" Attach="true"/>
 *     <!-- Nested set turned off entirely: false caps its children to false. -->
 *     <behaviors Attach="false">
 *       <behavior Name="trace"        Class="MyTraceBehavior"    AttachTo="Application"/>
 *     </behaviors>
 *   </behaviors>
 * </module>
 * </modules>
 * ```
 *
 * ### PHP configuration
 *
 * Equivalent shape under PHP-array configuration. Keys are case-insensitive;
 * the inner `properties` sub-key is optional and lets behavior properties be
 * separated from the framework's reserved keys.
 *
 * ```php
 * 'behaviors' => [
 *   'class' => Prado\Util\TBehaviorsModule::class,
 *   'AdditionalBehaviors' => '<%$ExtraBehaviors%>',
 *   'behaviors' => [
 *     ['name' => 'pageTheme', 'class' => TParameterizeBehavior::class,
 *      'attachtoclass' => Prado\Web\UI\TPage::class, 'priority' => 10,
 *      'properties' => ['Parameter' => 'ThemeName', 'Property' => 'Theme']],
 *
 *     ['name' => 'timezone', 'class' => TTimeZoneParameterBehavior::class,
 *      'attachto' => 'Application',
 *      'TimeZone' => 'America/New_York', 'TimeZoneParameter' => 'prop:TimeZone'],
 *
 *     ['name' => 'pageTitle', 'class' => TParameterizeBehavior::class,
 *      'attachto' => '#page',
 *      'Parameter' => 'PageTitle', 'Property' => 'Title', 'Localize' => true],
 *
 *     // Group form: an entry with a "behaviors" sub-key is a behavior set.
 *     // The group's "attach" caps every contained entry (false < Debug < true);
 *     // here `dumper`'s true is demoted to Debug by the Debug group.
 *     ['attach' => 'Debug', 'behaviors' => [
 *       ['name' => 'profiler', 'class' => 'MyProfilerBehavior', 'attachto' => 'Application'],
 *       ['name' => 'dumper',   'class' => 'MyDumperBehavior',   'attachto' => 'Application',
 *        'attach' => true],  // demoted to Debug by the enclosing group
 *     ]],
 *   ],
 * ],
 * ```
 *
 * ### `<behavior>` attributes
 *
 * | Attribute       | Required | Description |
 * |-----------------|----------|-------------|
 * | `Name`          | optional | Identifier under which the behavior is registered with its owner. Required for a behavior addressed by a `@name` hop, and useful for later lookup. Empty or numeric names are normalized to `null`. |
 * | `Class`         | required | Fully-qualified behavior class. Must implement {@see \Prado\Util\IBaseBehavior}. |
 * | `AttachTo`      | one of   | Instance target: a root locator (`Application`, `Service`, `Service:{ID}`, `Module:{ID}`, `#{collection}`, `Page` (alias for `#page`), or a sub-property of this module) followed by zero or more `.property` (subproperty) and `@behavior` (asa) hops. Resolved by {@see \Prado\TApplication::getBehaviorOwner()}, so a behavior block is portable between this module and the application's own behaviors. A `#{collection}` (or `Page`) target accumulates a behavior definition for a producer to replay; `Service`/`Service:ID` roots and any target with a `@behavior` hop are deferred until their owner exists (see Notes). |
 * | `AttachToClass` | one of   | Class target — passed to {@see \Prado\TComponent::attachClassBehavior()} so the behavior attaches to every instance of the class, current and future. Mutually exclusive with `AttachTo`. |
 * | `Priority`      | optional | Numeric priority within the owner's behavior collection. Lower values run first. |
 * | `Attach`        | optional | Configuration-time gate (tri-state): `true` (default) attaches, `false` skips, `Debug` attaches only when the application runs in {@see \Prado\TApplicationMode::Debug}. An enclosing `<behaviors>` may cap this value (see below). Distinct from the runtime `Enabled` property on the behavior itself. |
 * | *anything else* | —        | Forwarded as initial property values applied to the behavior after construction. |
 *
 * ### `<behaviors>` wrapper
 *
 * A `<behaviors>` wrapper groups `<behavior>` tags under one `Attach`. Wrappers
 * may sit beside bare `<behavior>` siblings and may nest. The wrapper's `Attach`
 * caps each descendant on the ordering `false < Debug < true`: the descendant's
 * effective value is the lower of its own `Attach` and the wrapper's. Nested
 * wrappers apply their caps from the outside in.
 *
 * - wrapper `true` (or absent): descendant keeps its own `Attach`.
 * - wrapper `Debug`: a descendant `true` becomes `Debug`; `Debug` and `false` are unchanged.
 * - wrapper `false`: every descendant becomes `false`.
 *
 * A descendant `Attach="true"` does not override a `Debug` or `false` wrapper.
 * The PHP form uses nested group entries (an entry with a `behaviors` sub-key)
 * and follows the same rule.
 *
 * ### Module properties
 *
 * - **`Attach`** ({@see setAttach}): the module-level `Attach` — the outermost
 *   cap over every behavior the module loads, behaving exactly like an enclosing
 *   `<behaviors>` wrapper (`false` turns the module off, `Debug` demotes `true`
 *   behaviors to `Debug`, `true` (default) caps nothing). Set it on the
 *   `<module>` tag, e.g. `<module class="...TBehaviorsModule" Attach="Debug">`.
 * - **`AdditionalBehaviors`** ({@see setAdditionalBehaviors}): an extra
 *   behavior list loaded on top of the module's own children. Accepts a PHP
 *   array, a serialized array, a JSON array, or a raw XML document — useful
 *   for piping in behaviors from {@see \Prado\Util\Behaviors\TParameterizeBehavior}
 *   parameters, e.g. `AdditionalBehaviors="<%$ExtraBehaviors%>"` in the XML
 *   example above.
 *
 * ### Notes
 *
 * - `#{collection}` behaviors (including `Page`, the alias for `#page`)
 *   accumulate in the application's named {@see \Prado\Util\TBehaviorCollection}
 *   via {@see \Prado\TApplication::getBehaviorCollection()}. The producer replays
 *   the collection onto each instance it generates;
 *   {@see \Prado\Web\Services\TPageService} replays `#page` onto each `TPage` it
 *   runs (before page properties). Under a non-page service the `#page`
 *   collection is never applied.
 * - `Service` and `Service:ID` behaviors are deferred to {@see \Prado\TApplication}'s
 *   `onInitComplete` event, when a service is running. `Service:ID` attaches
 *   only when that id is the running service.
 * - A target with a `@behavior` hop is deferred to the end of this module's
 *   `init()`, so it may address a behavior attached by another entry in the
 *   same config or by an earlier-initialized module (resolved live through the
 *   owner via {@see \Prado\TComponent::asa()}). The deferred set is
 *   topologically ordered by {@see \Prado\TApplication::sortBehaviorDependencies()},
 *   so a `@`-on-`@` chain attaches its targets first regardless of declaration order.
 * - A `<behavior>` may contain nested `<behavior>`/`<behaviors>` children, the
 *   same way `<application>`, `<module>`, and `<service>` do. The children's
 *   context is the parent behavior instance: a child with no `AttachTo` attaches
 *   to the parent, and the nesting may recurse. The parent's target kind governs
 *   when children attach — immediately for a direct owner, at the parent's
 *   deferred flush for `Service`/`@` targets, and per produced instance for a
 *   `#{collection}`/`Page` bucket. `AttachToClass` cannot carry nested children.
 * - Multiple TBehaviorsModule instances can coexist (e.g. one in the
 *   application config, another in `TPageService`). A later module may target a
 *   behavior attached by an earlier one — or by the application — by addressing
 *   its owner, e.g. `AttachTo="Module:cache@stats"` or `AttachTo="Application@audit"`.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.2.0
 */
class TBehaviorsModule extends \Prado\TModule
{
	/**
	 * @var array[] behaviors whose `AttachTo` has a `@behavior` hop, deferred to
	 *   the end of {@see init()}, each `[name, properties, priority, attachTo]`.
	 */
	private $_behaviorBehaviors = [];

	/**
	 * @var array[] behaviors deferred to {@see TApplication}'s `onInitComplete`
	 *   (when a service is running), each `[name, properties, priority, attachTo]`.
	 * @since 4.4.0
	 */
	private $_serviceBehaviors = [];

	/**
	 * @var array|TXmlDocument additional behaviors in a configuration format: array[], serialized php object, json object, string of xml
	 */
	private $_additionalBehaviors = [];

	/**
	 * @var ?bool module-level `Attach` gate (`true` = attach, `false` = skip,
	 *   `null` = attach only in {@see \Prado\TApplicationMode::Debug}).
	 * @since 4.4.0
	 */
	private $_attach = true;

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * @return ?bool the normalized module-level `Attach` gate (`null` = debug-only).
	 * @since 4.4.0
	 */
	public function getAttach(): ?bool
	{
		return $this->_attach;
	}

	/**
	 * Sets the module-level `Attach` — the outermost cap over every behavior the
	 * module loads (its XML/PHP children and {@see getAdditionalBehaviors}). It
	 * caps exactly like an enclosing `<behaviors>` wrapper on the ordering
	 * `false < Debug < true`: `false` turns the whole module off, `Debug` demotes
	 * any `true` behavior to `Debug`, and `true` (the default) caps nothing.
	 * Tri-state value as for a `<behavior>`'s own `Attach`. Distinct from the
	 * runtime `Enabled` property on the behaviors themselves.
	 * @param mixed $value raw `Attach` value (`true`/`false`/`"Debug"`), normalized
	 *   via {@see TApplicationConfiguration::normalizeAttach()}.
	 * @since 4.4.0
	 */
	public function setAttach($value): void
	{
		$this->_attach = TApplicationConfiguration::normalizeAttach($value);
	}

	/**
	 * Initializes the module by loading behaviors. Direct-owner targets attach now;
	 * `#{collection}` targets (including `Page`) accumulate in the application's
	 * named {@see \Prado\Util\TBehaviorCollection} for a producer to replay;
	 * `Service`/`Service:ID` and `@behavior`-hop targets are deferred until their
	 * owner exists.
	 * @param \Prado\Xml\TXmlElement $config configuration for this module, can be null
	 */
	public function init($config)
	{
		// The module-level `Attach` is the outermost cap; when it is an explicit
		// `false` the whole module is off, so skip all work. `Debug`/`true` fold
		// into each behavior's gate inside loadBehaviors() via combineAttach().
		if ($this->getAttach() === false) {
			parent::init($config);
			return;
		}

		\Prado\Prado::using('Prado\Util\Behaviors\*');
		$this->loadBehaviors($config);
		$this->loadBehaviors(['behaviors' => $this->getAdditionalBehaviors()]);

		if (count($this->_serviceBehaviors)) {
			$this->getApplication()->attachEventHandler('onInitComplete', [$this, 'attachServiceBehaviors']);
		}
		$app = $this->getApplication();
		foreach ($app::sortBehaviorDependencies($this->_behaviorBehaviors) as [$name, $properties, $priority, $attachTo]) {
			$owner = $app->getBehaviorOwner($attachTo, $this);
			if (!$owner) {
				throw new TConfigurationException('behaviormodule_behaviorowner_required', $attachTo);
			}
			$app->attachBehaviorWithChildren($owner, $name, $properties, $priority);
		}
		$this->_behaviorBehaviors = [];
		parent::init($config);
	}

	/**
	 * TApplication::onInitComplete handler that attaches the deferred `service`
	 * and `service:id` behaviors, now that a service is running. Resolution uses
	 * the same vocabulary as {@see TApplication::getBehaviorOwner()}.
	 * @param object $sender the object that raised the event.
	 * @param mixed $param parameter of the event.
	 * @throws TConfigurationException when the addressed service is not the one running.
	 * @since 4.4.0
	 */
	public function attachServiceBehaviors($sender, $param)
	{
		$app = $this->getApplication();
		foreach ($app::sortBehaviorDependencies($this->_serviceBehaviors) as [$name, $properties, $priority, $attachTo]) {
			$owner = $app->getBehaviorOwner($attachTo, $this);
			if (!$owner) {
				throw new TConfigurationException('behaviormodule_behaviorowner_required', $attachTo);
			}
			$app->attachBehaviorWithChildren($owner, $name, $properties, $priority);
		}
		$this->_serviceBehaviors = [];
	}

	/**
	 * Loads behaviors and attaches each to its resolved owner. A `#{collection}`
	 * target (including the `Page` alias) accumulates in the application's named
	 * {@see \Prado\Util\TBehaviorCollection} for a producer to replay later.
	 * @param mixed $config XML of PHP representation of the behaviors
	 * @throws \Prado\Exceptions\TConfigurationException if the parameter file format is invalid
	 */
	protected function loadBehaviors($config)
	{
		$isXml = false;
		if ($config instanceof TXmlElement) {
			$isXml = true;
			$config = $this->collectBehaviorsXml($config);
		} elseif (is_array($config)) {
			$config = $this->collectBehaviorsPhp($config['behaviors'] ?? []);
		} elseif (!$config) {
			return;
		}
		$isDebug = $this->getApplication()->getMode() === \Prado\TApplicationMode::Debug;
		$moduleAttach = $this->getAttach();
		$reserved = ['class', 'name', 'attachto', 'attachtoclass', 'priority', 'attach'];
		foreach ($config as [$properties, $hasAttach, $effectiveAttach, $defaultAttachTo]) {
			// `$effectiveAttach` already folds every enclosing group's cap and
			// the entry's own `Attach` (see collectBehaviors*). The module-level
			// `Attach` is the outermost cap, folded in here via combineAttach so
			// a `Debug` module demotes a `true` behavior, etc. Gate before any
			// work: skip when the result resolves false (or `Debug` outside debug).
			$own = $hasAttach ? $effectiveAttach : true;
			if (!(TApplicationConfiguration::combineAttach($moduleAttach, $own) ?? $isDebug)) {
				continue;
			}
			$element = $properties;
			$children = null;
			if ($isXml) {
				// Nested `<behavior>`/`<behaviors>` children attach to this behavior;
				// extract (and remove) them so they are not read as its properties.
				$children = TApplicationConfiguration::extractBehaviorsXml($element);
				$properties = array_change_key_case($element->getAttributes()->toArray());
			} else {
				if (!is_array($properties)) {
					throw new TConfigurationException('behaviormodule_behavior_as_array_required');
				}
				if (isset($properties['behaviors']) && is_array($properties['behaviors'])) {
					$children = TApplicationConfiguration::parseBehaviorsPhp($properties['behaviors']);
					unset($properties['behaviors'], $element['behaviors']);
				}
				if (isset($properties['properties'])) {
					$properties = $properties['properties'];
					unset($element['properties']);
					foreach ($reserved as $key) {
						if (array_key_exists($key, $element)) {
							$properties[$key] = $element[$key];
							unset($element[$key]);
						}
					}
				} else {
					foreach ($reserved as $key) {
						unset($element[$key]);
					}
				}
			}
			$properties[IBaseBehavior::CONFIG_KEY] = $element;
			// `attach` is config-only and already folded into the gate above.
			unset($properties['attach']);
			$name = $properties['name'] ?? null;
			unset($properties['name']);
			if (empty($name) || is_numeric($name)) {
				$name = null;
			}

			$attachTo = $properties['attachto'] ?? null;
			$attachToClass = $properties['attachtoclass'] ?? null;
			unset($properties['attachto']);
			unset($properties['attachtoclass']);
			// An enclosing `<behaviors AttachTo>` supplies the target when the entry
			// sets neither its own `attachto` nor `attachtoclass`.
			if ($attachTo === null && $attachToClass === null && $defaultAttachTo !== null) {
				$attachTo = $defaultAttachTo;
			}
			if ($attachTo === null && $attachToClass === null) {
				throw new TConfigurationException('behaviormodule_attachto_class_required');
			} elseif ($attachTo !== null && $attachToClass !== null) {
				throw new TConfigurationException('behaviormodule_attachto_and_class_only_one');
			}
			$priority = $properties['priority'] ?? null;
			unset($properties['priority']);
			// Carry normalized nested children on the entry so every routing path
			// (immediate, deferred, bucket) installs them with the parent behavior
			// instance as their context.
			if ($children) {
				$properties['behaviors'] = $children;
			}
			$app = $this->getApplication();
			$root = ($attachTo !== null) ? substr($attachTo, 0, strcspn($attachTo, '.@')) : '';
			$serviceRooted = strcasecmp($root, 'service') === 0 || strncasecmp($root, 'service:', 8) === 0;
			if ($attachToClass) {
				if ($children) {
					throw new TConfigurationException('behaviormodule_attachtoclass_no_nested', $attachToClass);
				}
				TComponent::attachClassBehavior($name, $properties, $attachToClass, $priority);
			} elseif (($bucket = $app->parseBucketTarget($attachTo)) !== null) {
				// Producer bucket (`#name`/`Page`): accumulate with its hop suffix
				// and child subtree for the producer to replay per instance. Children
				// travel separately, so keep them out of the behavior config.
				unset($properties['behaviors']);
				$app->getBehaviorCollection($bucket[0])->attachBehaviorTo($bucket[1], $name, $properties, $priority, $children);
			} elseif ($serviceRooted) {
				// Deferred: no service is running until onInitComplete.
				$this->_serviceBehaviors[] = [$name, $properties, $priority, $attachTo];
			} elseif (strpos($attachTo, '@') !== false) {
				// Deferred to end of init(): a `@behavior` hop may target a
				// behavior attached by a later entry or an earlier module.
				$this->_behaviorBehaviors[] = [$name, $properties, $priority, $attachTo];
			} else {
				// Resolved now via TApplication's shared owner vocabulary.
				$owner = $app->getBehaviorOwner($attachTo, $this);
				if (!$owner) {
					throw new TConfigurationException('behaviormodule_behaviorowner_required', $attachTo);
				}
				$app->attachBehaviorWithChildren($owner, $name, $properties, $priority);
			}
		}
	}

	/**
	 * @return array additional behaviors in a list.
	 */
	public function getAdditionalBehaviors()
	{
		return $this->_additionalBehaviors;
	}

	/**
	 * this will take a string that is an array of behaviors that has been
	 * through serialize(), or json array of behaviors.  If one behavior is
	 * set as an array, then it is automatically placed into an array.
	 * @param array[]|string $behaviors additional behaviors
	 */
	public function setAdditionalBehaviors($behaviors)
	{
		if (is_string($behaviors)) {
			if (($b = @unserialize($behaviors)) !== false) {
				$behaviors = $b;
			} elseif (($b = json_decode($behaviors, true)) !== null) {
				$behaviors = $b;
			} else {
				$xmldoc = new TXmlDocument('1.0', 'utf-8');
				$xmldoc->loadFromString($behaviors);
				$behaviors = $xmldoc;
			}
		}
		if (is_array($behaviors) && isset($behaviors['class'])) {
			$behaviors = [$behaviors];
		}
		if (!is_array($behaviors) && !($behaviors instanceof TXmlDocument) && $behaviors !== null) {
			throw new TInvalidDataTypeException('behaviormodule_additional_behaviors_invalid', $behaviors);
		}
		$this->_additionalBehaviors = $behaviors ?? [];
	}

	/**
	 * Flattens this module's XML configuration into an ordered list of
	 * `[element, hasAttach, effectiveAttach]` 3-tuples — one per `<behavior>`.
	 * Bare `<behavior>` tags and `<behaviors>` group wrappers may be intermixed
	 * in any order and wrappers may nest. Each wrapper's `Attach` caps its
	 * descendants via {@see TApplicationConfiguration::combineAttach()} on the
	 * ordering `false < Debug < true`, accumulating inward; `effectiveAttach`
	 * is the fully-folded value, gated per entry at attach time.
	 * @param \Prado\Xml\TXmlElement $config the module configuration element.
	 * @return array[] ordered `[element, hasAttach, effectiveAttach]` 3-tuples.
	 * @since 4.4.0
	 */
	protected function collectBehaviorsXml($config)
	{
		$list = [];
		$this->collectBehaviorsXmlInto($config, false, null, null, $list);
		return $list;
	}

	/**
	 * Recursively walks a `<behavior>`/`<behaviors>` container, folding the
	 * inherited group cap (`$inheritedHas`/`$inheritedAttach`) into each leaf
	 * and inner wrapper via {@see foldAttach()}, and carrying the inherited
	 * default `AttachTo` (`$inheritedAttachTo`) to each leaf — a wrapper's own
	 * `AttachTo` overrides it for its subtree.
	 * @since 4.4.0
	 * @param \Prado\Xml\TXmlElement $container
	 * @param bool $inheritedHas
	 * @param ?bool $inheritedAttach
	 * @param ?string $inheritedAttachTo
	 * @param array $list
	 */
	private function collectBehaviorsXmlInto(
		\Prado\Xml\TXmlElement $container,
		bool $inheritedHas,
		?bool $inheritedAttach,
		?string $inheritedAttachTo,
		array &$list,
	): void {
		foreach ($container->getElements() as $child) {
			$tag = $child->getTagName();
			if ($tag !== 'behavior' && $tag !== 'behaviors') {
				continue;
			}
			$attrs = array_change_key_case($child->getAttributes()->toArray());
			$ownHas = array_key_exists('attach', $attrs);
			$own = $ownHas ? TApplicationConfiguration::normalizeAttach($attrs['attach']) : null;
			[$has, $attach] = self::foldAttach($inheritedHas, $inheritedAttach, $ownHas, $own);
			if ($tag === 'behavior') {
				$list[] = [$child, $has, $attach, $inheritedAttachTo];
			} else {
				$attachTo = array_key_exists('attachto', $attrs) ? $attrs['attachto'] : $inheritedAttachTo;
				$this->collectBehaviorsXmlInto($child, $has, $attach, $attachTo, $list);
			}
		}
	}

	/**
	 * Flattens a PHP behaviors list into an ordered list of
	 * `[entry, hasAttach, effectiveAttach]` 3-tuples — one per leaf entry.
	 * A group entry (an array with a `behaviors` sub-key) may nest to any
	 * depth; its `attach` caps descendants via
	 * {@see TApplicationConfiguration::combineAttach()} on the ordering
	 * `false < Debug < true`, accumulating inward. `effectiveAttach` is the
	 * fully-folded value, gated per entry at attach time.
	 * @param array $behaviors flat or grouped PHP behaviors list.
	 * @return array[] ordered `[entry, hasAttach, effectiveAttach]` 3-tuples.
	 * @since 4.4.0
	 */
	protected function collectBehaviorsPhp($behaviors)
	{
		$list = [];
		$this->collectBehaviorsPhpInto($behaviors, false, null, null, $list);
		return $list;
	}

	/**
	 * Recursively walks a PHP behaviors list, folding the inherited group cap
	 * (`$inheritedHas`/`$inheritedAttach`) into each leaf and inner group via
	 * {@see foldAttach()}, and carrying the inherited default `AttachTo`
	 * (`$inheritedAttachTo`) to each leaf — a group's own `attachto` overrides it.
	 * @since 4.4.0
	 * @param array $entries
	 * @param bool $inheritedHas
	 * @param ?bool $inheritedAttach
	 * @param ?string $inheritedAttachTo
	 * @param array $list
	 */
	private function collectBehaviorsPhpInto(
		array $entries,
		bool $inheritedHas,
		?bool $inheritedAttach,
		?string $inheritedAttachTo,
		array &$list,
	): void {
		foreach ($entries as $entry) {
			if (!is_array($entry)) {
				throw new TConfigurationException('behaviormodule_behavior_as_array_required');
			}
			$ownHas = array_key_exists('attach', $entry);
			$own = $ownHas ? TApplicationConfiguration::normalizeAttach($entry['attach']) : null;
			[$has, $attach] = self::foldAttach($inheritedHas, $inheritedAttach, $ownHas, $own);
			// An entry with `behaviors` and no `class` is a group wrapper; with a
			// `class` it is a leaf whose `behaviors` are nested children.
			if (!isset($entry['class']) && isset($entry['behaviors']) && is_array($entry['behaviors'])) {
				$attachTo = array_key_exists('attachto', $entry) ? $entry['attachto'] : $inheritedAttachTo;
				$this->collectBehaviorsPhpInto($entry['behaviors'], $has, $attach, $attachTo, $list);
				continue;
			}
			$list[] = [$entry, $has, $attach, $inheritedAttachTo];
		}
	}

	/**
	 * Folds an inherited group cap with a node's own `Attach`, returning
	 * `[hasAttach, effectiveAttach]`. When only one side is present that side
	 * wins; when both are present they are combined via
	 * {@see TApplicationConfiguration::combineAttach()}; when neither is present
	 * the node is unconstrained (`[false, null]`).
	 * @param bool $inheritedHas whether an enclosing group set `Attach`.
	 * @param ?bool $inheritedAttach the enclosing cap (when `$inheritedHas`).
	 * @param bool $ownHas whether this node sets its own `Attach`.
	 * @param ?bool $own this node's normalized `Attach` (when `$ownHas`).
	 * @return array{0: bool, 1: ?bool} `[hasAttach, effectiveAttach]`.
	 * @since 4.4.0
	 */
	private static function foldAttach(bool $inheritedHas, ?bool $inheritedAttach, bool $ownHas, ?bool $own): array
	{
		if (!$inheritedHas) {
			return [$ownHas, $own];
		}
		if (!$ownHas) {
			return [true, $inheritedAttach];
		}
		return [true, TApplicationConfiguration::combineAttach($inheritedAttach, $own)];
	}
}
