<?php

/**
 * TConfigRoleManagerTest
 *
 * Tests for {@see \Prado\Security\Roles\TConfigRoleManager}.
 *
 * @requires PHPUnit >= 10.0
 */

namespace Prado\Test\Unit\Security\Roles;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Prado\Security\Roles\TConfigRoleManager;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Xml\TXmlDocument;
use Prado\Xml\TXmlElement;
use Prado\TApplication;

class TConfigRoleManagerTest extends TRoleManagerContractTestCase
{
	/**
	 * @return TConfigRoleManagerImpl
	 */
	protected function createRoleManager(): \Prado\Security\Roles\TRoleManager
	{
		return new TConfigRoleManagerImpl();
	}

	public function testInitLoadsRolesFromXmlConfiguration(): void
	{
		$doc = new TXmlDocument('1.0', 'utf-8');
		$doc->loadFromString('<module><role name="Editor" /><role name="Admin" /></module>');
		$mgr = $this->createRoleManager();
		$mgr->init($doc);

		$this->assertSame(['Admin', 'Editor'], $mgr->getRoles());
		$this->assertTrue($mgr->getIsInitialized());
	}

	public function testInitLoadsRolesFromPhpConfiguration(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->init(['roles' => 'Editor, Admin']);

		$this->assertSame(['Admin', 'Editor'], $mgr->getRoles());
	}

	public function testInitWithoutConfigurationHasNoRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->init(null);

		$this->assertSame([], $mgr->getRoles());
		$this->assertTrue($mgr->getIsInitialized());
	}

	public function testGetRolesFileReturnsNullByDefault(): void
	{
		$mgr = $this->createRoleManager();
		$this->assertNull($mgr->getRolesFile());
	}

	public function testSetRolesFileThrowsAfterInit(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->markInitialized();
		$this->expectException(TInvalidOperationException::class);
		$mgr->setRolesFile('Test.namespace');
	}

	public function testSetRolesFileThrowsOnInvalidPath(): void
	{
		$mgr = $this->createRoleManager();
		$this->expectException(TConfigurationException::class);
		$mgr->setRolesFile('Invalid.Namespace.Path');
	}

	public function testConfigXml2PhpWithNullNode(): void
	{
		$mgr = $this->createRoleManager();
		$result = $mgr->exposedConfigXml2Php(null);
		$this->assertSame([], $result);
	}

	public function testConfigXml2PhpWithEmptyNode(): void
	{
		$mgr = $this->createRoleManager();
		$xml = new TXmlElement('<module/>');
		$result = $mgr->exposedConfigXml2Php($xml);
		$this->assertSame([], $result);
	}

	public function testLoadRoleDataFromPhpWithNoRolesKey(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->exposedLoadRoleDataFromPhp([]);
		$this->assertEmpty($mgr->getRoles());
	}

	public function testLoadRoleDataFromPhpWithCommaString(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->exposedLoadRoleDataFromPhp(['roles' => 'Admin, Editor']);
		$this->assertCount(2, $mgr->getRoles());
	}

	public function testLoadRoleDataFromPhpWithFlatArray(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->exposedLoadRoleDataFromPhp(['roles' => ['Admin', 'Editor']]);
		$this->assertCount(2, $mgr->getRoles());
	}

	public function testLoadRoleDataMergesInlineAndFileRoles(): void
	{
		$mgr = $this->createRoleManager();
		$mgr->addRole('Admin');
		$mgr->exposedLoadRoleDataFromPhp(['roles' => 'Editor']);
		$this->assertCount(2, $mgr->getRoles());
	}
}

/**
 * Concrete implementation of TConfigRoleManager for testing.
 */
class TConfigRoleManagerImpl extends TConfigRoleManager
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

	public function exposedConfigXml2Php(?TXmlElement $xmlNode): array
	{
		return $this->configXml2Php($xmlNode);
	}

	public function exposedLoadRoleDataFromPhp(array $config): void
	{
		$this->loadRoleDataFromPhp($config);
	}

	public function exposedGetRolesFile(): ?string
	{
		return $this->getRolesFile();
	}

	public function exposedSetRolesFile($value): void
	{
		$this->setRolesFile($value);
	}

	public function getDirectRoles(): array
	{
		return parent::getDirectRoles();
	}
}