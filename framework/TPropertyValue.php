<?php

/**
 * TPropertyValue class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado;

use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Web\Javascripts\TJavaScript;
use Prado\Web\UI\TWebColor;
use Prado\TComponentReflection;

/**
 * TPropertyValue class
 *
 * TPropertyValue is a utility class that provides static methods to convert component
 * property values to specific types.  It is commonly used in setter methods:
 * ```php
 * public function setFoo($value): void {
 *     $this->_foo = TPropertyValue::ensureBoolean($value);
 * }
 * ```
 *
 * **Conversion rules by type**
 *
 * | Type | Rule |
 * |---|---|
 * | `string` | `bool` → `'true'`/`'false'`; `TJavaScriptLiteral` passed through; `array` and object without `__toString()` → {@see TInvalidDataTypeException}; everything else via `(string)` cast |
 * | `bool` | `'true'` (case-insensitive) or numeric string `!= 0` (loose) → `true`; all else → `false` |
 * | `int` | `(int)` cast |
 * | `float` | `(float)` cast |
 * | `array` | String parsed as PHP array literal; non-string via `(array)` cast |
 * | `object` | `(object)` cast |
 * | `enum` | PHP `\BackedEnum` exact backing value or case-insensitive case name; {@see IEnumerable} case-insensitive constant name → value |
 *
 * **Constants**
 *
 * *PHP type-name strings* — used by {@see coerceToType} and {@see coerceForSetter}:
 *
 * |   Constant      |    Value     |
 * |-----------------|--------------|
 * | `TYPE_NULL`     | `'null'`     |
 * | `TYPE_BOOL`     | `'bool'`     |
 * | `TYPE_INT`      | `'int'`      |
 * | `TYPE_FLOAT`    | `'float'`    |
 * | `TYPE_STRING`   | `'string'`   |
 * | `TYPE_ARRAY`    | `'array'`    |
 * | `TYPE_ITERABLE` | `'iterable'` |
 * | `TYPE_OBJECT`   | `'object'`   |
 * | `TYPE_MIXED`    | `'mixed'`    |
 *
 * *Boolean string representations* — canonical values produced by {@see ensureString} and
 * recognized by {@see ensureBoolean}:
 *
 * |   Constant   |    Value  |
 * |--------------|-----------|
 * | `BOOL_TRUE`  | `'true'`  |
 * | `BOOL_FALSE` | `'false'` |
 *
 * *Color channel keys* — array keys accepted by {@see ensureHexColor}:
 *
 * |   Constant    |    Value  |
 * |---------------|-----------|
 * | `COLOR_RED`   | `'red'`   |
 * | `COLOR_GREEN` | `'green'` |
 * | `COLOR_BLUE`  | `'blue'`  |
 *
 * *Array parser flags* — composable bit flags for {@see ensureArray}:
 *
 * | Constant | Bit | Effect |
 * |---|---|---|
 * | `ARRAY_STRICT_GRAMMAR` | 0 | Restrict to `[...]` / `array(...)` — no bare `(...)`, no bare words, no legacy octal, no auto-wrap |
 * | `ARRAY_STRICT_GRAMMAR_ALLOW_BARE_PAREN` | 1 | Also accept Prado `(...)` form; requires `ARRAY_STRICT_GRAMMAR` |
 * | `ARRAY_STRICT_ERRORS` | 2 | Throw {@see TInvalidDataValueException} on parse failure instead of wrapping |
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 3.0
 */
class TPropertyValue
{
	/** PHP type name for `null`. @since 4.4.0 */
	public const TYPE_NULL = 'null';

	/** PHP type name for `bool`. @since 4.4.0 */
	public const TYPE_BOOL = 'bool';

	/** PHP type name for `int`. @since 4.4.0 */
	public const TYPE_INT = 'int';

	/** PHP type name for `float`. @since 4.4.0 */
	public const TYPE_FLOAT = 'float';

	/** PHP type name for `string`. @since 4.4.0 */
	public const TYPE_STRING = 'string';

	/** PHP type name for `array`. @since 4.4.0 */
	public const TYPE_ARRAY = 'array';

	/** PHP type name for `iterable`. @since 4.4.0 */
	public const TYPE_ITERABLE = 'iterable';

	/** PHP type name for `object`. @since 4.4.0 */
	public const TYPE_OBJECT = 'object';

	/** PHP type name for `mixed`. @since 4.4.0 */
	public const TYPE_MIXED = 'mixed';

	/** Array key / channel name for the red component in color arrays. @since 4.4.0 */
	public const COLOR_RED = 'red';

	/** Array key / channel name for the green component in color arrays. @since 4.4.0 */
	public const COLOR_GREEN = 'green';

	/** Array key / channel name for the blue component in color arrays. @since 4.4.0 */
	public const COLOR_BLUE = 'blue';

	/**
	 * The string representation of PHP `true` produced by {@see ensureString} and
	 * recognized (case-insensitively) by {@see ensureBoolean}.
	 * @since 4.4.0
	 */
	public const BOOL_TRUE = 'true';

	/**
	 * The string representation of PHP `false` produced by {@see ensureString} and
	 * recognized (case-insensitively) by {@see ensureBoolean}.
	 * @since 4.4.0
	 */
	public const BOOL_FALSE = 'false';

	/**
	 * The string representation of a PHP not-a-number float produced by {@see ensureString}
	 * and recognized (case-insensitively, after trimming) by {@see ensureFloat}.
	 * @since 4.4.0
	 */
	public const FLOAT_NAN = 'NAN';

	/**
	 * The string representation of PHP positive infinity produced by {@see ensureString}
	 * and recognized (case-insensitively, after trimming) by {@see ensureFloat}.
	 * @since 4.4.0
	 */
	public const FLOAT_INF = 'INF';

	/**
	 * The string representation of PHP negative infinity produced by {@see ensureString}
	 * and recognized (case-insensitively, after trimming) by {@see ensureFloat}.
	 * @since 4.4.0
	 */
	public const FLOAT_NEGATIVE_INF = '-INF';

	/**
	 * Flag for {@see ensureArray()} that has restricted the parser to PHP-literal grammar:
	 * `[...]` or `array(...)` only — no bare `(...)`, no unquoted strings, no legacy octal, no auto-wrap.
	 * The `ARRAY_*` flags occupy the low bits and the `FILTER_*` flags the bits
	 * above them, keeping the two families disjoint so that
	 * {@see ensureArrayOfType()} accepts both in one `$flags` value
	 * and forwards the `ARRAY_*` bits to its internal {@see ensureArray()} call.
	 * @since 4.4.0
	 */
	public const ARRAY_STRICT_GRAMMAR = (1 << 0);

	/**
	 * Flag for {@see ensureArray()} that has extended {@see ARRAY_STRICT_GRAMMAR} to also accept
	 * the Prado `(...)` bare-paren form alongside `[...]` and `array(...)`.  Has no effect without
	 * {@see ARRAY_STRICT_GRAMMAR}.
	 * @since 4.4.0
	 */
	public const ARRAY_STRICT_GRAMMAR_ALLOW_BARE_PAREN = (1 << 1);

	/**
	 * Flag for {@see ensureArray()} that has converted a parse failure from the silent
	 * single-element wrap into a thrown {@see TInvalidDataValueException}.
	 * @since 4.4.0
	 */
	public const ARRAY_STRICT_ERRORS = (1 << 2);

	/**
	 * Flag for {@see ensureArray()} that has accepted and dropped empty elements
	 * in an element list, so `'a, , b'` and `[1,, 2]` have parsed to two-element
	 * arrays instead of failing.  Leading and consecutive commas are tolerated
	 * at every nesting depth.  Useful for hand-typed CSV configuration values.
	 * @since 4.4.0
	 */
	public const ARRAY_SKIP_EMPTY = (1 << 3);

	/**
	 * Maximum nesting depth of an array literal parsed by {@see ensureArray()}.
	 * A deeper literal is a parse failure: it is wrapped as a single element, or
	 * throws with {@see ARRAY_STRICT_ERRORS}.  Subclasses may override it.
	 * @since 4.4.0
	 */
	public const ARRAY_MAX_DEPTH = 64;

	/**
	 * Bitmask of every `ARRAY_*` flag — the bits {@see ensureArrayOfType()}
	 * forwards to {@see ensureArray()}.
	 * @since 4.4.0
	 */
	public const ARRAY_FLAGS = self::ARRAY_STRICT_GRAMMAR
		| self::ARRAY_STRICT_GRAMMAR_ALLOW_BARE_PAREN
		| self::ARRAY_STRICT_ERRORS
		| self::ARRAY_SKIP_EMPTY;

	/**
	 * No-op bitmask (= `0`) — opt out of defaults in {@see ensureNullIf()}
	 * and {@see ensureArrayOfType()}.  The array form still coerces to
	 * `$type`; no other processing runs.
	 * @since 4.4.0
	 */
	public const FILTER_NONE = 0;

	/**
	 * String mutator flag — `trim()` array keys.  {@see ensureArrayOfType()}
	 * only; applied to string keys before they are written to the output array.
	 * Non-strings unaffected.
	 * @since 4.4.0
	 */
	public const FILTER_TRIM_KEY = (1 << 4);

	/**
	 * `trim()` string values.  Used by {@see ensureNullIf()} (pre-emptiness)
	 * and {@see ensureArrayOfType()} (pre-{@see FILTER_BLANK}).  Non-strings
	 * unaffected.
	 * @since 4.4.0
	 */
	public const FILTER_TRIM_VALUE = (1 << 5);

	/**
	 * Composite of {@see FILTER_TRIM_KEY} | {@see FILTER_TRIM_VALUE}.
	 * Trims both axes in {@see ensureArrayOfType()}; only `_VALUE` fires
	 * in {@see ensureNullIf()}.
	 * @since 4.4.0
	 */
	public const FILTER_TRIM = self::FILTER_TRIM_KEY
		| self::FILTER_TRIM_VALUE;

	/**
	 * `strtolower()` string array keys ({@see ensureArrayOfType()} only).
	 * Applied after {@see FILTER_TRIM_KEY}; useful for case-insensitive
	 * lookup indexes.  Integer keys unaffected.
	 * @since 4.4.0
	 */
	public const FILTER_LOWERCASE_KEY = (1 << 6);

	/**
	 * String mutator flag — `strtolower()` the value, applied after
	 * {@see FILTER_TRIM_VALUE}.  Used by {@see ensureNullIf()} and
	 * {@see ensureArrayOfType()}.  No effect on non-strings.
	 * @since 4.4.0
	 */
	public const FILTER_LOWERCASE_VALUE = (1 << 7);

	/**
	 * Composite of {@see FILTER_LOWERCASE_KEY} | {@see FILTER_LOWERCASE_VALUE}.
	 * Lowercases both axes in {@see ensureArrayOfType()}; only `_VALUE`
	 * fires in {@see ensureNullIf()}.
	 * @since 4.4.0
	 */
	public const FILTER_LOWERCASE = self::FILTER_LOWERCASE_KEY
		| self::FILTER_LOWERCASE_VALUE;

	/**
	 * Emptiness flag — matches `null`.  Used by {@see ensureNullIf()} (drops
	 * to `null`) and {@see ensureArrayOfType()} (drops the element).  In
	 * the array path the test is short-circuited before coercion runs.
	 * @since 4.4.0
	 */
	public const FILTER_NULL = (1 << 8);

	/**
	 * Emptiness flag — matches `false`.  In {@see ensureArrayOfType()}
	 * runs pre- AND post-coercion: catches literal `false` before it
	 * coerces to `0`/`''`, and catches a coerced `false` from TYPE_BOOL.
	 * @since 4.4.0
	 */
	public const FILTER_FALSE = (1 << 9);

	/**
	 * Emptiness flag — matches a string whose trimmed value is `''`.
	 * Catches both literal `''` and whitespace-only strings; non-string
	 * values bypass this check.
	 * @since 4.4.0
	 */
	public const FILTER_BLANK = (1 << 10);

	/**
	 * Renumbers integer keys `0..N-1` in enumeration order in
	 * {@see ensureArrayOfType()} (`array_merge()` convention).  Without
	 * it, integer keys stay literal and filter-induced gaps persist.
	 * No effect in {@see ensureNullIf()}.
	 * @since 4.4.0
	 */
	public const FILTER_COMPACT_KEY = (1 << 11);

	/**
	 * Composite of {@see FILTER_NULL} | {@see FILTER_FALSE} | {@see FILTER_BLANK}.
	 * Drops `null`, `false`, and blank/whitespace-only strings — the
	 * three values most often considered "empty" in normalization.
	 * @since 4.4.0
	 */
	public const FILTER_EMPTY = self::FILTER_NULL
		| self::FILTER_FALSE
		| self::FILTER_BLANK;

	/**
	 * Default flags for {@see ensureNullIf()} — trim and lowercase the
	 * value, then drop null / false / blank.  Suited for a single optional
	 * module attribute.
	 * @since 4.4.0
	 */
	public const DEFAULT_NULL_IF = self::FILTER_TRIM_VALUE
		| self::FILTER_LOWERCASE_VALUE
		| self::FILTER_EMPTY;

	/**
	 * Default flags for {@see ensureArrayOfType()} — trim and lowercase
	 * keys and values, drop null / false / blank entries, and compact
	 * integer keys to `0..N-1` so any filter-induced gaps close.  Suited
	 * for a module's role / option / attribute list.
	 * @since 4.4.0
	 */
	public const DEFAULT_ARRAY_OF_TYPE = self::FILTER_TRIM
		| self::FILTER_LOWERCASE
		| self::FILTER_EMPTY
		| self::FILTER_COMPACT_KEY;

	/**
	 * Default flags for parsing a configuration-supplied list via
	 * {@see ensureArrayOfType()}: {@see DEFAULT_ARRAY_OF_TYPE} plus
	 * {@see ARRAY_SKIP_EMPTY}, so hand-typed values tolerate empty elements
	 * (leading, doubled, or trailing commas) at parse time.  Use this for any
	 * property setter that accepts a comma list from XML/PHP configuration.
	 * @since 4.4.0
	 */
	public const CONFIG_ARRAY_OF_TYPE = self::DEFAULT_ARRAY_OF_TYPE
		| self::ARRAY_SKIP_EMPTY;

	/**
	 * Step-11 fallback order for {@see _coerceUnionType}: non-null union members are tried in this
	 * sequence — int → float → string → bool → aggregate/catch-all — so resolution is deterministic
	 * regardless of reflection order.  `null` is absent; step 1 handles it before any fallback.
	 * @var string[]
	 * @since 4.4.0
	 */
	private const TYPE_COERCE_ORDER = [
		self::TYPE_INT,
		self::TYPE_FLOAT,
		self::TYPE_STRING,
		self::TYPE_BOOL,
		self::TYPE_ARRAY,
		self::TYPE_ITERABLE,
		self::TYPE_OBJECT,
		self::TYPE_MIXED,
	];

	/**
	 * Converts a value to boolean type.
	 *
	 * Strings: `'true'` (case-insensitive) or a numeric string whose value is `!= 0` (loose
	 * comparison) returns `true`; everything else — including `'false'`, `'yes'`, `'no'`,
	 * `'on'`, `'off'`, `'0.0'`, `'0e0'` — returns `false`.
	 * Non-strings: PHP's `(bool)` cast is applied directly.
	 *
	 * ```php
	 * TPropertyValue::ensureBoolean('true');   // true (case-insensitive)
	 * TPropertyValue::ensureBoolean('TRUE');   // true
	 * TPropertyValue::ensureBoolean('1');      // true   (numeric != 0)
	 * TPropertyValue::ensureBoolean('false');  // false  (only 'true' recognized as string)
	 * TPropertyValue::ensureBoolean('yes');    // false
	 * TPropertyValue::ensureBoolean(0);        // false  (PHP (bool) cast)
	 * TPropertyValue::ensureBoolean([1, 2]);   // true   (non-empty array)
	 * ```
	 *
	 * @param mixed $value the value to be converted.
	 * @return bool
	 */
	public static function ensureBoolean($value): bool
	{
		if (is_string($value)) {
			return strcasecmp($value, static::BOOL_TRUE) === 0 || (is_numeric($value) && $value != 0);
		} else {
			return (bool) $value;
		}
	}

	/**
	 * Converts a value to string type.
	 *
	 * `bool` is converted to `'true'` or `'false'`.  A {@see TJavaScriptLiteral} is returned
	 * as-is (pass-through) because it carries an opaque JavaScript expression that must not
	 * be re-encoded; callers that consume it as a plain string rely on its `__toString` cast.
	 * An array and an object without `__toString()` have no string form and throw
	 * {@see TInvalidDataTypeException}, with PHP warnings reported or masked (`@`,
	 * `error_reporting`).  All other values are cast via `(string)`.
	 *
	 * ```php
	 * TPropertyValue::ensureString(true);     // 'true'   (not '1')
	 * TPropertyValue::ensureString(false);    // 'false'  (not '')
	 * TPropertyValue::ensureString(42);       // '42'
	 * TPropertyValue::ensureString(1.5);      // '1.5'
	 * TPropertyValue::ensureString(null);     // ''
	 * TPropertyValue::ensureString(new TJavaScriptLiteral('alert(1)')); // pass-through, not stringified
	 * TPropertyValue::ensureString($stringable);     // (string) $stringable, through __toString()
	 * TPropertyValue::ensureString(['a']);           // throws TInvalidDataTypeException
	 * TPropertyValue::ensureString(new \stdClass()); // throws TInvalidDataTypeException
	 * ```
	 *
	 * @param mixed $value the value to be converted.
	 * @throws TInvalidDataTypeException if the value is an array or an object without `__toString()`.
	 * @return string|\Stringable
	 */
	public static function ensureString($value): string|\Stringable
	{
		if (is_string($value)) {
			return $value;
		}
		if (is_bool($value)) {
			return $value ? static::BOOL_TRUE : static::BOOL_FALSE;
		}
		if ($value === null) {
			return '';
		}
		if (is_int($value)) {
			return (string) $value;
		}
		if (is_float($value)) {
			return is_nan($value) ? static::FLOAT_NAN : (string) $value;
		}
		if (TJavaScript::isJsLiteral($value)) {
			return $value;
		}
		if (!self::_hasStringForm($value)) {
			throw new TInvalidDataTypeException('propertyvalue_invalid_string_type', get_debug_type($value));
		}
		return (string) $value;
	}

	/**
	 * Returns whether a value has a string form.
	 * An array and an object without `__toString()` have none.
	 * @param mixed $value the value to test.
	 * @return bool `false` for an array or an object without `__toString()`.
	 * @since 4.4.0
	 */
	private static function _hasStringForm(mixed $value): bool
	{
		return !is_array($value) && (!is_object($value) || $value instanceof \Stringable);
	}

	/**
	 * Converts a value to integer type via PHP's `(int)` cast.
	 *
	 * ```php
	 * TPropertyValue::ensureInteger('42');    // 42
	 * TPropertyValue::ensureInteger('3.7');   // 3       (truncation)
	 * TPropertyValue::ensureInteger('abc');   // 0
	 * TPropertyValue::ensureInteger(true);    // 1
	 * TPropertyValue::ensureInteger(null);    // 0
	 * ```
	 *
	 * @param mixed $value the value to be converted.
	 * @return int
	 */
	public static function ensureInteger($value): int
	{
		return (int) $value;
	}

	/**
	 * Converts a value to float type via PHP's `(float)` cast.
	 *
	 * The `NAN`, `INF`, and `-INF` string forms produced by {@see ensureString} for the
	 * corresponding non-finite floats are recognized (case-insensitively, after trimming)
	 * and mapped back to those float values. PHP's `(float)` cast reads them as `0.0`, so
	 * this recognition is required to round-trip `ensureFloat(ensureString($x))`.
	 *
	 * ```php
	 * TPropertyValue::ensureFloat('1.5');     // 1.5
	 * TPropertyValue::ensureFloat('1e3');     // 1000.0
	 * TPropertyValue::ensureFloat('abc');     // 0.0
	 * TPropertyValue::ensureFloat(true);      // 1.0
	 * TPropertyValue::ensureFloat('NAN');     // NAN
	 * TPropertyValue::ensureFloat('INF');     // INF
	 * TPropertyValue::ensureFloat('-INF');    // -INF
	 * ```
	 *
	 * @param mixed $value the value to be converted.
	 * @return float
	 */
	public static function ensureFloat($value): float
	{
		if (is_string($value)) {
			$trimmed = trim($value);
			if (strcasecmp($trimmed, static::FLOAT_NAN) === 0) {
				return NAN;
			} elseif (strcasecmp($trimmed, static::FLOAT_INF) === 0) {
				return INF;
			} elseif (strcasecmp($trimmed, static::FLOAT_NEGATIVE_INF) === 0) {
				return -INF;
			}
		}
		return (float) $value;
	}

	/**
	 * Converts a value to object type via PHP's `(object)` cast.
	 *
	 * ```php
	 * TPropertyValue::ensureObject(['a' => 1, 'b' => 2]); // stdClass { a: 1, b: 2 }
	 * TPropertyValue::ensureObject('hello');               // stdClass { scalar: 'hello' }
	 * TPropertyValue::ensureObject($existingObj);          // pass-through
	 * ```
	 *
	 * @param mixed $value the value to be converted.
	 * @return object
	 */
	public static function ensureObject($value): object
	{
		return (object) $value;
	}

	/**
	 * Converts the value to `null` if the given value is empty (per PHP `empty()`).
	 *
	 * ```php
	 * TPropertyValue::ensureNullIfEmpty('');        // null
	 * TPropertyValue::ensureNullIfEmpty('0');       // null   (PHP empty() drops '0')
	 * TPropertyValue::ensureNullIfEmpty(0);         // null
	 * TPropertyValue::ensureNullIfEmpty([]);        // null
	 * TPropertyValue::ensureNullIfEmpty(false);     // null
	 * TPropertyValue::ensureNullIfEmpty('hello');   // 'hello'
	 * TPropertyValue::ensureNullIfEmpty(42);        // 42
	 * ```
	 *
	 * @param mixed $value value to be converted
	 * @return mixed input or NULL if input is empty
	 */
	public static function ensureNullIfEmpty($value): mixed
	{
		return empty($value) ? null : $value;
	}

	/**
	 * Converts the value to `null` when it matches any of the selected
	 * emptiness flags; otherwise returns the value unchanged.
	 *
	 * Stricter and more selective than {@see ensureNullIfEmpty()}, which
	 * fires for every value PHP `empty()` considers empty (including `0`,
	 * `'0'`, `[]`).  This method only tests for the three specific shapes
	 * the {@see FILTER_NULL}, {@see FILTER_FALSE}, {@see FILTER_BLANK} flags
	 * select; `0` and `'0'` survive unless the caller pairs them with a
	 * preliminary coercion.
	 *
	 * ```php
	 * // Defaults: DEFAULT_NULL_IF — trim + lowercase, then drop null / false / blank.
	 * TPropertyValue::ensureNullIf('');         // null
	 * TPropertyValue::ensureNullIf('   ');      // null  (whitespace-only)
	 * TPropertyValue::ensureNullIf(null);       // null
	 * TPropertyValue::ensureNullIf(false);      // null
	 * TPropertyValue::ensureNullIf(0);          // 0     (not selected by FILTER_EMPTY)
	 * TPropertyValue::ensureNullIf('0');        // '0'   (not blank)
	 * TPropertyValue::ensureNullIf('hello');    // 'hello'
	 * TPropertyValue::ensureNullIf('  HELLO  ');// 'hello' (trim + lowercase)
	 *
	 * // Selective: nulls only.
	 * TPropertyValue::ensureNullIf(false, TPropertyValue::FILTER_NULL);  // false and '' (kept)
	 *
	 * // Selective: false only.
	 * TPropertyValue::ensureNullIf(false, TPropertyValue::FILTER_FALSE);  // null and '' (kept)
	 *
	 * // Selective: blanks only (catches '' and whitespace).
	 * TPropertyValue::ensureNullIf(null,  TPropertyValue::FILTER_BLANK); // null kept as null
	 * TPropertyValue::ensureNullIf('  ',  TPropertyValue::FILTER_BLANK); // null
	 *
	 * // String mutators: applied before the emptiness checks; the mutated
	 * // form is returned when the value survives.
	 * TPropertyValue::ensureNullIf(' Hi ', TPropertyValue::FILTER_TRIM);                          // 'Hi'
	 * TPropertyValue::ensureNullIf('HELLO', TPropertyValue::FILTER_LOWERCASE);                    // 'hello'
	 * TPropertyValue::ensureNullIf(' HELLO ', TPropertyValue::FILTER_TRIM | TPropertyValue::FILTER_LOWERCASE); // 'hello'
	 * TPropertyValue::ensureNullIf(' ', TPropertyValue::FILTER_TRIM | TPropertyValue::FILTER_BLANK);     // null
	 * ```
	 *
	 * Pipeline (in execution order):
	 *
	 * 1. {@see FILTER_NULL}  — short-circuit drop when `$value === null`.
	 * 2. {@see FILTER_FALSE} — short-circuit drop when `$value === false`.
	 * 3. String processing (only when `$value` is a string):
	 *    a. {@see FILTER_TRIM_VALUE}      → `trim()` the value.
	 *    b. {@see FILTER_BLANK}           → drop when the (possibly-trimmed)
	 *       value is `''` (or whitespace-only when TRIM was not set).
	 *    c. {@see FILTER_LOWERCASE_VALUE} → `strtolower()` the surviving value.
	 *
	 * Blank runs between trim and lowercase because lowercase does not
	 * affect emptiness; the order saves a `strtolower()` call on values
	 * that get dropped.
	 *
	 * Key-axis flags are accepted for symmetry with {@see ensureArrayOfType()}
	 * but have no effect — ensureNullIf operates on a single value with no
	 * key.  The unprefixed composites still fire because they include the
	 * `_VALUE` bit:
	 *
	 * - `FILTER_TRIM_KEY`        → no effect.
	 * - `FILTER_LOWERCASE_KEY`   → no effect.
	 * - `FILTER_TRIM`            → fires via its `_VALUE` bit only.
	 * - `FILTER_LOWERCASE`       → fires via its `_VALUE` bit only.
	 *
	 * @param mixed $value the value to test.
	 * @param int $flags any combination of {@see FILTER_TRIM_VALUE},
	 *   {@see FILTER_LOWERCASE_VALUE}, {@see FILTER_NULL}, {@see FILTER_FALSE},
	 *   {@see FILTER_BLANK}, {@see FILTER_EMPTY} combined with `|`.  The
	 *   composites {@see FILTER_TRIM} and {@see FILTER_LOWERCASE} also work
	 *   (their `_VALUE` bit fires; their `_KEY` bit is inert here).  Defaults
	 *   to {@see DEFAULT_NULL_IF} (trim + lowercase the value, drop empties).
	 * @return mixed the (possibly-mutated) value, or `null` when it matches one
	 *   of the selected emptiness flags.
	 * @since 4.4.0
	 */
	public static function ensureNullIf(mixed $value, int $flags = self::DEFAULT_NULL_IF): mixed
	{
		if (($flags & static::FILTER_NULL) !== 0 && $value === null) {
			return null;
		}
		if (($flags & static::FILTER_FALSE) !== 0 && $value === false) {
			return null;
		}
		if (is_string($value)) {
			if (($flags & static::FILTER_TRIM_VALUE) !== 0) {
				$value = trim($value);
				if (($flags & static::FILTER_BLANK) !== 0 && $value === '') {
					return null;
				}
			} elseif (($flags & static::FILTER_BLANK) !== 0 && trim($value) === '') {
				return null;
			}
			if (($flags & static::FILTER_LOWERCASE_VALUE) !== 0) {
				$value = strtolower($value);
			}
		}
		return $value;
	}

	/**
	 * Converts the value to a web "#RRGGBB" hex color.
	 * The value[s] could be as an A) Web Color or # Hex Color string, or B) as a color
	 * encoded integer, eg 0x00RRGGBB, C) a triple ($value [red], $green, $blue), or D)
	 * an array of red, green, and blue, and index 0, 1, 2 or 'red', 'green', 'blue'.
	 * In instance (A), $green is treated as a boolean flag for whether to convert
	 * any web colors to their # hex color.  When red, green, or blue colors are specified
	 * they are assumed to be bound [0...255], inclusive.
	 *
	 * ```php
	 * // A — hex / web color string
	 * TPropertyValue::ensureHexColor('#3366ff');                  // '#3366FF'
	 * TPropertyValue::ensureHexColor('DeepSkyBlue');              // '#00BFFF'
	 *
	 * // B — 0x00RRGGBB encoded int
	 * TPropertyValue::ensureHexColor(0x336699);                   // '#336699'
	 *
	 * // C — (red, green, blue) triple
	 * TPropertyValue::ensureHexColor(51, 102, 255);               // '#3366FF'
	 *
	 * // D — array, numeric or named keys
	 * TPropertyValue::ensureHexColor([51, 102, 255]);             // '#3366FF'
	 * TPropertyValue::ensureHexColor(['red' => 51, 'green' => 102, 'blue' => 255]);
	 *
	 * // Values are clamped to 0..255
	 * TPropertyValue::ensureHexColor(-5, 999, 100);               // '#00FF64'
	 * ```
	 *
	 * @param null|array|float|int|string $value String Web Color name or Hex Color (eg. '#336699'),
	 *   array of [$r, $g, $b] or ['red' => $red, 'green' => $green, 'blue' => $blue], or
	 *   int color (0x00RRGGBB [$blue is null]), or int red [0..255] when $blue is not null.
	 * @param bool|float|int $green When $blue !== null, $green is an int color; otherwise it's
	 *   the flag to allow converting Web Color names to their web colors. Default true,
	 *   to allow web colors to translate into their # hex color.
	 * @param null|float|int $blue The blue color. Default null for (A) or (B)
	 * @return string The valid # hex color.
	 * @since 4.3.0
	 */
	public static function ensureHexColor(array|float|int|null|string $value, bool|float|int $green = true, float|int|null $blue = null): string
	{
		if (is_array($value)) {
			$blue = array_key_exists(static::COLOR_BLUE, $value) ? $value[static::COLOR_BLUE] : (array_key_exists(2, $value) ? $value[2] : null);
			$green = array_key_exists(static::COLOR_GREEN, $value) ? $value[static::COLOR_GREEN] : (array_key_exists(1, $value) ? $value[1] : true);
			$value = array_key_exists(static::COLOR_RED, $value) ? $value[static::COLOR_RED] : (array_key_exists(0, $value) ? $value[0] : null);
		}
		if (is_numeric($value)) {
			$value = (int) $value;
			if ($blue === null) {
				$blue = $value & 0xFF;
				$green = ($value >> 8) & 0xFF;
				$value = ($value >> 16) & 0xFF;
			} else {
				$green = (int) $green;
				$blue = (int) $blue;
			}
			return '#' . strtoupper(
				str_pad(dechex(max(0, min($value, 255))), 2, '0', STR_PAD_LEFT) .
						 str_pad(dechex(max(0, min($green, 255))), 2, '0', STR_PAD_LEFT) .
						 str_pad(dechex(max(0, min($blue, 255))), 2, '0', STR_PAD_LEFT)
			);
		}
		$value = static::ensureString($value);
		$len = strlen($value);
		if ($green && $len > 0 && $value[0] !== '#') {
			$hex = TWebColor::valueOfConstant($value, false);
			if ($hex !== null) {
				$value = $hex;
				$len = strlen($value);
			}
		}
		if ($len === 0 || $value[0] !== '#' || ($len !== 4 && $len !== 7) || !preg_match('/^#[0-9a-fA-F]{3}(?:[0-9a-fA-F]{3})?$/', $value)) {
			throw new TInvalidDataValueException('propertyvalue_invalid_hex_color', $value);
		}
		if ($len === 4) {
			$value = preg_replace('/^#(.)(.)(.)$/', '#${1}${1}${2}${2}${3}${3}', $value);
		}
		return strtoupper($value);
	}

	// =========================================================================
	// ensureEnum() + ensureEnumValue() + Helpers
	// =========================================================================

	/**
	 * Validates a value against a class's declared constants (case-insensitive)
	 * or against a list of permitted values, returning the canonical constant
	 * name on a class match or the matching extras element otherwise.  Companion
	 * to {@see ensureEnumValue()} which performs the name → value translation
	 * step instead.
	 *
	 * Three call shapes share the one method:
	 *
	 * - **Class** — `ensureEnum($v, MyEnum::class)`.  Any casing of a constant
	 *   name resolves to the canonical name (`'alpha'` → `'Alpha'` for
	 *   `const Alpha = 'a'`).  PHP enums flow through the same path since
	 *   their cases are class constants; an enum instance passed as `$v` is
	 *   unwrapped to its `->name`.
	 * - **Class + extras** — `ensureEnum($v, MyEnum::class, 'Auto', null)`
	 *   or `ensureEnum($v, MyEnum::class, ['Auto', null, 'Custom' => 'x'])`.
	 *   Additional permitted values consulted after the class lookup misses;
	 *   passed either variadically or as a single array.  Entry semantics
	 *   match {@see ensureEnumValue()} (see {@see _matchEnumExtra()}): string
	 *   keys are case-insensitive aliases that return the canonical key as
	 *   the name; int-keyed strings are case-insensitive names that return
	 *   themselves; int-keyed non-strings (`null`, `false`, `0`, …) are
	 *   strict-equality sentinels.
	 * - **Value list** (no class) — `ensureEnum($v, ['a', 'b'])` or
	 *   `ensureEnum($v, 'a', 'b', 'c')`.  Triggered when `$enums` is an
	 *   array, or a string that doesn't resolve to a reflectable class.
	 *   Strict-equality membership check; matching element returned
	 *   unchanged.
	 *
	 * `$enums` also accepts an instance whose class is used.  The reflection
	 * cache is shared across calls.
	 *
	 * ```php
	 * // Class form — canonical NAME returned (any casing accepted).
	 * TPropertyValue::ensureEnum('alpha', MyEnum::class);   // 'Alpha'
	 * TPropertyValue::ensureEnum(MyEnum::Beta, MyEnum::class); // 'Beta' (instance → name)
	 *
	 * // Class + extras — sentinel pass-through after class miss.
	 * TPropertyValue::ensureEnum(null, MyEnum::class, null, false);   // null
	 * TPropertyValue::ensureEnum('Auto', MyEnum::class, ['Auto']);    // 'Auto'
	 *
	 * // Value list — strict-equality membership.
	 * TPropertyValue::ensureEnum('b', ['a', 'b', 'c']);     // 'b'
	 * TPropertyValue::ensureEnum('b', 'a', 'b', 'c');       // 'b'
	 * ```
	 *
	 * @param mixed $value the value to be validated.
	 * @param mixed $enums class name, instance, array of values, or first
	 *   element of a value list.
	 * @param mixed ...$extras additional permitted values (class form only);
	 *   variadic or a single array; shared semantics with `ensureEnumValue`.
	 * @throws TInvalidDataValueException when no class constant, extra, or
	 *   list element matches.
	 * @return mixed canonical constant name (class form), or the matching
	 *   extra / list element (other forms).
	 */
	public static function ensureEnum($value, $enums, mixed ...$extras): mixed
	{
		// Normalize extras: accept either variadic args or a single array.
		if (count($extras) === 1 && is_array($extras[0])) {
			$extras = $extras[0];
		}
		$className = null;
		$ref = null;
		if (is_object($enums)) {
			$className = $enums::class;
			$ref = TComponentReflection::getReflectionClassByType($className);
		} elseif (is_string($enums)) {
			$ref = TComponentReflection::getReflectionClassByType($enums);
			if ($ref !== null) {
				$className = $enums;
			}
		}

		if ($className !== null) {
			// Enum instance pass-through: unwrap to the case's canonical name.
			if ($value instanceof \UnitEnum && $value instanceof $className) {
				return $value->name;
			}
			if (is_string($value)) {
				// Fast path — exact case match.
				if ($ref->hasConstant($value)) {
					return $value;
				}
				// Slow path — case-insensitive enumeration; returns the
				// canonical name so any-casing input normalizes.
				foreach ($ref->getConstants() as $name => $_) {
					if (strcasecmp($name, $value) === 0) {
						return $name;
					}
				}
			}
			// Extras — unified matcher; canonical name returned on match.
			if ($extras !== []) {
				[$ok, $result] = self::_matchEnumExtra($value, $extras, true);
				if ($ok) {
					return $result;
				}
			}
			$labels = implode(' | ', array_keys($ref->getConstants()));
			if ($extras !== []) {
				$labels .= ($labels !== '' ? ' | ' : '') . self::_formatEnumExtrasLabel($extras);
			}
			$errVal = is_scalar($value) || $value === null ? $value : get_debug_type($value);
			throw new TInvalidDataValueException('propertyvalue_enumvalue_invalid', $errVal, $labels);
		}

		// Array / variadic form
		if (!is_array($enums)) {
			$enums = func_get_args();
			array_shift($enums);
		}
		if (in_array($value, $enums, true)) {
			return $value;
		}
		throw new TInvalidDataValueException(
			'propertyvalue_enumvalue_invalid',
			$value,
			implode(' | ', $enums)
		);
	}

	/**
	 * Resolves a constant name (case-insensitive) on a class to its constant
	 * VALUE.  Companion to {@see ensureEnum()} which returns the canonical
	 * name; this method performs the name → value translation step.  For
	 * `const Alpha = 'a'`, any casing of `'Alpha'` resolves to `'a'`.
	 *
	 * A class constant whose value is a `BackedEnum` case is unwrapped to
	 * that case's `->value`; a non-backed `UnitEnum` case is returned as
	 * the case object (no backing value exists); other constant values are
	 * returned as-is.  An enum instance passed as `$value` is unwrapped the
	 * same way.
	 *
	 * `$extras` is an optional array consulted after the class lookup misses;
	 * it shares the unified semantics described in {@see _matchEnumExtra()} and
	 * accepts the same mixed shape as {@see ensureEnum()}'s extras:
	 *
	 * - **String key** (`'Auto' => 'auto'`) — case-insensitive alias map; the
	 *   key matches a string `$value` and the mapped value is returned.
	 * - **Int-keyed string** (`'Auto'`) — case-insensitive name; the string
	 *   is its own value and is returned on match.
	 * - **Int-keyed non-string** (`null`, `false`, …) — strict-equality
	 *   sentinel; the value is returned on match.
	 *
	 * Like {@see ensureEnum()}'s extras, the entries are passed either
	 * variadically or as a single array; a lone array argument is unwrapped to
	 * the extras list.
	 *
	 * ```php
	 * // Class constant — case-insensitive name → declared VALUE.
	 * TPropertyValue::ensureEnumValue('alpha', MyEnum::class);    // 'a'  (for const Alpha = 'a')
	 * TPropertyValue::ensureEnumValue(MyEnum::Beta, MyEnum::class); // 'b' (instance → value)
	 *
	 * // String-keyed extras — alias map.
	 * TPropertyValue::ensureEnumValue('auto', MyEnum::class, ['Auto' => 0]); // 0
	 *
	 * // Int-keyed extras — strict-equality sentinel list (variadic or array).
	 * TPropertyValue::ensureEnumValue(null, MyEnum::class, null, false);    // null
	 * TPropertyValue::ensureEnumValue(null, MyEnum::class, [null, false]);  // null
	 * ```
	 *
	 * @param mixed $value constant name to look up (case-insensitive), an
	 *   enum instance of `$enums` to unwrap, or a sentinel covered by an
	 *   int-keyed extras entry.
	 * @param object|string $enums class name or instance whose class
	 *   provides the constant table.
	 * @param mixed ...$extras mixed alias map / sentinel list of additional
	 *   virtual constants; variadic or a single array, sharing the shape and
	 *   semantics of {@see ensureEnum()}'s extras.
	 * @throws TInvalidDataValueException when no class constant nor extras
	 *   key matches.
	 * @return mixed BackedEnum backing value, non-backed UnitEnum case, raw
	 *   constant value, or the matching extras value.
	 * @since 4.4.0
	 */
	public static function ensureEnumValue(mixed $value, string|object $enums, mixed ...$extras): mixed
	{
		// Normalize extras: accept either variadic args or a single array.
		if (count($extras) === 1 && is_array($extras[0])) {
			$extras = $extras[0];
		}
		$className = is_object($enums) ? $enums::class : $enums;
		// Enum instance pass-through.
		if ($value instanceof \UnitEnum && $value instanceof $className) {
			return $value instanceof \BackedEnum ? $value->value : $value;
		}
		$ref = TComponentReflection::getReflectionClassByType($className);
		if ($ref !== null && is_string($value)) {
			// Fast path — exact case match via ReflectionClass.
			if ($ref->hasConstant($value)) {
				$c = $ref->getConstant($value);
				return $c instanceof \BackedEnum ? $c->value : $c;
			}
			// Slow path — case-insensitive enumeration.
			foreach ($ref->getConstants() as $name => $constValue) {
				if (strcasecmp($name, $value) === 0) {
					return $constValue instanceof \BackedEnum ? $constValue->value : $constValue;
				}
			}
		}
		// Extras — unified matcher; mapped value returned on match.
		if ($extras !== []) {
			[$ok, $result] = self::_matchEnumExtra($value, $extras, false);
			if ($ok) {
				return $result;
			}
		}
		$labels = $ref !== null ? implode(' | ', array_keys($ref->getConstants())) : '';
		if ($extras !== []) {
			$labels .= ($labels !== '' ? ' | ' : '') . self::_formatEnumExtrasLabel($extras);
		}
		$errVal = is_scalar($value) || $value === null ? $value : get_debug_type($value);
		throw new TInvalidDataValueException('propertyvalue_enumvalue_invalid', $errVal, $labels);
	}

	/**
	 * Walks the unified `$extras` array on behalf of {@see ensureEnum()} and
	 * {@see ensureEnumValue()}.  Both methods accept the same extras shape and
	 * the same matching rules; only the return value differs:
	 *
	 * - **String key** (`'Alias' => 'mapped'`) — case-insensitive match on the
	 *   KEY against a string `$value`.  Returns the key when `$returnKey` is
	 *   true (canonical name for `ensureEnum`); returns the mapped value
	 *   otherwise (for `ensureEnumValue`).
	 * - **Int-keyed string** (`'Auto'`) — the string is both name and value;
	 *   case-insensitive match returns the string itself for both methods.
	 * - **Int-keyed non-string** (`null`, `false`, `0`, `-1`, …) — strict
	 *   equality sentinel; the matched value is returned by both methods.
	 *
	 * @since 4.4.0
	 * @param mixed $value
	 * @param array $extras
	 * @param bool $returnKey
	 * @return array{0: bool, 1: mixed} `[matched, result]` — `matched` is
	 *   false when nothing in `$extras` satisfies `$value`.
	 */
	private static function _matchEnumExtra(mixed $value, array $extras, bool $returnKey): array
	{
		foreach ($extras as $key => $extraValue) {
			if (is_string($key)) {
				if (is_string($value) && strcasecmp($key, $value) === 0) {
					return [true, $returnKey ? $key : $extraValue];
				}
			} elseif (is_string($extraValue)) {
				if (is_string($value) && strcasecmp($extraValue, $value) === 0) {
					return [true, $extraValue];
				}
			} elseif ($extraValue === $value) {
				return [true, $extraValue];
			}
		}
		return [false, null];
	}

	/**
	 * Formats `$extras` as a `|`-separated label list for error messages.
	 * Mirrors {@see _matchEnumExtra()}'s entry semantics: string-keyed
	 * entries surface as their key, int-keyed strings as the string itself,
	 * and int-keyed non-strings as their `var_export` form.
	 *
	 * @since 4.4.0
	 * @param array $extras
	 */
	private static function _formatEnumExtrasLabel(array $extras): string
	{
		$labels = [];
		foreach ($extras as $key => $extraValue) {
			if (is_string($key)) {
				$labels[] = $key;
			} elseif (is_string($extraValue)) {
				$labels[] = $extraValue;
			} else {
				$labels[] = var_export($extraValue, true);
			}
		}
		return implode(' | ', $labels);
	}

	// =========================================================================
	// ensureArray() + Helpers
	// =========================================================================

	/**
	 * Converts a value to an array, parsing strings as PHP-style array literals.
	 *
	 * Non-string values are cast via PHP's `(array)` coercion.  String values
	 * are parsed as PHP array literals.  Three flag bits control the behavior:
	 *
	 * - {@see ARRAY_STRICT_GRAMMAR} — restricts the parser to the PHP-literal
	 *   grammar (`[...]` short syntax or `array(...)` keyword form, no bare
	 *   `(...)` array, no bare-word strings, no legacy octal, no auto-wrap
	 *   of unbracketed input).
	 * - {@see ARRAY_STRICT_ERRORS} — converts the silent single-element
	 *   fallback into a thrown {@see TInvalidDataValueException}.  Composable
	 *   with the grammar flag.
	 * - {@see ARRAY_SKIP_EMPTY} — accepts and drops empty elements, so
	 *   `'a, , b'` parses to `['a', 'b']` instead of falling back to a
	 *   single-element wrap.  Composable with both flags above.
	 *
	 * With `$flags === 0` (the default) the loose grammar applies: a trimmed
	 * string that begins with `(` or `[` is parsed in place; anything else is
	 * re-parsed as if wrapped in `(...)`, so bare element lists like
	 * `red, green, blue` resolve to `['red', 'green', 'blue']`.  Loose grammar
	 * accepts PHP-style integers (decimal, hex `0xFF`, binary `0b101`, modern
	 * octal `0o17`, with optional underscore separators; PHP 7's leading-zero
	 * octal form is dropped, so `017` reads as decimal 17), floats (`1.5`,
	 * `.5`, `1e10`, `1_000.5_5`), single- or double-quoted strings with the
	 * common backslash escapes, the keywords `true`/`false`/`null`
	 * (case-insensitive), unquoted bare-word strings, and nested arrays in
	 * `(...)`, `[...]`, or `array(...)` form freely mixed.  Each element
	 * supports an optional `key => ` prefix (int or string literal); a
	 * trailing comma is accepted.  The bare-word rule supports template-
	 * attribute conventions like
	 * `<com:TControl colors="red, green, blue"/>`.
	 *
	 * The parser is regex-driven — no `eval()` — and the empty string always
	 * returns the empty array.  A literal nested deeper than {@see ARRAY_MAX_DEPTH}
	 * does not parse.
	 *
	 * ```php
	 * // Loose grammar (default) — bare element lists auto-wrap.
	 * TPropertyValue::ensureArray('red, green, blue');   // ['red', 'green', 'blue']
	 * TPropertyValue::ensureArray('[1, 2, 3]');          // [1, 2, 3]
	 * TPropertyValue::ensureArray('(a, b => 2)');        // ['a', 'b' => 2]
	 * TPropertyValue::ensureArray('1_000.5');            // [1000.5]
	 * TPropertyValue::ensureArray('');                   // []
	 *
	 * // Native array — pass-through via (array) cast.
	 * TPropertyValue::ensureArray(['x' => 1]);           // ['x' => 1]
	 *
	 * // Strict grammar — bracketed literals only, no auto-wrap.
	 * $strict = TPropertyValue::ARRAY_STRICT_GRAMMAR;
	 * TPropertyValue::ensureArray('[1, 2]', $strict);    // [1, 2]
	 * TPropertyValue::ensureArray('1, 2', $strict);      // ['1, 2'] (silent fallback)
	 *
	 * // Strict + errors — silent fallback becomes an exception.
	 * TPropertyValue::ensureArray('1, 2', $strict | TPropertyValue::ARRAY_STRICT_ERRORS);
	 * // throws TInvalidDataValueException
	 * ```
	 *
	 * @param mixed $value the value to be converted.
	 * @param int $flags zero or more of {@see ARRAY_STRICT_GRAMMAR},
	 *   {@see ARRAY_STRICT_ERRORS}, {@see ARRAY_SKIP_EMPTY} combined with `|`.
	 *   Defaults to `0` (loose grammar, silent fallback, empty elements rejected).
	 * @throws TInvalidDataValueException when {@see ARRAY_STRICT_ERRORS} is
	 *   set and the input does not parse or nests deeper than {@see ARRAY_MAX_DEPTH}.
	 * @return array
	 */
	public static function ensureArray($value, int $flags = 0): array
	{
		if (!is_string($value)) {
			return (array) $value;
		}
		$value = trim($value);
		$len = strlen($value);
		if ($len === 0) {
			return [];
		}
		$strict = ($flags & static::ARRAY_STRICT_GRAMMAR) !== 0;
		$allowBareParen = $strict && ($flags & static::ARRAY_STRICT_GRAMMAR_ALLOW_BARE_PAREN) !== 0;
		$skipEmpty = ($flags & static::ARRAY_SKIP_EMPTY) !== 0;
		$strictErrors = ($flags & static::ARRAY_STRICT_ERRORS) !== 0;
		try {
			$parsed = self::_parseArrayLiteral($value, $strict, $allowBareParen, $skipEmpty);
			if ($parsed === null && !$strict) {
				$parsed = self::_parseArrayLiteral('(' . $value . ')', false, false, $skipEmpty);
			}
		} catch (TInvalidDataValueException $e) {
			if ($strictErrors) {
				throw $e;
			}
			return [$value];
		}
		if ($parsed !== null) {
			return $parsed;
		}
		if ($strictErrors) {
			throw new TInvalidDataValueException('propertyvalue_invalid_array_literal', $value);
		}
		return [$value];
	}

	/**
	 * Normalizes a value into an array whose elements are coerced to the
	 * specified type, with optional per-element transforms and filters.
	 *
	 * Input flows through {@see ensureArray()} (CSV string, `[a,b,c]`
	 * literal, and native array all resolve to the same flat list); any
	 * `ARRAY_*` bits in `$flags` ({@see ARRAY_STRICT_GRAMMAR},
	 * {@see ARRAY_STRICT_ERRORS}, {@see ARRAY_SKIP_EMPTY}, …) are forwarded
	 * to that call, so one `$flags` value controls both the parse and the
	 * element pipeline.  Each element is then coerced to `$type`:
	 *
	 * - Built-in `TYPE_*` constants (`'string'`, `'int'`, `'float'`, `'bool'`,
	 *   `'array'`, `'object'`) delegate to the matching `ensure*` helper.
	 * - `'mixed'` and `'null'` pass through unchanged.
	 * - Any other value is treated as a class name and coerced via
	 *   {@see _coerceToClass()} (BackedEnum, IEnumerable, ICoercible, …).
	 *
	 * Flag effects:
	 *
	 * 1. Key mutators (apply to string keys only).
	 *    - `FILTER_TRIM_KEY`        → `trim()` the key.
	 *    - `FILTER_LOWERCASE_KEY`   → `strtolower()` the key.
	 * 2. Value mutators (apply to string items only).
	 *    - `FILTER_TRIM_VALUE`      → `trim()` the item.
	 *    - `FILTER_LOWERCASE_VALUE` → `strtolower()` the item.
	 * 3. Emptiness filters (drop the entry).
	 *    - `FILTER_NULL`  → item is `null`.
	 *    - `FILTER_FALSE` → item is `false`.
	 *    - `FILTER_BLANK` → string item whose `trim()` is `''`.
	 * 4. Integer-key compaction.
	 *    - `FILTER_COMPACT_KEY` → renumber integer keys `0..N-1` in
	 *      enumeration order (`array_merge()` convention).
	 *
	 * Composites:
	 *
	 * - {@see FILTER_EMPTY}     = `FILTER_NULL | FILTER_FALSE | FILTER_BLANK`.
	 * - {@see FILTER_TRIM}      = `FILTER_TRIM_KEY | FILTER_TRIM_VALUE`.
	 * - {@see FILTER_LOWERCASE} = `FILTER_LOWERCASE_KEY | FILTER_LOWERCASE_VALUE`.
	 *
	 * See the detailed pipeline below for the exact execution order
	 * (pre-coerce, coerce, post-coerce, mutators, filters, key write).
	 *
	 * The pipeline runs in fixed order:
	 *
	 * 1. {@see FILTER_NULL}            — drops `null` items before coercion.
	 *    A post-coercion pass is unnecessary because typed coercion turns
	 *    `null` into `''` / `0` / `false`.
	 * 2. {@see FILTER_FALSE} (pre)     — drops literal `false` items before
	 *    coercion.  Catches `false` before `TYPE_INT` turns it into `0`
	 *    or `TYPE_STRING` turns it into `''`.
	 * 3. String processing (pre, when `$item` is a string):
	 *    {@see FILTER_TRIM_VALUE}, {@see FILTER_LOWERCASE_VALUE},
	 *    {@see FILTER_BLANK}.  Trim and lowercase in that order, then
	 *    drop if the result trims to `''`.  Short-circuits blanks before
	 *    coercion runs (e.g. `'   '` never reaches `ensureInteger`).
	 * 4. *(coercion to `$type`)*
	 * 5. {@see FILTER_FALSE} (post)    — drops items that coerced to `false`,
	 *    such as `'false'` / `0` under `TYPE_BOOL`.
	 * 6. String processing (post, when `$item` is a string AND step 3 did
	 *    not run).  Same trim / lowercase / blank-filter logic as step 3,
	 *    gated so it only runs when coercion newly produced a string
	 *    (e.g. `null` → `''` under `TYPE_STRING`).
	 * 7. {@see FILTER_TRIM_KEY}        — `trim()` string keys.
	 * 8. {@see FILTER_LOWERCASE_KEY}   — `strtolower()` string keys.
	 * 9. Write to output: `$out[$key]` for string keys and (by default)
	 *    integer keys; `$out[]` for integer keys when {@see FILTER_COMPACT_KEY}
	 *    is set.
	 *
	 *
	 * Key handling:
	 *
	 * - String keys flow through the `_KEY` mutators (steps 8-9) before
	 *   being written to the output array.
	 * - Integer keys bypass the `_KEY` mutators.  By default they
	 *   preserve their literal value, so sparse input keys stay sparse
	 *   and dropped entries leave gaps.  With {@see FILTER_COMPACT_KEY}
	 *   they renumber in place via `$out[]` (PHP `array_merge()` convention).
	 * - Mixed inputs keep associative entries at their enumerated
	 *   position; integer entries either preserve their literal key
	 *   (no `FILTER_COMPACT_KEY`) or renumber alongside string keys
	 *   in enumeration order (with `FILTER_COMPACT_KEY`).
	 * - A numeric-string key (`'5'`) is auto-cast to `int` by PHP at
	 *   assignment time, so it follows the integer-key rules above.
	 *
	 * ```php
	 * // Default flags: DEFAULT_ARRAY_OF_TYPE — trim + lowercase + filter empty
	 * // + compact integer keys.
	 * TPropertyValue::ensureArrayOfType('Reader, , User', TPropertyValue::TYPE_STRING);
	 * // ['reader', 'user']
	 *
	 * // String + trim + lowercase + filter blank.
	 * TPropertyValue::ensureArrayOfType(
	 *     ['  Admin ', '', '  EDITOR '],
	 *     TPropertyValue::TYPE_STRING,
	 *     TPropertyValue::FILTER_TRIM | TPropertyValue::FILTER_LOWERCASE | TPropertyValue::FILTER_BLANK,
	 * );  // ['admin', 'editor']
	 *
	 * // Int coercion — literal `false` dropped before becoming `0`.
	 * TPropertyValue::ensureArrayOfType([1, false, '2'], TPropertyValue::TYPE_INT, TPropertyValue::FILTER_FALSE);
	 * // [1, 2]
	 *
	 * // String key kept in place; integer keys preserved verbatim because
	 * // FILTER_COMPACT_KEY is not in the flag set.  Filtering the blank
	 * // entry leaves a gap (key 5 disappears, key 8 stays at 8).
	 * TPropertyValue::ensureArrayOfType(
	 *     [0 => 'a', 'name' => 'Alice', 5 => '', 8 => 'b'],
	 *     TPropertyValue::TYPE_STRING,
	 *     TPropertyValue::FILTER_TRIM_VALUE | TPropertyValue::FILTER_BLANK,
	 * );  // [0 => 'a', 'name' => 'Alice', 8 => 'b']
	 *
	 * // Key normalization — case-insensitive lookup index.
	 * TPropertyValue::ensureArrayOfType(
	 *     ['  Admin  ' => 'a', 'EDITOR' => 'b'],
	 *     TPropertyValue::TYPE_STRING,
	 *     TPropertyValue::FILTER_TRIM_KEY | TPropertyValue::FILTER_LOWERCASE_KEY,
	 * );  // ['admin' => 'a', 'editor' => 'b']
	 *
	 * // Composites apply to both axes.
	 * TPropertyValue::ensureArrayOfType(
	 *     [' Admin ' => '  ALICE  '],
	 *     TPropertyValue::TYPE_STRING,
	 *     TPropertyValue::FILTER_TRIM | TPropertyValue::FILTER_LOWERCASE,
	 * );  // ['admin' => 'alice']
	 *
	 * // Compact integer keys — renumber in place per array_merge() convention.
	 * TPropertyValue::ensureArrayOfType(
	 *     [5 => 'Reader', 'name' => 'Alice', 8 => 'Admin', 12 => 'Editor'],
	 *     TPropertyValue::TYPE_STRING,
	 *     TPropertyValue::FILTER_TRIM_VALUE | TPropertyValue::FILTER_COMPACT_KEY,
	 * );  // [0 => 'Reader', 'name' => 'Alice', 1 => 'Admin', 2 => 'Editor']
	 *
	 * // Without FILTER_COMPACT_KEY — integer keys preserved verbatim.
	 * TPropertyValue::ensureArrayOfType(
	 *     [5 => 'Reader', 8 => 'Admin'],
	 *     TPropertyValue::TYPE_STRING,
	 *     TPropertyValue::FILTER_TRIM_VALUE,
	 * );  // [5 => 'Reader', 8 => 'Admin']
	 *
	 * // Raw pass-through.
	 * TPropertyValue::ensureArrayOfType(
	 *     ['  x ', null, ''],
	 *     TPropertyValue::TYPE_STRING,
	 *     TPropertyValue::FILTER_NONE,
	 * );  // ['  x ', '', '']  (null became '' via ensureString, nothing dropped)
	 * ```
	 *
	 * @param mixed $value the value to normalize.
	 * @param string $type one of the `TYPE_*` constants or a class name; each
	 *   element of the resulting array is coerced to this type.
	 * @param int $flags zero or more of {@see FILTER_TRIM_KEY},
	 *   {@see FILTER_TRIM_VALUE}, {@see FILTER_TRIM},
	 *   {@see FILTER_LOWERCASE_KEY}, {@see FILTER_LOWERCASE_VALUE},
	 *   {@see FILTER_LOWERCASE}, {@see FILTER_NULL}, {@see FILTER_FALSE},
	 *   {@see FILTER_BLANK}, {@see FILTER_EMPTY}, {@see FILTER_COMPACT_KEY},
	 *   and any `ARRAY_*` parse flag (forwarded to {@see ensureArray()}),
	 *   combined with `|`.  Defaults to {@see DEFAULT_ARRAY_OF_TYPE} (trim
	 *   and lowercase both axes, drop empties, compact integer keys).  Pass
	 *   {@see FILTER_NONE} for raw pass-through.
	 * @throws TInvalidDataTypeException if `$type` is `TYPE_STRING` and an element is an
	 *   array or an object without `__toString()`.
	 * @return array the normalized array.
	 * @since 4.4.0
	 */
	public static function ensureArrayOfType(
		mixed $value,
		string $type,
		int $flags = self::DEFAULT_ARRAY_OF_TYPE,
	): array {
		$trimKey = ($flags & static::FILTER_TRIM_KEY) !== 0;
		$trimValue = ($flags & static::FILTER_TRIM_VALUE) !== 0;
		$lowercaseKey = ($flags & static::FILTER_LOWERCASE_KEY) !== 0;
		$lowercaseValue = ($flags & static::FILTER_LOWERCASE_VALUE) !== 0;
		$filterNull = ($flags & static::FILTER_NULL) !== 0;
		$filterFalse = ($flags & static::FILTER_FALSE) !== 0;
		$filterBlank = ($flags & static::FILTER_BLANK) !== 0;
		$compactKey = ($flags & static::FILTER_COMPACT_KEY) !== 0;

		// String value processing: trim, lowercase, blank filter.  Returns true on blank-drop.
		$processString = function (string &$item) use ($trimValue, $lowercaseValue, $filterBlank): bool {
			if ($trimValue) {
				$item = trim($item);
			}
			if ($lowercaseValue) {
				$item = strtolower($item);
			}
			if ($filterBlank && trim($item) === '') {
				return true;
			}
			return false;
		};

		$out = [];
		foreach (static::ensureArray($value, $flags & static::ARRAY_FLAGS) as $key => $item) {
			// 1. Pre-coercion filters.
			if ($filterNull && $item === null) {
				continue;
			}
			if ($filterFalse && $item === false) {
				continue;
			}

			// 2. Pre-coercion string processing (short-circuits blanks before coercion).
			$stringProcessed = false;
			if (is_string($item)) {
				if ($processString($item)) {
					continue;
				}
				$stringProcessed = true;
			}

			// 3. Coerce.
			$item = match ($type) {
				static::TYPE_STRING => static::ensureString($item),
				static::TYPE_INT => static::ensureInteger($item),
				static::TYPE_FLOAT => static::ensureFloat($item),
				static::TYPE_BOOL => static::ensureBoolean($item),
				static::TYPE_ARRAY, static::TYPE_ITERABLE => static::ensureArray($item),
				static::TYPE_OBJECT => static::ensureObject($item),
				static::TYPE_MIXED, static::TYPE_NULL => $item,
				default => self::_coerceToClass($item, $type),
			};

			// 4. Post-coercion false filter (catches coerced false).
			if ($filterFalse && $item === false) {
				continue;
			}

			// 5. Post-coercion string processing (skipped when the pre-pass already ran).
			if (is_string($item) && !$stringProcessed) {
				if ($processString($item)) {
					continue;
				}
			}

			// 6. Key write: _KEY mutators on string keys; integer keys preserve their literal value or compact via $out[].
			if (!$compactKey || !is_int($key)) {
				if (is_string($key)) {
					if ($trimKey) {
						$key = trim($key);
					}
					if ($lowercaseKey) {
						$key = strtolower($key);
					}
				}
				$out[$key] = $item;
			} else {
				$out[] = $item;
			}
		}
		return $out;
	}

	/**
	 * Recursive PCRE grammar that has matched a single PHP-style array
	 * literal: `(...)` or `[...]` at every depth, comma-separated elements
	 * with optional `key => ` prefixes and trailing comma, and the scalar
	 * subset (int, float, quoted string, `true`/`false`, `null`, and the
	 * bare-word fallback for unquoted strings).  Named subpatterns have
	 * lived in a `(?(DEFINE) ... )` block and participated only via
	 * `(?&name)` references.  {@see _parseArrayLiteral()} has used it as a
	 * one-shot validator before the extraction pass.
	 *
	 * The grammar matches only the reading of the extraction pass:
	 * - A quoted string followed by `,` or the close bracket of its own array is a
	 *   string; any other span that starts with a quote is a bare word.  The `P` and
	 *   `B` rules are the `(...)` and `[...]` element lists.
	 * - A key followed by `=>` makes the element a `key => value` pair.
	 *
	 * @since 4.4.0
	 */
	private const ARRAY_LITERAL_PATTERN = <<<'REGEX'
		/\A
		(?(DEFINE)
			(?<ws>      \s* )
			(?<sqstr>   ' (?: \\. | [^'\\] )* ' )
			(?<dqstr>   " (?: \\. | [^"\\] )* " )
			(?<str>     (?&sqstr) | (?&dqstr) )
			(?<digits>  \d (?: _? \d )* )
			(?<float>   [+-]? (?:
							(?&digits) \. (?&digits)? (?: [eE] [+-]? (?&digits) )?
						  | \. (?&digits)             (?: [eE] [+-]? (?&digits) )?
						  | (?&digits) [eE] [+-]? (?&digits)
						) )
			(?<int>     [+-]? (?:
							0[xX] [0-9a-fA-F] (?: _? [0-9a-fA-F] )*
						  | 0[bB] [01]        (?: _? [01]        )*
						  | 0[oO] [0-7]       (?: _? [0-7]       )*
						  | (?&digits)
						) )
			(?<bool>    (?i: true | false ) \b )
			(?<null>    (?i: null ) \b )
			(?<bare>    [^,()[\]=\s] [^,()[\]=]* )
			(?<scalarP> (?(?= (?&str) (?&ws) [,)] ) (?&str)
						| (?: (?&float) | (?&int) | (?&bool) | (?&null) | (?&bare) ) ) )
			(?<scalarB> (?(?= (?&str) (?&ws) [,\]] ) (?&str)
						| (?: (?&float) | (?&int) | (?&bool) | (?&null) | (?&bare) ) ) )
			(?<keyP>    (?(?= (?&str) (?&ws) (?: [,)] | => ) ) (?&str) | (?: (?&int) | (?&bare) ) ) )
			(?<keyB>    (?(?= (?&str) (?&ws) (?: [,\]] | => ) ) (?&str) | (?: (?&int) | (?&bare) ) ) )
			(?<valueP>  (?&scalarP) | (?&arr) )
			(?<valueB>  (?&scalarB) | (?&arr) )
			(?<elemP>   (?(?= (?&keyP) (?&ws) => ) (?&keyP) (?&ws) => (?&ws) (?&valueP) | (?&valueP) ) )
			(?<elemB>   (?(?= (?&keyB) (?&ws) => ) (?&keyB) (?&ws) => (?&ws) (?&valueB) | (?&valueB) ) )
			(?<elistP>  (?&elemP) (?: (?&ws) , (?&ws) (?&elemP) )* (?: (?&ws) , )? )
			(?<elistB>  (?&elemB) (?: (?&ws) , (?&ws) (?&elemB) )* (?: (?&ws) , )? )
			(?<arr>     \( (?&ws) (?: (?&elistP) (?&ws) )? \)
					  | \[ (?&ws) (?: (?&elistB) (?&ws) )? \]
					  | (?i:array) (?&ws) \( (?&ws) (?: (?&elistP) (?&ws) )? \) )
		)
		(?&ws) (?&arr) (?&ws)
		\z/sx
		REGEX;

	/**
	 * Strict variant of {@see ARRAY_LITERAL_PATTERN} that has matched only
	 * what PHP itself has accepted as an array literal: `[...]` short syntax
	 * or `array(...)` keyword form at every depth, and no bare-word strings,
	 * no legacy `0[0-7]+` octal, no bare `(...)` array form.  Selected by
	 * {@see _parseArrayLiteral()} when the caller has set
	 * {@see ARRAY_STRICT_GRAMMAR}.
	 *
	 * @since 4.4.0
	 */
	private const ARRAY_LITERAL_PATTERN_STRICT = <<<'REGEX'
		/\A
		(?(DEFINE)
			(?<ws>      \s* )
			(?<sqstr>   ' (?: \\. | [^'\\] )* ' )
			(?<dqstr>   " (?: \\. | [^"\\] )* " )
			(?<str>     (?&sqstr) | (?&dqstr) )
			(?<digits>  \d (?: _? \d )* )
			(?<float>   [+-]? (?:
							(?&digits) \. (?&digits)? (?: [eE] [+-]? (?&digits) )?
						  | \. (?&digits)             (?: [eE] [+-]? (?&digits) )?
						  | (?&digits) [eE] [+-]? (?&digits)
						) )
			(?<int>     [+-]? (?:
							0[xX] [0-9a-fA-F] (?: _? [0-9a-fA-F] )*
						  | 0[bB] [01]        (?: _? [01]        )*
						  | 0[oO] [0-7]       (?: _? [0-7]       )*
						  | 0 (?! [0-9_] )
						  | [1-9] (?: _? \d )*
						) )
			(?<bool>    (?i: true | false ) \b )
			(?<null>    (?i: null ) \b )
			(?<scalar>  (?&float) | (?&int) | (?&str) | (?&bool) | (?&null) )
			(?<key>     (?&int) | (?&str) )
			(?<value>   (?&scalar) | (?&arr) )
			(?<elem>    (?: (?&key) (?&ws) => (?&ws) )? (?&value) )
			(?<elist>   (?&elem) (?: (?&ws) , (?&ws) (?&elem) )* (?: (?&ws) , )? )
			(?<arr>     \[ (?&ws) (?: (?&elist) (?&ws) )? \]
					  | (?i:array) (?&ws) \( (?&ws) (?: (?&elist) (?&ws) )? \) )
		)
		(?&ws) (?&arr) (?&ws)
		\z/sx
		REGEX;

	/**
	 * Extension of {@see ARRAY_LITERAL_PATTERN_STRICT} that has additionally
	 * accepted the Prado bare-paren `(...)` array form alongside `[...]` and
	 * `array(...)`.  The scalar subset has remained strict — no bare-word
	 * strings, no legacy octal.  Selected by {@see _parseArrayLiteral()} when
	 * the caller has set both {@see ARRAY_STRICT_GRAMMAR} and
	 * {@see ARRAY_STRICT_GRAMMAR_ALLOW_BARE_PAREN}.
	 *
	 * @since 4.4.0
	 */
	private const ARRAY_LITERAL_PATTERN_STRICT_WITH_PAREN = <<<'REGEX'
		/\A
		(?(DEFINE)
			(?<ws>      \s* )
			(?<sqstr>   ' (?: \\. | [^'\\] )* ' )
			(?<dqstr>   " (?: \\. | [^"\\] )* " )
			(?<str>     (?&sqstr) | (?&dqstr) )
			(?<digits>  \d (?: _? \d )* )
			(?<float>   [+-]? (?:
							(?&digits) \. (?&digits)? (?: [eE] [+-]? (?&digits) )?
						  | \. (?&digits)             (?: [eE] [+-]? (?&digits) )?
						  | (?&digits) [eE] [+-]? (?&digits)
						) )
			(?<int>     [+-]? (?:
							0[xX] [0-9a-fA-F] (?: _? [0-9a-fA-F] )*
						  | 0[bB] [01]        (?: _? [01]        )*
						  | 0[oO] [0-7]       (?: _? [0-7]       )*
						  | 0 (?! [0-9_] )
						  | [1-9] (?: _? \d )*
						) )
			(?<bool>    (?i: true | false ) \b )
			(?<null>    (?i: null ) \b )
			(?<scalar>  (?&float) | (?&int) | (?&str) | (?&bool) | (?&null) )
			(?<key>     (?&int) | (?&str) )
			(?<value>   (?&scalar) | (?&arr) )
			(?<elem>    (?: (?&key) (?&ws) => (?&ws) )? (?&value) )
			(?<elist>   (?&elem) (?: (?&ws) , (?&ws) (?&elem) )* (?: (?&ws) , )? )
			(?<arr>     \( (?&ws) (?: (?&elist) (?&ws) )? \)
					  | \[ (?&ws) (?: (?&elist) (?&ws) )? \]
					  | (?i:array) (?&ws) \( (?&ws) (?: (?&elist) (?&ws) )? \) )
		)
		(?&ws) (?&arr) (?&ws)
		\z/sx
		REGEX;

	/**
	 * Anchored PCRE pattern that has matched a single PHP-style integer
	 * literal at the current position: decimal (`123`, `-7`, `1_000`), hex
	 * (`0xFF`, `0xFF_FF`), binary (`0b101`, `0b1010_0011`), and modern octal
	 * (`0o17`, `0O17`).  PHP 7's leading-zero octal form (`017` reading as
	 * 15, not 17) has been intentionally dropped — the silent meaning-shift
	 * has been a long-standing footgun and PHP 8.1 has introduced the
	 * explicit `0o` prefix specifically to disambiguate.  An input like
	 * `017` has therefore been read as decimal 17 here.  PHP's "underscores
	 * between digits only" rule has been enforced by the pattern shape, so
	 * `0x_FF`, `1_`, and `1__0` have all been rejected.
	 *
	 * @since 4.4.0
	 */
	private const INT_LITERAL_PATTERN = '/\G[+-]?(?:0[xX][0-9a-fA-F](?:_?[0-9a-fA-F])*|0[bB][01](?:_?[01])*|0[oO][0-7](?:_?[0-7])*|\d(?:_?\d)*)/A';

	/**
	 * Anchored PCRE pattern that has matched a single PHP-style float literal
	 * at the current position: `1.5`, `.5`, `1.`, `1e3`, `-1.5E-3`, with
	 * optional underscored digit separators in any of the integer,
	 * fractional, and exponent parts.  Float has been attempted before int
	 * so that `1.5` and `1e3` have resolved to PHP `float`.
	 *
	 * @since 4.4.0
	 */
	private const FLOAT_LITERAL_PATTERN = '/\G[+-]?(?:\d(?:_?\d)*\.(?:\d(?:_?\d)*)?(?:[eE][+-]?\d(?:_?\d)*)?|\.\d(?:_?\d)*(?:[eE][+-]?\d(?:_?\d)*)?|\d(?:_?\d)*[eE][+-]?\d(?:_?\d)*)/A';

	/**
	 * Has parsed a validated PHP-style array literal into the corresponding
	 * PHP array, returning `null` on parse failure so {@see ensureArray()}
	 * has fallen back to the single-element wrapping.  Both `(...)` and
	 * `[...]` delimiters have been accepted at every depth and freely mixed.
	 * {@see ARRAY_LITERAL_PATTERN} has performed the one-shot validation;
	 * once it has matched, the extraction pass has been written without
	 * error handling.
	 *
	 * @param string $s the trimmed input.  Under loose grammar it may begin
	 *   with `(`, `[`, `array(`, or — when wrapped by {@see ensureArray()} —
	 *   any bare element list.  Under strict grammar it must begin with `[`
	 *   or `array(` (or `(` when `$allowBareParen` is `true`).
	 * @param bool $strict when `true`, select {@see ARRAY_LITERAL_PATTERN_STRICT}
	 *   (or {@see ARRAY_LITERAL_PATTERN_STRICT_WITH_PAREN} when `$allowBareParen`
	 *   is also `true`) and disable the bare-word fallback inside the parser helpers.
	 * @param bool $allowBareParen when `true` and `$strict` is also `true`, select
	 *   {@see ARRAY_LITERAL_PATTERN_STRICT_WITH_PAREN} so the Prado `(...)` form
	 *   is accepted alongside `[...]` and `array(...)`.  Has no effect when
	 *   `$strict` is `false` because the loose grammar already accepts `(...)`.
	 * @param bool $skipEmpty when `true`, the element-list grammar accepts empty
	 *   elements (leading, consecutive, and trailing commas) and the extraction
	 *   pass drops them, at every nesting depth.
	 * @throws TInvalidDataValueException when the literal nests deeper than
	 *   {@see ARRAY_MAX_DEPTH}.
	 * @return ?array the parsed array, or `null` on syntax error.
	 * @since 4.4.0
	 */
	private static function _parseArrayLiteral(string $s, bool $strict = false, bool $allowBareParen = false, bool $skipEmpty = false): ?array
	{
		if ($strict) {
			$pattern = $allowBareParen
				? self::ARRAY_LITERAL_PATTERN_STRICT_WITH_PAREN
				: self::ARRAY_LITERAL_PATTERN_STRICT;
		} else {
			$pattern = self::ARRAY_LITERAL_PATTERN;
		}
		if ($skipEmpty) {
			// Relax the element-list rule so elements may be absent between
			// commas; the extraction pass skips the resulting empty slots.
			$pattern = preg_replace(
				'/\(\?<elist(\w*)>.*/',
				'(?<elist$1>  (?&elem$1)? (?: (?&ws) , (?&ws) (?&elem$1)? )* )',
				$pattern
			);
		}
		if (!preg_match($pattern, $s)) {
			return null;
		}
		$pos = 0;
		self::_skipWs($s, $pos);
		// Both grammars have accepted the `array(...)` keyword form at the
		// top level; the helper has advanced `$pos` past the keyword when
		// present so {@see _consumeArray()} has found `(` directly.
		self::_skipArrayKeyword($s, $pos);
		return self::_consumeArray($s, $pos, $strict, $skipEmpty);
	}

	/**
	 * Has advanced `$pos` past the optional `array` keyword (case-insensitive)
	 * and any whitespace between it and the following `(`, so callers have
	 * been able to treat `array(1, 2)` and `(1, 2)` uniformly from there on.
	 * When `$pos` has not pointed at `array` followed by `(`, the cursor has
	 * been left unchanged.
	 *
	 * @param string $s the source string.
	 * @param int &$pos the position cursor (in/out).
	 * @since 4.4.0
	 */
	private static function _skipArrayKeyword(string $s, int &$pos): void
	{
		$len = strlen($s);
		if ($pos + 5 > $len || strncasecmp(substr($s, $pos, 5), 'array', 5) !== 0) {
			return;
		}
		$look = $pos + 5;
		while ($look < $len && ($s[$look] === ' ' || $s[$look] === "\t"
			|| $s[$look] === "\n" || $s[$look] === "\r"
			|| $s[$look] === "\f" || $s[$look] === "\v")
		) {
			$look++;
		}
		if ($look < $len && $s[$look] === '(') {
			$pos = $look;
		}
	}

	/**
	 * Has advanced `$pos` past any ASCII whitespace.
	 *
	 * @param string $s the source string.
	 * @param int &$pos the position cursor.
	 * @since 4.4.0
	 */
	private static function _skipWs(string $s, int &$pos): void
	{
		$len = strlen($s);
		while ($pos < $len && ($s[$pos] === ' ' || $s[$pos] === "\t"
			|| $s[$pos] === "\n" || $s[$pos] === "\r"
			|| $s[$pos] === "\f" || $s[$pos] === "\v")
		) {
			$pos++;
		}
	}

	/**
	 * Has consumed an array literal at `$pos` (which has pointed at `(` or
	 * `[`) and returned the parsed array.  Mixed delimiters at deeper nesting
	 * have been handled by recursive calls.  Auto-numbered keys have followed
	 * PHP's "next integer greater than the largest int key seen so far" rule.
	 *
	 * @param string $s the source string.
	 * @param int &$pos the position cursor (in/out).
	 * @param bool $strict propagated to nested {@see _consumeValue()} /
	 *   {@see _consumeKey()} calls so they have skipped the bare-word
	 *   fallback under strict grammar.
	 * @param bool $skipEmpty when `true`, empty elements (leading and
	 *   consecutive commas) are consumed and dropped instead of misparsing.
	 * @param int $depth the nesting depth of this array; the top level is 1.
	 * @throws TInvalidDataValueException when `$depth` exceeds {@see ARRAY_MAX_DEPTH},
	 *   or when an element consumes no input.
	 * @return array the parsed array.
	 * @since 4.4.0
	 */
	private static function _consumeArray(string $s, int &$pos, bool $strict = false, bool $skipEmpty = false, int $depth = 1): array
	{
		if ($depth > static::ARRAY_MAX_DEPTH) {
			throw new TInvalidDataValueException('propertyvalue_array_too_deep', static::ARRAY_MAX_DEPTH);
		}
		$len = strlen($s);
		$close = $s[$pos] === '(' ? ')' : ']';
		$pos++;
		$result = [];
		$nextAutoKey = 0;
		self::_skipWs($s, $pos);
		// The validator guarantees a matching close bracket exists.  The
		// `$pos < $len` guard and the progress check stop a validator-parser
		// drift from looping forever.
		while ($pos < $len && $s[$pos] !== $close) {
			$start = $pos;
			if ($skipEmpty && $s[$pos] === ',') {
				// Empty element slot — consume the comma and move on.
				$pos++;
				self::_skipWs($s, $pos);
				continue;
			}
			$saved = $pos;
			$key = self::_consumeKey($s, $pos, $close, $strict);
			self::_skipWs($s, $pos);
			if ($key !== null && isset($s[$pos + 1]) && $s[$pos] === '=' && $s[$pos + 1] === '>') {
				$pos += 2;
				self::_skipWs($s, $pos);
				$result[$key] = self::_consumeValue($s, $pos, $close, $strict, $skipEmpty, $depth);
				if (is_int($key) && $key >= $nextAutoKey) {
					$nextAutoKey = $key + 1;
				}
			} else {
				$pos = $saved;
				$result[$nextAutoKey++] = self::_consumeValue($s, $pos, $close, $strict, $skipEmpty, $depth);
			}
			self::_skipWs($s, $pos);
			if ($pos < $len && $s[$pos] === ',') {
				$pos++;
				self::_skipWs($s, $pos);
			}
			if ($pos === $start) {
				throw new TInvalidDataValueException('propertyvalue_invalid_array_literal', $s); // @codeCoverageIgnore
			}
		}
		if ($pos < $len) {
			$pos++;
		}
		return $result;
	}

	/**
	 * Has consumed a value (scalar or nested array) at `$pos`.
	 *
	 * @param string $s the source string.
	 * @param int &$pos the position cursor (in/out).
	 * @param string $close the close bracket of the array holding this value.
	 * @param bool $strict propagated to {@see _consumeArray()} and
	 *   {@see _consumeScalar()} so the bare-word fallback has been disabled
	 *   under strict grammar.
	 * @param bool $skipEmpty propagated to nested {@see _consumeArray()} calls
	 *   so empty elements are dropped at every depth.
	 * @param int $depth the nesting depth of the array holding this value.
	 * @return mixed the parsed value.
	 * @since 4.4.0
	 */
	private static function _consumeValue(string $s, int &$pos, string $close, bool $strict = false, bool $skipEmpty = false, int $depth = 1): mixed
	{
		$c = $s[$pos];
		if ($c === '(' || $c === '[') {
			return self::_consumeArray($s, $pos, $strict, $skipEmpty, $depth + 1);
		}
		// The `array(...)` keyword form has been recognized at every depth in
		// both grammars; the helper has advanced `$pos` past `array` and the
		// following whitespace so the array body has been consumed normally.
		if (($c === 'a' || $c === 'A')
			&& $pos + 5 <= strlen($s)
			&& strncasecmp(substr($s, $pos, 5), 'array', 5) === 0
		) {
			$saved = $pos;
			self::_skipArrayKeyword($s, $pos);
			if ($pos !== $saved) {
				return self::_consumeArray($s, $pos, $strict, $skipEmpty, $depth + 1);
			}
		}
		return self::_consumeScalar($s, $pos, $close, $strict);
	}

	/**
	 * Has tentatively consumed a key (quoted string, integer literal, or
	 * bare-word string) at `$pos`.  An int key has committed only when
	 * directly followed by `=>` (after optional whitespace) so the bare-word
	 * fallback can still claim the same span when the element has turned out
	 * not to be a key⇒value pair.  Under loose grammar a quoted string that
	 * has not reached an element end has been left to the bare-word fallback,
	 * so `"a"b => 1` has the key `"a"b`.  Returns `null` without advancing
	 * `$pos` when no key form has matched at all.
	 *
	 * The caller has decided whether to commit (when `=>` has followed) or
	 * restore `$pos` and reparse the span as a value.
	 *
	 * @param string $s the source string.
	 * @param int &$pos the position cursor (in/out).
	 * @param string $close the close bracket of the array holding this key.
	 * @param bool $strict when `true`, the bare-word key fallback has been
	 *   skipped so non-int / non-string spans have returned `null` and the
	 *   caller has reparsed the span as a value.
	 * @return null|int|string the key, or `null` if no key has been present.
	 * @since 4.4.0
	 */
	private static function _consumeKey(string $s, int &$pos, string $close, bool $strict = false): null|int|string
	{
		if ($s[$pos] === '"' || $s[$pos] === "'") {
			$saved = $pos;
			$str = self::_tryConsumeString($s, $pos);
			if ($str !== null) {
				if ($strict || self::_atElementEnd($s, $pos, $close)) {
					return $str;
				}
				// Text follows the closing quote, so the span is a bare word: `"a"b => 1`.
				$pos = $saved;
			}
		}
		if (preg_match(self::INT_LITERAL_PATTERN, $s, $m, 0, $pos)) {
			$end = $pos + strlen($m[0]);
			$body = ($m[0][0] === '+' || $m[0][0] === '-') ? substr($m[0], 1) : $m[0];
			$isPrefixed = strlen($body) >= 2 && $body[0] === '0'
				&& ($body[1] === 'x' || $body[1] === 'X'
					|| $body[1] === 'b' || $body[1] === 'B'
					|| $body[1] === 'o' || $body[1] === 'O');
			$isFloatPrefix = !$isPrefixed && isset($s[$end])
				&& ($s[$end] === '.' || $s[$end] === 'e' || $s[$end] === 'E');
			if (!$isFloatPrefix) {
				$look = $end;
				while (isset($s[$look]) && ($s[$look] === ' ' || $s[$look] === "\t"
					|| $s[$look] === "\n" || $s[$look] === "\r"
					|| $s[$look] === "\f" || $s[$look] === "\v")
				) {
					$look++;
				}
				if (isset($s[$look]) && $s[$look] === '=' && isset($s[$look + 1])
					&& $s[$look + 1] === '>'
				) {
					$pos = $end;
					return self::_intFromLiteral($m[0]);
				}
			}
		}
		if ($strict) {
			return null;
		}
		$bare = self::_consumeBareWord($s, $pos);
		return $bare !== '' ? $bare : null;
	}

	/**
	 * Has consumed a scalar at `$pos` in priority order: quoted string, float,
	 * int, reserved keyword (`null`/`true`/`false`), and — under loose grammar
	 * only — bare-word string.  Each string, numeric, or keyword candidate has had to
	 * reach an element-end (top-level `,`, `=>`, the array's close bracket, or end of input)
	 * to commit; otherwise the span has fallen through to the bare-word
	 * fallback so that mistyped or suffixed tokens (`1abc`, `truely`, `0xZZ`)
	 * have become strings rather than being silently truncated.  Under strict
	 * grammar the bare-word fallback has been disabled — the strict validator
	 * has already rejected any input that would have reached it.
	 *
	 * @param string $s the source string.
	 * @param int &$pos the position cursor (in/out).
	 * @param string $close the close bracket of the array holding this scalar.
	 * @param bool $strict whether to skip the bare-word fallback.
	 * @return null|bool|float|int|string the parsed scalar.
	 * @since 4.4.0
	 */
	private static function _consumeScalar(string $s, int &$pos, string $close, bool $strict = false): null|bool|float|int|string
	{
		if ($s[$pos] === '"' || $s[$pos] === "'") {
			$saved = $pos;
			$str = self::_tryConsumeString($s, $pos);
			if ($str !== null && self::_atElementEnd($s, $pos, $close, false)) {
				return $str;
			}
			$pos = $saved;
		}
		if (preg_match(self::FLOAT_LITERAL_PATTERN, $s, $m, 0, $pos)) {
			$end = $pos + strlen($m[0]);
			if (self::_atElementEnd($s, $end, $close)) {
				$pos = $end;
				return self::_floatFromLiteral($m[0]);
			}
		}
		if (preg_match(self::INT_LITERAL_PATTERN, $s, $m, 0, $pos)) {
			$end = $pos + strlen($m[0]);
			if (self::_atElementEnd($s, $end, $close)) {
				$pos = $end;
				return self::_intFromLiteral($m[0]);
			}
		}
		if (preg_match('/\Gnull\b/iA', $s, $m, 0, $pos) && self::_atElementEnd($s, $pos + 4, $close)) {
			$pos += 4;
			return null;
		}
		if (preg_match('/\Gtrue\b/iA', $s, $m, 0, $pos) && self::_atElementEnd($s, $pos + 4, $close)) {
			$pos += 4;
			return true;
		}
		if (preg_match('/\Gfalse\b/iA', $s, $m, 0, $pos) && self::_atElementEnd($s, $pos + 5, $close)) {
			$pos += 5;
			return false;
		}
		if ($strict) {
			// The strict validator admits no bare word.
			return null; // @codeCoverageIgnore
		}
		return self::_consumeBareWord($s, $pos);
	}

	/**
	 * Has converted a validated PHP-style integer-literal string to its PHP
	 * `int` value, handling sign, underscored digit separators, and three
	 * base prefixes: `0x`/`0X` (hex), `0b`/`0B` (binary), and `0o`/`0O`
	 * (modern octal, PHP 8.1+).  PHP 7's leading-zero octal form has been
	 * intentionally dropped — `017` resolves to decimal 17, not octal 15,
	 * matching PHP 8.1's direction of forcing the explicit `0o` prefix for
	 * octal intent and avoiding the long-standing leading-zero footgun.
	 *
	 * @param string $raw the validated literal — the regex has already
	 *   guaranteed a well-formed form.
	 * @return int the integer value.
	 * @since 4.4.0
	 */
	private static function _intFromLiteral(string $raw): int
	{
		$sign = 1;
		if ($raw[0] === '+') {
			$raw = substr($raw, 1);
		} elseif ($raw[0] === '-') {
			$sign = -1;
			$raw = substr($raw, 1);
		}
		$raw = str_replace('_', '', $raw);
		if (strlen($raw) >= 2 && $raw[0] === '0') {
			$p = $raw[1];
			if ($p === 'x' || $p === 'X') {
				return $sign * intval(substr($raw, 2), 16);
			}
			if ($p === 'b' || $p === 'B') {
				return $sign * intval(substr($raw, 2), 2);
			}
			if ($p === 'o' || $p === 'O') {
				return $sign * intval(substr($raw, 2), 8);
			}
		}
		return $sign * (int) $raw;
	}

	/**
	 * Has converted a validated PHP-style float-literal string to its PHP
	 * `float` value.  Digit-separator underscores have been stripped before
	 * casting so literals like `1_000.5_5` or `1.5e1_0` have resolved
	 * correctly — PHP's `(float)` cast has not honored underscores in
	 * numeric strings.
	 *
	 * @param string $raw the validated literal.
	 * @return float the float value.
	 * @since 4.4.0
	 */
	private static function _floatFromLiteral(string $raw): float
	{
		return (float) str_replace('_', '', $raw);
	}

	/**
	 * Has tentatively consumed a single- or double-quoted string at `$pos`,
	 * returning `null` and restoring `$pos` to its entry value when the input
	 * has not provided a matching close quote.  An unterminated literal has
	 * therefore yielded the bare-word fallback in the caller — the original
	 * quote character has remained part of the resulting string.
	 *
	 * Escape sequences supported by each quote style:
	 *
	 * - single-quoted: `\\` → `\`, `\'` → `'`; any other `\X` has been
	 *   preserved verbatim, matching PHP's `'...'` literal behavior.
	 * - double-quoted: `\n`, `\r`, `\t`, `\v`, `\f`, `\e`, `\0`, `\\`, `\"`,
	 *   and `\$` have resolved to the corresponding byte; any other `\X`
	 *   has been preserved verbatim.
	 *
	 * @param string $s the source string.
	 * @param int &$pos the position cursor (in/out).
	 * @return ?string the decoded string contents (without surrounding
	 *   quotes), or `null` when the string has been unterminated.
	 * @since 4.4.0
	 */
	private static function _tryConsumeString(string $s, int &$pos): ?string
	{
		static $dqEscapes = [
			'n' => "\n", 'r' => "\r", 't' => "\t",
			'v' => "\v", 'f' => "\f", 'e' => "\x1b",
			'0' => "\0", '\\' => '\\', '"' => '"', '$' => '$',
		];
		$saved = $pos;
		$quote = $s[$pos];
		$pos++;
		$len = strlen($s);
		$result = '';
		while ($pos < $len && $s[$pos] !== $quote) {
			if ($s[$pos] === '\\' && $pos + 1 < $len) {
				$next = $s[$pos + 1];
				if ($quote === "'") {
					if ($next === '\\' || $next === "'") {
						$result .= $next;
						$pos += 2;
						continue;
					}
				} elseif (isset($dqEscapes[$next])) {
					$result .= $dqEscapes[$next];
					$pos += 2;
					continue;
				}
			}
			$result .= $s[$pos];
			$pos++;
		}
		if ($pos >= $len) {
			$pos = $saved;
			return null;
		}
		$pos++;
		return $result;
	}

	/**
	 * Has consumed a bare-word string at `$pos` — every character up to (but
	 * not including) the next `,`, `=`, `(`, `)`, `[`, `]`, or end of input,
	 * with the trailing whitespace trimmed.  These are the characters the
	 * bare-word grammar of {@see ARRAY_LITERAL_PATTERN} excludes.  When `$pos` has
	 * already sat at a delimiter, no characters have been consumed and the
	 * empty string has been returned so the caller can decide whether the
	 * absence of a token has been an error.
	 *
	 * @param string $s the source string.
	 * @param int &$pos the position cursor (in/out).
	 * @return string the trimmed bare-word, possibly empty.
	 * @since 4.4.0
	 */
	private static function _consumeBareWord(string $s, int &$pos): string
	{
		$len = strlen($s);
		$start = $pos;
		while ($pos < $len && strpos(',()[]=', $s[$pos]) === false) {
			$pos++;
		}
		return rtrim(substr($s, $start, $pos - $start));
	}

	/**
	 * Has reported whether the next non-whitespace character at `$pos` ends
	 * the current element — a top-level `,`, `=>`, the close bracket of the
	 * current array, or end of input.  The close bracket of another array type
	 * does not end an element: `]` in a `(...)` list is part of a bare word.
	 * Used by {@see _consumeScalar()} to decide when a number or reserved
	 * keyword has committed cleanly versus fallen through to bare-word.
	 *
	 * @param string $s the source string.
	 * @param int $pos the position to inspect (not advanced).
	 * @param string $close the close bracket of the current array, `)` or `]`.
	 * @param bool $allowArrow whether `=>` ends the element; `false` for a
	 *   quoted string value, which the grammar never follows with `=>`.
	 * @return bool whether `$pos` has been at an element boundary.
	 * @since 4.4.0
	 */
	private static function _atElementEnd(string $s, int $pos, string $close, bool $allowArrow = true): bool
	{
		$len = strlen($s);
		while ($pos < $len && ($s[$pos] === ' ' || $s[$pos] === "\t"
			|| $s[$pos] === "\n" || $s[$pos] === "\r"
			|| $s[$pos] === "\f" || $s[$pos] === "\v")
		) {
			$pos++;
		}
		if ($pos >= $len) {
			// A validated literal ends in a closing bracket.
			return true; // @codeCoverageIgnore
		}
		$c = $s[$pos];
		if ($c === ',' || $c === $close) {
			return true;
		}
		return $allowArrow && $c === '=' && isset($s[$pos + 1]) && $s[$pos + 1] === '>';
	}

	// =========================================================================
	// applyProperty() + coerceForSetter() + coerceToType() + Helpers
	// =========================================================================

	/**
	 * Sets a named property on an object, coercing the value toward the setter's declared
	 * parameter type before assignment. The value may be of any type — strings from XML
	 * config, booleans from PHP config arrays, objects from template expressions, etc.
	 * The final assignment always goes through the object's normal `__set()` chain so that
	 * events, behaviors, and `js`-prefix wrapping are preserved.
	 *
	 * A value that {@see coerceToType} passes through is assigned unchanged.  A typed setter
	 * that cannot hold it raises PHP's `TypeError` and the property keeps its value.
	 *
	 * This is the recommended entry point for framework internals (configuration loaders,
	 * template parsers, behavior injectors) that assign a property whose source type may
	 * not match the setter's declared type.
	 *
	 * @param object $object the target object.
	 * @param string $property the property name without the `set` prefix, e.g. `'Enabled'`.
	 * @param mixed $value the value to set; coerced to the setter's declared type.
	 * @since 4.4.0
	 */
	public static function applyProperty(object $object, string $property, mixed $value): void
	{
		$setter = 'set' . $property;
		if (method_exists($object, $setter)
			|| ($object instanceof TComponent && ($object->hasMethod($setter) || $object->getBehaviorsEnabled()))
		) {
			static::coerceForSetter($object, $setter, $value);
		}
		// Goes through __set() — preserves event/behavior/JS-prefix logic
		$object->$property = $value;
	}

	/**
	 * Coerces a value in-place to match a type hint declared on an object's setter.
	 *
	 * `$value` is taken by reference so that no copy is made at the call boundary
	 * when the caller holds a large value. The value is only coerced when a concrete
	 * type hint exists on the first parameter of `$method`; it is left unchanged
	 * when no hint is found.
	 *
	 * Reflection and behavior-method lookup are delegated to
	 * {@see TComponentReflection::getReflectionMethodByType()}, which maintains a
	 * shared framework-wide cache and automatically searches active behaviors on
	 * {@see TComponent} instances when the class itself does not declare the setter.
	 *
	 * @param object|string $classOrObject the class name, or an object instance (preferred
	 *   when the object may carry active behaviors that expose the setter).
	 * @param string $method the setter method name, e.g. `'setEnabled'`.
	 * @param mixed &$value the value to coerce in-place.
	 * @since 4.4.0
	 */
	public static function coerceForSetter(string|object $classOrObject, string $method, mixed &$value): void
	{
		$ref = TComponentReflection::getReflectionMethodByType($classOrObject, $method);
		$type = $ref !== null ? ($ref->getParameters()[0] ?? null)?->getType() : null;
		$value = static::coerceToType($value, $type);
	}

	/**
	 * Coerces a value to the specified reflection type using the existing `ensure*`
	 * helpers for scalar types and special handling for backed enums and union types.
	 *
	 * | Type hint             | Behavior                                           |
	 * |-----------------------|----------------------------------------------------|
	 * | `bool`                | {@see ensureBoolean} — 'true'/'false' aware        |
	 * | `int`                 | {@see ensureInteger}                               |
	 * | `float`               | {@see ensureFloat}                                 |
	 * | `string`              | {@see ensureString} — bool→'true'/'false' aware; array / object without `__toString()` → pass-through |
	 * | `array`               | {@see ensureArray} — `(a,b,c)`/`[a,b,c]` supported |
	 * | `iterable`            | a `Traversable` → pass-through; otherwise as `array` |
	 * | `object`              | {@see ensureObject}                                |
	 * | `mixed` / `null`      | pass-through / `null`                              |
	 * | Backed enum class     | `tryFrom()` exact backing value, then case-insensitive case-name scan |
	 * | {@see IEnumerable}    | case-insensitive `valueOfConstant()` name→value; unknown → pass-through |
	 * | {@see ICoercible}     | `coerceFromValue()` factory; `null` return → pass-through |
	 * | Union type            | heuristic chain — see {@see _coerceUnionType}; a value no member can hold → pass-through |
	 * | Nullable (`?T`)       | empty string / `null` input → `null`               |
	 *
	 * A pass-through value is returned unchanged.  A typed setter given that value
	 * raises PHP's `TypeError`.
	 *
	 * @param mixed $value the value to coerce.
	 * @param null|\ReflectionType $type the reflection type to coerce toward, or `null`
	 *   to return `$value` unchanged.
	 * @return mixed the coerced value.
	 * @since 4.4.0
	 */
	public static function coerceToType(mixed $value, ?\ReflectionType $type): mixed
	{
		if ($type === null) {
			return $value;
		}
		if ($type instanceof \ReflectionNamedType) {
			// Actual null, or empty string when the type permits null
			if ($value === null || ($type->allowsNull() && $value === '')) {
				return null;
			}
			return match ($type->getName()) {
				static::TYPE_BOOL => static::ensureBoolean($value),
				static::TYPE_INT => static::ensureInteger($value),
				static::TYPE_FLOAT => static::ensureFloat($value),
				static::TYPE_STRING => self::_hasStringForm($value) ? static::ensureString($value) : $value,
				static::TYPE_ARRAY => static::ensureArray($value),
				static::TYPE_ITERABLE => ($value instanceof \Traversable) ? $value : static::ensureArray($value),
				static::TYPE_OBJECT => static::ensureObject($value),
				static::TYPE_MIXED, static::TYPE_NULL => $value,
				default => self::_coerceToClass($value, $type->getName()),
			};
		}
		if ($type instanceof \ReflectionUnionType) {
			return self::_coerceUnionType($value, $type);
		}
		// ReflectionIntersectionType and any future reflection types: pass through
		return $value;
	}

	/**
	 * Coerces a value toward a non-builtin class type that Prado recognizes
	 * as a coercible or enumerable domain.  All other class types are
	 * returned unchanged.
	 *
	 * Resolution order parallels {@see _coerceUnionType()}:
	 *
	 * 1. **ICoercible** — when `$className` implements {@see \Prado\ICoercible},
	 *    an existing instance of the class passes through unchanged; otherwise
	 *    `coerceFromValue($value)` runs and a non-`null` return wins.  A `null`
	 *    return continues to the enum paths below.
	 * 2. **BackedEnum + int** — `tryFrom($value)` resolves an int input to
	 *    its backing value's case.
	 * 3. **String + enum** — {@see _tryMatchEnum()} performs a case-insensitive
	 *    name lookup (and, for BackedEnum, value-based `tryFrom` first).
	 *
	 * On any miss, `$value` is returned unchanged so the TypeError surfaces
	 * at the setter boundary.
	 *
	 * @param mixed $value the value to coerce.
	 * @param string $className the target class or interface name.
	 * @return mixed the coerced value, or `$value` unchanged on miss.
	 * @since 4.4.0
	 */
	private static function _coerceToClass(mixed $value, string $className): mixed
	{
		if (is_a($className, ICoercible::class, true)) {
			if ($value instanceof $className) {
				return $value;
			}
			$coerced = $className::coerceFromValue($value);
			if ($coerced !== null) {
				return $coerced;
			}
		}
		if (is_a($className, \BackedEnum::class, true) && is_int($value)) {
			return $className::tryFrom($value) ?? $value;
		}
		if (is_string($value)) {
			$match = self::_tryMatchEnum($className, $value);
			if ($match !== null) {
				return $match;
			}
		}
		return $value;
	}

	/**
	 * Has validated a string against an enumerable class by *constant name*
	 * (case-insensitively), returning the matched form on a hit and `null`
	 * on a miss.  The enum has acted purely as a name-validator — name→value
	 * translation has been left to the class itself (or to a separate
	 * coercion pass).  Returned forms:
	 *
	 * - `UnitEnum` / `BackedEnum` — the matched case object; for
	 *   `BackedEnum` a `tryFrom($value)` backing-value lookup has run first
	 *   so a raw backing value also resolves to its case.
	 * - {@see IEnumerable} — the canonical constant name with original
	 *   casing preserved, so `'red'` has resolved to `'Red'` against a
	 *   `const Red = '#FF0000'` declaration.  The constant's *value* has
	 *   *not* been returned here — the typical property type pattern
	 *   `TWebColor|string` accepts the validated name string and the
	 *   class itself has translated `'Red'` → `'#FF0000'` when needed.
	 *
	 * Name lookup has been case-insensitive — `'red'`, `'Red'`, and `'RED'`
	 * have all resolved to the constant named `Red`.  When `$className` has
	 * not been an enumerable class, the function has returned `null` without
	 * doing anything.
	 *
	 * The helper has been the shared resolver behind {@see _coerceToClass()}
	 * for string inputs and behind the enumerable-validation step of
	 * {@see _coerceUnionType()}.
	 *
	 * @param string $className the candidate enumerable class name.
	 * @param string $value the candidate constant name (or backing value
	 *   for BackedEnum).
	 * @return mixed the matched case (UnitEnum / BackedEnum) or canonical
	 *   constant name (IEnumerable), or `null` on miss / non-enum class.
	 * @since 4.4.0
	 */
	private static function _tryMatchEnum(string $className, string $value): mixed
	{
		if (is_a($className, \UnitEnum::class, true)) {
			if (is_a($className, \BackedEnum::class, true)) {
				try {
					$case = $className::tryFrom($value);
					if ($case !== null) {
						return $case;
					}
				} catch (\TypeError) {
				}
			}
			foreach ($className::cases() as $case) {
				if (strcasecmp($case->name, $value) === 0) {
					return $case;
				}
			}
			return null;
		}
		if (is_a($className, IEnumerable::class, true)) {
			$ref = TComponentReflection::getReflectionClassByType($className);
			foreach ($ref->getConstants() as $name => $_) {
				if (strcasecmp($name, $value) === 0) {
					return $name;
				}
			}
		}
		return null;
	}

	/**
	 * Coerces a value toward one of the types in a PHP union type hint.
	 *
	 * When the union is unambiguous (one non-null member) the single type is used
	 * directly. For genuinely ambiguous unions a priority-ordered heuristic chain
	 * selects the most appropriate type:
	 *
	 * 1. `null` / empty string → `null` (when `null` is in the union)
	 * 2. **ICoercible** — non-builtin union members implementing
	 *    {@see \Prado\ICoercible} are tried in declaration order; an existing
	 *    instance passes through, otherwise `coerceFromValue()` runs and the
	 *    first non-`null` result wins.
	 * 3. Enumerable validation — for string `$value`, case-insensitive
	 *    constant-name lookup via {@see _tryMatchEnum()} against each
	 *    enum-like (UnitEnum / IEnumerable) union member; the first match
	 *    wins.  Return shape per {@see _tryMatchEnum()}'s contract.
	 * 4. `array` / typed object value whose type appears in the union → use it
	 *    (pre-empts step 5 to prevent `(string)$array = "Array"` and
	 *    `(string)$object` TypeError when the value has a native match).
	 *    A value without a string form that no member can hold passes through
	 *    unchanged, so the TypeError surfaces at the setter boundary: an array
	 *    when the union has no `array`/`iterable` member, and an object without
	 *    `__toString()` that is not an instance of a class member.
	 * 5. `string` in union → pass through / `ensureString` if not already a string
	 *    (scalar non-string values such as `int` and `bool` are coerced to their
	 *    string representation here when `string` is present in the union)
	 * 6. Non-string typed value whose PHP type directly matches a union member → use it
	 *    (only reached when `string` is NOT in the union); then PHP-compatible
	 *    widening: `bool` → `int`/`float`, `int` → `float`
	 * 7. `(a,b,c)` / `[a,b,c]` / `array(a,b,c)` notation + `array`/`iterable` in union → {@see ensureArray}
	 * 8. `'true'`/`'false'` literal + `bool` in union → {@see ensureBoolean}
	 * 9. Numeric value + `int`/`float` in union → float when `.` or `e`/`E` (scientific notation)
	 *    is present, int otherwise; matching PHP non-strict behavior
	 * 10. Non-builtin class types — value-based lookup via {@see _coerceToClass}
	 *     catches inputs that match an enum's *backing value* (e.g. `100` for an
	 *     int-backed enum) where step 3's *name* lookup did not apply
	 * 11. Fallback: first non-`null` type sorted by {@see TYPE_COERCE_ORDER}
	 *
	 * @param mixed $value the value to coerce.
	 * @param \ReflectionUnionType $type the union type.
	 * @return mixed the coerced value.
	 * @since 4.4.0
	 */
	private static function _coerceUnionType(mixed $value, \ReflectionUnionType $type): mixed
	{
		/** @var \ReflectionNamedType[] $named */
		$named = array_values(array_filter(
			$type->getTypes(),
			fn ($t) => $t instanceof \ReflectionNamedType
		));
		$names = array_map(fn (\ReflectionNamedType $t) => $t->getName(), $named);
		/** @var array<string,\ReflectionNamedType> $typeMap */
		$typeMap = array_combine($names, $named);

		// 1. Null handling
		$allowsNull = in_array(static::TYPE_NULL, $names, true);
		if ($value === null || ($allowsNull && $value === '')) {
			return null;
		}

		// Optimization: single non-null type — delegate directly
		$nonNull = array_values(array_filter($named, fn (\ReflectionNamedType $t) => $t->getName() !== static::TYPE_NULL));
		if (count($nonNull) === 1) {
			return static::coerceToType($value, $nonNull[0]);
		}

		// 2. ICoercible.  Each non-builtin {@see ICoercible} member, in
		// declaration order, claims an identity match or the first non-`null`
		// `coerceFromValue()` return.
		foreach ($nonNull as $t) {
			if ($t->isBuiltin()) {
				continue;
			}
			$n = $t->getName();
			if (is_a($n, ICoercible::class, true)) {
				if ($value instanceof $n) {
					return $value;
				}
				$coerced = $n::coerceFromValue($value);
				if ($coerced !== null) {
					return $coerced;
				}
			}
		}

		// 3. Enum validation.  Case-insensitive constant-name lookup against
		// any enum-like (UnitEnum / IEnumerable) union member via
		// {@see _tryMatchEnum()}, which returns `null` for non-enum classes;
		// the first match wins.
		if (is_string($value)) {
			foreach ($nonNull as $t) {
				if ($t->isBuiltin()) {
					continue;
				}
				$match = self::_tryMatchEnum($t->getName(), $value);
				if ($match !== null) {
					return $match;
				}
			}
		}

		// 4. Non-stringable native short-circuit.  Arrays and typed-object
		// instances claim a native union match before step 5 —
		// `(string)$arr` would be the useless `"Array"` and `(string)$obj`
		// TypeErrors without `__toString()`.  An array or an object without
		// `__toString()` that claims no match has no string form for the
		// steps below and is returned unchanged.
		if (!is_string($value)) {
			if (is_array($value)) {
				// PHP reports `iterable` in a union as `Traversable|array`.
				if (isset($typeMap[static::TYPE_ARRAY])) {
					return static::coerceToType($value, $typeMap[static::TYPE_ARRAY]);
				}
				return $value;
			} elseif (is_object($value)) {
				foreach ($nonNull as $t) {
					$n = $t->getName();
					if (!$t->isBuiltin() && $value instanceof $n) {
						return static::coerceToType($value, $t);
					}
				}
				if (!$value instanceof \Stringable) {
					return $value;
				}
			}
		}

		// 5. String member.  Strings pass through; non-string scalars
		// (bool, int, float) and objects with `__toString()` are coerced
		// via {@see ensureString()}.  Step 4 has already returned every
		// array and every object that has a native union match or no
		// `__toString()`.
		if (in_array(static::TYPE_STRING, $names, true)) {
			return is_string($value) ? $value : static::ensureString($value);
		}

		// 6. Native-type short-circuit: only reached when string is NOT in the union.
		// First try an exact match (Pass A), then apply PHP non-strict widening
		// coercions: bool → int/float (true=1, false=0) and int → float (Pass B).
		if (!is_string($value)) {
			// Pass A — exact native-type match
			foreach ($nonNull as $t) {
				$n = $t->getName();
				if (
					(is_bool($value) && $n === static::TYPE_BOOL) ||
					(is_int($value) && $n === static::TYPE_INT) ||
					(is_float($value) && $n === static::TYPE_FLOAT) ||
					(is_object($value) && !$t->isBuiltin() && $value instanceof $n)
				) {
					return static::coerceToType($value, $t);
				}
			}
			// Pass B — PHP non-strict widening when the native type is absent from the union
			if (is_bool($value)) {
				// bool widens to int first, then float (PHP non-strict: true=1, false=0)
				foreach ([static::TYPE_INT, static::TYPE_FLOAT] as $target) {
					if (isset($typeMap[$target])) {
						return static::coerceToType($value, $typeMap[$target]);
					}
				}
			} elseif (is_int($value)) {
				// int widens to float (lossless promotion)
				if (isset($typeMap[static::TYPE_FLOAT])) {
					return static::coerceToType($value, $typeMap[static::TYPE_FLOAT]);
				}
			}
			// No match — convert to string and continue with shape heuristics.
			// Only scalars and objects with `__toString()` reach this point.
		}

		$strValue = is_string($value) ? $value : static::ensureString($value);
		$hasArray = in_array(static::TYPE_ARRAY, $names, true) || in_array(static::TYPE_ITERABLE, $names, true);
		$hasBool = in_array(static::TYPE_BOOL, $names, true);
		$hasInt = in_array(static::TYPE_INT, $names, true);
		$hasFloat = in_array(static::TYPE_FLOAT, $names, true);

		// 7. Array notation — unambiguous regardless of other types present.
		// Three delimiter forms are accepted: the Prado `(...)` convention,
		// the PHP 8 short `[...]` form, and the PHP `array(...)` keyword form.
		if ($hasArray) {
			$trimmed = trim($strValue);
			$tlen = strlen($trimmed);
			if ($tlen >= 2
				&& (($trimmed[0] === '(' && $trimmed[$tlen - 1] === ')')
					|| ($trimmed[0] === '[' && $trimmed[$tlen - 1] === ']')
					|| ($trimmed[$tlen - 1] === ')' && stripos($trimmed, 'array') === 0))
			) {
				return static::ensureArray($strValue);
			}
		}

		// 8. Boolean literals — 'true'/'false' only, not generic truthy strings
		if ($hasBool && in_array(strtolower($strValue), [static::BOOL_TRUE, static::BOOL_FALSE], true)) {
			return static::ensureBoolean($strValue);
		}

		// 9. Numeric shape
		if (is_numeric($strValue)) {
			if ($hasInt && $hasFloat) {
				// Treat as float when: (a) a decimal point or scientific-notation exponent is
				// present ('1e5', '2.5e-1'), or (b) the value exceeds PHP_INT range — matching
				// PHP's own non-strict coercion where out-of-range integer strings promote to
				// float.  The lossless round-trip `(string)(int)$s === ltrim($s, '+')` detects
				// overflow without platform-specific constants.
				if (str_contains($strValue, '.') || stripos($strValue, 'e') !== false) {
					return (float) $strValue;
				}
				$intVal = (int) $strValue;
				return ((string) $intVal === ltrim($strValue, '+')) ? $intVal : (float) $strValue;
			}
			if ($hasInt) {
				return (int) $strValue;
			}
			if ($hasFloat) {
				return (float) $strValue;
			}
		}

		// 10. Non-builtin class value-based lookup.  Tries the original $value
		// first so a PHP int reaches an int-backed enum's tryFrom() before
		// stringification; retries with $strValue only when the original
		// attempt produced no change.  `isBuiltin()` excludes the `null`
		// member of the union (which it reports as builtin).
		foreach ($named as $t) {
			if (!$t->isBuiltin()) {
				$n = $t->getName();
				$coerced = self::_coerceToClass($value, $n);
				if ($coerced !== $value) {
					return $coerced;
				}
				if ($strValue !== $value) {
					$coerced = self::_coerceToClass($strValue, $n);
					if ($coerced !== $strValue) {
						return $coerced;
					}
				}
			}
		}

		// 11. Fallback.  Sorts non-null members by {@see TYPE_COERCE_ORDER}
		// (non-builtin class names sort after every builtin, preserving
		// reflection order among themselves) and coerces $strValue toward
		// the winner.  $nonNull has ≥ 2 members here — single-non-null
		// short-circuited above.
		$fallback = $nonNull;
		usort($fallback, static function (\ReflectionNamedType $a, \ReflectionNamedType $b): int {
			$max = count(self::TYPE_COERCE_ORDER);
			$ai = array_search($a->getName(), self::TYPE_COERCE_ORDER, true);
			$bi = array_search($b->getName(), self::TYPE_COERCE_ORDER, true);
			return ($ai === false ? $max : $ai) <=> ($bi === false ? $max : $bi);
		});
		return static::coerceToType($strValue, $fallback[0]);
	}
}
