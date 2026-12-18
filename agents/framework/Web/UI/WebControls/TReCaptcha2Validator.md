# Web/UI/WebControls/TReCaptcha2Validator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TReCaptcha2Validator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TReCaptcha2Validator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TReCaptcha2Validator validates user input against a TReCaptcha2 control. It performs server-side validation of the reCAPTCHA response token. The validation fails if the user does not pass the humanity test.

## Key Properties/Methods

- `getCaptchaControl()` - Gets the associated TReCaptcha2 control
- `getEnableClientScript()` - Always returns true, client script enabled
- `evaluateIsValid()` - Calls the control's `validate()`, which verifies the response with Google's `siteverify` endpoint

## See Also

- [TReCaptcha2](./TReCaptcha2.md)
- [TBaseValidator](./TBaseValidator.md)

## Change Log

- 4.3.3 — A missing, empty, or non-`TReCaptcha2` `ControlToValidate` throws `TConfigurationException` (`recaptcha2validator_control_invalid`) instead of a bare `\Exception`.
