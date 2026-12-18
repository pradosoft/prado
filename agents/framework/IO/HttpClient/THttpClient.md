# IO/HttpClient/THttpClient

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`THttpClient`**

## Class Info
**Location:** `framework/IO/HttpClient/THttpClient.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** `Prado\TApplicationComponent`
**Implements:** `Psr\Http\Client\ClientInterface`
**Since:** 4.3.3

## Overview
The PSR-18 HTTP client. It sends a PSR-7 request ([`TRequest`](../Http/TRequest.md)) through an [`IHttpHandler`](./IHttpHandler.md) and returns the response ([`TResponse`](../Http/TResponse.md)) for every status code. Redirects, default headers, behaviors, and events live here, so every handler behaves alike.

```php
$client = new THttpClient();
$response = $client->sendRequest(new TRequest('GET', 'https://api.example.com/items'));
$response = $client->request('POST', 'https://api.example.com/items', [
	THttpClientOption::JSON => ['name' => 'a'],
]);
```

## Constants

| Constant | Value |
|---|---|
| `HANDLERS` | `[TCurlHttpHandler::class, TStreamHttpHandler::class]`, in order of preference |
| `REDIRECT_STATUSES` | `[301, 302, 303, 307, 308]` |
| `DEFAULT_CREDENTIAL_HEADERS` | `['Authorization', 'Cookie', 'Proxy-Authorization']` |

## Sending

| Method | Behavior |
|---|---|
| `sendRequest(RequestInterface)` | PSR-18. Same as `send()` with `HTTP_ERRORS => false`: never throws for a 4xx/5xx. |
| `send(RequestInterface, array $options = [])` | Merges `$options` over the client defaults, adds default `Headers`, runs `dyBeforeSend` and `OnBeforeSend`, transfers (following redirects), runs `dyAfterResponse`, throws [`THttpResponseException`](./THttpResponseException.md) for status >= 400 when `HTTP_ERRORS` is true, then raises `OnResponse`. Any `Throwable` raises `OnError` and is rethrown. |
| `request(string $method, string\|UriInterface $uri, array $options = [])` | Builds a [`TRequest`](../Http/TRequest.md), then `send()`. |
| `static getHasAvailableHandler()` | Whether any `HANDLERS` entry can run. |

Exceptions: [`THttpNetworkException`](./THttpNetworkException.md) when no response arrives; [`THttpRequestException`](./THttpRequestException.md) when the request cannot be sent or redirects too often; `THttpClientException` (`httpclient_transport_required`) when no handler is available; `TCancelledException` when the [`TOKEN`](./THttpClientOption.md) is cancelled.

### request() building
Options (see [`THttpClientOption`](./THttpClientOption.md)): `QUERY` (array via `http_build_query` RFC 3986, or string; replaces the URI's query), `HEADERS`, `BODY`, `JSON` (`json_encode`, default `Content-Type: application/json`), `FORM_PARAMS` (default `application/x-www-form-urlencoded`). `JSON` wins over `FORM_PARAMS`, which wins over `BODY`; an explicit `Content-Type` is kept. A URI without a scheme resolves against `BaseUri`.

## Properties
Setters return `static`.

| Property | Type | Default | Notes |
|---|---|---|---|
| `Handler` | `?IHttpHandler` | null | Setter takes an instance, a class name (created with `Prado::createComponent`; non-`IHttpHandler` throws `TConfigurationException` `httpclient_handler_invalid`), or null to choose per request. |
| `Timeout` | float | 30.0 | Seconds for the transfer; 0 = no limit; negative is 0. |
| `ConnectTimeout` | float | 10.0 | Seconds to connect. |
| `FollowRedirects` | bool | true | Option `ALLOW_REDIRECTS`. |
| `MaxRedirects` | int | 5 | Negative is 0. |
| `Verify` | bool\|string | true | A CA file/directory string; `true/on/yes/1` and `false/off/no/0/''` strings are read as booleans. |
| `DecodeContent` | bool | true | Whether compressed bodies are asked for and decoded; `TStreamHttpHandler` neither asks for nor decodes them. |
| `HttpErrors` | bool | false | Whether `send()`/`request()` throw for 4xx/5xx. |
| `Headers` | array | `['User-Agent' => 'Prado/<version>']` | Added to a request lacking them; `[]` for none. |
| `BaseUri` | `?UriInterface` | null | Setter accepts a string. |
| `CredentialHeaders` | string[] | `DEFAULT_CREDENTIAL_HEADERS` | Dropped on a cross-origin redirect; replaces the default list; a comma-separated string is accepted. |

Timeout, ConnectTimeout, Verify, DecodeContent, FollowRedirects, MaxRedirects, and HttpErrors are the defaults of the same-meaning options; a per-call option wins.

## Handler selection
`getHandler()` if set; otherwise the first available class of `HANDLERS` (cURL, then stream), created once per client. See [`TCurlHttpHandler`](./TCurlHttpHandler.md), [`TStreamHttpHandler`](./TStreamHttpHandler.md).

## Redirects
Followed by `transfer()`, not by the handler. A 301/302/303/307/308 with a `Location` (resolved per RFC 3986 section 5.2 by protected `resolveUri()`/`removeDotSegments()`) is followed up to `MaxRedirects` times, else `httpclient_too_many_redirects`. 303, and 301/302 of a POST, become GET (HEAD stays HEAD) with an empty body and no `Content-Type`/`Content-Length`/`Transfer-Encoding`. 307/308 resend the method and the rewound body, or throw `httpclient_redirect_body_unrewindable` for an unseekable one. A change of host, scheme, or port drops the `CredentialHeaders`. A non-http(s) or unparsable `Location` returns the redirect response. A `SINK` stream or resource receives only the final body (each hop reads into `php://temp`; a file-path sink is reopened and truncated per hop).

## Events and behaviors
- `dyBeforeSend($request, $options)` and `dyAfterResponse($response, $request, $options)` are filters (`callBehaviorsFilter`) that run once per `send()`, around the whole redirect chain.
- `onBeforeSend`, `onResponse`, `onError` raise `OnBeforeSend`, `OnResponse`, `OnError` with a [`THttpClientEventParameter`](./THttpClientEventParameter.md).

## Protected API
`createRequest()`, `withDefaultHeader()`, `applyDefaultHeaders()`, `transfer()`, `copyBodyToSink()`, `createRedirectRequest()`, `resolveUri()`, `removeDotSegments()`, `resolveHandler()`, `getDefaultOptions()`.

## See Also
[`TCachedHttpClient`](./TCachedHttpClient.md) (caching decorator), [`THttpClientOption`](./THttpClientOption.md), [`IHttpHandler`](./IHttpHandler.md), [`THttpFactory`](../Http/THttpFactory.md)
