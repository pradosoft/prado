<?php

/**
 * TApplicationBehaviorTrait class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado;

use Prado\Exceptions\TConfigurationException;
use Prado\Util\Helpers\TTopologicalSorter;
use Prado\Util\TBehaviorCollection;

/**
 * TApplicationBehaviorTrait holds {@see TApplication}'s configuration-behavior
 * installation surface: turning normalized behavior entries into attached
 * behaviors, resolving an `AttachTo` value to its owner object, and ordering
 * deferred `@behavior` targets. It is mixed into {@see TApplication} and relies
 * on the host's `getMode()`, `getModule()`, and `getService()`.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
trait TApplicationBehaviorTrait
{
	/** @var array<string,TBehaviorCollection> named behavior collections, keyed by logical name. */
	private array $_behaviorCollections = [];

	/**
	 * Returns the named behavior collection, a global accumulator of behavior
	 * definitions a producer replays onto the instances it generates (see
	 * {@see \Prado\Util\TBehaviorCollection}). Configuration contributes to a
	 * collection with the `#name` `AttachTo` sigil; a producer retrieves it by
	 * name and applies it to each object it makes.
	 * @param string $name the collection's logical name.
	 * @param bool $create when `true` (default), lazily creates the collection
	 *   if absent; when `false`, returns `null` for an unknown name.
	 * @return ?TBehaviorCollection the collection, or `null` when absent and
	 *   `$create` is `false`.
	 * @since 4.4.0
	 */
	public function getBehaviorCollection(string $name, bool $create = true): ?TBehaviorCollection
	{
		if (!isset($this->_behaviorCollections[$name]) && $create) {
			$this->_behaviorCollections[$name] = new TBehaviorCollection($name, $this);
		}
		return $this->_behaviorCollections[$name] ?? null;
	}

	/**
	 * Applies the named behavior collection to `$component`, a convenience for a
	 * producer that generates instances. Does nothing when the collection is
	 * absent or empty.
	 * @param string $name the collection's logical name.
	 * @param \Prado\TComponent $component the target to receive the behaviors.
	 * @return \Prado\TComponent the same target, for chaining.
	 * @since 4.4.0
	 */
	public function applyBehaviorCollection(string $name, $component)
	{
		$this->getBehaviorCollection($name, false)?->applyTo($component);
		return $component;
	}

	/**
	 * {@see Prado::using()}s the namespace directories that resolve bundled
	 * behaviors by short class name (e.g. `TParameterizeBehavior`). Override to
	 * add directories, calling `parent::` first.
	 * @since 4.4.0
	 */
	protected function registerBehaviorNamespaces(): void
	{
		Prado::using('Prado\Util\Behaviors\*');
	}

	/**
	 * Attaches a list of normalized behavior entries (schema per
	 * {@see \Prado\Util\TBehaviorsModule}: lowercase `class`/`name`/`priority`/
	 * `attachto`/`attachtoclass` plus behavior properties).
	 *
	 * The target an entry attaches to:
	 * - `attachtoclass` set → the class, via {@see TComponent::attachClassBehavior()};
	 * - `attachto` set → resolved by {@see getBehaviorOwner()} (root locator plus
	 *   `.property` / `@behavior` hops; see that method for the grammar);
	 * - `attachto` unset → `$context` itself.
	 *
	 * An `attachto` containing an `@behavior` hop is deferred to the end of this
	 * call so it may reference a behavior attached by a later entry in the same
	 * list. `service`/`service:id` roots resolve only once a service has started,
	 * so they are usable from service-level configuration; from application- or
	 * module-level configuration (applied before any service runs) they throw.
	 *
	 * Whether an entry attaches at all, by its `attach` key (normalized `?bool`
	 * from {@see TApplicationConfiguration::normalizeAttach()}):
	 * - `true` or key absent → attaches;
	 * - `false` → skips;
	 * - `null` (the `"Debug"` form) → attaches only in {@see TApplicationMode::Debug}.
	 *
	 * @param array $entries normalized behavior entries.
	 * @param \Prado\TComponent $context implicit owner for entries with no explicit target.
	 * @since 4.4.0
	 */
	public function installBehaviors(array $entries, $context): void
	{
		if ($entries) {
			$this->registerBehaviorNamespaces();
		}
		// Targets with a `@behavior` hop are deferred to the end of this call so
		// they may reference behaviors attached by later entries in the same list.
		$deferred = [];
		foreach ($entries as $properties) {
			if (array_key_exists('attach', $properties)) {
				$attach = $properties['attach'];
				unset($properties['attach']);
				if (!($attach ?? $this->getMode() === TApplicationMode::Debug)) {
					continue;
				}
			}
			$name = $properties['name'] ?? null;
			$priority = $properties['priority'] ?? null;
			$attachTo = $properties['attachto'] ?? null;
			$attachToClass = $properties['attachtoclass'] ?? null;
			unset($properties['name'], $properties['priority'], $properties['attachto'], $properties['attachtoclass']);
			if (empty($name) || is_numeric($name)) {
				$name = null;
			}
			if ($attachTo !== null && $attachToClass !== null) {
				throw new TConfigurationException('behaviormodule_attachto_and_class_only_one');
			}
			if ($attachToClass !== null) {
				if (isset($properties['behaviors'])) {
					throw new TConfigurationException('behaviormodule_attachtoclass_no_nested', $attachToClass);
				}
				TComponent::attachClassBehavior($name, $properties, $attachToClass, $priority);
				continue;
			}
			// A `@behavior` hop defers to the end of this call so it may reference a
			// behavior attached by a later entry — unless the target is a producer
			// bucket (`#name`/`Page`), whose hops resolve per produced instance and
			// so accumulate immediately into the collection.
			if ($attachTo !== null && strpos($attachTo, '@') !== false && $this->parseBucketTarget($attachTo) === null) {
				$deferred[] = [$name, $properties, $priority, $attachTo];
				continue;
			}
			$this->attachConfiguredBehavior($name, $properties, $priority, $attachTo, $context);
		}
		foreach (static::sortBehaviorDependencies($deferred) as [$name, $properties, $priority, $attachTo]) {
			$this->attachConfiguredBehavior($name, $properties, $priority, $attachTo, $context);
		}
	}

	/**
	 * Resolves `$attachTo` via {@see getBehaviorOwner()} and attaches the
	 * behavior to the resolved owner, throwing when the owner cannot be resolved.
	 * @param ?string $name behavior name.
	 * @param array $properties behavior properties.
	 * @param mixed $priority behavior priority.
	 * @param ?string $attachTo the `AttachTo` value.
	 * @param \Prado\TComponent $context implicit owner for an empty target.
	 * @since 4.4.0
	 */
	private function attachConfiguredBehavior(?string $name, array $properties, $priority, ?string $attachTo, $context): void
	{
		// Nested `behaviors` attach to this behavior (context = the behavior) once
		// it exists; pull them aside so they are not applied as behavior properties.
		$children = $properties['behaviors'] ?? null;
		unset($properties['behaviors']);
		// A producer bucket (`#name`/`Page`) accumulates the definition with its
		// hop suffix and child subtree; the producer navigates the suffix and
		// installs the children per produced instance.
		if (($bucket = $this->parseBucketTarget($attachTo)) !== null) {
			$this->getBehaviorCollection($bucket[0])->attachBehaviorTo($bucket[1], $name, $properties, $priority, $children);
			return;
		}
		$owner = $this->getBehaviorOwner($attachTo, $context);
		if (!$owner) {
			throw new TConfigurationException('behaviormodule_behaviorowner_required', $attachTo ?? '(context)');
		}
		$instance = $owner->attachBehavior($name, $properties, $priority);
		if (is_array($children) && $children && $instance instanceof TComponent) {
			$this->installBehaviors($children, $instance);
		}
	}

	/**
	 * Attaches a behavior to an already-resolved owner and installs its nested
	 * `behaviors` with the new behavior instance as their context. Shared with
	 * {@see \Prado\Util\TBehaviorsModule}, whose deferred flushes resolve the owner
	 * themselves.
	 * @param object $owner the resolved owner.
	 * @param ?string $name the behavior name.
	 * @param array $properties the behavior properties, optionally with a nested
	 *   `behaviors` list (extracted before attachment).
	 * @param mixed $priority the behavior priority.
	 * @return mixed the attached behavior instance.
	 * @since 4.4.0
	 */
	public function attachBehaviorWithChildren($owner, ?string $name, array $properties, $priority)
	{
		$children = $properties['behaviors'] ?? null;
		unset($properties['behaviors']);
		$instance = $owner->attachBehavior($name, $properties, $priority);
		if (is_array($children) && $children && $instance instanceof TComponent) {
			$this->installBehaviors($children, $instance);
		}
		return $instance;
	}

	/**
	 * Classifies an `AttachTo` value as a producer-bucket target. A bucket root is
	 * `#name` or the `Page` alias (case-insensitive), optionally followed by a
	 * `.`/`@` hop suffix that resolves per produced instance.
	 * @param ?string $attachTo the `AttachTo` value.
	 * @return ?array{0:string,1:string} `[collectionName, hopSuffix]` for a bucket
	 *   target (suffix `''` when none), or `null` when the target is not a bucket.
	 * @since 4.4.0
	 */
	public function parseBucketTarget(?string $attachTo): ?array
	{
		if ($attachTo === null || $attachTo === '') {
			return null;
		}
		$rootLen = strcspn($attachTo, '.@');
		$suffix = substr($attachTo, $rootLen);
		if ($attachTo[0] === '#') {
			$name = substr($attachTo, 1, $rootLen - 1);
			return ($name === '') ? null : [$name, $suffix];
		}
		if (strcasecmp(substr($attachTo, 0, $rootLen), 'page') === 0) {
			return ['page', $suffix];
		}
		return null;
	}

	/**
	 * Resolves an `AttachTo` value to the object that receives the behavior.
	 * Shared by {@see installBehaviors()} and {@see \Prado\Util\TBehaviorsModule}.
	 *
	 * A bare bucket root (`#name`, or the `Page` alias) resolves to its
	 * {@see TBehaviorCollection} from {@see getBehaviorCollection()}, so the entry
	 * accumulates for a producer to replay onto the instances it generates rather
	 * than attaching to a live object. `Page` is the alias for the `#page`
	 * collection, whose producer is {@see \Prado\Web\Services\TPageService}. A
	 * bucket root with a hop suffix (`#name@behavior`, `Page.object@b`) has no
	 * single owner — the suffix resolves per produced instance — so this returns
	 * `null` and the collection path ({@see attachConfiguredBehavior()}) stores the
	 * suffix on the definition for {@see TBehaviorCollection::applyTo()} to walk.
	 *
	 * Otherwise the value is a root locator followed by zero or more `.`/`@` hops:
	 * `<root> ( ".property" | "@behavior" )*`. The root is resolved, then each
	 * hop is applied left to right:
	 * - `.property` → {@see TComponent::getSubProperty()} on the current object;
	 * - `@behavior` → {@see TComponent::asa()} on the current object (the `@`
	 *   marks a behavior, distinct from a `.` subproperty).
	 *
	 * Roots: `null` or empty → `$context`; `application` → this application;
	 * `service` / `service:id` → the running service; `module:id` → the module;
	 * any other token → a subproperty of `$context`.
	 *
	 * Example: `application.thememanager@aThemeBehavior` resolves the
	 * application's `thememanager` subproperty, then its `aThemeBehavior`
	 * behavior. `page` (from a module) is resolved by
	 * {@see \Prado\Util\TBehaviorsModule}.
	 * @param ?string $attachTo the `AttachTo` value.
	 * @param \Prado\TComponent $context the implicit owner for an empty root.
	 * @return ?object the resolved owner, or `null` when any segment fails.
	 * @since 4.4.0
	 */
	public function getBehaviorOwner(?string $attachTo, $context)
	{
		if ($attachTo === null || $attachTo === '') {
			return $context;
		}
		// A bucket root (`#name`/`Page`) resolves to its collection only as a bare
		// root. With a hop suffix it has no single owner — the suffix resolves per
		// produced instance — so the collection path ({@see attachConfiguredBehavior()})
		// handles it instead, and this returns null.
		if (($bucket = $this->parseBucketTarget($attachTo)) !== null) {
			return ($bucket[1] === '') ? $this->getBehaviorCollection($bucket[0]) : null;
		}
		if ($attachTo[0] === '#') {
			return null; // a `#` sigil with no collection name is not an owner
		}
		$rootLen = strcspn($attachTo, '.@');
		$obj = $this->resolveBehaviorRoot(substr($attachTo, 0, $rootLen), $context);
		return TBehaviorCollection::walkHops($obj, substr($attachTo, $rootLen));
	}

	/**
	 * Resolves the root locator of an `AttachTo` value (the part before any
	 * `.`/`@` hop); see {@see getBehaviorOwner()} for the full grammar.
	 * @param string $root the root locator token.
	 * @param \Prado\TComponent $context the implicit owner for an empty root.
	 * @return ?object the resolved root object, or `null`.
	 * @since 4.4.0
	 */
	protected function resolveBehaviorRoot(string $root, $context)
	{
		if ($root === '') {
			return $context;
		}
		if (strcasecmp($root, 'application') === 0) {
			return $this;
		}
		if (strcasecmp($root, 'service') === 0) {
			return $this->getService();
		}
		if (strncasecmp($root, 'module:', 7) === 0) {
			return $this->getModule(trim(substr($root, 7)));
		}
		if (strncasecmp($root, 'service:', 8) === 0) {
			$service = $this->getService();
			return ($service !== null && $service->getID() === trim(substr($root, 8))) ? $service : null;
		}
		return $context->getSubProperty($root);
	}

	/**
	 * Orders deferred behavior entries so each `@behavior` target is attached
	 * after the entry that produces it. Each entry is
	 * `[name, properties, priority, attachTo]`. An entry that attaches `name`
	 * onto `attachTo` makes the path `attachTo@name` resolvable; another entry
	 * whose `attachTo` equals that path depends on it. The dependency graph is
	 * sorted with {@see \Prado\Util\Helpers\TTopologicalSorter}; entries with no
	 * inter-dependency keep their original order.
	 * @param array $deferred the deferred behavior entries.
	 * @throws TConfigurationException when the `@behavior` dependencies form a cycle.
	 * @return array the entries in dependency order.
	 * @since 4.4.0
	 */
	public static function sortBehaviorDependencies(array $deferred): array
	{
		if (count($deferred) <= 1) {
			return $deferred;
		}
		// Map each entry's produced path (attachTo@name) to its node id.
		$producers = [];
		foreach ($deferred as $i => [$name, , , $attachTo]) {
			if ($name !== null && $name !== '') {
				$producers[$attachTo . '@' . $name] = (string) $i;
			}
		}
		// Edge i -> producer(i.attachTo): entry i depends on whatever makes its
		// attach path resolvable, when that producer is itself deferred.
		$graph = [];
		foreach ($deferred as $i => [, , , $attachTo]) {
			$id = (string) $i;
			$graph[$id] = (isset($producers[$attachTo]) && $producers[$attachTo] !== $id)
				? [$producers[$attachTo]]
				: [];
		}
		$sorted = TTopologicalSorter::sort($graph);
		if ($sorted === null) {
			throw new TConfigurationException(
				'behaviormodule_behavior_dependency_cycle',
				implode(' -> ', TTopologicalSorter::findCycle($graph))
			);
		}
		return array_map(fn (string $id) => $deferred[(int) $id], $sorted);
	}
}
