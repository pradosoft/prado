<?php

namespace Prado\Test\Unit\Security;

use Prado\Security\TUserManagerPasswordMode;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\Security\TUserManager;
use Prado\TApplication;
use Prado\Test\Unit\PradoUnit;
use Prado\Xml\TXmlDocument;

class TUserManagerTest extends \PHPUnit\Framework\TestCase
{
	public static $app = null;
	public static $config = null;

	protected function setUp(): void
	{
		if (self::$app === null) {
			self::$app = new TApplication(__DIR__ . '/app');
			prado::setPathofAlias('App', __DIR__);
		}

		if (self::$config === null) {
			// Simulate a config file
			self::$config = new TXmlDocument('1.0', 'utf8');
			self::$config->loadFromString('<users><user name="Joe" password="demo"/><user name="John" password="demo" /><user name="test" password="test" roles="Reader, User"/><role name="Administrator" users="John" /><role name="Writer" users="Joe, John" /></users>');
		}
	}

	protected function tearDown(): void
	{
	}

	public function testInit()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		self::assertEquals(['joe' => 'demo', 'john' => 'demo', 'test' => 'test'], $userManager->getUsers());
		$userManager = null;
		// Test with a file
		if (is_writable(__DIR__)) {
			self::$config->saveToFile(__DIR__ . '/users.xml');
			$userManager = new TUserManager();
			$userManager->setUserFile('App.users');
			$userManager->init(new TXmlDocument()); // Empty config
			self::assertEquals(['joe' => 'demo', 'john' => 'demo', 'test' => 'test'], $userManager->getUsers());
			unlink(__DIR__ . '/users.xml');
		}
	}

	public function testUsers()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		self::assertEquals(['joe' => 'demo', 'john' => 'demo', 'test' => 'test'], $userManager->getUsers());
	}

	public function testRoles()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		self::assertEquals(['joe' => ['Writer'], 'john' => ['Administrator', 'Writer'], 'test' => ['Reader', 'User']], $userManager->getRoles());
	}

	public function testUserFile()
	{
		$userManager = new TUserManager();
		try {
			$userManager->setUserFile('invalidFile');
			self::fail('Exception TConfigurationException not thrown');
		} catch (TConfigurationException $e) {
		}
		$userManager = null;
		if (is_writable(__DIR__)) {
			self::$config->saveToFile(__DIR__ . '/users.xml');
			$userManager = new TUserManager();
			$userManager->setUserFile('App.users');
			$userManager->init(new TXmlDocument()); // Empty config
			self::assertEquals(str_replace('\\', '/', __DIR__ . '/users.xml'), str_replace('\\', '/', $userManager->getUserFile()));
			unlink(__DIR__ . '/users.xml');
			$userManager = null;
		}
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		try {
			$userManager->setUserFile('App.users');
			self::fail('Exception TInvalidOperationException not thrown');
		} catch (TInvalidOperationException $e) {
		}
	}

	public function testGuestName()
	{
		$userManager = new TUserManager();
		self::assertEquals('Guest', $userManager->getGuestName());
		$userManager->setGuestName('Invite');
		self::assertEquals('Invite', $userManager->getGuestName());
	}

	public function testPasswordMode()
	{
		$userManager = new TUserManager();
		$userManager->setPasswordMode('Clear');
		self::assertEquals(TUserManagerPasswordMode::Clear, $userManager->getPasswordMode());
		$userManager->setPasswordMode('MD5');
		self::assertEquals(TUserManagerPasswordMode::MD5, $userManager->getPasswordMode());
		$userManager->setPasswordMode('SHA1');
		self::assertEquals(TUserManagerPasswordMode::SHA1, $userManager->getPasswordMode());
		try {
			$userManager->setPasswordMode('Invalid');
			self::fail('Exception TInvalidDataValueException not thrown');
		} catch (TInvalidDataValueException $e) {
		}
	}

	public function testValidateUser()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		$userManager->setPasswordMode('Clear');
		self::assertTrue($userManager->validateUser('Joe', 'demo'));
		self::assertTrue($userManager->validateUser('JOE', 'demo'));
		self::assertFalse($userManager->validateUser('John', 'bad'));
		self::assertFalse($userManager->validateUser('Joe', 'dem'));
		self::assertFalse($userManager->validateUser('Joe', 'demo '));
		self::assertFalse($userManager->validateUser('Joe', ''));
		self::assertFalse($userManager->validateUser('Nobody', 'demo'));
	}

	public function testValidateUserHashedModes()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		foreach (['MD5' => md5('demo'), 'SHA1' => sha1('demo')] as $mode => $hash) {
			$userManager->setPasswordMode($mode);
			PradoUnit::setProp($userManager, '_users', ['joe' => $hash]);
			self::assertTrue($userManager->validateUser('Joe', 'demo'), $mode);
			self::assertFalse($userManager->validateUser('Joe', 'Demo'), $mode);
		}
	}

	public function testUser()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		$guest = $userManager->getUser(null);
		self::assertInstanceOf(\Prado\Security\TUser::class, $guest);
		self::assertTrue($guest->getIsGuest());
		$user = $userManager->getUser('joe');
		self::assertInstanceOf(\Prado\Security\TUser::class, $user);
		self::assertEquals('joe', $user->getName());
		self::assertEquals(['Writer'], $user->getRoles());
		self::assertFalse($user->getIsGuest());
		self::assertNull($userManager->getUser('badUser'));
	}

	public function testUsersWithoutANameAreSkipped()
	{
		$app = Prado::getApplication();
		$type = $app->getConfigurationType();
		$app->setConfigurationType(TApplication::CONFIG_TYPE_PHP);
		try {
			$userManager = new TUserManager();
			$userManager->setPasswordMode('Clear');
			$userManager->init(['users' => [[], ['name' => ' ', 'password' => ''], ['name' => 'Joe', 'password' => 'demo']]]);
		} finally {
			$app->setConfigurationType($type);
		}
		self::assertSame(['joe' => 'demo'], $userManager->getUsers());
		self::assertFalse($userManager->validateUser('', ''));
		self::assertNull($userManager->getUser(''));
	}

	public function testXmlUsersWithoutANameAreSkipped()
	{
		$config = new TXmlDocument('1.0', 'utf8');
		$config->loadFromString('<users><user password="" /><user name=" " /><user name="Joe" password="demo" /></users>');
		$userManager = new TUserManager();
		$userManager->setPasswordMode('Clear');
		$userManager->init($config);
		self::assertSame(['joe' => 'demo'], $userManager->getUsers());
		self::assertFalse($userManager->validateUser('', ''));
	}
}
