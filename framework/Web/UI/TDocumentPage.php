<?php

/**
 * TDocumentPage class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\IO\TTextWriter;
use Prado\TPropertyValue;
use Prado\Web\Javascripts\TStyleSheetInliner;
use Prado\Web\THttpUtility;
use Prado\Web\TMediaType;
use Prado\Web\UI\ActiveControls\IActiveControl;
use Prado\Web\UI\ActiveControls\ICallbackEventHandler;

/**
 * TDocumentPage class.
 *
 * TDocumentPage renders an HTML document from a template outside a page service:
 * in a web request, a cron task, or the shell.  It runs the page life cycle once,
 * from onPreInit to onUnload, without view state, client JavaScript, a postback, or
 * a callback.  {@see renderDocument()} returns the HTML.
 *
 * <code>
 * // Documents/Invoice.php, with its template in Documents/Invoice.tpl
 * class Invoice extends TDocumentPage
 * {
 *     public function setOrder($order) { ... }
 *     public function onLoad($param) { parent::onLoad($param); $this->Items->DataSource = ...; }
 * }
 * $page = new Invoice();
 * $page->setOrder($order);
 * $html = $page->renderDocument();
 * </code>
 *
 * A page without a template file of its own takes one with {@see setTemplate()}:
 * <code>
 * $page = new TDocumentPage();
 * $page->setTemplate($app->getTemplateManager()->getTemplateByFileName($file));
 * </code>
 *
 * A template uses a MasterClass, template controls, themes, and data-bound
 * controls as a web page does.  A control that needs a postback or a callback
 * ({@see IPostBackEventHandler}, {@see IPostBackDataHandler}, {@see IActiveControl},
 * {@see ICallbackEventHandler}) throws when the page renders.  A {@see TForm}
 * renders without the page state and CSRF fields.
 *
 * | Property | Effect |
 * |---|---|
 * | {@see setPublishStyle PublishStyle} | how published files are referenced ({@see TDocumentPublishStyle}) |
 * | {@see setAbsoluteUrl AbsoluteUrl} | the base of the asset URLs of the `Url` publish style |
 * | {@see setInlineStyles InlineStyles} | copies style sheet rules into style attributes ({@see TStyleSheetInliner}) |
 * | Theme, StyleSheetTheme | the theme's style sheets are written into the head as `<style>` elements |
 *
 * Every control publishes its files through the page ({@see TControl::publishFilePath()}),
 * so `<%~ file %>`, {@see TControl::publishAsset()}, and a master or nested template
 * control follow the PublishStyle.  {@see getCurrentDocument()} is the document
 * being rendered; a template instantiated before its controls are attached to the
 * page publishes through it.
 *
 * A subclass extends the rendering at these points:
 * - {@see processDocument()} transforms the rendered HTML;
 * - {@see publishDocumentFile()} handles a publish style;
 * - {@see getPublishStyleClass()} names the enum of the publish styles.
 *
 * Without a web request, these parts of a page read request data or need configuration:
 * - {@see TThemeManager} and {@see \Prado\Web\TAssetManager} need an explicit
 *   BasePath and BaseUrl;
 * - `<%/ %>` reads the URL of the request;
 * - the `action` of a {@see TForm} reads the request URI;
 * - a registered style sheet renders as a relative `<link>` with the CSP nonce of the request;
 * - embedded theme CSS keeps its relative `url()` references;
 * - the vary-by keys of {@see \Prado\Web\UI\WebControls\TOutputCache} read the request and session.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TDocumentPage extends TPage
{
	/** @var TDocumentPage[] the documents being rendered, the innermost last. */
	private static array $_documents = [];

	/** @var bool whether the document has rendered. */
	private bool $_rendered = false;

	/** @var string the publish style of published files. */
	private string $_publishStyle = TDocumentPublishStyle::Url;

	/** @var ?string the base of the asset URLs. */
	private ?string $_absoluteUrl = null;

	/** @var bool whether style sheet rules are copied into style attributes. */
	private bool $_inlineStyles = false;

	/** @var bool whether a form is rendering. */
	private bool $_documentInFormRender = false;

	/**
	 * Turns off view state, client JavaScript, and state validation.
	 */
	public function __construct()
	{
		$this->setEnableViewState(false);
		$this->setClientSupportsJavaScript(false);
		$this->setEnableStateValidation(false);
		parent::__construct();
	}

	/**
	 * Returns the document being rendered.
	 * @return ?TDocumentPage the innermost document in {@see renderDocument()}, null outside one.
	 */
	public static function getCurrentDocument(): ?TDocumentPage
	{
		return self::$_documents ? self::$_documents[array_key_last(self::$_documents)] : null;
	}

	/**
	 * Runs the page life cycle and returns the HTML of the document.  A document renders once.
	 * @throws TInvalidOperationException when the document has rendered.
	 * @return string the HTML from {@see processDocument()}.
	 */
	public function renderDocument(): string
	{
		if ($this->_rendered) {
			throw new TInvalidOperationException('documentpage_rendered', static::class);
		}
		$this->_rendered = true;
		$writer = new TTextWriter();
		self::$_documents[] = $this;
		try {
			$this->processNormalRequest(new THtmlWriter($writer));
		} finally {
			array_pop(self::$_documents);
		}
		return $this->processDocument($writer->flush());
	}

	/**
	 * Transforms the rendered HTML.  With {@see getInlineStyles InlineStyles} on, the
	 * style sheet rules are copied into style attributes.
	 * @param string $html the rendered HTML.
	 * @return string the HTML of the document.
	 */
	protected function processDocument(string $html): string
	{
		if ($this->getInlineStyles()) {
			return (new TStyleSheetInliner())->inline($html);
		}
		return $html;
	}

	/**
	 * Publishes a file by the {@see getPublishStyle PublishStyle}.  Every control of the
	 * page, {@see publishAsset()}, and the `<%~ file %>` template tag call it.
	 * @param string $fullPath the absolute path of the file.
	 * @param bool $checkTimestamp whether a published file is republished when the source is newer.
	 * @return string the reference to the file in the document.
	 */
	public function publishFilePath($fullPath, $checkTimestamp = false)
	{
		return $this->publishDocumentFile($this->getPublishStyle(), $fullPath, $checkTimestamp);
	}

	/**
	 * Publishes a file by a publish style.  A subclass handles its own styles and calls
	 * the parent for the others.
	 *
	 * | Style | Result |
	 * |---|---|
	 * | `Embed` | a `data:` URI of the file |
	 * | `Url` and any other | the asset manager URL under {@see getAbsoluteUrl AbsoluteUrl} |
	 *
	 * @param string $style the publish style.
	 * @param string $fullPath the absolute path of the file.
	 * @param bool $checkTimestamp whether a published file is republished when the source is newer.
	 * @throws TInvalidDataValueException when the style is `Embed` and the path is a directory.
	 * @throws TConfigurationException when the style is `Url` and AbsoluteUrl is not set.
	 * @return string the reference to the file in the document.
	 */
	protected function publishDocumentFile(string $style, $fullPath, $checkTimestamp)
	{
		if ($style === TDocumentPublishStyle::Embed) {
			if (!is_file($fullPath)) {
				throw new TInvalidDataValueException('documentpage_embed_invalid', $fullPath);
			}
			$type = TMediaType::mimeTypeFromFilename($fullPath) ?? 'application/octet-stream';
			return 'data:' . $type . ';base64,' . base64_encode((string) file_get_contents($fullPath));
		}
		if (($base = $this->getAbsoluteUrl()) === null) {
			throw new TConfigurationException('documentpage_absoluteurl_required', static::class);
		}
		$url = parent::publishFilePath($fullPath, $checkTimestamp);
		if (preg_match('/^[a-z][a-z0-9+.\-]*:\/\//i', $url)) {
			return $url;
		}
		return $base . '/' . ltrim(preg_replace('/^\.\//', '', $url), '/');
	}

	/**
	 * @return string the {@see TDocumentPublishStyle} of published files. Defaults to `Url`.
	 */
	public function getPublishStyle(): string
	{
		return $this->_publishStyle;
	}

	/**
	 * Sets the publish style, a value of the enum from {@see getPublishStyleClass()}.
	 * @param string $value the publish style of published files.
	 */
	public function setPublishStyle($value)
	{
		$this->_publishStyle = TPropertyValue::ensureEnum($value, $this->getPublishStyleClass());
	}

	/**
	 * Returns the enum class of the publish styles; a subclass returns a subclass of
	 * {@see TDocumentPublishStyle} to add styles.
	 * @return string the enum class name.
	 */
	protected function getPublishStyleClass(): string
	{
		return TDocumentPublishStyle::class;
	}

	/**
	 * @return ?string the base of the asset URLs, without a trailing slash; null when it is not set.
	 */
	public function getAbsoluteUrl(): ?string
	{
		return $this->_absoluteUrl;
	}

	/**
	 * Sets the base of the asset URLs, which the `Url` publish style requires.
	 * @param ?string $value the base URL, e.g. "https://www.example.com"; null or '' unsets it.
	 */
	public function setAbsoluteUrl($value)
	{
		$value = rtrim(TPropertyValue::ensureString($value), '/');
		$this->_absoluteUrl = $value === '' ? null : $value;
	}

	/**
	 * @return bool whether style sheet rules are copied into style attributes. Defaults to false.
	 */
	public function getInlineStyles(): bool
	{
		return $this->_inlineStyles;
	}

	/**
	 * Sets whether {@see processDocument()} copies style sheet rules into style attributes.
	 * @param bool|string $value whether style sheet rules are copied into style attributes.
	 */
	public function setInlineStyles($value)
	{
		$this->_inlineStyles = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * Checks the controls, raises OnPreRenderComplete, and writes the style sheets of
	 * the Theme and StyleSheetTheme into the head as `<style>` elements, one for each
	 * media type.
	 * @param mixed $param the event parameter.
	 * @throws TConfigurationException when a control needs a postback or a callback.
	 */
	public function onPreRenderComplete($param)
	{
		$this->ensureDocumentControls($this);
		$this->raiseEvent('OnPreRenderComplete', $this, $param);
		$styles = [];
		foreach ([$this->getTheme(), $this->getStyleSheetTheme()] as $theme) {
			if (!($theme instanceof TTheme)) {
				continue;
			}
			$length = strlen($theme->getBaseUrl());
			foreach ($theme->getStyleSheetFiles() as $url) {
				$file = $theme->getBasePath() . str_replace('/', DIRECTORY_SEPARATOR, substr($url, $length));
				if (is_file($file)) {
					$media = $this->getCssMediaType($url, $theme);
					$styles[$media] = ($styles[$media] ?? '') . rtrim((string) file_get_contents($file)) . "\n";
				}
			}
		}
		if ($styles === [] || ($head = $this->getHead()) === null) {
			return;
		}
		foreach ($styles as $media => $css) {
			$attribute = $media === '' ? '' : ' media="' . THttpUtility::htmlEncode($media) . '"';
			$head->getControls()->add('<style' . $attribute . ">\n" . $css . "</style>\n");
		}
	}

	/**
	 * Checks that no descendant needs a postback or a callback.
	 * @param TControl $control the control whose descendants are checked.
	 * @throws TConfigurationException when such a control is found.
	 */
	protected function ensureDocumentControls(TControl $control): void
	{
		foreach ($control->getHasControls() ? $control->getControls() : [] as $child) {
			if (!($child instanceof TControl)) {
				continue;
			}
			if ($child instanceof IActiveControl || $child instanceof ICallbackEventHandler || $child instanceof IPostBackEventHandler || $child instanceof IPostBackDataHandler) {
				throw new TConfigurationException('documentpage_control_unsupported', $child::class, $child->getUniqueID());
			}
			$this->ensureDocumentControls($child);
		}
	}

	/**
	 * @return bool false; a document does not listen to global events.
	 */
	public function getAutoGlobalListen()
	{
		return false;
	}

	/**
	 * Does nothing; {@see renderDocument()} runs the document.
	 * @param THtmlWriter $writer the writer.
	 */
	public function run($writer)
	{
	}

	/**
	 * @return bool false; a document has no postback.
	 */
	public function getIsPostBack()
	{
		return false;
	}

	/**
	 * @return bool false; a document has no callback.
	 */
	public function getIsCallback()
	{
		return false;
	}

	/**
	 * @return ?TControl null; a document has no postback.
	 */
	public function getPostBackEventTarget()
	{
		return null;
	}

	/**
	 * @return ?string null; a document has no postback.
	 */
	public function getPostBackEventParameter()
	{
		return null;
	}

	/**
	 * Does nothing; a document has no input to validate.
	 * @param ?string $validationGroup the validation group.
	 */
	public function validate($validationGroup = null)
	{
	}

	/**
	 * @return bool true; a document has no input to validate.
	 */
	public function getIsValid()
	{
		return true;
	}

	/**
	 * Does nothing; a document keeps no control state.
	 */
	public function saveState()
	{
	}

	/**
	 * Does nothing; a document keeps no control state.
	 */
	public function loadState()
	{
	}

	/**
	 * Does nothing; a document keeps no page state.
	 */
	protected function loadPageState()
	{
	}

	/**
	 * Does nothing; a document keeps no page state.
	 */
	protected function savePageState()
	{
	}

	/**
	 * Does nothing; a document has no post data.
	 * @param mixed $postData the post data.
	 * @param bool $beforeLoad whether the call is before onLoad.
	 */
	protected function processPostData($postData, $beforeLoad)
	{
	}

	/**
	 * @return bool whether a form is rendering.
	 */
	public function getInFormRender()
	{
		return $this->_documentInFormRender;
	}

	/**
	 * Does nothing; a control in a document may render outside a form.
	 * @param TControl $control the control being rendered.
	 */
	public function ensureRenderInForm($control)
	{
	}

	/**
	 * Marks the start of a form rendering; a document registers no page state or CSRF field.
	 * @param THtmlWriter $writer the writer.
	 */
	public function beginFormRender($writer)
	{
		$this->_documentInFormRender = true;
	}

	/**
	 * Marks the end of a form rendering.
	 * @param THtmlWriter $writer the writer.
	 */
	public function endFormRender($writer)
	{
		$this->_documentInFormRender = false;
	}
}
