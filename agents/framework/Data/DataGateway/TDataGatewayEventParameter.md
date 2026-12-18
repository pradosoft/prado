# Data/DataGateway/TDataGatewayEventParameter

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [DataGateway](./INDEX.md) / **`TDataGatewayEventParameter`**

## Class Info
**Location:** `framework/Data/DataGateway/TDataGatewayEventParameter.php`
**Namespace:** `Prado\Data\DataGateway`

## Overview
`TDataGatewayEventParameter` (extends `TEventParameter`) is the event parameter passed to `OnCreateCommand` handlers. Constructed as `new TDataGatewayEventParameter($command, $criteria)` by [`TDataGatewayCommand`](./TDataGatewayCommand.md).

## Properties

- `Command` - The command to be executed, typed [`IDataCommand`](../IDataCommand.md); its runtime class is the connection's command class ([`TDbCommand`](../TDbCommand.md) for SQL drivers). Handlers must not rebind parameters or change the query text, and handlers that stay driver-agnostic should depend on `IDataCommand` only.
- `Criteria` - The [`TSqlCriteria`](./TSqlCriteria.md) (an [`IDataCriteria`](./IDataCriteria.md)) used to build the command; for inserts it holds the row data as parameters.

## See Also

- [TDataGatewayCommand](./TDataGatewayCommand.md) - Command builder