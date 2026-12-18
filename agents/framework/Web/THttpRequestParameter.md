# Web/THttpRequestParameter

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`THttpRequestParameter`**

## Class Info
**Location:** `framework/Web/THttpRequestParameter.php`
**Namespace:** `Prado\Web`

## Overview
THttpRequestParameter is the event parameter class for `THttpRequest::onResolveRequest()`. It extends `\Prado\TEventParameter` (whose parameter value holds the URL parameters array) and encapsulates the service IDs and URL parameters associated with an HTTP request. Since 4.3.0.

## Key Properties/Methods

- `__construct(array $serviceIDs, array $urlParams)` - Sets the service IDs and passes `$urlParams` to the parent as the event parameter value
- `getServiceIDs(): array` - Returns the array of service IDs available in the application
- `setServiceIDs(array $value): static` - Sets the service IDs and returns `$this`

## See Also

- [THttpRequest](./THttpRequest.md)
