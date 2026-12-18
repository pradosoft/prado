# Data/SqlMap/DataMapper/TSqlMapConfigurationException

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapConfigurationException`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapConfigurationException.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapConfigurationException`

Configuration or parsing errors.

## Description

`TSqlMapConfigurationException` is an empty subclass of `TSqlMapException`, thrown for configuration and parsing errors while SqlMap XML is loaded (for example a missing file, an invalid attribute, an unknown parent map, or `<selectKey extends>`). `SimpleXMLElement` arguments are rendered in the message as the opening tag with its attributes.

## See Also

- [TSqlMapException](./TSqlMapException.md)

## Category

SqlMap DataMapper
