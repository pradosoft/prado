# Data/ActiveRecord/Exceptions/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / **`Exceptions`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | ActiveRecord Directory |

## Purpose

Exception classes specific to the Active Record ORM subsystem.

## Classes

- **`TActiveRecordException`** — Base exception for all Active Record errors. Extends the framework's standard exception hierarchy; accepts a message key looked up in `framework/Data/ActiveRecord/Exceptions/messages.txt`.

- **`TActiveRecordConfigurationException`** — Thrown when Active Record is improperly configured. It is declared as a distinct type for configuration problems but the framework does not currently throw it (the scaffold input builder carries a `@todo v4.4` to use it).

## Conventions

- All AR exceptions extend `TActiveRecordException`, which in turn extends the Prado exception hierarchy.
- Active Record Exception message keys are defined in `framework/Data/ActiveRecord/Exceptions/messages.txt` and must be added there for new error codes.
- Throw `TActiveRecordConfigurationException` for setup/config problems; use `TActiveRecordException` (or a more specific subclass) for runtime data errors.
