<?php

/**
 * TDbRoleManagerTest
 *
 * Tests for {@see \Prado\Security\Roles\TDbRoleManager}.
 *
 * @requires PHPUnit >= 10.0
 */

namespace Prado\Test\Unit\Security\Roles;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Prado\Security\Roles\TDbRoleManager;
use Prado\Security\Roles\IRoleManager;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Data\TDbConnection;
use Prado\Data\TDataSourceConfig;
use Prado\Data\DataGateway\TTableGateway;
use Prado\Data\DataGateway\TSqlCriteria;

class TDbRoleManagerTest extends TestCase
{
	private TDbRoleManagerTestable $manager;
	private TDbConnection|MockObject $conn;
	private TTableGateway|MockObject $gateway;

	protected function setUp(): void
	{
		$this->manager = new TDbRoleManagerTestable();
		$this->conn = $this->createMockDbConnection('mysql');
		$this->gateway = $this->createMockGateway();
		$this->manager->injectDbConnection($this->conn);
		$this->manager->injectGateway($this->gateway);
	}

	public function testGetTableNameDefaultIsRoles(): void
	{
		$this->assertSame('roles', $this->manager->getTableName());
	}

	public function testSetGetTableName(): void
	{
		$this->manager->setTableName('app_roles');
		$this->assertSame('app_roles', $this->manager->getTableName());
	}

	public function testSetTableNameAfterInitThrows(): void
	{
		$this->manager->init(null);
		$this->expectException(TInvalidOperationException::class);
		$this->manager->setTableName('other');
	}

	public function testGetRoleFieldDefaultIsRoleName(): void
	{
		$this->assertSame('role_name', $this->manager->getRoleField());
	}

	public function testSetGetRoleField(): void
	{
		$this->manager->setRoleField('name');
		$this->assertSame('name', $this->manager->getRoleField());
	}

	public function testSetRoleFieldAfterInitThrows(): void
	{
		$this->manager->init(null);
		$this->expectException(TInvalidOperationException::class);
		$this->manager->setRoleField('other');
	}

	public function testGetAutoCreateTableDefaultIsTrue(): void
	{
		$this->assertTrue($this->manager->getAutoCreateTable());
	}

	public function testSetGetAutoCreateTable(): void
	{
		$this->manager->setAutoCreateTable(false);
		$this->assertFalse($this->manager->getAutoCreateTable());
	}

	public function testGetIsInitializedExceptionKey(): void
	{
		$key = $this->manager->exposedGetIsInitializedExceptionKey();
		$this->assertSame('dbrolemanager_property_unchangeable', $key);
	}

	public function testGetAvailableSearchModesExcludesRegex(): void
	{
		$this->manager->init(null);
		$modes = $this->manager->getAvailableSearchModes();
		$this->assertContains(IRoleManager::SEARCH_EXACT, $modes);
		$this->assertContains(IRoleManager::SEARCH_PREFIX, $modes);
		$this->assertContains(IRoleManager::SEARCH_SUFFIX, $modes);
		$this->assertContains(IRoleManager::SEARCH_WILDCARD, $modes);
		$this->assertNotContains(IRoleManager::SEARCH_REGEX, $modes);
	}

	public function testNormalizeRoleNameThrowsOnEmptyString(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		$this->manager->exposedNormalizeRoleName('', 'test');
	}

	public function testNormalizeRoleNameThrowsOnWhitespaceOnly(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		$this->manager->exposedNormalizeRoleName('   ', 'test');
	}

	public function testNormalizeRoleNameThrowsOnNonString(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		$this->manager->exposedNormalizeRoleName(123, 'test');
	}

	public function testNormalizeRoleNameThrowsOnNull(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		$this->manager->exposedNormalizeRoleName(null, 'test');
	}

	public function testNormalizeRoleNameTrimsWhitespace(): void
	{
		$result = $this->manager->exposedNormalizeRoleName('  Admin  ', 'test');
		$this->assertSame('Admin', $result);
	}

	public function testRoleExistsDelegatesToCount(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(1);

		$result = $this->manager->roleExists('Admin');
		$this->assertTrue($result);
	}

	public function testRoleExistsReturnsFalseWhenNotFound(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(0);

		$result = $this->manager->roleExists('Nobody');
		$this->assertFalse($result);
	}

	public function testGetRolesReturnsFromGateway(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([
			['role_name' => 'Admin'],
			['role_name' => 'Editor'],
		]);

		$this->gateway->expects($this->once())
			->method('findAll')
			->willReturn($reader);

		$roles = $this->manager->getRoles();
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testGetRolesReturnsEmptyWhenNoRoles(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([]);

		$this->gateway->expects($this->once())
			->method('findAll')
			->willReturn($reader);

		$roles = $this->manager->getRoles();
		$this->assertSame([], $roles);
	}

	public function testRemoveRoleReturnsFalseWhenNotExists(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(0);

		$result = $this->manager->removeRole('Nobody');
		$this->assertFalse($result);
	}

	public function testRemoveRoleReturnsTrueAndDeletesWhenExists(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(1);

		$this->gateway->expects($this->once())
			->method('deleteAll');

		$result = $this->manager->removeRole('Admin');
		$this->assertTrue($result);
	}

	public function testClearRolesCallsDeleteAll(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('deleteAll')
			->with('1=1');

		$this->manager->clearRoles();
	}

	public function testCountRolesMatchingWithExactMode(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(3);

		$count = $this->manager->exposedCountRolesMatching('Admin', IRoleManager::SEARCH_EXACT, 0);
		$this->assertSame(3, $count);
	}

	public function testCountRolesMatchingWithPrefixMode(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(2);

		$count = $this->manager->exposedCountRolesMatching('Admin', IRoleManager::SEARCH_PREFIX, 0);
		$this->assertSame(2, $count);
	}

	public function testCountRolesMatchingWithSuffixMode(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(1);

		$count = $this->manager->exposedCountRolesMatching('Admin', IRoleManager::SEARCH_SUFFIX, 0);
		$this->assertSame(1, $count);
	}

	public function testCountRolesMatchingWithWildcardMode(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(5);

		$count = $this->manager->exposedCountRolesMatching('A*', IRoleManager::SEARCH_WILDCARD, 0);
		$this->assertSame(5, $count);
	}

	public function testCountRolesMatchingCaseSensitiveOption(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(1);

		$this->manager->exposedCountRolesMatching('Admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE);
	}

	public function testCountRolesMatchingWithUnsupportedModeReturnsZero(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(0);

		$count = $this->manager->exposedCountRolesMatching('pattern', 'unsupported_mode', 0);
		$this->assertSame(0, $count);
	}

	public function testFetchRolesMatchingWithLimitAndOffset(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([
			['role_name' => 'Admin'],
			['role_name' => 'Editor'],
		]);

		$this->gateway->expects($this->once())
			->method('findAll')
			->willReturn($reader);

		$roles = $this->manager->exposedFetchRolesMatching('A*', IRoleManager::SEARCH_WILDCARD, 0, 1, 2);
		$this->assertSame(['Admin', 'Editor'], $roles);
	}

	public function testFetchRolesMatchingWithOffsetOnly(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([
			['role_name' => 'Editor'],
			['role_name' => 'Viewer'],
		]);

		$this->gateway->expects($this->once())
			->method('findAll')
			->willReturn($reader);

		$roles = $this->manager->exposedFetchRolesMatching('*', IRoleManager::SEARCH_WILDCARD, 0, 1, null);
		$this->assertSame(['Editor', 'Viewer'], $roles);
	}

	public function testFetchRolesMatchingWithLimitOnly(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([
			['role_name' => 'Admin'],
		]);

		$this->gateway->expects($this->once())
			->method('findAll')
			->willReturn($reader);

		$roles = $this->manager->exposedFetchRolesMatching('*', IRoleManager::SEARCH_WILDCARD, 0, 0, 1);
		$this->assertSame(['Admin'], $roles);
	}

	public function testFetchRolesMatchingReturnsEmptyWhenNoMatch(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([]);

		$this->gateway->expects($this->once())
			->method('findAll')
			->willReturn($reader);

		$roles = $this->manager->exposedFetchRolesMatching('Nobody', IRoleManager::SEARCH_EXACT, 0, 0, null);
		$this->assertSame([], $roles);
	}

	public function testBuildSearchConditionExactMode(): void
	{
		$this->manager->init(null);
		[$where, $value] = $this->manager->exposedBuildSearchCondition('Admin', IRoleManager::SEARCH_EXACT, false);
		$this->assertSame('LOWER(role_name) = :pattern', $where);
		$this->assertSame('admin', $value);
	}

	public function testBuildSearchConditionExactModeCaseSensitive(): void
	{
		$this->manager->init(null);
		[$where, $value] = $this->manager->exposedBuildSearchCondition('Admin', IRoleManager::SEARCH_EXACT, true);
		$this->assertSame('role_name = :pattern', $where);
		$this->assertSame('Admin', $value);
	}

	public function testBuildSearchConditionPrefixMode(): void
	{
		$this->manager->init(null);
		[$where, $value] = $this->manager->exposedBuildSearchCondition('Admin', IRoleManager::SEARCH_PREFIX, false);
		$this->assertSame("LOWER(role_name) LIKE :pattern ESCAPE '!'", $where);
		$this->assertSame('admin%', $value);
	}

	public function testBuildSearchConditionSuffixMode(): void
	{
		$this->manager->init(null);
		[$where, $value] = $this->manager->exposedBuildSearchCondition('Admin', IRoleManager::SEARCH_SUFFIX, false);
		$this->assertSame("LOWER(role_name) LIKE :pattern ESCAPE '!'", $where);
		$this->assertSame('%admin', $value);
	}

	public function testBuildSearchConditionWildcardMode(): void
	{
		$this->manager->init(null);
		[$where, $value] = $this->manager->exposedBuildSearchCondition('A*min', IRoleManager::SEARCH_WILDCARD, false);
		$this->assertSame("LOWER(role_name) LIKE :pattern ESCAPE '!'", $where);
		$this->assertSame('a%min', $value);
	}

	public function testBuildSearchConditionUnsupportedMode(): void
	{
		$this->manager->init(null);
		[$where, $value] = $this->manager->exposedBuildSearchCondition('pattern', 'unsupported', false);
		$this->assertSame('1 = 0', $where);
		$this->assertSame('', $value);
	}

	public function testWildcardToSqlLike(): void
	{
		$result = $this->manager->exposedWildcardToSqlLike('A*min');
		$this->assertSame('A%min', $result);
	}

	public function testWildcardToSqlLikeWithUnderscore(): void
	{
		$result = $this->manager->exposedWildcardToSqlLike('Admin_');
		$this->assertSame('Admin_', $result);
	}

	public function testEscapeLikeValue(): void
	{
		$result = $this->manager->exposedEscapeLikeValue('100%');
		$this->assertSame('100!%', $result);
	}

	public function testEscapeLikeValueWithUnderscore(): void
	{
		$result = $this->manager->exposedEscapeLikeValue('user_name');
		$this->assertSame('user!_name', $result);
	}

	public function testEscapeLikeValueWithTheEscapeCharacter(): void
	{
		$result = $this->manager->exposedEscapeLikeValue('wow!');
		$this->assertSame('wow!!', $result);
	}

	public function testEscapeLikeValueLeavesBackslashes(): void
	{
		$result = $this->manager->exposedEscapeLikeValue('path\\to\\file');
		$this->assertSame('path\\to\\file', $result);
	}

	public function testFindRolesCombinesCountAndFetch(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([
			['role_name' => 'Admin'],
		]);

		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(3);

		$this->gateway->expects($this->once())
			->method('findAll')
			->willReturn($reader);

		$result = $this->manager->findRoles('A*', IRoleManager::SEARCH_WILDCARD, 0, 1);
		$this->assertSame(['Admin'], $result['roles']);
		$this->assertSame(3, $result['total']);
	}

	public function testGetRolePageReturnsPaginationMetadata(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([
			['role_name' => 'Admin'],
		]);

		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(3);

		$this->gateway->expects($this->once())
			->method('findAll')
			->willReturn($reader);

		$page = $this->manager->getRolePage(2, 2);
		$this->assertSame(['Admin'], $page['roles']);
		$this->assertSame(2, $page['page']);
		$this->assertSame(2, $page['pageSize']);
		$this->assertSame(2, $page['pageCount']);
		$this->assertSame(3, $page['total']);
	}

	public function testGetRolePageClampsPageToOne(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([['role_name' => 'Admin']]);

		$this->gateway->method('count')->willReturn(1);
		$this->gateway->method('findAll')->willReturn($reader);

		$page = $this->manager->getRolePage(0, 10);
		$this->assertSame(1, $page['page']);
	}

	public function testGetRolePageClampsPageSizeToOne(): void
	{
		$this->manager->init(null);
		$reader = $this->createMockDataReader([['role_name' => 'Admin']]);

		$this->gateway->method('count')->willReturn(1);
		$this->gateway->method('findAll')->willReturn($reader);

		$page = $this->manager->getRolePage(1, 0);
		$this->assertSame(1, $page['pageSize']);
	}

	public function testHasRolesReturnsFalseWhenEmpty(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(0);

		$this->assertFalse($this->manager->hasRoles());
	}

	public function testHasRolesReturnsTrueWhenNotEmpty(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(1);

		$this->assertTrue($this->manager->hasRoles());
	}

	public function testGetRoleCountDelegatesToCountGateway(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->willReturn(42);

		$this->assertSame(42, $this->manager->getRoleCount());
	}

	public function testRoleMatchesPatternWithExactMode(): void
	{
		$this->manager->init(null);
		$this->assertTrue($this->manager->roleMatchesPattern('Admin', 'Admin', IRoleManager::SEARCH_EXACT, 0));
		$this->assertFalse($this->manager->roleMatchesPattern('Admin', 'Editor', IRoleManager::SEARCH_EXACT, 0));
	}

	public function testRoleMatchesPatternWithPrefixMode(): void
	{
		$this->manager->init(null);
		$this->assertTrue($this->manager->roleMatchesPattern('Admin', 'Adm', IRoleManager::SEARCH_PREFIX, 0));
		$this->assertFalse($this->manager->roleMatchesPattern('Admin', 'Edi', IRoleManager::SEARCH_PREFIX, 0));
	}

	public function testRoleMatchesPatternWithSuffixMode(): void
	{
		$this->manager->init(null);
		$this->assertTrue($this->manager->roleMatchesPattern('Admin', 'min', IRoleManager::SEARCH_SUFFIX, 0));
		$this->assertFalse($this->manager->roleMatchesPattern('Admin', 'edi', IRoleManager::SEARCH_SUFFIX, 0));
	}

	public function testRoleMatchesPatternWithWildcardMode(): void
	{
		$this->manager->init(null);
		$this->assertTrue($this->manager->roleMatchesPattern('Admin', 'A*', IRoleManager::SEARCH_WILDCARD, 0));
		$this->assertTrue($this->manager->roleMatchesPattern('Admin', '*in', IRoleManager::SEARCH_WILDCARD, 0));
		$this->assertFalse($this->manager->roleMatchesPattern('Admin', 'E*', IRoleManager::SEARCH_WILDCARD, 0));
	}

	public function testRoleMatchesPatternWithCaseSensitiveOption(): void
	{
		$this->manager->init(null);
		$this->assertFalse($this->manager->roleMatchesPattern('Admin', 'admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE));
		$this->assertTrue($this->manager->roleMatchesPattern('Admin', 'admin', IRoleManager::SEARCH_EXACT, 0));
		$this->assertTrue($this->manager->roleMatchesPattern('Admin', 'Admin', IRoleManager::SEARCH_EXACT, IRoleManager::OPTION_CASE_SENSITIVE));
	}

	public function testFindRolesThrowsOnNegativeOffset(): void
	{
		$this->manager->init(null);
		$this->expectException(TInvalidDataValueException::class);
		$this->manager->findRoles('*', IRoleManager::SEARCH_WILDCARD, -1);
	}

	public function testFindRolesThrowsOnNegativeLimit(): void
	{
		$this->manager->init(null);
		$this->expectException(TInvalidDataValueException::class);
		$this->manager->findRoles('*', IRoleManager::SEARCH_WILDCARD, 0, -1);
	}

	public function testFindRolesThrowsOnUnavailableMode(): void
	{
		$this->manager->init(null);
		$this->expectException(TInvalidDataValueException::class);
		$this->manager->findRoles('*', 'nonexistent_mode');
	}

	public function testAddRoleInsertsARoleThatIsAbsent(): void
	{
		$this->manager->init(null);
		$this->gateway->method('count')->willReturn(0);
		$command = $this->createMock(\Prado\Data\TDbCommand::class);
		$command->expects($this->once())->method('bindValue')->with(':role', 'Admin');
		$command->expects($this->once())->method('execute');
		$this->conn->expects($this->once())
			->method('createCommand')
			->with($this->stringContains('INSERT INTO roles (role_name) VALUES (:role)'))
			->willReturn($command);

		$this->manager->addRole(' Admin ');
	}

	public function testAddRoleSkipsARoleThatExistsInAnotherCase(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('count')
			->with($this->callback(fn (TSqlCriteria $c) => $c->getCondition() === 'LOWER(role_name) = :pattern'
				&& $c->getParameters()->toArray() === [':pattern' => 'admin']))
			->willReturn(1);
		$this->conn->expects($this->never())->method('createCommand');

		$this->manager->addRole('ADMIN');
	}

	public function testFetchRolesMatchingOrdersDescendingWithTheOption(): void
	{
		$this->manager->init(null);
		$this->gateway->expects($this->once())
			->method('findAll')
			->with($this->callback(fn (TSqlCriteria $c) => $c->getOrdersBy()->toArray() === ['role_name' => 'desc']))
			->willReturn($this->createMockDataReader([['role_name' => 'B'], ['role_name' => 'A']]));

		$this->assertSame(['B', 'A'], $this->manager->exposedFetchRolesMatching('*', IRoleManager::SEARCH_WILDCARD, IRoleManager::OPTION_DESC_ORDER, 0, null));
	}

	// ── Helper methods ─────────────────────────────────────────────────────────

	private function createMockDbConnection(string $driver): TDbConnection|MockObject
	{
		$conn = $this->createMock(TDbConnection::class);
		$conn->method('getDriverName')->willReturn($driver);
		$conn->method('setActive');
		return $conn;
	}

	private function createMockGateway(): TTableGateway|MockObject
	{
		return $this->createMock(TTableGateway::class);
	}

	private function createMockDataReader(array $rows): MockObject
	{
		$reader = $this->createMock(\Prado\Data\TDbDataReader::class);
		$reader->method('readAll')->willReturn($rows);
		return $reader;
	}
}

/**
 * TDbRoleManagerTestable
 *
 * Testable subclass of TDbRoleManager that exposes protected methods
 * and allows dependency injection.
 */
class TDbRoleManagerTestable extends TDbRoleManager
{
	private TDbConnection|MockObject|null $_injectConn = null;

	public function injectDbConnection(TDbConnection $conn): void
	{
		$this->_injectConn = $conn;
	}

	public function injectGateway(TTableGateway $gateway): void
	{
		$prop = new \ReflectionProperty(TDbRoleManager::class, '_gateway');
		$prop->setAccessible(true);
		$prop->setValue($this, $gateway);
	}

	public function getDbConnection(): TDbConnection
	{
		if ($this->_injectConn !== null) {
			return $this->_injectConn;
		}
		return parent::getDbConnection();
	}

	public function exposedNormalizeRoleName($role, string $callerName): string
	{
		return $this->normalizeRoleName($role, $callerName);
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

	public function exposedBuildSearchCondition(string $pattern, string $mode, bool $caseSensitive): array
	{
		$refMethod = new \ReflectionMethod($this, 'buildSearchCondition');
		$refMethod->setAccessible(true);
		return $refMethod->invoke($this, $pattern, $mode, $caseSensitive);
	}

	public function exposedWildcardToSqlLike(string $pattern): string
	{
		$refMethod = new \ReflectionMethod($this, 'wildcardToSqlLike');
		$refMethod->setAccessible(true);
		return $refMethod->invoke($this, $pattern);
	}

	public function exposedEscapeLikeValue(string $value): string
	{
		$refMethod = new \ReflectionMethod($this, 'escapeLikeValue');
		$refMethod->setAccessible(true);
		return $refMethod->invoke($this, $value);
	}

	public function init($config): void
	{
		$this->markInitialized();
	}
}