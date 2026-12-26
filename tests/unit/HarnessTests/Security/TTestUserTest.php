<?php

/**
 * TTestUserTest class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\HarnessTests\Security;

use Prado\Test\Unit\Harness\Security\TTestUser;
use Prado\Security\TUser;
use Prado\Security\TUserManager;

/**
 * Tests for {@see TTestUser}, the recording {@see TUser} fixture.
 *
 */
class TTestUserTest extends \PHPUnit\Framework\TestCase
{
	private function newUser(): TTestUser
	{
		return new TTestUser(new TUserManager());
	}

	public function testIsTUserSubclass(): void
	{
		$this->assertInstanceOf(TUser::class, $this->newUser());
	}

	public function testExtraProperties_defaultToEmptyString(): void
	{
		$user = $this->newUser();
		$this->assertSame('', $user->getAccountId());
		$this->assertSame('', $user->getEmail());
		$this->assertSame('', $user->getDepartment());
	}

	public function testExtraProperties_roundTrip(): void
	{
		$user = $this->newUser();
		$user->setAccountId('acc-1');
		$user->setEmail('a@b.c');
		$user->setDepartment('Eng');
		$this->assertSame('acc-1', $user->getAccountId());
		$this->assertSame('a@b.c', $user->getEmail());
		$this->assertSame('Eng', $user->getDepartment());
	}

	public function testSetSubProperty_resolvesSetters(): void
	{
		// Mirrors how TUserManager applies extra per-user attributes.
		$user = $this->newUser();
		$user->setSubProperty('AccountId', 'acc-9');
		$this->assertSame('acc-9', $user->getAccountId());
	}

	public function testSetters_recordCallsViaCollectorTrait(): void
	{
		$user = $this->newUser();
		$user->setAccountId('x');
		$user->setEmail('y');
		$user->setEmail('z');
		$this->assertSame(1, $user->getCollectedCallCount('setAccountId'));
		$this->assertSame(2, $user->getCollectedCallCount('setEmail'));
		$this->assertSame(0, $user->getCollectedCallCount('setDepartment'));
	}

	public function testSetters_recordPositionalArguments(): void
	{
		$user = $this->newUser();
		$user->setEmail('a@b.c');
		$this->assertSame([['a@b.c']], $user->getCollectedCalls('setEmail'));
	}

	public function testCollectedCallLog_isSequentialAcrossSetters(): void
	{
		$user = $this->newUser();
		$user->setAccountId('a');
		$user->setDepartment('d');

		$log = $user->getCollectedCalls();
		$this->assertSame('setAccountId', $log[0]['method']);
		$this->assertSame(['a'], $log[0]['args']);
		$this->assertSame('setDepartment', $log[1]['method']);
		$this->assertSame(['d'], $log[1]['args']);
	}

	public function testResetCollectedCalls_clearsLog(): void
	{
		$user = $this->newUser();
		$user->setEmail('y');
		$user->resetCollectedCalls();
		$this->assertSame(0, $user->getCollectedCallCount());
	}
}
