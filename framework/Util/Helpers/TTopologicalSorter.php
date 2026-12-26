<?php

/**
 * TTopologicalSorter class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Util\Helpers;

/**
 * TTopologicalSorter orders nodes of a directed dependency graph so each node
 * appears after every node it depends on, using Kahn's algorithm.
 *
 * The graph is a map of `node-id => [dependency-id, ...]`. A dependency id that
 * is not itself a key is treated as already satisfied and is ignored, so a
 * caller may pass only the edges relevant to the current batch. Nodes with no
 * dependencies keep their input key order; this makes the sort stable for
 * independent nodes.
 *
 * The class is dependency-source agnostic and throws nothing: {@see sort()}
 * returns `null` on a cycle and {@see findCycle()} returns a representative
 * cycle, so callers raise their own domain-specific errors.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TTopologicalSorter
{
	/**
	 * Sorts the graph into dependency order via Kahn's algorithm.
	 * @param array<string, string[]> $graph node id → dependency ids it requires;
	 *   dependency ids absent from the keys are ignored.
	 * @return null|array<int, string> node ids in dependency order, or `null` when
	 *   the graph contains a cycle.
	 */
	public static function sort(array $graph): ?array
	{
		$order = static::kahn($graph);
		return (count($order) === count($graph)) ? $order : null;
	}

	/**
	 * Returns a representative cycle as a closed loop — the entry id repeated at
	 * the end, e.g. `['a', 'b', 'a']` — or an empty array when the graph is
	 * acyclic. A self-dependency yields a two-element path, e.g. `['a', 'a']`.
	 * @param array<string, string[]> $graph node id → dependency ids.
	 * @return array<int, string> the cycle path, or `[]` when acyclic.
	 */
	public static function findCycle(array $graph): array
	{
		$ordered = array_flip(static::kahn($graph));
		$remaining = [];
		foreach ($graph as $id => $_) {
			if (!isset($ordered[$id])) {
				$remaining[$id] = true;
			}
		}
		if ($remaining === []) {
			return [];
		}

		$start = (string) array_key_first($remaining);
		$visited = [];
		$path = [];
		$current = $start;
		while (!isset($visited[$current])) {
			$visited[$current] = count($path);
			$path[] = $current;
			$next = null;
			foreach ($graph[$current] ?? [] as $depId) {
				if (isset($remaining[$depId])) {
					$next = $depId;
					break;
				}
			}
			if ($next === null) {
				break;
			}
			$current = $next;
		}

		$loop = array_slice($path, $visited[$current]);
		$loop[] = $current; // close the loop
		return $loop;
	}

	/**
	 * Runs Kahn's algorithm and returns the orderable prefix. When the graph is
	 * acyclic this contains every node; when it has a cycle the cycle and its
	 * downstream nodes are omitted.
	 * @param array<string, string[]> $graph node id → dependency ids.
	 * @return array<int, string> the ordered node ids.
	 * @since 4.4.0
	 */
	protected static function kahn(array $graph): array
	{
		$inDegree = [];
		$successors = [];
		foreach ($graph as $id => $_) {
			$inDegree[$id] = 0;
			$successors[$id] = [];
		}
		foreach ($graph as $id => $deps) {
			foreach ($deps as $depId) {
				if (!array_key_exists($depId, $graph)) {
					continue;
				}
				$inDegree[$id]++;
				$successors[$depId][] = $id;
			}
		}

		$queue = [];
		foreach ($inDegree as $id => $deg) {
			if ($deg === 0) {
				$queue[] = $id;
			}
		}

		$order = [];
		while ($queue !== []) {
			$id = array_shift($queue);
			$order[] = $id;
			foreach ($successors[$id] as $succId) {
				if (--$inDegree[$succId] === 0) {
					$queue[] = $succId;
				}
			}
		}
		return $order;
	}
}
