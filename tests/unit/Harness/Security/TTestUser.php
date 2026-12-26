<?php

/**
 * TTestUser class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\Security;

use Prado\Security\IUserManager;
use Prado\Security\TUser;
use Prado\Test\Unit\Harness\Traits\TCallCollectorTrait;

/**
 * TTestUser — universal test-fixture subclass of {@see TUser}.
 *
 * Adds a small set of writable extra properties exercised by Security-area
 * unit tests (e.g. extra per-user attributes loaded from {@see TUserManager}
 * configuration are applied via {@see TComponent::setSubProperty()}, which
 * resolves `set<Name>()` setters on the user class).  The setter list here is
 * the union of what the test fixtures need:
 *
 * - `AccountId` — string, used by per-user extra-property loading tests.
 * - `Email`     — string, used by guest extra-property tests.
 * - `Department`— string, used by combined extra-property tests.
 *
 * Setter calls are recorded through {@see TCallCollectorTrait}, so tests can
 * introspect invocation order and counts via {@see getCollectedCallCount()}
 * and {@see getCollectedCalls()} without bespoke per-setter counters.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TTestUser extends TUser
{
	use TCallCollectorTrait;

	/** @var string Extra account-ID property, set via {@see setAccountId()}. */
	protected string $_accountId = '';

	/** @var string Extra email property, set via {@see setEmail()}. */
	protected string $_email = '';

	/** @var string Extra department property, set via {@see setDepartment()}. */
	protected string $_department = '';

	public function __construct(IUserManager $manager)
	{
		parent::__construct($manager);
	}

	public function getAccountId(): string
	{
		return $this->_accountId;
	}

	public function setAccountId(string $value): void
	{
		$this->collectCall();
		$this->_accountId = $value;
	}

	public function getEmail(): string
	{
		return $this->_email;
	}

	public function setEmail(string $value): void
	{
		$this->collectCall();
		$this->_email = $value;
	}

	public function getDepartment(): string
	{
		return $this->_department;
	}

	public function setDepartment(string $value): void
	{
		$this->collectCall();
		$this->_department = $value;
	}
}
