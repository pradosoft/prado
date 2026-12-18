# IO/Stream/INDEX.md

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / **`Stream`**

## Purpose

PSR-7 stream decorators (`Prado\IO\Stream`). **Since 4.3.3.**

On PRADO 4.3.3 this namespace holds only the decorator base; PRADO 4.4 adds the decorators built on it (`TAppendStream`, `TCachingStream`, `TLimitStream`, `TPumpStream`, and others). The streams themselves, [`TStream`](../TStream.md) and [`TStreamFactory`](../TStreamFactory.md), are in `Prado\IO`.

## Classes

- **[`TStreamDecorator`](TStreamDecorator.md)** — Abstract `StreamInterface` that forwards every method to an inner stream; a subclass overrides only the methods it changes, so decorators compose. `__toString()` rewinds and returns the full contents, as PSR-7 requires.
