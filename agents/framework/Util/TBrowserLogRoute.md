# Util/TBrowserLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TBrowserLogRoute`**

## Class Info
**Location:** `framework/Util/TBrowserLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TLogRoute`](./TLogRoute.md)
**Implements:** [`IOutputLogRoute`](./IOutputLogRoute.md)
**Since:** 3.0

## Overview
`TBrowserLogRoute` writes the batch into the response as an HTML table (`Application Log`: a level swatch, category, message, time spent, and cumulated time spent per row), appended after the page. It writes nothing for an empty batch, in `Performance` mode, or under a `TShellApplication`. With `CssClass` the table has that class, rows carry `level<N>` and `even`/`odd` classes, and the footer lists the level names as `level<N>` spans; without it, inline styles are used, with a level swatch color and alternating row shading. The message and category are HTML-encoded, and a trailing `(line N)` is removed from the message.

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `CssClass` | `string` | `null` | CSS class of the table; selects class-based markup instead of inline styles. |
| `ColorizeDelta` | `bool` | `true` | (@since 4.3.0) Colors and weights the time-spent cell by its share of the batch's largest delta (`getLogColor()`); inline-style markup only. |
| `AddPrefix` | `bool` | `false` | (@since 4.3.0) Shows the whole `formatLogMessage()` text (time, prefix, level, category, traces) in the message cell instead of the bare message. |

## Protected Hooks

`renderHeader()`, `renderMessage($log, $meta)`, `renderFooter()`, and `getColorLevel($level)` return the markup; override them to restyle. [`TFirebugLogRoute`](./TFirebugLogRoute.md) extends the class and replaces the rendering.

## Configuration

Configured as a `<route>` element of a [`TLogRouter`](./TLogRouter.md), not as a standalone module.

```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TBrowserLogRoute" Levels="Debug, Info, Warning, Error" CssClass="log" ColorizeDelta="true" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TBrowserLogRoute', 'properties' => ['Levels' => 'Debug, Info, Warning, Error', 'ColorizeDelta' => true]],
            ],
        ],
    ],
];
```

## Patterns & Gotchas

- It writes into the response at flush time (the final flush, as an `IOutputLogRoute`), after the page content, so it suits page requests rather than callbacks or non-HTML responses.
- A non-string message is shown as a [`TVarDumper`](./TVarDumper.md) dump; without `AddPrefix` it is not control-character escaped (it is HTML-encoded).

## See Also

- [`TFirebugLogRoute`](./TFirebugLogRoute.md) — subclass that logs to the Firebug console
- [`IOutputLogRoute`](./IOutputLogRoute.md)
- [`TLogRoute`](./TLogRoute.md) — abstract base class, filters, and message formatting
- [`TLogRouter`](./TLogRouter.md) — module that manages the routes

## Change Log

- 4.3.3 — A non-string message is written as a dump; an array message threw `TypeError` (#1591).
- 4.3.3 — The category is HTML-encoded (#1591).
