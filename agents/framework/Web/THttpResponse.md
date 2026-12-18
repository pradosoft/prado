# Web/THttpResponse

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`THttpResponse`**

## Class Info
**Location:** `framework/Web/THttpResponse.php`
**Namespace:** `Prado\Web`

## Overview
THttpResponse implements the mechanism for sending output to client users, managing HTTP response headers, cookies, and output buffering.

## Key Features
- Output buffering support with configurable buffer settings
- HTTP response header management including status codes 
- Cookie handling through [THttpCookieCollection](./THttpCookieCollection.md)
- File download and redirect functionality
- HTTP adapter support for custom response handling
- Charset handling for content-type headers
- HTML writer creation for output generation

## Core Properties
- `BufferOutput` (bool): Whether to enable output buffering, defaults to true
- `ContentType` (string): Sets the content type for the response, defaults to 'text/html'
- `Charset` (string/bool): Character set for output; `false` or the string `'false'` sends no charset
- `CacheExpire` (int): TTL for cached session pages in minutes, defaults to 180
- `CacheControl` (string): Cache control method for session pages
- `StatusCode` (int): HTTP status code, defaults to 200
- `StatusReason` (string): Reason phrase for HTTP status code
- `HtmlWriterType` (string): Type of HTML writer to be used, defaults to [THtmlWriter](UI/THtmlWriter.md)

## Configuration
### XML Format
```xml
<modules>
    <module id="response" class="Prado\Web\THttpResponse" 
             CacheExpire="20" 
             CacheControl="nocache" 
             BufferOutput="true" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'response' => [
            'class' => 'Prado\Web\THttpResponse',
            'properties' => ['ContentType' => 'text/html'],
        ],
    ],
];
```

## Core Methods

### Output Management
- `write($str)`: Outputs a string to client (buffered or not)
- `getContents()`: Returns the content in the output buffer
- `clear()`: Clears any existing buffered content
- `flush($continueBuffering = true)`: Flushes response contents and headers
- `flushContent($continueBuffering = true)`: Internal flush implementation
- `appendFile(string $filename, bool $use_include_path = false, mixed $context = null): int|false`: Reads a file and writes it to the output buffer (@since 4.3.3)

### HTTP Status and Headers
- `getStatusCode()`: Gets the current HTTP status code
- `setStatusCode($status, $reason = null)`: Sets HTTP status code with optional reason
- `getStatusReason()`: Gets the HTTP status reason phrase
- `getHttpHeaderSent(): bool`: Returns whether the HTTP status header has been sent; the status code cannot change after it is sent (@since 4.3.3)
- `sendHttpHeader()` (protected): Sends the HTTP status header with the status code
- `appendHeader($value, $replace = true)`: Sends a custom header
- `getHeaders($case = null)`: Returns all current headers
- `ensureHeadersSent()`: Ensures HTTP and content-type headers are sent

### Cookie Handling
- `getCookies()`: Returns [THttpCookieCollection](./THttpCookieCollection.md) of cookies to be sent
- `addCookie($cookie)`: Sends a cookie to client
- `removeCookie($cookie)`: Deletes a cookie from client
- `setCookieValidation($value)`: Enables/disables cookie validation

### Content and File Handling
- `writeFile($fileName, $content = null, $mimeType = null, $headers = null, $forceDownload = true, $clientFileName = null, $fileSize = null)`: Sends a file to the client. A null `$mimeType` is detected: `mime_content_type()` reads a server file when fileinfo is loaded (and `$content` is null), otherwise the lower-cased extension of `$fileName` selects it from the built-in table, with `text/plain` for an unknown extension.
- `redirect($url)`: Redirects browser to specified URL. Under IIS the explicit `HTTP/1.1` status line carries the response's status and reason phrase.
- `httpRedirect($url)`: Internal redirect implementation
- `reload()`: Reloads the current page

### HTML Writer
- `createHtmlWriter($type = null)`: Creates a new instance of HTML writer
- `createNewHtmlWriter($type, $writer)`: Internal HTML writer creation
- `getHtmlWriterType()`: Gets HTML writer type
- `setHtmlWriterType($value)`: Sets HTML writer type

### Adapter Support
- `setAdapter`([THttpResponseAdapter](./THttpResponseAdapter.md) $adapter): Sets response adapter
- `getAdapter()`: Gets response adapter
- `getHasAdapter()`: Checks if adapter exists

### Protected Overridable Helpers (@since 4.3.3)
- `responseSetCookie(string $name, ...$args): bool` — Isolated wrapper for `setcookie()`. Override in subclasses for testing or custom cookie dispatch.
- `sessionCacheExpire(?int $value = null): int|false` — Wrapper for `session_cache_expire()`.
- `sessionCacheLimiter(?string $value = null): string|false` — Wrapper for `session_cache_limiter()`.

## Notes

- **JavaScript MIME type** — `.js` files served via `writeFile()` use MIME type `text/javascript` (the current standard).

## HTTP Status Codes
Class supports all standard HTTP status codes defined in RFC 2616 including:
- 1xx Informational
- 2xx Success
- 3xx Redirection  
- 4xx Client Error
- 5xx Server Error

## Event Handling
- Implements `ITextWriter` interface for output writing
- Uses `appendLog()` method for error logging
- Uses internal `ensureHeadersSent()` and `ensureContentTypeHeaderSent()` to manage header sending

## Usage Examples
### Basic Output 
```php
$response = $this->getResponse();
$response->write('<h1>Hello World</h1>');
$response->flush();
```

### Redirect
```php
$response->redirect('/home');
```

### Status Code
```php
$response->setStatusCode(404, 'Not Found');
$response->write('Page not found');
$response->flush();
```

### File Download
```php
$response->writeFile('/path/to/file.pdf');
```

### Cookie Handling
```php
$cookies = $response->getCookies();
$cookie = new THttpCookie('username', 'john');
$cookie->setSecure(true);
$cookies->add($cookie);
```

## Change Log
- 4.3.3 — `setCharset(false)` disables the charset (the boolean was passed to `strtolower()`); the content-type header is recorded as sent when no charset is appended.
- 4.3.3 — `writeFile()` detects the MIME type from content or extension case-insensitively instead of skipping the extension table when fileinfo exists; `redirect()` under IIS sends the current status and reason.
