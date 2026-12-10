<?php

namespace Prado\Test\Unit\IO\Socket;

use Prado\Exceptions\TSocketException;
use Prado\IO\Socket\TSocketServerAction;
use Prado\IO\Socket\TSocketServerModule;
use Prado\IO\TTextWriter;
use Prado\Shell\TShellWriter;
use Prado\Test\Unit\PradoUnit;

/** A module whose serve() is a no-op, so actionServe can be driven without blocking. */
class StubSocketServerModule extends TSocketServerModule
{
	public bool $served = false;

	public function serve(): bool
	{
		$this->served = true;
		return true;
	}
}

/** A text writer that keeps every written byte, so flushed output can still be inspected. */
class CapturingTextWriter extends TTextWriter
{
	public string $captured = '';

	public function write($str)
	{
		$this->captured .= $str;
		parent::write($str);
	}
}

/** A module whose serve() fails as a bind would. */
class FailingSocketServerModule extends TSocketServerModule
{
	public function serve(): bool
	{
		throw new TSocketException(98, 'Address already in use');
	}
}

/** A module of a class that is not a socket server module. */
class PlainSocketServerActionTestModule extends \Prado\TModule
{
}

/** An action that resolves a module class that is not a socket server module. */
class OtherModuleSocketServerAction extends TSocketServerAction
{
	public function getModuleClass(): string
	{
		return PlainSocketServerActionTestModule::class;
	}
}

class TSocketServerActionTest extends \PHPUnit\Framework\TestCase
{
	private TSocketServerAction $action;
	private CapturingTextWriter $capture;

	protected function setUp(): void
	{
		$this->action = new TSocketServerAction();
		$this->capture = new CapturingTextWriter();
		$this->action->setWriter(new TShellWriter($this->capture));
	}

	public function testModuleClassIsTheSocketServerModule()
	{
		self::assertSame(TSocketServerModule::class, $this->action->getModuleClass());
	}

	public function testInjectedModuleIsReturnedWithoutResolving()
	{
		$module = new TSocketServerModule();
		$this->action->setSocketServerModule($module);
		self::assertSame($module, $this->action->getSocketServerModule());
	}

	public function testGetModuleReturnsNullWhenNoneIsConfigured()
	{
		// The test application registers no TSocketServerModule; resolution reports none.
		self::assertNull($this->action->getSocketServerModule());
	}

	public function testAddressOverrideCoercion()
	{
		self::assertNull($this->action->getAddress());
		$this->action->setAddress('127.0.0.1');
		self::assertSame('127.0.0.1', $this->action->getAddress());
		$this->action->setAddress('');
		self::assertNull($this->action->getAddress(), 'An empty address clears the override.');
		$this->action->setAddress('127.0.0.1');
		$this->action->setAddress(null);
		self::assertNull($this->action->getAddress(), 'Null clears the override.');
	}

	public function testPortOverrideCoercion()
	{
		self::assertNull($this->action->getPort());
		$this->action->setPort('8080');
		self::assertSame(8080, $this->action->getPort(), 'A numeric string becomes an int.');
		$this->action->setPort('');
		self::assertNull($this->action->getPort(), 'An empty port clears the override.');
		$this->action->setPort(8080);
		$this->action->setPort(null);
		self::assertNull($this->action->getPort(), 'Null clears the override.');
	}

	public function testOptionsAreServeAddressAndPort()
	{
		self::assertSame(['address', 'port'], $this->action->options('serve'));
		self::assertSame([], $this->action->options('other'));
	}

	public function testOptionAliases()
	{
		self::assertSame(['a' => 'address', 'p' => 'port'], $this->action->optionAliases());
	}

	public function testActionServeAppliesOverridesAndRunsTheModule()
	{
		$module = new StubSocketServerModule();
		$this->action->setSocketServerModule($module);
		$this->action->setAddress('127.0.0.1');
		$this->action->setPort('9999');

		self::assertTrue($this->action->actionServe([]));
		self::assertTrue($module->served, 'actionServe runs the module.');
		self::assertSame('127.0.0.1', $module->getAddress(), 'The address override reaches the module.');
		self::assertSame(9999, $module->getPort(), 'The port override reaches the module.');
	}

	public function testActionServeAppliesOnlyTheOverridesGiven()
	{
		$module = (new StubSocketServerModule())->setAddress('10.0.0.1')->setPort(9000);
		$this->action->setSocketServerModule($module);
		$this->action->setAddress('127.0.0.1');
		self::assertTrue($this->action->actionServe([]));
		self::assertSame(['127.0.0.1', 9000], [$module->getAddress(), $module->getPort()], 'Only the address is overridden.');

		$other = (new StubSocketServerModule())->setAddress('10.0.0.1')->setPort(9000);
		$action = new TSocketServerAction();
		$action->setWriter(new TShellWriter($this->capture));
		$action->setSocketServerModule($other);
		$action->setPort('9001');
		self::assertTrue($action->actionServe([]));
		self::assertSame(['10.0.0.1', 9001], [$other->getAddress(), $other->getPort()], 'Only the port is overridden.');
	}

	public function testActionServeReturnsTrueWhenNoModule()
	{
		self::assertTrue($this->action->actionServe([]), 'A missing module is reported, not fatal.');
	}

	public function testActionServeAnnouncesTheResolvedEndpoint()
	{
		$module = new StubSocketServerModule();
		$module->setAddress('127.0.0.1')->setPort(9000);
		$this->action->setSocketServerModule($module);

		self::assertTrue($this->action->actionServe([]));
		self::assertTrue($module->served, 'A valid endpoint runs the module.');
		self::assertStringContainsString('Socket server listening on tcp://127.0.0.1:9000', $this->capture->captured);
	}

	public function testActionServeReportsAMisconfiguredEndpointAsAnError()
	{
		$module = new StubSocketServerModule();   // port 0, no explicit endpoint: getEndpoint() throws
		$this->action->setSocketServerModule($module);

		self::assertTrue($this->action->actionServe([]), 'A misconfigured endpoint is reported, not fatal.');
		self::assertFalse($module->served, 'A misconfigured endpoint never starts the server.');
		self::assertStringContainsString('Error', $this->capture->captured, 'The misconfiguration is written as a shell error.');
	}

	public function testActionServeReportsAMissingModule()
	{
		self::assertTrue($this->action->actionServe([]));
		self::assertStringContainsString('is not found', $this->capture->captured);
	}

	public function testTheModuleIsResolvedFromTheApplication()
	{
		$app = \Prado::getApplication();
		$modules = PradoUnit::getProp($app, '_modules');
		$module = new StubSocketServerModule();
		$app->setModule('socketServerActionTest', $module);
		try {
			self::assertSame($module, $this->action->getSocketServerModule(), 'The configured module is found by type.');
			self::assertSame($module, $this->action->getSocketServerModule(), 'The resolution is cached.');
		} finally {
			PradoUnit::setProp($app, '_modules', $modules);
		}
	}

	public function testAModuleOfTheClassThatIsNotASocketServerModuleIsSkipped()
	{
		$app = \Prado::getApplication();
		$modules = PradoUnit::getProp($app, '_modules');
		$app->setModule('socketServerActionPlain', new PlainSocketServerActionTestModule());
		$action = new OtherModuleSocketServerAction();
		$action->setWriter(new TShellWriter($this->capture));
		try {
			self::assertNull($action->getSocketServerModule(), 'Only a socket server module is returned.');
			self::assertStringContainsString('is not found', $this->capture->captured);
		} finally {
			PradoUnit::setProp($app, '_modules', $modules);
		}
	}

	public function testActionServeReportsAFailedBindAsAnError()
	{
		$this->action->setSocketServerModule((new FailingSocketServerModule())->setAddress('127.0.0.1')->setPort(9000));
		self::assertTrue($this->action->actionServe([]), 'A failed bind is reported, not fatal.');
		self::assertStringContainsString('Address already in use', $this->capture->captured);
	}

	public function testResolutionIsCachedAfterAMissAndDoesNotReportTwice()
	{
		self::assertNull($this->action->getSocketServerModule(), 'The first resolution finds no module.');
		self::assertStringContainsString('is not found', $this->capture->captured);

		$this->capture->captured = '';
		self::assertNull($this->action->getSocketServerModule(), 'The cached miss returns null again.');
		self::assertSame('', $this->capture->captured, 'A cached miss does not re-resolve or re-report.');
	}
}
