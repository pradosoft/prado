# Upgrading Instructions for PRADO Framework v4.4.0

### !!!IMPORTANT!!!

The following upgrading instructions are cumulative. That is,
if you want to upgrade from version A to version C and there is
version B between A and C, you need to following the instructions
for both A and B.

Upgrading from v4.3.3
---------------------
- PHP 8.2 is now required. Applications running PHP 8.1 stay on Prado 4.3.
- Issue #1797 - Each script and style package is an asset bundle, and `registerPradoScript()` and `registerPradoStyle()`
  register the bundle. Every framework package has the URLs it had, in the same order, with three changes:
  - A package loads the dependencies of its dependencies, and its own files after its dependencies wherever its list
    names it. `htmlarea5` loads `tinymce.js` before `htmlarea5.js`. A plugin package that its own dependency list
    omits now loads its files; in 4.3 they never loaded.
  - `TAssetManager.AssetMap` and `AppendTimestamp` apply to package files. A mapped file uses the mapped URL as given,
    without a minified copy.
  - A plugin package is rejected when it is registered if a file path has a `..` segment, a backslash, an empty
    segment after the folder key (`fx//a.js`), or a colon before its query (`fx/v1:a.js`), and a script package
    cannot have a name that starts with `style:`. A dependency on an unknown package throws `TConfigurationException`;
    in 4.3 it was `TPhpErrorException`.
- Issue #1797 - A callback response lists a script or stylesheet that has attributes as an object with its `url`; a file
  without attributes stays a URL string. Code that reads `X-PRADO-SCRIPTLIST` or `X-PRADO-STYLESHEETLIST` itself accepts
  both. `Prado.ScriptManager` and `Prado.StyleSheetManager` in `ajax3.js` changed with it:
  - A stylesheet a callback adds applies to all media unless it was registered with a media; in 4.3 it was `screen`.
  - A script or stylesheet that fails to load no longer stops the files after it and the actions of the callback.
  - A callback does not wait for a script registered with `registerHeadScriptFile($key, $url, true)`: an `async` script
    does not hold back the scripts after it or the actions of the callback. Register it without `async` when the
    actions of a callback use it.
  - A stylesheet URL registered under several keys with different media loads for all of them in a callback.
  - With `TIntegrityManager.RequireIntegrity` or `RequireStyleIntegrity` on, a callback that registers a remote file
    without an integrity throws `TConfigurationException`, as a page render does; in 4.3 the file loaded.
- Issue #1612 - The separator between the IDs of a control `UniqueID` is `:`; in 4.3 it was `$`. A posted field is
  named `ctl0:Main:Note`, and `PRADO_POSTBACK_TARGET` and `PRADO_CALLBACK_TARGET` carry the same form. The OWASP Core
  Rule Set rule 942290 rejects `$` before an ID such as `Note`, `Order` or `TextBox1`, so a ModSecurity host refused
  such forms. Application JavaScript, tests, and `findControl()` paths that write a name with `$` change to `:`;
  `findControl('Main.Note')` is unchanged, and client IDs keep `_`. Code that builds or parses a name reads
  `TControl::getIdSeparator()`; `TControl::ID_SEPARATOR` stays `$` and is deprecated. To keep `$`, set
  `<service id="page" class="TPageService" IdSeparator="$">`. The `id` of a hidden field registered with
  `TClientScriptManager::registerHiddenField()` is its name; in 4.3 a `:` in the name was `_` in the `id`.
- Issue #1497 - A page path an `onAdditionalPagePaths` handler offers must lie inside the `Application` path after its
  `..` segments are resolved; others throw `THttpException` 403. In 4.3 any path beginning with the application path
  was taken, including `protected/../other` and a sibling `protected2`. Return pages from inside the application.
- Issue #1497 - `TMemCache` reads every expiration time as a number of seconds, as `ICache` defines it. In 4.3 a
  time over 30 days was passed to Memcached as a Unix timestamp, so `set($id, $value, time() + 3600)` expired at that
  moment, and 31 days in seconds expired at once. Pass the seconds until the value expires.
- Issue #1641 - `TDbCache` creates `expire` as `BIGINT`, so an item can expire after 2038-01-19. A table created by 4.3
  or earlier has a 32-bit `INTEGER` `expire` on MySQL, PostgreSQL, SQL Server, IBM DB2, and Firebird, where a write
  expiring after that date fails. The first expired-item cleanup, or the `dbcacheflushexpired` cron task, logs a
  warning for such a table. Set `AutoUpgradeCacheTable="true"` and the cleanup changes the column; the database user
  needs `ALTER` rights, and on DB2 `REORG`. Otherwise change the column, or drop the table and let
  `AutoCreateCacheTable` create it again:
  - MySQL: `ALTER TABLE pradocache MODIFY expire BIGINT`
  - PostgreSQL, Firebird: `ALTER TABLE pradocache ALTER COLUMN expire TYPE BIGINT`
  - SQL Server: `DROP INDEX IX_pradocache_expire ON pradocache`, `ALTER TABLE pradocache ALTER COLUMN expire BIGINT`,
    then `CREATE INDEX IX_pradocache_expire ON pradocache (expire)`
  - IBM DB2: `ALTER TABLE pradocache ALTER COLUMN expire SET DATA TYPE BIGINT`, then
    `CALL SYSPROC.ADMIN_CMD('REORG TABLE pradocache')`
- The SQLite database a DB module creates in the runtime directory when it has no `ConnectionID` (`TDbCronManager`,
  `TDbCache`, `TDbLogRoute`, `TDbParameterModule`, `TDbMutex`, and `TDbTableMutex`) switches to WAL when it opens. In
  4.3 it used the rollback journal. The database file stores WAL, and SQLite keeps `-wal` and `-shm` files beside it
  while a connection is open; copy all three, or close the connections, to back it up. WAL needs a runtime directory
  on a local filesystem, and a writable directory to open a WAL database that has no `-wal` and `-shm` files. To keep
  the rollback journal, set `SqliteJournalMode="Delete"` on the module; a WAL database changes back when it opens with
  no other connection to it. A connection configured with `ConnectionID` or `ConnectionString` keeps its journal mode
  unless its `TDbConnection` sets `SqliteJournalMode`.
- Issue #1497 - A `TTableGateway` dynamic finder (`findBy...`, `findAllBy...`, `deleteBy...`, `deleteAllBy...`) throws
  `dbtablegateway_mismatch_column_name` unless its whole condition is column names joined by `And` or `Or`. In 4.3 the
  text that matched no column was ignored, so `findByFooAndName($a, $b)` searched by `Name` alone, and `deleteBy...`
  deleted by the columns it found. Rename such a call to the columns it means.
- Issue #1497 - A JuiControl callback raises only an event its control lists in `getValidEvents()`. In 4.3 the
  callback raised the `On` event of any name the client sent, so `Prado.JuiCallback(id, 'callback', ...)` reached
  `TJuiDroppable.OnCallback`, which is not a droppable event. Handle a jQuery UI droppable event such as `OnDrop`
  instead, or raise a `TCallback` for a custom callback.
- Issue #1497 - The default item of `TJuiSortable` and `TJuiSelectable` renders as `<li id="WidgetID_N" data-index="N">`;
  in 4.3 it was `<li id="N">`. The `ui.index` of their callbacks still holds the indexes N. Style sheets and scripts
  that select the items by `#N` select them by `[data-index="N"]` or by the new ID.
- Issue #1497 - `TJuiAutoComplete.MinChars` defaults to 1, so the client asks for suggestions once one character is
  typed. In 4.3 the default sent `minLength: ""`, and the client asked for suggestions for empty text. Set
  `MinChars="0"` for the 4.3 behavior.
- Issue #833 - The bare `prado-cli cron` shell action lists the cron tasks; in 4.3 it ran the pending tasks. Change the
  system crontab entry to `prado-cli <appdir> cron/run`. The `TDbCronManager` table gains the `nextexectime`,
  `lastresult`, `lastduration`, `paused`, `okcount`, `failcount`, `totalduration`, and `maxduration` columns, added (and `nextexectime` filled) on the first use of an existing
  table, or by `prado-cli <appdir> cron/migrate` at deployment.
- Issue #833 - A cron task no longer runs twice at once: a run holds the task's run lock, and a trigger that comes while
  the previous run still holds it is skipped. In 4.3 a long task could start again in an overlapping `cron/run`. Set
  `Overlap="Allow"` on a task for the 4.3 behavior.
- The default application mode is `Normal`; in 4.3 it was `Debug`. An application that does not set `Mode` gets the
  Normal behavior: the error page shows no exception details to visitors, client scripts are served minified,
  `Prado::debug()` is dropped and `Prado::trace()` logs at `INFO`, `TMemoryCache` keys are hashed, serialized closures
  are encrypted, an Auto `THttpHeadersManager.ReportOnly` sends an enforcing CSP, an Auto `TDot`/`TSvg` publish style
  publishes, and `prado-cli http` needs the `Prado:PhpWebServer` parameter. A development application sets
  `<application Mode="Debug">` or calls `$app->setMode('Debug')`; the `pradosoft/prado-app` starter already does.
- Only Performance mode keeps class fx-event lists in `runtime/fxevent.cache`; Normal mode computes them per process.
  The file is refreshed when Composer installs, updates, or removes a package. A Performance-mode deployment that
  changes an application class's `fx` handlers runs `prado-cli cache/flush-all`, which now deletes the file.
- Framework exception messages are English (#1292). `messages-<lang>.txt` in `framework/Exceptions/messages/` now holds
  only the `THttpException` messages the visitor sees; every other exception is English unless a registered message
  file defines the key. Developers who want translated exception pages and logs add the language pack:
  `composer require pradosoft/prado-dev-errormessages`. Message files registered with `TException::addMessageFile()`,
  the `errormessages` configuration, or an extension's `extra.prado.error-messages` now override the framework text.
  `messages.txt` holds exactly the keys the framework throws; an application that throws one of the removed keys
  defines it in its own message file.
- Error message file entries are ICU MessageFormat patterns, formatted with `MessageFormatter` in the file's language.
  ICU quotes literal text with apostrophes, so an apostrophe before or after a brace is doubled: an application or
  extension message file that writes `'{0}'` renders the literal `{0}` and changes it to `''{0}''`. A literal brace is
  written `'{'`. An apostrophe elsewhere, as in "can't", is unchanged. An exception message that no file defines keeps
  plain `{0}` substitution.
- In Normal and Performance mode the error page shows the message of an `IUserException` (`THttpException`,
  `TUserException`, or an application exception implementing it) and the sentence "An internal server error occurred."
  for every other exception, which is logged; in 4.3 it showed every exception's message. An application that relied on
  the 500 page to show a message to the visitor throws a `TUserException`. With a globalization module configured for
  translation, the error page looks the error code up in the `prado` catalogue first. `TApplication::startService()`
  throws `TConfigurationException` for an invalid or disabled service and a 404 `THttpException` for an unknown one.
  A `TSoapServer` fault follows the same rule for an exception its provider throws; a provider that faults with a
  message for the client throws a `SoapFault` or a `TUserException`.
- SqlMap (`Prado\Data\SqlMap`) is no longer part of the framework; it is the `pradosoft/prado-sqlmap` package (#1168).
  An application that does not use SqlMap needs no change. An application using `TSqlMapConfig`, `TSqlMapGateway`, or
  `TSqlMapManager` adds the package: `composer require pradosoft/prado-sqlmap`. Namespaces, class names, short names
  in configuration (`class="TSqlMapConfig"`), `TSqlMapConfig` properties, the XML mapping formats, the `TSqlMapGateway`
  API, and the `sqlmap_*` error codes are unchanged; Prado registers the package's class map and error messages from
  its Composer `extra.prado` section. After installing the package, compare `TSqlMapException::getErrorCode()` with
  the message code rather than the message text. The package's migration guide lists every behavior difference:
  https://github.com/pradosoft/prado-sqlmap/blob/master/docs/migration.md
- Active Record (`Prado\Data\ActiveRecord`) is no longer part of the framework; it is the `pradosoft/prado-activerecord`
  package (#1168). An application that does not use Active Record needs no change. An application using
  `TActiveRecordConfig`, `TActiveRecord`, the Scaffold controls, or `prado-cli activerecord` adds the package:
  `composer require pradosoft/prado-activerecord`. Namespaces, class names, short names in configuration and templates
  (`class="TActiveRecordConfig"`, `<com:TScaffoldListView>`), `TActiveRecordConfig` properties, record classes and
  their `$RELATIONS`, the Scaffold controls, the `prado-cli activerecord generate` and `generate-all` commands, and the
  `ar_*` error codes are unchanged; Prado registers the package's class map and error messages from its Composer
  `extra.prado` section. The package's `TActiveRecordConfig` registers `TActiveRecordAction` with the shell
  application itself, so `TShellApplication::hasActiveRecordConfig()` is deprecated and `installShellActions()` no
  longer calls it. `TTemplateControl::tryToUpdateView()` and `tryToUpdateAR()` bind through the record's `getViewData()`
  and `setViewData()` (the new `IViewDataModel` contract) instead of reading `TActiveRecord` constants; a record binds
  as before, and an `IDataRenderer` control such as a `TDropDownList` named after a column now binds as well. The
  package's migration guide lists every behavior difference:
  https://github.com/pradosoft/prado-activerecord/blob/main/docs/migration.md
- The deprecated SQL Server classes in `Prado\Data\Common\Mssql` are removed. Code that names them uses the
  `Prado\Data\Common\SqlSrv` replacements: `TMssqlCommandBuilder` → `TSqlSrvCommandBuilder`, `TMssqlMetaData` →
  `TSqlSrvMetaData`, `TMssqlTableColumn` → `TSqlSrvTableColumn`, and `TMssqlTableInfo` → `TSqlSrvTableInfo`. The
  `mssql`, `sqlsrv`, and `dblib` drivers already use the replacements, so code that only connects needs no change.
- `TSecurityManager::UseEncryptionHmac` defaults to `true`; it was `false`. With it `true`, `decrypt()` returns `false`
  for input without a valid HMAC, so data encrypted under the 4.3 default no longer decrypts; `decrypt()` accepted it
  unauthenticated, which let altered or stripped ciphertext decrypt. An application keeping data it encrypted with
  4.3, or sharing encrypted data with Prado versions before 4.3.3, sets `UseEncryptionHmac="false"`; it can re-encrypt
  the data and turn the property on later, since `decrypt()` honors a valid HMAC with either setting.
- `TSecurityManager::encrypt()` writes the `EncryptionVersion="2"` format: a version byte, an HMAC, the IV, and raw
  ciphertext, with the cipher key and the HMAC key derived by HKDF. The 4.3 format passed OpenSSL a hexadecimal digest,
  so an `aes-256-cbc` key held 128 bits; the derived key holds the full 256. `decrypt()` reads both formats, so data
  encrypted before the upgrade still decrypts, subject to `UseEncryptionHmac` and `EncryptionKeyAlgorithm` above. Prado
  4.3 cannot read the new format: set `EncryptionVersion="1"` while 4.3 nodes share encrypted data with 4.4 nodes. Code
  that parses `encrypt()` output reads the new layout.
- `TSecurityManager` generates 64 hexadecimal character keys, which hold 256 bits. A key a 4.3 application generated
  stays in its global state with 128 bits. To replace it, set `ValidationKey` and `EncryptionKey` to 64 random
  hexadecimal characters each, such as the output of `bin2hex(random_bytes(32))`; signed and encrypted data from the
  old keys is then rejected. A short or guessable configured key limits the derived keys to its own strength.
- `TSecurityManager::HashAlgorithm` accepts the HMAC algorithms with a digest of 256 bits or more; `md5`, `sha1`,
  `sha224` and `ripemd160` throw `TInvalidDataValueException`. `CryptAlgorithm` accepts the OpenSSL ciphers with a 16
  byte IV and a key of 16 bytes or more; `*-ecb`, `des-*`, `bf-*`, `rc4`, and the AEAD modes `*-gcm`, `*-ccm` and
  `*-ocb`, which `encrypt()` never produced output for, throw. `supportedHashAlgorithms()` and
  `supportedCipherAlgorithms()` return the accepted lists. An application keeping data under an excluded algorithm
  overrides the matching method in a `TSecurityManager` subclass. `EncryptionKeyAlgorithm` is unchanged.
- `TDbParameterModule` binds `AutoLoadValue` and `AutoLoadValueFalse` as parameters. A value quoted as an SQL literal,
  such as `'yes'`, is bound without its quotes; an SQL expression is no longer evaluated. `TableName`, `KeyField`,
  `ValueField`, and `AutoLoadField` must be SQL identifiers.
- A page with `EnableStateValidation="false"` restores its state without objects; an object in the state becomes
  `__PHP_Incomplete_Class`. Such a page enables validation (the default) or uses a server-side persister such as
  `TSessionPageStatePersister`. igbinary serializes only validated state.
- Issue #1497 - A page state larger than `TPage::MaxStateSize`, 4 MiB by default, measured after decompression, is
  rejected as corrupted (HTTP 400). The posted state is decompressed before its HMAC is checked, so in 4.3 a small
  posted state could expand until the request ran out of memory. A page with a larger state sets `MaxStateSize`
  in the page directive or the `<pages>` configuration; 0 is no limit.
- `TAuthManager::getUserKey()`, the session variable and auto-login cookie name, is an HMAC keyed by the
  security manager's `ValidationKey`; it was a SHA-1 of the application ID. Users are signed out once after the
  upgrade, and existing auto-login cookies are ignored. Keep `ValidationKey` stable across servers and deployments.
- `THttpCookie::HttpOnly` defaults to `true`; it was `false`. JavaScript reading a cookie set by the server needs
  `setHttpOnly(false)` on that cookie. The `THttpSession` cookie is HttpOnly unless `Cookie.HttpOnly="false"` and
  php.ini's `session.cookie_httponly` is off.
- A postback or callback must carry the CSRF token the page renders in its `PRADO_CSRF_TOKEN` hidden field, or in
  the `X-Prado-Csrf-Token` header, or it is refused with HTTP 400. A postback through the query string is refused.
  Prado forms and callbacks send the token on their own. A form or script outside Prado that posts to a page adds
  the token from `THttpRequest::getCsrfToken()`, or the page sets `EnableCsrfValidation="false"`, also available on
  `<pages>` for every page. The secret lives in the `PRADO_CSRF` cookie, signed with `CookieValidationKey`; set
  `THttpRequest.EnableCsrfCookie="false"` to keep it in the session instead. A form left open until the browser
  restarts, or until the session ends with session storage, is refused on submit.
- Cookies are signed with `TSecurityManager::CookieValidationKey`, which derives from `ValidationKey` unless set. Cookies
  signed by `EnableCookieValidation` before the upgrade are dropped once. The `TAuthManager` auto-login cookie is always
  signed and HttpOnly; an `IUserManager` reading it receives the unsigned value as before.
- `TSecurityManager::EncryptionKeyAlgorithm` defaults to `sha256`; it was `md5`. Data encrypted under the old
  default, such as auto-login cookies and encrypted page state, no longer decrypts. Set
  `EncryptionKeyAlgorithm="md5"` on the security manager module to keep reading it.
- A PHP-configured `TFeedService` lists its feeds under a `feeds` key. Feeds beside the service `class` key still load when their class implements `IFeedContentProvider`; that form is deprecated.
- `Prado::exceptionHandler()` and `Prado::fatalError()` return `never`. A subclass overriding either must declare `never`.
- The RPC service and clients (`TRpcService`, `TRpcServer`, `TRpcProtocol`, `TJsonRpcProtocol`, `TXmlRpcProtocol`,
  `TRpcApiProvider`, `TRpcException`, `TRpcClient`, `TJsonRpcClient`, `TXmlRpcClient`, `TRpcClientResponseException`
  and `TRpcClientTypesEnumerable`) moved to the `pradosoft/prado-rpc` package. Require it and update the `class=`
  attributes of the service and any client code to the package's namespace.
- TWebControl::TabIndex defaults to `null` (not rendered) instead of `0`, and `0` and `-1` now render as
  `tabindex="0"` / `tabindex="-1"`. Code that set `TabIndex="0"` to suppress the attribute should set it to `null`
  or an empty string; TCheckBox and TRadioButton follow the same rule.
- TAuthManager raises `OnAuthenticate` with the parameter passed to `onAuthenticate()` (the application's
  `onAuthentication` parameter, `null` by default) instead of the TApplication. A handler that read the application
  from the event parameter should use `$sender->getApplication()`.
- Issue #1728 - The log routes write the later lines of a multi-line message indented by four spaces, and its other
  control characters, such as ESC, as `\xNN`. A parser that reads a message's lines sets
  `EscapeControlCharacters="false"` on its route; one that splits entries on a leading timestamp is unaffected.
- THtmlWriter no longer treats the legacy `basefont`, `bgsound`, `frame` and `isindex` elements as void elements;
  `renderEndTag()` now writes a closing tag for them.
- TUserManager::PasswordMode defaults to `SHA1` instead of `MD5`. A user file or configuration holding MD5 hashes
  must set `PasswordMode="MD5"`.
- Caching: `ICacheDependency::getHasChanged()` declares `: bool`, `ICache` and `TCache` declare the abstract static
  `getIsAvailable(): bool`, and the pre-existing methods of TDirectoryCacheDependency (`__construct`, `getDirectory`,
  `getRecursiveCheck`, `getRecursiveLevel`, `validateFile`, `validateDirectory`, `generateTimestamps`),
  TChainedCacheDependency (`getDependencies`) and TGlobalStateCacheDependency (`__construct`, `getStateName`) are
  typed. A cache module or dependency subclass must add the matching types and implement `getIsAvailable()`.
- Prado suggests `psy/psysh` instead of requiring it. An application that uses `prado-cli shell` adds
  `composer require psy/psysh`.
- `prado-cli` writes `TShellWriter::writeError()` blocks to standard error; in 4.3 they went to standard output. A
  script that read errors from standard output reads standard error, or a `TShellApplication` subclass returns null
  from `createStdErrStream()`. `TShellWriter` shows color on any terminal whose `TERM` is not `dumb`, follows
  `NO_COLOR`, `FORCE_COLOR`, and `CLICOLOR_FORCE`, and `COLUMNS` and `LINES` take precedence over `stty` and `tput`.
- TShellApplication keeps its writer and option fields private; a subclass reads them through `getWriter()`,
  `getOptions()`, `getOptionAliases()` and `getOptionsData()`. TExitException keeps its exit code private; use
  `getExitCode()`/`setExitCode()`.
- TErrorHandler::hideSecurityRelated() is an instance method instead of static, and takes the exception as its
  second argument. A subclass calling or overriding it statically must be updated.
- Prado::using() returns the resolved class name (`?string`) instead of `void`; an override declared `: void` must
  change its return type. Prado::usingClass() resolves a class name without including a directory namespace.
- THttpResponse::appendHeader() declares `: void` and takes a third `int $response_code = 0` argument; an override
  must match the new signature.
- TXmlElement adds return types to `getElementByTagName()` (`?TXmlElement`), `getElementsByTagName()` (`TList`),
  `toString()` (`string`) and `__clone()` (`void`), and its constructor and `setTagName()` reject a `null` or empty
  tag name. TXmlElement::getNodeType() returns `XML_ELEMENT_NODE`.
- TTemplate strips only `<!--- ... --->` template comments; the 3.x `<!-- ... --!>` form is no longer recognized and
  renders as text.
- TShellAction::getApplication() returns `null` when the application is not a TShellApplication.
- TTemplate applies a template attribute name as written instead of replacing its dashes with underscores.
  An `Attributes.<name>` subproperty now stores the hyphenated name it was given, so
  `<com:TNav Attributes.aria-label="Primary" />` renders `aria-label="Primary"` where it previously rendered
  `aria_label="Primary"`. Remove any code-behind workaround that set such attributes through
  `getAttributes()->add()` only because the template form was wrong. `Style.<css-name>` is unaffected: an
  underscore and the dash it stands for reach the same CSS field. The protected
  `TTemplate::attributeToMethodName()` is removed; a subclass overriding it no longer changes any name.
- Logging classes moved from `Prado\Util` to `Prado\Util\Log` (`TLogger`, `TLogRouter`, `TLogRoute`, `IOutputLogRoute`, and
  every `*LogRoute` class). The old fully-qualified names are not aliased. Update `use` statements, `instanceof`
  checks, and configuration `class=` attributes that spell out `Prado\Util\TLogRouter` and the route classes.
  Short class names in configuration (`class="TLogRouter"`) continue to resolve through `classes.php`.
- TTabView renders the captions of JavaScript-switching tabs (tabs without a NavigateUrl) as plain
  text on the `role="tab"` element, so the tab bar follows the WAI-ARIA tabs pattern. The caption was
  previously wrapped in an `<a href="javascript://">` anchor; that fake, no-op link has been removed
  (it also violated strict Content-Security-Policy). Tabs that set NavigateUrl still render a real
  `<a>`. This is a breaking change only for custom CSS that styled the caption through the anchor:
  retarget those rules at the tab element itself — `.tab-normal a` becomes `.tab-normal`,
  `.tab-active a` becomes `.tab-active`, and `.tab-normal a:hover` becomes `.tab-normal:hover`. The
  bundled `tabpanel.css` has been updated accordingly and now also shows a visible `:focus-visible`
  outline on the focused tab for keyboard users.
- TPropertyValue::ensureEnum normalizes the case of the enum constant name.
- TReCaptcha2::getResponse changed to TReCaptcha2::getCaptchaResponse - no longer overrides TApplicationComponent::getResponse (#1132)
- Prado JS dispatches `prado:ajaxComplete` event with jQuery.onAjaxComplete for non-dependence on jQuery. Use this event instead of the jQuery event.
- The listener class of the `logger` package, the global `CustomEvent`, is renamed `LogEvent`. The browser's native `CustomEvent` is no longer replaced when the logger loads.
- `Prado.WebUI.Control.observe()` attaches a native listener: it takes a DOM element or an element id and one event name. A jQuery object, a `#id`
  selector, several or namespaced event names, and an event-data argument are no longer accepted; custom controls that pass them call `observe()` once per element and event.
- The `invoker` passed to a validator's client-side `OnValidate`, `OnValidationSuccess`, and `OnValidationError` handlers is a DOM element in place of a jQuery object.
- `jQuery(el).trigger()` on an element that a Prado control registers or observes dispatches a native event. A jQuery handler on that element receives the trigger's
  extra parameters in `event.detail` in place of handler arguments. Only `click`, `focus`, `blur`, and a form's `submit` run the element's native method.
- A TColorPicker in `Basic` mode stays open after a palette color is clicked; it closes on a click outside the picker or on Escape.
- TAccordion animates for `AnimationDuration` seconds, default 1; in 4.3 every animation took jQuery's default 400 ms.
- A `<script src>` in content a callback replaces (`TCallbackClientScript::replaceContent()` and active control re-renders) loads asynchronously.
  The inline scripts after it in that content wait for it to load. The later actions of the same callback response do not wait, as they did under jQuery's
  synchronous load, so an `evaluateScript()` that uses what the file defines can run first. Call that code from an inline script after the `<script src>`,
  or load the file with the page.
- `Prado\Web\TUri` is now a PSR-7 `UriInterface`: scheme/host are lower-cased, path/query/fragment are
  percent-encoded, and `getPort()` returns `?int` (`null` when absent or scheme default).
  A host that is not an RFC 3986 host, such as one with a space, `<`, or a non-ASCII byte, throws
  `uri_format_invalid`; give an internationalized host name in its punycode form.
- TDatePicker::InputMode changed to TDatePicker::DateInputMode - due to conflict with TWebControl::InputMode
- TActiveFileUpload now validates by default: attached validators run client side before the upload starts, and the page
  validates the ValidationGroup during the upload callback before OnFileUpload is raised. Set CausesValidation=false to
  restore the previous behavior.
- TPermissionsManager throws `permissions_role_rule_nested` when a `<permissionrule>` sits inside a `<role>`.
  Such a rule was previously ignored. Move each `<permissionrule>` out of its `<role>` to be a direct child of
  the module, permission file, or page `<permissions>` element, and review the rule, which now takes effect.
  PHP configuration keys are case-insensitive, so a key such as `permissionRules` or `IPs` that previously
  loaded nothing now loads.
- TCaptcha tokens are single-use by default: a solved token passes validation in one request, and a later postback
  with the same page state fails. A page that validates the same token over several postbacks either validates once
  or sets `SingleUse="false"`. The claim needs a cache: the primary cache, or the module named by
  `TCaptcha.CacheModuleID`. Without one, TCaptcha logs a warning and a solved token passes as before.
- TCaptcha derives tokens and signs the image options with HMAC-SHA256 instead of MD5. A page rendered before the
  upgrade shows a token that no longer validates; the user receives a new one on the next postback. Republish
  `captcha.php`, which the asset manager does when the framework version changes.
- THtmlArea and THtmlArea5 no longer allow `onclick` on `a`, or `onmouseover` and `onmouseout` on `img`, in their default
  `extended_valid_elements`, so editor content carries no event handlers. A page that needs them sets
  `extended_valid_elements` in `Options`.
- TReCaptcha and TReCaptchaValidator are removed; 4.3.3 deprecates them. Google retired reCAPTCHA v1, so they
  could not validate. Replace them with TReCaptcha2 and TReCaptcha2Validator, using reCAPTCHA v2 keys:
  `PublicKey` becomes `SiteKey` and `PrivateKey` becomes `SecretKey`.
- TReCaptcha2 verifies the response token with Google's siteverify, so validation needs the correct `SecretKey`
  and outbound HTTPS from the server to `www.google.com`, through cURL or `allow_url_fopen`. Before, any non-empty
  response passed. A token verifies once, so validate it in one request.
- TCaptchaValidator no longer sends the client a hash of the token, which leaked the answer. Client-side validation
  checks that the input is not empty; the server compares the token.
- `psr/cache` and `psr/simple-cache` are required. `TPsrSimpleCache` (PSR-16) and `TPsrCacheItemPool` (PSR-6) present a
  Prado cache to a PSR consumer, and `TPsrCache` stores a Prado cache in a PSR cache. All caching in Prado 5 is PSR
  compliant, so a new application reaches its cache through `TPsrSimpleCache` or `TPsrCacheItemPool`, and an
  application that intends to upgrade to Prado 5 moves its cache access to them; that code carries over unchanged.
- Pager and wizard markup changed for accessibility (#1407). `TPager` renders a `<nav>` instead of a `<span>`, and the
  `TDataGrid` pager renders a `<nav>` instead of a `<div>`; both carry `aria-label="Pagination"`. CSS that selects
  `span` or `div` pagers selects `nav`; a pager placed inline in text styles `nav` with `display: inline`. The default
  `TWizard` side bar renders its steps as an `<ol>` instead of a `<table>`; CSS for the side bar table, or
  `list-style: none`, restores the previous look. A custom `SideBarTemplate` is unchanged.
- Issue #1497 - A `TBulletedList` LinkButton item link has the ID `{ClientID}_c{index}`, such as `List_c0`; in 4.3 it
  was `List0`, so list `L1` item 0 and list `L` item 10 shared `L10`. CSS, JavaScript, and tests that select an item
  link by ID add `_c`. In the HyperLink and LinkButton modes the `AccessKey` is on the first enabled item link only;
  in 4.3 the list and every item link carried it.
- Issue #1497 - A disabled `THyperLink`, `TLinkButton`, or `TBulletedList` HyperLink or LinkButton item renders
  `<a role="link" aria-disabled="true">` without `href`; in 4.3 it rendered `disabled="disabled"`, which `<a>` does not
  have, so assistive technology did not announce it. An active link toggles the same attributes in a callback. CSS
  that selects `a[disabled]` selects `a[aria-disabled="true"]`. A disabled `TBulletedList` Text item is a plain `<span>`.
- Issue #1497 - An enabled `TLinkButton` with `EnableClientScript` false renders `<button type="submit" name="{UniqueID}">`,
  which posts back without javascript; in 4.3 it rendered an anchor marked `disabled` that performed no postback. CSS
  that styles the link button by `a` selects the `button` in this mode. `TActiveLinkButton` still renders an anchor.
- Issue #1497 - A `TActivePager` with `ButtonType` `ImageButton` renders the image button of an unavailable page, such
  as Previous on the first page, disabled, as `TPager` does; in 4.3 it hid the button, so the pager shifted between
  pages. CSS or script that relies on the missing button selects `input[type="image"][disabled]`.
- Issue #1497 - A `TImageMap` with hot spots renders its `<img>` with its ClientID as the `id`; in 4.3 it rendered the
  UniqueID. In a disabled `TImageMap` every hot spot renders without `href` and posts back nothing. A hot spot without
  `AlternateText` renders no empty `title` or `alt`.
- Issue #1497 - `TMarkdown` renders a `<div>` with its ClientID instead of `<pre><code>`, and each fenced code block keeps
  its `<pre><code class="language-x">`. CSS that styled the Markdown through `pre` or `code` styles the `div`.
- Issue #1497 - `TXmlElement` array access throws `TInvalidDataTypeException` for an offset that is not null, an int,
  a string, or a `Stringable`. In 4.3 a float or bool offset addressed the attribute named by its string, or raised a
  PHP error. Use an int child index or a string attribute name.
- Issue #1497 - `TXmlDocument` keeps the namespace declarations made below the document element: each element's
  attributes include its `xmlns` and `xmlns:<prefix>` declarations, as the document element's always did. Code that
  maps every attribute of a child element, such as to properties, skips the `xmlns` names. SimpleXML is no longer used.
- Issue #1497 - `TXmlElement::xpath()` includes the element it is called on when the expression matches it, as DOM
  does. In 4.3 only its descendants were returned, so `//*` now returns one more element, first. A query that needs
  only the descendants starts from the element: `/tag//*` or `./descendant::*`.
- Issue #1497 - `TXmlDocument::loadFromString()` with an empty string, and `loadFromFile()` of an empty file, reset
  the document and return false, as malformed XML does. In 4.3 an empty string left the document unchanged. After a
  failed load, `Value` is null, as in a new document; it was the empty string.
- Issue #1497 - Setting `TTabPanel::ActiveViewIndex` clears `ActiveViewID`, as `TAccordion`'s does. In 4.3 the ID
  kept precedence, and the panel records the active view's ID when it renders, so an index set on a later postback
  was ignored. A tag that sets both selects by the one set last; set `ActiveViewID` alone to select by ID.

Upgrading from v4.3.2
---------------------
- Prado\TEventParameter adds a second constructor $readOnly.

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
