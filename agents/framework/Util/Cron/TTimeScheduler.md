# Util/Cron/TTimeScheduler

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Cron](./INDEX.md) / **`TTimeScheduler`**

## Class Info
**Location:** `framework/Util/Cron/TTimeScheduler.php`
**Namespace:** `Prado\Util\Cron`

## Overview
`TTimeScheduler` parses a crontab-style schedule expression and calculates the next trigger time after a given time. It validates the expression when `setSchedule()` runs (`TInvalidDataValueException` for an invalid one) and supports month and weekday names in 8 languages (English, German, Spanish, French, Italian, Russian, Hindi, and Arabic for months).

## Schedule Format

```
minute hour day-of-month month day-of-week year
  *     *        *         *        *        *
```

- Fields: minute (0-59), hour (0-23), day of month (1-31), month (1-12 or names), day of week (0-6 or names, 0 = Sunday), year (1970-2099, `YEAR_MIN`/`YEAR_MAX`). The year is optional. `?` (no specific value) is accepted for day of month and day of week.
- Operators: `*`, ranges (`1-5`), steps (`*/5`), lists (`1,3,5`), closest weekday (`15W`), last day of month (`L`, `L-2`), last weekday of the month (`5L`), and nth weekday (`3#2`).
- Shortcuts: `@yearly`/`@annually` (`0 0 1 1 ?`), `@monthly`, `@weekly`, `@midnight`/`@daily`, `@hourly`. A shortcut matches in any case (`@DAILY`).
- `@<unix time>` schedules a one-off trigger after that time (local time zone) and skips parsing, so it is cheap for many one-off tasks.
- Avoid 01:00 to 02:59 because daylight saving changes can skip or double a trigger.

## Methods

- `getSchedule()` / `setSchedule($schedule)` - Gets/sets the expression; `''` means every minute (`* * * * * *`) and null clears it. The schedule is stored only after it has validated, so a failed `setSchedule()` leaves the previous schedule
- `getNextTriggerTime($priortime = false): ?numeric` - Next Unix trigger time after `$priortime` (default now; a non-numeric value goes through `strtotime()`); null when there is none (a past one-off, a null prior time, or no schedule)
- `days_in_month($month, $year)` - Days in a month, leap years included

## Change Log

- 4.3.3 — `@midnight` and a shortcut in any case are accepted; `@midnight` was rejected and a shortcut such as `@DAILY` looped forever.
- 4.3.3 — `setSchedule()` stores the schedule after it validates instead of before.

## See Also

- [TCronTask](TCronTask.md)
- [TCronModule](TCronModule.md)
