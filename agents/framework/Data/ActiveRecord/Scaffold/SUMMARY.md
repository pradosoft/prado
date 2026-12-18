# Data/ActiveRecord/Scaffold/SUMMARY.md

Auto-generated CRUD UI controls for Active Record classes; introspects table metadata to produce list, search, and edit interfaces.

## Classes

- **`TScaffoldBase`** — Abstract base extending `TTemplateControl`; properties: `RecordClass`, `DefaultStyle`, `EnableDefaultStyle`; publishes the default `style.css` on pre-render.

- **`TScaffoldView`** — Composite control combining `TScaffoldListView`, `TScaffoldSearch` and `TScaffoldEditView`, plus an add button, and switching between the list and edit views.

- **`TScaffoldListView`** — Renders data grid of all records; composed of `Header`, `Sort`, `Pager` and `List` child controls; properties: `SearchCondition`, `SearchParameters`, `EditViewID`; handles the `delete` and `edit` bubbled commands.

- **`TScaffoldEditView`** — Renders form for creating/editing a record; delegates input control creation to driver-specific `InputBuilder`; handles the `save` and `clear` bubbled commands (properties: `RecordPk`, `EditRenderer`).

- **`TScaffoldSearch`** — Text box and button wired to a `TScaffoldListView` by `ListViewID`; `SearchableFields` restricts the searched columns.

- **`IScaffoldEditRenderer`** — Interface for custom edit renderers (extends `IDataRenderer`; adds `updateRecord($record)`).
