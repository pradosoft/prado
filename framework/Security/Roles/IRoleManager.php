<?php

/**
 * IRoleManager interface file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Roles;

use Prado\Exceptions\TInvalidDataValueException;

/**
 * IRoleManager interface
 *
 * IRoleManager specifies the interface of a role store. A role manager adds,
 * removes, lists, searches, and pages the role names an application defines.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
interface IRoleManager
{
	/**
	 * Whole-name equality.  Case-folded unless `$caseSensitive` is `true`.
	 * SQL equivalent: `WHERE LOWER(role_name) = LOWER(:pattern)`
	 */
	public const SEARCH_EXACT = 'exact';

	/**
	 * Name begins with the pattern.
	 * SQL equivalent: `WHERE LOWER(role_name) LIKE LOWER(:pattern) || '%'`
	 */
	public const SEARCH_PREFIX = 'prefix';

	/**
	 * Name ends with the pattern.
	 * SQL equivalent: `WHERE LOWER(role_name) LIKE '%' || LOWER(:pattern)`
	 */
	public const SEARCH_SUFFIX = 'suffix';

	/**
	 * Simple wildcard: `*` matches any number of characters, `_` matches exactly
	 * one character.  The pattern is anchored at both ends.
	 * SQL equivalent: `WHERE LOWER(role_name) LIKE :sqlLikePattern` (after translation)
	 */
	public const SEARCH_WILDCARD = 'wildcard';

	/**
	 * Full PCRE regular expression.  Pass the pattern **without** delimiters;
	 * the module wraps it in `/…/i` or `/…/` depending on `$caseSensitive`.
	 * SQL equivalent: driver-specific (`REGEXP` on MySQL, `~` on PostgreSQL).
	 * Database-backed subclasses typically exclude this from {@see BASE_SEARCH_MODES}.
	 */
	public const SEARCH_REGEX = 'regex';

	/** @const The Search option for Case Sensitivity. */
	public const OPTION_CASE_SENSITIVE = 1 << 0;

	/** @const The Search option for descending order.  Z to A. */
	public const OPTION_DESC_ORDER = 1 << 1;

	/**
	 * Adds a role to the backing store.
	 *
	 * If the role already exists (case-insensitive), this is a silent no-op.
	 * Implementations **must** call {@see normalizeRoleName()} on `$role` before
	 * storing it to guarantee consistent trimming and type validation.
	 *
	 * @param mixed $role canonical role name
	 * @throws \Prado\Exceptions\TInvalidDataValueException if `$role` is not a non-empty string
	 */
	public function addRole($role): void;

	/**
	 * Removes a role from the backing store.
	 *
	 * If the role does not exist, returns `false` without error.
	 * Implementations **must** call {@see normalizeRoleName()} on `$role` before
	 * querying the store.
	 *
	 * @param mixed $role role name to remove (case-insensitive)
	 * @throws TInvalidDataValueException if `$role` is not a non-empty string
	 * @return bool `true` if the role existed and was removed; `false` if not found
	 */
	public function removeRole($role): bool;

	/**
	 * Removes every role from the backing store.
	 */
	public function clearRoles(): void;

	/**
	 * Returns the search modes this implementation can execute.
	 *
	 * Returns {@see BASE_SEARCH_MODES} filtered through the `dyAvailableSearchModes`
	 * behavior event.  Database-backed subclasses should exclude modes they cannot
	 * push down to SQL (typically `SEARCH_REGEX`).
	 *
	 * @return string[] list of `SEARCH_*` constant values
	 */
	public function getAvailableSearchModes(): array;

	/**
	 * Returns the full list of canonical role names.
	 *
	 * **Performance note**: this fetches every matching role from the backing
	 * store.  For large sets prefer {@see findRoles()} or {@see getRolePage()}.
	 *
	 * Behaviors may intercept the result via the `dyRoles` dynamic event.
	 *
	 * @return ?string[] list of canonical role names, null if unavailable
	 */
	public function getRoles(): ?array;


	/**
	 * Returns the total number of roles in the backing store.
	 *
	 * Behaviors may adjust the value via the `dyRoleCount` dynamic event.
	 *
	 * @return int
	 */
	public function getRoleCount(): int;

	/**
	 * Returns `true` when at least one role has been registered.
	 *
	 * @return bool
	 */
	public function hasRoles(): bool;

	/**
	 * Checks whether a role exists in the backing store (case-insensitive).
	 *
	 * The base implementation delegates to {@see countRolesMatching()} with
	 * `SEARCH_EXACT`, so subclasses only need to implement the storage primitive
	 * and the normalization and `dyRoleExists` behavior event are handled here.
	 *
	 * Override only when a more efficient storage-level check is available
	 * (e.g. `SELECT EXISTS(…)` in a database backend).  Overrides **must** still
	 * call {@see normalizeRoleName()} and pass the result through
	 * `$this->dyRoleExists($result, $normalizedRole)`.
	 *
	 * @param mixed $role role name to query
	 * @throws TInvalidDataValueException if `$role` is not a non-empty string
	 * @return bool
	 */
	public function roleExists($role): bool;

	/**
	 * Finds roles matching a pattern, with optional offset/limit paging.
	 *
	 * ## Pattern semantics by mode
	 *
	 * | Mode              | Meaning                                                          |
	 * |-------------------|------------------------------------------------------------------|
	 * | `SEARCH_EXACT`    | Whole-name equality (case-folded unless `$caseSensitive`).       |
	 * | `SEARCH_PREFIX`   | Name begins with the pattern.                                    |
	 * | `SEARCH_SUFFIX`   | Name ends with the pattern.                                      |
	 * | `SEARCH_WILDCARD` | `*` = any chars, `_` = single char; anchored at both ends.      |
	 * | `SEARCH_REGEX`    | PCRE regex **without** delimiters.  Prepend `(?i)` for CI match. |
	 *
	 * ## Return value
	 *
	 * ```php
	 * [
	 *   'roles' => ['Admin', 'Author'],   // the page of matched names
	 *   'total' => 42,                    // full match count (ignores paging)
	 * ]
	 * ```
	 *
	 * ## Examples
	 *
	 * ```php
	 * // First 20 roles whose names start with "content":
	 * $result = $mgr->findRoles('content', TRoleManager::SEARCH_PREFIX, 0, 20);
	 *
	 * // All roles whose names end with "_admin":
	 * $result = $mgr->findRoles('*_admin', TRoleManager::SEARCH_WILDCARD);
	 *
	 * // All roles, no paging:
	 * $result = $mgr->findRoles('*', TRoleManager::SEARCH_WILDCARD, 0, null);
	 * ```
	 *
	 * @param string   $pattern       the search string (semantics depend on `$mode`)
	 * @param string   $mode          one of the `SEARCH_*` constants; defaults to `SEARCH_WILDCARD`
	 * @param int      $offset        zero-based first result to return; defaults to `0`
	 * @param null|int $limit         maximum results to return; `null` returns all matches
	 * @param int      $options       search options; like case-sensitive matching
	 * @throws TInvalidDataValueException if `$mode` is unavailable, or `$offset`/`$limit` are negative
	 * @return array{roles: string[], total: int}
	 */
	public function findRoles(
		string $pattern,
		string $mode = self::SEARCH_WILDCARD,
		int $offset = 0,
		?int $limit = null,
		int $options = 0
	): array;


	/**
	 * Returns one page of roles together with pagination metadata.
	 *
	 * ```php
	 * $page = $mgr->getRolePage(2, 25, 'admin*', TRoleManager::SEARCH_WILDCARD);
	 * // $page['roles']     → names on page 2
	 * // $page['total']     → total match count
	 * // $page['page']      → 2
	 * // $page['pageSize']  → 25
	 * // $page['pageCount'] → ceil(total / 25)
	 * ```
	 *
	 * @param int      $page          1-based page number; clamped to `1` if smaller
	 * @param int      $pageSize      roles per page; clamped to `1` if smaller
	 * @param string   $pattern       search pattern; defaults to `'*'` (all roles)
	 * @param string   $mode          search mode; defaults to `SEARCH_WILDCARD`
	 * @param int      $options       search options; like case-sensitive matching
	 * @return array{roles: string[], total: int, page: int, pageSize: int, pageCount: int}
	 */
	public function getRolePage(
		int $page = 1,
		int $pageSize = 50,
		string $pattern = '*',
		string $mode = self::SEARCH_WILDCARD,
		int $options = 0
	): array;
}
