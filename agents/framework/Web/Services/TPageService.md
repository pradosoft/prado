# Web/Services/TPageService

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Services](./INDEX.md) / **`TPageService`**

## Class Info
**Location:** `framework/Web/Services/TPageService.php`
**Namespace:** `Prado\Web\Services`
**Extends:** [TService](../../TService.md); uses `TInitializedTrait`

## Overview
TPageService is the default and most commonly used service. It resolves the requested page path (the request's service parameter, or `DefaultPage`), finds the page class and `.page` template under `BasePath`, merges the per-directory configuration ([TPageConfiguration](TPageConfiguration.md)), applies page authorization rules and initial page properties, and runs the [TPage](../UI/TPage.md) lifecycle. The `TemplateManager` and `ThemeManager` modules it once loaded are application-level modules since 4.3.0; the service accessors forward to the application and are deprecated.

## Configuration

**application.xml:**
```xml
<services>
  <service id="page" class="Prado\Web\Services\TPageService"
           BasePath="Application.pages" DefaultPage="Home">
    <pages MasterClass="Application.layouts.MainLayout" />
  </service>
</services>
```

**PHP equivalent:**
```php
return [
    'services' => [
        'page' => [
            'class' => 'Prado\Web\Services\TPageService',
            'properties' => ['BasePath' => 'Application.pages', 'DefaultPage' => 'Home'],
            'pages' => ['MasterClass' => 'Application.layouts.MainLayout'],
        ],
    ],
];
```

## Properties

| Property | Description |
|----------|-------------|
| `BasePath` | Root directory of the pages, in namespace form (default: `pages` under the application base path). Must be an existing directory; refused after `init()` |
| `DefaultPage` | Page path served when none is requested (default `'Home'`); refused after `init()` |
| `BasePageClass` | Class instantiated for a page that has a `.page` template but no class file (default `TPage`) |
| `ClientScriptManagerClass` | Client script manager class used by pages (default `TClientScriptManager`, @since 3.1.7) |
| `IdSeparator` | Character between the IDs of a control's UniqueID, which names the posted fields (default `'$'`). Reads and sets `TControl::getIdSeparator()`; refused after `init()`; one ASCII punctuation character other than `_`, `.`, and `[` (`TInvalidDataValueException` otherwise). `":"` passes the OWASP CRS rule 942290 that rejects `$` before IDs such as `Note` and is the 4.4 default (@since 4.3.3) |
| `RequestedPagePath` (read-only) | Requested page path with `/` and `\` turned into `.`; empty raises a 404 `pageservice_page_required` |
| `RequestedPage` (read-only) | The created `TPage`, after `run()` |
| `DefaultPageUrl` (read-only) | URL of the default page |
| `TemplateManager`, `ThemeManager` | Deprecated since 4.3.0; forward to the application's template/theme manager |

## Methods
- `init($config)`: collects the merged configuration (cached per page path when the application has a cache; outside Performance mode the cache is revalidated by file timestamps), applies application configurations, rules, and properties.
- `run()`: creates the page and runs it. `createPage()` looks for `<BasePath>/<Page.Path>.page` and `.php`; a missing page raises `onAdditionalPagePaths` (modules such as plugin packages return more paths, which must lie under the `Application` alias or a `403 pageservice_security_violation` results). A class that is not a `TPage` is a 404. A `.php` class is found by its file base name or by `Application\Pages\<Path>`.
- `runPage($page, $properties)` (protected): sets the initial properties (subproperty syntax), raises `onPreRunPage`, then `$page->run($writer)`.
- `constructUrl($pagePath, $getParams = null, $encodeAmpersand = true, $encodeGetItems = true)`: URL of a page through the request's URL manager, with this service's ID.

## Events
- `onAdditionalPagePaths($param)` (@since 4.2.0): raised when the page is not under `BasePath`; handlers return additional page path(s), e.g. `$this->getPluginPagesPath() . DIRECTORY_SEPARATOR . strtr($pagePath, '.', DIRECTORY_SEPARATOR)`.
- `onPreRunPage($param)` (@since 4.2.0): raised with the `TPage` after its properties are set and before the lifecycle starts; the hook for modules to patch into every page.

## Page Resolution and Directory Config

`?page=Blog.Posts` maps to `pages/Blog/Posts.page` (template) and `pages/Blog/Posts.php` (class). Each page directory may hold `config.xml` or `config.php`, whose application configuration, modules, parameters, page properties, `<authorization>` rules (with an optional `pages` attribute), and `<include>` entries merge bottom-up. Rules apply to the directory and its subdirectories; the first matching rule wins, and the last rule allows everyone. See [TPageConfiguration](TPageConfiguration.md) and [TAuthorizationRule](../../Security/TAuthorizationRule.md).

```xml
<config>
    <authorization>
        <deny users="?" />
        <allow roles="member" />
    </authorization>
    <modules>
        <module id="..." class="..." />
    </modules>
</config>
```

## Gotchas
- **TPageService is the default** — omit it from the application configuration to use defaults, or configure only what differs.
- **Service routing** — [THttpRequest](../THttpRequest.md) picks the active service; the page path is the `ServiceParameter`.
- The other services are documented separately: [TJsonService](TJsonService.md), [TSoapService](TSoapService.md), [TFeedService](TFeedService.md).
