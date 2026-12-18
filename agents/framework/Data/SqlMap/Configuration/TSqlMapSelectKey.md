# Data/SqlMap/Configuration/TSqlMapSelectKey

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSqlMapSelectKey`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSqlMapSelectKey.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSqlMapSelectKey`

Select key configuration for retrieving generated primary keys.

## Description

`TSqlMapSelectKey` corresponds to the `<selectKey>` element nested inside an `<insert>`. It configures how to retrieve database-generated primary keys, either before (`type="pre"`) or after (`type="post"`) the insert.

## Key Properties

| Property | Type | Description |
|----------|------|-------------|
| `Type` | `string` | `"pre"` or `"post"` - when to execute the select (default `"post"`). Any value other than `post` (case-insensitive) is stored as `"pre"` |
| `Property` | `string` | The property name of the parameter object that receives the key value (default `null`) |

`getIsAfter()` returns `true` when the type is `"post"`. `setExtends()` is unsupported and throws [`TSqlMapConfigurationException`](../DataMapper/TSqlMapConfigurationException.md) with the code `sqlmap_can_not_extend_select_key`. Extends `TSqlMapStatement` (not a `TComponent` directly). Other statement properties (`ID`, `ResultClass`, ...) are inherited from [`TSqlMapStatement`](./TSqlMapStatement.md).

## Usage

```xml
<insert id="InsertProduct" parameterClass="Product">
    <selectKey resultClass="int" type="post">
        SELECT last_insert_id()
    </selectKey>
    INSERT INTO products (name, price) VALUES (#name#, #price#)
</insert>

<!-- Or using a sequence -->
<insert id="InsertProduct" parameterClass="Product">
    <selectKey resultClass="int" type="pre" property="id">
        SELECT product_seq.nextval FROM dual
    </selectKey>
    INSERT INTO products (id, name, price) VALUES (#id#, #name#, #price#)
</insert>
```

## See Also

- [TSqlMapInsert](./TSqlMapInsert.md)

## Category

SqlMap Configuration
