# Data/DataGateway/TDataGatewayResultEventParameter

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [DataGateway](./INDEX.md) / **`TDataGatewayResultEventParameter`**

## Class Info
**Location:** `framework/Data/DataGateway/TDataGatewayResultEventParameter.php`
**Namespace:** `Prado\Data\DataGateway`

## Overview
`TDataGatewayResultEventParameter` (extends `TEventParameter`) is the event parameter passed to `OnExecuteCommand` handlers. The result can be modified by handlers: [`TDataGatewayCommand`](./TDataGatewayCommand.md) returns whatever `Result` holds after the event.

## Properties

- `Command` - The command that was executed: an [`IDataCommand`](../IDataCommand.md), [`TDbCommand`](../TDbCommand.md) for SQL drivers (the source docblock still says `TDbCommand`)
- `Result` - The result from executing the command (can be modified)

## See Also

- [TDataGatewayCommand](./TDataGatewayCommand.md) - Command builder