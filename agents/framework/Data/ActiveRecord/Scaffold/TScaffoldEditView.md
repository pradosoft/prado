# Data/ActiveRecord/Scaffold/TScaffoldEditView

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / [Scaffold](./INDEX.md) / **`TScaffoldEditView`**

## Class Info
**Location:** `framework/Data/ActiveRecord/Scaffold/TScaffoldEditView.php`
**Namespace:** `Prado\Data\ActiveRecord\Scaffold`

## Overview
`Prado\Data\ActiveRecord\Scaffold\TScaffoldEditView`

Template control for editing or creating an Active Record instance.

Inherits from [`TScaffoldBase`](./TScaffoldBase.md).

## Description

`TScaffoldEditView` provides a form interface for editing an existing Active Record or creating a new one. The default editor input controls are created based on column types (text boxes, drop-down lists, date pickers, etc.).

For custom editing interfaces, implement `IScaffoldEditRenderer` and set it via the `EditRenderer` property.

## Usage

```php
<com:TScaffoldEditView ID="editView" RecordClass="UserRecord" />
```

## Key Properties

### `RecordClass`

The Active Record class to be edited.

### `RecordPk`

The primary key value of the record to be edited; a scalar is wrapped into an array, and an array supports composite keys. An empty value (for example `null`) selects a new, empty record. Setting it discards the cached record object. Stored in view state.

### `EditRenderer`

The class name (namespace path) of a custom edit renderer, default `''` (use the generated column inputs). It is created with `Prado::createComponent()` and replaces the internal input repeater. A class that does not implement [`IScaffoldEditRenderer`](./IScaffoldEditRenderer.md) raises `TConfigurationException` (`scaffold_invalid_edit_renderer`).

### `ValidationGroup` (read-only)

The validation group name for validators, `'group_' . getUniqueID()`. The template assigns it to the Save button.

## Child Controls

| Control | Type | Description |
|---------|------|-------------|
| `SaveButton` | `TButton` | Button to save the Active Record |
| `ClearButton` | `TButton` | Button to clear the editor inputs |
| `CancelButton` | `TButton` | Button with `CommandName="cancel"`; hidden (`Visible="false"`) by default and shown by `TScaffoldView` |

The Save button has `CommandName="save"`; the Clear and Cancel buttons do not cause validation. All three are read-only properties (`getSaveButton()`, `getClearButton()`, `getCancelButton()`).

## Key Methods

### `initializeEditForm()`

Public. Initializes the editor form: data binds the input repeater to the table columns, or, with an `EditRenderer`, creates the renderer once and calls its `setData($record)`. It runs on `onLoad()` when the control is visible, and `TScaffoldListView` calls it after an "edit" command.

### `bubbleEvent($sender, $param)`

Handles the `save` command (calls `doSave()`; bubbling stops only when the save fails) and the `clear` command (resets `RecordPk` to `null` and re-initializes the form). Other commands, such as `cancel`, keep bubbling to the parent (`TScaffoldView`).

### `doSave()` (protected)

When the page is valid, loads each column input through the scaffold input builder's `loadScaffoldInput()` (or calls the renderer's `updateRecord($record)`) and then calls `$record->save()`. When validation fails, a custom renderer's `updateRecord()` still runs to preserve the entered data. Returns `true` when the record has been saved.

### `getScaffoldInputBuilder($record)` (protected)

Returns the input builder from `TScaffoldInputBase::createInputBuilder($record)` for the record's database driver, cached per record class.

## Custom Rendering

To provide a custom edit form:

1. Create a class implementing `IScaffoldEditRenderer`
2. Set the `EditRenderer` property to your class name
3. `setData($record)` receives the record when the form is initialized (the interface extends `IDataRenderer`), and `updateRecord($record)` is called before `save()`

## Validation

Validators in custom templates should have their `ValidationGroup` property set to the value returned by `getValidationGroup()`.

## See Also

- [TScaffoldBase](./TScaffoldBase.md)
- [IScaffoldEditRenderer](./IScaffoldEditRenderer.md)
- [TScaffoldInputBase](../Scaffold/InputBuilder/TScaffoldInputBase.md)

## Category

ActiveRecord Scaffold
