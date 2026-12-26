<?php

/**
 * TRoleManagerTest
 *
 * Tests for {@see \Prado\Security\Roles\TRoleManager}.
 *
 * @requires PHPUnit >= 10.0
 */

namespace Prado\Test\Unit\Security\Roles;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Prado\Security\Roles\TRoleManager;
use Prado\Security\Roles\IRoleManager;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;

class TRoleManagerTest extends TRoleManagerContractTestCase
{
	/**
	 * @return TRoleManagerTestable
	 */
	protected function createRoleManager(): \Prado\Security\Roles\TRoleManager
	{
		return new TRoleManagerTestable();
	}

	public function testGetRolesCallsFetchRolesMatchingWithWildcard(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');

		$result = $mgr->exposedGetRoles();
		$this->assertContains('Admin', $result);
		$this->assertContains('Editor', $result);
	}

	public function testGetRoleCountCallsCountRolesMatching(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');

		$this->assertSame(3, $mgr->getRoleCount());
	}

	public function testHasRolesReturnsFalseWhenEmpty(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertFalse($mgr->hasRoles());
	}

	public function testHasRolesReturnsTrueWhenNotEmpty(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$this->assertTrue($mgr->hasRoles());
	}

	public function testRoleExistsCallsCountRolesMatching(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');

		$this->assertTrue($mgr->roleExists('Admin'));
		$this->assertFalse($mgr->roleExists('Nobody'));
	}

	public function testRoleExistsNormalizesRoleName(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');

		$this->assertTrue($mgr->roleExists('  ADMIN  '));
	}

	public function testRoleExistsThrowsOnInvalidRole(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->roleExists('');
	}

	public function testMergeRolesFromValueCallsAddRoleForEach(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->mergeRolesFromValue('Admin, Editor, Viewer');
		$this->assertSame(3, $mgr->getRoleCount());
	}

	public function testMergeRolesFromValueWithArray(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->mergeRolesFromValue(['Admin', 'Editor']);
		$this->assertSame(2, $mgr->getRoleCount());
	}

	public function testMergeRolesFromValueWithAttributeArrays(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->mergeRolesFromValue([['name' => 'Admin'], ['name' => 'Editor']]);
		$this->assertSame(2, $mgr->getRoleCount());
	}

	public function testMergeRolesFromValueSkipsDuplicates(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->mergeRolesFromValue('Admin, Editor');
		$this->assertSame(2, $mgr->getRoleCount());
	}

	public function testFindRolesCombinesCountAndFetch(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Administrator');
		$mgr->addRole('Editor');

		$result = $mgr->findRoles('Admin*', IRoleManager::SEARCH_WILDCARD);
		$this->assertSame(2, $result['total']);
		$this->assertCount(2, $result['roles']);
	}

	public function testFindRolesWithOffsetAndLimit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');
		$mgr->addRole('Author');

		$result = $mgr->findRoles('*', IRoleManager::SEARCH_WILDCARD, 1, 2);
		$this->assertSame(4, $result['total']);
		$this->assertCount(2, $result['roles']);
	}

	public function testFindRolesWithNullLimitReturnsAll(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');

		$result = $mgr->findRoles('*', IRoleManager::SEARCH_WILDCARD, 0, null);
		$this->assertCount(2, $result['roles']);
	}

	public function testFindRolesThrowsOnNegativeOffset(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->findRoles('*', IRoleManager::SEARCH_WILDCARD, -1);
	}

	public function testFindRolesThrowsOnNegativeLimit(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->findRoles('*', IRoleManager::SEARCH_WILDCARD, 0, -1);
	}

	public function testFindRolesThrowsOnUnavailableMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->findRoles('*', 'nonexistent');
	}

	public function testGetRolePageReturnsPaginationMetadata(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');
		$mgr->addRole('Author');

		$page = $mgr->getRolePage(2, 2);
		$this->assertArrayHasKey('roles', $page);
		$this->assertArrayHasKey('total', $page);
		$this->assertArrayHasKey('page', $page);
		$this->assertArrayHasKey('pageSize', $page);
		$this->assertArrayHasKey('pageCount', $page);
		$this->assertSame(2, $page['page']);
		$this->assertSame(2, $page['pageSize']);
		$this->assertSame(2, $page['pageCount']);
		$this->assertSame(4, $page['total']);
	}

	public function testGetRolePageClampsPageToOne(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');

		$page = $mgr->getRolePage(0, 10);
		$this->assertSame(1, $page['page']);
	}

	public function testGetRolePageClampsPageSizeToOne(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');

		$page = $mgr->getRolePage(1, 0);
		$this->assertSame(1, $page['pageSize']);
	}

	public function testRoleMatchesPatternWithExactMode(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');

		$this->assertTrue($mgr->roleMatchesPattern('Admin', 'Admin'));
		$this->assertFalse($mgr->roleMatchesPattern('Admin', 'Editor'));
	}

	public function testRoleMatchesPatternWithPrefixMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->roleMatchesPattern('Admin', 'Adm', IRoleManager::SEARCH_PREFIX));
		$this->assertFalse($mgr->roleMatchesPattern('Admin', 'Edi', IRoleManager::SEARCH_PREFIX));
	}

	public function testRoleMatchesPatternWithSuffixMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->roleMatchesPattern('Admin', 'min', IRoleManager::SEARCH_SUFFIX));
		$this->assertFalse($mgr->roleMatchesPattern('Admin', 'edi', IRoleManager::SEARCH_SUFFIX));
	}

	public function testRoleMatchesPatternWithWildcardMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->roleMatchesPattern('Admin', 'A*', IRoleManager::SEARCH_WILDCARD));
		$this->assertTrue($mgr->roleMatchesPattern('Admin', '*in', IRoleManager::SEARCH_WILDCARD));
		$this->assertFalse($mgr->roleMatchesPattern('Admin', 'E*', IRoleManager::SEARCH_WILDCARD));
	}

	public function testRoleMatchesPatternWithRegexMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->roleMatchesPattern('Admin1', 'Admin\d', IRoleManager::SEARCH_REGEX));
		$this->assertFalse($mgr->roleMatchesPattern('Admin', 'Admin\d', IRoleManager::SEARCH_REGEX));
	}

	public function testRoleMatchesPatternWithCaseSensitiveOption(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertFalse($mgr->roleMatchesPattern('Admin', 'admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertTrue($mgr->roleMatchesPattern('Admin', 'admin', IRoleManager::SEARCH_EXACT, 0));
		$this->assertTrue($mgr->roleMatchesPattern('Admin', 'Admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE));
	}

	public function testRoleMatchesPatternWithEmptyPattern(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->roleMatchesPattern('Admin', '', IRoleManager::SEARCH_PREFIX));
		$this->assertTrue($mgr->roleMatchesPattern('Admin', '', IRoleManager::SEARCH_SUFFIX));
	}

	public function testGetAvailableSearchModesReturnsAllModes(): void
	{
		$mgr = $this->createRoleManager();
		$modes = $mgr->getAvailableSearchModes();
		$this->assertContains(IRoleManager::SEARCH_EXACT, $modes);
		$this->assertContains(IRoleManager::SEARCH_PREFIX, $modes);
		$this->assertContains(IRoleManager::SEARCH_SUFFIX, $modes);
		$this->assertContains(IRoleManager::SEARCH_WILDCARD, $modes);
		$this->assertContains(IRoleManager::SEARCH_REGEX, $modes);
	}

	public function testNormalizeRoleNameThrowsOnEmptyString(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->exposedNormalizeRoleName('', 'test');
	}

	public function testNormalizeRoleNameThrowsOnWhitespaceOnly(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->exposedNormalizeRoleName('   ', 'test');
	}

	public function testNormalizeRoleNameThrowsOnNonString(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->exposedNormalizeRoleName(123, 'test');
	}

	public function testNormalizeRoleNameThrowsOnNull(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->exposedNormalizeRoleName(null, 'test');
	}

	public function testNormalizeRoleNameTrimsWhitespace(): void
	{
		$mgr = $this->createRoleManager();
		$result = $mgr->exposedNormalizeRoleName('  Admin  ', 'test');
		$this->assertSame('Admin', $result);
	}

	public function testGetIsInitializedExceptionKey(): void
	{
		$mgr = $this->createRoleManager();
		$key = $mgr->exposedGetIsInitializedExceptionKey();
		$this->assertSame('rolemanager_property_unchangeable', $key);
	}

	public function testValidateSearchParamsThrowsOnInvalidMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->exposedValidateSearchParams('invalid_mode', 0, null);
	}

	public function testValidateSearchParamsThrowsOnNegativeOffset(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->exposedValidateSearchParams(IRoleManager::SEARCH_EXACT, -1, null);
	}

	public function testValidateSearchParamsThrowsOnNegativeLimit(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->exposedValidateSearchParams(IRoleManager::SEARCH_EXACT, 0, -1);
	}

	public function testValidateSearchParamsDoesNotThrowOnValidParams(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->exposedValidateSearchParams(IRoleManager::SEARCH_EXACT, 0, null);
		$mgr->exposedValidateSearchParams(IRoleManager::SEARCH_EXACT, 0, 10);
		$mgr->exposedValidateSearchParams(IRoleManager::SEARCH_EXACT, 5, 10);
		$this->assertTrue(true);
	}

	public function testApplySingleMatchExactMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Admin', IRoleManager::SEARCH_EXACT, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'admin', IRoleManager::SEARCH_EXACT, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'Editor', IRoleManager::SEARCH_EXACT, 0));
	}

	public function testApplySingleMatchExactModeCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE));
	}

	public function testApplySingleMatchPrefixMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Adm', IRoleManager::SEARCH_PREFIX, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'ADM', IRoleManager::SEARCH_PREFIX, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'Edi', IRoleManager::SEARCH_PREFIX, 0));
	}

	public function testApplySingleMatchPrefixModeCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Adm', IRoleManager::SEARCH_PREFIX, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'adm', IRoleManager::SEARCH_PREFIX, IRoleManager::OPTION_CASE_SENSITIVE));
	}

	public function testApplySingleMatchSuffixMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'min', IRoleManager::SEARCH_SUFFIX, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'MIN', IRoleManager::SEARCH_SUFFIX, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'edi', IRoleManager::SEARCH_SUFFIX, 0));
	}

	public function testApplySingleMatchSuffixModeCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'min', IRoleManager::SEARCH_SUFFIX, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'MIN', IRoleManager::SEARCH_SUFFIX, IRoleManager::OPTION_CASE_SENSITIVE));
	}

	public function testApplySingleMatchWildcardMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'A*', IRoleManager::SEARCH_WILDCARD, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', '*in', IRoleManager::SEARCH_WILDCARD, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'A*in', IRoleManager::SEARCH_WILDCARD, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'E*', IRoleManager::SEARCH_WILDCARD, 0));
	}

	public function testApplySingleMatchRegexMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin1', 'Admin\d', IRoleManager::SEARCH_REGEX, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Admin', IRoleManager::SEARCH_REGEX, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'Admin\d', IRoleManager::SEARCH_REGEX, 0));
	}

	public function testApplySingleMatchRegexModeCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Admin', IRoleManager::SEARCH_REGEX, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'admin', IRoleManager::SEARCH_REGEX, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'admin', IRoleManager::SEARCH_REGEX, 0));
	}

	public function testApplySingleMatchUnknownMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'pattern', 'unknown', 0));
	}

	public function testWildcardToRegexBasic(): void
	{
		$mgr = $this->createRoleManager();
		$regex = $mgr->exposedWildcardToRegex('admin*', false);
		$this->assertSame('/^admin.*$/i', $regex);
	}

	public function testWildcardToRegexCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		$regex = $mgr->exposedWildcardToRegex('admin*', true);
		$this->assertSame('/^admin.*$/', $regex);
	}

	public function testWildcardToRegexWithUnderscore(): void
	{
		$mgr = $this->createRoleManager();
		$regex = $mgr->exposedWildcardToRegex('admin_', false);
		$this->assertSame('/^admin.$/i', $regex);
	}

	public function testWildcardToRegexPreservesBackslashes(): void
	{
		$mgr = $this->createRoleManager();
		$regex = $mgr->exposedWildcardToRegex('domain\\path', false);
		$this->assertSame('/^domain\\\\path$/i', $regex);
	}

	public function testWildcardToRegexWithBrackets(): void
	{
		$mgr = $this->createRoleManager();
		$regex = $mgr->exposedWildcardToRegex('user[name]', false);
		$this->assertSame('/^user\[name\]$/i', $regex);
	}

	public function testParseRolesFromValueWithString(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue('Admin, Editor, Viewer');
		$this->assertSame(['Admin', 'Editor', 'Viewer'], $roles);
	}

	public function testParseRolesFromValueTrimsWhitespace(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue('  Admin ,  Editor  ');
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testParseRolesFromValueFiltersEmpty(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue('Admin,,Editor,,');
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testParseRolesFromValueWithArray(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue(['Admin', 'Editor']);
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testParseRolesFromValueWithAttributeArrays(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue([['name' => 'Admin'], ['name' => 'Editor']]);
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testParseRolesFromValueWithMixedArrays(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue(['Admin', ['name' => 'Editor']]);
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testParseRolesFromValueSkipsInvalidElements(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue(['Admin', 123, null, ['invalid'], 'Editor']);
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testParseRolesFromValueReturnsEmptyForNonArrayNonString(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue(123);
		$this->assertSame([], $roles);
	}

	public function testParseRolesFromValueReturnsEmptyForNull(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue(null);
		$this->assertSame([], $roles);
	}

	public function testCountRolesMatchingIsAbstract(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Administrator');

		$count = $mgr->exposedCountRolesMatching('Admin*', IRoleManager::SEARCH_WILDCARD, 0);
		$this->assertSame(2, $count);
	}

	public function testFetchRolesMatchingIsAbstract(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Administrator');

		$roles = $mgr->exposedFetchRolesMatching('Admin*', IRoleManager::SEARCH_WILDCARD, 0, 0, null);
		$this->assertCount(2, $roles);
	}

	public function testLoadRoleDataIsHookable(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->publicLoadRoleData(null);
		$this->assertTrue(true);
	}

	public function testFilterRolesIsNotActive(): void
	{
		$mgr = $this->createRoleManager();
		$input = ['Admin', 'Editor'];
		$result = $mgr->exposedFilterRoles($input, 'Admin', 'pattern', IRoleManager::SEARCH_EXACT, 0);
		$this->assertSame($input, $result);
	}
}

/**
 * TRoleManagerTestable
 *
 * Concrete implementation of TRoleManager for testing.
 */
class TRoleManagerTestable extends TRoleManager
{
	private array $_roles = [];

	public function addRole($role): void
	{
		$role = $this->normalizeRoleName($role, 'addRole');
		$this->_roles[strtolower($role)] = $role;
	}

	public function removeRole($role): bool
	{
		$role = $this->normalizeRoleName($role, 'removeRole');
		$key = strtolower($role);
		if (!isset($this->_roles[$key])) {
			return false;
		}
		unset($this->_roles[$key]);
		return true;
	}

	public function clearRoles(): void
	{
		$this->_roles = [];
	}

	protected function countRolesMatching(string $pattern, string $mode, int $options): int
	{
		$roles = $this->fetchRolesMatching($pattern, $mode, $options, 0, null);
		return count($roles);
	}

	protected function fetchRolesMatching(string $pattern, string $mode, int $options, int $offset, ?int $limit): array
	{
		$matched = [];
		foreach ($this->_roles as $role) {
			if ($this->applySingleMatch($role, $pattern, $mode, $options)) {
				$matched[] = $role;
			}
		}
		sort($matched, SORT_STRING | SORT_FLAG_CASE);
		if (($options & self::OPTION_DESC_ORDER) !== 0) {
			$matched = array_reverse($matched);
		}
		return array_slice($matched, $offset, $limit);
	}

	public function exposedGetRoles(): array
	{
		return $this->getRoles();
	}

	public function exposedNormalizeRoleName($role, string $callerName): string
	{
		return $this->normalizeRoleName($role, $callerName);
	}

	public function exposedGetIsInitializedExceptionKey(): string
	{
		return $this->getIsInitializedExceptionKey();
	}

	public function exposedValidateSearchParams(string $mode, int $offset, ?int $limit): void
	{
		$refMethod = new \ReflectionMethod($this, 'validateSearchParams');
		$refMethod->setAccessible(true);
		$refMethod->invoke($this, $mode, $offset, $limit);
	}

	public function exposedApplySingleMatch(string $role, string $pattern, string $mode, int $option): bool
	{
		return $this->applySingleMatch($role, $pattern, $mode, $option);
	}

	public function exposedWildcardToRegex(string $pattern, bool $caseSensitive): string
	{
		return $this->wildcardToRegex($pattern, $caseSensitive);
	}

	public function exposedParseRolesFromValue($value): array
	{
		return $this->parseRolesFromValue($value);
	}

	public function exposedCountRolesMatching(string $pattern, string $mode, int $options): int
	{
		return $this->countRolesMatching($pattern, $mode, $options);
	}

	public function exposedFetchRolesMatching(string $pattern, string $mode, int $options, int $offset, ?int $limit): array
	{
		return $this->fetchRolesMatching($pattern, $mode, $options, $offset, $limit);
	}

	public function exposedFilterRoles(array $roles, string $role, string $pattern, string $mode, int $option): array
	{
		return $this->filterRoles($roles, $role, $pattern, $mode, $option);
	}

	public function publicLoadRoleData($config): void
	{
		$this->loadRoleData($config);
	}

	public function publicMarkInitialized(): void
	{
		$this->markInitialized();
	}

	public function getDirectRoles(): array
	{
		return $this->_roles;
	}

	public function getAvailableSearchModes(): array
	{
		return [
			\Prado\Security\Roles\IRoleManager::SEARCH_EXACT,
			\Prado\Security\Roles\IRoleManager::SEARCH_PREFIX,
			\Prado\Security\Roles\IRoleManager::SEARCH_SUFFIX,
			\Prado\Security\Roles\IRoleManager::SEARCH_WILDCARD,
			\Prado\Security\Roles\IRoleManager::SEARCH_REGEX,
		];
	}
}