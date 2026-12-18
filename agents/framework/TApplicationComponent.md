# TApplicationComponent

### Directories
[framework](./INDEX.md) / **`TApplicationComponent`**

## Class Info
**Location:** `framework/TApplicationComponent.php`
**Namespace:** `Prado`

## Overview
TApplicationComponent is the base class for all application-related components in PRADO, including controls, modules, services, and other framework elements. It provides shortcuts to commonly used application methods and services.

## Key Features
- **Application Integration**: Provides shortcuts to application, service, request, response, session, and user
- **Asset Publishing**: Supports publishing of private assets and files
- **Global Event Listening**: Automatically listens to global events by default
- **Caching Support**: Implements caching for global event handling
- **Framework Component Base**: Foundation for all PRADO components

## Core Properties and Methods

### Application Integration
- `getApplication()`: Returns the current application instance
- `getService()`: Returns the current running service (`?IService`)
- `getRequest()`: Returns the current user request module
- `getResponse()`: Returns the response module
- `getSession()`: Returns the user session module
- `getUser()`: Returns the current user instance

### Asset Management
- `publishAsset()`: Publishes a private asset and returns its URL
- `publishFilePath()`: Publishes a file or directory and returns its URL

### Global Event Support
- `getAutoGlobalListen()`: Returns whether the component should automatically listen to global events (always returns true)
- `getClassFxEvents()`: Caches 'fx' events for classes in the `fxevent.cache` runtime file in Performance mode (see Caching Features)

## Framework Integration
- Works as base class for TModule, TService, and UI controls
- Integrates with PRADO's application lifecycle and component architecture
- Supports TComponent's behavior and event systems
- Connects to TApplication's module, service, and state management

## Caching Features
- `getClassFxEvents($class)` keeps the per-class `fx*` event lists across requests only in `TApplicationMode::Performance`, in the runtime file `fxevent.cache` (`FX_CACHE_FILE`). In every other mode (or with no application) it defers to `TComponent::getClassFxEvents()`, which computes the lists per process.
- The lists live in `private static ?array $_classFx`, read once per process by `readFxCache()` (protected static, @since 4.3.3). The file is read with `unserialize(..., ['allowed_classes' => false])`; a missing or unreadable file, or one older than `TComposerReflection::getInstalledManifestsTime()` (a Composer package was installed, updated, or removed), yields an empty list.
- A newly seen class is appended and the whole file rewritten (`LOCK_EX`). A deployment that changes an application class's `fx*` handlers must clear the file (`prado-cli cache/flush-all`).
- A unit test resets `$_classFx` with `PradoUnit::setStaticProp()`; otherwise a stale test-app runtime file (e.g. `tests/unit/Security/app/runtime/`) that already lists the class suppresses the write.

## Standards Followed
- PSR-4 autoloading compatibility
- Proper PHPDoc comments with @param, @return, @throws
- Consistent naming conventions (PascalCase for classes, camelCase for methods)
- Extends TComponent for full framework integration

## Usage Examples
```
// Accessing application components
$application = $this->getApplication();
$service = $this->getService();
$request = $this->getRequest();
$response = $this->getResponse();

// Publishing assets
$assetUrl = $this->publishAsset('images/logo.png');
$assetUrl = $this->publishFilePath('/path/to/assets');

// Inheritance in custom classes
class MyControl extends TApplicationComponent
{
    public function myMethod()
    {
        $request = $this->getRequest(); // Access to request
        $user = $this->getUser();       // Access to user
        $app = $this->getApplication(); // Access to application
    }
}
```

## Inheritance
TApplicationComponent extends TComponent, providing application-level functionality to all PRADO components while maintaining full compatibility with the component architecture and behavior system.

## Change Log

- 4.3.3 — The fx-event cache is read and written only in Performance mode, is read once per process without object instantiation, and is discarded when a Composer package changes.
