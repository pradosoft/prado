# Web/UI/WebControls/TReCaptcha2

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TReCaptcha2`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TReCaptcha2.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TReCaptcha2 displays the Google reCAPTCHA v2 widget with callback support. It extends [`TActivePanel`](../ActiveControls/TActivePanel.md), implements `ICallbackEventHandler` and `IValidatable`, and renders a `<div>`. It replaces the deprecated [`TReCaptcha`](./TReCaptcha.md). `onPreRender()` throws `TConfigurationException` (`recaptcha_publickey_unknown`, `recaptcha_privatekey_unknown`) when `SiteKey` or `SecretKey` is empty, then registers the Google `api.js` script (with the `Language`) and the posted response field.

Several controls on one page are supported: `getResponseFieldName()` returns `g-recaptcha-response` for the first control and `g-recaptcha-response-<n>` for the n-th (the count includes subclasses of `TReCaptcha2`).

## Key Properties/Methods

| Member | Default | Notes |
|---|---|---|
| `SiteKey` / `SecretKey` | none | Required API key pair |
| `Language` | `en` | The `hl` value |
| `Theme` | `light` | `light` or `dark` |
| `Type` | `image` | `image` or `audio` |
| `Size` | `normal` | `normal` or `compact` |
| `TabIndex` | `0` | Widget tab index; a non-zero value is sent to the client |
| `CaptchaResponse` | `''` | The widget's response token (@since 4.3.3). Set by the callback, cleared on expiry |
| `Response` | | Deprecated alias of `CaptchaResponse`; shadows `TApplicationComponent::getResponse()` and is removed in 4.4.0 |
| `WidgetId` | `0` | The client widget ID |
| `IsValid` | `true` | Written by validators |
| `reset()` | | Resets the widget on the client |
| `validate()` | | Server-side verification, see below |
| `getVerifyResult()` | `null` | Google's decoded `siteverify` answer, or `null` before verification or on failure (@since 4.3.3) |

Events: `OnCallback` (a solved widget posts its token) and `OnCallbackExpired` (the token expired; the control clears the token and resets the widget).

## Server-Side Verification (@since 4.3.3)
`validate()` posts the response token, the `SecretKey`, and the client address (`remoteip`) to `VERIFY_URL` (`https://www.google.com/recaptcha/api/siteverify`) and returns `true` only when Google answers `success: true`. The result is cached for the request, so repeated calls return the first answer. An empty token or secret fails without a request. The protected `postVerifyRequest()` uses cURL when available (10 s timeout, 2xx required) and falls back to `file_get_contents()`; an unreachable endpoint logs a warning and fails validation. [`TReCaptcha2Validator`](./TReCaptcha2Validator.md) calls this method. A token verifies once, so call `validate()` once per submission and keep the result.

## Change Log

- 4.3.3 — `validate()` verifies the token with Google instead of accepting any non-empty response.
- 4.3.3 — `getResponseFieldName()` counts subclasses of `TReCaptcha2` too.

## See Also

- [TReCaptcha](./TReCaptcha.md)
- [TReCaptcha2Validator](./TReCaptcha2Validator.md)
- [TActivePanel](../ActiveControls/TActivePanel.md)
