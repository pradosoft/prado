<?php

/**
 * TBehaviorCollection class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Util;

use Prado\TComponent;

/**
 * TBehaviorCollection class
 *
 * TBehaviorCollection is a named, application-global accumulator of behavior
 * *definitions* that a producer applies to the instances it generates. A
 * definition is a behavior configuration (`['class' => ..., property => value]`
 * array, a class name, or a behavior instance) plus an optional name and
 * priority. Unlike {@see TComponent::attachBehavior()}, which attaches one
 * behavior to one live object, a collection stores definitions and replays them
 * onto many targets on demand via {@see applyTo()}.
 *
 * Definitions are stored, never instanced, until {@see applyTo()} runs. Each
 * call to {@see applyTo()} re-instances every definition on the target, so each
 * target receives its own fresh behavior objects. Pass behavior configurations
 * (arrays or class names), not shared behavior instances; a shared instance
 * cannot attach to more than one owner.
 *
 * Configuration contributes to a collection by targeting it with the `#name`
 * `AttachTo` sigil (resolved by {@see \Prado\TApplicationBehaviorTrait::getBehaviorOwner()}),
 * which routes each entry's {@see attachBehavior()} call into the collection. A
 * producer retrieves the collection by name from the application and applies it:
 * ```php
 * $this->getApplication()->getBehaviorCollection('assets')?->applyTo($asset);
 * ```
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TBehaviorCollection extends TComponent
{
	/** @var string the collection's logical name. */
	private string $_name;

	/** @var ?object the installer (the application) used to attach nested child behaviors. */
	private $_installer;

	/** @var array<int,array{name:null|int|string,behavior:array|IBaseBehavior|string,priority:null|float|int,attachto:string,children:?array}> the stored behavior definitions, in contribution order. */
	private array $_definitions = [];

	/**
	 * @param string $name the collection's logical name.
	 * @param ?object $installer the application that installs nested child behaviors
	 *   onto each produced instance (see {@see \Prado\TApplicationBehaviorTrait::installBehaviors()}).
	 */
	public function __construct(string $name = '', $installer = null)
	{
		$this->_name = $name;
		$this->_installer = $installer;
		parent::__construct();
	}

	/**
	 * @return string the collection's logical name.
	 */
	public function getName(): string
	{
		return $this->_name;
	}

	/**
	 * Records a behavior definition in the collection rather than attaching it.
	 * The definition is replayed onto each target by {@see applyTo()}. This
	 * overrides {@see TComponent::attachBehavior()} so the unified configuration
	 * path (an `AttachTo` of `#name`) accumulates into the collection through the
	 * same call it uses for live objects.
	 * @param null|numeric|string $name the behavior name; uniquely identifies the
	 *   behavior on each target.
	 * @param array|IBaseBehavior|string $behavior the behavior configuration: a
	 *   `['class' => ..., property => value]` array, a class name, or an instance.
	 * @param null|numeric $priority the behavior priority applied on each target.
	 * @return $this the collection, for chaining.
	 */
	public function attachBehavior($name, $behavior, $priority = null)
	{
		return $this->attachBehaviorTo('', $name, $behavior, $priority);
	}

	/**
	 * Records a behavior definition with a hop suffix to navigate from each
	 * produced instance before attaching. The suffix is the `.`/`@` tail of an
	 * `AttachTo` value after the `#name`/`Page` bucket root: `.property` walks a
	 * subproperty and `@behavior` walks an attached behavior, applied left to
	 * right by {@see applyTo()} on each target. An empty suffix attaches to the
	 * target itself.
	 * @param string $attachTo the hop suffix (e.g. `@cacheBuster`, `.headers@gzip`),
	 *   or `''` to attach to the produced instance directly.
	 * @param null|numeric|string $name the behavior name.
	 * @param array|IBaseBehavior|string $behavior the behavior configuration.
	 * @param null|numeric $priority the behavior priority applied on each target.
	 * @param ?array $children normalized nested behavior entries installed onto the
	 *   attached behavior (context = the behavior) on each produced instance.
	 * @return $this the collection, for chaining.
	 */
	public function attachBehaviorTo(string $attachTo, $name, $behavior, $priority = null, ?array $children = null)
	{
		$this->_definitions[] = ['name' => $name, 'behavior' => $behavior, 'priority' => $priority, 'attachto' => $attachTo, 'children' => $children];
		return $this;
	}

	/**
	 * Replays every stored definition onto `$component`, attaching a fresh
	 * behavior instance for each in contribution order. A definition with a hop
	 * suffix attaches to the object {@see walkHops()} reaches from `$component`;
	 * a definition whose suffix fails to resolve (a missing subproperty or
	 * behavior on this instance) is skipped. The target's own priority map governs
	 * execution order; contribution order governs name-collision resolution (a
	 * later definition with the same name replaces an earlier one).
	 * @param TComponent $component the target to receive the behaviors.
	 * @return TComponent the same target, for chaining.
	 */
	public function applyTo(TComponent $component): TComponent
	{
		foreach ($this->_definitions as $def) {
			$owner = self::walkHops($component, $def['attachto']);
			if ($owner instanceof TComponent) {
				$instance = $owner->attachBehavior($def['name'], $def['behavior'], $def['priority']);
				if (!empty($def['children']) && $this->_installer !== null && $instance instanceof TComponent) {
					$this->_installer->installBehaviors($def['children'], $instance);
				}
			}
		}
		return $component;
	}

	/**
	 * Walks a `.`/`@` hop suffix from a starting object. Each `.property` hop
	 * applies {@see TComponent::getSubProperty()} and each `@behavior` hop applies
	 * {@see TComponent::asa()}, left to right. Shared by {@see applyTo()} and
	 * {@see \Prado\TApplicationBehaviorTrait::getBehaviorOwner()}.
	 * @param mixed $obj the starting object.
	 * @param string $hops the hop suffix beginning with `.` or `@`, or `''`.
	 * @return ?object the reached object, `$obj` for an empty suffix, or `null`
	 *   when a hop reaches a non-component before the suffix is consumed.
	 * @since 4.4.0
	 */
	public static function walkHops($obj, string $hops)
	{
		$pos = 0;
		$len = strlen($hops);
		while ($pos < $len && $obj instanceof TComponent) {
			$op = $hops[$pos];
			$segLen = strcspn(substr($hops, $pos + 1), '.@');
			$seg = substr($hops, $pos + 1, $segLen);
			$obj = ($op === '@') ? $obj->asa($seg) : $obj->getSubProperty($seg);
			$pos += 1 + $segLen;
		}
		return ($pos >= $len) ? $obj : null;
	}

	/**
	 * @return array<int,array{name:null|int|string,behavior:array|IBaseBehavior|string,priority:null|float|int,attachto:string}> the stored behavior definitions, in contribution order.
	 */
	public function getBehaviorDefinitions(): array
	{
		return $this->_definitions;
	}

	/**
	 * @return int the number of stored behavior definitions.
	 */
	public function getCount(): int
	{
		return count($this->_definitions);
	}

	/**
	 * Removes all stored definitions, leaving the collection empty.
	 */
	public function clear(): void
	{
		$this->_definitions = [];
	}
}
