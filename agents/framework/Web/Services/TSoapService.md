# Web/Services/TSoapService

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Services](./INDEX.md) / **`TSoapService`**

## Class Info
**Location:** `framework/Web/Services/TSoapService.php`
**Namespace:** `Prado\Web\Services`

## Overview
TSoapService processes SOAP requests for a PRADO application. It requires PHP SOAP extension to be loaded and manages a set of SOAP providers.

## Key Features
- Manages multiple SOAP servers configured via application specification
- Generates WSDL automatically for SOAP providers
- Supports session persistence for SOAP providers
- Configurable through XML or PHP configuration formats

## Configuration

Registered as a service (`<services>` tag, not `<modules>`).

**application.xml:**
```xml
<services>
  <service id="soap" class="Prado\Web\Services\TSoapService">
    <soap id="stockquote" provider="MyStockQuote" />
  </service>
</services>
```

**PHP equivalent:**
```php
return [
    'services' => [
        'soap' => [
            'class' => 'Prado\Web\Services\TSoapService',
            'soap' => [
                'stockquote' => ['properties' => ['provider' => 'MyStockQuote']],
            ],
        ],
    ],
];
```

## Methods

### Service Management
- `init($config)` - Loads the servers of `ConfigFile` first (an XML document, or a PHP file returning an array, by the application's configuration type; `soapservice_configfile_invalid` if missing, `soapservice_configfile_unreadable` if it holds no configuration), then the service's own configuration
- `run()` - Runs the service, handling WSDL requests or SOAP requests
- `createServer()` - Creates the requested SOAP server from a copy of its configuration (so each call reads the configured `class`); the class must be [TSoapServer](TSoapServer.md) or a subclass, else `soapservice_server_invalid`

### Request Handling
- `resolveRequest()` - Identifies server ID and whether request is for WSDL
- `constructUrl()` - Constructs URL with specified page path and GET parameters
- `getIsWsdlRequest()` - Returns whether this is a request for WSDL
- `getServerID()` - Returns the SOAP server ID

### Configuration
- `getConfigFile()` / `setConfigFile()` - Gets/sets external configuration file. The value is a namespace path resolved to a file; an unresolvable value throws `TConfigurationException` and leaves a previously set path unchanged.
- `loadConfig()` - Loads server definitions from a `TXmlElement` (`<soap id=... provider=...>`) or, in a PHP configuration, from the `soap` key (a missing key registers none). A server's `properties` array becomes the same `TAttributeCollection` that the attributes of a `<soap>` element produce, and a `class` key beside the properties is registered exactly where XML names it with the `class` attribute. A duplicate server ID raises `soapservice_serverid_duplicated`.

## SOAP Provider Requirements
- Provider class must be specified with `@soapmethod` comment tags
- Methods with `@soapmethod` tag are exposed to SOAP clients
- Example:
```php
class MyStockQuote {
  /**
   * @param string $symbol the stock symbol
   * @return float the stock price
   * @soapmethod
   */
  public function getQuote($symbol) {...}
}
```

## Usage
```php
$client = new SoapClient("http://hostname/path/to/index.php?soap=stockquote.wsdl");
echo $client->getQuote("ibm");
```

## Change Log
- 4.3.3 — `setConfigFile()` assigns only after validating, so a failed assignment keeps the previous path.
- 4.3.3 — A PHP configuration loads `ConfigFile`, a `soap`-less configuration is accepted, and a server `class` is honored as XML does.
