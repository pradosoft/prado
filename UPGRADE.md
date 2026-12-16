# Upgrading Instructions for PRADO Framework v4.3.3

### !!!IMPORTANT!!!

The following upgrading instructions are cumulative. That is,
if you want to upgrade from version A to version C and there is
version B between A and C, you need to following the instructions
for both A and B.

Preparing for v4.4
------------------
4.3.3 runs code written for 4.4 where the two overlap, so an application makes these changes on 4.3.3
and upgrades without them. The 4.4 UPGRADE.md lists every change.
- 4.4 requires PHP 8.2. Run the application on PHP 8.2 or later under 4.3.3 first.
- 4.4 changes these defaults. Set each one explicitly on 4.3.3 to the value the application keeps, and
  the upgrade changes nothing:
  - `TApplication.Mode`: 4.4 defaults to `Normal`; 4.3 defaults to `Debug`.
  - `TSecurityManager.EncryptionKeyAlgorithm`: 4.4 defaults to `sha256`; 4.3 to `md5`. Data encrypted under
    one value, such as auto-login cookies and encrypted page state, does not decrypt under the other.
  - `TSecurityManager.UseEncryptionHmac`: 4.4 defaults to `true`; 4.3 to `false`. With `true`, data
    encrypted without an HMAC does not decrypt.
  - `TSecurityManager.EncryptionVersion`: 4.4 defaults to `2`; 4.3 to `1`. Version `2` derives the cipher
    key with HKDF and uses the full key length of the cipher; version `1` gives OpenSSL 128 bits of a
    hexadecimal digest. 4.3.3 and 4.4 decrypt both versions; 4.3.2 and earlier decrypt only `1`. Set `2`
    once every node runs 4.3.3 or later, or keep `1` on 4.4 while 4.3.2 nodes read its data.
  - `TUserManager.PasswordMode`: 4.4 defaults to `SHA1`; 4.3 to `MD5`.
  - `THttpCookie.HttpOnly`: 4.4 defaults to `true`. A cookie that JavaScript reads sets `HttpOnly="false"`.
  - `TPageService.IdSeparator`: 4.4 defaults to `:`; 4.3 to `$`. It separates the IDs of a control `UniqueID`,
    which names the posted fields: `ctl0:Main:Note`. The OWASP Core Rule Set rule 942290 rejects `$` before
    an ID such as `Note` or `Order`. With `:`, application JavaScript, tests, and `findControl()` paths that
    write a name with `$` change to `:`. Code that builds or parses a name reads `TControl::getIdSeparator()`.
- 4.4 limits the `TSecurityManager` algorithms. `HashAlgorithm` takes an HMAC algorithm with a digest of 256
  bits or more, so `md5`, `sha1`, and `sha224` are refused. `CryptAlgorithm` takes a cipher with a 16 byte IV
  and a key of 128 bits or more, so ECB ciphers, DES, 3DES, Blowfish, the AEAD ciphers (GCM, CCM, OCB,
  ChaCha20-Poly1305), XTS, and CTS are refused. Set a value 4.4 accepts on 4.3.3, such as `sha256` and
  `aes-256-cbc`; data signed or encrypted under the old value is then invalid.
- 4.4 refuses a postback or callback without the page's CSRF token. A form or script outside Prado that
  posts to a page adds the token when it moves to 4.4.
- ActiveRecord, SqlMap, and RPC leave the framework in 4.4. An application that uses them requires
  `pradosoft/prado-activerecord`, `pradosoft/prado-sqlmap`, or `pradosoft/prado-rpc` when it moves to 4.4.
  Namespaces and class names are unchanged.
- 4.4 renders a message file pattern that quotes a placeholder in single apostrophes, `'{0}'`, as the literal
  text `{0}`; 4.3.3 still replaces its placeholders. Double the apostrophes beside the braces, `''{0}''`, in the
  message files of the application and its extensions.
- ActiveRecord and SqlMap leave the framework in 4.4. An application that uses them requires
  `pradosoft/prado-activerecord` or `pradosoft/prado-sqlmap` when it moves to 4.4. Namespaces and class names
  are unchanged. RPC has already left the framework in 4.3.3; see below.
- 4.4 moves the logging classes from `Prado\Util` to `Prado\Util\Log` without aliases. Short class names in
  configuration (`class="TLogRouter"`) resolve on both versions; `use` statements change at the upgrade.
- Use the 4.4 names, which 4.3.3 provides: `TDatePicker.DateInputMode` for `InputMode`,
  `TReCaptcha2::getCaptchaResponse()` for `getResponse()`, `TDbCronManager` for `TDbCronModule`, `TWebColor`
  for `TWebColors`, `TTextBoxMode::DatetimeLocal` for `Datetime`, and TReCaptcha2 for TReCaptcha.
- A PHP-configured `TFeedService` lists its feeds under a `feeds` key.
- `TPsrSimpleCache`, `TPsrCacheItemPool`, and `TPsrCache` (with `psr/cache` and `psr/simple-cache`), and
  `TPsrLogger` and `TPsrLogRoute` (with `psr/log`), have the same class names on 4.3.3 and 4.4. All caching in
  Prado 5 is PSR compliant, so cache access through `TPsrSimpleCache` or `TPsrCacheItemPool` carries over
  to 4.4 and 5 unchanged.
- The PSR-18 `THttpClient`, the PSR-7 `TRequest` and `TResponse`, and `TCachedHttpClient` (with
  `psr/http-message` and `psr/http-client`) have the same class names and synchronous methods on 4.3.3 and 4.4.
  4.4 adds `sendAsync()` and `requestAsync()`, and lets a `TCancellationToken` time out.

Upgrading from v4.3.2
---------------------
- The bug fixes back-ported from 4.4 (#1497) change these results; HISTORY.md lists every fix:
  - A module's `lazy` attribute is read as a boolean: `lazy="false"`, or any value other than `true`, loads the
    module at once. Any non-empty string deferred it.
  - `TArraySubscription::subscribe()` throws for a list key outside 0 to `count()`, and `clear()` of a read-only
    `TWeakMap` throws, as their read-only and bounds checks document; both changed the collection before.
  - A condition of `'0'` in `TSqlCriteria` and `TDbCommandBuilder` is the clause `WHERE 0`; it was ignored, so
    `deleteAll('0')` deleted every row.
  - `TDbCache::set()` on SQLite with no cache table and `AutoCreateCacheTable` off returns false, as on the other drivers; it
    threw `TDbException`.
  - `TTheme` caches its CSS list for each culture. In Performance mode, flush the cache after the upgrade, since
    the entries that 4.3.2 wrote hold the list of the first culture.
  - A `TSoapService` ConfigFile that is not an XML document, or a PHP file that returns no array, throws
    `soapservice_configfile_unreadable`; a PHP-configured application reads a PHP ConfigFile.
  - A `TEventTriggeredCallback` `EventName` with an `On` prefix in any letter case, such as `OnClick`, listens to
    `click`; only a lowercase `on` prefix was stripped.
  - `TCachedHttpClient` stores a body of at most `MaxBodySize` bytes, 4 MiB by default; `0` stores any size.
- The reviewed behavior changes back-ported from 4.4 (#1497):
  - A specific `TWizard` button style overrides the generic `NavigationButtonStyle` for a property both set.
  - A `TDataGrid` or `TDataList` selected, edit, or alternating item style's alignment and wrap override the
    item style's.
  - A new managed `TPagedList` is on page 0, and `OnPageIndexChanged` receives a
    `TPagedListPageChangedEventParameter` with the old page; it received null.
  - A posted page state that decompresses to more than `TPage::MaxStateSize`, 4 MiB by default, is corrupted
    and fails with HTTP 400. A page with a larger state sets `MaxStateSize` in its page directive or `<pages>`
    configuration; 0 is no limit.
  - A jQuery UI callback raises only an event of the control's `getValidEvents()`, so a callback no longer
    raises `TJuiDroppable.OnCallback`. Handle a droppable event, such as `OnDrop`, or raise a `TCallback`.
  - A `TTableGateway` or `TActiveRecord` dynamic finder whose name has text that is not a column throws
    `dbtablegateway_mismatch_column_name`; rename it to the columns it means.
  - The log routes indent the continuation lines of a multi-line message, such as an exception trace or a
    `TVarDumper` dump, by four spaces and write the other control characters as `\xNN`. A parser that needs the
    raw message lines sets `EscapeControlCharacters="false"` on its route.
  - A `TMemCache` expiration time over 30 days lasts that long. Pass seconds, not a timestamp; a future
    timestamp still works in 4.3.
  - `TDbCache` keys its table state by connection; the first request after the upgrade checks the table and
    flushes expired items once more.
  - A `Date` `TDataTypeValidator` without a `DateFormat` accepts a date before 1970.
  - Setting `TTabPanel::ActiveViewIndex` clears `ActiveViewID`; set `ActiveViewID` alone to select by ID.
  - Under the command line, `THttpRequest::getApplicationUrl()` and `constructUrl()` for a relative or Windows
    `SCRIPT_NAME` start with `/`.
  - `update()` of the PHP and XLIFF message sources returns false when no message matches.
    `MessageSource_XLIFF::catalogues()` lists `.xlf` files.
  - `TTarFileExtractor` throws for a GNU long name over `MAX_LONG_NAME_LENGTH`, 64 KiB, and for a failed
    command-line decompression, and resolves a hard link name from the archive root.
- A ValidationKey or EncryptionKey that `TSecurityManager` generates is 64 hexadecimal characters, 256 bits;
  it was 32 characters. A key already in the application global state is kept, so existing signed and
  encrypted data stays valid. To move an existing application to 256 bit keys, configure new ValidationKey
  and EncryptionKey values of 64 random hexadecimal characters, such as the output of
  `php -r "echo bin2hex(random_bytes(32));"`; data signed or encrypted under the old keys is then invalid.
  `TSecurityManager.EncryptionVersion="2"` encrypts with the full key length of the cipher; see "Preparing
  for v4.4".
- The synchronous PSR-18 HTTP client from 4.4, `Prado\IO\HttpClient\THttpClient`, is in the framework, with
  the PSR-7 messages in `Prado\IO\Http` and the `TStream` and `TResourceUri` it is built on. An application that
  uses it requires `psr/http-message` and `psr/http-client`, and `psr/http-factory` for `THttpFactory`. A
  `TCancellationToken` cannot time out on 4.3: a timeout throws `TNotSupportedException`; cancel the token instead.
- A behavior or component whose `__dycall()` returns null for `dyPreRaiseEvent`, `dyPostRaiseEvent`,
  `dyEvaluateExpressionFilter`, `dyEvaluateStatementsFilter`, or `dyCreatedOnTemplate` keeps the value, through
  `TComponent::callBehaviorsFilter()`; the null replaced it.
- Error message files are ICU MessageFormat patterns, as in 4.4, formatted in the language of the file, so a
  message can use `plural`, `select`, and `number` arguments. ICU quotes literal text with apostrophes: an
  apostrophe beside a brace is doubled, so `''{0}''` renders the argument in single quotes, and an apostrophe
  elsewhere, as in "can't", is literal. The framework message files are converted and render as before. A
  pattern that quotes a placeholder in single apostrophes, `'{0}'`, has its placeholders replaced as before.
- `TSqlMapException::getErrorCode()` returns the message code; it returned the message text. The constructor
  takes an integer error code first, and a trailing `Throwable` is the previous exception, as in `TException`.
- The `id` of a hidden field registered with `TClientScriptManager::registerHiddenField()` is its name, as in
  4.4; before, a `:` in the name was `_` in the `id`. A script that finds such a field by the `_` form of its
  `id` uses the name.
- TDatePicker::InputMode is deprecated; use DateInputMode. Prado 4.4 removes InputMode.
- A PHP-configured TFeedService reads its feeds from a `feeds` key. Feeds beside the service `class` key still
  load; that form is deprecated.
- TPage no longer restores focus from the posted `PRADO_LASTFOCUS` field, which it wrote into page JavaScript
  without encoding. No client script has posted the field since 2006, and `TPage::setFocus()` is unchanged.
  `TPage::FIELD_LASTFOCUS` is deprecated.
- `TTextBoxMode::Datetime` is deprecated; HTML removed `type="datetime"`. Use `DatetimeLocal`.
- TWebColors is deprecated; use TWebColor. TDbCronModule logs a deprecation notice in Debug mode; use TDbCronManager.
- Prado\TEventParameter adds a second constructor $readOnly
- TReCaptcha and TReCaptchaValidator are deprecated. Google retired reCAPTCHA v1, so they
  cannot validate. Replace them with TReCaptcha2 and TReCaptcha2Validator, using reCAPTCHA v2 keys:
  `PublicKey` becomes `SiteKey` and `PrivateKey` becomes `SecretKey`.
- TReCaptcha2 verifies the response token with Google's siteverify, so validation needs the correct `SecretKey`
  and outbound HTTPS from the server to `www.google.com`, through cURL or `allow_url_fopen`. Before, any non-empty
  response passed. A token verifies once, so validate it in one request.
- TReCaptcha2::getResponse() and setResponse() are deprecated; use getCaptchaResponse() and setCaptchaResponse().
- The deprecated SQL Server classes in `Prado\Data\Common\Mssql` are removed. Code that names them uses the
  `Prado\Data\Common\SqlSrv` replacements: `TMssqlCommandBuilder` → `TSqlSrvCommandBuilder`, `TMssqlMetaData` →
  `TSqlSrvMetaData`, `TMssqlTableColumn` → `TSqlSrvTableColumn`, and `TMssqlTableInfo` → `TSqlSrvTableInfo`. The
  `mssql`, `sqlsrv`, and `dblib` drivers already use the replacements, so code that only connects needs no change.
- The ActiveRecord scaffold input class for SQL Server is renamed: `TMssqlScaffoldInput` → `TSqlSrvScaffoldInput`.
  `TScaffoldInputBase::createInputBuilder()` returns it for the `mssql`, `sqlsrv`, and `dblib` drivers; code that
  names or extends `TMssqlScaffoldInput` uses the new name.
- The RPC service and clients are removed from the framework; they are in the `pradosoft/prado-rpc` package,
  which supports 4.3.3 and 4.4. An application that uses RPC requires it: `composer require pradosoft/prado-rpc`.
  The XML-RPC client depended on the PECL `xmlrpc` extension, which PHP 8 does not ship; the package encodes
  XML-RPC in PHP.
  - The service classes keep their names and namespace: `TRpcService`, `TRpcServer`, `TRpcProtocol`,
    `TJsonRpcProtocol`, `TXmlRpcProtocol`, `TRpcApiProvider`, and `TRpcException` in `Prado\Web\Services`. A
    service configured as `class="TRpcService"` or `class="Prado\Web\Services\TRpcService"` is unchanged.
  - The clients move from `Prado\Util` to `Prado\IO\Rpc`: `TRpcClient`, `TJsonRpcClient`, `TXmlRpcClient`,
    `TRpcClientRequestException`, and `TRpcClientResponseException`. Short class names resolve as before; `use`
    statements and fully qualified names change.
  - `TRpcClientTypesEnumerable` is removed. `TRpcClient::create()` takes `'json'` or `'xml'`.

Upgrading from v4.2.2
---------------------
- Deprecated TTextBoxAutoCompleteType values have been removed since they are not supported anymore by no browser.
  The only permitted values are None, Enabled or Disabled.
- TDbLogRoute updates the table fields by adding the `prefix` field:  `ALTER TABLE pradolog ADD COLUMN prefix VARCHAR(128) AFTER category;`

Upgrading from v4.2.1
---------------------
- The Prado::getDefaultPermissions() function is now deprecated and has been replaced by Prado::getDefaultDirPermissions() and Prado::getDefaultFilePermissions(). If you have defined PRADO_CHMOD in your index.php file, please replace it with PRADO_DIR_CHMOD and PRADO_FILE_CHMOD.
- The way PRADO determines what service to instantiate when receiving a request has been changed. If you experience problems, the old behavior can be restored setting the "request" module to use the "ServiceOrder" ResolveMethod in application configuration.

Upgrading from v4.1.2
---------------------
- Application parameter "PluginContentId" is added for integrating PRADO Composer Extensions' pages into an application.  All PRADO Composer extensions use "PluginContentId" for their TContent ID to integrate into any particular application's layouts.
- Wsat has been moved into its own repo; if you use it, you may want to add to your composer.json: "pradosoft/prado-wsat": "*"
- the prado-cli command used to create a new project has been removed. Use "composer create-project pradosoft/prado-app <directory>" instead.
- TEACache has been removed. The eAccelerator project has been abandoned and doesn't work with PHP > 5.4.
- TXCache has been removed. The XCache project has been abandoned and doesn't work with PHP > 5.6.
- TFastSqlMapApplicationCache has been removed. It depended to an unavailable external DxUtil library.
- Previously the Prado class was an empty subclass of PradoBase, so that the Prado class could be overloaded.
  Since the introduction of namespaces this is not doable anymore, so the PradoBase class has been removed and all the methods have been moved to the Prado class.
- TUserManager::switchToGuest($user) has been removed. Instead, call $user->setIsGuest(true);
- TEnumerable::next() doesn't return an item anymore. You need to explicitly call TEnumerable::current() afterwards.
- TCache::offsetUnset() doesn't return a boolean result anymore.
- T(Active)HtmlArea4 has been replaced by T(Active)HtmlArea5, based on tinyMCE version 5. If you are using custom options/plugins, you may want to check if they need to be adapted for the new version.
- Prado doesn't bundle anymore a copy of the Bootstrap library; this forced every project to use the very same version of the library, but right now three incompatible version of the library exists (3, 4 and 5). If you were using Prado's provided version of the library, you may want to add to your project's composer.json a requirement for "bower-asset/bootstrap": "^3.3", and replace your <TStyleSheet PradoStyles="bootstrap"> tags with a direct inclusions of the library js and css files.

Upgrading from v4.1.1
---------------------
- The return value for getSelectedValue() method on list controls (eg. TDropDownList::getSelectedValue()) has changed. Previously, when no item was selected it would always return an empty string. Now it will return the PromptValue; note that PromptValue still defaults to an empty string.

Upgrading from v4.1.0
---------------------
- TMemCache has been updated to be compatible with memcached: https://www.php.net/manual/en/book.memcached.php:
  The per-server "Timeout" and "RetryInterval" properties have been removed, use the class property "Options" instead.
  The per-server "Persistent" property has been removed, use the class property "PersistentID" instead.
- The ImageAlign property of TImage and its subclasses is deprecated. Use the Style property to set the float and/or vertical-align CSS properties instead.
- THyperLink now has a new ImageStyle property that can be used to set the CSS style of the inner image (if any); the old ImageWidth, ImageHeight and ImageAlign properties are deprecated.

Upgrading from v4.0.2
---------------------
- Php 7.1 is now required.

Upgrading from v4.0.1
---------------------
- List controls (eg. TDropDownList) can now render empty an PromptValue. Previously, they would use PromptText in order to fill PromptValue when it was empty or not specified.
- A few internal classes from the Prado\I18N\core namespace have been removed: DateFormat, DateTimeFormatInfo, HTTPNegotiator, NumberFormat, NumberFormatInfo; The related components TDateFormat and TNumberFormat are still available, but they are based on php's intl extension.

Upgrading from v4.0.0
---------------------
- Prado 4.0.1 requires Php >= 5.4.0
- Removed deprecated TSqliteCache class; use TDbCache instead
- Removed deprecated iterator classes: TListIterator, TMapIterator, TStackIterator; use ArrayIterator instead
- Removed deprecated message source classes: MessageSource_MySQL and MessageSource_SQLite; use MessageSource_Database instead
- Removed deprecated STATE_OFF, STATE_DEBUG, STATE_NORMAL, STATE_PERFORMANCE constants from TApplication; use TApplicationMode constants instead
- Removed deprecated ST_AUTO, ST_START, ST_STEP, ST_FINISH and ST_COMPLETE constants from TWizard; use TWizardStepType constants instead
- Removed deprecated DataItem property from TDataListItem, TRepeaterItem and TDataGridItem classes; use Data instead
- Removed deprecated IT_HEADER, IT_FOOTER, IT_ITEM, IT_SEPARATOR, IT_ALTERNATINGITEM, IT_EDITITEM, IT_SELECTEDITEM, IT_PAGER constants from TRepeater and TDataGrid; use TListItemType constants instead.
- Removed deprecated CompressionOptions and EnableCompression properties from THtmlArea and THtmlArea4
- Removed deprecated quoteFunction() and isFunction() static methods from TJavaScript class; use quoteJsLiteral() and isJsLiteral() istead
- Removed deprecated HasPriority property from TCallbackClientSide; no replacement available, as it was effectless since 3.3.0
- Removed TDraggable, TDraggableConstraint, TDraggableGhostingOptions and TDraggableRevertOptions classes; use TJuiDraggable instead
- Removed TDropContainer and TDropContainerEventParameter classes; use TJuiDroppable instead
- Removed TAutoComplete, TAutoCompleteEventParameter and TAutoCompleteTemplate classes; use TJuiAutoComplete instead
- Removed autocomplete, dragdrop, dragdropextra, prototype and scriptaculous PradoScript (javascript) packages
- Removed deprecated TDateTimeStamp class; use php's getdate() or preferably the \DateTime class instead

Upgrading from v3.3.x
---------------------
- Removed RepackUTF7 property from TSafeHtml; it never became a standard.
- Removed LineNumberStyle property from TTextHighlighter; use the css class "hljs-line-numbers" instead.
- The THtmlArea's EnableCompression property is deprecated; enable gzip compression on the web server for better results.
- Removed mcrypt support in TSecurityManager; OpenSSL is now used instead. Since the old default encryption
  cipher rijndael-256 has no equivalent in OpenSSL, the new default cipher in OpenSSL is aes-256-cbc; be sure to
  migrate needed old encrypted data since it will become unencryptable afterwards.

Upgrading from v3.3.0
---------------------
- The long-time deprecated 'MySQL' translation source has been removed.
  The 'Database' source can be used instead, specifying a valid ConnectionID
  in the source parameter:
  <translation type="Database" source="db1" autosave="true" cache="false" />

Upgrading from v3.2.x
---------------------
- Since PRADO 3.3.0, jQuery is the javascript framework of choice. All the existing PRADO controls have
  already been ported, and prototype is still included to provide backward compatibility for custom controls.
  Anyway, updating custom controls is probably a good idea. Have a look at the "Upgrading from v3.2" page in
  the Quickstart tutorial for more informations.

Upgrading from v3.2.1
---------------------
- TEmailAddressValidator's CheckMXRecord property now defaults to false.

Upgrading from v3.2.0
---------------------
- The TSecurityManagerValidationMode class and TSecurityManager's Validation property have been deprecated.
  Instead, use the new TSecurityManager's HashAlgorithm property that permits the use of any hashing
  algorithm supported by the local php installation.
- TSecurityManager's Encryption property has been deprecated (it was unusable). Instead, use the new
  CryptAlgorithm property that permites the use of any algorithm supported by the local php installation.
- TDateTimeStamp has been deprecated in favour of php's native DateTime classes. TDateTimeStamp has been
  rewritten as a wrapper to DateTime, so porting and testing old code should be as easy as just looking at
  the new implementation.

Upgrading from v3.1.10
---------------------
- Prado 3.2 requires PHP >= 5.3.3
- Prado 3.2 doesn't use anymore a separate clientscripts.php script to publish minified javascript files.
  If you were relying (linking directly) to that script to get some js file, you'll need to re-adapt your
  scripts. Remember, linking directly a file in the assets/ directory is always a bad idea, let Prado do
  it for you using publishAssets().
- The removal of clientscripts.php lead to the removal of TClientScriptManager::registerJavascriptPackages()
  and the entire TClientScriptLoader class. These two were used to publish multiple javascript files at once
  and to compress/minify them. While the compression is something that is probably better done at the
  webserver/processor level, you can still get your scripts minified using TJavaScript::JSMin();
- Ticket #325 enabled progressive rendering inside Prado. Previously, all the output of Prado was
  buffered and sent to the client all at once. Now, you can decide to render smaller parts of the page
  and send them to client right after completed, one after the other (see TFlushOutput documentation).
  To ensure proper working of components requiring "head" resources (like external javascript files),
  all the resource publishing needs to be made before the actual rendering occurs. Tipically the best
  idea is to do it inside the onPreRender event. All the Prado components have been (obviously) updated
  to support this change, but any custom component made by yourself could need some update efforts.
  The easiest way to understand if a component is broken because of this change is to check if you get a
  'Operation invalid when page is already rendering' exception.
- A new "TReCaptcha" control has been added to overcome the limited security offered by TCaptcha. If you
  are currently using TCaptcha, an update to the new control is really adviced.
- Since php 5.2 the "sqlite" extension is not built by default. As a consequence, we deprecated (but kept
  to mantain backwards compatibility) everything based on that extension.
  TSqliteCache should be abandoned in favour of TDbCache.
  The "sqlite" backend for message translation has been deprecated, use "Database" instead.
- TPageService's default pages path has changed from "Application.pages" to "Application.Pages" (note the
  uppercase P). Using capital letters for the initial letter of the directories name is a long-time
  convention in prado, and this has been changed to reflect it. TPageService has been patched anyway to
  support even the old "Application.pages" to avoid breaking existing code.
- All the THttpRequest's methods used to gather server informations have been paired to return null if no
  information is available. Previously some of them returned an empty string (getQueryString and
  getHttpProtocolVersion), some other returned null, others caused a php NOTICE.
- Some TJavaScript methods have been modified to clear their use and provide better xss protection:
  1. the undocumented quoteUTF8() was removed, since it didn't provide any real protection;
  2. quoteString() now safely adds quotes around a string: previously it only added escape characters;
  3. the json* family of methods actually checks for errors and generate exceptions on fail;
  4. strings beginning with "javascript:", enclosed in {..} or [..] were previously meant to bypass any
  encoding in TJavascript::encode(): this could introduce xss vulnerabilities. Now everything always gets
  encoded, if you need a string to bypass encoding, prepare it with TJavaScript::quoteJsLiteral(). To
  achieve the same result on control properties defined in a template, prefix the property name with
  "js" and prado will figure it out automatically.
  to explicitly use TJavascript::quoteFunction() to ensure raw javascript will be published.
- The php JSON extension is required; it ships by default with php 5.3 and is a lot faster that the old
  TJSON-based implementation. TJSON has been removed, if you were calling it directly to encode/decode
  you can switch to TJavaScript::jsonEncode(), TJavaScript::jsonDecode().
- TActiveCustomValidator behaviour changed. Previously it was using a separate callback to perform
  validation on its own, while now it performs validation inside the main callback of the control that
  triggered the validation.

Upgrading from v3.1.9
---------------------

Upgrading from v3.1.8
---------------------
- An new "TranslateDefaultCulture" option has been added to TGlobalization that lets you choose if Prado
  have to translate the default culture (default up to 3.1.7) or not (changed in 3.1.8). This option is
  enabled by default, in fact restoring the pre-3.1.8 behaviour of translating also the default culture.
  You want this option to be enabled if:
  - you write pseudo translation tags in your code like <%[page_title_welcome]%> and need Prado to insert
    the proper translation for every language (i.e. the base text is not written in a real language);
  - your default culture is different from the culture used in your project (eg. your DefaultCulture is
    "fr", but text in your pages is written in english to ensure other team members will understand it);
  You want this option to be disabled if:
  - you write code in your DefaultCulture language like <%[Welcome to my website]%>. For users viewing
    your pages in that same Culture, Prado won't even try to translate these strings. Translation will
    occur normally for every other culture.

Upgrading from v3.1.7
---------------------
- behavior of THttpRequest::getBaseUrl() and THttpRequest::getAbsoluteApplicationUrl() changed:
	null - keep current schema
	true - force https
	false - force http
  relevance, only if invoking methods with explicit "false"


Upgrading from v3.1.6
---------------------
- The different SQLMap cache engines (TSQLMapFifoCache, TSQLMapLRUCache, TSQLMapApplicationCache) doesn't
take anymore the cache size in their constructor. Instead, they take the cachemodel object who instanciated them.
It shouldn't affect existing code, except if you instanciate one of this cache directly (i.e, without a <cachemodel>
directive in your SQLMap configuration)

Upgrading from v3.1.5
---------------------

Upgrading from v3.1.4
---------------------
- The structure of indices used by TDbCache has been changed by replacing
  PRIMARY KEY on 'itemkey' with non-unique index and adding an additional index on column 'expire'.
  Existing tables should be amended or deleted and recreated as follows:
  CREATE TABLE pradocache (itemkey CHAR(128), value BLOB, expire INT)
  CREATE INDEX IX_itemkey ON pradocache (itemkey)
  CREATE INDEX IX_expire ON pradocache (expire)

Upgrading from v3.1.3
---------------------
- The prado-cli and prado-cli.bat scripts have been moved into
  the framework folder of the distribution.


Upgrading from v3.1.2
---------------------
- The Translation configuration now also accepts type 'Database' to
  ease the setup of DB base translation. A valid ConnectionID has to
  be supplied in the source parameter:
  <translation type="Database" source="db1" autosave="true" cache="false" />
  Type 'MySQL' can still be used but is deprecated and might be removed
  in a later release.
- TinyMCE (used by THtmlArea component) has been upgraded to version 3.1.0.1.
  Since the 3.X branch of TinyMCE has a different API than 2.X, you should
  upgrade your Customs Plugins if you use any.
  See http://wiki.moxiecode.com/index.php/TinyMCE:Migration_guide for more information.
- If you use EnableStateEncryption, the PageState of your current user sessions
  will no longer be valid, since we optimized the encryption/compression logic.
- You can now use # and $ characters in your SQL statements with SQLMap by
  escaping them as ## and $$. That induces that you can't have consecutive
  parameters like #param1##param2# or $param1$$param2$ in your statements anymore.


Upgrading from v3.1.1
---------------------
- The RELATIONS type declaration in Active Record classes for Many-to-Many using
  an association table was change from "self::HAS_MANY" to "self::MANY_TO_MANY".
  E.g. change
     'albums' => array(self::HAS_MANY, 'Artist', 'album_artists')
  to
     'albums' => array(self::MANY_TO_MANY, 'Artist', 'album_artists')
- Active Record no longer automatically adds/removes/updates related objects.
- 'Raw' mode for TCheckboxList and TRadioButtonList (and their active counter parts) now render
  a surrounding <span> tag to allow client scripts to identify them with the ClientId. You may
  have to check your CSS.


Upgrading from v3.1.0
---------------------
- The RELATIONS declaration in Acive Record classes is changed from
  "protected static $RELATIONS" to "public static $RELATIONS".
- IFeedContentProvider adds a new method: getContentType(). This affects any
  class implementing this interface.
- TUrlMapping now only uses the PATH_INFO part of URL for matching, and the matching
  is for the whole PATH_INFO.
- IUserManager adds two new methods: getUserFromCookie() and saveUserToCookie().
  This affects classes that implements this interface and does not extend from
  TUserManager.
- The order of application lifecycles is changed. The loadState and loadStateComplete
  are moved to right after onBeginRequest.
- TDropDownList will be in an unselected state if no initial selection is specified.
  That is, its SelectedIndex will be -1. Previously, the first item will be considered as selected.

Upgrading from v3.1b
--------------------
- Comment tag <!-- ... ---> (introduced in v3.1a) is changed to <!--- ... --->
- When TDataList.RepeatLayout is Raw, the items will render <div> instead of <span>
- TActiveRecord finder methods will always return a new object instance (identity mapping was removed).
- TActiveRecord::findBySql() will return an object rather than an array
- TActiveRecord::findAllBySql() will return an array of objects.

Upgrading from v3.1a
---------------------
- The signature of TActiveRecord::finder() is changed. This affects
  all TActiveRecord-descendant classes that override this method.
  Please use the following code to override the method:
	public static function finder($className=__CLASS__)
	{
		return parent::finder($className);
	}

- The way to specify the table name for an active record class is changed.
  Previously, it used the static class member '_tablename'.
  Now it uses class constant as follows:
    class UserRecord extends TActiveRecord
    {
        const TABLE='users_table';
    }

- Changed TActiveRatingList's javascript control class
  name from "Prado.WebUI.TRatingList" to "Prado.WebUI.TActiveRatingList".

- PRADO's javascript library locations moved from Web/Javascripts/xxx to Web/Javascripts/source/xxx

- IPostBackDataHandler added a new method getDataChanged(). Any control
  implementing this interface will be required to implement this new method.

Upgrading from v3.0.x
---------------------
- Validators ClientSide.OnSuccess becomes ClientSide.OnValidationSuccess,
- Validators ClientSide.OnError becomes ClientSide.OnValidationError,
- Validator OnSuccess event becomes OnValidationSuccess.
- Validator OnError event becomes OnValidationError.
- Content enclosed in <!-- --> is now parsed as normal template content.
  Previously, it was not parsed and was rendered as is.

Upgrading from v3.0.7
---------------------

Upgrading from v3.0.6
---------------------

Upgrading from v3.0.5
---------------------
- TRepeater does not render <span> anymore for empty item template.
- constructUrl() now encodes ampersand by default. This should have minimal
  impact on any existing PRADO applications, though.
- TDataGrid does not generate default table styles. This may affect
  the appearance of existing PRADO applications that use TDataGrid.
- If TUrlMapping is used, you need to set the UrlManager property of
  THttpRequest to the module ID of TUrlMapping.
- TJavascriptLogger toggle key is changed from ALT-D to ALT-J.
   Use the ToggleKey property chanage to a different key.
- Javascript Library rico was REMOVED.

Upgrading from v3.0.4
---------------------
- TFileUpload::saveAs() will return false instead of raising an exception
  if it encounters any error.
- TDropDownListColumn.DataField is renamed to DataTextField and
  DataFormatString is renamed to DataTextFormatString.
  A new property named DataValueField is added.

Upgrading from v3.0.3
---------------------
- The 'Static' value is changed to 'Fixed' for the Display property of
  all validators as well as TValidationSummary, due to conflict with PHP keywords.
- The 'List' value is changed to 'SimpleList' for TValidationSummary.DisplayMode.
- The 'List' value is changed to 'DropDownList' for TPager.Mode
- This change affects existing client-side javascript handlers such as
  <com:TRequiredFieldValidator ClientSide.OnSuccess="xxx" />
  All ClientSide javascript event handlers (such as ClientSide.OnSuccess)
  are by default wrapped within the function block.
       function(sender, parameter){ // handler code }
  You may override this behaviour by providing your own javascript statement block
  as "javascript:MyHandlerFunction", e.g. ClientSide.OnSuccess="javascript:MyHandlerFunction"
  or ClientSide.OnSuccess="javascript:function(validator,sender){ ... }"


Upgrading from v3.0.2
---------------------
- The minimum PHP version required is raised to 5.1.0 and above.
  If your server is installed with a lower version of PHP, you will
  have to upgrade it in order to run PRADO applications.
- The signature of TControl::broadcastEvent() is changed from
  broadcastEvent($sender,TBroadCastEventParameter $param) to
  broadcastEvent($name,$sender,$param).
  This makes the call to broadcastEvent() to be consistent with raiseEvent().

Upgrading from v3.0.1
---------------------
- Postback enabled control will always disable default client-side browser action.
  This is due to google toolbar's interference of event stopping scheme.
  This modification should only affect user-derived postback javascripts.

Upgrading from v3.0.0
---------------------
- URL format is modified when THttpRequest.UrlFormat=='Path'.
  This modification affects both the URLs generated by calling constructUrl()
  and the URLs understood by PRADO. In particular, PRADO now understands
  the following URL format:
  /index.php/ServiceID,ServiceParam/Name1,Value1/Name2,Value2/...
  In v3.0.0, the above URL is written as:
  /index.php/ServiceID/ServiceParam/Name1/Value1/Name2/Value2/...
- TControl::onBubbleEvent() has been changed to TControl::bubbleEvent().
  This change only affects user controls that override this method.

Upgrading from v2.x and v1.x
----------------------------
PRADO v3.x is not backward compatible with v2.x and v1.x.
