<?php

/**
 * TApplicationModuleDependencyTrait class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado;

use Prado\Exceptions\TConfigurationException;
use Prado\Util\Helpers\TTopologicalSorter;

/**
 * TApplicationModuleDependencyTrait holds {@see TApplication}'s module dependency
 * machinery: collecting each module's declared dependencies (module-level and
 * behavior-level), the application-wide filter hook, and the dependency-ordered
 * (Kahn's) sort. It is mixed into {@see TApplication} and references the host's
 * {@see TApplication::DEP_SORT_CACHE_KEY} sort cache key.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
trait TApplicationModuleDependencyTrait
{
	/**
	 * Sorts a set of pending module entries into initialization order using
	 * Kahn's topological sort algorithm, respecting declared module dependencies.
	 *
	 * Both `$pending` and the return value are arrays of entries with the same
	 * structure — the output is the input reordered so each module appears after
	 * all of its in-batch dependencies:
	 * ```php
	 * [
	 *     'id'     => 'moduleA',   // registration ID
	 *     'module' => $moduleA,    // IModule instance
	 *     'config' => $config,     // configuration element passed to init()
	 * ]
	 * ```
	 *
	 * Dependencies that reference module IDs outside of `$pending` (already
	 * initialized or not present in this configuration batch) are silently
	 * ignored for ordering purposes. {@see resolveModuleDependencies()} checks
	 * them before each module's `init()`.
	 *
	 * `$cache` is a sort-result cache passed by reference, keyed by dependency-graph
	 * fingerprint under {@see TApplication::DEP_SORT_CACHE_KEY}. Passing the same array
	 * across both phase-sort calls within a single configuration run avoids redundant
	 * sorts when the dependency graph is unchanged between phases.
	 *
	 * `$isPreInit` is forwarded to {@see collectModuleDependencies()} and from there
	 * to each module's {@see IModuleDependency::getModuleDependencies()}, allowing
	 * modules to declare different dependencies for the dyPreInit and init() passes.
	 *
	 * @param array  $pending list of pending module entries.
	 * @param array &$cache  sort-result cache, keyed by graph fingerprint.
	 * @param bool $isPreInit `true` when sorting the dyPreInit pass,
	 *   `false` for the init() pass (default).
	 * @throws \Prado\Exceptions\TConfigurationException if a dependency cycle is detected.
	 * @return array the entries of `$pending` in dependency-first order.
	 * @since 4.4.0
	 */
	protected function sortModulesByDependency(array $pending, array &$cache = [], bool $isPreInit = false): array
	{
		if (count($pending) <= 1) {
			return $pending;
		}

		// Build index: id → entry.
		$byId = [];
		foreach ($pending as $entry) {
			$byId[$entry['id']] = $entry;
		}

		// Collect all dependencies for this phase — fully re-evaluated on every call (no caching).
		$moduleRecords = [];
		foreach ($byId as $id => $entry) {
			// $moduleRecords[$id] = ['id' => string, 'module' => IModule, 'deps' => array<depId, array{id:string,required:bool}>].
			$moduleRecords[$id] = $this->collectModuleDependencies($entry['module'], $isPreInit);
		}

		$moduleRecords = $this->filterModuleDependencies($moduleRecords, $pending, $isPreInit);

		// Dependency graph in declaration order (id → in-batch dep ids). Both
		// required and advisory deps influence ordering when they reference an
		// in-batch module; the required flag only governs error handling. Edges
		// to out-of-batch modules are excluded — they are already satisfied or
		// truly external.
		$graph = [];
		foreach ($moduleRecords as $id => $record) {
			$graph[$id] = array_values(array_filter(
				array_keys($record['deps']),
				fn (string $depId) => isset($moduleRecords[$depId])
			));
		}

		// Fingerprint a canonical (key- and edge-sorted) copy so the cache key is
		// order-independent while the sort itself preserves declaration order.
		$canonical = array_map(function (array $deps): array {
			sort($deps);
			return $deps;
		}, $graph);
		ksort($canonical);
		$fingerprint = sha1(serialize($canonical));

		if (isset($cache[self::DEP_SORT_CACHE_KEY][$fingerprint])) {
			return array_map(fn (string $id) => $byId[$id], $cache[self::DEP_SORT_CACHE_KEY][$fingerprint]);
		}

		$sorted = TTopologicalSorter::sort($graph);
		if ($sorted === null) {
			throw new TConfigurationException(
				'application_module_dependency_cycle',
				implode(' -> ', TTopologicalSorter::findCycle($graph))
			);
		}

		$cache[self::DEP_SORT_CACHE_KEY][$fingerprint] = $sorted;
		return array_map(fn (string $id) => $byId[$id], $sorted);
	}

	/**
	 * Collects all dependencies that `$module` declares for the given lifecycle
	 * `$isPreInit`, merging two sources in priority order — module first, then
	 * behaviors — and deduplicating by module ID. When the same ID appears in
	 * both sources, the module-level declaration wins.
	 *
	 * Sources:
	 * 1. {@see IModuleDependency::getModuleDependencies()} on the module itself —
	 *    fully dynamic, re-evaluated on every call. The return value is cast to
	 *    an array, so implementations may return a single string as shorthand.
	 * 2. Any behavior attached to the module that also implements
	 *    {@see IModuleDependency} — fully dynamic, the behavior list is re-scanned
	 *    and each behavior's `getModuleDependencies()` is re-evaluated on every call,
	 *    because behaviors may be attached or detached between initialization phases.
	 *    Behavior return values are cast to array by the same rule.
	 *
	 * {@see IModuleDependency::getModuleDependencies()} may return dependencies in
	 * any of four forms, all of which are normalized to the `deps` map format:
	 *
	 * - **String return** — a bare `$depId` string: cast to an indexed array before
	 *   before processing; the dependency ID is the string value; `required`
	 *   defaults to `true`.
	 * - **Indexed array** — `[$depId]`: a non-empty string value with an integer key;
	 *   the dependency ID is the value; `required` defaults to `true`.
	 * - **Key-value** — `[$depId => $required]`: a non-empty string key is the
	 *   dependency ID; the value is cast to `bool` via
	 *   {@see TPropertyValue::ensureBoolean()} as the `required` flag.
	 * - **Verbose array** — `[['id' => $depId, 'required' => $bool]]`: `'id'` may
	 *   be any value, but entries where `'id'` is `null`, `''`, or not a string are
	 *   silently skipped; `'required'` is optional and defaults to `true`.
	 *
	 * Entries that resolve to a `null`, `false`, `0`, or empty-string dependency ID
	 * are silently skipped. This lets implementations return a fixed-shape array
	 * where a dep ID that is not set or known is represented as `null`.
	 *
	 * Both sources are re-evaluated on every call with no caching.
	 *
	 * Example return value:
	 * ```php
	 * [
	 *     'id'     => 'moduleA',             // the module's registration ID
	 *     'module' => $moduleA,              // the IModule instance
	 *     'deps'   => [                      // keyed by dependency module ID
	 *         'moduleB' => ['id' => 'moduleB', 'required' => true],
	 *         'moduleC' => ['id' => 'moduleC', 'required' => false],
	 *     ],
	 * ]
	 * ```
	 *
	 * Each returned dependency (`deps`) is an associative array with keys:
	 * - `'id'`       (string) — the dependency module ID
	 * - `'required'` (bool)   — `true` if the dependency is mandatory (default),
	 *                           `false` if advisory (influences order when present
	 *                           but raises no error when absent).
	 *
	 * @param IModule $module the module to inspect.
	 * @param bool $isPreInit `true` when collecting for the dyPreInit pass,
	 *   `false` when collecting for the init() pass (default). Passed verbatim to
	 *   {@see IModuleDependency::getModuleDependencies()}.
	 * @return array{id:string,module:IModule,deps:array<string,array{id:string,required:bool}>} record containing the module ID, the module instance, and its dependency map keyed by dep ID.
	 * @since 4.4.0
	 * @see IModuleDependency
	 */
	protected function collectModuleDependencies(IModule $module, bool $isPreInit = false): array
	{
		// Keyed by dep ID so that module-level declarations take priority over
		// behavior-level ones when the same dep ID appears in both sources.
		$ownId = $module->getID();
		$deps = [];

		// Source 1: IModuleDependency on the module itself.
		// Processed first so module-level declarations take priority over behaviors.
		if ($module instanceof IModuleDependency) {
			foreach ((array) ($module->getModuleDependencies($isPreInit) ?? []) as $key => $dep) {
				$required = true;
				if (is_string($key) && $key !== '') {
					$required = TPropertyValue::ensureBoolean($dep);
					$dep = $key;
				} elseif (is_string($dep) && $dep !== '') {
					$key = $dep;
				} elseif (is_array($dep) && is_string($dep['id'] ?? null) && $dep['id'] !== '') {
					$required = TPropertyValue::ensureBoolean($dep['required'] ?? true);
					$key = $dep = $dep['id'];
				} else {
					continue; // no valid dep ID resolved — silently skip
				}
				if ($dep === $ownId) {
					throw new TConfigurationException('application_module_dependency_self_reference', $ownId);
				}
				$deps[$key] = ['id' => $dep, 'required' => $required];
			}
		}

		// Source 2: IModuleDependency behaviors attached to the module.
		// Re-scanned every call — behaviors may be attached or detached between phases.
		// Only adds IDs not already contributed by the module (Source 1 takes priority).
		if ($module instanceof TComponent) {
			foreach ($module->getBehaviors(IModuleDependency::class) as $behavior) {
				foreach ((array) ($behavior->getModuleDependencies($isPreInit) ?? []) as $key => $dep) {
					$required = true;
					if (is_string($key) && $key !== '') {
						$required = TPropertyValue::ensureBoolean($dep);
						$dep = $key;
					} elseif (is_string($dep) && $dep !== '') {
						$key = $dep;
					} elseif (is_array($dep) && is_string($dep['id'] ?? null) && $dep['id'] !== '') {
						$required = TPropertyValue::ensureBoolean($dep['required'] ?? true);
						$key = $dep = $dep['id'];
					} else {
						continue; // no valid dep ID resolved — silently skip
					}
					if ($dep === $ownId) {
						throw new TConfigurationException('application_module_dependency_self_reference', $ownId);
					}
					if (!isset($deps[$key])) {
						$deps[$key] = ['id' => $dep, 'required' => $required];
					}
				}
			}
			$deps = $module->callBehaviorsFilter('dyFilterDependencies', $deps);
		}

		return ['id' => $ownId, 'module' => $module, 'deps' => $deps];
	}

	/**
	 * Filters the complete dependency map for all pending modules after every
	 * module's own sources have been collected. Called once per sort pass, so
	 * implementations can see — and cross-reference — the full set of edges at
	 * once. Subclasses may override this method to inject configuration-sourced
	 * edges or apply global ordering policies. Attached behaviors may implement
	 * {@see dyFilterModuleDependencies()} to participate without subclassing.
	 *
	 * This is the application-level counterpart to
	 * {@see \Prado\TModule::dyFilterDependencies()}, which lets each module's own
	 * behaviors filter its individual dep list before this method is reached.
	 *
	 * The `$moduleRecords` map has the following structure:
	 * ```php
	 * [
	 *     'moduleA' => [
	 *         'id'     => 'moduleA',         // the module's registration ID
	 *         'module' => $moduleA,          // the IModule instance
	 *         'deps'   => [                  // keyed by dependency module ID
	 *             'moduleB' => ['id' => 'moduleB', 'required' => true],
	 *             'moduleC' => ['id' => 'moduleC', 'required' => false],
	 *         ],
	 *     ],
	 *     'moduleB' => [
	 *         'id'     => 'moduleB',
	 *         'module' => $moduleB,
	 *         'deps'   => [],
	 *     ],
	 * ]
	 * ```
	 *
	 * @param array<string,array{id:string,module:IModule,deps:array<string,array{id:string,required:bool}>}> $moduleRecords map of module ID → record from {@see collectModuleDependencies()}
	 * @param array $pending the pending module entries being sorted, each with keys
	 *   `'id'` (string), `'module'` (IModule), and `'config'` (mixed)
	 * @param bool $isPreInit `true` when sorting the dyPreInit pass,
	 *   `false` for the init() pass
	 * @return array<string,array{id:string,module:IModule,deps:array<string,array{id:string,required:bool}>}> the filtered map, keyed by module ID
	 * @since 4.4.0
	 */
	protected function filterModuleDependencies(array $moduleRecords, array $pending, bool $isPreInit = false): array
	{
		return $this->callBehaviorsFilter('dyFilterModuleDependencies', $moduleRecords, $pending, $isPreInit);
	}
}
