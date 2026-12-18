# IO/TStreamNotificationParameter

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TStreamNotificationParameter`**

## Class Info
**Location:** `framework/IO/TStreamNotificationParameter.php`
**Namespace:** `Prado\IO`

## Overview
Event parameter that wraps the six arguments of a PHP stream `notification` context callback. Extends [TEventParameter](../TEventParameter.md). The constructor is `__construct(int $notification_code = 0, int $severity = 0, ?string $message = null, int $message_code = 0, int $bytes_transferred = 0, int $bytes_max = 0)`; every property has a typed getter and a `void` setter. See [TStreamNotificationCallback](./TStreamNotificationCallback.md) for the framework's use of it.

## Usage

Used with the `notification` stream context option (see the PHP manual, `stream_notification_callback`):
```php
$context = stream_context_create([
    'notification' => function($notification_code, $severity, $message, $message_code, $bytes_transferred, $bytes_max) {
        $param = new TStreamNotificationParameter(
            $notification_code, $severity, $message, 
            $message_code, $bytes_transferred, $bytes_max
        );
        // Handle notification
    }
]);
```

## Properties

All integer properties default to `0`.

| Property | Type | Description |
|----------|------|-------------|
| `NotificationCode` | int | `STREAM_NOTIFY_*` constant |
| `Severity` | int | `STREAM_NOTIFY_SEVERITY_*` constant |
| `Message` | ?string | Descriptive message (default `null`) |
| `MessageCode` | int | Message code |
| `BytesTransferred` | int | Bytes transferred (if applicable) |
| `BytesMax` | int | Total bytes expected (if applicable) |

## See Also

PHP Manual: `stream_notification_callback`
