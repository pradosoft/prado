# IO/TUriDefaultPort

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TUriDefaultPort`**

## Class Info
**Location:** `framework/IO/TUriDefaultPort.php`
**Namespace:** `Prado\IO`
**Extends:** [`Prado\TEnumerable`](../TEnumerable.md)
**Since:** 4.3.3

## Overview
The default TCP/UDP port of each URI scheme Prado addresses. [`TResourceUri::getPort()`](./TResourceUri.md) returns null when the port equals the scheme's default, so the authority omits it (PSR-7). Each constant is an upper-cased scheme name holding its port.

## Constants (by group)

| Group | Constants |
|---|---|
| Web and transfer | `HTTP` 80, `HTTPS` 443, `FTP` 21, `FTPS` 990, `SFTP` 22, `SSH` 22, `WS` 80, `WSS` 443, `RSYNC` 873, `GIT` 9418, `SVN` 3690 |
| Mail | `SMTP` 25, `SMTPS` 465, `SUBMISSION` 587, `IMAP` 143, `IMAPS` 993, `POP3` 110, `POP3S` 995 |
| Directory and realtime | `LDAP` 389, `LDAPS` 636, `TELNET` 23, `GOPHER` 70, `NNTP` 119, `NNTPS` 563, `IRC` 6667, `IRCS` 6697, `XMPP` 5222, `SIP` 5060, `SIPS` 5061, `RTSP` 554, `DNS` 53, `TFTP` 69, `NTP` 123 |
| PDO driver names | `MYSQL` 3306, `PGSQL` 5432, `SQLSRV` 1433, `MSSQL` 1433, `DBLIB` 1433, `OCI` 1521, `FIREBIRD` 3050, `IBM` 50000 (sqlite has no port) |
| Database URL aliases | `POSTGRES` 5432, `POSTGRESQL` 5432, `ORACLE` 1521, `DB2` 50000 |
| NoSQL and cache | `MONGODB` 27017, `REDIS` 6379, `REDISS` 6379, `MEMCACHED` 11211 |
| Messaging and infrastructure | `AMQP` 5672, `AMQPS` 5671, `MQTT` 1883, `MQTTS` 8883, `KAFKA` 9092, `NATS` 4222, `ETCD` 2379 |
| Local AI | `OLLAMA` 11434 |

## Methods

- `static forScheme(string $scheme): ?int` — case-insensitive lookup through `constant(static::class . '::' . strtoupper($scheme))`; null for an empty or unknown scheme. A subclass adds schemes by declaring constants.

```php
TUriDefaultPort::forScheme('https'); // 443
TUriDefaultPort::forScheme('gopher+x'); // null
```

## Gotchas
- A scheme that is not a valid PHP constant name (it contains `+`, `-`, or `.`) cannot match and returns null.
- The `MSSQL` constant is a port name only; the Mssql database driver classes were removed from the framework.
