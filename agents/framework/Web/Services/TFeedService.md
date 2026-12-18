# Web/Services/TFeedService

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Services](./INDEX.md) / **`TFeedService`**

## Class Info
**Location:** `framework/Web/Services/TFeedService.php`
**Namespace:** `Prado\Web\Services`

## Overview
TFeedService provides feed content (RSS/Atom) to end-users. It manages a set of feed providers that implement the IFeedContentProvider interface.

## Key Features
- Manages multiple feed providers
- Configurable through XML or PHP formats
- Supports different feed types through content type configuration
- Implements standard feed retrieval pattern

## Configuration

Registered as a service (`<services>` tag, not `<modules>`).

**application.xml:**
```xml
<services>
  <service id="feed" class="Prado\Web\Services\TFeedService">
    <feed id="ch1" class="Path\To\FeedClass1" />
    <feed id="ch2" class="Path\To\FeedClass2" />
    <feed id="ch3" class="Path\To\FeedClass3" />
  </service>
</services>
```

**PHP equivalent:**
```php
return [
    'services' => [
        'feed' => [
            'class' => 'Prado\Web\Services\TFeedService',
            'feeds' => [
                'ch1' => ['class' => 'Path\To\FeedClass1', 'properties' => []],
                'ch2' => ['class' => 'Path\To\FeedClass2'],
                'ch3' => 'Path\To\FeedClass3',   // a string entry is the feed class
            ],
        ],
    ],
];
```
Each entry of `feeds` is a feed indexed by its ID (the 4.4 form). The 4.3 form, feed arrays beside the service `class` key, still loads and is deprecated; a feed under `feeds` takes precedence over one of the same ID beside `class`, and a `feeds` array whose `class` is a string is a 4.3 feed whose ID is `feeds`.

## Methods

### Service Management
- `init($config)` - Initializes the service with configuration. In an XML configuration only a `TXmlElement` `config` is read (each `<feed id=...>`), so `null` is accepted; in a PHP configuration the `feeds` list and the deprecated beside-`class` entries register feeds as described above.
- `run()` - Runs the service, handling feed requests
- `determineRequestedFeedPath()` - Determines the requested feed path

### Request Handling
- Uses service parameter to identify which feed to provide
- Supports URL format: `/path/to/index.php?feed=ch2`
- Returns feed content with appropriate content type
- Implements IFeedContentProvider interface for feed content generation

## Feed Provider Requirements
- Feed class must implement IFeedContentProvider interface
- Class must implement `init($config)`, `getFeedContent()`, and `getContentType()` ([IFeedContentProvider](IFeedContentProvider.md))
- Feed content is returned directly with proper content type header

## Content Types
- Supports RSS and Atom feed formats
- Uses content type returned by provider class

## Change Log
- 4.3.3 — An invalid feed configuration raises `feedservice_feedtype_invalid` / `feedservice_class_required` (the `jsonservice_*` codes were raised by mistake).
- 4.3.3 — `init()` no longer treats a `null` XML configuration as an element.
