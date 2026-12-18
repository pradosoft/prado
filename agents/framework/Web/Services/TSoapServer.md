# Web/Services/TSoapServer

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Services](./INDEX.md) / **`TSoapServer`**

## Class Info
**Location:** `framework/Web/Services/TSoapServer.php`
**Namespace:** `Prado\Web\Services`

## Overview
TSoapServer wraps PHP's SoapServer class to provide SOAP/WSDL web services. It associates a provider class with the SOAP server, manages service URIs, and auto-generates WSDL from provider classes using reflection. Supports SOAP 1.1 and 1.2, session persistence, and WSDL caching.

## Key Properties/Methods

- **`getID()` / `setID($id)`** - Gets/sets the SOAP server ID; an ID ending in `.wsdl` throws `soapserver_id_invalid`.
- **`getProvider()` / `setProvider($provider)`** - Gets/sets the SOAP provider class (fully namespaced).
- **`getUri()` / `setUri($uri)`** - Gets/sets the SOAP service URI.
- **`getWsdlUri()` / `setWsdlUri($value)`** - Gets/sets the WSDL URI or auto-generates from provider.
- **`getWsdl()`** - Returns WSDL content, either from file or auto-generated from provider class.
- **`getVersion()` / `setVersion($value)`** - Gets/sets SOAP version ('1.1', '1.2', or empty).
- **`getActor()` / `setActor($value)`** - Gets/sets the SOAP actor.
- **`getEncoding()` / `setEncoding($value)`** - Gets/sets the encoding.
- **`getSessionPersistent()` / `setSessionPersistent($value)`** - Gets/sets session persistence (SOAP_PERSISTENCE_SESSION).
- **`getClassMaps()` / `setClassMaps($classes)`** - Gets/sets complex type class mappings.
- **`run()`** - Handles the SOAP request. An exception the provider throws becomes a SOAP fault through `faultException()`: in Debug mode the fault carries the exception message with the exception and its stack trace as detail; a [TUserException](../../Exceptions/TUserException.md) or [THttpException](../../Exceptions/THttpException.md) is reported with its own message; any other exception reports the `soapserver_internal_error` sentence and is logged — the client never sees internal details outside Debug mode. A `SoapFault` the provider throws is sent by `SoapServer` itself and does not reach this method.
- **`fault($title, $details, $code, $actor, $name)`** - Generates a SOAP fault message.
- **`faultException(\Exception $exception): void`** (protected, @since 4.3.3) - Sends the SOAP fault for an exception the provider threw, per the rules above.
- **`getRequestedMethod()`** - Returns the SOAP method requested from the message.

## Change Log
- 4.3.3 — `setID()` rejects any `.wsdl` suffix (the check read the previous ID); outside Debug mode an exception that is not a `TUserException`/`THttpException` no longer leaks its message to the client.

## See Also

- [TSoapService](TSoapService.md) — The SOAP service
