<?php

/**
 * TRoleManagerContractTestCase class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Security\Roles;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Security\Roles\IRoleManager;
use Prado\Security\Roles\TRoleManager;

/**
 * TRoleManagerContractTestCase holds the tests every {@see TRoleManager} storage
 * passes. A test class extends it and returns its manager from
 * {@see createRoleManager()}.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
abstract class TRoleManagerContractTestCase extends TestCase
{
	/**
	 * @return TRoleManager a new, empty role manager.
	 */
	abstract protected function createRoleManager(): TRoleManager;

	public static function invalidRoleNames(): array
	{
		return [
			'empty string' => [''],
			'whitespace' => ['   '],
			'null' => [null],
			'integer' => [123],
			'array' => [['Admin']],
		];
	}

	public function testContractImplementsIRoleManager(): void
	{
		$this->assertInstanceOf(IRoleManager::class, $this->createRoleManager());
	}

	public function testContractSearchOptionsAreDistinctBits(): void
	{
		$this->assertSame(1, IRoleManager::OPTION_CASE_SENSITIVE);
		$this->assertSame(2, IRoleManager::OPTION_DESC_ORDER);
	}

	public function testContractAvailableSearchModesAreSearchConstants(): void
	{
		$modes = $this->createRoleManager()->getAvailableSearchModes();
		$this->assertNotEmpty($modes);
		$this->assertSame([], array_diff($modes, [
			IRoleManager::SEARCH_EXACT,
			IRoleManager::SEARCH_PREFIX,
			IRoleManager::SEARCH_SUFFIX,
			IRoleManager::SEARCH_WILDCARD,
			IRoleManager::SEARCH_REGEX,
		]));
	}

	#[DataProvider('invalidRoleNames')]
	public function testContractAddRoleRejectsInvalidName($role): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->addRole($role);
	}

	#[DataProvider('invalidRoleNames')]
	public function testContractRemoveRoleRejectsInvalidName($role): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->removeRole($role);
	}

	#[DataProvider('invalidRoleNames')]
	public function testContractRoleExistsRejectsInvalidName($role): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->roleExists($role);
	}

	public function testContractFindRolesRejectsUnknownMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->findRoles('test', 'invalid_mode');
	}

	public function testContractFindRolesRejectsNegativeOffset(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->findRoles('test', IRoleManager::SEARCH_WILDCARD, -1);
	}

	public function testContractFindRolesRejectsNegativeLimit(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->findRoles('test', IRoleManager::SEARCH_WILDCARD, 0, -1);
	}

	public function testContractRoleMatchesPatternRejectsUnknownMode(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TInvalidDataValueException::class);
		$mgr->roleMatchesPattern('test', 'pattern', 'invalid_mode');
	}

	public function testContractMergeRolesFromValueFormats(): void
	{
		$mgr = $this->createRoleManager();

		$mgr->mergeRolesFromValue('Admin, Editor, Viewer');
		$this->assertSame(['Admin', 'Editor', 'Viewer'], $mgr->getRoles());

		$mgr->clearRoles();
		$mgr->mergeRolesFromValue(['Admin', 'Editor', 'Viewer']);
		$this->assertSame(['Admin', 'Editor', 'Viewer'], $mgr->getRoles());

		$mgr->clearRoles();
		$mgr->mergeRolesFromValue(['Admin', ['name' => 'Editor'], 'Viewer']);
		$this->assertSame(['Admin', 'Editor', 'Viewer'], $mgr->getRoles());

		$mgr->clearRoles();
		$mgr->mergeRolesFromValue(['Admin', '', null, 123, ['invalid'], 'Editor']);
		$this->assertSame(['Admin', 'Editor'], $mgr->getRoles());
	}

	public function testContractCountsFollowAddAndRemove(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertSame(0, $mgr->getRoleCount());
		$this->assertFalse($mgr->hasRoles());

		$mgr->addRole('Admin');
		$mgr->addRole('Editor');
		$mgr->addRole('ADMIN');
		$this->assertSame(2, $mgr->getRoleCount());
		$this->assertTrue($mgr->hasRoles());
		$this->assertTrue($mgr->roleExists('admin'));

		$this->assertTrue($mgr->removeRole('Admin'));
		$this->assertFalse($mgr->removeRole('Admin'));
		$this->assertSame(1, $mgr->getRoleCount());
		$this->assertSame(['Editor'], $mgr->getRoles());
	}

	public function testContractClearRolesEmptiesTheStore(): void
	{
		$mgr = $this->createRoleManager();
		foreach (['Admin', 'Editor', 'Viewer'] as $role) {
			$mgr->addRole($role);
		}
		$this->assertSame(3, $mgr->getRoleCount());

		$mgr->clearRoles();

		$this->assertSame(0, $mgr->getRoleCount());
		$this->assertFalse($mgr->hasRoles());
		$this->assertSame([], $mgr->getRoles());
	}

	public function testContractPagingAndOrder(): void
	{
		$mgr = $this->createRoleManager();
		foreach (['Delta', 'alpha', 'Charlie', 'bravo'] as $role) {
			$mgr->addRole($role);
		}

		$this->assertSame(['alpha', 'bravo', 'Charlie', 'Delta'], $mgr->getRoles());
		$page = $mgr->findRoles('*', IRoleManager::SEARCH_WILDCARD, 1, 2);
		$this->assertSame(['bravo', 'Charlie'], $page['roles']);
		$this->assertSame(4, $page['total']);
		$desc = $mgr->findRoles('*', IRoleManager::SEARCH_WILDCARD, 0, 2, IRoleManager::OPTION_DESC_ORDER);
		$this->assertSame(['Delta', 'Charlie'], $desc['roles']);
	}
}
