<?php

/**
 * TArrayRoleManagerTest
 *
 * Tests for {@see \Prado\Security\Roles\TArrayRoleManager}.
 *
 * @requires PHPUnit >= 10.0
 */

namespace Prado\Test\Unit\Security\Roles;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Prado\Security\Roles\TArrayRoleManager;
use Prado\Security\Roles\IRoleManager;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;

class TArrayRoleManagerTest extends TRoleManagerContractTestCase
{
	/**
	 * @return TArrayRoleManagerImpl
	 */
	protected function createRoleManager(): \Prado\Security\Roles\TRoleManager
	{
		return new TArrayRoleManagerImpl();
	}

	public function testSearchOptionsAreDistinctBits(): void
	{
		$this->assertSame(0, IRoleManager::OPTION_CASE_SENSITIVE & IRoleManager::OPTION_DESC_ORDER);
	}

	public function testFindRolesDescendingOrder(): void
	{
		$mgr = $this->createRoleManager();
		foreach (['Beta', 'alpha', 'Gamma'] as $role) {
			$mgr->addRole($role);
		}

		$result = $mgr->findRoles('*', IRoleManager::SEARCH_WILDCARD, 0, 2, IRoleManager::OPTION_DESC_ORDER);
		$this->assertSame(['Gamma', 'Beta'], $result['roles']);
		$this->assertSame(3, $result['total']);

		$exact = $mgr->findRoles('ALPHA', IRoleManager::SEARCH_EXACT, 0, null, IRoleManager::OPTION_DESC_ORDER);
		$this->assertSame(['alpha'], $exact['roles'], 'Descending order does not turn on case sensitivity.');
	}

	public function testAvailableSearchModesAreTheBaseModes(): void
	{
		$this->assertSame([
			IRoleManager::SEARCH_EXACT,
			IRoleManager::SEARCH_PREFIX,
			IRoleManager::SEARCH_SUFFIX,
			IRoleManager::SEARCH_WILDCARD,
			IRoleManager::SEARCH_REGEX,
		], $this->createRoleManager()->getAvailableSearchModes());
	}

	public function testAddRoleStoresCanonicalCasing(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('ADMIN');
		$mgr->addRole('AdMiN');

		$roles = $mgr->getRoles();
		$this->assertCount(1, $roles);
		$this->assertSame('Admin', array_values($roles)[0]);
	}

	public function testAddRoleNormalizesWhitespace(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('  Admin  ');
		$roles = $mgr->getRoles();
		$this->assertSame('Admin', array_values($roles)[0]);
	}

	public function testAddRoleDuplicateIsNoOp(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Admin');
		$this->assertCount(1, $mgr->getRoles());
	}

	public function testRemoveRoleReturnsTrueWhenExists(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$result = $mgr->removeRole('Admin');
		$this->assertTrue($result);
		$this->assertEmpty($mgr->getRoles());
	}

	public function testRemoveRoleReturnsTrueForCaseInsensitiveMatch(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$result = $mgr->removeRole('ADMIN');
		$this->assertTrue($result);
		$this->assertEmpty($mgr->getRoles());
	}

	public function testRemoveRoleReturnsFalseWhenNotExists(): void
	{
		$mgr = $this->createRoleManager();
		$result = $mgr->removeRole('Nobody');
		$this->assertFalse($result);
	}

	public function testClearRolesRemovesAll(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');
		$mgr->clearRoles();
		$this->assertEmpty($mgr->getRoles());
		$this->assertEquals(0, $mgr->getRoleCount());
	}

	public function testRoleExistsReturnsTrueForExisting(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$this->assertTrue($mgr->roleExists('Admin'));
		$this->assertTrue($mgr->roleExists('ADMIN'));
		$this->assertTrue($mgr->roleExists('admin'));
	}

	public function testRoleExistsReturnsFalseForNonExisting(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertFalse($mgr->roleExists('Nobody'));
	}

	public function testGetRolesReturnsSortedRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Viewer');
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');

		$roles = $mgr->getRoles();
		$this->assertSame(['Admin', 'Editor', 'Viewer'], $roles);
	}

	public function testGetRoleCount(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertEquals(0, $mgr->getRoleCount());

		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$this->assertEquals(2, $mgr->getRoleCount());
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

	public function testMergeRolesFromValueWithCommaString(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->mergeRolesFromValue('Admin, Editor, Viewer');
		$this->assertEquals(3, $mgr->getRoleCount());
	}

	public function testMergeRolesFromValueWithArray(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->mergeRolesFromValue(['Admin', 'Editor']);
		$this->assertEquals(2, $mgr->getRoleCount());
	}

	public function testMergeRolesFromValueWithAttributeArrays(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->mergeRolesFromValue([['name' => 'Admin'], ['name' => 'Editor']]);
		$this->assertEquals(2, $mgr->getRoleCount());
	}

	public function testMergeRolesFromValueWithMixedArrays(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->mergeRolesFromValue(['Admin', ['name' => 'Editor']]);
		$this->assertEquals(2, $mgr->getRoleCount());
	}

	public function testMergeRolesFromValueFiltersDuplicates(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->mergeRolesFromValue('Admin, Editor');
		$this->assertEquals(2, $mgr->getRoleCount());
	}

	public function testMergeRolesFromValueSkipsInvalidTypes(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->mergeRolesFromValue([123, null, 'Admin', ['invalid'], 'Editor']);
		$this->assertEquals(2, $mgr->getRoleCount());
	}

	public function testGetAvailableSearchModesReturnsAll(): void
	{
		$mgr = $this->createRoleManager();
		$modes = $mgr->getAvailableSearchModes();
		$this->assertContains(IRoleManager::SEARCH_EXACT, $modes);
		$this->assertContains(IRoleManager::SEARCH_PREFIX, $modes);
		$this->assertContains(IRoleManager::SEARCH_SUFFIX, $modes);
		$this->assertContains(IRoleManager::SEARCH_WILDCARD, $modes);
		$this->assertContains(IRoleManager::SEARCH_REGEX, $modes);
	}

	public function testFindRolesWithWildcardPattern(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Administrator');

		$result = $mgr->findRoles('Admin*', IRoleManager::SEARCH_WILDCARD);
		$this->assertContains('Admin', $result['roles']);
		$this->assertContains('Administrator', $result['roles']);
		$this->assertEquals(2, $result['total']);
	}

	public function testFindRolesWithPrefixMode(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Administrator');
		$mgr->addRole('Editor');

		$result = $mgr->findRoles('Admin', IRoleManager::SEARCH_PREFIX);
		$this->assertCount(2, $result['roles']);
	}

	public function testFindRolesWithSuffixMode(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');

		$result = $mgr->findRoles('or', IRoleManager::SEARCH_SUFFIX);
		$this->assertCount(1, $result['roles']);
		$this->assertContains('Editor', $result['roles']);
	}

	public function testFindRolesWithExactMode(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Administrator');

		$result = $mgr->findRoles('Admin', IRoleManager::SEARCH_EXACT);
		$this->assertCount(1, $result['roles']);
	}

	public function testFindRolesWithRegexMode(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin1');
		$mgr->addRole('Admin2');
		$mgr->addRole('Editor');

		$result = $mgr->findRoles('Admin\d', IRoleManager::SEARCH_REGEX);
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
		$this->assertCount(2, $result['roles']);
		$this->assertEquals(4, $result['total']);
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
		$mgr->findRoles('*', 'nonexistent_mode');
	}

	public function testGetRolePageReturnsPaginationMetadata(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');
		$mgr->addRole('Author');

		$page = $mgr->getRolePage(2, 2);
		$this->assertCount(2, $page['roles']);
		$this->assertEquals(2, $page['page']);
		$this->assertEquals(2, $page['pageSize']);
		$this->assertEquals(2, $page['pageCount']);
		$this->assertEquals(4, $page['total']);
	}

	public function testGetRolePageClampsPageToOne(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');

		$page = $mgr->getRolePage(0, 10);
		$this->assertEquals(1, $page['page']);
	}

	public function testGetRolePageClampsPageSizeToOne(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');

		$page = $mgr->getRolePage(1, 0);
		$this->assertEquals(1, $page['pageSize']);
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

	public function testGetIsInitializedReturnsFalseBeforeInit(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertFalse($mgr->getIsInitialized());
	}

	public function testMarkInitializedMakesGetIsInitializedReturnTrue(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->publicMarkInitialized();
		$this->assertTrue($mgr->getIsInitialized());
	}

	public function testMarkInitializedIsIdempotent(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->publicMarkInitialized();
		$mgr->publicMarkInitialized();
		$this->assertTrue($mgr->getIsInitialized());
	}

	public function testAssertUninitializedThrowsAfterInit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->publicMarkInitialized();
		// addRole doesn't guard on initialization, only property setters do
		// This should NOT throw
		$mgr->addRole('Admin');
		$this->assertTrue($mgr->roleExists('Admin'));
	}

	public function testNormalizeRoleNameThrowsOnEmptyString(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->removeRole('');
	}

	public function testNormalizeRoleNameThrowsOnWhitespaceOnly(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->removeRole('   ');
	}

	public function testNormalizeRoleNameThrowsOnNonString(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->removeRole(123);
	}

	public function testNormalizeRoleNameThrowsOnNull(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->removeRole(null);
	}

	public function testGetIsInitializedExceptionKey(): void
	{
		$mgr = $this->createRoleManager();
		$key = $mgr->exposedGetIsInitializedExceptionKey();
		$this->assertSame('rolemanager_property_unchangeable', $key);
	}

	public function testCountRolesMatchingWithWildcardShortCircuit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');

		$count = $mgr->exposedCountRolesMatching('*', IRoleManager::SEARCH_WILDCARD, 0);
		$this->assertEquals(2, $count);
	}

	public function testCountRolesMatchingWithPatternScan(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Administrator');
		$mgr->addRole('Editor');

		$count = $mgr->exposedCountRolesMatching('Admin*', IRoleManager::SEARCH_WILDCARD, 0);
		$this->assertEquals(2, $count);
	}

	public function testFetchRolesMatchingWithWildcardShortCircuit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');

		$roles = $mgr->exposedFetchRolesMatching('*', IRoleManager::SEARCH_WILDCARD, 0, 0, null);
		$this->assertCount(2, $roles);
	}

	public function testFetchRolesMatchingWithOffset(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');

		$roles = $mgr->exposedFetchRolesMatching('*', IRoleManager::SEARCH_WILDCARD, 0, 1, null);
		$this->assertCount(2, $roles);
		$this->assertSame(['Editor', 'Viewer'], $roles);
	}

	public function testFetchRolesMatchingWithLimit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');

		$roles = $mgr->exposedFetchRolesMatching('*', IRoleManager::SEARCH_WILDCARD, 0, 0, 2);
		$this->assertCount(2, $roles);
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testFetchRolesMatchingWithOffsetAndLimit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');
		$mgr->addRole('Author');

		// natcasesort orders: Admin, Author, Editor, Viewer
		$roles = $mgr->exposedFetchRolesMatching('*', IRoleManager::SEARCH_WILDCARD, 0, 1, 2);
		$this->assertCount(2, $roles);
		$this->assertSame(['Author', 'Editor'], $roles);
	}

	public function testWildcardToRegex(): void
	{
		$mgr = $this->createRoleManager();

		$regex = $mgr->exposedWildcardToRegex('admin*', false);
		$this->assertSame('/^admin.*$/i', $regex);

		$regex = $mgr->exposedWildcardToRegex('admin*', true);
		$this->assertSame('/^admin.*$/', $regex);

		// underscore in wildcard means single character match
		$regex = $mgr->exposedWildcardToRegex('admin_', false);
		$this->assertSame('/^admin.$/i', $regex);
	}

	public function testApplySingleMatchExact(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Admin', IRoleManager::SEARCH_EXACT, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'admin', IRoleManager::SEARCH_EXACT, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'Editor', IRoleManager::SEARCH_EXACT, 0));
	}

	public function testApplySingleMatchExactCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE));
	}

	public function testApplySingleMatchPrefix(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Adm', IRoleManager::SEARCH_PREFIX, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'ADM', IRoleManager::SEARCH_PREFIX, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'Edi', IRoleManager::SEARCH_PREFIX, 0));
	}

	public function testApplySingleMatchPrefixCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Adm', IRoleManager::SEARCH_PREFIX, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'adm', IRoleManager::SEARCH_PREFIX, IRoleManager::OPTION_CASE_SENSITIVE));
	}

	public function testApplySingleMatchSuffix(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'min', IRoleManager::SEARCH_SUFFIX, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'MIN', IRoleManager::SEARCH_SUFFIX, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'edi', IRoleManager::SEARCH_SUFFIX, 0));
	}

	public function testApplySingleMatchSuffixCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'min', IRoleManager::SEARCH_SUFFIX, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'MIN', IRoleManager::SEARCH_SUFFIX, IRoleManager::OPTION_CASE_SENSITIVE));
	}

	public function testApplySingleMatchWildcard(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'A*', IRoleManager::SEARCH_WILDCARD, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', '*in', IRoleManager::SEARCH_WILDCARD, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'A*in', IRoleManager::SEARCH_WILDCARD, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'E*', IRoleManager::SEARCH_WILDCARD, 0));
	}

	public function testApplySingleMatchRegex(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin1', 'Admin\d', IRoleManager::SEARCH_REGEX, 0));
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Admin', IRoleManager::SEARCH_REGEX, 0));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'Admin\d', IRoleManager::SEARCH_REGEX, 0));
	}

	public function testApplySingleMatchRegexCaseSensitive(): void
	{
		$mgr = $this->createRoleManager();
		// Case-sensitive regex match
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'Admin', IRoleManager::SEARCH_REGEX, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'admin', IRoleManager::SEARCH_REGEX, IRoleManager::OPTION_CASE_SENSITIVE));
		// Case-insensitive regex match
		$this->assertTrue($mgr->exposedApplySingleMatch('Admin', 'admin', IRoleManager::SEARCH_REGEX, 0));
	}

	public function testApplySingleMatchUnknownMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertFalse($mgr->exposedApplySingleMatch('Admin', 'pattern', 'unknown', 0));
	}

	public function testParseRolesFromValueWithString(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue('Admin, Editor, Viewer');
		$this->assertSame(['Admin', 'Editor', 'Viewer'], $roles);
	}

	public function testParseRolesFromValueWithStringTrimsWhitespace(): void
	{
		$mgr = $this->createRoleManager();
		$roles = $mgr->exposedParseRolesFromValue('  Admin ,  Editor  ');
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testParseRolesFromValueWithStringFiltersEmpty(): void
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

	public function testParseRolesFromValueSkipsInvalidArrayElements(): void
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
}

/**
 * Concrete implementation of TArrayRoleManager for testing.
 * TArrayRoleManager is abstract, so we need a concrete class.
 */
class TArrayRoleManagerImpl extends TArrayRoleManager
{
	public function addRole($role): void
	{
		parent::addRole($role);
	}

	public function removeRole($role): bool
	{
		return parent::removeRole($role);
	}

	public function clearRoles(): void
	{
		parent::clearRoles();
	}

	public function getRoles(): array
	{
		return parent::getRoles();
	}

	public function publicMarkInitialized(): void
	{
		parent::markInitialized();
	}

	public function getIsInitialized(): bool
	{
		return parent::getIsInitialized();
	}

	protected function countRolesMatching(string $pattern, string $mode, int $options): int
	{
		return parent::countRolesMatching($pattern, $mode, $options);
	}

	protected function fetchRolesMatching(string $pattern, string $mode, int $options, int $offset, ?int $limit): array
	{
		return parent::fetchRolesMatching($pattern, $mode, $options, $offset, $limit);
	}

	public function exposedGetIsInitializedExceptionKey(): string
	{
		return $this->getIsInitializedExceptionKey();
	}

	public function exposedCountRolesMatching(string $pattern, string $mode, int $options): int
	{
		return $this->countRolesMatching($pattern, $mode, $options);
	}

	public function exposedFetchRolesMatching(string $pattern, string $mode, int $options, int $offset, ?int $limit): array
	{
		return $this->fetchRolesMatching($pattern, $mode, $options, $offset, $limit);
	}

	public function exposedWildcardToRegex(string $pattern, bool $caseSensitive): string
	{
		return $this->wildcardToRegex($pattern, $caseSensitive);
	}

	public function exposedApplySingleMatch(string $role, string $pattern, string $mode, int $option): bool
	{
		return $this->applySingleMatch($role, $pattern, $mode, $option);
	}

	public function exposedParseRolesFromValue($value): array
	{
		return $this->parseRolesFromValue($value);
	}

	public function getDirectRoles(): array
	{
		return parent::getDirectRoles();
	}
}
