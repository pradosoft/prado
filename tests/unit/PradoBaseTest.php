<?php

namespace Prado\Test\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Prado\Collections\TList;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\I18N\core\MessageFormat;
use Prado\I18N\TGlobalization;
use Prado\I18N\Translation;
use Prado\Prado;
use Prado\TApplicationMode;
use Prado\Test\Unit\Harness\TNestedPathComponent;
use Prado\Test\Unit\Harness\TNestedPathObject;
use Prado\Test\Unit\Harness\Traits\TCallCollectorTrait;
use Prado\Test\Unit\Harness\Traits\TNestedPathTrait;
use Prado\Test\Unit\Harness\TTestApplication;
use Prado\Util\Log\TLogger;
use Prado\Web\TAssetManager;

class MethodVisibleTestClassA
{
	public function getPublicPropertyA()
	{
		return 'publicDataA';
	}
	protected function getProtectedPropertyA()
	{
		return 'protectedDataA';
	}
	private function getPrivatePropertyA()
	{
		return 'privateDataA';
	}
	
	//Access Self
	public function methodVisibleAAccessPublicPropertyA()
	{
		return method_exists($this, 'getPublicPropertyA');
	}
	public function methodVisibleAAccessProtectedPropertyA()
	{
		return method_exists($this, 'getProtectedPropertyA');
	}
	public function methodVisibleAAccessPrivatePropertyA()
	{
		return method_exists($this, 'getPrivatePropertyA');
	}
	public function pradoMethodVisibleAAccessPublicPropertyA()
	{
		return Prado::method_visible($this, 'getPublicPropertyA');
	}
	public function pradoMethodVisibleAAccessProtectedPropertyA()
	{
		return Prado::method_visible($this, 'getProtectedPropertyA');
	}
	public function pradoMethodVisibleAAccessPrivatePropertyA()
	{
		return Prado::method_visible($this, 'getPrivatePropertyA');
	}
	
	//Access Child
	public function methodVisibleAAccessPublicPropertyB()
	{
		return method_exists($this, 'getPublicPropertyB');
	}
	public function methodVisibleAAccessProtectedPropertyB()
	{
		return method_exists($this, 'getProtectedPropertyB');
	}
	public function methodVisibleAAccessPrivatePropertyB()
	{
		return method_exists($this, 'getPrivatePropertyB');
	}
	public function pradoMethodVisibleAAccessPublicPropertyB()
	{
		return Prado::method_visible($this, 'getPublicPropertyB');
	}
	public function pradoMethodVisibleAAccessProtectedPropertyB()
	{
		return Prado::method_visible($this, 'getProtectedPropertyB');
	}
	public function pradoMethodVisibleAAccessPrivatePropertyB()
	{
		return Prado::method_visible($this, 'getPrivatePropertyB');
	}
	
	
	public function isCallingSelfInA()
	{
		return Prado::isCallingSelf();
	}
	public function isCallingSelfClassInA()
	{
		return Prado::isCallingSelfClass();
	}
	
	public function testMethodVisibleFromClassA($tester, $instance)
	{
		//  calling self from parent
		{ // Parent calls Parent Accesses Parent
			//	Normal method_exists
			$tester->assertTrue($instance->methodVisibleAAccessPublicPropertyA());
			$tester->assertTrue($instance->methodVisibleAAccessProtectedPropertyA());
			$tester->assertTrue($instance->methodVisibleAAccessPrivatePropertyA());
			
			//	Prado method_exists
			$tester->assertTrue($instance->pradoMethodVisibleAAccessPublicPropertyA());
			$tester->assertTrue($instance->pradoMethodVisibleAAccessProtectedPropertyA());
			$tester->assertTrue($instance->pradoMethodVisibleAAccessPrivatePropertyA());
		}
		
		{ // Parent calls Child Accesses child
			//	Normal method_exists
			$tester->assertTrue($instance->methodVisibleBAccessPublicPropertyB());
			$tester->assertTrue($instance->methodVisibleBAccessProtectedPropertyB());
			$tester->assertTrue($instance->methodVisibleBAccessPrivatePropertyB());
			
			//	Prado method_exists
			$tester->assertTrue($instance->pradoMethodVisibleBAccessPublicPropertyB());
			$tester->assertTrue($instance->pradoMethodVisibleBAccessProtectedPropertyB());
			$tester->assertFalse($instance->pradoMethodVisibleBAccessPrivatePropertyB(), "Parent cannot access child private method.");
		}
		
		
		{ // Parent calls Parent Accesses Child
			//	Normal method_exists
			$tester->assertTrue($instance->methodVisibleAAccessPublicPropertyB());
			$tester->assertTrue($instance->methodVisibleAAccessProtectedPropertyB());
			$tester->assertTrue($instance->methodVisibleAAccessPrivatePropertyB());
			
			//	Prado method_exists
			$tester->assertTrue($instance->pradoMethodVisibleAAccessPublicPropertyB());
			$tester->assertTrue($instance->pradoMethodVisibleAAccessProtectedPropertyB());
			$tester->assertFalse($instance->pradoMethodVisibleAAccessPrivatePropertyB());
		}
		
		
		{ // Parent calls Child Accesses Parent
			//	Normal method_exists
			$tester->assertTrue($instance->methodVisibleBAccessPublicPropertyA());
			$tester->assertTrue($instance->methodVisibleBAccessProtectedPropertyA());
			$tester->assertTrue($instance->methodVisibleBAccessPrivatePropertyA());
			
			//	Prado method_exists
			$tester->assertTrue($instance->pradoMethodVisibleBAccessPublicPropertyA());
			$tester->assertTrue($instance->pradoMethodVisibleBAccessProtectedPropertyA());
			$tester->assertTrue($instance->pradoMethodVisibleBAccessPrivatePropertyA());
		}
	}
	
	public function testIsCallingSelfFromClassA($tester, $instance)
	{
		$tester->assertTrue($instance->isCallingSelfInA());
		$tester->assertTrue($instance->isCallingSelfInB());
	}
	
	public function testIsCallingSelfClassFromClassA($tester, $instance)
	{
		$tester->assertTrue($instance->isCallingSelfClassInA());
		$tester->assertFalse($instance->isCallingSelfClassInB());
	}
}

class MethodVisibleTestClassB extends MethodVisibleTestClassA
{
	public function getPublicPropertyB()
	{
		return 'publicDataB';
	}
	protected function getProtectedPropertyB()
	{
		return 'protectedDataB';
	}
	private function getPrivatePropertyB()
	{
		return 'privateDataB';
	}
	
	//Access Self
	public function methodVisibleBAccessPublicPropertyB()
	{
		return method_exists($this, 'getPublicPropertyB');
	}
	public function methodVisibleBAccessProtectedPropertyB()
	{
		return method_exists($this, 'getProtectedPropertyB');
	}
	public function methodVisibleBAccessPrivatePropertyB()
	{
		return method_exists($this, 'getPrivatePropertyB');
	}
	public function pradoMethodVisibleBAccessPublicPropertyB()
	{
		return Prado::method_visible($this, 'getPublicPropertyB');
	}
	public function pradoMethodVisibleBAccessProtectedPropertyB()
	{
		return Prado::method_visible($this, 'getProtectedPropertyB');
	}
	public function pradoMethodVisibleBAccessPrivatePropertyB()
	{
		return Prado::method_visible($this, 'getPrivatePropertyB');
	}
	
	// Access Parent
	public function methodVisibleBAccessPublicPropertyA()
	{
		return method_exists($this, 'getPublicPropertyA');
	}
	public function methodVisibleBAccessProtectedPropertyA()
	{
		return method_exists($this, 'getProtectedPropertyA');
	}
	public function methodVisibleBAccessPrivatePropertyA()
	{
		return method_exists($this, 'getPrivatePropertyA');
	}
	public function pradoMethodVisibleBAccessPublicPropertyA()
	{
		return Prado::method_visible($this, 'getPublicPropertyA');
	}
	public function pradoMethodVisibleBAccessProtectedPropertyA()
	{
		return Prado::method_visible($this, 'getProtectedPropertyA');
	}
	public function pradoMethodVisibleBAccessPrivatePropertyA()
	{
		return Prado::method_visible($this, 'getPrivatePropertyA');
	}
	
	
	public function isCallingSelfInB()
	{
		return Prado::isCallingSelf();
	}
	public function isCallingSelfClassInB()
	{
		return Prado::isCallingSelfClass();
	}
	
	public function testMethodVisibleFromClassB($tester, $instance)
	{
		//  calling self from child
		{ // Child calls Parent Accesses Parent
			//	Normal method_exists
			$tester->assertTrue($instance->methodVisibleAAccessPublicPropertyA());
			$tester->assertTrue($instance->methodVisibleAAccessProtectedPropertyA());
			$tester->assertTrue($instance->methodVisibleAAccessPrivatePropertyA());
			
			//	Prado method_exists
			$tester->assertTrue($instance->pradoMethodVisibleAAccessPublicPropertyA());
			$tester->assertTrue($instance->pradoMethodVisibleAAccessProtectedPropertyA());
			$tester->assertFalse($instance->pradoMethodVisibleAAccessPrivatePropertyA());
		}
		
		{ // Child calls Child Accesses child
			//	Normal method_exists
			$tester->assertTrue($instance->methodVisibleBAccessPublicPropertyB());
			$tester->assertTrue($instance->methodVisibleBAccessProtectedPropertyB());
			$tester->assertTrue($instance->methodVisibleBAccessPrivatePropertyB());
			
			//	Prado method_exists
			$tester->assertTrue($instance->pradoMethodVisibleBAccessPublicPropertyB());
			$tester->assertTrue($instance->pradoMethodVisibleBAccessProtectedPropertyB());
			$tester->assertTrue($instance->pradoMethodVisibleBAccessPrivatePropertyB());
		}
		
		
		{ // Child calls Parent Accesses Child
			//	Normal method_exists
			$tester->assertTrue($instance->methodVisibleAAccessPublicPropertyB());
			$tester->assertTrue($instance->methodVisibleAAccessProtectedPropertyB());
			$tester->assertTrue($instance->methodVisibleAAccessPrivatePropertyB());
			
			//	Prado method_exists
			$tester->assertTrue($instance->pradoMethodVisibleAAccessPublicPropertyB());
			$tester->assertTrue($instance->pradoMethodVisibleAAccessProtectedPropertyB());
			$tester->assertTrue($instance->pradoMethodVisibleAAccessPrivatePropertyB());
		}
		
		
		{ // Child calls Child Accesses Parent
			//	Normal method_exists
			$tester->assertTrue($instance->methodVisibleBAccessPublicPropertyA());
			$tester->assertTrue($instance->methodVisibleBAccessProtectedPropertyA());
			$tester->assertTrue($instance->methodVisibleBAccessPrivatePropertyA());
			
			//	Prado method_exists
			$tester->assertTrue($instance->pradoMethodVisibleBAccessPublicPropertyA());
			$tester->assertTrue($instance->pradoMethodVisibleBAccessProtectedPropertyA());
			$tester->assertFalse($instance->pradoMethodVisibleBAccessPrivatePropertyA());
		}
	}
	
	public function testIsCallingSelfFromClassB($tester, $instance)
	{
		$tester->assertTrue($instance->isCallingSelfInA());
		$tester->assertTrue($instance->isCallingSelfInB());
	}
	
	public function testIsCallingSelfClassFromClassB($tester, $instance)
	{
		$tester->assertFalse($instance->isCallingSelfClassInA());
		$tester->assertTrue($instance->isCallingSelfClassInB());
	}
}

/**
 * Calls a Prado log method without a category from an instance method and from a static method.
 */
class PradoLogCategoryCaller
{
	public function fromInstance(string $method, array $args): void
	{
		Prado::$method(...$args);
	}

	public static function fromStatic(string $method, array $args): void
	{
		Prado::$method(...$args);
	}
}

class PradoLogCategoryChildCaller extends PradoLogCategoryCaller
{
}

/**
 * Calls a Prado log method without a category from a function outside any class.
 */
function pradoLogCategoryFromFunction(string $method, array $args): void
{
	Prado::$method(...$args);
}

/**
 * Returns a static closure, defined outside any class, that calls a Prado log method without a category.
 */
function pradoLogCategoryStaticClosure(): \Closure
{
	return static function (string $method, array $args): void {
		Prado::$method(...$args);
	};
}

/**
 * @package System
 */
class PradoBaseTest extends \PHPUnit\Framework\TestCase
{
	const INTERFACE_FQN = 'Prado\\Web\\UI\\IValidatable';
	const INTERFACE_SHORT_NAME = 'IValidatable';
	const CLASS_FQN = 'Prado\\Web\\UI\\WebControls\\TButton';
	const CLASS_PRADO_FULLNAME = 'System.Web.UI.WebControls.TButton';

	// -------------------------------------------------------------------------
	// Prado::using() — existing load behaviour
	// -------------------------------------------------------------------------

	public function testUsingNamespace()
	{
		Prado::using(self::CLASS_FQN);
		$this->assertTrue(class_exists(self::CLASS_FQN, false));
	}

	public function testUsingInterface()
	{
		Prado::using(self::INTERFACE_FQN);
		$this->assertTrue(interface_exists(self::INTERFACE_SHORT_NAME, false));
	}

	// -------------------------------------------------------------------------
	// Prado::using() — return-value contract (string|true|false)
	// -------------------------------------------------------------------------

	/**
	 * using() returns the PHP FQN string when it resolves a class that is
	 * already loaded (bootstrap guarantees TApplication is present).
	 */
	public function testUsing_withAlreadyLoadedClassFqn_returnsString(): void
	{
		$result = Prado::using(\Prado\TApplication::class);
		$this->assertIsString($result);
		$this->assertSame(\Prado\TApplication::class, $result);
	}

	/**
	 * using() returns the PHP FQN string when it resolves a loadable interface.
	 */
	public function testUsing_withLoadableInterfaceFqn_returnsString(): void
	{
		$result = Prado::using(self::INTERFACE_FQN);
		$this->assertIsString($result);
		$this->assertSame(self::INTERFACE_FQN, $result);
	}

	/**
	 * using() returns the registered PHP namespace string with a trailing '\' for a
	 * valid directory namespace (e.g. 'Prado\Web\UI\*' → 'Prado\Web\UI\').
	 */
	public function testUsing_withDirectoryNamespace_returnsNamespaceStringWithTrailingBackslash(): void
	{
		$result = Prado::using('Prado\\Web\\UI\\*');
		$this->assertIsString($result);
		$this->assertSame('Prado\\Web\\UI\\', $result);
	}

	/**
	 * using() accepts a Prado3 System.* directory notation and returns the
	 * equivalent PHP namespace string with a trailing '\'.
	 * 'System.Web.UI.*' → prado3ToPhp → 'Prado\Web\UI\*' → registers → 'Prado\Web\UI\'.
	 */
	public function testUsing_withPrado3SystemDirectoryNotation_returnsPhpNamespaceWithTrailingBackslash(): void
	{
		$result = Prado::using('System.Web.UI.*');
		$this->assertIsString($result);
		$this->assertSame('Prado\\Web\\UI\\', $result);
	}

	/**
	 * using() accepts a Prado3 Prado.* directory notation and returns the
	 * equivalent PHP namespace string with a trailing '\'.
	 * 'Prado.Web.UI.*' → prado3ToPhp → 'Prado\Web\UI\*' → registers → 'Prado\Web\UI\'.
	 */
	public function testUsing_withPrado3PradoDirectoryNotation_returnsPhpNamespaceWithTrailingBackslash(): void
	{
		$result = Prado::using('Prado.Web.UI.*');
		$this->assertIsString($result);
		$this->assertSame('Prado\\Web\\UI\\', $result);
	}

	/**
	 * using() returns a namespace string with trailing '\' for a namespace already
	 * registered in $_usings (e.g. the pre-registered 'Prado' root).
	 */
	public function testUsing_withPreRegisteredNamespace_returnsStringWithTrailingBackslash(): void
	{
		$result = Prado::using('Prado');
		$this->assertIsString($result);
		$this->assertSame('Prado\\', $result);
	}

	/**
	 * using() returns null when the namespace cannot be resolved at all.
	 */
	public function testUsing_withUnresolvableNamespace_returnsNull(): void
	{
		$result = Prado::using('Prado\\NonExistent\\TFakeClassXYZ99999');
		$this->assertNull($result);
	}

	// -------------------------------------------------------------------------
	// Prado::usingClass() — returns string (resolved PHP FQN)
	// -------------------------------------------------------------------------

	/**
	 * PHP FQN for an already-loaded class → same FQN returned.
	 * TApplication is loaded at bootstrap, exercising the fast path
	 * (class_exists() true before any file loading).
	 */
	public function testUsingClass_withAlreadyLoadedClassFqn_returnsString(): void
	{
		$result = Prado::usingClass(\Prado\TApplication::class);
		$this->assertIsString($result);
		$this->assertSame(\Prado\TApplication::class, $result);
	}

	/**
	 * PHP FQN for a loadable interface → same FQN returned.
	 */
	public function testUsingClass_withPhpFqnInterface_returnsString(): void
	{
		$result = Prado::usingClass(self::INTERFACE_FQN);
		$this->assertIsString($result);
		$this->assertSame(self::INTERFACE_FQN, $result);
	}

	/**
	 * PHP FQN for a loadable trait → same FQN returned.
	 */
	public function testUsingClass_withPhpFqnTrait_returnsString(): void
	{
		$result = Prado::usingClass(\Prado\Util\Traits\TInitializedTrait::class);
		$this->assertIsString($result);
		$this->assertSame(\Prado\Util\Traits\TInitializedTrait::class, $result);
	}

	/**
	 * Short class name in classMap → a usable class name string returned.
	 * 'TApplication' maps to 'Prado\TApplication' via classMap, but when the global
	 * alias has already been registered (e.g. by the bootstrap), using() returns the
	 * short alias name from its early-return path instead of the PHP FQN. Either
	 * form is a valid, usable PHP class name for the same class.
	 */
	public function testUsingClass_withShortClassName_returnsPhpFqn(): void
	{
		$result = Prado::usingClass('TApplication');
		$this->assertIsString($result);
		$this->assertTrue(is_a($result, \Prado\TApplication::class, true), 'Result must resolve to TApplication');
	}

	/**
	 * Short interface name in classMap → resolved PHP FQN returned.
	 * 'ICache' maps to 'Prado\Caching\ICache' via classMap.
	 */
	public function testUsingClass_withShortInterfaceName_returnsPhpFqn(): void
	{
		$result = Prado::usingClass('ICache');
		$this->assertIsString($result);
		$this->assertSame(\Prado\Caching\ICache::class, $result);
	}

	/**
	 * Short trait name in classMap → a usable trait name string returned.
	 * 'TInitializedTrait' maps to 'Prado\Util\Traits\TInitializedTrait' via classMap,
	 * but when the global alias has already been registered, using() returns the short
	 * alias name from its early-return path. Either form resolves to the same trait.
	 */
	public function testUsingClass_withShortTraitName_returnsPhpFqn(): void
	{
		$result = Prado::usingClass('TInitializedTrait');
		$this->assertIsString($result);
		$this->assertTrue(trait_exists($result, false), 'Result must resolve to an existing trait');
	}

	/**
	 * Prado3 System.* dot-notation for a class → PHP FQN returned.
	 * 'System.TApplication' → prado3ToPhp → 'Prado\TApplication'.
	 */
	public function testUsingClass_withPrado3SystemDotNotationClass_returnsPhpFqn(): void
	{
		$result = Prado::usingClass('System.TApplication');
		$this->assertIsString($result);
		$this->assertSame(\Prado\TApplication::class, $result);
	}

	/**
	 * Prado3 Prado.* dot-notation for a class → PHP FQN returned.
	 * 'Prado.TApplication' → prado3ToPhp → 'Prado\TApplication'.
	 */
	public function testUsingClass_withPrado3PradoDotNotationClass_returnsPhpFqn(): void
	{
		$result = Prado::usingClass('Prado.TApplication');
		$this->assertIsString($result);
		$this->assertSame(\Prado\TApplication::class, $result);
	}

	/**
	 * Full Prado3 System.* path (the canonical Prado3 form) → PHP FQN returned.
	 * CLASS_PRADO_FULLNAME = 'System.Web.UI.WebControls.TButton'
	 */
	public function testUsingClass_withPrado3SystemFullPath_returnsPhpFqn(): void
	{
		$result = Prado::usingClass(self::CLASS_PRADO_FULLNAME);
		$this->assertIsString($result);
		$this->assertSame(self::CLASS_FQN, $result);
	}

	/**
	 * Full Prado3 Prado.* path → PHP FQN returned.
	 */
	public function testUsingClass_withPrado3PradoFullPath_returnsPhpFqn(): void
	{
		$result = Prado::usingClass('Prado.Web.UI.WebControls.TButton');
		$this->assertIsString($result);
		$this->assertSame(self::CLASS_FQN, $result);
	}

	/**
	 * Prado3 System.* notation for an interface → PHP FQN returned.
	 * 'System.Caching.ICache' → 'Prado\Caching\ICache'.
	 */
	public function testUsingClass_withPrado3SystemDotNotationInterface_returnsPhpFqn(): void
	{
		$result = Prado::usingClass('System.Caching.ICache');
		$this->assertIsString($result);
		$this->assertSame(\Prado\Caching\ICache::class, $result);
	}

	/**
	 * Prado3 System.* notation for a trait → PHP FQN returned.
	 * 'System.Util.Traits.TInitializedTrait' → 'Prado\Util\Traits\TInitializedTrait'.
	 */
	public function testUsingClass_withPrado3SystemDotNotationTrait_returnsPhpFqn(): void
	{
		$result = Prado::usingClass('System.Util.Traits.TInitializedTrait');
		$this->assertIsString($result);
		$this->assertSame(\Prado\Util\Traits\TInitializedTrait::class, $result);
	}

	/**
	 * Calling usingClass() twice with the same FQN returns the same string
	 * (idempotency — the already-loaded fast-path is exercised on the second call).
	 */
	public function testUsingClass_calledTwiceWithFqn_returnsSameString(): void
	{
		$first = Prado::usingClass(\Prado\TApplication::class);
		$second = Prado::usingClass(\Prado\TApplication::class);
		$this->assertIsString($first);
		$this->assertSame($first, $second);
	}

	/**
	 * Calling usingClass() twice with the same Prado3 name returns the same string.
	 */
	public function testUsingClass_calledTwiceWithPrado3Name_returnsSameString(): void
	{
		$first = Prado::usingClass('System.TApplication');
		$second = Prado::usingClass('System.TApplication');
		$this->assertIsString($first);
		$this->assertSame($first, $second);
	}

	// -------------------------------------------------------------------------
	// Prado::usingClass() — returns false (directory namespace)
	// -------------------------------------------------------------------------

	/**
	 * A PHP directory namespace (ends with *) → strictly false, never null.
	 */
	public function testUsingClass_withPhpDirectoryNamespace_returnsFalse(): void
	{
		$result = Prado::usingClass('Prado\\Web\\UI\\*');
		$this->assertFalse($result);
	}

	/**
	 * A Prado3 System.* directory notation → false.
	 * 'System.Web.UI.*' → prado3ToPhp → 'Prado\Web\UI\*' → directory.
	 */
	public function testUsingClass_withPrado3SystemDirectoryNotation_returnsFalse(): void
	{
		$result = Prado::usingClass('System.Web.UI.*');
		$this->assertFalse($result);
	}

	/**
	 * A Prado3 Prado.* directory notation → false.
	 */
	public function testUsingClass_withPrado3PradoDirectoryNotation_returnsFalse(): void
	{
		$result = Prado::usingClass('Prado.Web.UI.*');
		$this->assertFalse($result);
	}

	/**
	 * A namespace prefix already registered in $_usings → false.
	 * 'Prado' is pre-registered at Prado class initialization time, so
	 * using() returns 'Prado\' immediately without touching the filesystem,
	 * and usingClass() maps that trailing-backslash string to false.
	 */
	public function testUsingClass_withRegisteredDirectoryPrefix_returnsFalse(): void
	{
		$result = Prado::usingClass('Prado');
		$this->assertFalse($result);
	}

	// -------------------------------------------------------------------------
	// Prado::usingClass() — returns null (namespace could not be resolved)
	// -------------------------------------------------------------------------

	/**
	 * A well-formed PHP FQN that resolves to no file → null.
	 */
	public function testUsingClass_withUnknownPhpFqn_returnsNull(): void
	{
		$result = Prado::usingClass('Prado\\NonExistent\\TFakeClassXYZ99999');
		$this->assertNull($result);
	}

	/**
	 * A namespaced class that no class map or path alias names, and that is not loaded
	 * yet, is loaded through Composer's autoloader → its FQN.
	 */
	public function testUsingClass_withAutoloadedFqn_loadsTheClass(): void
	{
		$class = 'Prado\\Test\\Unit\\Harness\\Autoload\\TUsingAutoloadClass';
		$this->assertFalse(class_exists($class, false));
		$this->assertSame($class, Prado::usingClass($class));
		$this->assertTrue(class_exists($class, false));
	}

	/**
	 * An interface only an autoloader loads → its FQN.
	 */
	public function testUsingClass_withAutoloadedInterfaceFqn_loadsTheInterface(): void
	{
		$interface = 'Prado\\Test\\Unit\\Harness\\Autoload\\IUsingAutoloadInterface';
		$this->assertFalse(interface_exists($interface, false));
		$this->assertSame($interface, Prado::usingClass($interface));
		$this->assertTrue(interface_exists($interface, false));
	}

	/**
	 * A trait only an autoloader loads → its FQN.
	 */
	public function testUsingClass_withAutoloadedTraitFqn_loadsTheTrait(): void
	{
		$trait = 'Prado\\Test\\Unit\\Harness\\Autoload\\TUsingAutoloadTrait';
		$this->assertFalse(trait_exists($trait, false));
		$this->assertSame($trait, Prado::usingClass($trait));
		$this->assertTrue(trait_exists($trait, false));
	}

	/**
	 * Prado::autoload() calls using(), which autoloads a namespaced name; the name being
	 * autoloaded is not autoloaded again, so an unknown name ends without recursion.
	 */
	public function testAutoload_withUnknownFqn_endsWithoutLoading(): void
	{
		Prado::autoload('Prado\\NonExistent\\TFakeAutoloadXYZ99999');
		$this->assertFalse(class_exists('Prado\\NonExistent\\TFakeAutoloadXYZ99999', false));
		$this->assertFalse(class_exists('Prado\\NonExistent\\TFakeAutoloadXYZ99999'));
	}

	/**
	 * A namespace that names a directory without a trailing '*' loads no class → null, as before.
	 */
	public function testUsingClass_withDirectoryFqnWithoutAsterisk_returnsNull(): void
	{
		$this->assertNull(Prado::usingClass('Prado\\Test\\Unit\\Harness\\Autoload'));
	}

	/**
	 * A Prado3 System.* name that converts to a non-existent class → null.
	 */
	public function testUsingClass_withUnknownPrado3SystemDotNotation_returnsNull(): void
	{
		$result = Prado::usingClass('System.NonExistent.TFakeClassXYZ99999');
		$this->assertNull($result);
	}

	/**
	 * A Prado3 Prado.* name that converts to a non-existent class → null.
	 */
	public function testUsingClass_withUnknownPrado3PradoDotNotation_returnsNull(): void
	{
		$result = Prado::usingClass('Prado.NonExistent.TFakeClassXYZ99999');
		$this->assertNull($result);
	}

	/**
	 * A short name not in classMap and not found in any registered directory → null.
	 */
	public function testUsingClass_withUnknownShortName_returnsNull(): void
	{
		$result = Prado::usingClass('TFakeClassThatDoesNotExistXYZ99999');
		$this->assertNull($result);
	}

	// -------------------------------------------------------------------------
	// Prado::usingClass() — type-distinctness of false vs null
	//
	// The call sites all use !is_string() to guard against both directory and
	// not-found results. These tests verify that the two non-string return
	// values are strictly distinct from each other AND both satisfy the guard.
	// -------------------------------------------------------------------------

	/**
	 * The directory result is strictly false, not null.
	 */
	public function testUsingClass_directoryResult_isStrictlyFalseNotNull(): void
	{
		$result = Prado::usingClass('Prado\\Web\\UI\\*');
		$this->assertFalse($result);
		$this->assertNotNull($result);
		$this->assertFalse(is_string($result), '!is_string() guard must catch false');
	}

	/**
	 * The not-found result is strictly null, not false.
	 */
	public function testUsingClass_notFoundResult_isStrictlyNullNotFalse(): void
	{
		$result = Prado::usingClass('Prado\\NonExistent\\TFakeClassXYZ99999');
		$this->assertNull($result);
		$this->assertNotFalse($result);
		$this->assertFalse(is_string($result), '!is_string() guard must catch null');
	}

	/**
	 * Both false and null satisfy the !is_string() guard used at all call sites,
	 * while a resolved string does not.
	 */
	public function testUsingClass_isStringGuard_distinguishesAllThreeOutcomes(): void
	{
		$resolved = Prado::usingClass(\Prado\TApplication::class);
		$directory = Prado::usingClass('Prado\\Web\\UI\\*');
		$notFound = Prado::usingClass('Prado\\NonExistent\\TFakeClassXYZ99999');

		$this->assertTrue(is_string($resolved), 'Resolved FQN must satisfy is_string()');
		$this->assertFalse(is_string($directory), 'Directory false must not satisfy is_string()');
		$this->assertFalse(is_string($notFound), 'Not-found null must not satisfy is_string()');

		// Strict distinctness between the two non-string values
		$this->assertNotSame($directory, $notFound, 'false and null must be strictly different');
	}

	// -------------------------------------------------------------------------
	// Prado::using() — Prado3 global-namespace reverse alias
	//
	// When a class file defines its class in global namespace (Prado3 style),
	// using() must create a reverse alias class_alias($shortName, $fqn) so the
	// returned FQN string is a valid, usable PHP class name.
	// -------------------------------------------------------------------------

	/**
	 * Returns the path to the Prado3-style fixture directory and ensures its
	 * path alias 'Prado3Fixture' is registered, so tests are self-contained.
	 */
	private function registerPrado3FixtureAlias(): string
	{
		$fixturePath = __DIR__ . '/Security/app/prado3stubs';
		Prado::setPathOfAlias('Prado3Fixture', $fixturePath);
		return $fixturePath;
	}

	/**
	 * using() with a path-alias dot-notation pointing to a global-namespace class
	 * must return the path-derived FQN AND make that FQN usable via class_exists.
	 * @since 4.3.3
	 */
	public function testUsing_withPrado3GlobalNamespaceClass_returnsFqnAndCreatesAlias(): void
	{
		// Register a self-contained alias pointing directly at the fixture dir.
		// The fixture file defines class GlobalNsComponent in global namespace.
		$this->registerPrado3FixtureAlias();
		$fqn = Prado::using('Prado3Fixture.GlobalNsComponent');
		$this->assertSame('Prado3Fixture\\GlobalNsComponent', $fqn);
		// The returned FQN must exist as a real (aliased) PHP class.
		$this->assertTrue(class_exists($fqn, false), 'FQN must be resolvable via class_exists(false)');
	}

	/**
	 * using() of a namespaced class whose short name is already the alias of a class
	 * of another namespace loads the file of the class. The alias is not reused.
	 * @since 4.4.0
	 */
	public function testUsing_withSameShortNameInTwoNamespaces_loadsEachClass(): void
	{
		$this->registerPrado3FixtureAlias();
		$first = Prado::using('Prado3Fixture\\SameNameA\\TSameShortName');
		$second = Prado::using('Prado3Fixture\\SameNameB\\TSameShortName');
		$this->assertSame('Prado3Fixture\\SameNameA\\TSameShortName', $first);
		$this->assertSame('Prado3Fixture\\SameNameB\\TSameShortName', $second);
		$this->assertSame($first, (new \ReflectionClass($first))->getName());
		$this->assertSame($second, (new \ReflectionClass($second))->getName());
		$this->assertSame('A', $first::WHICH);
		$this->assertSame('B', $second::WHICH);
		$this->assertSame($first, (new \ReflectionClass('TSameShortName'))->getName(), 'the short name stays with the first class');
	}

	/**
	 * using() returns null when the file of the path declares neither the class nor
	 * its short name, and the short name is the alias of a class of another namespace.
	 * @since 4.4.0
	 */
	public function testUsing_withSameShortNameAndFileWithoutTheClass_returnsNull(): void
	{
		$this->registerPrado3FixtureAlias();
		Prado::using('Prado3Fixture\\SameNameA\\TSameShortName');
		$this->assertNull(Prado::using('Prado3Fixture\\SameNameC\\TSameShortName'));
		$this->assertFalse(class_exists('Prado3Fixture\\SameNameC\\TSameShortName', false));
	}

	/**
	 * usingClass() with a Prado3 dot-notation that points to a global-namespace
	 * class must return the FQN, and that FQN must satisfy is_subclass_of.
	 * @since 4.3.3
	 */
	public function testUsingClass_withPrado3GlobalNamespaceClass_fqnPassesIsSubclassOf(): void
	{
		$this->registerPrado3FixtureAlias();
		$fqn = Prado::usingClass('Prado3Fixture.GlobalNsComponent');
		$this->assertIsString($fqn);
		$this->assertSame('Prado3Fixture\\GlobalNsComponent', $fqn);
		// is_subclass_of must work via the reverse alias — this is what createPage
		// and validateAttributes rely on for Prado3-style base classes.
		$this->assertTrue(
			is_subclass_of($fqn, \Prado\TComponent::class),
			'FQN alias must satisfy is_subclass_of against the real parent class'
		);
	}

	/**
	 * When using() is called a second time for the same global-namespace class
	 * (already loaded), it must still return the correct FQN and the alias must
	 * still be valid (early-return branch in using()).
	 * @since 4.3.3
	 */
	public function testUsing_withAlreadyLoadedGlobalNamespaceClass_returnsFqnFromEarlyReturn(): void
	{
		// First call loads the class; second call hits the early-return branch.
		$this->registerPrado3FixtureAlias();
		Prado::using('Prado3Fixture.GlobalNsComponent');
		$fqn = Prado::using('Prado3Fixture.GlobalNsComponent');
		$this->assertSame('Prado3Fixture\\GlobalNsComponent', $fqn);
		$this->assertTrue(class_exists($fqn, false));
		$this->assertTrue(is_subclass_of($fqn, \Prado\TComponent::class));
	}
	
	public function testMethod_Visible()
	{
		$instance = new MethodVisibleTestClassB();
		
		// calling instance from external
		{ //Parent Accesses Parent
			//	Normal method_exists
			$this->assertTrue($instance->methodVisibleAAccessPublicPropertyA());
			$this->assertTrue($instance->methodVisibleAAccessProtectedPropertyA());
			$this->assertTrue($instance->methodVisibleAAccessPrivatePropertyA());
			
			//	Prado method_exists
			$this->assertTrue($instance->pradoMethodVisibleAAccessPublicPropertyA());
			$this->assertFalse($instance->pradoMethodVisibleAAccessProtectedPropertyA());
			$this->assertFalse($instance->pradoMethodVisibleAAccessPrivatePropertyA());
		}
		
		{ // Child Accesses child
			//	Normal method_exists
			$this->assertTrue($instance->methodVisibleBAccessPublicPropertyB());
			$this->assertTrue($instance->methodVisibleBAccessProtectedPropertyB());
			$this->assertTrue($instance->methodVisibleBAccessPrivatePropertyB());
			
			//	Prado method_exists
			$this->assertTrue($instance->pradoMethodVisibleBAccessPublicPropertyB());
			$this->assertFalse($instance->pradoMethodVisibleBAccessProtectedPropertyB());
			$this->assertFalse($instance->pradoMethodVisibleBAccessPrivatePropertyB());
		}
		
		
		{ //Parent Accesses Child
			//	Normal method_exists
			$this->assertTrue($instance->methodVisibleAAccessPublicPropertyB());
			$this->assertTrue($instance->methodVisibleAAccessProtectedPropertyB());
			$this->assertTrue($instance->methodVisibleAAccessPrivatePropertyB());
			
			//	Prado method_exists
			$this->assertTrue($instance->pradoMethodVisibleAAccessPublicPropertyB());
			$this->assertFalse($instance->pradoMethodVisibleAAccessProtectedPropertyB());
			$this->assertFalse($instance->pradoMethodVisibleAAccessPrivatePropertyB());
		}
		
		
		{ //Child Accesses Parent
			//	Normal method_exists
			$this->assertTrue($instance->methodVisibleBAccessPublicPropertyA());
			$this->assertTrue($instance->methodVisibleBAccessProtectedPropertyA());
			$this->assertTrue($instance->methodVisibleBAccessPrivatePropertyA());
			
			//	Prado method_exists
			$this->assertTrue($instance->pradoMethodVisibleBAccessPublicPropertyA());
			$this->assertFalse($instance->pradoMethodVisibleBAccessProtectedPropertyA());
			$this->assertFalse($instance->pradoMethodVisibleBAccessPrivatePropertyA());
		}
		
		$instance->testMethodVisibleFromClassA($this, $instance);
		$instance->testMethodVisibleFromClassB($this, $instance);
	}

	/**
	 * Regression: {@see \Prado\Prado::method_visible()} scopes its reflection
	 * lookup to the class hierarchy.  When an instance is supplied,
	 * {@see \Prado\TComponentReflection::getReflectionMethodByType()} also
	 * walks the object's enabled behaviors and recurses through
	 * `method_visible()` for each behavior method.  Passing the class name
	 * skips that walk.
	 *
	 * Without the class-name guard, the call below returns `true` for a
	 * method that lives on a sub-behavior, which then causes
	 * `new \ReflectionMethod($behavior, $method)` to throw because the
	 * behavior class does not declare the method.  Restoring the object
	 * argument reintroduces the failure observed in
	 * `TComponentPropertyTest::testHasMethod` at the sub-behavior assertion.
	 * @since 4.4.0
	 */
	public function testMethodVisible_doesNotWalkBehaviorChain()
	{
		require_once __DIR__ . '/TComponentTestFunctions.php';

		$component = new NewComponent();
		$behavior = new BehaviorTestBehavior();
		$subBehavior = new FooFooClassBehavior();

		// Sanity: the sub-behavior class itself declares faafaaEverMore.
		$this->assertTrue(Prado::method_visible($subBehavior, 'faafaaEverMore'));
		// Sanity: the outer behavior class does not declare it.
		$this->assertFalse(Prado::method_visible($behavior, 'faafaaEverMore'));
		// Sanity: a fresh component class does not declare it.
		$this->assertFalse(Prado::method_visible($component, 'faafaaEverMore'));

		// Attach the behavior to the component and the sub-behavior to the behavior.
		$component->attachBehavior('inner', $behavior);
		$behavior->attachBehavior('SubBehavior', $subBehavior);

		// Both must remain false after attachment: method_visible reports
		// only on the class hierarchy, not on attached behaviors.
		$this->assertFalse(
			Prado::method_visible($component, 'faafaaEverMore'),
			'method_visible(component, ...) must not discover sub-behavior methods'
		);
		$this->assertFalse(
			Prado::method_visible($behavior, 'faafaaEverMore'),
			'method_visible(behavior, ...) must not discover sub-behavior methods'
		);

		// And the class-name form is identical to the object form.
		$this->assertFalse(Prado::method_visible(NewComponent::class, 'faafaaEverMore'));
		$this->assertFalse(Prado::method_visible(BehaviorTestBehavior::class, 'faafaaEverMore'));
		$this->assertTrue(Prado::method_visible(FooFooClassBehavior::class, 'faafaaEverMore'));

		// hasMethod composes one behavior layer on top of method_visible.
		// The component sees the behavior's own method; the sub-behavior
		// method is NOT visible through the component (only one layer).
		$this->assertTrue($component->hasMethod('getExcitement'));
		$this->assertFalse(
			$component->hasMethod('faafaaEverMore'),
			'hasMethod must not throw and must report false for sub-behavior methods'
		);
		// The intermediate behavior, however, exposes its own sub-behavior method.
		$this->assertTrue($behavior->hasMethod('faafaaEverMore'));
	}

	public function testCallingObject()
	{
		// Create a new object that calls Prado::callingObject()
		$object = new class {
			public function getCallingObject()
			{
				return Prado::callingObject();
			}
		};
		$this->assertEquals($this, $object->getCallingObject());
	}
	
	public function testIsCallingSelf()
	{
		$instance = new MethodVisibleTestClassB();
		
		$this->assertFalse($instance->isCallingSelfInA());
		$this->assertFalse($instance->isCallingSelfInB());
		
		$instance->testIsCallingSelfFromClassA($this, $instance);
		$instance->testIsCallingSelfFromClassB($this, $instance);
	}
	
	public function testIsCallingSelfClass()
	{
		$instance = new MethodVisibleTestClassB();
		
		$this->assertFalse($instance->isCallingSelfClassInA());
		$this->assertFalse($instance->isCallingSelfClassInB());
		
		$instance->testIsCallingSelfClassFromClassA($this, $instance);
		$instance->testIsCallingSelfClassFromClassB($this, $instance);
	}
	
	public function testProfileBegin()
	{
		$logger = Prado::getLogger();
			
		$logger->deleteLogs();
		Prado::profileBegin('token');
		$this->assertEquals(1, $logger->getLogCount());
		$this->assertEquals(1, count($logs = $logger->getLogs()));
		$this->assertEquals('token', $logs[0][0]);
		$this->assertEquals(TLogger::PROFILE_BEGIN, $logs[0][1]);
		$this->assertEquals($this::class, $logs[0][2]);
		$this->assertNull($logs[0][5]);
		
		Prado::profileBegin('token', \Prado\TApplication::class, 'ctl1');
		$this->assertEquals(1, $logger->getLogCount());
		$this->assertEquals(1, count($logs = $logger->getLogs()));
		$this->assertEquals('token', $logs[0][0]);
		$this->assertEquals(TLogger::PROFILE_BEGIN, $logs[0][1]);
		$this->assertEquals(\Prado\TApplication::class, $logs[0][2]);
		$this->assertEquals('ctl1', $logs[0][5]);
		
		$logger->deleteProfileLogs();
	}
	
	public function testProfileEnd()
	{
		$logger = Prado::getLogger();
			
		$logger->deleteLogs();
		$this->assertNull(Prado::profileBegin('token'));
		usleep(10);
		$this->assertNotNull($profileTime = Prado::profileEnd('token'));
		
		$this->assertEquals(2, $logger->getLogCount());
		$this->assertEquals(2, count($logs = $logger->getLogs()));
		$this->assertEquals('token', $logs[0][0]);
		$this->assertEquals(TLogger::PROFILE_BEGIN, $logs[0][1]);
		$this->assertEquals($this::class, $logs[0][2]);
		$this->assertNull($logs[0][5]);
		
		$this->assertEquals('token', $logs[1][0]);
		$this->assertEquals(TLogger::PROFILE_END, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertNull($logs[1][5]);
		
		$this->assertNotNull($profileTime2 = Prado::profileEnd('token'));
		$this->assertGreaterThan($profileTime, $profileTime2);
		
		$this->assertEquals(0, $logger->getLogCount(false));
	}
	
	public function testTrace()
	{
		$app = Prado::getApplication();
		$mode = $app->getMode();
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		
		$app->setMode(TApplicationMode::Debug);
		Prado::trace('msg', 'Category', 'ctlClass');
		$app->setMode(TApplicationMode::Normal);
		Prado::trace('msg2');
		$logs = $logger->getLogs();
		$this->assertTrue(str_starts_with($logs[0][0], 'msg'));
		$this->assertEquals(TLogger::DEBUG, $logs[0][1]);
		$this->assertEquals('Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertEquals('msg2', $logs[1][0]);
		$this->assertEquals(TLogger::INFO, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
		$this->assertEquals(getmypid(), $logs[1][7]);
		$app->setMode($mode);
	}
	
	public function testDebug()
	{
		$app = Prado::getApplication();
		$mode = $app->getMode();
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		$app->setMode(TApplicationMode::Debug);
		
		Prado::debug('msg', 'Category', 'ctlClass');
		Prado::debug('msg2');
		$app->setMode(TApplicationMode::Normal);
		Prado::debug('msg3');
		$logs = $logger->getLogs();
		$this->assertEquals(2, count($logs));
		$this->assertTrue(str_starts_with($logs[0][0], 'msg'));
		$this->assertEquals(TLogger::DEBUG, $logs[0][1]);
		$this->assertEquals('Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertTrue(str_starts_with($logs[1][0], 'msg2'));
		$this->assertEquals(TLogger::DEBUG, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
		$app->setMode($mode);
	}
	
	public function testInfo()
	{
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		
		Prado::info('msg', 'Category', 'ctlClass');
		Prado::info('msg2');
		$logs = $logger->getLogs();
		$this->assertEquals(2, count($logs));
		$this->assertEquals('msg', $logs[0][0]);
		$this->assertEquals(TLogger::INFO, $logs[0][1]);
		$this->assertEquals('Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertEquals('msg2', $logs[1][0]);
		$this->assertEquals(TLogger::INFO, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
	}
	
	public function testNotice()
	{
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		
		Prado::notice('msg', 'Category', 'ctlClass');
		Prado::notice('msg2');
		$logs = $logger->getLogs();
		$this->assertEquals(2, count($logs));
		$this->assertEquals('msg', $logs[0][0]);
		$this->assertEquals(TLogger::NOTICE, $logs[0][1]);
		$this->assertEquals('Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertEquals('msg2', $logs[1][0]);
		$this->assertEquals(TLogger::NOTICE, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
	}
	
	public function testWarning()
	{
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		
		Prado::warning('msg', 'Category', 'ctlClass');
		Prado::warning('msg2');
		$logs = $logger->getLogs();
		$this->assertEquals(2, count($logs));
		$this->assertEquals('msg', $logs[0][0]);
		$this->assertEquals(TLogger::WARNING, $logs[0][1]);
		$this->assertEquals('Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertEquals('msg2', $logs[1][0]);
		$this->assertEquals(TLogger::WARNING, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
	}
	
	public function testError()
	{
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		
		Prado::error('msg', 'Category', 'ctlClass');
		Prado::error('msg2');
		$logs = $logger->getLogs();
		$this->assertEquals(2, count($logs));
		$this->assertEquals('msg', $logs[0][0]);
		$this->assertEquals(TLogger::ERROR, $logs[0][1]);
		$this->assertEquals('Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertEquals('msg2', $logs[1][0]);
		$this->assertEquals(TLogger::ERROR, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
	}
	
	public function testAlert()
	{
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		
		Prado::alert('msg', 'Category', 'ctlClass');
		Prado::alert('msg2');
		$logs = $logger->getLogs();
		$this->assertEquals(2, count($logs));
		$this->assertEquals('msg', $logs[0][0]);
		$this->assertEquals(TLogger::ALERT, $logs[0][1]);
		$this->assertEquals('Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertEquals('msg2', $logs[1][0]);
		$this->assertEquals(TLogger::ALERT, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
	}
	
	public function testFatal()
	{
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		
		Prado::fatal('msg', 'Category', 'ctlClass');
		Prado::fatal('msg2');
		$logs = $logger->getLogs();
		$this->assertEquals(2, count($logs));
		$this->assertEquals('msg', $logs[0][0]);
		$this->assertEquals(TLogger::FATAL, $logs[0][1]);
		$this->assertEquals('Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertEquals('msg2', $logs[1][0]);
		$this->assertEquals(TLogger::FATAL, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
	}
	
	public function testLog()
	{
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		
		Prado::log('msg', TLogger::WARNING, 'My Category', 'ctlClass');
		Prado::log('msg2', TLogger::DEBUG, null);
		$logs = $logger->getLogs();
		$this->assertEquals('msg', $logs[0][0]);
		$this->assertEquals(TLogger::WARNING, $logs[0][1]);
		$this->assertEquals('My Category', $logs[0][2]);
		$this->assertEquals('ctlClass', $logs[0][5]);
		
		$this->assertEquals('msg2', $logs[1][0]);
		$this->assertEquals(TLogger::DEBUG, $logs[1][1]);
		$this->assertEquals($this::class, $logs[1][2]);
		$this->assertEquals(null, $logs[1][5]);
	}
	
	public function testGetLogger()
	{
		$this->assertInstanceOf(\Prado\Util\Log\TLogger::class, Prado::getLogger());
	}

	public function testCreateComponentWithNamespace()
	{
		$this->assertInstanceOf(self::CLASS_FQN, Prado::createComponent(self::CLASS_FQN));
	}

	public function testCreateComponentWithPradoNamespace()
	{
		$this->assertInstanceOf(self::CLASS_FQN, Prado::createComponent(self::CLASS_PRADO_FULLNAME));
	}
	

	public function testCreateComponentWithArray()
	{
		$this->assertInstanceOf(self::CLASS_FQN, $obj = Prado::createComponent(['class' =>self::CLASS_FQN, 'text' => 'my Title...']));
		$this->assertEquals('my Title...', $obj->getText());
	}

	/**
	 * createComponent() applies a parent path before any path nested beneath it,
	 * so a nested write survives whatever order the array declares them in. This
	 * is the funnel for every component built from a `['class' => ...]` array,
	 * a behavior and a shell action among them.
	 */
	public function testCreateComponentArrayAppliesParentPathBeforeNestedPath()
	{
		foreach ([
			['Cfg.Size' => 'child', 'Cfg' => 'value'],
			['Cfg' => 'value', 'Cfg.Size' => 'child'],
		] as $properties) {
			$obj = Prado::createComponent(['class' => TNestedPathComponent::class] + $properties);
			$this->assertEquals('child', $obj->getCfg()->getSize(), 'declared: ' . implode(', ', array_keys($properties)));
		}
	}

	// -------------------------------------------------------------------------
	// Prado::getVersion()
	// -------------------------------------------------------------------------

	/**
	 * getVersion() returns a semantic-version string of the form X.Y.Z.
	 */
	public function testGetVersion(): void
	{
		$version = Prado::getVersion();
		$this->assertIsString($version);
		$this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $version);
	}

	// -------------------------------------------------------------------------
	// Prado::getFrameworkPath()
	// -------------------------------------------------------------------------

	/**
	 * getFrameworkPath() returns PRADO_DIR — a readable, existing directory.
	 */
	public function testGetFrameworkPath(): void
	{
		$path = Prado::getFrameworkPath();
		$this->assertIsString($path);
		$this->assertSame(PRADO_DIR, $path);
		$this->assertDirectoryExists($path);
	}

	// -------------------------------------------------------------------------
	// Prado::getDefaultPermissions() / getDefaultDirPermissions() / getDefaultFilePermissions()
	// -------------------------------------------------------------------------

	/**
	 * getDefaultPermissions() returns PRADO_CHMOD (0o777).
	 * @deprecated since 4.2.2
	 */
	public function testGetDefaultPermissions(): void
	{
		$this->assertSame(PRADO_CHMOD, Prado::getDefaultPermissions());
		$this->assertSame(0o777, Prado::getDefaultPermissions());
	}

	/**
	 * getDefaultDirPermissions() returns PRADO_DIR_CHMOD (0o755).
	 */
	public function testGetDefaultDirPermissions(): void
	{
		$this->assertSame(PRADO_DIR_CHMOD, Prado::getDefaultDirPermissions());
		$this->assertSame(0o755, Prado::getDefaultDirPermissions());
	}

	/**
	 * getDefaultFilePermissions() returns PRADO_FILE_CHMOD (0o644).
	 */
	public function testGetDefaultFilePermissions(): void
	{
		$this->assertSame(PRADO_FILE_CHMOD, Prado::getDefaultFilePermissions());
		$this->assertSame(0o644, Prado::getDefaultFilePermissions());
	}

	// -------------------------------------------------------------------------
	// Prado::getApplication()
	// -------------------------------------------------------------------------

	/**
	 * getApplication() returns the bootstrapped TApplication singleton.
	 */
	public function testGetApplication(): void
	{
		$app = Prado::getApplication();
		$this->assertInstanceOf(\Prado\TApplication::class, $app);
	}

	// -------------------------------------------------------------------------
	// Prado::getPathOfAlias()
	// -------------------------------------------------------------------------

	/**
	 * getPathOfAlias() with the built-in 'Prado' alias returns PRADO_DIR.
	 */
	public function testGetPathOfAlias_withPradoAlias(): void
	{
		$this->assertSame(PRADO_DIR, Prado::getPathOfAlias('Prado'));
	}

	/**
	 * getPathOfAlias() with the built-in 'Vendor' alias returns PRADO_VENDORDIR.
	 */
	public function testGetPathOfAlias_withVendorAlias(): void
	{
		$this->assertSame(PRADO_VENDORDIR, Prado::getPathOfAlias('Vendor'));
	}

	/**
	 * getPathOfAlias() with an unknown alias returns null.
	 */
	public function testGetPathOfAlias_withUnknownAlias(): void
	{
		$this->assertNull(Prado::getPathOfAlias('NonExistentAliasXYZ99999'));
	}

	// -------------------------------------------------------------------------
	// Prado::setPathOfAlias()
	// -------------------------------------------------------------------------

	/**
	 * setPathOfAlias() registers a new alias; getPathOfAlias() retrieves its realpath.
	 */
	public function testSetPathOfAlias_newAlias(): void
	{
		$alias = 'PradoTestAlias' . uniqid();
		Prado::setPathOfAlias($alias, PRADO_DIR);
		$this->assertSame(realpath(PRADO_DIR), Prado::getPathOfAlias($alias));
	}

	/**
	 * setPathOfAlias() throws TInvalidDataValueException when the alias name contains a dot.
	 */
	public function testSetPathOfAlias_dottedName_throwsException(): void
	{
		$this->expectException(\Prado\Exceptions\TInvalidDataValueException::class);
		Prado::setPathOfAlias('my.alias', PRADO_DIR);
	}

	/**
	 * setPathOfAlias() throws TInvalidDataValueException when the path does not exist.
	 */
	public function testSetPathOfAlias_invalidPath_throwsException(): void
	{
		$this->expectException(\Prado\Exceptions\TInvalidDataValueException::class);
		Prado::setPathOfAlias('ValidAliasName', '/nonexistent/path/xyz99999/does/not/exist');
	}

	// -------------------------------------------------------------------------
	// Prado::getPathOfNamespace()
	// -------------------------------------------------------------------------

	/**
	 * getPathOfNamespace() resolves a class namespace to its .php file path.
	 */
	public function testGetPathOfNamespace_withKnownClass(): void
	{
		$path = Prado::getPathOfNamespace('Prado\TApplication', '.php');
		$this->assertIsString($path);
		$this->assertStringEndsWith('TApplication.php', $path);
		$this->assertFileExists($path);
	}

	/**
	 * getPathOfNamespace() resolves a directory namespace ('*') to a directory path.
	 */
	public function testGetPathOfNamespace_withDirectoryNamespace(): void
	{
		$path = Prado::getPathOfNamespace('Prado\Web\UI\*');
		$this->assertIsString($path);
		$this->assertDirectoryExists($path);
	}

	/**
	 * getPathOfNamespace() returns null when the leading alias is not registered.
	 */
	public function testGetPathOfNamespace_withUnknownAlias(): void
	{
		$path = Prado::getPathOfNamespace('NonExistentAliasXYZ99999\SomeClass', '.php');
		$this->assertNull($path);
	}

	// -------------------------------------------------------------------------
	// Prado::varDump()
	// -------------------------------------------------------------------------

	/**
	 * varDump() returns a non-empty string representation of any value.
	 */
	public function testVarDump_returnsStringRepresentation(): void
	{
		$result = Prado::varDump(['key' => 'value']);
		$this->assertIsString($result);
		$this->assertNotEmpty($result);
	}

	/**
	 * varDump() with null contains 'null' in the output.
	 */
	public function testVarDump_withNull(): void
	{
		$result = Prado::varDump(null);
		$this->assertIsString($result);
		$this->assertStringContainsStringIgnoringCase('null', $result);
	}

	// -------------------------------------------------------------------------
	// Prado::localize()
	// -------------------------------------------------------------------------

	/**
	 * localize() substitutes named parameters via strtr() when no globalization
	 * handler is configured (the no-translation fast path exercised by the test bootstrap).
	 */
	public function testLocalize_withNoGlobalization_substitutesParameters(): void
	{
		$result = Prado::localize('Hello {name}!', ['name' => 'World']);
		$this->assertSame('Hello World!', $result);
	}

	/**
	 * localize() returns the original text unchanged when no parameters are given.
	 */
	public function testLocalize_withNoParameters_returnsOriginalText(): void
	{
		$result = Prado::localize('Plain text message');
		$this->assertSame('Plain text message', $result);
	}

	// -------------------------------------------------------------------------
	// Prado::poweredByPrado()
	// -------------------------------------------------------------------------

	/**
	 * poweredByPrado() returns an HTML anchor string referencing the PRADO project.
	 *
	 * The test bootstrap's TAssetManager has no web-accessible base path, so this
	 * test nulls the application temporarily (safe because PRADO_TEST_RUN bypasses
	 * the singleton guard) to exercise the no-AssetManager fallback URL path.
	 */
	public function testPoweredByPrado_returnsHtmlAnchor(): void
	{
		$app = Prado::getApplication();
		Prado::setApplication(null);
		try {
			$result = Prado::poweredByPrado();
		} finally {
			Prado::setApplication($app);
		}
		$this->assertIsString($result);
		$this->assertStringContainsString('<a', $result);
		$this->assertStringContainsString('pradosoft', $result);
	}

	/**
	 * poweredByPrado() with logoType=1 includes 'powered2' in the image URL.
	 */
	public function testPoweredByPrado_withLogoType1_usesPowered2Image(): void
	{
		$app = Prado::getApplication();
		Prado::setApplication(null);
		try {
			$result = Prado::poweredByPrado(1);
		} finally {
			Prado::setApplication($app);
		}
		$this->assertIsString($result);
		$this->assertStringContainsString('<a', $result);
		$this->assertStringContainsString('powered2', $result);
	}

	public function testRegisterClassMap_mergesAndCoreWins(): void
	{
		$saved = Prado::$classMap;
		try {
			$coreKey = array_key_first($saved);
			Prado::registerClassMap([
				'TExtensionOnlyClass' => 'Vendor\\Ext\\TExtensionOnlyClass',
				$coreKey => 'Vendor\\Ext\\ShouldNotWin',
			]);
			// New extension key is added.
			$this->assertSame('Vendor\\Ext\\TExtensionOnlyClass', Prado::$classMap['TExtensionOnlyClass']);
			// Existing core key is preserved (core wins).
			$this->assertSame($saved[$coreKey], Prado::$classMap[$coreKey]);
		} finally {
			Prado::$classMap = $saved;
		}
	}

	public function testRegisterClassMap_emptyArrayIsNoOp(): void
	{
		$saved = Prado::$classMap;
		try {
			Prado::registerClassMap([]);
			$this->assertSame($saved, Prado::$classMap);
		} finally {
			Prado::$classMap = $saved;
		}
	}

	// -----------------------------------------------------------------------
	// phpErrorHandler() — converts a reported PHP error into an exception
	// -----------------------------------------------------------------------

	public function testPhpErrorHandler_throwsWhenErrorIsReported(): void
	{
		$saved = error_reporting(E_ALL);
		try {
			$this->expectException(\Prado\Exceptions\TPhpErrorException::class);
			Prado::phpErrorHandler(E_USER_WARNING, 'boom', __FILE__, __LINE__);
		} finally {
			error_reporting($saved);
		}
	}

	public function testPhpErrorHandler_carriesMessageIntoException(): void
	{
		$saved = error_reporting(E_ALL);
		try {
			Prado::phpErrorHandler(E_USER_NOTICE, 'a-specific-message', __FILE__, __LINE__);
			$this->fail('Expected TPhpErrorException');
		} catch (\Prado\Exceptions\TPhpErrorException $e) {
			$this->assertStringContainsString('a-specific-message', $e->getMessage());
		} finally {
			error_reporting($saved);
		}
	}

	public function testPhpErrorHandler_returnsTrueWhenErrorIsSuppressed(): void
	{
		// With nothing reported, the level is not in the mask, so the handler
		// swallows the error and returns true instead of throwing.
		$saved = error_reporting(0);
		try {
			$this->assertTrue(Prado::phpErrorHandler(E_WARNING, 'ignored', __FILE__, __LINE__));
		} finally {
			error_reporting($saved);
		}
	}

	// -----------------------------------------------------------------------
	// autoload() — delegates to using()
	// -----------------------------------------------------------------------

	public function testAutoload_swallowsUnknownClassWithoutThrowing(): void
	{
		Prado::autoload('Prado\\NonExistent\\TFakeAutoloadXYZ123');
		$this->assertFalse(class_exists('Prado\\NonExistent\\TFakeAutoloadXYZ123', false));
	}

	// -----------------------------------------------------------------------
	// init(), initAutoloader(), initErrorHandlers() — run once by the bootstrap
	// before coverage starts; repeated here in a child process.
	// -----------------------------------------------------------------------

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testInit_registersAutoloaderAndErrorHandlers(): void
	{
		Prado::init();

		$this->assertContains([Prado::class, 'autoload'], spl_autoload_functions());
		$this->assertNotEmpty(Prado::$classMap);
		$this->assertSame([Prado::class, 'phpErrorHandler'], set_error_handler(null));
		$this->assertSame([Prado::class, 'exceptionHandler'], set_exception_handler(null));
		$this->assertSame('0', ini_get('display_errors'));
	}

	public function testPhpFatalErrorHandler_withoutFatalError_doesNothing(): void
	{
		error_clear_last();
		$this->expectOutputString('');
		Prado::phpFatalErrorHandler();
	}

	/**
	 * A reported fatal error exits the process through exceptionHandler(), so
	 * the handler runs in a child process.
	 */
	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testPhpFatalErrorHandler_lastErrorIsCompileWarning_doesNothing(): void
	{
		error_reporting(E_ALL);
		error_clear_last();
		// PHP continues after an unsupported declare; `@` keeps it out of the output.
		@eval('declare(prado_unknown_directive=1);');

		$this->assertSame(E_COMPILE_WARNING, error_get_last()['type'] ?? null);
		$this->assertSame(E_COMPILE_WARNING, error_reporting() & E_COMPILE_WARNING);

		$this->expectOutputString('');
		Prado::phpFatalErrorHandler();
	}

	// -----------------------------------------------------------------------
	// getUserLanguages() / getPreferredLanguage() — statically cached, so each
	// Accept-Language case runs in its own process.
	// -----------------------------------------------------------------------

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testGetUserLanguages_ordersAcceptLanguageByQuality(): void
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en;q=0.3, fr, fr-fr;q=0.5, en-us;q=0.8';
		$this->assertSame(['fr', 'en-us', 'fr-fr', 'en'], Prado::getUserLanguages());
		$this->assertSame('fr', Prado::getPreferredLanguage());
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testGetUserLanguages_emptyEntriesSkipped(): void
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en, ,;q=0.9, fr;q=0.5,';
		$this->assertSame(['en', 'fr'], Prado::getUserLanguages());
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testGetUserLanguages_noLanguage_defaultsToEnglish(): void
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = ' , ;q=0.5';
		$this->assertSame(['en'], Prado::getUserLanguages());
		$this->assertSame('en', Prado::getPreferredLanguage());
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testGetUserLanguages_noHeader_defaultsToEnglish(): void
	{
		unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
		$this->assertSame(['en'], Prado::getUserLanguages());
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testGetPreferredLanguage_nonAlphaLanguage_defaultsToEnglish(): void
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = '*';
		$this->assertSame(['*'], Prado::getUserLanguages());
		$this->assertSame('en', Prado::getPreferredLanguage());
	}

	// -----------------------------------------------------------------------
	// using() / createComponent() — Prado3 short and dotted names
	// -----------------------------------------------------------------------

	public function testUsing_shortNameInRegisteredUsingDirectory_returnsFqnAndAliasesShortName(): void
	{
		$usings = PradoUnit::getStaticProp(Prado::class, '_usings');
		$usings['Prado\\Test\\Unit\\Harness'] = __DIR__ . DIRECTORY_SEPARATOR . 'Harness';
		PradoUnit::setStaticProp(Prado::class, '_usings', $usings);
		try {
			$fqn = Prado::using('TNestedPathObject');
		} finally {
			unset($usings['Prado\\Test\\Unit\\Harness']);
			PradoUnit::setStaticProp(Prado::class, '_usings', $usings);
		}
		$this->assertSame('\\' . TNestedPathObject::class, $fqn);
		$this->assertTrue(class_exists('TNestedPathObject', false));
		$this->assertInstanceOf(TNestedPathObject::class, new \TNestedPathObject());
	}

	public function testUsing_shortInterfaceNameInRegisteredUsingDirectory_returnsFqn(): void
	{
		$usings = PradoUnit::getStaticProp(Prado::class, '_usings');
		$usings['Prado\\Test\\Unit'] = __DIR__;
		PradoUnit::setStaticProp(Prado::class, '_usings', $usings);
		try {
			$fqn = Prado::using('FooInterface');
		} finally {
			unset($usings['Prado\\Test\\Unit']);
			PradoUnit::setStaticProp(Prado::class, '_usings', $usings);
		}
		$this->assertSame('\\' . FooInterface::class, $fqn);
		$this->assertTrue(interface_exists('FooInterface', false));
	}

	public function testUsing_loadedGlobalClassUnderSecondAlias_aliasesNewNamespace(): void
	{
		$aliases = PradoUnit::getStaticProp(Prado::class, '_aliases');
		try {
			$this->registerPrado3FixtureAlias();
			Prado::using('Prado3Fixture.GlobalNsComponent');
			Prado::setPathOfAlias('Prado3FixtureAlt', __DIR__ . '/Security/app/prado3stubs');

			$fqn = Prado::using('Prado3FixtureAlt.GlobalNsComponent');
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_aliases', $aliases);
		}
		$this->assertSame('Prado3FixtureAlt\\GlobalNsComponent', $fqn);
		$this->assertTrue(is_a($fqn, \GlobalNsComponent::class, true));
	}

	public function testCreateComponent_prado3DottedGlobalClass_instantiatesShortName(): void
	{
		$aliases = PradoUnit::getStaticProp(Prado::class, '_aliases');
		try {
			$this->registerPrado3FixtureAlias();
			$component = Prado::createComponent('Prado3Fixture.GlobalNsComponent');
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_aliases', $aliases);
		}
		$this->assertInstanceOf(\GlobalNsComponent::class, $component);
	}

	// -----------------------------------------------------------------------
	// callingObject(), getPathAliases(), getLogger()
	// -----------------------------------------------------------------------

	private static function callingObjectFromStatic(): ?object
	{
		return Prado::callingObject();
	}

	private static function callingObjectFromStaticCaller(): ?object
	{
		return self::callingObjectFromStatic();
	}

	public function testCallingObject_staticCaller_returnsNull(): void
	{
		$this->assertNull(self::callingObjectFromStaticCaller());
	}

	// -----------------------------------------------------------------------
	// Default log category of the caller (#1497)
	// -----------------------------------------------------------------------

	/**
	 * Every Prado method that defaults its category to the caller, with arguments leaving the category out.
	 */
	public static function defaultCategoryMethodProvider(): array
	{
		return [
			'trace' => ['trace', ['msg']],
			'debug' => ['debug', ['msg']],
			'info' => ['info', ['msg']],
			'notice' => ['notice', ['msg']],
			'warning' => ['warning', ['msg']],
			'error' => ['error', ['msg']],
			'alert' => ['alert', ['msg']],
			'fatal' => ['fatal', ['msg']],
			'profileBegin' => ['profileBegin', ['token']],
			'profileEnd' => ['profileEnd', ['token']],
			'log' => ['log', ['msg', TLogger::INFO, null]],
		];
	}

	/**
	 * Runs the caller against a private logger in Debug mode and returns the category of its one log.
	 * The application logger and mode are restored.
	 */
	private function defaultLogCategory(callable $caller, string $method, array $args): string
	{
		$app = Prado::getApplication();
		$mode = $app->getMode();
		$saved = PradoUnit::getStaticProp(Prado::class, '_logger');
		$logger = new TLogger(false);
		PradoUnit::setStaticProp(Prado::class, '_logger', $logger);
		$app->setMode(TApplicationMode::Debug);
		try {
			$caller($method, $args);
		} finally {
			$app->setMode($mode);
			PradoUnit::setStaticProp(Prado::class, '_logger', $saved);
		}
		$logs = $logger->getLogs();
		$this->assertCount(1, $logs, "Prado::{$method}() logs one message.");
		return $logs[0][TLogger::LOG_CATEGORY];
	}

	#[DataProvider('defaultCategoryMethodProvider')]
	public function testDefaultCategory_instanceMethod_isClassOfObject(string $method, array $args): void
	{
		$this->assertSame(PradoLogCategoryCaller::class, $this->defaultLogCategory([new PradoLogCategoryCaller(), 'fromInstance'], $method, $args));
		$this->assertSame(PradoLogCategoryChildCaller::class, $this->defaultLogCategory([new PradoLogCategoryChildCaller(), 'fromInstance'], $method, $args), 'An inherited method logs under the class of the object.');
	}

	#[DataProvider('defaultCategoryMethodProvider')]
	public function testDefaultCategory_staticMethod_isDeclaringClass(string $method, array $args): void
	{
		$this->assertSame(PradoLogCategoryCaller::class, $this->defaultLogCategory([PradoLogCategoryCaller::class, 'fromStatic'], $method, $args));
		$this->assertSame(PradoLogCategoryCaller::class, $this->defaultLogCategory([PradoLogCategoryChildCaller::class, 'fromStatic'], $method, $args), 'An inherited static method logs under the class declaring it.');
	}

	#[DataProvider('defaultCategoryMethodProvider')]
	public function testDefaultCategory_function_isPradoClass(string $method, array $args): void
	{
		$this->assertSame(Prado::class, $this->defaultLogCategory(pradoLogCategoryFromFunction(...), $method, $args));
	}

	#[DataProvider('defaultCategoryMethodProvider')]
	public function testDefaultCategory_staticClosureOutsideClass_isPradoClass(string $method, array $args): void
	{
		$this->assertSame(Prado::class, $this->defaultLogCategory(pradoLogCategoryStaticClosure(), $method, $args));
	}

	#[DataProvider('defaultCategoryMethodProvider')]
	public function testDefaultCategory_closureInClass_isClassOfClosure(string $method, array $args): void
	{
		$bound = function (string $method, array $args): void {
			Prado::$method(...$args);
		};
		$static = static function (string $method, array $args): void {
			Prado::$method(...$args);
		};
		$this->assertSame($this::class, $this->defaultLogCategory($bound, $method, $args), 'A closure bound to an object logs under the class of the object.');
		$this->assertSame(self::class, $this->defaultLogCategory($static, $method, $args), 'A static closure of a class logs under the class declaring it.');
	}

	public function testGetPathAliases_returnsAliasTable(): void
	{
		$aliases = PradoUnit::invoke(Prado::class, 'getPathAliases');
		$this->assertSame(PradoUnit::getStaticProp(Prado::class, '_aliases'), $aliases);
		$this->assertArrayHasKey('Prado', $aliases);
	}

	public function testGetLogger_createsLoggerWhenUnset(): void
	{
		$saved = PradoUnit::getStaticProp(Prado::class, '_logger');
		PradoUnit::setStaticProp(Prado::class, '_logger', null);
		try {
			$logger = Prado::getLogger();
			$this->assertInstanceOf(TLogger::class, $logger);
			$this->assertSame($logger, Prado::getLogger());
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_logger', $saved);
		}
	}

	// -----------------------------------------------------------------------
	// poweredByPrado() and localize() with an application
	// -----------------------------------------------------------------------

	public function testPoweredByPrado_withApplication_publishesLogoThroughAssetManager(): void
	{
		$app = new TTestApplication();
		try {
			$manager = new class () extends TAssetManager {
				public array $published = [];
				public function publishFilePath($path, $checkTimestamp = false)
				{
					$this->published[] = $path;
					return '/assets/' . basename($path);
				}
			};
			$app->setAssetManager($manager);

			$result = Prado::poweredByPrado(1);
		} finally {
			$app->restoreApplication();
		}
		$this->assertStringContainsString('src="/assets/powered2.gif"', $result);
		$this->assertSame(Prado::getFrameworkPath() . DIRECTORY_SEPARATOR . 'powered2.gif', $manager->published[0]);
	}

	public function testLocalize_withTranslationConfiguration_formatsThroughTranslation(): void
	{
		$app = new TTestApplication();
		$formatters = PradoUnit::getStaticProp(Translation::class, 'formatters');
		$formatter = new class () extends MessageFormat {
			public array $calls = [];
			public function __construct()
			{
			}
			public function format($string, $args = [], $catalogue = null, $charset = null)
			{
				$this->calls[] = [$string, $args, $catalogue, $charset];
				return strtr($string, $args);
			}
		};
		PradoUnit::setStaticProp(Translation::class, 'formatters', ['prado_test_catalogue' => $formatter, 'explicit' => $formatter] + $formatters);
		try {
			$app->setGlobalization(new class () extends TGlobalization {
				public function getTranslationConfiguration()
				{
					return ['catalogue' => 'prado_test_catalogue'];
				}
				public function getCharset()
				{
					return '';
				}
				public function getDefaultCharset()
				{
					return 'ISO-8859-1';
				}
			});

			$this->assertSame('Hi Ann', Prado::localize('Hi {name}', ['name' => 'Ann']));
			$this->assertSame('Bye', Prado::localize('Bye', [], 'explicit', 'UTF-8'));
		} finally {
			PradoUnit::setStaticProp(Translation::class, 'formatters', $formatters);
			$app->restoreApplication();
		}
		$this->assertSame([
			['Hi {name}', ['{name}' => 'Ann'], 'prado_test_catalogue', 'ISO-8859-1'],
			['Bye', [], 'explicit', 'UTF-8'],
		], $formatter->calls);
	}

	// -----------------------------------------------------------------------
	// getRequestStartNanoseconds()
	// -----------------------------------------------------------------------

	public function testGetRequestStartNanoseconds_returnsServerRequestHrtimeAsInt(): void
	{
		$saved = $_SERVER['PRADO_REQUEST_HRTIME'];
		try {
			$this->assertSame((int) $saved, Prado::getRequestStartNanoseconds());
			$this->assertLessThanOrEqual(hrtime(true), Prado::getRequestStartNanoseconds());

			$_SERVER['PRADO_REQUEST_HRTIME'] = '123456789';
			$this->assertSame(123456789, Prado::getRequestStartNanoseconds());
		} finally {
			$_SERVER['PRADO_REQUEST_HRTIME'] = $saved;
		}
	}

	// -----------------------------------------------------------------------
	// prado3NamespaceToPhpNamespace()
	// -----------------------------------------------------------------------

	public function testPrado3NamespaceToPhpNamespace_convertsSystemRootInEitherNotation(): void
	{
		$convert = fn (string $type) => PradoUnit::invoke(Prado::class, 'prado3NamespaceToPhpNamespace', $type);

		$this->assertSame('Prado\\Web\\UI\\TPage', $convert('System\\Web\\UI\\TPage'));
		$this->assertSame('Prado\\Web\\UI\\TPage', $convert('System.Web.UI.TPage'));
		$this->assertSame('Prado', $convert('System'));
		$this->assertSame('Application\\Pages\\Home', $convert('Application.Pages.Home'));
		$this->assertSame('Application\\Pages\\Home', $convert('Application\\Pages\\Home'));
	}

	public function testPrado3NamespaceToPhpNamespace_keepsNamesThatOnlyStartWithSystem(): void
	{
		$convert = fn (string $type) => PradoUnit::invoke(Prado::class, 'prado3NamespaceToPhpNamespace', $type);

		$this->assertSame('SystemStatus', $convert('SystemStatus'));
		$this->assertSame('SystemTools\\TMonitor', $convert('SystemTools.TMonitor'));
		$this->assertSame('SystemTools\\TMonitor', $convert('SystemTools\\TMonitor'));
	}

	public function testGetPathOfNamespace_aliasStartingWithSystem_resolvesThroughThatAlias(): void
	{
		$aliases = PradoUnit::getStaticProp(Prado::class, '_aliases');
		try {
			Prado::setPathOfAlias('SystemTools', __DIR__);

			$path = Prado::getPathOfNamespace('SystemTools.Harness.TNestedPathObject', '.php');
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_aliases', $aliases);
		}
		$this->assertSame(realpath(__DIR__) . DIRECTORY_SEPARATOR . 'Harness' . DIRECTORY_SEPARATOR . 'TNestedPathObject.php', $path);
	}

	public function testCreateComponent_globalClassNameStartingWithSystem_instantiatesThatClass(): void
	{
		if (!class_exists('SystemPrefixedPradoBaseTestList', false)) {
			class_alias(TList::class, 'SystemPrefixedPradoBaseTestList');
		}

		$this->assertSame('SystemPrefixedPradoBaseTestList', Prado::using('SystemPrefixedPradoBaseTestList'));
		$this->assertInstanceOf(TList::class, Prado::createComponent('SystemPrefixedPradoBaseTestList'));
	}

	// -----------------------------------------------------------------------
	// createComponent() with constructor parameters
	// -----------------------------------------------------------------------

	public function testCreateComponent_withParameters_passesThemToTheConstructor(): void
	{
		$list = Prado::createComponent(TList::class, ['a', 'b'], true);

		$this->assertInstanceOf(TList::class, $list);
		$this->assertSame(['a', 'b'], $list->toArray());
		$this->assertTrue($list->getReadOnly());
	}

	// -----------------------------------------------------------------------
	// using() through the class map and through a using directory
	// -----------------------------------------------------------------------

	public function testUsing_classMapNameOfTrait_returnsFqnAndAliasesTheName(): void
	{
		$classMap = Prado::$classMap;
		Prado::$classMap['TPradoBaseTestClassMapTrait'] = TCallCollectorTrait::class;
		try {
			$fqn = Prado::using('TPradoBaseTestClassMapTrait');
		} finally {
			Prado::$classMap = $classMap;
		}
		$this->assertSame(TCallCollectorTrait::class, $fqn);
		$this->assertTrue(trait_exists('TPradoBaseTestClassMapTrait', false));
		// PHP 8.6+ class_uses() reports the alias as written; ReflectionClass resolves it to the trait.
		$traits = array_map(fn ($name) => (new \ReflectionClass($name))->getName(), class_uses(new class () {
			use \TPradoBaseTestClassMapTrait;
		}));
		$this->assertContains(TCallCollectorTrait::class, $traits);
	}

	public function testUsing_classMapNameWithoutLoadableClass_returnsNull(): void
	{
		$classMap = Prado::$classMap;
		Prado::$classMap['TPradoBaseTestClassMapMissing'] = 'Prado\\Test\\Unit\\TPradoBaseTestClassMapMissingXyz';
		try {
			$this->assertNull(Prado::using('TPradoBaseTestClassMapMissing'));
			$this->assertNull(Prado::usingClass('TPradoBaseTestClassMapMissing'));
		} finally {
			Prado::$classMap = $classMap;
		}
		$this->assertFalse(class_exists('TPradoBaseTestClassMapMissing', false));
	}

	public function testUsing_shortTraitNameInRegisteredUsingDirectory_returnsFqn(): void
	{
		$usings = PradoUnit::getStaticProp(Prado::class, '_usings');
		$usings['Prado\\Test\\Unit\\Harness\\Traits'] = __DIR__ . DIRECTORY_SEPARATOR . 'Harness' . DIRECTORY_SEPARATOR . 'Traits';
		PradoUnit::setStaticProp(Prado::class, '_usings', $usings);
		try {
			$fqn = Prado::using('TNestedPathTrait');
		} finally {
			unset($usings['Prado\\Test\\Unit\\Harness\\Traits']);
			PradoUnit::setStaticProp(Prado::class, '_usings', $usings);
		}
		$this->assertSame('\\' . TNestedPathTrait::class, $fqn);
		$this->assertTrue(trait_exists('TNestedPathTrait', false));
	}

	// -----------------------------------------------------------------------
	// getPathOfNamespace() — a using directory and a bare alias
	// -----------------------------------------------------------------------

	public function testGetPathOfNamespace_registeredUsingNamespace_returnsItsDirectory(): void
	{
		$directory = __DIR__ . DIRECTORY_SEPARATOR . 'Harness';
		$usings = PradoUnit::getStaticProp(Prado::class, '_usings');
		PradoUnit::setStaticProp(Prado::class, '_usings', ['Prado\\Test\\Unit\\Harness' => $directory] + $usings);
		try {
			$this->assertSame($directory, Prado::getPathOfNamespace('Prado.Test.Unit.Harness'));
			$this->assertSame($directory, Prado::getPathOfNamespace('Prado\\Test\\Unit\\Harness', Prado::CLASS_FILE_EXT));
			// Another extension names a file, so the using directory is not consulted.
			$this->assertSame(
				PRADO_DIR . DIRECTORY_SEPARATOR . 'Test' . DIRECTORY_SEPARATOR . 'Unit' . DIRECTORY_SEPARATOR . 'Harness.tpl',
				Prado::getPathOfNamespace('Prado.Test.Unit.Harness', '.tpl')
			);
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_usings', $usings);
		}
	}

	public function testGetPathOfNamespace_bareAlias_returnsAliasPath(): void
	{
		$this->assertSame(PRADO_DIR, Prado::getPathOfNamespace('Prado'));
		$this->assertSame(PRADO_DIR, Prado::getPathOfNamespace('System'));
		$this->assertSame(PRADO_VENDORDIR, Prado::getPathOfNamespace('Vendor', Prado::CLASS_FILE_EXT));
		// With another extension a namespace needs a file segment after the alias.
		$this->assertNull(Prado::getPathOfNamespace('Prado', '.tpl'));
	}

	// -----------------------------------------------------------------------
	// setPathOfAlias() — invalid paths
	// -----------------------------------------------------------------------

	public function testSetPathOfAlias_fileInsteadOfDirectory_throwsAndDefinesNothing(): void
	{
		try {
			Prado::setPathOfAlias('PradoBaseTestFileAlias', __FILE__);
			$this->fail('setPathOfAlias() accepted a file path.');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame('prado_alias_invalid', $e->getErrorCode());
			$this->assertStringContainsString(__FILE__, $e->getMessage());
		}
		$this->assertNull(Prado::getPathOfAlias('PradoBaseTestFileAlias'));
	}

	public function testSetPathOfAlias_invalidPathForDefinedAlias_throwsAndKeepsThePath(): void
	{
		$aliases = PradoUnit::getStaticProp(Prado::class, '_aliases');
		try {
			Prado::setPathOfAlias('PradoBaseTestKeptAlias', __DIR__);
			foreach ([__FILE__, __DIR__ . '/no/such/directory/xyz99999'] as $path) {
				try {
					Prado::setPathOfAlias('PradoBaseTestKeptAlias', $path);
					$this->fail("setPathOfAlias() accepted '$path'.");
				} catch (TInvalidDataValueException $e) {
					$this->assertSame('prado_alias_invalid', $e->getErrorCode());
				}
				$this->assertSame(realpath(__DIR__), Prado::getPathOfAlias('PradoBaseTestKeptAlias'));
			}
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_aliases', $aliases);
		}
	}

	// -----------------------------------------------------------------------
	// callingObject(), isCallingSelf(), isCallingSelfClass() — callers without an object
	// -----------------------------------------------------------------------

	private static function isCallingSelfFromStatic(): bool
	{
		return Prado::isCallingSelf();
	}

	private static function isCallingSelfClassFromStatic(): bool
	{
		return Prado::isCallingSelfClass();
	}

	private static function callFromStatic(object $instance, string $method): bool
	{
		return $instance->$method();
	}

	public function testIsCallingSelf_staticMethodAsksForItsCaller_returnsFalse(): void
	{
		$this->assertFalse(self::isCallingSelfFromStatic());
		$this->assertFalse(self::isCallingSelfClassFromStatic());
	}

	public function testIsCallingSelf_calledFromStaticMethod_returnsFalse(): void
	{
		$instance = new MethodVisibleTestClassB();

		$this->assertFalse(self::callFromStatic($instance, 'isCallingSelfInA'));
		$this->assertFalse(self::callFromStatic($instance, 'isCallingSelfClassInA'));
	}

	public function testCallerHelpers_asFiberEntryFunction(): void
	{
		// From PHP 8.3 the backtrace of a fiber entry function carries the object that started the fiber.
		$caller = PHP_VERSION_ID >= 80300 ? $this : null;
		$results = [];
		foreach (['isCallingSelf', 'isCallingSelfClass', 'callingObject'] as $method) {
			$fiber = new \Fiber([Prado::class, $method]);
			$fiber->start();
			$results[$method] = $fiber->getReturn();
		}
		$this->assertSame(['isCallingSelf' => false, 'isCallingSelfClass' => false, 'callingObject' => $caller], $results);
	}

	// -----------------------------------------------------------------------
	// phpFatalErrorHandler() — a last error that is not reported
	// -----------------------------------------------------------------------

	public function testPhpFatalErrorHandler_nonFatalLastError_doesNothing(): void
	{
		set_error_handler(fn () => false);
		try {
			@trigger_error('PradoBaseTest notice', E_USER_NOTICE);
		} finally {
			restore_error_handler();
		}
		try {
			$this->assertSame(E_USER_NOTICE, error_get_last()['type']);
			$this->expectOutputString('');
			Prado::phpFatalErrorHandler();
			$this->assertSame('PradoBaseTest notice', error_get_last()['message']);
		} finally {
			error_clear_last();
		}
	}

	public function testPhpFatalErrorHandler_fatalLastErrorMaskedByErrorReporting_doesNothing(): void
	{
		// An unknown declare directive is an E_COMPILE_WARNING, which no error handler receives.
		@eval('declare(prado_base_test_directive=1);');
		$reporting = error_reporting(E_ALL & ~E_COMPILE_WARNING);
		try {
			$this->assertSame(E_COMPILE_WARNING, error_get_last()['type']);
			$this->expectOutputString('');
			Prado::phpFatalErrorHandler();
			$this->assertSame(E_COMPILE_WARNING, error_get_last()['type']);
		} finally {
			error_reporting($reporting);
			error_clear_last();
		}
	}

	// -----------------------------------------------------------------------
	// trace(), log(), profileEnd()
	// -----------------------------------------------------------------------

	public function testTrace_performanceMode_logsNothing(): void
	{
		$app = Prado::getApplication();
		$mode = $app->getMode();
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		$app->setMode(TApplicationMode::Performance);
		try {
			Prado::trace('msg', 'Category');
			$this->assertSame(0, $logger->getLogCount());
		} finally {
			$app->setMode($mode);
		}
	}

	public function testLog_withoutLogger_createsTheLoggerAndLogs(): void
	{
		$saved = PradoUnit::getStaticProp(Prado::class, '_logger');
		try {
			PradoUnit::setStaticProp(Prado::class, '_logger', null);
			Prado::log('msg', TLogger::WARNING, 'My Category', 'ctlClass');
			$logger = PradoUnit::getStaticProp(Prado::class, '_logger');
			$this->assertInstanceOf(TLogger::class, $logger);
			$this->assertNotSame($saved, $logger);
			$logs = $logger->getLogs();
			$this->assertCount(1, $logs);
			$this->assertSame(['msg', TLogger::WARNING, 'My Category', 'ctlClass'], [$logs[0][0], $logs[0][1], $logs[0][2], $logs[0][5]]);

			PradoUnit::setStaticProp(Prado::class, '_logger', null);
			Prado::log('msg2', TLogger::DEBUG, null);
			$logs = Prado::getLogger()->getLogs();
			$this->assertCount(1, $logs);
			$this->assertSame(['msg2', TLogger::DEBUG, $this::class], [$logs[0][0], $logs[0][1], $logs[0][2]]);
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_logger', $saved);
		}
	}

	public function testProfileEnd_withCategory_logsUnderThatCategory(): void
	{
		$logger = Prado::getLogger();
		$logger->deleteLogs();
		try {
			Prado::profileBegin('PradoBaseTest token', 'Profile Category');
			$elapsed = Prado::profileEnd('PradoBaseTest token', 'Profile Category', 'ctlClass');

			$this->assertIsFloat($elapsed);
			$this->assertGreaterThanOrEqual(0.0, $elapsed);
			$logs = $logger->getLogs();
			$this->assertCount(2, $logs);
			$this->assertSame(['PradoBaseTest token', TLogger::PROFILE_END, 'Profile Category', 'ctlClass'], [$logs[1][0], $logs[1][1], $logs[1][2], $logs[1][5]]);
		} finally {
			$logger->deleteLogs();
			$logger->deleteProfileLogs();
		}
	}

	// -----------------------------------------------------------------------
	// getApplicationLanguage()
	// -----------------------------------------------------------------------

	/**
	 * Returns a globalization module whose culture is the public `$culture`, without initialization.
	 */
	private function newGlobalizationWithCulture(?string $culture): TGlobalization
	{
		$globalization = new class () extends TGlobalization {
			public ?string $culture = null;
			public function getCulture()
			{
				return $this->culture;
			}
		};
		$globalization->culture = $culture;
		return $globalization;
	}

	public function testGetApplicationLanguage_usesTheLanguageOfTheGlobalizationCulture(): void
	{
		$app = new TTestApplication();
		try {
			$this->assertSame(Prado::getPreferredLanguage(), Prado::getApplicationLanguage());

			foreach (['fr_FR' => 'fr', 'DE-at' => 'de', 'ja' => 'ja'] as $culture => $language) {
				$app->setGlobalization($this->newGlobalizationWithCulture($culture));
				$this->assertSame($language, Prado::getApplicationLanguage(), "culture '$culture'");
			}
		} finally {
			$app->restoreApplication();
		}
	}

	public function testGetApplicationLanguage_cultureWithoutAlphabeticLanguage_usesThePreferredLanguage(): void
	{
		$app = new TTestApplication();
		try {
			foreach (['', '_US', '12_US', 'e2_US'] as $culture) {
				$app->setGlobalization($this->newGlobalizationWithCulture($culture));
				$this->assertSame(Prado::getPreferredLanguage(), Prado::getApplicationLanguage(), "culture '$culture'");
			}
		} finally {
			$app->restoreApplication();
		}
	}

	public function testGetApplicationLanguage_globalizationWithoutCulture_usesThePreferredLanguage(): void
	{
		$app = new TTestApplication();
		try {
			// A TGlobalization has no culture until init() runs.
			$globalization = new TGlobalization();
			$app->setGlobalization($globalization);
			$this->assertNull($globalization->getCulture());

			$this->assertSame(Prado::getPreferredLanguage(), Prado::getApplicationLanguage());
		} finally {
			$app->restoreApplication();
		}
	}

	// -----------------------------------------------------------------------
	// poweredByPrado() default logo, getUserLanguages(), getPreferredLanguage()
	// -----------------------------------------------------------------------

	public function testPoweredByPrado_defaultLogoWithApplication_publishesPoweredGif(): void
	{
		$app = new TTestApplication();
		try {
			$manager = new class () extends TAssetManager {
				public array $published = [];
				public function publishFilePath($path, $checkTimestamp = false)
				{
					$this->published[] = $path;
					return '/assets/' . basename($path);
				}
			};
			$app->setAssetManager($manager);

			$result = Prado::poweredByPrado();
		} finally {
			$app->restoreApplication();
		}
		$this->assertStringContainsString('src="/assets/powered.gif"', $result);
		$this->assertSame([Prado::getFrameworkPath() . DIRECTORY_SEPARATOR . 'powered.gif'], $manager->published);
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testGetUserLanguages_singleLanguageWithQuality_returnsThatLanguage(): void
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'fr-CA;q=0.5';
		$this->assertSame(['fr-CA'], Prado::getUserLanguages());
		$this->assertSame('fr', Prado::getPreferredLanguage());
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState(false)]
	public function testGetPreferredLanguage_emptyPrimarySubtag_defaultsToEnglish(): void
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = '-CH';
		$this->assertSame(['-CH'], Prado::getUserLanguages());
		$this->assertSame('en', Prado::getPreferredLanguage());
	}
}
