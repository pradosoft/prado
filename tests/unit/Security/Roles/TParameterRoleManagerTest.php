<?php

/**
 * TParameterRoleManagerTest
 *
 * Tests for {@see \Prado\Security\Roles\TParameterRoleManager}.
 *
 * @requires PHPUnit >= 10.0
 */

namespace Prado\Test\Unit\Security\Roles;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Prado\Security\Roles\TParameterRoleManager;
use Prado\Exceptions\TInvalidOperationException;

class TParameterRoleManagerTest extends TRoleManagerContractTestCase
{
	/**
	 * @return TParameterRoleManagerImpl
	 */
	protected function createRoleManager(): \Prado\Security\Roles\TRoleManager
	{
		return new TParameterRoleManagerImpl();
	}

	public function testGetRolesParameterKeyReturnsNullByDefault(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertNull($mgr->getRolesParameterKey());
	}

	public function testSetRolesParameterKeySetsValue(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->setRolesParameterKey('app.roles');
		$this->assertSame('app.roles', $mgr->getRolesParameterKey());
	}

	public function testSetRolesParameterKeyConvertsEmptyStringToNull(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->setRolesParameterKey('');
		$this->assertNull($mgr->getRolesParameterKey());
	}

	public function testSetRolesParameterKeyConvertsNonStringToString(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->setRolesParameterKey(123);
		$this->assertSame('123', $mgr->getRolesParameterKey());
	}

	public function testSetRolesParameterKeyThrowsAfterInit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->markInitialized();
		$this->expectException(TInvalidOperationException::class);
		$mgr->setRolesParameterKey('app.roles');
	}

	public function testRoleInBothStoresIsCountedOnce(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->markInitialized();
		$mgr->addRole('admin');
		$mgr->addRole('Zed');
		$mgr->addRole('Beta');

		$this->assertSame(3, $mgr->getRoleCount());
		$this->assertSame(['Admin', 'Beta', 'Zed'], $mgr->getRoles());
		$this->assertSame(3, $mgr->findRoles('*')['total']);
	}

	public function testAddRoleBeforeInitAddsToParentRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->markInitialized();
		$this->assertTrue($mgr->roleExists('Admin'));
	}

	public function testAddRoleAfterInitAddsToParameterRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->markInitialized();
		$mgr->addRole('Editor');
		$this->assertTrue($mgr->roleExists('Editor'));
	}

	public function testAddRoleCaseInsensitiveInParameterRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->markInitialized();
		$mgr->addRole('Admin');
		$mgr->addRole('ADMIN');
		$this->assertCount(1, $mgr->getRoles());
	}

	public function testRemoveRoleRemovesFromParentRolesWhenNotInitialized(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->removeRole('Admin');
		$this->assertFalse($mgr->roleExists('Admin'));
	}

	public function testRemoveRoleRemovesFromParameterRolesWhenInitialized(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->markInitialized();
		$mgr->addRole('Editor');
		$mgr->removeRole('Editor');
		$this->assertFalse($mgr->roleExists('Editor'));
	}

	public function testRemoveRoleReturnsTrueWhenRemovedFromParent(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$result = $mgr->removeRole('Admin');
		$this->assertTrue($result);
	}

	public function testRemoveRoleReturnsTrueWhenRemovedFromParameterRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->markInitialized();
		$mgr->addRole('Editor');
		$result = $mgr->removeRole('Editor');
		$this->assertTrue($result);
	}

	public function testRemoveRoleReturnsFalseWhenNotFound(): void
	{
		$mgr = $this->createRoleManager();
		$result = $mgr->removeRole('Nobody');
		$this->assertFalse($result);
	}

	public function testClearRolesClearsBothParentAndParameterRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->markInitialized();
		$mgr->addRole('Editor');
		$mgr->clearRoles();
		$this->assertFalse($mgr->roleExists('Admin'));
		$this->assertFalse($mgr->roleExists('Editor'));
		$this->assertEquals(0, $mgr->getRoleCount());
	}

	public function testCountRolesMatchingIncludesBothParentAndParameterRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->markInitialized();
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');

		$count = $mgr->exposedCountRolesMatching('*', \Prado\Security\Roles\IRoleManager::SEARCH_WILDCARD, 0);
		$this->assertEquals(3, $count);
	}

	public function testCountRolesMatchingWithWildcardShortCircuit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->markInitialized();
		$mgr->addRole('Editor');

		$count = $mgr->exposedCountRolesMatching('*', \Prado\Security\Roles\IRoleManager::SEARCH_WILDCARD, 0);
		$this->assertEquals(2, $count);
	}

	public function testFetchRolesMatchingIncludesBothParentAndParameterRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->markInitialized();
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');

		$roles = $mgr->exposedFetchRolesMatching('*', \Prado\Security\Roles\IRoleManager::SEARCH_WILDCARD, 0, 0, null);
		$this->assertCount(3, $roles);
	}

	public function testFetchRolesMatchingWithOffsetAndLimit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->markInitialized();
		$mgr->addRole('Editor');
		$mgr->addRole('Viewer');
		$mgr->addRole('Author');

		$roles = $mgr->exposedFetchRolesMatching('*', \Prado\Security\Roles\IRoleManager::SEARCH_WILDCARD, 0, 1, 2);
		$this->assertCount(2, $roles);
	}

	public function testGetIsInitializedExceptionKey(): void
	{
		$mgr = $this->createRoleManager();
		$key = $mgr->exposedGetIsInitializedExceptionKey();
		$this->assertSame('paramrolemanager_property_unchangeable', $key);
	}

	public function testSerializeParameterRolesWithSerialize(): void
	{
		$mgr = $this->createRoleManager();
		$result = $mgr->exposedSerializeParameterRoles(['Admin', 'Editor'], true);
		$this->assertSame('Admin,Editor', $result);
	}

	public function testSerializeParameterRolesWithoutSerialize(): void
	{
		$mgr = $this->createRoleManager();
		$result = $mgr->exposedSerializeParameterRoles('Admin,Editor', false);
		$this->assertSame(['Admin', 'Editor'], $result);
	}
}

/**
 * Concrete implementation of TParameterRoleManager for testing.
 */
class TParameterRoleManagerImpl extends TParameterRoleManager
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

	public function markInitialized(): void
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

	public function exposedCountRolesMatching(string $pattern, string $mode, int $options): int
	{
		return $this->countRolesMatching($pattern, $mode, $options);
	}

	public function exposedFetchRolesMatching(string $pattern, string $mode, int $options, int $offset, ?int $limit): array
	{
		return $this->fetchRolesMatching($pattern, $mode, $options, $offset, $limit);
	}

	public function exposedGetIsInitializedExceptionKey(): string
	{
		return $this->getIsInitializedExceptionKey();
	}

	public function exposedSerializeParameterRoles($roles, $serialize)
	{
		return $this->serializeParameterRoles($roles, $serialize);
	}

	public function getDirectRoles(): array
	{
		return parent::getDirectRoles();
	}
}
