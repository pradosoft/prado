<?php

/**
 * TUserRoleManagerTest
 *
 * Tests for {@see \Prado\Security\Roles\TUserRoleManager}.
 *
 * @requires PHPUnit >= 10.0
 */

namespace Prado\Test\Unit\Security\Roles;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Prado\Security\Roles\TUserRoleManager;
use Prado\Security\IUserManager;
use Prado\Security\TUserManager;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidOperationException;

class TUserRoleManagerTest extends TRoleManagerContractTestCase
{
	/**
	 * @return TUserRoleManagerImpl
	 */
	protected function createRoleManager(): \Prado\Security\Roles\TRoleManager
	{
		return new TUserRoleManagerImpl();
	}

	public function testGetUserManagerReturnsNullByDefault(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertNull($mgr->getUserManager());
	}

	public function testSetUserManagerWithObject(): void
	{
		$userMgr = $this->createMock(TUserManager::class);
		$mgr = $this->createRoleManager();
		$mgr->setUserManager($userMgr);
		$this->assertSame($userMgr, $mgr->getUserManager());
	}

	public function testSetUserManagerWithNull(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->setUserManager(null);
		$this->assertNull($mgr->getUserManager());
	}

	public function testSetUserManagerThrowsAfterInit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->markInitialized();
		$userMgr = $this->createMock(TUserManager::class);
		$this->expectException(TInvalidOperationException::class);
		$mgr->setUserManager($userMgr);
	}

	public function testSetUserManagerThrowsOnInvalidType(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TConfigurationException::class);
		$mgr->setUserManager(new \stdClass());
	}

	public function testInitThrowsWhenUserManagerIsNull(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TConfigurationException::class);
		$this->expectExceptionMessage('TUserRoleManager.UserManager must be assigned a value.');
		$mgr->init(null);
	}

	public function testInitThrowsWhenUserManagerModuleNotFound(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->setUserManager('nonexistent');
		$this->expectException(TConfigurationException::class);
		$this->expectExceptionMessage("TUserRoleManager.UserManager 'nonexistent' does not refer to an ID of application module.");
		$mgr->init(null);
	}

	public function testInitThrowsWhenUserManagerIsWrongType(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->setUserManager('invalid_type');
		$mgr->mockApp->registerModule('invalid_type', new \stdClass());
		$this->expectException(TConfigurationException::class);
		$this->expectExceptionMessage("TUserRoleManager.UserManager 'invalid_type' does not refer to a valid IUserManager application module.");
		$mgr->init(null);
	}

	public function testLoadUserManagerRolesWithUserManager(): void
	{
		$userMgr = $this->createMock(TUserManager::class);
		$userMgr->method('getUniqueRoles')->willReturn(['Admin', 'Editor']);

		$mgr = $this->createRoleManager();
		$mgr->setUserManager($userMgr);
		$mgr->loadUserManagerRoles(null, null);

		$this->assertTrue($mgr->roleExists('Admin'));
		$this->assertTrue($mgr->roleExists('Editor'));
	}

	public function testLoadUserManagerRolesWithEmptyRoles(): void
	{
		$userMgr = $this->createMock(TUserManager::class);
		$userMgr->method('getUniqueRoles')->willReturn([]);

		$mgr = $this->createRoleManager();
		$mgr->setUserManager($userMgr);
		$mgr->loadUserManagerRoles(null, null);

		$this->assertEquals(0, $mgr->getRoleCount());
	}

	public function testLoadUserManagerRolesSkipsAManagerWithoutUniqueRoles(): void
	{
		$userMgr = $this->createMock(\Prado\Security\IUserManager::class);

		$mgr = $this->createRoleManager();
		$mgr->setUserManager($userMgr);
		$mgr->loadUserManagerRoles(null, null);

		$this->assertEquals(0, $mgr->getRoleCount());
	}

	public function testExposedGetUserManager(): void
	{
		$userMgr = $this->createMock(TUserManager::class);
		$mgr = $this->createRoleManager();
		$mgr->setUserManager($userMgr);
		$this->assertSame($userMgr, $mgr->exposedGetUserManager());
	}
}

/**
 * Concrete implementation of TUserRoleManager for testing.
 */
class TUserRoleManagerImpl extends TUserRoleManager
{
	public MockApplication $mockApp;

	public function __construct()
	{
		$this->mockApp = new MockApplication();
		parent::__construct();
	}

	public function getApplication(): MockApplication
	{
		return $this->mockApp;
	}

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

	public function exposedGetUserManager()
	{
		return $this->getUserManager();
	}

	public function getDirectRoles(): array
	{
		return parent::getDirectRoles();
	}
}

class MockApplication
{
	public array $modules = [];
	public MockParameterList $parameters;

	public function __construct()
	{
		$this->parameters = new MockParameterList();
	}

	public function getModule(string $id): mixed
	{
		return $this->modules[$id] ?? null;
	}

	public function registerModule(string $id, object $module): void
	{
		$this->modules[$id] = $module;
	}

	public function getParameters(): MockParameterList
	{
		return $this->parameters;
	}

	public function getConfigurationType(): string
	{
		return 'php';
	}

	public function getConfigurationFileExt(): string
	{
		return '.php';
	}

	public function getRuntimePath(): string
	{
		return '/tmp';
	}

	public function getMode(): string
	{
		return 'Debug';
	}

	public function attachEventHandler(string $event, callable $handler, int $priority = 0): void
	{
	}

	public function getModulesByType(string $type): array
	{
		return [];
	}
}

class MockParameterList
{
	private array $params = [];

	public function set(string $key, mixed $value): void
	{
		$this->params[$key] = $value;
	}

	public function offsetExists($key): bool
	{
		return isset($this->params[$key]);
	}

	public function offsetGet($key): mixed
	{
		return $this->params[$key] ?? null;
	}

	public function offsetSet($key, $value): void
	{
		$this->params[$key] = $value;
	}

	public function offsetUnset($key): void
	{
		unset($this->params[$key]);
	}
}
