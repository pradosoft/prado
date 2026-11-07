<?php

namespace Prado\Test\Unit\Web\UI;

use Prado\Web\UI\TPage;
use Prado\Web\UI\TPageStatePersister;
use Prado\Web\UI\TSessionPageStatePersister;
use Prado\Web\UI\IPageStatePersister;
use Prado\Web\UI\TTemplateControl;
use Prado\Web\UI\TForm;
use Prado\Web\UI\TClientScriptManager;
use Prado\Web\UI\TControl;
use Prado\Web\UI\WebControls\THead;
use Prado\Web\UI\TTheme;
use Prado\Web\UI\TThemeManager;
use Prado\Collections\TList;
use Prado\Collections\TMap;
use Prado\Collections\TStack;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\THttpException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\Web\Services\TPageService;
use Prado\Web\THttpRequest;
use Prado\Web\UI\ActiveControls\TCallbackClientScript;
use Prado\Test\Unit\Harness\Web\TTestCookieResponse;
use Prado\Test\Unit\PradoUnit;

class TPageTest extends \PHPUnit\Framework\TestCase
{
	// -----------------------------------------------------------------------
	// Construction and inheritance
	// -----------------------------------------------------------------------

	public function testConstructIsInstanceOfTPage(): void
	{
		$page = new TPage();
		$this->assertInstanceOf(TPage::class, $page);
	}

	public function testConstructExtendsTemplateControl(): void
	{
		$page = new TPage();
		$this->assertInstanceOf(TTemplateControl::class, $page);
	}

	// -----------------------------------------------------------------------
	// Callback client (adapter-safe method)
	// -----------------------------------------------------------------------

	public function testGetCallbackClientReturnsCallbackClientScriptWhenNoAdapter(): void
	{
		$page = new TPage();
		$client = $page->getCallbackClient();
		$this->assertInstanceOf(TCallbackClientScript::class, $client);
	}

	// -----------------------------------------------------------------------
	// Form registration
	// -----------------------------------------------------------------------

	public function testGetFormIsNullByDefault(): void
	{
		$page = new TPage();
		$this->assertNull($page->getForm());
	}

	public function testServiceWorkerDefaultsToEmptyAndIsTrimmed(): void
	{
		$page = new TPage();
		$this->assertSame('', $page->getServiceWorker());
		$page->setServiceWorker(' admin ');
		$this->assertSame('admin', $page->getServiceWorker());
	}

	public function testSetAndGetForm(): void
	{
		$page = new TPage();
		$form = $this->createMock(TForm::class);
		$page->setForm($form);
		$this->assertSame($form, $page->getForm());
	}

	public function testSetFormTwiceThrowsInvalidOperationException(): void
	{
		$page = new TPage();
		$form = $this->createMock(TForm::class);
		$page->setForm($form);

		$this->expectException(TInvalidOperationException::class);
		$page->setForm($this->createMock(TForm::class));
	}

	// -----------------------------------------------------------------------
	// Head registration
	// -----------------------------------------------------------------------

	public function testGetHeadIsNullByDefault(): void
	{
		$page = new TPage();
		$this->assertNull($page->getHead());
	}

	public function testSetAndGetHead(): void
	{
		$page = new TPage();
		$head = $this->createMock(THead::class);
		$page->setHead($head);
		$this->assertSame($head, $page->getHead());
	}

	public function testSetHeadTwiceThrowsInvalidOperationException(): void
	{
		$page = new TPage();
		$page->setHead($this->createMock(THead::class));

		$this->expectException(TInvalidOperationException::class);
		$page->setHead($this->createMock(THead::class));
	}

	// -----------------------------------------------------------------------
	// Title (no THead on page)
	// -----------------------------------------------------------------------

	public function testGetTitleIsEmptyStringByDefault(): void
	{
		$page = new TPage();
		$this->assertEquals('', $page->getTitle());
	}

	public function testSetAndGetTitleWithoutHead(): void
	{
		$page = new TPage();
		$page->setTitle('My Page');
		$this->assertEquals('My Page', $page->getTitle());
	}

	public function testSetTitleBeforeHeadIsAppliedWhenHeadSet(): void
	{
		$page = new TPage();
		$page->setTitle('Before Head');

		$head = $this->createMock(THead::class);
		$head->expects($this->once())->method('setTitle')->with('Before Head');
		$head->expects($this->once())->method('getTitle')->willReturn('Before Head');

		$page->setHead($head);
		$this->assertEquals('Before Head', $page->getTitle());
	}

	public function testSetTitleWithAHeadSetsTheHeadTitle(): void
	{
		$page = new TPage();
		$head = new THead();
		$page->setHead($head);
		$page->setTitle('Headed');
		$this->assertSame('Headed', $head->getTitle());
		$this->assertSame('Headed', $page->getTitle());
	}

	// -----------------------------------------------------------------------
	// Validators
	// -----------------------------------------------------------------------

	public function testGetValidatorsReturnsTList(): void
	{
		$page = new TPage();
		$this->assertInstanceOf(TList::class, $page->getValidators());
	}

	public function testGetValidatorsWithNullGroupReturnsSameListAllValidators(): void
	{
		$page = new TPage();
		$list1 = $page->getValidators();
		$list2 = $page->getValidators(null);
		$this->assertInstanceOf(TList::class, $list1);
		$this->assertInstanceOf(TList::class, $list2);
	}

	public function testGetValidatorsWithGroupReturnsFilteredTList(): void
	{
		$page = new TPage();
		$filtered = $page->getValidators('myGroup');
		$this->assertInstanceOf(TList::class, $filtered);
		$this->assertEquals(0, $filtered->getCount());
	}

	// -----------------------------------------------------------------------
	// Validate / getIsValid
	// -----------------------------------------------------------------------

	public function testValidateDoesNotThrow(): void
	{
		$page = new TPage();
		$page->validate();
		$this->assertTrue(true);
	}

	public function testGetIsValidAfterValidateReturnsTrue(): void
	{
		$page = new TPage();
		$page->validate();
		$this->assertTrue($page->getIsValid());
	}

	public function testGetIsValidBeforeValidateThrowsInvalidOperationException(): void
	{
		$page = new TPage();
		$this->expectException(TInvalidOperationException::class);
		$page->getIsValid();
	}

	/**
	 * @return array{TPage, TPageTestValidator, TPageTestValidator} a page with a valid validator in no group and an invalid one in group "g"
	 */
	private function pageWithValidators(): array
	{
		$page = new TPage();
		$page->getValidators()->add($plain = new TPageTestValidator(''));
		$page->getValidators()->add($grouped = new TPageTestValidator('g', false));
		return [$page, $plain, $grouped];
	}

	public function testGetValidatorsOfAGroup(): void
	{
		[$page, $plain, $grouped] = $this->pageWithValidators();
		$this->assertSame([$grouped], $page->getValidators('g')->toArray());
		$this->assertSame([$plain, $grouped], $page->getValidators()->toArray());
	}

	public function testValidateRunsTheValidatorsOfTheGroup(): void
	{
		[$page, $plain, $grouped] = $this->pageWithValidators();
		$page->validate('g');
		$this->assertSame(0, $plain->validated);
		$this->assertSame(1, $grouped->validated);
		$page->validate();
		$this->assertSame(1, $plain->validated);
		$this->assertSame(2, $grouped->validated);
	}

	public function testGetIsValidIsFalseWhenAValidatorFails(): void
	{
		[$page, $plain, $grouped] = $this->pageWithValidators();
		$page->validate();
		$this->assertFalse($page->getIsValid());
		$grouped->setIsValid(true);
		$this->assertTrue($page->getIsValid());
	}

	public function testValidatorsOfAnEmptyOrOneValidatorList(): void
	{
		$page = new TPage();
		$page->getValidators();
		$this->assertSame([], $page->getValidators('g')->toArray());
		$page->validate();
		$this->assertTrue($page->getIsValid());

		foreach (['g' => 1, 'h' => 0] as $group => $runs) {
			$page = new TPage();
			$page->getValidators()->add($validator = new TPageTestValidator($group, false));
			$this->assertSame($runs ? [$validator] : [], $page->getValidators('g')->toArray());
			$page->validate('g');
			$this->assertSame($runs, $validator->validated);
			$this->assertFalse($page->getIsValid());
		}
	}

	// -----------------------------------------------------------------------
	// Theme / StyleSheetTheme (string and object variants)
	// -----------------------------------------------------------------------

	/**
	 * Runs the test with a service and a theme manager in the application.
	 * @param ?object $service the service of the application; null for none.
	 */
	private function withThemeManager(callable $test, ?object $service): void
	{
		$app = Prado::getApplication();
		$snapshot = PradoUnit::snapshot($app, ['_service', '_themeManager']);
		try {
			$app->setService($service);
			$app->setThemeManager($manager = new TPageTestThemeManager());
			$test($manager);
		} finally {
			PradoUnit::restore($app, $snapshot);
		}
	}

	public function testThemesResolveWithoutAServiceThroughTheApplicationThemeManager(): void
	{
		$this->withThemeManager(function ($manager) {
			$page = new TPage();
			$page->setTheme('Main');
			$page->setStyleSheetTheme('Sheet');
			$theme = $page->getTheme();
			$sheet = $page->getStyleSheetTheme();
			$this->assertSame($manager->themes['Main'], $theme);
			$this->assertSame($manager->themes['Sheet'], $sheet);
		}, null);
	}

	public function testThemesResolveThroughTheThemeManagerOfTheService(): void
	{
		$own = new TPageTestThemeManager();
		$service = new class ($own) extends TPageService {
			public function __construct(private TThemeManager $_own)
			{
				parent::__construct();
			}

			public function getThemeManager()
			{
				return $this->_own;
			}
		};
		$this->withThemeManager(function ($manager) use ($own) {
			$page = new TPage();
			$page->setTheme('Main');
			$page->setStyleSheetTheme('Sheet');
			$theme = $page->getTheme();
			$sheet = $page->getStyleSheetTheme();
			$this->assertSame($own->themes['Main'], $theme);
			$this->assertSame($own->themes['Sheet'], $sheet);
			$this->assertSame([], $manager->themes, 'the application manager is not asked');
		}, $service);
	}

	public function testGetThemeIsNullByDefault(): void
	{
		$page = new TPage();
		// setTheme has not been called → _theme is null; getTheme does not call service
		$this->assertNull(PradoUnit::getProp($page, '_theme'));
	}

public function testSetThemeWithTThemeObject(): void
	{
		$page = new TPage();
		$theme = $this->createMock(TTheme::class);
		$page->setTheme($theme);

		// getTheme() only resolves a string; with an object it returns it directly
		$this->assertSame($theme, PradoUnit::getProp($page, '_theme'));
	}

	public function testSetThemeToEmptyStringStoresNull(): void
	{
		$page = new TPage();
		$page->setTheme('');
		$this->assertNull(PradoUnit::getProp($page, '_theme'));
	}

public function testSetThemeToNonEmptyStringStoresString(): void
	{
		$page = new TPage();
		$page->setTheme('SomeTheme');
		$this->assertEquals('SomeTheme', PradoUnit::getProp($page, '_theme'));
	}

	public function testGetStyleSheetThemeIsNullByDefault(): void
	{
		$page = new TPage();
		$this->assertNull(PradoUnit::getProp($page, '_styleSheet'));
	}

	public function testSetStyleSheetThemeWithTThemeObject(): void
	{
		$page = new TPage();
		$theme = $this->createMock(TTheme::class);
		$page->setStyleSheetTheme($theme);
		$this->assertSame($theme, PradoUnit::getProp($page, '_styleSheet'));
	}

	// -----------------------------------------------------------------------
	// applyControlSkin / applyControlStyleSheet (no theme → no-op)
	// -----------------------------------------------------------------------

	public function testApplyControlSkinWithNoThemeDoesNothing(): void
	{
		$page = new TPage();
		$control = $this->createMock(\Prado\Web\UI\TControl::class);
		$page->applyControlSkin($control);
		$this->assertTrue(true); // No exception, no interaction with control
	}

	public function testApplyControlStyleSheetWithNoThemeDoesNothing(): void
	{
		$page = new TPage();
		$control = $this->createMock(\Prado\Web\UI\TControl::class);
		$page->applyControlStyleSheet($control);
		$this->assertTrue(true);
	}

	// -----------------------------------------------------------------------
	// Event raisers — verify they can be called without throwing
	// -----------------------------------------------------------------------

	public function testOnPreInitDoesNotThrow(): void
	{
		$page = new TPage();
		$page->onPreInit(null);
		$this->assertTrue(true);
	}

	public function testOnInitCompleteDoesNotThrow(): void
	{
		$page = new TPage();
		$page->onInitComplete(null);
		$this->assertTrue(true);
	}

	public function testOnPreLoadDoesNotThrow(): void
	{
		$page = new TPage();
		$page->onPreLoad(null);
		$this->assertTrue(true);
	}

	public function testOnLoadCompleteDoesNotThrow(): void
	{
		$page = new TPage();
		$page->onLoadComplete(null);
		$this->assertTrue(true);
	}

	public function testOnSaveStateCompleteDoesNotThrow(): void
	{
		$page = new TPage();
		$page->onSaveStateComplete(null);
		$this->assertTrue(true);
	}

	// -----------------------------------------------------------------------
	// Postback / callback flags
	// -----------------------------------------------------------------------

	public function testGetIsPostBackReturnsFalseByDefault(): void
	{
		$page = new TPage();
		$this->assertFalse($page->getIsPostBack());
	}

	public function testGetIsCallbackReturnsFalseByDefault(): void
	{
		$page = new TPage();
		$this->assertFalse($page->getIsCallback());
	}

	// -----------------------------------------------------------------------
	// saveState / loadState
	// -----------------------------------------------------------------------

	public function testSaveStateDoesNotThrow(): void
	{
		$page = new TPage();
		$page->saveState();
		$this->assertTrue(true);
	}

	public function testLoadStateDoesNotThrow(): void
	{
		$page = new TPage();
		$page->loadState();
		$this->assertTrue(true);
	}

	// -----------------------------------------------------------------------
	// registerRequiresPostData
	// -----------------------------------------------------------------------

	public function testRegisterRequiresPostDataWithControlDoesNotThrow(): void
	{
		$page = new TPage();
		$control = $this->createMock(\Prado\Web\UI\TControl::class);
		$control->method('getUniqueID')->willReturn('control1');
		$page->registerRequiresPostData($control);
		$this->assertTrue(true);
	}

	public function testRegisterRequiresPostDataWithStringDoesNotThrow(): void
	{
		$page = new TPage();
		$page->registerRequiresPostData('someControlID');
		$this->assertTrue(true);
	}

	// -----------------------------------------------------------------------
	// PostBack event target / parameter
	// -----------------------------------------------------------------------

	public function testGetPostBackEventTargetIsNullByDefault(): void
	{
		$page = new TPage();
		$this->assertNull($page->getPostBackEventTarget());
	}

	public function testSetAndGetPostBackEventTarget(): void
	{
		$page = new TPage();
		$control = $this->createMock(\Prado\Web\UI\TControl::class);
		$page->setPostBackEventTarget($control);
		$this->assertSame($control, $page->getPostBackEventTarget());
	}

	public function testGetPostBackEventParameterIsNullByDefaultWithNoPostData(): void
	{
		$page = new TPage();
		// With no postData (_postData is null) → returns null
		$this->assertNull($page->getPostBackEventParameter());
	}

	public function testSetAndGetPostBackEventParameter(): void
	{
		$page = new TPage();
		$page->setPostBackEventParameter('test_param');
		$this->assertEquals('test_param', $page->getPostBackEventParameter());
	}

	// -----------------------------------------------------------------------
	// Loading post data flag
	// -----------------------------------------------------------------------

	public function testGetIsLoadingPostDataReturnsFalseByDefault(): void
	{
		$page = new TPage();
		$this->assertFalse($page->getIsLoadingPostData());
	}

	// -----------------------------------------------------------------------
	// Form render flags
	// -----------------------------------------------------------------------

	public function testGetInFormRenderReturnsFalseByDefault(): void
	{
		$page = new TPage();
		$this->assertFalse($page->getInFormRender());
	}

	// -----------------------------------------------------------------------
	// ensureRenderInForm — must throw when not in form render and not callback
	// -----------------------------------------------------------------------

	public function testEnsureRenderInFormThrowsWhenNotInForm(): void
	{
		$page = new TPage();
		$control = $this->createMock(\Prado\Web\UI\TControl::class);
		$control->method('getUniqueID')->willReturn('ctrl1');

		$this->expectException(TConfigurationException::class);
		$page->ensureRenderInForm($control);
	}

	public function testEnsureRenderInFormPassesInAFormOrACallback(): void
	{
		$control = new \Prado\Web\UI\TControl();
		$page = new TPage();
		PradoUnit::setProp($page, '_inFormRender', true);
		$page->ensureRenderInForm($control);
		$callback = new \Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage();
		$callback->ensureRenderInForm($control);
		$this->assertFalse($callback->getInFormRender());
	}

	public function testBeginFormRenderRejectsASecondForm(): void
	{
		$page = $this->createPageWithClientScript();
		$page->setEnableCsrfValidation(false);
		$page->beginFormRender(null);
		$this->assertTrue($page->getInFormRender());
		try {
			$page->beginFormRender(null);
			$this->fail('a second form rendered');
		} catch (TConfigurationException $e) {
			$this->assertSame('page_form_duplicated', $e->getErrorCode());
		}
	}

	// -----------------------------------------------------------------------
	// Client state
	// -----------------------------------------------------------------------

	public function testGetClientStateIsEmptyStringByDefault(): void
	{
		$page = new TPage();
		$this->assertEquals('', $page->getClientState());
	}

	public function testSetAndGetClientState(): void
	{
		$page = new TPage();
		$page->setClientState('abc123');
		$this->assertEquals('abc123', $page->getClientState());
	}

	public function testSetClientStateToEmptyString(): void
	{
		$page = new TPage();
		$page->setClientState('value');
		$page->setClientState('');
		$this->assertEquals('', $page->getClientState());
	}

	// -----------------------------------------------------------------------
	// StatePersisterClass / StatePersister
	// -----------------------------------------------------------------------

	public function testGetStatePersisterClassDefaultIsTPageStatePersister(): void
	{
		$page = new TPage();
		$this->assertEquals(TPageStatePersister::class, $page->getStatePersisterClass());
	}

	public function testSetStatePersisterClassToSessionPersister(): void
	{
		$page = new TPage();
		$page->setStatePersisterClass(TSessionPageStatePersister::class);
		$this->assertEquals(TSessionPageStatePersister::class, $page->getStatePersisterClass());
	}

	public function testGetStatePersisterReturnsIPageStatePersister(): void
	{
		$page = new TPage();
		$persister = $page->getStatePersister();
		$this->assertInstanceOf(IPageStatePersister::class, $persister);
	}

	public function testGetStatePersisterReturnsTPageStatePersisterByDefault(): void
	{
		$page = new TPage();
		$this->assertInstanceOf(TPageStatePersister::class, $page->getStatePersister());
	}

	public function testGetStatePersisterReturnsSameInstance(): void
	{
		$page = new TPage();
		$p1 = $page->getStatePersister();
		$p2 = $page->getStatePersister();
		$this->assertSame($p1, $p2);
	}

	public function testGetStatePersisterSetsItsPageToThis(): void
	{
		$page = new TPage();
		$persister = $page->getStatePersister();
		$this->assertSame($page, $persister->getPage());
	}

	public function testGetStatePersisterRejectsAClassThatIsNoPersister(): void
	{
		$page = new TPage();
		$page->setStatePersisterClass(TList::class);
		$this->expectException(\Prado\Exceptions\TInvalidDataTypeException::class);
		$page->getStatePersister();
	}

	public function testSetStatePersisterClassCarriesTheCompressionToTheNextPersister(): void
	{
		$page = new TPage();
		$page->setStatePersisterClass(TPageStatePersister::class);
		$compression = $page->getStateCompression();
		$compression->setMethod('gzip');
		$page->setStatePersisterClass(TPageStatePersister::class);
		$this->assertSame($compression, $page->getStateCompression());

		$page->setStatePersisterClass(TSessionPageStatePersister::class);
		$this->assertSame($compression, PradoUnit::getProp($page, '_stateCompression'));
		$persister = $page->getStatePersister();
		$this->assertInstanceOf(TSessionPageStatePersister::class, $persister);
		$this->assertSame($compression, $persister->getCompression());
		$this->assertNull(PradoUnit::getProp($page, '_stateCompression'));
		$this->assertSame('gzip', $page->getStateCompression()->getMethod());
	}

	public function testCallbackUpdateModeAndViewTransition(): void
	{
		$page = new TPage();
		$this->assertSame(\Prado\Web\UI\ActiveControls\TActiveUpdateMode::Replace, $page->getCallbackUpdateMode());
		$page->setCallbackUpdateMode('Morph');
		$this->assertSame(\Prado\Web\UI\ActiveControls\TActiveUpdateMode::Morph, $page->getCallbackUpdateMode());
		$page->setCallbackUpdateMode(\Prado\Web\UI\ActiveControls\TActiveUpdateMode::Default);
		$this->assertSame(\Prado\Web\UI\ActiveControls\TActiveUpdateMode::Replace, $page->getCallbackUpdateMode());

		$this->assertFalse($page->getCallbackViewTransition());
		$page->setCallbackViewTransition('true');
		$this->assertTrue($page->getCallbackViewTransition());
	}

	// -----------------------------------------------------------------------
	// State feature flags
	// -----------------------------------------------------------------------

	public function testGetEnableStateValidationDefaultIsTrue(): void
	{
		$page = new TPage();
		$this->assertTrue($page->getEnableStateValidation());
	}

	public function testSetEnableStateValidationToFalse(): void
	{
		$page = new TPage();
		$page->setEnableStateValidation(false);
		$this->assertFalse($page->getEnableStateValidation());
	}

	public function testSetEnableStateValidationToTrue(): void
	{
		$page = new TPage();
		$page->setEnableStateValidation(false);
		$page->setEnableStateValidation(true);
		$this->assertTrue($page->getEnableStateValidation());
	}

	public function testGetEnableStateEncryptionDefaultIsFalse(): void
	{
		$page = new TPage();
		$this->assertFalse($page->getEnableStateEncryption());
	}

	public function testSetEnableStateEncryptionToTrue(): void
	{
		$page = new TPage();
		$page->setEnableStateEncryption(true);
		$this->assertTrue($page->getEnableStateEncryption());
	}

	public function testGetEnableStateCompressionDefaultIsTrue(): void
	{
		$page = new TPage();
		$this->assertTrue($page->getEnableStateCompression());
	}

	public function testSetEnableStateCompressionToFalse(): void
	{
		$page = new TPage();
		$page->setEnableStateCompression(false);
		$this->assertFalse($page->getEnableStateCompression());
	}

	public function testGetEnableStateIGBinaryDefaultIsTrue(): void
	{
		$page = new TPage();
		$this->assertTrue($page->getEnableStateIGBinary());
	}

	public function testSetEnableStateIGBinaryToFalse(): void
	{
		$page = new TPage();
		$page->setEnableStateIGBinary(false);
		$this->assertFalse($page->getEnableStateIGBinary());
	}

	public function testGetMaxStateSizeDefaultIsFourMebibytes(): void
	{
		$page = new TPage();
		$this->assertSame(4194304, $page->getMaxStateSize());
		$this->assertSame(TPage::DEFAULT_MAX_STATE_SIZE, $page->getMaxStateSize());
	}

	public function testSetMaxStateSize(): void
	{
		$page = new TPage();
		$page->setMaxStateSize('1048576');
		$this->assertSame(1048576, $page->getMaxStateSize());
		$page->setMaxStateSize(-5);
		$this->assertSame(0, $page->getMaxStateSize(), 'A negative size is no limit.');
	}

	// -----------------------------------------------------------------------
	// PagePath
	// -----------------------------------------------------------------------

	public function testGetPagePathIsEmptyStringByDefault(): void
	{
		$page = new TPage();
		$this->assertEquals('', $page->getPagePath());
	}

	public function testSetAndGetPagePath(): void
	{
		$page = new TPage();
		$page->setPagePath('Home/Index');
		$this->assertEquals('Home/Index', $page->getPagePath());
	}

	// -----------------------------------------------------------------------
	// CachingStack / registerCachingAction
	// -----------------------------------------------------------------------

	public function testGetCachingStackReturnsTStack(): void
	{
		$page = new TPage();
		$this->assertInstanceOf(TStack::class, $page->getCachingStack());
	}

	public function testGetCachingStackReturnsSameInstance(): void
	{
		$page = new TPage();
		$this->assertSame($page->getCachingStack(), $page->getCachingStack());
	}

	public function testRegisterCachingActionWithEmptyStackDoesNotThrow(): void
	{
		$page = new TPage();
		// getCachingStack() is called lazily; _cachingStack is null initially.
		// registerCachingAction only iterates if _cachingStack is non-null, so no exception.
		$page->registerCachingAction('Page', 'someMethod', ['arg1']);
		$this->assertTrue(true);
	}

	// -----------------------------------------------------------------------
	// ClientSupportsJavaScript
	// -----------------------------------------------------------------------

	public function testGetClientSupportsJavaScriptDefaultIsTrue(): void
	{
		$page = new TPage();
		$this->assertTrue($page->getClientSupportsJavaScript());
	}

	public function testSetClientSupportsJavaScriptToFalse(): void
	{
		$page = new TPage();
		$page->setClientSupportsJavaScript(false);
		$this->assertFalse($page->getClientSupportsJavaScript());
	}

	public function testSetClientSupportsJavaScriptToTrue(): void
	{
		$page = new TPage();
		$page->setClientSupportsJavaScript(false);
		$page->setClientSupportsJavaScript(true);
		$this->assertTrue($page->getClientSupportsJavaScript());
	}

	// -----------------------------------------------------------------------
	// setFocus — simple storage, no rendering side-effects
	// -----------------------------------------------------------------------

	public function testSetFocusStoresValue(): void
	{
		$page = new TPage();
		$page->setFocus('myElementId');

		$this->assertEquals('myElementId', PradoUnit::getProp($page, '_focus'));
	}

	// -----------------------------------------------------------------------
	// getClientScript — ClientScriptManagerClass
	// -----------------------------------------------------------------------

	/**
	 * Returns the client script manager of a new page whose service names the given class.
	 * @param string $class the ClientScriptManagerClass of the page service
	 */
	private function clientScriptOfClass(string $class): TClientScriptManager
	{
		$app = Prado::getApplication();
		$savedService = $app->getService();
		$service = new TPageService();
		$service->setClientScriptManagerClass($class);
		$app->setService($service);
		try {
			$page = new TPage();
			$manager = $page->getClientScript();
			$this->assertSame($manager, $page->getClientScript());
			return $manager;
		} finally {
			$app->setService($savedService);
		}
	}

	public function testGetClientScriptWithoutAServiceIsTClientScriptManager(): void
	{
		$app = Prado::getApplication();
		$snapshot = PradoUnit::snapshot($app, ['_service']);
		try {
			$app->setService(null);
			$this->assertSame(TClientScriptManager::class, (new TPage())->getClientScript()::class);
		} finally {
			PradoUnit::restore($app, $snapshot);
		}
	}

	public function testGetClientScriptAcceptsTheClassAndASubclass(): void
	{
		$this->assertSame(TClientScriptManager::class, $this->clientScriptOfClass(TClientScriptManager::class)::class);
		$this->assertInstanceOf(TPageFocusClientScriptManager::class, $this->clientScriptOfClass(TPageFocusClientScriptManager::class));
	}

	public function testGetClientScriptAcceptsAnAliasedShortClassName(): void
	{
		$this->assertInstanceOf(TClientScriptManager::class, $this->clientScriptOfClass('TClientScriptManager'));
	}

	public function testGetClientScriptRejectsAnotherOrUnknownClass(): void
	{
		foreach ([TPage::class, 'NoSuchClientScriptManager'] as $class) {
			try {
				$this->clientScriptOfClass($class);
				$this->fail($class . ' was accepted');
			} catch (TConfigurationException $e) {
				$this->assertSame('page_csmanagerclass_invalid', $e->getErrorCode());
			}
		}
	}

	// -----------------------------------------------------------------------
	// endFormRender — focus registration
	// -----------------------------------------------------------------------

	/**
	 * Returns a page whose client script manager records focus registrations.
	 */
	private function createPageWithClientScript(): TPage
	{
		$page = new TPage();
		PradoUnit::setProp($page, '_clientScript', new TPageFocusClientScriptManager($page));
		return $page;
	}

	public function testEndFormRenderWithoutFocusRegistersNoFocus(): void
	{
		$page = $this->createPageWithClientScript();
		$page->endFormRender(null);

		$this->assertSame([], $page->getClientScript()->focusTargets);
	}

	public function testEndFormRenderRegistersFocusElementId(): void
	{
		$page = $this->createPageWithClientScript();
		$page->setFocus('myElementId');
		$page->endFormRender(null);

		$this->assertSame(['myElementId'], $page->getClientScript()->focusTargets);
	}

	public function testEndFormRenderRegistersFocusControlClientId(): void
	{
		$page = $this->createPageWithClientScript();
		$control = new TControl();
		$control->setID('myControl');
		$control->setPage($page);
		$page->setFocus($control);
		$page->endFormRender(null);

		$this->assertSame([$control->getClientID()], $page->getClientScript()->focusTargets);
	}

	public function testEndFormRenderRegistersNoFocusForAnInvisibleControl(): void
	{
		$page = $this->createPageWithClientScript();
		$control = new TControl();
		$control->setID('myControl');
		$control->setPage($page);
		$control->setVisible(false);
		$page->setFocus($control);
		$page->endFormRender(null);

		$this->assertSame([], $page->getClientScript()->focusTargets);
		$this->assertFalse($page->getInFormRender());
	}

	public function testEndFormRenderIgnoresPostedLastFocus(): void
	{
		$page = $this->createPageWithClientScript();
		PradoUnit::setProp($page, '_postData', new TMap([TPage::FIELD_LASTFOCUS => "x');alert(1);//"]));
		$page->endFormRender(null);

		$this->assertSame([], $page->getClientScript()->focusTargets);
	}

	public function testEndFormRenderPrefersSetFocusOverPostedLastFocus(): void
	{
		$page = $this->createPageWithClientScript();
		PradoUnit::setProp($page, '_postData', new TMap([TPage::FIELD_LASTFOCUS => 'postedId']));
		$page->setFocus('myElementId');
		$page->endFormRender(null);

		$this->assertSame(['myElementId'], $page->getClientScript()->focusTargets);
	}

	public function testEndFormRenderEndsFormRender(): void
	{
		$page = $this->createPageWithClientScript();
		PradoUnit::setProp($page, '_inFormRender', true);
		$page->endFormRender(null);

		$this->assertFalse($page->getInFormRender());
	}

	// -----------------------------------------------------------------------
	// CSRF validation
	// -----------------------------------------------------------------------

	public function testGetEnableCsrfValidationDefaultIsTrue(): void
	{
		$page = new TPage();
		$this->assertTrue($page->getEnableCsrfValidation());
		$page->setEnableCsrfValidation(false);
		$this->assertFalse($page->getEnableCsrfValidation());
		$page->setEnableCsrfValidation('true');
		$this->assertTrue($page->getEnableCsrfValidation());
	}

	/**
	 * Runs the test with a response that records cookies, a fresh CSRF secret, and
	 * no token in the request, restoring the globals afterwards.
	 * @param callable $test receives the request and a token of the secret
	 */
	private function withCsrfSecret(callable $test): void
	{
		$app = Prado::getApplication();
		$obLevel = ob_get_level();
		$savedResponse = $app->getResponse();
		$savedService = $app->getService();
		$savedPost = $_POST;
		$savedGet = $_GET;
		$app->setResponse(new TTestCookieResponse());
		$app->setService(new TPageService());
		unset($_POST[THttpRequest::CSRF_TOKEN_FIELD], $_GET[THttpRequest::CSRF_TOKEN_FIELD]);
		try {
			$request = $app->getRequest();
			$test($request, $request->getCsrfToken(true));
		} finally {
			$_POST = $savedPost;
			$_GET = $savedGet;
			$app->setResponse($savedResponse);
			$app->setService($savedService);
			// the first getResponse() of the run bootstraps the response, which starts a buffer
			while (ob_get_level() > $obLevel) {
				ob_end_clean();
			}
		}
	}

	public function testEnsureCsrfTokenRefusesAMissingOrInvalidToken(): void
	{
		$this->withCsrfSecret(function (THttpRequest $request, string $token) {
			$page = new TPage();
			foreach ([null, 'bad', $token] as $sent) {
				unset($_POST[THttpRequest::CSRF_TOKEN_FIELD]);
				if ($sent === $token) {
					$_GET[THttpRequest::CSRF_TOKEN_FIELD] = $sent;
				} elseif ($sent !== null) {
					$_POST[THttpRequest::CSRF_TOKEN_FIELD] = $sent;
				}
				try {
					PradoUnit::invoke($page, 'ensureCsrfToken');
					$this->fail('the token ' . var_export($sent, true) . ' was accepted');
				} catch (THttpException $e) {
					$this->assertSame(400, $e->getStatusCode());
					$this->assertSame('page_csrf_token_invalid', $e->getErrorCode());
				}
			}
			unset($_GET[THttpRequest::CSRF_TOKEN_FIELD]);

			// the POST field passes, and a page without validation skips the check
			$_POST[THttpRequest::CSRF_TOKEN_FIELD] = $token;
			PradoUnit::invoke($page, 'ensureCsrfToken');
			$_POST[THttpRequest::CSRF_TOKEN_FIELD] = 'bad';
			$page->setEnableCsrfValidation(false);
			PradoUnit::invoke($page, 'ensureCsrfToken');
			$this->assertTrue(true);
		});
	}

	public function testBeginFormRenderRegistersTheCsrfToken(): void
	{
		$this->withCsrfSecret(function (THttpRequest $request, string $token) {
			$page = new TPage();
			$page->beginFormRender(null);
			$fields = $page->getClientScript()->getHiddenFields();
			$this->assertArrayHasKey(TPage::FIELD_PAGESTATE, $fields);
			$this->assertArrayHasKey(TPage::FIELD_CSRF_TOKEN, $fields);
			$this->assertNotEquals($token, $fields[TPage::FIELD_CSRF_TOKEN]);
			$this->assertTrue($request->validateCsrfToken($fields[TPage::FIELD_CSRF_TOKEN]));

			$page = new TPage();
			$page->setEnableCsrfValidation(false);
			$page->beginFormRender(null);
			$this->assertArrayNotHasKey(TPage::FIELD_CSRF_TOKEN, $page->getClientScript()->getHiddenFields());
		});
	}

	// -----------------------------------------------------------------------
	// System post field constants
	// -----------------------------------------------------------------------

	public function testFieldCsrfTokenConstant(): void
	{
		$this->assertEquals('PRADO_CSRF_TOKEN', TPage::FIELD_CSRF_TOKEN);
		$this->assertTrue(PradoUnit::invoke(new TPage(), 'isSystemPostField', TPage::FIELD_CSRF_TOKEN));
	}

	public function testFieldPostbackTargetConstant(): void
	{
		$this->assertEquals('PRADO_POSTBACK_TARGET', TPage::FIELD_POSTBACK_TARGET);
	}

	public function testFieldPostbackParameterConstant(): void
	{
		$this->assertEquals('PRADO_POSTBACK_PARAMETER', TPage::FIELD_POSTBACK_PARAMETER);
	}

	public function testDeprecatedFieldLastFocusConstantIsStillReserved(): void
	{
		$this->assertEquals('PRADO_LASTFOCUS', TPage::FIELD_LASTFOCUS);
		$this->assertTrue(PradoUnit::invoke(new TPage(), 'isSystemPostField', TPage::FIELD_LASTFOCUS));
	}

	public function testFieldPageStateConstant(): void
	{
		$this->assertEquals('PRADO_PAGESTATE', TPage::FIELD_PAGESTATE);
	}

	public function testFieldCallbackTargetConstant(): void
	{
		$this->assertEquals('PRADO_CALLBACK_TARGET', TPage::FIELD_CALLBACK_TARGET);
	}

	public function testFieldCallbackParameterConstant(): void
	{
		$this->assertEquals('PRADO_CALLBACK_PARAMETER', TPage::FIELD_CALLBACK_PARAMETER);
	}

	public function testDecodeUTF8ConvertsStringsAndArrays()
	{
		$static = PradoUnit::snapshotStatic(\Prado\Util\TUtf8Converter::class, ['_iconv']);
		try {
			foreach ([null, false] as $iconv) {
				PradoUnit::setStaticProp(\Prado\Util\TUtf8Converter::class, '_iconv', $iconv);
				$decoded = PradoUnit::invoke(TPage::class, 'decodeUTF8', ['a' => "caf\u{e9}", 'b' => ["\u{e9}"], 'c' => 5], 'ISO-8859-1');
				$this->assertSame(['a' => "caf\xe9", 'b' => ["\xe9"], 'c' => 5], $decoded);
			}
		} finally {
			PradoUnit::restoreStatic(\Prado\Util\TUtf8Converter::class, $static);
		}
	}

	public function testDecodeUTF8OfEmptyAndOneElementArrays()
	{
		$this->assertSame([], PradoUnit::invoke(TPage::class, 'decodeUTF8', [], 'ISO-8859-1'));
		$this->assertSame(["\xe9"], PradoUnit::invoke(TPage::class, 'decodeUTF8', ["\u{e9}"], 'ISO-8859-1'));
	}

	public function testDecodeUTF8OfAnUnknownCharsetKeepsTheString()
	{
		$this->assertSame("caf\u{e9}", PradoUnit::invoke(TPage::class, 'decodeUTF8', "caf\u{e9}", 'NO-SUCH-ENCODING'));
	}
}

/**
 * Records the targets passed to registerFocusControl() without registering scripts.
 */
class TPageFocusClientScriptManager extends TClientScriptManager
{
	public array $focusTargets = [];

	public function registerFocusControl($target)
	{
		$this->focusTargets[] = $target;
	}
}

/**
 * A validator in a group whose result a test sets.
 */
class TPageTestValidator extends \Prado\TComponent implements \Prado\Web\UI\IValidator
{
	public int $validated = 0;
	private string $_errorMessage = '';

	public function __construct(private string $group, private bool $valid = true)
	{
		parent::__construct();
	}

	public function validate()
	{
		$this->validated++;
		return $this->valid;
	}

	public function getIsValid()
	{
		return $this->valid;
	}

	public function setIsValid($value)
	{
		$this->valid = $value;
	}

	public function getErrorMessage()
	{
		return $this->_errorMessage;
	}

	public function setErrorMessage($value)
	{
		$this->_errorMessage = $value;
	}

	public function getValidationGroup()
	{
		return $this->group;
	}
}

/**
 * Theme manager returning one recorded theme stub for each name.
 */
class TPageTestThemeManager extends TThemeManager
{
	/** @var array<string, TTheme> the themes by name */
	public array $themes = [];

	public function getTheme($name)
	{
		return $this->themes[$name] ??= (new \ReflectionClass(TTheme::class))->newInstanceWithoutConstructor();
	}
}
