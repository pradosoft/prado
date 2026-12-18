# Web/UI/TThemeManager

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TThemeManager`**

## Class Info
**Location:** `framework/Web/UI/TThemeManager.php`
**Namespace:** `Prado\Web\UI`

## Overview
Module that manages themes for a Prado application. Each theme is a subdirectory under `BasePath`; the theme name equals the subdirectory name. Registered via `application.xml` and accessible via `Prado::getApplication()->getThemeManager()`.

`BasePath` and `BaseUrl` are both lazily resolved: if not explicitly configured they are auto-derived from the application entry script location and request URL at first use. Both become immutable after `init()` is called.

## Key Constants

| Constant | Value | Description |
|---|---|---|
| `DEFAULT_BASEPATH` | `'themes'` | Default subdirectory name relative to app entry script |
| `DEFAULT_THEMECLASS` | `TTheme::class` | Default class used to instantiate theme objects |

## Key Properties

| Property | Type | Description |
|---|---|---|
| `$_themeClass` | `string` | Class used to create `TTheme` instances; default `TTheme::class` |
| `$_basePath` | `?string` | Absolute filesystem path to themes directory |
| `$_baseUrl` | `?string` | Base URL for themes (trailing `/` stripped on set) |

## Key Methods

### Initialization

- `init($config)` — Registers self with application via `Prado::getApplication()->setThemeManager($this)`; calls `parent::init($config)`; marks itself initialized (after which `BasePath` becomes immutable).

### Theme Access

- `getTheme(string $name): TTheme` — Returns a theme instance by its directory name under `getBasePath()` (a single directory name). Constructs the path as `getBasePath() . DIRECTORY_SEPARATOR . $name` and URL as `getBaseUrl() . '/' . $name`. Instantiates via `Prado::createComponent($this->getThemeClass(), $themePath, $themeUrl)`. Throws `TInvalidDataValueException('thememanager_theme_invalid')` when the name is empty, `.`, `..`, or contains `/`, `\`, or NUL (@since 4.3.3).
- `getAvailableThemes(): array` — Lists subdirectory names under `BasePath` (excludes `.`, `..`, `.svn`); a theme directory named `0` is listed.

### Path & URL Resolution

- `getBasePath(): string` — Returns absolute path. If `$_basePath` is null, auto-derives as `dirname(applicationFilePath) . '/themes'` and resolves with `realpath()`. Throws `TConfigurationException` if the directory does not exist.
- `setBasePath(string $value)` — Accepts a **namespace-format** path (e.g., `'Application.themes'`). Resolves via `Prado::getPathOfNamespace()`. Throws `TInvalidOperationException` if called after `init()`; throws `TInvalidDataValueException` if the resolved path is not a valid directory.
- `getBaseUrl(): string` — Returns base URL. If null, auto-derives by computing the offset of `BasePath` relative to the application file's directory and appending to the application URL. Throws `TConfigurationException` if `BasePath` is outside the web root (cannot auto-derive a URL).
- `setBaseUrl(string $value)` — Stores the URL with trailing `/` stripped.

### Theme Class

- `getThemeClass(): string` — Returns current theme class name.
- `setThemeClass(?string $class)` — Sets theme class; `null` resets to `DEFAULT_THEMECLASS`.

## Patterns & Gotchas

- **Immutable after `init()`** — `setBasePath()` throws `TInvalidOperationException` if called after the module has been initialized. Configure `BasePath` and `BaseUrl` only in `application.xml` or before the module initializes.
- **`BasePath` must be namespace format** — `setBasePath()` calls `Prado::getPathOfNamespace()`; passing a raw filesystem path will fail. Use the Prado namespace format: `'Application.themes'` or `'Vendor.Package.themes'`.
- **`BaseUrl` auto-derivation requires `BasePath` inside web root** — if the themes directory is outside the web-accessible tree, `getBaseUrl()` throws `TConfigurationException('thememanager_baseurl_required')`. Set `BaseUrl` explicitly in that case.
- **Default `BasePath` is not validated until first use** — the `themes` directory doesn't need to exist until `getBasePath()` is called. Missing directory at that point throws `TConfigurationException('thememanager_basepath_invalid2')`.
- **`getAvailableThemes()` uses `opendir()`** with `@` suppression — silently returns empty array if `BasePath` is unreadable.
- **`getTheme()` validates the theme name** — it does not check that the theme directory exists (the [TTheme](./TTheme.md) constructor throws `TIOException('theme_path_inexistent')` for a missing directory), but it does reject empty names, `.`, `..`, and path separators, so traversal out of `BasePath` is blocked.
- **`setBasePath()` only assigns a valid path** — the resolved namespace path is assigned to the property only after the directory check passes, so a failed set leaves the previous value untouched.
- **Configuring in XML:**
  ```xml
<modules>
      <module id="themes" class="Prado\Web\UI\TThemeManager"
              BasePath="Application.themes" BaseUrl="/themes" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'themes' => [
            'class' => 'Prado\Web\UI\TThemeManager',
            'properties' => ['BasePath' => 'Application.themes'],
        ],
    ],
];
```

## Change Log

- 4.3.3 — `getTheme()` rejects a theme name that is not a single directory name (`thememanager_theme_invalid`).
- 4.3.3 — `setBasePath()` stores the path only after validating it.
- 4.3.3 — `getAvailableThemes()` lists a theme directory named `0`.
